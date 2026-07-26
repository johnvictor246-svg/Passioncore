[CmdletBinding()]
param(
    [string]$Database = 'passioncore_hms_demo',
    [string]$MySqlBin = 'C:\xampp\mysql\bin',
    [string]$Php = 'C:\xampp\php\php.exe',
    [string]$User = 'root',
    [string]$Password = '',
    [string]$AppUser = 'passioncore_app',
    [switch]$ConfirmReset
)

$ErrorActionPreference = 'Stop'

if ($Database -notmatch '^[A-Za-z0-9_]+_demo$') {
    throw 'The demo database name must contain only letters, numbers, or underscores and end in _demo.'
}
if (-not $ConfirmReset) {
    throw 'Demo reset is destructive. Re-run with -ConfirmReset.'
}
if ($AppUser -notmatch '^[A-Za-z0-9_]+$') {
    throw 'The application database username contains unsupported characters.'
}

$mysql = Join-Path $MySqlBin 'mysql.exe'
foreach ($executable in @($mysql, $Php)) {
    if (-not (Test-Path -LiteralPath $executable -PathType Leaf)) {
        throw "Required executable was not found: $executable"
    }
}

$schema = Join-Path $PSScriptRoot 'schema.sql'
$seedScript = Join-Path $PSScriptRoot 'seed_demo.php'
$temporarySchema = Join-Path ([IO.Path]::GetTempPath()) "passioncore-demo-$([guid]::NewGuid().ToString('N')).sql"
$previousMySqlPassword = [Environment]::GetEnvironmentVariable('MYSQL_PWD', 'Process')
$previousDemoUser = [Environment]::GetEnvironmentVariable('DEMO_DB_USER', 'Process')
$previousDemoPassword = [Environment]::GetEnvironmentVariable('DEMO_DB_PASSWORD', 'Process')

try {
    if ($Password -ne '') {
        [Environment]::SetEnvironmentVariable('MYSQL_PWD', $Password, 'Process')
    }

    $schemaContent = [IO.File]::ReadAllText($schema).Replace('passioncore_hms', $Database)
    [IO.File]::WriteAllText($temporarySchema, $schemaContent, [Text.UTF8Encoding]::new($false))

    & $mysql --host=127.0.0.1 --port=3306 "--user=$User" `
        -e "DROP DATABASE IF EXISTS ``$Database``;"
    if ($LASTEXITCODE -ne 0) {
        throw "Could not reset demo database (exit code $LASTEXITCODE)."
    }

    $sourcePath = $temporarySchema.Replace('\', '/')
    & $mysql --host=127.0.0.1 --port=3306 "--user=$User" "--execute=source $sourcePath"
    if ($LASTEXITCODE -ne 0) {
        throw "Could not import the demo schema (exit code $LASTEXITCODE)."
    }

    & $mysql --host=127.0.0.1 --port=3306 "--user=$User" `
        -e "GRANT SELECT, INSERT, UPDATE, DELETE ON ``$Database``.* TO '$AppUser'@'127.0.0.1'; FLUSH PRIVILEGES;"
    if ($LASTEXITCODE -ne 0) {
        throw "Could not grant the application user access to the demo database (exit code $LASTEXITCODE)."
    }

    [Environment]::SetEnvironmentVariable('DEMO_DB_USER', $User, 'Process')
    [Environment]::SetEnvironmentVariable('DEMO_DB_PASSWORD', $Password, 'Process')
    & $Php $seedScript $Database
    if ($LASTEXITCODE -ne 0) {
        throw "Could not seed the demo database (exit code $LASTEXITCODE)."
    }
} finally {
    [Environment]::SetEnvironmentVariable('MYSQL_PWD', $previousMySqlPassword, 'Process')
    [Environment]::SetEnvironmentVariable('DEMO_DB_USER', $previousDemoUser, 'Process')
    [Environment]::SetEnvironmentVariable('DEMO_DB_PASSWORD', $previousDemoPassword, 'Process')
    if (Test-Path -LiteralPath $temporarySchema) {
        Remove-Item -LiteralPath $temporarySchema -Force
    }
}
