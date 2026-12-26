param(
    [ValidateRange(1, 65535)][int]$Port = 8000,
    [switch]$NoBrowser,
    [switch]$CheckOnly
)

$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
$address = "127.0.0.1:$Port"
$url = "http://$address/"

function Test-ConsultEasePage {
    try {
        $page = Invoke-WebRequest -UseBasicParsing -Uri $url -TimeoutSec 5 -MaximumRedirection 0
    } catch [System.Net.WebException] {
        if ($_.Exception.Status -eq [System.Net.WebExceptionStatus]::ConnectFailure) {
            return $false
        }
        throw "The server at $url did not return the sign-in page. Check storage\logs and the local configuration."
    }
    if ($page.Content -notmatch 'ConsultEase' -or $page.Content -notmatch 'name="useremail"') {
        throw "A different page is using $url. Check the program listening on port $Port."
    }
    return $true
}

foreach ($required in @('.env', 'vendor\autoload.php', 'artisan', 'server.php', 'public\index.php')) {
    if (-not (Test-Path -LiteralPath (Join-Path $root $required) -PathType Leaf)) {
        throw "Missing $required. Complete the local setup in README.md first."
    }
}
$php = Join-Path $root 'storage\framework\testing\php82\php.exe'
if (-not (Test-Path -LiteralPath $php -PathType Leaf)) {
    $php = (Get-Command php.exe -CommandType Application -ErrorAction SilentlyContinue | Select-Object -First 1).Source
    if (-not $php) {
        throw 'PHP was not found. Install PHP 8.2 and add it to PATH.'
    }
}

# A public page can render even when authentication queries would fail.
Push-Location -LiteralPath $root
try {
    & $php artisan consultease:check --no-interaction
    if ($LASTEXITCODE -ne 0) {
        throw 'ConsultEase setup is incomplete. Resolve the error above before starting the site.'
    }
} finally {
    Pop-Location
}
if ($CheckOnly) { return }

if (-not (Test-ConsultEasePage)) {
    Write-Host "Starting ConsultEase at $url"
    $server = Start-Process -FilePath $php -WorkingDirectory $root -WindowStyle Hidden -PassThru `
        -ArgumentList '-S', $address, '-t', 'public', 'server.php'
    $ready = $false
    for ($attempt = 0; $attempt -lt 5; $attempt++) {
        Start-Sleep -Milliseconds 300
        if ($server.HasExited) { break }
        if (Test-ConsultEasePage) {
            $ready = $true
            break
        }
    }
    if (-not $ready) {
        throw "PHP could not serve $url. Check that port $Port is free and PHP is installed correctly."
    }
    Write-Host "Started PHP process $($server.Id)."
}

Write-Host "ConsultEase is ready at $url"
if (-not $NoBrowser) {
    Start-Process -FilePath $url
}
