<?php
/**
 * SMTP mailer using PHPMailer (Composer). Falls back to PHP mail()
 * with a logged warning if PHPMailer is not installed.
 */
final class Mailer
{
    /**
     * @param array<int,array{path:string,name?:string}> $attachments absolute file paths
     */
    public static function send(string $to, string $subject, string $htmlBody, ?string $textBody = null, array $attachments = []): bool
    {
        $host = Config::get('SMTP_HOST');
        $user = Config::get('SMTP_USERNAME');
        $pass = Config::get('SMTP_PASSWORD');

        if (!$host || !$user || !$pass) {
            log_line('warning', 'SMTP not configured; email not sent', ['to' => $to, 'subject' => $subject]);
            return false;
        }

        if (!class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
            // Try manual include (no-Composer deployment)
            $manual = SUVASTU_ROOT . '/vendor/phpmailer/phpmailer/src/PHPMailer.php';
            if (is_file($manual)) {
                require_once $manual;
                require_once dirname($manual) . '/SMTP.php';
                require_once dirname($manual) . '/Exception.php';
            }
        }

        if (!class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
            log_line('error', 'PHPMailer not installed (run composer install)', []);
            return false;
        }

        try {
            $mail = new PHPMailer\PHPMailer\PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = $host;
            $mail->Port = Config::int('SMTP_PORT', 587);
            $enc = strtolower((string)Config::get('SMTP_ENCRYPTION', 'tls'));
            if ($enc === 'ssl') $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
            elseif ($enc === 'tls') $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->SMTPAuth = true;
            $mail->Username = $user;
            $mail->Password = $pass;
            $mail->CharSet = 'UTF-8';
            $mail->Timeout = 15;

            $from = Config::get('SMTP_FROM_EMAIL', $user);
            $mail->setFrom($from, Config::get('SMTP_FROM_NAME', 'Suvastu Real Estate'));
            $mail->addAddress($to);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $htmlBody;
            $mail->AltBody = $textBody ?: strip_tags($htmlBody);
            foreach ($attachments as $att) {
                $path = (string)($att['path'] ?? '');
                if ($path !== '' && is_file($path)) {
                    $mail->addAttachment($path, (string)($att['name'] ?? basename($path)));
                }
            }

            $mail->send();
            return true;
        } catch (Throwable $e) {
            // Log only safe detail — never the password
            log_line('error', 'SMTP send failed', ['to' => $to, 'error' => $e->getMessage()]);
            return false;
        }
    }

    public static function notifyLandownerQuery(array $q): bool
    {
        $to = Config::get('MAIL_RECIPIENT', Config::get('SMTP_USERNAME'));
        $subject = 'New Landowner Enquiry - ' . ($q['location_name'] ?? 'Suvastu');
        $body = '<h2>New Landowner Enquiry</h2><table cellpadding="6" style="border-collapse:collapse">'
            . '<tr><td><b>Name</b></td><td>' . e($q['name'] ?? '') . '</td></tr>'
            . '<tr><td><b>Phone</b></td><td>' . e($q['phone'] ?? '') . '</td></tr>'
            . '<tr><td><b>Email</b></td><td>' . e($q['email'] ?? '') . '</td></tr>'
            . '<tr><td><b>Location</b></td><td>' . e($q['location_name'] ?? '') . '</td></tr>'
            . '<tr><td><b>Land Size</b></td><td>' . e(($q['land_size'] ?? '') . ' ' . ($q['land_unit'] ?? '')) . '</td></tr>'
            . '<tr><td><b>Map Location</b></td><td>' . e($q['map_location'] ?? '') . '</td></tr>'
            . '<tr><td><b>Ownership</b></td><td>' . e($q['ownership_type'] ?? '') . '</td></tr>'
            . '<tr><td><b>Message</b></td><td>' . nl2br(e($q['message'] ?? '')) . '</td></tr>'
            . '</table>';
        return self::send($to, $subject, $body);
    }

    public static function sendOtp(string $to, string $otp): bool
    {
        $subject = 'Your Suvastu password reset code';
        $body = '<p>Your password reset code is:</p><p style="font-size:24px;font-weight:bold;letter-spacing:4px">'
            . e($otp) . '</p><p>This code expires in 3 minutes and can be used once.</p>'
            . '<p>If you did not request this, ignore this email.</p>';
        return self::send($to, $subject, $body);
    }

    /** Job application notification to the post's configured address, CV attached. */
    public static function sendJobApplication(array $post, array $app, ?string $cvPath): bool
    {
        $to = trim((string)($post['application_email'] ?? ''));
        if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            log_line('warning', 'Job application has no valid recipient email', ['post_id' => $post['id'] ?? null]);
            return false;
        }
        $subject = 'New Job Application — ' . ($post['job_title'] ?? 'Position') . ' — ' . ($app['candidate_name'] ?? '');
        $rows = [
            'Candidate Name'     => $app['candidate_name'] ?? '',
            'Candidate Email'    => $app['candidate_email'] ?? '',
            'Applied Position'   => $post['job_title'] ?? '',
            'Department'         => $post['department'] ?? '',
            'Application Date'   => !empty($app['created_at']) ? date('d M Y, h:i A', strtotime($app['created_at'])) : date('d M Y, h:i A'),
        ];
        $body = '<h2>New Job Application</h2><table cellpadding="6" style="border-collapse:collapse">';
        foreach ($rows as $k => $v) {
            if ($v === '' || $v === null) continue;
            $body .= '<tr><td><b>' . e($k) . '</b></td><td>' . e((string)$v) . '</td></tr>';
        }
        $body .= '</table><p>The candidate\'s CV is attached to this email.</p>';

        $attachments = [];
        if ($cvPath && is_file($cvPath)) {
            $attachments[] = ['path' => $cvPath, 'name' => $app['cv_file_name'] ?: 'CV.pdf'];
        } else {
            log_line('warning', 'Job application CV missing for email attachment', ['application_id' => $app['id'] ?? null]);
        }
        $text = "New job application received.\n\n" . implode("\n", array_map(
            fn($k, $v) => "$k: $v", array_keys($rows), $rows
        )) . "\n\nCV is attached.";
        return self::send($to, $subject, $body, $text, $attachments);
    }

    public static function sendPasswordChanged(string $to): bool
    {
        $subject = 'Your Suvastu admin password was changed';
        $body = '<p>The password for your Suvastu admin account was just changed.</p>'
            . '<p>If this was not you, contact the system administrator immediately.</p>';
        return self::send($to, $subject, $body);
    }
}
