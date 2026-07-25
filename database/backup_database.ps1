[CmdletBinding()]
param(
    [string]$Database = 'passioncore_hms',
    [string]$BackupDirectory = 'D:\Projects\PassionCoreHMS_Backups',
    [string]$MySqlBin = 'C:\xampp\mysql\bin',
    [string]$User = 'root',
    [string]$Password = ''
)

$ErrorActionPreference = 'Stop'

$dumpExecutable = Join-Path $MySqlBin 'mysqldump.exe'
if (-not (Test-Path -LiteralPath $dumpExecutable -PathType Leaf)) {
    throw "mysqldump.exe was not found at: $dumpExecutable"
}

if ($Database -notmatch '^[A-Za-z0-9_]+$') {
    throw 'Database names may contain only letters, numbers, and underscores.'
}

if (-not (Test-Path -LiteralPath $BackupDirectory)) {
    New-Item -ItemType Directory -Path $BackupDirectory | Out-Null
}

$resolvedBackupDirectory = (Resolve-Path -LiteralPath $BackupDirectory).Path
$timestamp = Get-Date -Format 'yyyyMMdd-HHmmss'
$backupFile = Join-Path $resolvedBackupDirectory "$Database-$timestamp.sql"
$temporaryFile = "$backupFile.incomplete"

$arguments = @(
    '--host=127.0.0.1',
    '--port=3306',
    "--user=$User",
    '--single-transaction',
    '--quick',
    '--routines',
    '--triggers',
    '--events',
    '--default-character-set=utf8mb4',
    "--result-file=$temporaryFile",
    $Database
)
$previousMySqlPassword = [Environment]::GetEnvironmentVariable('MYSQL_PWD', 'Process')

try {
    if ($Password -ne '') {
        [Environment]::SetEnvironmentVariable('MYSQL_PWD', $Password, 'Process')
    }

    & $dumpExecutable @arguments
    if ($LASTEXITCODE -ne 0) {
        throw "mysqldump failed with exit code $LASTEXITCODE."
    }
    if ((-not (Test-Path -LiteralPath $temporaryFile -PathType Leaf)) -or
        ((Get-Item -LiteralPath $temporaryFile).Length -eq 0)) {
        throw 'The generated backup is empty.'
    }

    Move-Item -LiteralPath $temporaryFile -Destination $backupFile
    $hash = (Get-FileHash -LiteralPath $backupFile -Algorithm SHA256).Hash
    $size = (Get-Item -LiteralPath $backupFile).Length

    Write-Output "Backup completed successfully."
    Write-Output "File: $backupFile"
    Write-Output "Size: $size bytes"
    Write-Output "SHA256: $hash"
} finally {
    [Environment]::SetEnvironmentVariable('MYSQL_PWD', $previousMySqlPassword, 'Process')
    if (Test-Path -LiteralPath $temporaryFile) {
        Remove-Item -LiteralPath $temporaryFile -Force
    }
}
