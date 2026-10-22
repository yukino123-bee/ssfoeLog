<?php
/**
 * Standard report PDF (A4 landscape).
 *
 * Every report has the same parts, in this order:
 *   header on each page (office, report title, report number)
 *   report details (number, period, filters, generated on/by, record count)
 *   summary (counts by program and status)
 *   detail table (numbered rows, header repeats on each page, total line)
 *   signature block (Prepared by / Noted by / Approved by)
 *   footer on each page (confidentiality notice, page X of Y)
 */

require_once __DIR__ . '/pdf_compiler.php'; // pdf_text()

function report_status_label(string $status): string {
    return ['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'completed' => 'Reviewed'][$status] ?? ucfirst($status);
}

/** Unique, traceable report number, e.g. CAS-20261022-133005-7F3A. */
function report_new_number(): string {
    return 'CAS-' . date('Ymd-His') . '-' . strtoupper(bin2hex(random_bytes(2)));
}

class StandardReportPdf extends FPDF {
    public string $officeName = '';
    public string $officeSub = '';
    public string $reportTitle = '';
    public string $reportNumber = '';
    public string $logoPath = '';

    public function Header() {
        $left = 15;
        if ($this->logoPath !== '' && is_file($this->logoPath)) {
            $this->Image($this->logoPath, $left, 8, 16, 16);
            $left += 20;
        }
        $this->SetXY($left, 8);
        $this->SetFont('Helvetica', 'B', 13);
        $this->SetTextColor(136, 19, 55);
        $this->Cell(160, 6, pdf_text($this->officeName), 0, 2, 'L');
        $this->SetFont('Helvetica', '', 9);
        $this->SetTextColor(90, 90, 90);
        $this->Cell(160, 5, pdf_text($this->officeSub), 0, 0, 'L');

        $this->SetXY(-95, 8);
        $this->SetFont('Helvetica', 'B', 11);
        $this->SetTextColor(30, 30, 30);
        $this->Cell(80, 6, pdf_text($this->reportTitle), 0, 2, 'R');
        $this->SetFont('Helvetica', '', 9);
        $this->SetTextColor(90, 90, 90);
        $this->Cell(80, 5, pdf_text('Report No. ' . $this->reportNumber), 0, 0, 'R');

        $this->SetDrawColor(136, 19, 55);
        $this->SetLineWidth(0.6);
        $this->Line(15, 26, $this->GetPageWidth() - 15, 26);
        $this->SetLineWidth(0.2);
        $this->SetY(30);
    }

    public function Footer() {
        $this->SetY(-14);
        $this->SetDrawColor(200, 200, 200);
        $this->Line(15, $this->GetY(), $this->GetPageWidth() - 15, $this->GetY());
        $this->SetFont('Helvetica', '', 7.5);
        $this->SetTextColor(120, 120, 120);
        $this->SetY(-12);
        $this->Cell(200, 4, pdf_text('CONFIDENTIAL - contains personal information of applicants. For official use only. Do not share or copy without authority.'), 0, 0, 'L');
        $this->Cell(0, 4, pdf_text('Page ' . $this->PageNo() . ' of {nb}'), 0, 0, 'R');
    }

    /** Cut text so it fits a cell, adding "..." when shortened. */
    public function fit(string $text, float $width): string {
        $text = pdf_text($text);
        if ($this->GetStringWidth($text) <= $width - 2) {
            return $text;
        }
        while ($text !== '' && $this->GetStringWidth($text . '...') > $width - 2) {
            $text = substr($text, 0, -1);
        }
        return $text . '...';
    }
}

/** Flatten the transparent logo onto white (FPDF cannot read alpha PNGs). Returns a temp file path or ''. */
function report_logo_path(): string {
    $src = ROOT_PATH . '/public/assets/images/ssfo-logo.png';
    if (!is_file($src) || !function_exists('imagecreatefrompng')) {
        return '';
    }
    $img = @imagecreatefrompng($src);
    if (!$img) {
        return '';
    }
    $size = 160;
    $flat = imagecreatetruecolor($size, $size);
    imagefill($flat, 0, 0, imagecolorallocate($flat, 255, 255, 255));
    imagecopyresampled($flat, $img, 0, 0, 0, 0, $size, $size, imagesx($img), imagesy($img));
    $dir = ROOT_PATH . '/storage/tmp';
    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
    }
    $path = $dir . '/report_logo_' . bin2hex(random_bytes(4)) . '.jpg';
    imagejpeg($flat, $path, 90);
    imagedestroy($img);
    imagedestroy($flat);
    return is_file($path) ? $path : '';
}

/**
 * Build the PDF and return its bytes.
 *
 * $meta:    number, title, period (text), filters (text), generated_at, generated_by, office, office_sub
 * $summary: ['programs' => [type => [total,pending,approved,rejected,completed]], 'totals' => [...]]
 * $rows:    request rows (reference_number, fullname, email, request_type, status, created_at)
 */
function report_pdf_build(array $meta, array $summary, array $rows): string {
    $logo = report_logo_path();

    $pdf = new StandardReportPdf('L', 'mm', 'A4');
    $pdf->officeName = (string) $meta['office'];
    $pdf->officeSub = (string) $meta['office_sub'];
    $pdf->reportTitle = (string) $meta['title'];
    $pdf->reportNumber = (string) $meta['number'];
    $pdf->logoPath = $logo;
    $pdf->SetMargins(15, 30, 15);
    $pdf->SetAutoPageBreak(true, 20);
    $pdf->SetTitle(pdf_text($meta['title'] . ' ' . $meta['number']));
    $pdf->SetAuthor(pdf_text($meta['generated_by']));
    $pdf->AliasNbPages('{nb}');
    $pdf->AddPage();

    // ---- Report details ----------------------------------------------------
    $pdf->SetFont('Helvetica', 'B', 10);
    $pdf->SetTextColor(30, 30, 30);
    $pdf->Cell(0, 6, 'REPORT DETAILS', 0, 1);
    $details = [
        ['Report number', $meta['number']],
        ['Reporting period', $meta['period']],
        ['Filters applied', $meta['filters']],
        ['Date generated', $meta['generated_at']],
        ['Prepared by', $meta['generated_by']],
        ['Total records', (string) count($rows)],
    ];
    $pdf->SetDrawColor(210, 210, 210);
    foreach ($details as [$label, $value]) {
        $pdf->SetFont('Helvetica', 'B', 9);
        $pdf->SetFillColor(247, 244, 245);
        $pdf->Cell(45, 6, pdf_text($label), 1, 0, 'L', true);
        $pdf->SetFont('Helvetica', '', 9);
        $pdf->Cell(222, 6, $pdf->fit((string) $value, 222), 1, 1, 'L');
    }
    $pdf->Ln(5);

    // ---- Summary ------------------------------------------------------------
    $pdf->SetFont('Helvetica', 'B', 10);
    $pdf->Cell(0, 6, 'SUMMARY', 0, 1);
    $cols = [['Program', 70], ['Total', 37], ['Pending', 40], ['Approved', 40], ['Rejected', 40], ['Reviewed', 40]];
    $pdf->SetFont('Helvetica', 'B', 9);
    $pdf->SetFillColor(136, 19, 55);
    $pdf->SetTextColor(255, 255, 255);
    foreach ($cols as [$name, $w]) {
        $pdf->Cell($w, 7, $name, 1, 0, $name === 'Program' ? 'L' : 'C', true);
    }
    $pdf->Ln();
    $pdf->SetTextColor(30, 30, 30);
    $pdf->SetFont('Helvetica', '', 9);
    foreach ($summary['programs'] as $type => $c) {
        $pdf->Cell(70, 6.5, ucfirst($type), 1);
        foreach (['total', 'pending', 'approved', 'rejected', 'completed'] as $k) {
            $pdf->Cell($k === 'total' ? 37 : 40, 6.5, (string) $c[$k], 1, 0, 'C');
        }
        $pdf->Ln();
    }
    $t = $summary['totals'];
    $pdf->SetFont('Helvetica', 'B', 9);
    $pdf->SetFillColor(247, 244, 245);
    $pdf->Cell(70, 7, 'TOTAL', 1, 0, 'L', true);
    foreach (['total', 'pending', 'approved', 'rejected', 'completed'] as $k) {
        $pdf->Cell($k === 'total' ? 37 : 40, 7, (string) $t[$k], 1, 0, 'C', true);
    }
    $pdf->Ln(10);

    // ---- Detail table -------------------------------------------------------
    $widths = [12, 42, 55, 65, 30, 25, 38]; // = 267
    $heads = ['No.', 'Reference No.', 'Applicant', 'Email', 'Program', 'Status', 'Date submitted'];
    $drawHead = function () use ($pdf, $widths, $heads) {
        $pdf->SetFont('Helvetica', 'B', 9);
        $pdf->SetFillColor(136, 19, 55);
        $pdf->SetTextColor(255, 255, 255);
        foreach ($heads as $i => $h) {
            $pdf->Cell($widths[$i], 7, $h, 1, 0, $i === 0 ? 'C' : 'L', true);
        }
        $pdf->Ln();
        $pdf->SetTextColor(30, 30, 30);
    };

    $pdf->SetFont('Helvetica', 'B', 10);
    $pdf->Cell(0, 6, 'DETAILED LIST', 0, 1);
    $drawHead();
    $pdf->SetFont('Helvetica', '', 8.5);
    if (!$rows) {
        $pdf->Cell(array_sum($widths), 8, 'No records match the selected filters.', 1, 1, 'C');
    }
    foreach ($rows as $n => $r) {
        if ($pdf->GetY() > $pdf->GetPageHeight() - 28) {
            $pdf->AddPage();
            $drawHead();
            $pdf->SetFont('Helvetica', '', 8.5);
        }
        $pdf->SetFillColor($n % 2 ? 250 : 255, $n % 2 ? 247 : 255, $n % 2 ? 248 : 255);
        $cells = [
            (string) ($n + 1),
            (string) ($r['reference_number'] ?? ''),
            (string) ($r['fullname'] ?? ''),
            (string) ($r['email'] ?? ''),
            ucfirst((string) ($r['request_type'] ?? '')),
            report_status_label((string) ($r['status'] ?? '')),
            !empty($r['created_at']) ? date('M j, Y g:i A', strtotime($r['created_at'])) : '',
        ];
        foreach ($cells as $i => $text) {
            $pdf->Cell($widths[$i], 6.5, $pdf->fit($text, $widths[$i]), 1, 0, $i === 0 ? 'C' : 'L', true);
        }
        $pdf->Ln();
    }
    $pdf->SetFont('Helvetica', 'B', 9);
    $pdf->Cell(array_sum($widths), 7, 'Total records: ' . count($rows) . '   -   *** End of report ***', 1, 1, 'R');

    // ---- Signatures -----------------------------------------------------------
    if ($pdf->GetY() > $pdf->GetPageHeight() - 55) {
        $pdf->AddPage();
    }
    $pdf->Ln(12);
    $y = $pdf->GetY();
    $blocks = [['Prepared by:', $meta['generated_by']], ['Noted by:', ''], ['Approved by:', '']];
    foreach ($blocks as $i => [$label, $name]) {
        $x = 15 + $i * 92;
        $pdf->SetXY($x, $y);
        $pdf->SetFont('Helvetica', '', 9);
        $pdf->Cell(80, 5, $label, 0, 2);
        $pdf->Ln(9);
        $pdf->SetX($x);
        $pdf->SetFont('Helvetica', 'B', 9);
        $pdf->Cell(80, 5, $pdf->fit((string) $name, 80), 'T', 2, 'C');
        $pdf->SetX($x);
        $pdf->SetFont('Helvetica', '', 8);
        $pdf->SetTextColor(110, 110, 110);
        $pdf->Cell(80, 4, $i === 0 ? 'Signature over printed name' : 'Name, position and date', 0, 0, 'C');
        $pdf->SetTextColor(30, 30, 30);
    }

    $bytes = $pdf->Output('S');
    if ($logo !== '') {
        @unlink($logo);
    }
    return $bytes;
}
