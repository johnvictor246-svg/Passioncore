<?php
declare(strict_types=1);

function database(): PDO
{
    static $connection = null;

    if ($connection instanceof PDO) {
        return $connection;
    }

    $localConfigFile = __DIR__ . '/database.local.php';
    if (!is_file($localConfigFile)) {
        throw new RuntimeException(
            'Database configuration is missing. Copy database.local.php.example to database.local.php.'
        );
    }

    $config = require $localConfigFile;
    if (!is_array($config)) {
        throw new RuntimeException('Database configuration is invalid.');
    }

    foreach (['host', 'port', 'database', 'username', 'password'] as $requiredKey) {
        if (!array_key_exists($requiredKey, $config)) {
            throw new RuntimeException('Database configuration is incomplete.');
        }
    }

    $cliDatabaseOverride = getenv('PASSIONCORE_CLI_DATABASE');
    if (PHP_SAPI === 'cli' && is_string($cliDatabaseOverride) && $cliDatabaseOverride !== '') {
        if (!preg_match('/^[A-Za-z0-9_]+_demo$/', $cliDatabaseOverride)) {
            throw new RuntimeException('CLI database override must use a database name ending in _demo.');
        }
        $config['database'] = $cliDatabaseOverride;
    }

    $connection = new PDO(
        sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $config['host'],
            (int) $config['port'],
            $config['database']
        ),
        (string) $config['username'],
        (string) $config['password'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    return $connection;
}
