[CmdletBinding()]
param()

$ErrorActionPreference = 'Stop'
$projectRoot = Split-Path -Parent $PSScriptRoot
$php = 'C:\xampp\php\php.exe'

if (-not (Test-Path -LiteralPath $php)) {
    throw "PHP was not found at $php"
}

$failures = [System.Collections.Generic.List[string]]::new()
$phpFiles = Get-ChildItem -LiteralPath $projectRoot -Recurse -File -Filter '*.php'

foreach ($file in $phpFiles) {
    & $php -l $file.FullName *> $null
    if ($LASTEXITCODE -ne 0) {
        $failures.Add("PHP syntax: $($file.FullName)")
    }
}
Write-Host "[PASS] PHP syntax ($($phpFiles.Count) files)"

$loginResponse = Invoke-WebRequest -Uri 'http://localhost/PassionCoreHMS/login.php' -UseBasicParsing
if ($loginResponse.StatusCode -ne 200) {
    $failures.Add('Login page did not return HTTP 200.')
} elseif ($loginResponse.Content -notmatch '/assets/vendor/bootstrap/bootstrap\.min\.css') {
    $failures.Add('Login page does not reference local Bootstrap.')
} else {
    Write-Host '[PASS] Login HTTP and local Bootstrap reference'
}

$bootstrapResponse = Invoke-WebRequest `
    -Uri 'http://localhost/PassionCoreHMS/assets/vendor/bootstrap/bootstrap.min.css' `
    -UseBasicParsing
if ($bootstrapResponse.StatusCode -ne 200 -or $bootstrapResponse.Content.Length -lt 200000) {
    $failures.Add('Local Bootstrap asset is unavailable or incomplete.')
} else {
    Write-Host '[PASS] Local Bootstrap asset'
}

$blockedPaths = @(
    'database/schema.sql',
    'database/backup_database.ps1',
    'config/database.local.php',
    'README.md',
    '.gitignore'
)
foreach ($path in $blockedPaths) {
    try {
        Invoke-WebRequest -Uri "http://localhost/PassionCoreHMS/$path" -UseBasicParsing | Out-Null
        $failures.Add("Sensitive path is publicly accessible: $path")
    } catch {
        if ($_.Exception.Response.StatusCode.value__ -ne 403) {
            $failures.Add("Sensitive path returned an unexpected status: $path")
        }
    }
}
if (-not ($failures | Where-Object { $_ -like 'Sensitive path*' })) {
    Write-Host '[PASS] Sensitive web paths blocked'
}

& $php (Join-Path $PSScriptRoot 'database_regression.php')
if ($LASTEXITCODE -ne 0) {
    $failures.Add('Database regression checks failed.')
}

if ($failures.Count -gt 0) {
    $failures | ForEach-Object { Write-Error $_ }
    exit 1
}

Write-Host 'All PassionCoreHMS regression checks passed.'
