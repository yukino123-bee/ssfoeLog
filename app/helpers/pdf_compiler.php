<?php
/**
 * Application PDF compiler.
 *
 * Builds ONE PDF per submitted application: a summary page with the applicant's answers,
 * followed by every uploaded attachment:
 *   - images        -> one page each (resized, rotated by EXIF)
 *   - PDF files     -> their pages are merged in (FPDI; re-saved with Ghostscript when needed)
 *   - Word files    -> converted to PDF with LibreOffice when installed, otherwise the text of
 *                      .docx files is extracted and typeset; otherwise a notice page is added
 * Anything that cannot be merged gets a notice page so nothing silently disappears.
 *
 * Output: storage/uploads/compiled/application_<REFERENCE>.pdf
 * Optional env: PDF_SOFFICE_PATH, PDF_GS_PATH (full paths to the LibreOffice / Ghostscript binaries).
 */

use setasign\Fpdi\Fpdi;

const PDF_MAX_PAGES_PER_FILE = 100;
const PDF_MAX_IMAGE_PIXELS = 50000000;
const PDF_CONVERT_TIMEOUT_SECONDS = 60;

/** Convert UTF-8 text to the Windows-1252 that FPDF's built-in fonts expect. */
function pdf_text($text): string {
    $text = (string) $text;
    $converted = @iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $text);
    if ($converted === false) {
        $converted = mb_convert_encoding($text, 'ISO-8859-1', 'UTF-8');
    }
    return $converted;
}

class ApplicationPdf extends Fpdi {
    public string $refNumber = '';
    public bool $showFooter = true;

    public function Footer() {
        if (!$this->showFooter) {
            return;
        }
        $this->SetY(-10);
        $this->SetFont('Helvetica', '', 8);
        $this->SetTextColor(120, 120, 120);
        $this->Cell(0, 5, pdf_text('Reference ' . $this->refNumber . '   |   Page ' . $this->PageNo() . ' of {nb}'), 0, 0, 'C');
    }
}

// ---------------------------------------------------------------------------
// Paths and file classification
// ---------------------------------------------------------------------------

function pdf_root_path(): string {
    return defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__, 2);
}

function pdf_compiled_dir(): string {
    $dir = pdf_root_path() . '/storage/uploads/compiled';
    if (!is_dir($dir)) {
        mkdir($dir, 0750, true);
    }
    return $dir;
}

function pdf_valid_reference(string $reference): bool {
    return (bool) preg_match('/^(?:[A-F0-9]{10}|[A-F0-9]{16})$/', $reference);
}

function pdf_compiled_path(string $reference): ?string {
    return pdf_valid_reference($reference) ? pdf_compiled_dir() . '/application_' . $reference . '.pdf' : null;
}

function pdf_temp_dir(): string {
    $base = pdf_root_path() . '/storage/tmp';
    if (!is_dir($base)) {
        mkdir($base, 0750, true);
    }
    $dir = $base . '/pdf_' . bin2hex(random_bytes(6));
    mkdir($dir, 0750, true);
    return $dir;
}

function pdf_remove_dir(string $dir): void {
    if (!is_dir($dir)) {
        return;
    }
    foreach (scandir($dir) ?: [] as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        $path = $dir . '/' . $item;
        is_dir($path) && !is_link($path) ? pdf_remove_dir($path) : @unlink($path);
    }
    @rmdir($dir);
}

/** Locate the stored upload for a "requests/<file>" value, or null. */
function pdf_resolve_upload(string $storedPath): ?string {
    $filename = basename(str_replace('\\', '/', $storedPath));
    if (!preg_match('/^[A-Za-z0-9._-]+$/', $filename)) {
        return null;
    }
    foreach ([pdf_root_path() . '/storage/uploads/requests/', pdf_root_path() . '/public/uploads/requests/'] as $dir) {
        if (is_file($dir . $filename) && !is_link($dir . $filename)) {
            return $dir . $filename;
        }
    }
    return null;
}

/** Does this .docx (zip) look like a real, non-bomb Word document? */
function pdf_is_safe_docx(string $path): bool {
    if (!class_exists('ZipArchive')) {
        return false;
    }
    $zip = new ZipArchive();
    if ($zip->open($path) !== true) {
        return false;
    }
    $ok = false;
    if ($zip->numFiles > 0 && $zip->numFiles <= 5000) {
        $total = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            $total += (int) ($stat['size'] ?? 0);
        }
        $ok = $total <= 200 * 1024 * 1024
            && $zip->locateName('[Content_Types].xml') !== false
            && $zip->locateName('word/document.xml') !== false;
    }
    $zip->close();
    return $ok;
}

/**
 * Work out what an uploaded/stored file really is from its content (not its name).
 * @return array{kind:string,ext:string}|null kind: image|pdf|docx|doc
 */
function pdf_classify_file(string $path): ?array {
    $images = [
        'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif',
        'image/heic' => 'heic', 'image/heif' => 'heif', 'image/bmp' => 'bmp', 'image/x-ms-bmp' => 'bmp',
    ];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = (string) finfo_file($finfo, $path);
    finfo_close($finfo);

    if (isset($images[$mime])) {
        return ['kind' => 'image', 'ext' => $images[$mime]];
    }

    $head = (string) @file_get_contents($path, false, null, 0, 1024);
    if ($mime === 'application/pdf' && strpos($head, '%PDF-') !== false) {
        return ['kind' => 'pdf', 'ext' => 'pdf'];
    }

    $docxMimes = ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream', 'application/x-zip-compressed'];
    if (in_array($mime, $docxMimes, true) && strncmp($head, "PK\x03\x04", 4) === 0 && pdf_is_safe_docx($path)) {
        return ['kind' => 'docx', 'ext' => 'docx'];
    }

    if ($mime === 'application/msword' && strncmp($head, "\xD0\xCF\x11\xE0", 4) === 0) {
        return ['kind' => 'doc', 'ext' => 'doc'];
    }

    return null;
}

/**
 * Attempt to reduce an uploaded file in-place so its size is at most $maxBytes.
 * Supports images (via GD), Word .docx files (re-compressing embedded media), and PDFs (via Ghostscript if installed).
 * Updates $classified['ext'] if an image is re-encoded as JPEG.
 */
function pdf_reduce_file_to_limit(string $path, array &$classified, int $maxBytes): bool {
    if (!is_file($path)) {
        return false;
    }
    $currentSize = @filesize($path);
    if ($currentSize !== false && $currentSize <= $maxBytes) {
        return true;
    }

    $kind = (string) ($classified['kind'] ?? '');

    if ($kind === 'image' && function_exists('imagecreatefromstring') && function_exists('imagejpeg')) {
        $raw = @file_get_contents($path);
        if ($raw === false) {
            return false;
        }
        $src = @imagecreatefromstring($raw);
        if (!$src) {
            return false;
        }
        $origW = imagesx($src);
        $origH = imagesy($src);
        $tmp = $path . '.reduce.jpg';

        $attempts = [
            [2200, 82],
            [1800, 72],
            [1400, 62],
            [1100, 52],
            [900, 42],
        ];
        foreach ($attempts as [$maxDim, $quality]) {
            $scale = min(1.0, $maxDim / max(1, max($origW, $origH)));
            $newW = max(1, (int) round($origW * $scale));
            $newH = max(1, (int) round($origH * $scale));

            $dst = imagecreatetruecolor($newW, $newH);
            if (!$dst) {
                continue;
            }
            $white = imagecolorallocate($dst, 255, 255, 255);
            imagefilledrectangle($dst, 0, 0, $newW, $newH, $white);
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $origW, $origH);
            $saved = @imagejpeg($dst, $tmp, $quality);
            imagedestroy($dst);

            if ($saved && is_file($tmp) && filesize($tmp) <= $maxBytes) {
                imagedestroy($src);
                @rename($tmp, $path);
                $classified['ext'] = 'jpg';
                return true;
            }
        }
        @unlink($tmp);
        imagedestroy($src);
        return false;
    }

    if ($kind === 'docx' && class_exists('ZipArchive') && function_exists('imagecreatefromstring') && function_exists('imagejpeg')) {
        $zip = new ZipArchive();
        if ($zip->open($path) === true) {
            $changed = false;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if (!is_string($name) || strpos($name, 'word/media/') !== 0) {
                    continue;
                }
                $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'bmp'], true)) {
                    continue;
                }
                $blob = $zip->getFromIndex($i);
                if ($blob === false || strlen($blob) < 150000) {
                    continue;
                }
                $img = @imagecreatefromstring($blob);
                if (!$img) {
                    continue;
                }
                $w = imagesx($img);
                $h = imagesy($img);
                $scale = min(1.0, 1400 / max(1, max($w, $h)));
                $nw = max(1, (int) round($w * $scale));
                $nh = max(1, (int) round($h * $scale));
                $dst = imagecreatetruecolor($nw, $nh);
                if ($dst) {
                    $white = imagecolorallocate($dst, 255, 255, 255);
                    imagefilledrectangle($dst, 0, 0, $nw, $nh, $white);
                    imagecopyresampled($dst, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
                    ob_start();
                    if ($ext === 'png') {
                        imagepng($dst, null, 9);
                    } else {
                        imagejpeg($dst, null, 65);
                    }
                    $newBlob = ob_get_clean();
                    imagedestroy($dst);
                    if (is_string($newBlob) && strlen($newBlob) > 0 && strlen($newBlob) < strlen($blob)) {
                        $zip->addFromString($name, $newBlob);
                        $changed = true;
                    }
                }
                imagedestroy($img);
            }
            $zip->close();
            clearstatcache(true, $path);
            if ($changed && filesize($path) <= $maxBytes) {
                return true;
            }
        }
        return false;
    }

    if ($kind === 'pdf' && function_exists('pdf_find_binary')) {
        $gs = pdf_find_binary(['gswin64c', 'gswin32c', 'gs'], 'GS_BIN');
        if ($gs !== null) {
            $tmp = $path . '.reduce.pdf';
            foreach (['/ebook', '/screen'] as $preset) {
                $cmd = escapeshellarg($gs)
                    . ' -sDEVICE=pdfwrite -dCompatibilityLevel=1.4 -dPDFSETTINGS=' . $preset
                    . ' -dNOPAUSE -dQUIET -dBATCH -sOutputFile=' . escapeshellarg($tmp)
                    . ' ' . escapeshellarg($path);
                @exec($cmd, $out, $code);
                if ($code === 0 && is_file($tmp) && filesize($tmp) > 0 && filesize($tmp) <= $maxBytes) {
                    @rename($tmp, $path);
                    return true;
                }
                @unlink($tmp);
            }
        }
    }

    return false;
}

// ---------------------------------------------------------------------------
// External tools (optional)
// ---------------------------------------------------------------------------

function pdf_find_binary(array $names, string $envKey): ?string {
    static $cache = [];
    $cacheKey = $envKey . '|' . implode(',', $names);
    if (array_key_exists($cacheKey, $cache)) {
        return $cache[$cacheKey];
    }

    $found = null;
    if (!function_exists('proc_open')) {
        return $cache[$cacheKey] = null;
    }
    $configured = function_exists('app_env') ? app_env($envKey, '') : '';
    if (strtolower((string) $configured) === 'none') {
        return $cache[$cacheKey] = null; // tool deliberately disabled
    }
    if ($configured && is_file($configured) && is_executable($configured)) {
        return $cache[$cacheKey] = $configured;
    }

    $dirs = array_filter(explode(PATH_SEPARATOR, (string) getenv('PATH')));
    $dirs = array_merge($dirs, ['/usr/bin', '/usr/local/bin', '/opt/libreoffice/program', '/usr/lib/libreoffice/program', '/snap/bin']);
    foreach ($dirs as $dir) {
        foreach ($names as $name) {
            $candidate = rtrim($dir, '/\\') . '/' . $name;
            if (is_file($candidate) && is_executable($candidate)) {
                $found = $candidate;
                break 2;
            }
        }
    }
    return $cache[$cacheKey] = $found;
}

/** Run a command without a shell, killing it after $timeout seconds. @return array{code:int,output:string,timed_out:bool} */
function pdf_run_command(array $command, int $timeout, array $env = []): array {
    $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
    $process = @proc_open($command, $descriptors, $pipes, null, $env ?: null);
    if (!is_resource($process)) {
        return ['code' => -1, 'output' => 'Could not start the process.', 'timed_out' => false];
    }
    fclose($pipes[0]);
    stream_set_blocking($pipes[1], false);
    stream_set_blocking($pipes[2], false);

    $output = '';
    $timedOut = false;
    $start = time();
    while (true) {
        $output .= (string) stream_get_contents($pipes[1]) . (string) stream_get_contents($pipes[2]);
        $status = proc_get_status($process);
        if (!$status['running']) {
            break;
        }
        if (time() - $start > $timeout) {
            $timedOut = true;
            proc_terminate($process, 9);
            break;
        }
        usleep(100000);
    }
    $output .= (string) stream_get_contents($pipes[1]) . (string) stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $code = proc_close($process);
    return ['code' => $timedOut ? -1 : $code, 'output' => substr($output, 0, 2000), 'timed_out' => $timedOut];
}

/** Re-save a PDF as version 1.4 with Ghostscript so the free FPDI parser can read it. */
function pdf_normalize_with_gs(string $src, string $workDir): ?string {
    $gs = pdf_find_binary(['gs'], 'PDF_GS_PATH');
    if (!$gs) {
        return null;
    }
    $out = $workDir . '/normalized_' . bin2hex(random_bytes(4)) . '.pdf';
    $result = pdf_run_command([$gs, '-q', '-dNOPAUSE', '-dBATCH', '-dSAFER', '-sDEVICE=pdfwrite', '-dCompatibilityLevel=1.4', '-sOutputFile=' . $out, $src], PDF_CONVERT_TIMEOUT_SECONDS);
    return ($result['code'] === 0 && is_file($out) && filesize($out) > 0) ? $out : null;
}

/** Convert a Word file to PDF with LibreOffice (headless). @return string|null path of the PDF (inside $workDir) */
function pdf_word_to_pdf(string $src, string $ext, string $workDir): ?string {
    $soffice = pdf_find_binary(['soffice', 'libreoffice'], 'PDF_SOFFICE_PATH');
    if (!$soffice) {
        return null;
    }
    // Each conversion gets its own folder so several Word files in one application never collide.
    $convDir = $workDir . '/conv_' . bin2hex(random_bytes(4));
    $input = $convDir . '/word_input.' . $ext;
    $outDir = $convDir . '/out';
    $profile = $convDir . '/lo_profile';
    if (!mkdir($outDir, 0750, true) || !copy($src, $input)) {
        return null;
    }
    $result = pdf_run_command([
        $soffice, '--headless', '--norestore', '--nolockcheck', '--nodefault', '--nofirststartwizard',
        '-env:UserInstallation=file://' . $profile,
        '--convert-to', 'pdf', '--outdir', $outDir, $input,
    ], PDF_CONVERT_TIMEOUT_SECONDS, ['HOME' => $convDir, 'PATH' => (string) getenv('PATH')]);
    $pdf = $outDir . '/word_input.pdf';
    if ($result['code'] !== 0 || !is_file($pdf) || filesize($pdf) === 0) {
        error_log('pdf_word_to_pdf failed: ' . $result['output']);
        return null;
    }
    return $pdf;
}

// ---------------------------------------------------------------------------
// Page builders
// ---------------------------------------------------------------------------

function pdf_heading(ApplicationPdf $pdf, string $text, string $sub = ''): void {
    $pdf->SetFont('Helvetica', 'B', 13);
    $pdf->SetTextColor(17, 17, 17);
    $pdf->SetX(15);
    $pdf->Cell(0, 7, pdf_text($text), 0, 1);
    if ($sub !== '') {
        $pdf->SetFont('Helvetica', '', 9);
        $pdf->SetTextColor(110, 110, 110);
        $pdf->SetX(15);
        $pdf->Cell(0, 5, pdf_text($sub), 0, 1);
    }
    $pdf->SetDrawColor(211, 47, 47);
    $pdf->SetLineWidth(0.5);
    $pdf->Line(15, $pdf->GetY() + 1, 195, $pdf->GetY() + 1);
    $pdf->Ln(4);
    $pdf->SetTextColor(17, 17, 17);
}

/** A white-background copy of the seal (FPDF cannot draw PNG transparency). */
function pdf_flat_logo(): ?string {
    $target = pdf_compiled_dir() . '/.logo_flat.png';
    if (is_file($target)) {
        return $target;
    }
    $source = pdf_root_path() . '/public/assets/images/ssfo-logo.png';
    if (!is_file($source) || !function_exists('imagecreatefrompng')) {
        return null;
    }
    $logo = @imagecreatefrompng($source);
    if (!$logo) {
        return null;
    }
    $w = imagesx($logo);
    $h = imagesy($logo);
    $flat = imagecreatetruecolor($w, $h);
    imagefill($flat, 0, 0, imagecolorallocate($flat, 255, 255, 255));
    imagecopy($flat, $logo, 0, 0, 0, 0, $w, $h);
    imagepng($flat, $target);
    imagedestroy($logo);
    imagedestroy($flat);
    return is_file($target) ? $target : null;
}

function pdf_kv(ApplicationPdf $pdf, string $label, string $value): void {
    if ($pdf->GetY() > 265) {
        $pdf->AddPage('P', 'A4');
        $pdf->showFooter = true;
    }
    $pdf->SetX(15);
    $pdf->SetFont('Helvetica', 'B', 9);
    $pdf->SetTextColor(100, 100, 100);
    $y = $pdf->GetY();
    $pdf->MultiCell(52, 5, pdf_text($label), 0, 'L');
    $labelEnd = $pdf->GetY();
    $pdf->SetXY(70, $y);
    $pdf->SetFont('Helvetica', '', 10);
    $pdf->SetTextColor(17, 17, 17);
    $pdf->MultiCell(125, 5, pdf_text($value === '' ? '-' : $value), 0, 'L');
    $pdf->SetY(max($labelEnd, $pdf->GetY()) + 1.5);
}

function pdf_cover_page(ApplicationPdf $pdf, array $request, array $textRows, array $fileRows): void {
    $pdf->AddPage('P', 'A4');
    $pdf->showFooter = true;

    $logo = pdf_flat_logo();
    if ($logo) {
        $pdf->Image($logo, 15, 14, 22, 22);
    }
    $pdf->SetXY(42, 16);
    $pdf->SetFont('Helvetica', 'B', 17);
    $pdf->SetTextColor(17, 17, 17);
    $pdf->Cell(0, 8, pdf_text('Application Record'), 0, 1);
    $pdf->SetX(42);
    $pdf->SetFont('Helvetica', '', 10);
    $pdf->SetTextColor(110, 110, 110);
    $pdf->Cell(0, 5, pdf_text('Communifund Assistance System'), 0, 1);
    $pdf->SetX(42);
    $pdf->Cell(0, 5, pdf_text("Support Services Facilitator's Office"), 0, 1);
    $pdf->SetY(42);

    pdf_heading($pdf, 'Application summary');
    pdf_kv($pdf, 'Reference number', (string) $request['reference_number']);
    pdf_kv($pdf, 'Program', ucfirst((string) $request['request_type']) . ' Assistance');
    pdf_kv($pdf, 'Date submitted', date('F j, Y g:i A', strtotime((string) ($request['created_at'] ?? 'now'))));
    pdf_kv($pdf, 'Applicant', (string) ($request['fullname'] ?? ''));
    pdf_kv($pdf, 'Email', (string) ($request['email'] ?? ''));

    if ($textRows) {
        $pdf->Ln(3);
        pdf_heading($pdf, 'Information provided');
        foreach ($textRows as $row) {
            pdf_kv($pdf, (string) $row['label'], (string) $row['value']);
        }
    }

    $pdf->Ln(3);
    pdf_heading($pdf, 'Documents attached (' . count($fileRows) . ')', $fileRows ? 'Included on the pages that follow, in this order.' : '');
    if (!$fileRows) {
        $pdf->SetFont('Helvetica', 'I', 10);
        $pdf->SetTextColor(110, 110, 110);
        $pdf->SetX(15);
        $pdf->Cell(0, 6, pdf_text('No documents were attached.'), 0, 1);
    }
    foreach ($fileRows as $i => $row) {
        $pdf->SetX(15);
        $pdf->SetFont('Helvetica', '', 10);
        $pdf->SetTextColor(17, 17, 17);
        $label = preg_replace('/\s*\(document\)$/', '', (string) $row['label']);
        $pdf->Cell(0, 6, pdf_text(($i + 1) . '.  ' . $label), 0, 1);
    }
}

function pdf_notice_page(ApplicationPdf $pdf, string $label, string $message): void {
    $pdf->AddPage('P', 'A4');
    $pdf->showFooter = true;
    pdf_heading($pdf, $label);
    $pdf->SetFont('Helvetica', '', 11);
    $pdf->SetTextColor(90, 90, 90);
    $pdf->SetX(15);
    $pdf->MultiCell(180, 6, pdf_text($message), 0, 'L');
}

/** Turn any supported raster image into a size-limited, flattened JPEG. @return array{file:string,w:int,h:int}|null */
function pdf_prepare_image(string $path, string $workDir, int $extraRotation = 0): ?array {
    if (!function_exists('imagecreatefromstring')) {
        return null;
    }
    $info = @getimagesize($path);
    if (!$info || $info[0] < 1 || $info[1] < 1 || $info[0] * $info[1] > PDF_MAX_IMAGE_PIXELS) {
        return null;
    }
    $data = @file_get_contents($path);
    $img = $data === false ? false : @imagecreatefromstring($data);
    unset($data);
    if (!$img) {
        return null;
    }

    if (($info[2] ?? 0) === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $exif = @exif_read_data($path);
        $angle = [3 => 180, 6 => -90, 8 => 90][$exif['Orientation'] ?? 1] ?? 0;
        if ($angle) {
            $rotated = imagerotate($img, $angle, 0);
            if ($rotated) {
                imagedestroy($img);
                $img = $rotated;
            }
        }
    }

    $extraRotation = (($extraRotation % 360) + 360) % 360;
    if (in_array($extraRotation, [90, 180, 270], true)) {
        // imagerotate uses counter-clockwise degrees; convert clockwise rotation
        $ccw = (360 - $extraRotation) % 360;
        $rotated = imagerotate($img, $ccw, 0);
        if ($rotated) {
            imagedestroy($img);
            $img = $rotated;
        }
    }

    $w = imagesx($img);
    $h = imagesy($img);
    $scale = min(1, 1800 / max($w, $h));
    $nw = max(1, (int) round($w * $scale));
    $nh = max(1, (int) round($h * $scale));
    $flat = imagecreatetruecolor($nw, $nh);
    imagefill($flat, 0, 0, imagecolorallocate($flat, 255, 255, 255));
    imagecopyresampled($flat, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
    imagedestroy($img);

    $out = $workDir . '/img_' . bin2hex(random_bytes(4)) . '.jpg';
    $ok = imagejpeg($flat, $out, 85);
    imagedestroy($flat);
    return $ok ? ['file' => $out, 'w' => $nw, 'h' => $nh] : null;
}

function pdf_add_image_page(ApplicationPdf $pdf, string $label, string $path, string $workDir, int $extraRotation = 0): bool {
    $prepared = pdf_prepare_image($path, $workDir, $extraRotation);
    if (!$prepared) {
        return false;
    }
    $pdf->AddPage('P', 'A4');
    $pdf->showFooter = true;
    pdf_heading($pdf, $label);

    $availW = 180.0;
    $availH = 297 - $pdf->GetY() - 18;
    $ratio = $prepared['w'] / $prepared['h'];
    $w = $availW;
    $h = $w / $ratio;
    if ($h > $availH) {
        $h = $availH;
        $w = $h * $ratio;
    }
    $pdf->Image($prepared['file'], 15 + ($availW - $w) / 2, $pdf->GetY(), $w, $h);
    return true;
}

/**
 * Merge every page of a PDF file into the output. Tries the file as-is, then a Ghostscript copy.
 * @return array{ok:bool,pages:int,note:string}
 */
function pdf_import_document(ApplicationPdf $pdf, string $path, string $label, string $workDir): array {
    $tryImport = function (string $file) use ($pdf): array {
        $count = $pdf->setSourceFile($file);
        $templates = [];
        $limit = min($count, PDF_MAX_PAGES_PER_FILE);
        for ($i = 1; $i <= $limit; $i++) {
            $id = $pdf->importPage($i);
            $templates[] = [$id, $pdf->getTemplateSize($id)];
        }
        return [$templates, $count];
    };

    $templates = null;
    $total = 0;
    try {
        [$templates, $total] = $tryImport($path);
    } catch (Throwable $e) {
        $normalized = pdf_normalize_with_gs($path, $workDir);
        if ($normalized !== null) {
            try {
                [$templates, $total] = $tryImport($normalized);
            } catch (Throwable $e2) {
                error_log('pdf_import_document failed after normalizing: ' . $e2->getMessage());
            }
        } else {
            error_log('pdf_import_document failed: ' . $e->getMessage());
        }
    }

    if (!$templates) {
        return ['ok' => false, 'pages' => 0, 'note' => 'The PDF could not be read.'];
    }

    $pages = count($templates);
    foreach ($templates as $n => [$id, $size]) {
        $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
        $pdf->showFooter = false;
        $pdf->useTemplate($id);
        // The label sits inside the bottom margin, so automatic page breaks must be off while writing it.
        $pdf->SetAutoPageBreak(false);
        $pdf->SetFont('Helvetica', '', 7);
        $pdf->SetTextColor(130, 130, 130);
        $pdf->SetXY(5, $size['height'] - 6);
        $pdf->Cell(0, 4, pdf_text('Attachment: ' . $label . ' - page ' . ($n + 1) . ' of ' . $pages . '   |   Reference ' . $pdf->refNumber), 0, 0, 'L');
        $pdf->SetAutoPageBreak(true, 18);
    }
    $note = $total > $pages ? 'Only the first ' . $pages . ' of ' . $total . ' pages were included.' : '';
    return ['ok' => true, 'pages' => $pages, 'note' => $note];
}

/** Plain text paragraphs of a .docx (fallback when LibreOffice is unavailable). @return string[]|null */
function pdf_docx_paragraphs(string $path): ?array {
    if (!pdf_is_safe_docx($path)) {
        return null;
    }
    $zip = new ZipArchive();
    if ($zip->open($path) !== true) {
        return null;
    }
    $stat = $zip->statName('word/document.xml');
    $xml = ($stat && $stat['size'] <= 20 * 1024 * 1024) ? $zip->getFromName('word/document.xml') : false;
    $zip->close();
    if ($xml === false) {
        return null;
    }

    $dom = new DOMDocument();
    if (!@$dom->loadXML($xml, LIBXML_NONET | LIBXML_NOWARNING | LIBXML_NOERROR)) {
        return null;
    }
    $xpath = new DOMXPath($dom);
    $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
    $paragraphs = [];
    $chars = 0;
    foreach ($xpath->query('//w:p') as $p) {
        $text = '';
        foreach ($xpath->query('.//w:t | .//w:tab | .//w:br', $p) as $node) {
            $text .= $node->localName === 't' ? $node->textContent : ($node->localName === 'tab' ? "    " : "\n");
        }
        $paragraphs[] = $text;
        $chars += strlen($text);
        if ($chars > 300000) {
            break;
        }
    }
    return $paragraphs;
}

function pdf_add_docx_text_pages(ApplicationPdf $pdf, string $label, array $paragraphs): void {
    $pdf->AddPage('P', 'A4');
    $pdf->showFooter = true;
    pdf_heading($pdf, $label, 'Text content of the Word document (formatting simplified)');
    $pdf->SetFont('Helvetica', '', 10);
    $pdf->SetTextColor(17, 17, 17);
    $pdf->SetMargins(15, 15, 15);
    $pdf->SetAutoPageBreak(true, 18);
    foreach ($paragraphs as $text) {
        $pdf->SetX(15);
        $pdf->MultiCell(180, 5, pdf_text($text === '' ? ' ' : $text), 0, 'L');
        $pdf->Ln(1);
    }
}

// ---------------------------------------------------------------------------
// Main entry point
// ---------------------------------------------------------------------------

/**
 * Build the compiled PDF for one application.
 * @param array $request Row from `requests` (reference_number, request_type, fullname, email, created_at, details JSON, id)
 * @return array{ok:bool,path?:string,pages?:int,notes?:string[],error?:string}
 */
function pdf_compile_application(array $request): array {
    $reference = (string) ($request['reference_number'] ?? '');
    $target = pdf_compiled_path($reference);
    if ($target === null) {
        return ['ok' => false, 'error' => 'Invalid reference number.'];
    }

    @set_time_limit(300);
    $workDir = pdf_temp_dir();
    $notes = [];

    try {
        $rows = program_detail_display_rows((string) ($request['details'] ?? '{}'), (int) ($request['id'] ?? 0));
        $textRows = array_values(array_filter($rows, fn($r) => ($r['type'] ?? '') === 'text' && !in_array($r['label'] ?? '', ['Assistance type'], true)));
        $fileRows = array_values(array_filter($rows, fn($r) => ($r['type'] ?? '') === 'file'));

        $pdf = new ApplicationPdf();
        $pdf->refNumber = $reference;
        $pdf->SetCreator('Communifund Assistance System');
        $pdf->SetAuthor('Communifund Assistance System');
        $pdf->SetTitle('Application ' . $reference);
        $pdf->SetMargins(15, 15, 15);
        $pdf->SetAutoPageBreak(true, 18);
        $pdf->AliasNbPages('{nb}');

        pdf_cover_page($pdf, $request, $textRows, $fileRows);

        foreach ($fileRows as $row) {
            $label = trim(preg_replace('/\s*\(document\)$/', '', (string) $row['label']));
            $file = pdf_resolve_upload((string) ($row['value'] ?? ''));
            if ($file === null) {
                pdf_notice_page($pdf, $label, 'This document could not be found, so it is not included in this PDF.');
                $notes[] = $label . ': file missing';
                continue;
            }
            if (function_exists('crypto_decrypt_file_to_temp')) {
                $decryptedFile = crypto_decrypt_file_to_temp($file, $workDir, 'file');
                if ($decryptedFile === null) {
                    pdf_notice_page($pdf, $label, 'This document could not be decrypted for PDF compilation.');
                    $notes[] = $label . ': decryption failed';
                    continue;
                }
                $file = $decryptedFile;
            }

            $type = pdf_classify_file($file);
            $kind = $type['kind'] ?? 'unknown';
            $done = false;

            if ($kind === 'image') {
                $done = pdf_add_image_page($pdf, $label, $file, $workDir);
            } elseif ($kind === 'pdf') {
                $result = pdf_import_document($pdf, $file, $label, $workDir);
                $done = $result['ok'];
                if ($result['note'] !== '' && $done) {
                    $notes[] = $label . ': ' . $result['note'];
                }
            } elseif ($kind === 'docx' || $kind === 'doc') {
                $converted = pdf_word_to_pdf($file, $kind, $workDir);
                if ($converted !== null) {
                    $result = pdf_import_document($pdf, $converted, $label, $workDir);
                    $done = $result['ok'];
                }
                if (!$done && $kind === 'docx') {
                    $paragraphs = pdf_docx_paragraphs($file);
                    if ($paragraphs !== null) {
                        pdf_add_docx_text_pages($pdf, $label, $paragraphs);
                        $done = true;
                        $notes[] = $label . ': text only (layout simplified)';
                    }
                }
            }

            if (!$done) {
                pdf_notice_page($pdf, $label, 'This document could not be placed inside this PDF. It is still saved with the application and can be opened from the administrator page.');
                $notes[] = $label . ': could not be merged';
            }
        }

        $tmp = $target . '.tmp';
        $pdf->Output('F', $tmp);
        if (!is_file($tmp) || filesize($tmp) === 0 || !rename($tmp, $target)) {
            @unlink($tmp);
            throw new RuntimeException('Could not save the PDF.');
        }
        if (function_exists('crypto_encrypt_file_in_place')) {
            crypto_encrypt_file_in_place($target, 'file');
        }
        @chmod($target, 0640);

        return ['ok' => true, 'path' => $target, 'pages' => $pdf->PageNo(), 'notes' => $notes];
    } catch (Throwable $e) {
        error_log('pdf_compile_application failed for ' . $reference . ': ' . $e->getMessage());
        return ['ok' => false, 'error' => 'The PDF could not be created.'];
    } finally {
        pdf_remove_dir($workDir);
    }
}

/**
 * Compile multiple (or all) residents' submitted application data and attached documents
 * into ONE combined A4 PDF.
 *
 * @param array<int, array> $requests Full request rows (with decrypted details JSON) indexed or sequential
 * @param array{title?:string,generated_by?:string,filters?:string,include_cover?:bool,items?:array<int,array{type:string,request_id:int,field?:string,rotation?:int}>} $options
 * @return array{ok:bool,bytes?:string,pages?:int,residents?:int,error?:string}
 */
function pdf_compile_residents_bundle(array $requests, array $options = []): array {
    @set_time_limit(300);
    $workDir = pdf_temp_dir();

    try {
        $byId = [];
        foreach ($requests as $req) {
            if (!empty($req['id'])) {
                $byId[(int) $req['id']] = $req;
            }
        }

        // Build default ordered item list (summary + all attachments per resident) when none provided
        $items = isset($options['items']) && is_array($options['items']) ? $options['items'] : null;
        if ($items === null) {
            $items = [];
            foreach ($byId as $rid => $req) {
                $items[] = ['type' => 'summary', 'request_id' => $rid, 'rotation' => 0];
                $rows = program_detail_display_rows((string) ($req['details'] ?? '{}'), $rid);
                foreach ($rows as $r) {
                    if (($r['type'] ?? '') === 'file') {
                        $detailsArr = json_decode((string) ($req['details'] ?? '{}'), true);
                        $matchedField = '';
                        if (is_array($detailsArr)) {
                            foreach ($detailsArr as $k => $v) {
                                if (is_string($k) && substr($k, -5) === '_path' && $v === ($r['value'] ?? '')) {
                                    $matchedField = $k;
                                    break;
                                }
                            }
                        }
                        if ($matchedField !== '') {
                            $items[] = ['type' => 'file', 'request_id' => $rid, 'field' => $matchedField, 'rotation' => 0];
                        }
                    }
                }
            }
        }

        $includedIds = [];
        foreach ($items as $it) {
            $rid = (int) ($it['request_id'] ?? 0);
            if ($rid > 0 && isset($byId[$rid])) {
                $includedIds[$rid] = true;
            }
        }
        $includedRequests = array_values(array_intersect_key($byId, $includedIds));

        $pdf = new ApplicationPdf();
        $pdf->refNumber = 'RESIDENTS-BUNDLE';
        $pdf->SetCreator('Communifund Assistance System');
        $pdf->SetAuthor((string) ($options['generated_by'] ?? 'Communifund Assistance System'));
        $pdf->SetTitle((string) ($options['title'] ?? 'Residents Submitted Data Bundle'));
        $pdf->SetMargins(15, 15, 15);
        $pdf->SetAutoPageBreak(true, 18);
        $pdf->AliasNbPages('{nb}');

        // Optional bundle cover / directory page
        $includeCover = $options['include_cover'] ?? (count($includedRequests) > 1);
        if ($includeCover) {
            $pdf->AddPage('P', 'A4');
            $pdf->showFooter = true;
            $bundleTitle = (string) ($options['title'] ?? 'Residents Submitted Data Export');
            $sub = 'Generated ' . date('F j, Y \a\t g:i A')
                . '  |  Total residents: ' . count($includedRequests)
                . (!empty($options['filters']) ? '  |  ' . $options['filters'] : '');
            pdf_heading($pdf, $bundleTitle, $sub);

            $pdf->SetFont('Helvetica', 'B', 8.5);
            $pdf->SetFillColor(136, 19, 55);
            $pdf->SetTextColor(255, 255, 255);
            $pdf->SetDrawColor(210, 210, 210);
            $cols = [['#', 10], ['Reference', 36], ['Resident Name', 64], ['Program', 28], ['Status', 22], ['Submitted', 20]];
            foreach ($cols as [$h, $w]) {
                $pdf->Cell($w, 7, $h, 1, 0, $h === '#' ? 'C' : 'L', true);
            }
            $pdf->Ln();

            $pdf->SetFont('Helvetica', '', 8);
            $pdf->SetTextColor(25, 25, 25);
            foreach ($includedRequests as $idx => $req) {
                if ($pdf->GetY() > 265) {
                    $pdf->AddPage('P', 'A4');
                    $pdf->SetFont('Helvetica', 'B', 8.5);
                    $pdf->SetFillColor(136, 19, 55);
                    $pdf->SetTextColor(255, 255, 255);
                    foreach ($cols as [$h, $w]) {
                        $pdf->Cell($w, 7, $h, 1, 0, $h === '#' ? 'C' : 'L', true);
                    }
                    $pdf->Ln();
                    $pdf->SetFont('Helvetica', '', 8);
                    $pdf->SetTextColor(25, 25, 25);
                }
                $fill = $idx % 2 === 1;
                $pdf->SetFillColor(249, 250, 251);
                $pdf->Cell(10, 6.5, (string) ($idx + 1), 1, 0, 'C', $fill);
                $pdf->Cell(36, 6.5, pdf_text(mb_substr((string) ($req['reference_number'] ?? ''), 0, 18)), 1, 0, 'L', $fill);
                $pdf->Cell(64, 6.5, pdf_text(mb_substr((string) ($req['fullname'] ?? ''), 0, 34)), 1, 0, 'L', $fill);
                $pdf->Cell(28, 6.5, pdf_text(ucfirst((string) ($req['request_type'] ?? ''))), 1, 0, 'L', $fill);
                $statusLbl = ($req['status'] ?? '') === 'completed' ? 'Reviewed' : ucfirst((string) ($req['status'] ?? ''));
                $pdf->Cell(22, 6.5, pdf_text($statusLbl), 1, 0, 'L', $fill);
                $submitted = !empty($req['created_at']) ? date('Y-m-d', strtotime((string) $req['created_at'])) : '';
                $pdf->Cell(20, 6.5, pdf_text($submitted), 1, 1, 'L', $fill);
            }
        }

        // Render each selected item in exact requested order
        $renderedAny = $includeCover;
        foreach ($items as $it) {
            $rid = (int) ($it['request_id'] ?? 0);
            if ($rid <= 0 || !isset($byId[$rid])) {
                continue;
            }
            $req = $byId[$rid];
            $pdf->refNumber = (string) ($req['reference_number'] ?? ('#' . $rid));
            $type = (string) ($it['type'] ?? 'summary');

            if ($type === 'summary') {
                $rows = program_detail_display_rows((string) ($req['details'] ?? '{}'), $rid);
                $textRows = array_values(array_filter($rows, fn($r) => ($r['type'] ?? '') === 'text' && !in_array($r['label'] ?? '', ['Assistance type'], true)));
                $fileRows = array_values(array_filter($rows, fn($r) => ($r['type'] ?? '') === 'file'));
                pdf_cover_page($pdf, $req, $textRows, $fileRows);
                $renderedAny = true;
                continue;
            }

            if ($type === 'file') {
                $field = (string) ($it['field'] ?? '');
                $rotation = (int) ($it['rotation'] ?? 0);
                $detailsArr = json_decode((string) ($req['details'] ?? '{}'), true);
                $storedPath = is_array($detailsArr) && is_string($detailsArr[$field] ?? null) ? $detailsArr[$field] : '';
                if ($storedPath === '') {
                    continue;
                }

                $rows = program_detail_display_rows((string) ($req['details'] ?? '{}'), $rid);
                $docLabel = preg_replace('/_path$/', '', $field);
                foreach ($rows as $r) {
                    if (($r['type'] ?? '') === 'file' && ($r['value'] ?? '') === $storedPath) {
                        $docLabel = trim(preg_replace('/\s*\(document\)$/', '', (string) $r['label']));
                        break;
                    }
                }
                $pageHeading = (string) ($req['fullname'] ?? 'Resident') . ' - ' . $docLabel;

                $file = pdf_resolve_upload($storedPath);
                if ($file === null) {
                    pdf_notice_page($pdf, $pageHeading, 'This document could not be found on disk.');
                    $renderedAny = true;
                    continue;
                }
                if (function_exists('crypto_decrypt_file_to_temp')) {
                    $decryptedFile = crypto_decrypt_file_to_temp($file, $workDir, 'file');
                    if ($decryptedFile === null) {
                        pdf_notice_page($pdf, $pageHeading, 'This document could not be decrypted.');
                        $renderedAny = true;
                        continue;
                    }
                    $file = $decryptedFile;
                }

                $classified = pdf_classify_file($file);
                $kind = $classified['kind'] ?? 'unknown';
                $done = false;
                if ($kind === 'image') {
                    $done = pdf_add_image_page($pdf, $pageHeading, $file, $workDir, $rotation);
                } elseif ($kind === 'pdf') {
                    $res = pdf_import_document($pdf, $file, $pageHeading, $workDir);
                    $done = $res['ok'];
                } elseif ($kind === 'docx' || $kind === 'doc') {
                    $converted = pdf_word_to_pdf($file, $kind, $workDir);
                    if ($converted !== null) {
                        $res = pdf_import_document($pdf, $converted, $pageHeading, $workDir);
                        $done = $res['ok'];
                    }
                    if (!$done && $kind === 'docx') {
                        $paragraphs = pdf_docx_paragraphs($file);
                        if ($paragraphs !== null) {
                            pdf_add_docx_text_pages($pdf, $pageHeading, $paragraphs);
                            $done = true;
                        }
                    }
                }
                if (!$done) {
                    pdf_notice_page($pdf, $pageHeading, 'This document could not be embedded into the PDF.');
                }
                $renderedAny = true;
            }
        }

        if (!$renderedAny) {
            $pdf->AddPage('P', 'A4');
            pdf_notice_page($pdf, 'No Resident Records', 'There are no submitted resident records matching the selected filters.');
        }

        $bytes = $pdf->Output('S');
        return [
            'ok' => true,
            'bytes' => $bytes,
            'pages' => $pdf->PageNo(),
            'residents' => count($includedRequests),
        ];
    } catch (Throwable $e) {
        error_log('pdf_compile_residents_bundle failed: ' . $e->getMessage());
        return ['ok' => false, 'error' => 'Could not generate the combined PDF.'];
    } finally {
        pdf_remove_dir($workDir);
    }
}
