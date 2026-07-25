[CmdletBinding()]
param(
    [Parameter(Mandatory = $true)]
    [string]$BackupFile,

    [string]$Database = 'passioncore_hms',
    [string]$MySqlBin = 'C:\xampp\mysql\bin',
    [string]$User = 'root',
    [string]$Password = '',
    [switch]$ConfirmLiveRestore
)

$ErrorActionPreference = 'Stop'

$mysqlExecutable = Join-Path $MySqlBin 'mysql.exe'
if (-not (Test-Path -LiteralPath $mysqlExecutable -PathType Leaf)) {
    throw "mysql.exe was not found at: $mysqlExecutable"
}
if (-not (Test-Path -LiteralPath $BackupFile -PathType Leaf)) {
    throw "Backup file was not found: $BackupFile"
}
if ([IO.Path]::GetExtension($BackupFile) -ne '.sql') {
    throw 'Only .sql backup files can be restored.'
}
if ($Database -notmatch '^[A-Za-z0-9_]+$') {
    throw 'Database names may contain only letters, numbers, and underscores.'
}
if ($Database -eq 'passioncore_hms' -and -not $ConfirmLiveRestore) {
    throw 'Restoring the live database requires -ConfirmLiveRestore.'
}

$resolvedBackupFile = (Resolve-Path -LiteralPath $BackupFile).Path
$connectionArguments = @(
    '--host=127.0.0.1',
    '--port=3306',
    "--user=$User",
    '--default-character-set=utf8mb4'
)
$previousMySqlPassword = [Environment]::GetEnvironmentVariable('MYSQL_PWD', 'Process')
try {
    if ($Password -ne '') {
        [Environment]::SetEnvironmentVariable('MYSQL_PWD', $Password, 'Process')
    }

    & $mysqlExecutable @connectionArguments -e "CREATE DATABASE IF NOT EXISTS ``$Database`` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
    if ($LASTEXITCODE -ne 0) {
        throw "Database preparation failed with exit code $LASTEXITCODE."
    }

    $sourcePath = $resolvedBackupFile.Replace('\', '/')
    & $mysqlExecutable @connectionArguments $Database "--execute=source $sourcePath"
    if ($LASTEXITCODE -ne 0) {
        throw "Restore failed with exit code $LASTEXITCODE."
    }

    Write-Output "Restore completed successfully."
    Write-Output "Backup: $resolvedBackupFile"
    Write-Output "Database: $Database"
} finally {
    [Environment]::SetEnvironmentVariable('MYSQL_PWD', $previousMySqlPassword, 'Process')
}
