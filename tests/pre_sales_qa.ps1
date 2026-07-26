[CmdletBinding()]
param(
    [Parameter(Mandatory)]
    [string]$DemoPassword,
    [string]$DemoDatabase = 'passioncore_hms_demo'
)

$ErrorActionPreference = 'Stop'
$projectRoot = Split-Path -Parent $PSScriptRoot
$php = 'C:\xampp\php\php.exe'
$failures = [System.Collections.Generic.List[string]]::new()

if ($DemoDatabase -notmatch '^[A-Za-z0-9_]+_demo$') {
    throw 'The demo database name must end in _demo.'
}
if ($DemoPassword.Length -lt 12) {
    throw 'The temporary demo password is missing or invalid.'
}

& (Join-Path $PSScriptRoot 'run.ps1')
if ($LASTEXITCODE -ne 0) {
    $failures.Add('Base regression suite failed.')
}

$previousOverride = [Environment]::GetEnvironmentVariable('PASSIONCORE_CLI_DATABASE', 'Process')
try {
    [Environment]::SetEnvironmentVariable('PASSIONCORE_CLI_DATABASE', $DemoDatabase, 'Process')
    & $php (Join-Path $PSScriptRoot 'database_regression.php')
    if ($LASTEXITCODE -ne 0) {
        $failures.Add('Demo database regression checks failed.')
    }
} finally {
    [Environment]::SetEnvironmentVariable('PASSIONCORE_CLI_DATABASE', $previousOverride, 'Process')
}

& $php (Join-Path $PSScriptRoot 'demo_readiness.php') $DemoDatabase $DemoPassword
if ($LASTEXITCODE -ne 0) {
    $failures.Add('Demo account or walkthrough-data checks failed.')
}

$requiredDocuments = @(
    'documentation\DEMO.md',
    'documentation\CLIENT_PRESENTATION.md',
    'documentation\PRICING_TEMPLATE.md',
    'documentation\CLIENT_ONBOARDING.md',
    'documentation\DEPLOYMENT.md'
)
foreach ($relativePath in $requiredDocuments) {
    $path = Join-Path $projectRoot $relativePath
    if (-not (Test-Path -LiteralPath $path -PathType Leaf)) {
        $failures.Add("Required client document is missing: $relativePath")
    }
}
if (-not ($failures | Where-Object { $_ -like 'Required client document*' })) {
    Write-Host '[PASS] Required client documents'
}

$presentation = Get-Content -LiteralPath (
    Join-Path $projectRoot 'documentation\CLIENT_PRESENTATION.md'
) -Raw -Encoding utf8
$imageMatches = [regex]::Matches($presentation, 'screenshots/[^)\s]+')
if ($imageMatches.Count -lt 6) {
    $failures.Add('The presentation references fewer than six screenshots.')
}
foreach ($match in $imageMatches) {
    $imagePath = Join-Path (Join-Path $projectRoot 'documentation') $match.Value
    $imageMissing = -not (Test-Path -LiteralPath $imagePath -PathType Leaf)
    $imageTooSmall = -not $imageMissing -and (
        (Get-Item -LiteralPath $imagePath).Length -lt 20000
    )
    if ($imageMissing -or $imageTooSmall) {
        $failures.Add("Presentation screenshot is missing or incomplete: $($match.Value)")
    }
}
if (-not ($failures | Where-Object { $_ -like 'The presentation references*' -or $_ -like 'Presentation screenshot*' })) {
    Write-Host "[PASS] Presentation screenshots ($($imageMatches.Count) files)"
}

$trackedText = & git -C $projectRoot grep -I -n -E 'Demo-[0-9a-f]{12}-A1' -- .
if ($LASTEXITCODE -eq 0 -and $trackedText) {
    $failures.Add('A generated temporary demo password appears in tracked files.')
} else {
    Write-Host '[PASS] No generated temporary demo password in tracked files'
}

if ($failures.Count -gt 0) {
    $failures | ForEach-Object { Write-Error $_ }
    exit 1
}

Write-Host 'All PassionCoreHMS pre-sales QA checks passed.'
