<?php
/**
 * AdminController - Handles administrative tasks
 */

class AdminController {
    
    public function dashboard() {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        
        require_once APP_PATH . '/models/Request.php';
        $requestModel = new Request();
        $stats = $requestModel->getStats();
        
        // Ensure standard keys exist in stats to prevent view errors
        $stats['total'] = $stats['total'] ?? 0;
        $stats['pending'] = $stats['pending'] ?? 0;
        $stats['approved'] = $stats['approved'] ?? 0;
        $stats['rejected'] = $stats['rejected'] ?? 0;
        $stats['completed'] = $stats['completed'] ?? 0;
        if (!isset($stats['by_type'])) $stats['by_type'] = [];
        
        // Ensure program breakdown keys exist
        $types = ['educational', 'medical', 'burial', 'employment', 'transportation'];
        foreach($types as $t) {
            if(!isset($stats['by_type'][$t])) $stats['by_type'][$t] = 0;
        }

        $res = $requestModel->getAll();
        $all_requests = [];
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $all_requests[] = $row;
            }
        }
        
        $recent_requests = array_slice($all_requests, 0, 5);

        $db = get_db_connection();
        $r = $db->query("SELECT COUNT(DISTINCT email) AS cnt FROM requests WHERE DATE(created_at) = CURDATE()");
        $active_today = ($r && ($row = $r->fetch_assoc())) ? (int)$row['cnt'] : 0;

        $r2 = $db->query("SELECT COUNT(*) AS cnt FROM requests WHERE created_at >= DATE_FORMAT(NOW(), '%Y-%m-01')");
        $new_clients_month = ($r2 && ($row = $r2->fetch_assoc())) ? (int)$row['cnt'] : 0;

        $r3 = $db->query("SELECT COUNT(*) AS c FROM requests WHERE created_at >= DATE_FORMAT(NOW(), '%Y-%m-01')");
        $submissions_this_month = ($r3 && ($row = $r3->fetch_assoc())) ? (int)$row['c'] : 0;
        $r4 = $db->query("SELECT COUNT(*) AS c FROM requests WHERE created_at >= DATE_FORMAT(DATE_SUB(NOW(), INTERVAL 1 MONTH), '%Y-%m-01') AND created_at < DATE_FORMAT(NOW(), '%Y-%m-01')");
        $submissions_last_month = ($r4 && ($row = $r4->fetch_assoc())) ? (int)$row['c'] : 0;
        if ($submissions_last_month > 0) {
            $mom_submissions_pct = round((($submissions_this_month - $submissions_last_month) / $submissions_last_month) * 100, 1);
        } else {
            $mom_submissions_pct = $submissions_this_month > 0 ? 100.0 : 0.0;
        }

        $program_breakdown = [];
        foreach ($types as $t) {
            $program_breakdown[$t] = ['total' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0, 'completed' => 0];
        }
        $rb = $db->query("SELECT request_type, status, COUNT(*) AS c FROM requests GROUP BY request_type, status");
        if ($rb) {
            while ($row = $rb->fetch_assoc()) {
                $t = $row['request_type'];
                $st = strtolower($row['status']);
                if (!isset($program_breakdown[$t]) || !isset($program_breakdown[$t][$st])) {
                    continue;
                }
                $program_breakdown[$t][$st] = (int)$row['c'];
                $program_breakdown[$t]['total'] += (int)$row['c'];
            }
        }


        $title = "Admin Dashboard - " . APP_NAME;
        require_once APP_PATH . '/views/admin/dashboard.php';
    }

    public function requests() {
        $filter_type = $_GET['type'] ?? 'all';
        
        require_once APP_PATH . '/models/Request.php';
        $requestModel = new Request();
        $res = $requestModel->getAll();
        $all_requests = [];
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $all_requests[] = $row;
            }
        }

        $requests = $all_requests;
        // Server-side filtering removed to allow JS-based tab switching with all data
        // $if ($filter_type !== 'all' && !empty($filter_type)) { ... }

        $title = ucfirst($filter_type) . " Requests - " . APP_NAME;
        require_once APP_PATH . '/views/admin/requests.php';
    }

    public function viewRequest() {
        $id = $_GET['id'] ?? null;
        if (!$id) {
            redirect(base_url('admin/requests'));
        }

        require_once APP_PATH . '/models/Request.php';
        $requestModel = new Request();
        $request = $requestModel->getById($id);
        
        if (!$request) {
            redirect(base_url('admin/requests'));
        }

        $this->audit('REQUEST_VIEWED', ['reference' => $request['reference_number'] ?? ''], 'request', (int) $id);

        $logs = [];
        $logRes = $requestModel->getLogsByRequestId($id);
        if ($logRes) {
            while ($row = $logRes->fetch_assoc()) {
                $logs[] = $row;
            }
        }

        $title = "Request Details - " . APP_NAME;
        require_once APP_PATH . '/views/admin/request_view.php';
    }

    public function systemStatus() {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = $_POST['action'] ?? '';

            if ($action === 'toggle_maintenance') {
                $mode = isset($_POST['maintenance']) && $_POST['maintenance'] === 'on' ? '1' : '0';
                file_put_contents(ROOT_PATH . '/storage/maintenance.flag', $mode);
                $this->audit($mode === '1' ? 'WEBSITE_PAUSED' : 'WEBSITE_REOPENED');
                $_SESSION['success_message'] = $mode === '1' ? 'The public website is now paused. Applicants will see a "we will be back soon" message.' : 'The public website is open again.';
            }

            header('Location: ' . base_url('admin/system-status'));
            exit;
        }

        $maintenanceMode = file_exists(ROOT_PATH . '/storage/maintenance.flag') && file_get_contents(ROOT_PATH . '/storage/maintenance.flag') === '1';

        $title = 'Website Settings - ' . APP_NAME;
        require_once APP_PATH . '/views/admin/system_status.php';
    }

    // ---------------------------------------------------------------------
    // Database backup & recovery (logic in app/helpers/backup.php)
    // ---------------------------------------------------------------------

    /** Record an admin action for the Account Security activity log (no personal data in details). */
    private function audit(string $action, array $details = [], string $type = 'admin', int $id = 0): void {
        audit_event((int) ($_SESSION['user_id'] ?? 0), $action, $details, $type, $id);
    }

    private function auditBackup(string $action, array $details): void {
        try {
            require_once APP_PATH . '/models/AuditLog.php';
            (new AuditLog())->log((int) ($_SESSION['user_id'] ?? 0) ?: null, $action, 'database_backup', null, json_encode($details));
        } catch (\Throwable $e) {
            error_log('Backup audit log failed: ' . $e->getMessage());
        }
    }

    public function backups() {
        require_once APP_PATH . '/helpers/backup.php';

        $backups = backup_list();
        $dbInfo = ['name' => DB_NAME, 'tables' => 0, 'size' => 0];
        try {
            $db = get_db_connection();
            $stmt = $db->prepare("SELECT COUNT(*) AS t, COALESCE(SUM(data_length + index_length), 0) AS s FROM information_schema.tables WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE'");
            $stmt->execute();
            if ($row = $stmt->get_result()->fetch_assoc()) {
                $dbInfo['tables'] = (int) $row['t'];
                $dbInfo['size'] = (int) $row['s'];
            }
        } catch (\Throwable $e) {
            error_log('Backups page: could not read database size: ' . $e->getMessage());
        }

        $title = 'Backup & Restore - ' . APP_NAME;
        require_once APP_PATH . '/views/admin/backups.php';
    }

    public function createBackup() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect(base_url('admin/backups'));
        }
        require_once APP_PATH . '/helpers/backup.php';

        $result = backup_create('manual');
        if ($result['ok']) {
            $_SESSION['success_message'] = 'Your backup was saved successfully.';
            $this->auditBackup('BACKUP_CREATED', ['file' => $result['file']]);
        } else {
            error_log('Backup failed: ' . $result['error']);
            $_SESSION['error_message'] = 'The backup could not be saved. Please try again, and contact your IT support if it keeps happening.';
        }
        redirect(base_url('admin/backups'));
    }

    public function downloadBackup() {
        require_once APP_PATH . '/helpers/backup.php';

        $name = is_string($_GET['file'] ?? null) ? $_GET['file'] : '';
        $path = backup_path($name);
        if ($path === null) {
            http_response_code(404);
            exit('Backup not found.');
        }

        $this->auditBackup('BACKUP_DOWNLOADED', ['file' => $name]);
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/octet-stream');
        header("Content-Disposition: attachment; filename*=UTF-8''" . rawurlencode($name));
        header('Content-Length: ' . filesize($path));
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        exit;
    }

    public function deleteBackup() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect(base_url('admin/backups'));
        }
        require_once APP_PATH . '/helpers/backup.php';

        $name = is_string($_POST['file'] ?? null) ? $_POST['file'] : '';
        if (backup_delete($name)) {
            $_SESSION['success_message'] = 'The backup was deleted.';
            $this->auditBackup('BACKUP_DELETED', ['file' => $name]);
        } else {
            $_SESSION['error_message'] = 'That backup could not be deleted.';
        }
        redirect(base_url('admin/backups'));
    }

    public function restoreBackup() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect(base_url('admin/backups'));
        }
        require_once APP_PATH . '/helpers/backup.php';

        $name = is_string($_POST['file'] ?? null) ? $_POST['file'] : '';
        $confirm = is_string($_POST['confirm'] ?? null) ? trim($_POST['confirm']) : '';
        $path = backup_path($name);

        if ($path === null) {
            $_SESSION['error_message'] = 'That backup could not be found.';
        } elseif (strtoupper($confirm) !== 'RESTORE') {
            $_SESSION['error_message'] = 'Nothing was changed. To restore, type the word RESTORE in the box.';
        } else {
            $result = backup_restore($path);
            if ($result['ok']) {
                $_SESSION['success_message'] = 'Done! Your information was restored from the backup. A safety copy of what you had before is saved in the list below, in case you need to undo this.';
            } else {
                error_log('Restore failed: ' . $result['error']);
                $_SESSION['error_message'] = 'The restore could not be completed.'
                    . (!empty($result['pre_restore']) ? ' A safety copy of your information from before is saved in the list below.' : ' Nothing was changed.')
                    . ' Please contact your IT support.';
            }
            $this->auditBackup($result['ok'] ? 'BACKUP_RESTORED' : 'BACKUP_RESTORE_FAILED', ['file' => $name, 'pre_restore' => $result['pre_restore'] ?? null]);
        }
        redirect(base_url('admin/backups'));
    }

    public function uploadBackup() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect(base_url('admin/backups'));
        }
        require_once APP_PATH . '/helpers/backup.php';

        $file = $_FILES['backup_file'] ?? null;
        $maxBytes = 200 * 1024 * 1024;
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $_SESSION['error_message'] = 'The file could not be added. It may be too large. Please try again or ask your IT support for help.';
        } elseif (!is_uploaded_file($file['tmp_name']) || $file['size'] <= 0 || $file['size'] > $maxBytes) {
            $_SESSION['error_message'] = 'That file is empty or too large (the limit is 200 MB).';
        } else {
            $check = backup_validate_file($file['tmp_name']);
            if (!$check['ok']) {
                error_log('Backup upload rejected: ' . $check['error']);
                $_SESSION['error_message'] = 'That file is not a complete backup made by this system, so it was not added.';
            } else {
                $name = 'cas_backup_' . date('Ymd_His') . '_uploaded.sql';
                for ($i = 2; file_exists(backup_dir() . '/' . $name); $i++) {
                    $name = 'cas_backup_' . date('Ymd_His') . '_uploaded_' . $i . '.sql';
                }
                if (move_uploaded_file($file['tmp_name'], backup_dir() . '/' . $name)) {
                    @chmod(backup_dir() . '/' . $name, 0640);
                    $_SESSION['success_message'] = 'The backup was added to your list. Press "Restore" next to it if you want to use it.';
                    $this->auditBackup('BACKUP_UPLOADED', ['file' => $name]);
                } else {
                    $_SESSION['error_message'] = 'The file could not be saved. Please try again.';
                }
            }
        }
        redirect(base_url('admin/backups'));
    }

    /** Reporting period from the query string (Y-m-d dates, swapped if reversed). */
    private function reportPeriod(): array {
        $from = is_string($_GET['date_from'] ?? null) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['date_from']) ? $_GET['date_from'] : '';
        $to = is_string($_GET['date_to'] ?? null) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['date_to']) ? $_GET['date_to'] : '';
        if ($from !== '' && $to !== '' && $from > $to) {
            [$from, $to] = [$to, $from];
        }
        return [$from, $to];
    }

    private function filterByPeriod(array $rows, string $from, string $to): array {
        if ($from === '' && $to === '') {
            return $rows;
        }
        return array_values(array_filter($rows, function ($r) use ($from, $to) {
            $day = substr((string) ($r['created_at'] ?? ''), 0, 10);
            return ($from === '' || $day >= $from) && ($to === '' || $day <= $to);
        }));
    }

    private function reportPeriodText(string $from, string $to): string {
        $fmt = fn($d) => date('F j, Y', strtotime($d));
        if ($from !== '' && $to !== '') {
            return $fmt($from) . ' to ' . $fmt($to);
        }
        if ($from !== '') {
            return 'From ' . $fmt($from);
        }
        if ($to !== '') {
            return 'Up to ' . $fmt($to);
        }
        return 'All dates';
    }

    public function reports() {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        require_once APP_PATH . '/models/Request.php';
        $requestModel = new Request();
        $stats = $requestModel->getStats();
        
        $stats['total'] = $stats['total'] ?? 0;
        $stats['pending'] = $stats['pending'] ?? 0;
        $stats['approved'] = $stats['approved'] ?? 0;
        $stats['rejected'] = $stats['rejected'] ?? 0;
        $stats['completed'] = $stats['completed'] ?? 0;
        if (!isset($stats['by_type'])) $stats['by_type'] = [];
        
        $res = $requestModel->getAll();
        $all_requests = [];
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $all_requests[] = $row;
            }
        }

        [$date_from, $date_to] = $this->reportPeriod();
        $all_requests = $this->filterByPeriod($all_requests, $date_from, $date_to);

        $report_type = $_GET['report_type'] ?? 'individual';

        // REPORT 1: Individual search
        $individual_search = trim($_GET['search'] ?? '');
        $individual_results = [];
        if ($individual_search !== '') {
            $individual_results = array_values(array_filter($all_requests, function($r) use ($individual_search) {
                return stripos($r['fullname'], $individual_search) !== false
                    || stripos($r['email'], $individual_search) !== false;
            }));
        }

        // REPORT 2: Per Program
        $program_filter  = $_GET['program'] ?? 'all';
        $program_status  = $_GET['prog_status'] ?? 'all';
        $program_types   = ['educational','medical','burial','employment','transportation'];
        $program_data    = [];
        foreach ($program_types as $pt) {
            $rows = array_values(array_filter($all_requests, fn($r) => $r['request_type'] === $pt));
            $program_data[$pt] = [
                'total'     => count($rows),
                'pending'   => count(array_filter($rows, fn($r) => $r['status']==='pending')),
                'approved'  => count(array_filter($rows, fn($r) => $r['status']==='approved')),
                'rejected'  => count(array_filter($rows, fn($r) => $r['status']==='rejected')),
                'completed' => count(array_filter($rows, fn($r) => $r['status']==='completed')),
                'rows'      => $rows,
            ];
        }
        $program_requests = $all_requests;
        if ($program_filter !== 'all') {
            $program_requests = array_values(array_filter($program_requests, fn($r) => $r['request_type'] === $program_filter));
        }
        if ($program_status !== 'all') {
            $program_requests = array_values(array_filter($program_requests, fn($r) => $r['status'] === $program_status));
        }

        // Legacy (keep for backwards compat)
        $filters  = ['type'=>'all','status'=>'all','date_from'=>'','date_to'=>''];
        $requests = $all_requests;

        $title = "Reports & Analytics - " . APP_NAME;
        require_once APP_PATH . '/views/admin/reports.php';
    }

    public function exportCSV() { $this->exportReport(); }

    public function exportReport() {
        if (session_status() === PHP_SESSION_NONE) { @session_start(); }
        $report_type = $_GET['report_type'] ?? 'individual';
        $format      = $_GET['format']      ?? 'excel';
        
        require_once APP_PATH . '/models/Request.php';
        $requestModel = new Request();
        $res = $requestModel->getAll();
        $all_requests = [];
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $all_requests[] = $row;
            }
        }
        
        [$date_from, $date_to] = $this->reportPeriod();
        $all_requests = $this->filterByPeriod($all_requests, $date_from, $date_to);

        $data = $all_requests;
        if ($report_type === 'individual' && !empty($_GET['search'])) {
            $s = $_GET['search'];
            $data = array_values(array_filter($data, fn($r) => stripos($r['fullname'],$s)!==false || stripos($r['email'],$s)!==false));
        }
        if ($report_type === 'program' && !empty($_GET['program']) && $_GET['program'] !== 'all') {
            $data = array_values(array_filter($data, fn($r) => $r['request_type'] === $_GET['program']));
        }
        if ($report_type === 'program' && !empty($_GET['prog_status']) && $_GET['prog_status'] !== 'all') {
            $data = array_values(array_filter($data, fn($r) => $r['status'] === $_GET['prog_status']));
        }
        $filename = 'communifund_assistance_' . $report_type . '_report_' . date('Y-m-d');
        require_once APP_PATH . '/helpers/report_pdf.php';
        $reportNo = report_new_number();
        $this->audit('DATA_EXPORTED', ['what' => 'Applications report', 'report' => (string) $report_type, 'format' => (string) $format, 'rows' => count($data), 'report_no' => $reportNo]);
        if ($format === 'pdf') {
            $filters = $report_type === 'program'
                ? 'Program: ' . (($_GET['program'] ?? 'all') === 'all' || empty($_GET['program']) ? 'All' : ucfirst((string) $_GET['program']))
                    . '; Status: ' . (($_GET['prog_status'] ?? 'all') === 'all' || empty($_GET['prog_status']) ? 'All' : report_status_label((string) $_GET['prog_status']))
                : (!empty($_GET['search']) ? 'Name or email contains: "' . mb_substr((string) $_GET['search'], 0, 60) . '"' : 'None (all applicants)');
            $blank = ['total' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0, 'completed' => 0];
            $summary = ['programs' => [], 'totals' => $blank];
            foreach (['educational', 'medical', 'burial', 'employment', 'transportation'] as $pt) {
                $summary['programs'][$pt] = $blank;
            }
            foreach ($data as $r) {
                $pt = $r['request_type'] ?? '';
                if (!isset($summary['programs'][$pt])) {
                    continue;
                }
                $summary['programs'][$pt]['total']++;
                $summary['totals']['total']++;
                if (isset($blank[$r['status'] ?? ''])) {
                    $summary['programs'][$pt][$r['status']]++;
                    $summary['totals'][$r['status']]++;
                }
            }
            $bytes = report_pdf_build([
                'office' => app_env('REPORT_OFFICE_NAME', APP_NAME),
                'office_sub' => app_env('REPORT_OFFICE_SUBTITLE', 'Assistance Programs Office'),
                'title' => $report_type === 'program' ? 'Applications by Program Report' : 'Individual Applicant Report',
                'number' => $reportNo,
                'period' => $this->reportPeriodText($date_from, $date_to),
                'filters' => $filters,
                'generated_at' => date('F j, Y \a\t g:i A'),
                'generated_by' => (string) ($_SESSION['user_fullname'] ?? 'Administrator'),
            ], $summary, $data);
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="' . $reportNo . '_' . $report_type . '.pdf"');
            header('Content-Length: ' . strlen($bytes));
            header('X-Content-Type-Options: nosniff');
            echo $bytes;
            exit;
        }
        if ($format === 'html') {
            $title = "Exported Report - " . APP_NAME;
            require_once APP_PATH . '/views/admin/report_export_view.php';
            exit;
        } elseif ($format === 'excel') {
            header('Content-Type: application/vnd.ms-excel; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $filename . '.xls"');
            header('Cache-Control: max-age=0');
            echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel">';
            echo '<head><meta charset="UTF-8"></head><body>';
            echo '<table border="1"><thead><tr>';
            foreach (['ID','Full Name','Email','Request Type','Status','Date Submitted'] as $h) {
                echo '<th style="background:#d32f2f;color:#fff;font-weight:bold;padding:6px 12px;">'.htmlspecialchars($h).'</th>';
            }
            echo '</tr></thead><tbody>';
            foreach ($data as $row) {
                echo '<tr>';
                echo '<td style="padding:5px 10px;">'.(int) $row['id'].'</td>';
                echo '<td style="padding:5px 10px;">'.htmlspecialchars(spreadsheet_safe_value($row['fullname'])).'</td>';
                echo '<td style="padding:5px 10px;">'.htmlspecialchars(spreadsheet_safe_value($row['email'])).'</td>';
                echo '<td style="padding:5px 10px;">'.htmlspecialchars(ucfirst($row['request_type'])).'</td>';
                echo '<td style="padding:5px 10px;">'.htmlspecialchars(ucfirst($row['status'])).'</td>';
                echo '<td style="padding:5px 10px;">'.htmlspecialchars(date('M d, Y', strtotime($row['created_at']))).'</td>';
                echo '</tr>';
            }
            echo '</tbody></table></body></html>';
        } else {
            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="'.$filename.'.csv"');
            $output = fopen('php://output', 'w');
            fputcsv($output, ['ID','Full Name','Email','Request Type','Status','Date Submitted']);
            foreach ($data as $row) {
                fputcsv($output, array_map('spreadsheet_safe_value', [
                    $row['id'], $row['fullname'], $row['email'], $row['request_type'], $row['status'], $row['created_at']
                ]));
            }
            fclose($output);
        }
        exit;
    }


    public function exportLogsCSV() {
        if (session_status() === PHP_SESSION_NONE) { @session_start(); }
        
        $db = get_db_connection();
        $dateFilter = $_GET['date'] ?? '';
        
        $where = "1=1";
        $dateValid = is_string($dateFilter) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFilter);
        if ($dateValid) {
            $where .= " AND DATE(l.created_at) = ?";
        }

        $sql = "SELECT l.id, l.created_at, r.fullname as applicant, r.request_type, 
                       u.fullname as admin_name, l.status_from as old_status, l.status_to as new_status, l.remarks
                FROM request_logs l
                LEFT JOIN requests r ON l.request_id = r.id
                LEFT JOIN users u ON l.action_by = u.id
                WHERE $where
                ORDER BY l.created_at DESC";
                
        $stmt = $db->prepare($sql);
        if ($dateValid) {
            $stmt->bind_param('s', $dateFilter);
        }
        $stmt->execute();
        $res = $stmt->get_result();

        $filename = 'communifund_assistance_request_logs_' . date('Y-m-d_H-i-s') . '.csv';
        $this->audit('DATA_EXPORTED', ['what' => 'Status change history', 'format' => 'csv', 'rows' => $res ? $res->num_rows : 0]);

        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $output = fopen('php://output', 'w');
        fputcsv($output, ['Log ID', 'Date & Time', 'Applicant', 'Program', 'Processed By', 'Old Status', 'New Status', 'Remarks']);

        if ($res) {
            while ($row = $res->fetch_assoc()) {
                fputcsv($output, array_map('spreadsheet_safe_value', [
                    $row['id'],
                    $row['created_at'],
                    $row['applicant'],
                    $row['request_type'],
                    $row['admin_name'],
                    $row['old_status'],
                    $row['new_status'],
                    $row['remarks']
                ]));
            }
        }

        fclose($output);
        exit;
    }

    public function updateStatus() {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        
        $id = $_POST['id'] ?? null;
        $status = $_POST['status'] ?? null;
        $remarks = $_POST['remarks'] ?? 'Status updated by administrator';
        $adminId = $_SESSION['user_id'] ?? 0;
        
        if ($id && $status) {
            require_once APP_PATH . '/models/Request.php';
            $requestModel = new Request();
            
            // Get request details before updating
            $request = $requestModel->getById((int) $id);
            if (!$request) {
                $_SESSION['error_message'] = "That request could not be found.";
                redirect(base_url('admin/requests'));
            }
            $oldStatus = $request['status'] ?? null;
            $labels = ['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'completed' => 'Reviewed'];

            if ($status === $oldStatus) {
                $_SESSION['success_message'] = 'This application is already marked ' . ($labels[$status] ?? 'with that status') . '. Nothing was changed and the applicant was not contacted again.';
                header('Location: ' . base_url('admin/requests/view?id=' . (int) $id));
                exit;
            }
            if (!in_array($status, Request::allowedNextStatuses($oldStatus), true)) {
                $_SESSION['error_message'] = 'An application that is ' . ($labels[$oldStatus] ?? 'in this state') . ' cannot be changed to ' . ($labels[$status] ?? 'that status') . '.';
                header('Location: ' . base_url('admin/requests/view?id=' . (int) $id));
                exit;
            }

            if ($requestModel->changeStatus((int) $id, $oldStatus, $status)) {
                // Log the change
                $requestModel->logStatusChange($id, $adminId, $oldStatus, $status, $remarks);
                audit_event((int) $adminId, 'REQUEST_STATUS_CHANGED', ['from' => $oldStatus, 'to' => $status], 'request', (int) $id);
                
                $_SESSION['success_message'] = "Status updated successfully";
                
                // Email notification
                if ($request && !empty($request['email'])) {
                    require_once APP_PATH . '/helpers/email.php';
                    if ($status === 'approved') {
                        send_approval_notice($request['email'], $request['fullname'], $request['request_type'], $id, $request['reference_number']);
                    } else {
                        notify_client_status_update($request['email'], $request['fullname'], $request['request_type'], $status, $request['reference_number']);
                    }
                }

                // SMS notification
                $reqDetails = is_string($request['details'] ?? null) ? json_decode($request['details'], true) : ($request['details'] ?? []);
                $contactNumber = $request['contact'] ?? $request['phone'] ?? $reqDetails['contact'] ?? $reqDetails['phone'] ?? $reqDetails['driverContact'] ?? null;
                if ($request && !empty($contactNumber) && defined('SMS_ENABLED') && SMS_ENABLED) {
                    require_once APP_PATH . '/helpers/sms.php';
                    notify_client_status_sms($contactNumber, $request['fullname'], $request['request_type'], $status, $request['reference_number'] ?? '');
                }
            } else {
                $_SESSION['error_message'] = "The status could not be changed. Someone else may have just updated this application - please check and try again.";
            }
        } else {
            $_SESSION['error_message'] = "Invalid request parameters";
        }
        
        header('Location: ' . base_url('admin/requests/view?id=' . (int) $id));
        exit;
    }


    public function programs() {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        require_once APP_PATH . '/models/Program.php';
        $programModel = new Program();

        $allPrograms = $programModel->getAllWithStats();

        $title = "Program Management - " . APP_NAME;
        require_once APP_PATH . '/views/admin/programs.php';
    }

    public function announcements() {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        require_once APP_PATH . '/models/Announcement.php';
        $announcementModel = new Announcement();

        $action = $_POST['action'] ?? $_GET['action'] ?? null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if ($action === 'create') {
                $title = trim($_POST['title'] ?? '');
                $content = trim($_POST['content'] ?? '');
                $priority = $_POST['priority'] ?? 'Normal';
                $audience = $_POST['audience'] ?? 'All Beneficiaries';

                if (!empty($title) && !empty($content)) {
                    if ($announcementModel->create($title, $content, $priority, $audience)) {
                        $_SESSION['success_message'] = "Announcement created successfully!";
                        $this->audit('ANNOUNCEMENT_CREATED', ['title' => mb_substr($title, 0, 100)]);
                    } else {
                        $_SESSION['error_message'] = "Failed to create announcement.";
                    }
                } else {
                    $_SESSION['error_message'] = "Title and content are required.";
                }
            } elseif ($action === 'delete') {
                $id = (int)($_POST['id'] ?? 0);
                if ($id && $announcementModel->delete($id)) {
                    $_SESSION['success_message'] = "Announcement deleted successfully!";
                    $this->audit('ANNOUNCEMENT_DELETED', [], 'announcement', $id);
                } else {
                    $_SESSION['error_message'] = "Failed to delete announcement.";
                }
            }

            redirect(base_url('admin/announcements'));
        }

        // getAll() returns an array of rows, not a mysqli_result
        $announcements = $announcementModel->getAll();
        if (!is_array($announcements)) {
            $announcements = [];
        }

        $title = "Announcements - " . APP_NAME;
        require_once APP_PATH . '/views/admin/announcements.php';
    }

    public function editAnnouncement() {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        $id = $_GET['id'] ?? null;
        if (!$id) {
            redirect(base_url('admin/announcements'));
        }

        require_once APP_PATH . '/models/Announcement.php';
        $announcementModel = new Announcement();
        $announcement = $announcementModel->findById($id);

        if (!$announcement) {
            $_SESSION['error_message'] = "Announcement not found.";
            redirect(base_url('admin/announcements'));
        }

        $title = "Edit Announcement - " . APP_NAME;
        require_once APP_PATH . '/views/admin/announcements_edit.php';
    }

    public function updateAnnouncement() {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect(base_url('admin/announcements'));
        }

        $id = (int)($_POST['id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $content = trim($_POST['content'] ?? '');
        $priority = $_POST['priority'] ?? 'Normal';
        $audience = $_POST['audience'] ?? 'All Beneficiaries';

        if ($id > 0 && !empty($title) && !empty($content)) {
            require_once APP_PATH . '/models/Announcement.php';
            $announcementModel = new Announcement();

            $updateData = [
                'title' => $title,
                'content' => $content,
                'priority' => $priority,
                'audience' => $audience
            ];

            if ($announcementModel->update($id, $updateData)) {
                $_SESSION['success_message'] = "Announcement updated successfully!";
                $this->audit('ANNOUNCEMENT_UPDATED', ['title' => mb_substr((string) $title, 0, 100)], 'announcement', (int) $id);
            } else {
                $_SESSION['error_message'] = "Failed to update announcement.";
            }
        } else {
            $_SESSION['error_message'] = "Title and content are required.";
        }

        redirect(base_url('admin/announcements'));
    }

    public function editProgram() {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        $id = $_GET['id'] ?? null;
        if (!$id) {
            redirect(base_url('admin/programs'));
        }

        require_once APP_PATH . '/models/Program.php';
        $programModel = new Program();
        $program = $programModel->getById($id);

        if (!$program) {
            $_SESSION['error_message'] = "Program not found.";
            redirect(base_url('admin/programs'));
        }

        // Decode JSON fields
        $program['required_documents'] = json_decode($program['required_documents'] ?? '[]', true);
        $program['custom_fields'] = json_decode($program['custom_fields'] ?? '[]', true);

        $title = "Edit Program - " . APP_NAME;
        require_once APP_PATH . '/views/admin/programs_edit.php';
    }

    public function createProgram() {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect(base_url('admin/programs'));
        }

        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $icon = trim($_POST['icon'] ?? '');
        $status = $_POST['status'] ?? 'active';
        
        $required_documents = isset($_POST['required_documents']) && is_array($_POST['required_documents']) 
            ? json_encode($_POST['required_documents']) 
            : '[]';
            
        $custom_fields = isset($_POST['custom_fields']) && is_array($_POST['custom_fields']) 
            ? json_encode($_POST['custom_fields']) 
            : '[]';

        if (empty($name)) {
            $_SESSION['error_message'] = "Program name is required.";
            redirect(base_url('admin/programs'));
        }

        require_once APP_PATH . '/models/Program.php';
        $programModel = new Program();

        // Check for duplicate
        if ($programModel->getByName($name)) {
            $_SESSION['error_message'] = "A program with this name already exists.";
            redirect(base_url('admin/programs'));
        }

        $programData = [
            'name' => $name,
            'description' => $description,
            'category' => $category,
            'icon' => $icon,
            'status' => $status,
            'required_documents' => $required_documents,
            'custom_fields' => $custom_fields,
            'created_by' => $_SESSION['user_id'] ?? 0
        ];

        if ($programModel->create($programData)) {
            $_SESSION['success_message'] = "Program created successfully!";
            $this->audit('PROGRAM_CREATED', ['name' => mb_substr((string) $name, 0, 100)]);
            redirect(base_url('admin/programs'));
        } else {
            $_SESSION['error_message'] = "Failed to create program.";
            redirect(base_url('admin/programs'));
        }
    }

    public function updateProgram() {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect(base_url('admin/programs'));
        }

        $id = $_POST['id'] ?? null;
        if (!$id) {
            redirect(base_url('admin/programs'));
        }

        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $icon = trim($_POST['icon'] ?? '');
        $status = $_POST['status'] ?? 'active';

        $required_documents = isset($_POST['required_documents']) && is_array($_POST['required_documents']) 
            ? json_encode($_POST['required_documents']) 
            : '[]';
            
        $custom_fields = isset($_POST['custom_fields']) && is_array($_POST['custom_fields']) 
            ? json_encode($_POST['custom_fields']) 
            : '[]';

        if (empty($name)) {
            $_SESSION['error_message'] = "Program name is required.";
            redirect(base_url('admin/programs/edit?id=' . $id));
        }

        require_once APP_PATH . '/models/Program.php';
        $programModel = new Program();

        // Check for duplicate name (excluding current program)
        $existing = $programModel->getByName($name);
        if ($existing && $existing['id'] != $id) {
            $_SESSION['error_message'] = "A different program with this name already exists.";
            redirect(base_url('admin/programs/edit?id=' . $id));
        }

        $updateData = [
            'name' => $name,
            'description' => $description,
            'category' => $category,
            'icon' => $icon,
            'status' => $status,
            'required_documents' => $required_documents,
            'custom_fields' => $custom_fields
        ];

        if ($programModel->update($id, $updateData)) {
            $_SESSION['success_message'] = "Program updated successfully!";
            $this->audit('PROGRAM_UPDATED', ['name' => mb_substr((string) $name, 0, 100)], 'program', (int) $id);
            redirect(base_url('admin/programs'));
        } else {
            $_SESSION['error_message'] = "Failed to update program.";
            redirect(base_url('admin/programs/edit?id=' . $id));
        }
    }

    public function deleteProgram() {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect(base_url('admin/programs'));
        }

        $id = $_POST['id'] ?? null;
        if (!$id) {
            redirect(base_url('admin/programs'));
        }

        require_once APP_PATH . '/models/Program.php';
        $programModel = new Program();

        if ($programModel->delete($id)) {
            $_SESSION['success_message'] = "Program deleted successfully!";
            $this->audit('PROGRAM_DELETED', [], 'program', (int) $id);
        } else {
            $_SESSION['error_message'] = "Failed to delete program.";
        }

        redirect(base_url('admin/programs'));
    }

    public function profile() {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        
        require_once APP_PATH . '/models/User.php';
        $userModel = new User();
        $admin = $userModel->findById($_SESSION['user_id'] ?? 0);
        
        if (!$admin || $admin['role'] !== 'admin') {
            redirect(base_url('login'));
        }

        // Fetch admin info
        $db = get_db_connection();
        $stmt = $db->prepare("SELECT * FROM admin_info WHERE user_id = ?");
        $stmt->bind_param("i", $admin['id']);
        $stmt->execute();
        $adminInfo = $stmt->get_result()->fetch_assoc() ?: [];

        $title = "Admin Profile - " . APP_NAME;
        require_once APP_PATH . '/views/admin/profile.php';
    }

    public function updateProfile() {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect(base_url('admin/profile'));
        }

        require_once APP_PATH . '/models/User.php';
        $userModel = new User();
        $adminId = $_SESSION['user_id'] ?? 0;
        $currentAdmin = $userModel->findById($adminId);
        if (!$currentAdmin || ($currentAdmin['role'] ?? null) !== ROLE_ADMIN) {
            redirect(base_url('login'));
        }
        
        $fullname = trim($_POST['fullname'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $currentPassword = $_POST['current_password'] ?? '';
        
        $department = trim($_POST['department'] ?? '');
        $position = trim($_POST['position'] ?? '');
        $bio = trim($_POST['bio'] ?? '');

        if (empty($fullname) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['error_message'] = "Full name and email are required.";
            redirect(base_url('admin/profile'));
        }

        $updateData = [
            'fullname' => $fullname,
            'email' => $email,
            'phone' => $phone
        ];

        $emailChanged = strcasecmp($email, (string) ($currentAdmin['email'] ?? '')) !== 0;
        if (($emailChanged || !empty($password))
            && (!is_string($currentPassword) || !password_verify($currentPassword, $currentAdmin['password'] ?? ''))) {
            $_SESSION['error_message'] = 'Your current password is required to change your email or password.';
            redirect(base_url('admin/profile'));
        }

        if (!empty($password)) {
            require_once APP_PATH . '/helpers/password_validator.php';
            $passwordValidation = validate_password($password);
            if (!$passwordValidation['valid']) {
                $_SESSION['error_message'] = implode(' ', $passwordValidation['errors']);
                redirect(base_url('admin/profile'));
            }
            $updateData['password'] = password_hash($password, PASSWORD_DEFAULT);
        }

        // Update user
        if ($userModel->update($adminId, $updateData)) {
            $_SESSION['user_fullname'] = $fullname; // Update session
            if (!empty($password)) {
                session_regenerate_id(true);
            }
            
            // Update admin_info
            $db = get_db_connection();
            $stmt = $db->prepare("SELECT id FROM admin_info WHERE user_id = ?");
            $stmt->bind_param("i", $adminId);
            $stmt->execute();
            $exists = $stmt->get_result()->fetch_assoc();
            
            if ($exists) {
                $stmt = $db->prepare("UPDATE admin_info SET department = ?, position = ?, phone = ?, bio = ? WHERE user_id = ?");
                $stmt->bind_param("ssssi", $department, $position, $phone, $bio, $adminId);
                $stmt->execute();
            } else {
                $stmt = $db->prepare("INSERT INTO admin_info (user_id, department, position, phone, bio) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("issss", $adminId, $department, $position, $phone, $bio);
                $stmt->execute();
            }

            $changed = ['name'];
            if ($emailChanged) { $changed[] = 'email'; }
            if (!empty($password)) { $changed[] = 'password'; }
            $this->audit(!empty($password) ? 'PASSWORD_CHANGED' : 'PROFILE_UPDATED', ['changed' => $changed], 'user', (int) $adminId);
            $_SESSION['success_message'] = "Profile updated successfully!";
        } else {
            $_SESSION['error_message'] = "Failed to update profile.";
        }

        redirect(base_url('admin/profile'));
    }

    public function notifications() {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        
        require_once APP_PATH . '/models/Notification.php';
        $notificationModel = new Notification();
        $adminId = $_SESSION['user_id'] ?? 0;
        
        // Mark all as read if requested
        if (isset($_POST['mark_all_read']) && $_POST['mark_all_read'] == '1') {
            $notificationModel->markAllAsRead($adminId);
            redirect(base_url('admin/notifications'));
        }
        
        $notificationsRes = $notificationModel->getByUser($adminId);
        $notifications = [];
        if ($notificationsRes) {
            while ($row = $notificationsRes->fetch_assoc()) {
                $notifications[] = $row;
            }
        }
        
        $title = "Notifications - " . APP_NAME;
        require_once APP_PATH . '/views/admin/notifications.php'; // We might need to create this view
    }

    public function notificationsAjax() {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        
        header('Content-Type: application/json');
        
        require_once APP_PATH . '/models/Notification.php';
        $notificationModel = new Notification();
        $adminId = $_SESSION['user_id'] ?? 0;
        
        $unreadCount = $notificationModel->getUnreadCount($adminId);
        $notificationsRes = $notificationModel->getByUser($adminId);
        
        $notifications = [];
        if ($notificationsRes) {
            $count = 0;
            while ($row = $notificationsRes->fetch_assoc()) {
                if ($count >= 10) break; // Only send top 10 for dropdown
                // Format time difference
                $time = date('M d, g:i A', strtotime($row['created_at']));
                $row['time'] = $time;
                $notifications[] = $row;
                $count++;
            }
        }
        
        echo json_encode([
            'status' => 'success',
            'unreadCount' => $unreadCount,
            'notifications' => $notifications
        ]);
        exit;
    }

    public function markNotificationRead() {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        
        $id = $_POST['id'] ?? 0;
        if ($id) {
            require_once APP_PATH . '/models/Notification.php';
            $notificationModel = new Notification();
            $notificationModel->markAsRead($id, (int) ($_SESSION['user_id'] ?? 0));
            echo json_encode(['status' => 'success']);
        } else {
            echo json_encode(['status' => 'error']);
        }
        exit;
    }

    public function inquiries() {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        
        require_once APP_PATH . '/models/Inquiry.php';
        $inquiryModel = new Inquiry();
        
        // Mark all as read if requested
        if (isset($_POST['mark_all_read']) && $_POST['mark_all_read'] == '1') {
            $inquiryModel->markAllAsRead();
            redirect(base_url('admin/inquiries'));
        }
        
        $inquiries = $inquiryModel->getAll();
        
        $title = "Inbox - " . APP_NAME;
        require_once APP_PATH . '/views/admin/inquiries.php';
    }

    public function markInquiryRead() {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        
        $id = $_POST['id'] ?? 0;
        if ($id) {
            require_once APP_PATH . '/models/Inquiry.php';
            $inquiryModel = new Inquiry();
            $inquiryModel->markAsRead($id);
            echo json_encode(['status' => 'success']);
        } else {
            echo json_encode(['status' => 'error']);
        }
        exit;
    }

    /** Interactive Resident PDF Export Builder (arrange, rotate, and export all submitted data in 1 PDF). */
    public function pdfBuilder() {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        require_once APP_PATH . '/models/Request.php';
        $requestModel = new Request();

        $allowedTypes = ['educational', 'medical', 'burial', 'employment', 'transportation'];
        $allowedStatuses = ['pending', 'approved', 'rejected', 'completed'];
        $selectedType = is_string($_GET['type'] ?? null) && in_array($_GET['type'], $allowedTypes, true) ? $_GET['type'] : '';
        $selectedStatus = is_string($_GET['status'] ?? null) && in_array($_GET['status'], $allowedStatuses, true) ? $_GET['status'] : '';
        $selectedRequestId = filter_var($_GET['request_id'] ?? null, FILTER_VALIDATE_INT) ?: 0;

        $res = $requestModel->getAll();
        $allResidentsList = [];
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $allResidentsList[] = $row;
            }
        }
        $totalAllResidents = count($allResidentsList);

        $matchedResidents = [];
        foreach ($allResidentsList as $row) {
            if ($selectedRequestId > 0 && (int) $row['id'] !== (int) $selectedRequestId) {
                continue;
            }
            if ($selectedType !== '' && ($row['request_type'] ?? '') !== $selectedType) {
                continue;
            }
            if ($selectedStatus !== '' && ($row['status'] ?? '') !== $selectedStatus) {
                continue;
            }
            $full = $requestModel->getById((int) $row['id']);
            if ($full) {
                $matchedResidents[] = $full;
            }
        }

        $builderPages = [];
        $imageExts = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp'];
        foreach ($matchedResidents as $req) {
            $rid = (int) $req['id'];
            $ref = (string) ($req['reference_number'] ?? ('#' . $rid));
            $statusLabel = ($req['status'] ?? '') === 'completed' ? 'Reviewed' : ucfirst((string) ($req['status'] ?? ''));

            $builderPages[] = [
                'type' => 'summary',
                'request_id' => $rid,
                'field' => '',
                'label' => 'Submitted Form Data',
                'resident_name' => (string) ($req['fullname'] ?? 'Resident'),
                'program' => (string) ($req['request_type'] ?? ''),
                'status' => $statusLabel,
                'reference' => $ref,
                'is_image' => false,
                'preview_url' => '',
                'ext' => 'FORM',
                'rotation' => 0,
            ];

            $detailsArr = json_decode((string) ($req['details'] ?? '{}'), true);
            $rows = program_detail_display_rows((string) ($req['details'] ?? '{}'), $rid);
            foreach ($rows as $r) {
                if (($r['type'] ?? '') !== 'file') {
                    continue;
                }
                $storedVal = (string) ($r['value'] ?? '');
                $matchedField = '';
                if (is_array($detailsArr)) {
                    foreach ($detailsArr as $k => $v) {
                        if (is_string($k) && substr($k, -5) === '_path' && $v === $storedVal) {
                            $matchedField = $k;
                            break;
                        }
                    }
                }
                if ($matchedField === '') {
                    continue;
                }
                $ext = strtolower(pathinfo($storedVal, PATHINFO_EXTENSION));
                $isImg = in_array($ext, $imageExts, true);
                $builderPages[] = [
                    'type' => 'file',
                    'request_id' => $rid,
                    'field' => $matchedField,
                    'label' => trim(preg_replace('/\s*\(document\)$/', '', (string) $r['label'])),
                    'resident_name' => (string) ($req['fullname'] ?? 'Resident'),
                    'program' => (string) ($req['request_type'] ?? ''),
                    'status' => $statusLabel,
                    'reference' => $ref,
                    'is_image' => $isImg,
                    'preview_url' => $isImg ? base_url('client/document?request_id=' . $rid . '&field=' . rawurlencode($matchedField) . '&inline=1') : '',
                    'ext' => $ext ?: 'FILE',
                    'rotation' => 0,
                ];
            }
        }

        if ($selectedRequestId > 0 && count($matchedResidents) === 1) {
            $cleanName = preg_replace('/[^A-Za-z0-9]+/', '_', strtoupper((string) $matchedResidents[0]['fullname']));
            $defaultFilename = trim($cleanName, '_') ?: 'RESIDENT_SUBMITTED_DATA';
            $bundleTitle = $matchedResidents[0]['fullname'] . ' - Submitted Data';
        } else {
            $parts = ['ALL_RESIDENTS'];
            if ($selectedType !== '') {
                $parts[] = strtoupper($selectedType);
            }
            if ($selectedStatus !== '') {
                $parts[] = strtoupper($selectedStatus);
            }
            $parts[] = date('Y-m-d');
            $defaultFilename = implode('_', $parts);
            $bundleTitle = 'All Residents Submitted Data Export';
        }

        $title = "Residents PDF Export Builder - " . APP_NAME;
        require_once APP_PATH . '/views/admin/pdf_builder.php';
    }

    /** Generate and download ONE combined PDF containing all selected residents' submitted data & documents. */
    public function exportResidentsPdf() {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        require_once APP_PATH . '/models/Request.php';
        require_once APP_PATH . '/helpers/pdf_compiler.php';
        $requestModel = new Request();

        $allowedTypes = ['educational', 'medical', 'burial', 'employment', 'transportation'];
        $allowedStatuses = ['pending', 'approved', 'rejected', 'completed'];

        $items = null;
        $includeCover = null;
        $bundleTitle = 'All Residents Submitted Data Export';
        $rawFilename = 'ALL_RESIDENTS_SUBMITTED_DATA_' . date('Y-m-d');
        $filtersText = 'All submitted residents';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $rawFilename = is_string($_POST['filename'] ?? null) ? trim($_POST['filename']) : $rawFilename;
            $bundleTitle = is_string($_POST['bundle_title'] ?? null) && trim($_POST['bundle_title']) !== ''
                ? trim($_POST['bundle_title'])
                : $bundleTitle;
            $includeCover = ($_POST['include_cover'] ?? '1') === '1';
            $decoded = json_decode((string) ($_POST['items_json'] ?? '[]'), true);
            if (is_array($decoded)) {
                $items = [];
                foreach ($decoded as $entry) {
                    if (!is_array($entry)) {
                        continue;
                    }
                    $rid = (int) ($entry['request_id'] ?? 0);
                    $itType = ($entry['type'] ?? '') === 'file' ? 'file' : 'summary';
                    $field = is_string($entry['field'] ?? null) ? $entry['field'] : '';
                    $rotation = (int) ($entry['rotation'] ?? 0);
                    if ($rid > 0) {
                        $items[] = [
                            'type' => $itType,
                            'request_id' => $rid,
                            'field' => $field,
                            'rotation' => $rotation,
                        ];
                    }
                }
            }
            $requests = [];
            $neededIds = [];
            foreach ($items ?? [] as $it) {
                $neededIds[$it['request_id']] = true;
            }
            foreach (array_keys($neededIds) as $rid) {
                $full = $requestModel->getById((int) $rid);
                if ($full) {
                    $requests[] = $full;
                }
            }
            $filtersText = 'Custom selection (' . count($requests) . ' residents)';
        } else {
            $type = is_string($_GET['type'] ?? null) && in_array($_GET['type'], $allowedTypes, true) ? $_GET['type'] : '';
            $status = is_string($_GET['status'] ?? null) && in_array($_GET['status'], $allowedStatuses, true) ? $_GET['status'] : '';
            $requestId = filter_var($_GET['request_id'] ?? null, FILTER_VALIDATE_INT) ?: 0;

            $res = $requestModel->getAll();
            $requests = [];
            if ($res) {
                while ($row = $res->fetch_assoc()) {
                    if ($requestId > 0 && (int) $row['id'] !== (int) $requestId) {
                        continue;
                    }
                    if ($type !== '' && ($row['request_type'] ?? '') !== $type) {
                        continue;
                    }
                    if ($status !== '' && ($row['status'] ?? '') !== $status) {
                        continue;
                    }
                    $full = $requestModel->getById((int) $row['id']);
                    if ($full) {
                        $requests[] = $full;
                    }
                }
            }
            $filterParts = [];
            if ($type !== '') { $filterParts[] = 'Program: ' . ucfirst($type); }
            if ($status !== '') { $filterParts[] = 'Status: ' . ucfirst($status); }
            if ($filterParts) {
                $filtersText = implode(', ', $filterParts);
            }
        }

        $result = pdf_compile_residents_bundle($requests, [
            'title' => $bundleTitle,
            'generated_by' => (string) ($_SESSION['user_fullname'] ?? 'Administrator'),
            'filters' => $filtersText,
            'include_cover' => $includeCover,
            'items' => $items,
        ]);

        if (!$result['ok'] || empty($result['bytes'])) {
            $_SESSION['error_message'] = $result['error'] ?? 'Could not generate the residents PDF.';
            redirect(base_url('admin/requests/pdf-builder'));
        }

        $safeName = preg_replace('/[^A-Za-z0-9_-]+/', '_', $rawFilename);
        $safeName = trim((string) $safeName, '_');
        if ($safeName === '') {
            $safeName = 'ALL_RESIDENTS_SUBMITTED_DATA_' . date('Y-m-d');
        }

        $this->audit('DATA_EXPORTED', [
            'what' => 'Residents combined PDF',
            'format' => 'pdf',
            'rows' => (int) ($result['residents'] ?? count($requests)),
            'pages' => (int) ($result['pages'] ?? 0),
        ]);

        $bytes = $result['bytes'];
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $safeName . '.pdf"');
        header('Content-Length: ' . strlen($bytes));
        header('X-Content-Type-Options: nosniff');
        echo $bytes;
        exit;
    }

}
