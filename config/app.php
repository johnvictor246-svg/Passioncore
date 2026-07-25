<?php
declare(strict_types=1);

const APP_NAME = 'PassionCore Hospital Management System';
const APP_URL = '/PassionCoreHMS';

date_default_timezone_set('Asia/Kolkata');

header_remove('X-Powered-By');

function report_exception(Throwable $exception, string $context = 'application'): string
{
    $reference = strtoupper(bin2hex(random_bytes(6)));
    error_log(sprintf(
        '[PassionCoreHMS][%s][%s] %s in %s:%d%s%s',
        $reference,
        $context,
        $exception->getMessage(),
        $exception->getFile(),
        $exception->getLine(),
        PHP_EOL,
        $exception->getTraceAsString()
    ));

    return $reference;
}

function safe_failure_message(Throwable $exception, string $context): string
{
    $reference = report_exception($exception, $context);
    return 'The operation could not be completed. Please try again or contact an administrator. Reference: '
        . $reference;
}

set_exception_handler(static function (Throwable $exception): void {
    $reference = report_exception($exception, 'uncaught');
    http_response_code(500);

    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, "The operation failed. Reference: {$reference}\n");
        return;
    }

    echo '<!doctype html><html lang="en"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>Application error</title></head><body><main>'
        . '<h1>Something went wrong</h1>'
        . '<p>The operation could not be completed. Please try again or contact an administrator.</p>'
        . '<p>Reference: <code>' . htmlspecialchars($reference, ENT_QUOTES, 'UTF-8') . '</code></p>'
        . '</main></body></html>';
});

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start([
        'use_strict_mode' => true,
        'use_only_cookies' => true,
    ]);
}
