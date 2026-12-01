param(
    [string]$ver
)

if (-not $ver) {
    $phpFile = Join-Path $PSScriptRoot "..\bd-cities-for-woocommerce.php"
    if (Test-Path $phpFile) {
        $content = [System.IO.File]::ReadAllText($phpFile)
        if ($content -match 'Version:\s*([0-9\.]+)') {
            $ver = $matches[1]
        }
    }
}

if (-not $ver) {
    Write-Host "[SYNC] No version specified or found in bd-cities-for-woocommerce.php" -ForegroundColor Yellow
    exit 0
}

$docFile = Join-Path $PSScriptRoot "..\docs\index.html"
if (Test-Path $docFile) {
    $docContent = [System.IO.File]::ReadAllText($docFile, [System.Text.Encoding]::UTF8)
    $updated = [System.Text.RegularExpressions.Regex]::Replace($docContent, '(?<=<span class="(version-tag|pill version)">v)[^<]+', $ver)
    if ($updated -ne $docContent) {
        [System.IO.File]::WriteAllText($docFile, $updated, (New-Object System.Text.UTF8Encoding($false)))
        Write-Host "  [AUTO-SYNC] docs/index.html version successfully synced to v$ver" -ForegroundColor Green
    } else {
        Write-Host "  [OK] docs/index.html is already up to date (v$ver)." -ForegroundColor Cyan
    }
}
