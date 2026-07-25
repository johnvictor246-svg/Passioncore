<?php
declare(strict_types=1);

$appConfig = [
    'name' => 'PassionCore Hospital Management System',
    'url_path' => '/PassionCoreHMS',
    'timezone' => 'Asia/Kolkata',
    'environment' => 'local',
    'force_secure_cookies' => false,
];

$localAppConfigFile = __DIR__ . '/app.local.php';
if (is_file($localAppConfigFile)) {
    $localAppConfig = require $localAppConfigFile;
    if (!is_array($localAppConfig)) {
        throw new RuntimeException('Application configuration is invalid.');
    }
    $appConfig = array_replace($appConfig, $localAppConfig);
}

$appUrlPath = rtrim((string) $appConfig['url_path'], '/');
if ($appUrlPath !== '' && !str_starts_with($appUrlPath, '/')) {
    throw new RuntimeException('Application URL path must be empty or begin with a slash.');
}
if (!in_array($appConfig['environment'], ['local', 'production'], true)) {
    throw new RuntimeException('Application environment must be local or production.');
}

define('APP_NAME', (string) $appConfig['name']);
define('APP_URL', $appUrlPath);
define('APP_ENV', (string) $appConfig['environment']);

date_default_timezone_set((string) $appConfig['timezone']);

header_remove('X-Powered-By');
ini_set('display_errors', '0');
ini_set('log_errors', '1');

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
    $secureCookies = (bool) $appConfig['force_secure_cookies']
        || (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $secureCookies,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start([
        'use_strict_mode' => true,
        'use_only_cookies' => true,
    ]);
}
