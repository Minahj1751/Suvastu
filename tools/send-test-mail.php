<?php
/** Send a test email through the configured SMTP to verify delivery. CLI only. */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI only.'); }
require_once dirname(__DIR__) . '/app/bootstrap.php';

$to = $argv[1] ?? Config::get('MAIL_RECIPIENT');
if (!$to) { fwrite(STDERR, "Usage: php tools/send-test-mail.php [recipient]\n"); exit(1); }

$ok = Mailer::send(
    $to,
    'Suvastu mail test ' . date('c'),
    '<p>This is a test email from the Suvastu Real Estate application.</p><p>If you received this, SMTP is configured correctly.</p>',
    'This is a test email from the Suvastu Real Estate application.'
);
echo $ok ? "Sent to $to\n" : "FAILED — check app/storage/logs for details.\n";
exit($ok ? 0 : 1);
