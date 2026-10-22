<?php
/**
 * Email Helper Functions
 */

/**
 * Send a simple email
 */
function send_email($to, $subject, $message) {
    $autoloadPath = (defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__, 2)) . '/vendor/autoload.php';
    if (!class_exists('PHPMailer\PHPMailer\PHPMailer') && file_exists($autoloadPath)) {
        require_once $autoloadPath;
    }

    $mailer = defined('MAIL_MAILER') ? strtolower(MAIL_MAILER) : 'smtp';
    $fromAddress = defined('MAIL_FROM_ADDRESS') && !empty(MAIL_FROM_ADDRESS)
        ? MAIL_FROM_ADDRESS
        : (defined('MAIL_USERNAME') && !empty(MAIL_USERNAME) ? MAIL_USERNAME : 'noreply@communifund.gov');
    $fromName = defined('MAIL_FROM_NAME') && !empty(MAIL_FROM_NAME)
        ? MAIL_FROM_NAME
        : (defined('APP_NAME') ? APP_NAME : 'Communifund Assistance System');

    if ($mailer === 'smtp' && class_exists('PHPMailer\PHPMailer\PHPMailer')) {
        try {
            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = defined('MAIL_HOST') ? MAIL_HOST : 'smtp.gmail.com';
            $mail->SMTPAuth = defined('MAIL_USERNAME') && MAIL_USERNAME !== '';
            $mail->Username = defined('MAIL_USERNAME') ? MAIL_USERNAME : '';
            $mail->Password = defined('MAIL_PASSWORD') ? MAIL_PASSWORD : '';

            $encryption = defined('MAIL_ENCRYPTION') ? strtolower(MAIL_ENCRYPTION) : 'ssl';
            if ($encryption === 'ssl' || $encryption === 'smtps') {
                $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
            } elseif ($encryption === 'tls' || $encryption === 'starttls') {
                $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            } else {
                $mail->SMTPSecure = false;
                $mail->SMTPAutoTLS = false;
            }

            $mail->Port = defined('MAIL_PORT') ? (int)MAIL_PORT : 465;
            $mail->CharSet = 'UTF-8';
            $mail->isHTML(true);

            $mail->setFrom($fromAddress, $fromName);
            $mail->addAddress($to);
            $mail->Subject = $subject;
            $mail->Body = $message;
            $mail->AltBody = strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>'], "\n", $message));

            $mail->send();
            return true;
        } catch (\Throwable $e) {
            error_log('send_email: PHPMailer SMTP failed for ' . $to . ': ' . $e->getMessage());
            return false;
        }
    }

    // Fallback to PHP native mail()
    $headers = "From: " . $fromName . " <" . $fromAddress . ">\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";

    // @ suppresses mail() connection warnings so HTTP redirects still work; log instead
    $sent = @mail($to, $subject, $message, $headers);
    if (!$sent) {
        error_log('send_email: mail() failed for ' . $to . ' (check SMTP/php.ini or use a real mail relay)');
    }
    return $sent;
}

/**
 * Send status update notification to client
 */
function notify_client_status_update($email, $fullname, $request_type, $status, $reference_number) {
    $subject = "Communifund Assistance System - Request Status Update";

    $safeName = htmlspecialchars($fullname, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $safeType = htmlspecialchars($request_type, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $safeStatus = htmlspecialchars($status, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $message = "
    <html>
    <head>
        <title>Request Status Update</title>
    </head>
    <body>
        <h2>Dear {$safeName},</h2>
        <p>Your <strong>{$safeType}</strong> request status has been updated to: <strong>{$safeStatus}</strong></p>
        <p>You can check the details by visiting: <a href='" . base_url('client/track') . "'>Track Your Request</a> and entering your reference number.</p>
        <p>Thank you for using the Communifund Assistance System.</p>
        <br>
        <p>Best regards,<br>Communifund Assistance System Team</p>
    </body>
    </html>
    ";

    return send_email($email, $subject, $message);
}

/**
 * Send formal Notice of Approval
 */
function send_approval_notice($email, $fullname, $request_type, $request_id, $reference_number) {
    $subject = "Notice of Approval - Communifund Assistance System";
    $approval_id = "CAS-" . str_pad($request_id, 6, '0', STR_PAD_LEFT);
    $track_url = base_url('client/track');
    $details_url = base_url('client/details');
    $safeName = htmlspecialchars($fullname, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $safeType = htmlspecialchars(ucfirst($request_type), ENT_QUOTES | ENT_HTML5, 'UTF-8');

    $message = "
    <html>
    <head>
        <style>
            body { font-family: sans-serif; line-height: 1.6; color: #333; }
            .container { width: 80%; margin: 20px auto; padding: 20px; border: 1px solid #eee; border-top: 5px solid #d32f2f; }
            .header { text-align: center; margin-bottom: 30px; }
            .approval-id { font-size: 24px; font-weight: bold; color: #d32f2f; margin: 10px 0; }
            .footer { margin-top: 40px; font-size: 12px; color: #777; text-align: center; }
            .button { display: inline-block; padding: 12px 24px; background-color: #d32f2f; color: #fff; text-decoration: none; border-radius: 4px; font-weight: bold; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>NOTICE OF APPROVAL</h1>
            </div>
            <p>Dear <strong>{$safeName}</strong>,</p>
            <p>We are pleased to inform you that your request for <strong>{$safeType} Assistance</strong> has been officially <strong>APPROVED</strong>.</p>
            
            <p>Your Approval Reference ID is:</p>
            <div class='approval-id'>{$approval_id}</div>

            <p>You may now download or print your official Proof of Approval by clicking the button below:</p>
            <p style='text-align: center;'>
                <a href='{$details_url}' class='button'>VERIFY AND DOWNLOAD PROOF OF APPROVAL</a>
            </p>

            <p>If you have any questions, please visit our office or track your request status online at: <a href='{$track_url}'>{$track_url}</a></p>
            
            <div class='footer'>
                <p>This is an automated message. Please do not reply to this email.</p>
                <p>&copy; " . date('Y') . " Communifund Assistance System</p>
            </div>
        </div>
    </body>
    </html>
    ";

    return send_email($email, $subject, $message);
}

/**
 * Send OTP Verification Email
 */
function send_otp_email($email, $otp_code) {
    $subject = "Your Verification Code - Communifund Assistance System";
    $safeEmail = htmlspecialchars($email, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $safeCode = htmlspecialchars($otp_code, ENT_QUOTES | ENT_HTML5, 'UTF-8');

    // The code is written to a log file only on a local development machine (APP_ENV=local).
    if (strtolower((string) app_env('APP_ENV', 'production')) === 'local') {
        $logDir = defined('ROOT_PATH') ? ROOT_PATH . '/storage/logs' : __DIR__ . '/../../storage/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0750, true);
        }
        @file_put_contents($logDir . '/otp.log', sprintf("[%s] EMAIL OTP to %s: %s\n", date('Y-m-d H:i:s'), $email, $otp_code), FILE_APPEND);
    }

    $message = "
    <html>
    <head>
        <style>
            body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; background-color: #f8fafc; margin: 0; padding: 20px; color: #1e293b; }
            .container { max-width: 520px; margin: 20px auto; background: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1), 0 2px 4px -2px rgba(0,0,0,0.1); border: 1px solid #e2e8f0; }
            .header { background: #d32f2f; padding: 32px 24px; text-align: center; color: #ffffff; }
            .header h1 { margin: 0; font-size: 20px; font-weight: 800; letter-spacing: 0.05em; text-transform: uppercase; }
            .body { padding: 32px 28px; }
            .greeting { font-size: 16px; font-weight: 600; margin-bottom: 12px; }
            .desc { font-size: 14px; color: #64748b; line-height: 1.6; margin-bottom: 24px; }
            .otp-box { background: #f1f5f9; border: 2px dashed #cbd5e1; border-radius: 12px; padding: 20px; text-align: center; margin: 24px 0; }
            .otp-code { font-family: 'Courier New', Courier, monospace; font-size: 36px; font-weight: 900; letter-spacing: 8px; color: #d32f2f; margin: 0; }
            .otp-hint { font-size: 12px; color: #94a3b8; margin-top: 8px; }
            .warning { font-size: 12px; color: #dc2626; background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; padding: 12px; margin-top: 20px; }
            .footer { padding: 20px; text-align: center; font-size: 11px; color: #94a3b8; border-top: 1px solid #f1f5f9; background: #f8fafc; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>COMMUNIFUND ASSISTANCE</h1>
            </div>
            <div class='body'>
                <p class='greeting'>Hello,</p>
                <p class='desc'>You requested to unlock the assistance program application portal. Use the verification code below to verify your email address:</p>
                <div class='otp-box'>
                    <div class='otp-code'>{$safeCode}</div>
                    <div class='otp-hint'>Expires in 10 minutes</div>
                </div>
                <div class='warning'>
                    <strong>Security Alert:</strong> Never share this verification code with anyone. Communifund staff will never ask for your code.
                </div>
            </div>
            <div class='footer'>
                <p>&copy; " . date('Y') . " Communifund Assistance System. All rights reserved.</p>
            </div>
        </div>
    </body>
    </html>
    ";

    return send_email($email, $subject, $message);
}

