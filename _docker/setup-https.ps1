# Creates a locally trusted HTTPS certificate for the Docker stack.
#
# Run it once from anywhere, then rebuild the containers:
#
#   .\_docker\setup-https.ps1
#   cd _docker; docker compose --env-file .env up -d --build
#
# The script delegates trust management to mkcert, because the certificate has
# to be trusted by the host system and browsers, which a container cannot do.
$ErrorActionPreference = 'Stop'

$certDir = Join-Path $PSScriptRoot 'dockerfiles/nginx/certs'

$mkcert = Get-Command mkcert -ErrorAction SilentlyContinue
if (-not $mkcert) {
    Write-Host 'mkcert was not found in PATH.' -ForegroundColor Yellow
    Write-Host 'Install it first: https://github.com/FiloSottile/mkcert#installation'
    Write-Host 'For example: winget install FiloSottile.mkcert'
    Write-Host '             choco install mkcert'
    Write-Host '             scoop install mkcert'
    exit 1
}

New-Item -ItemType Directory -Force -Path $certDir | Out-Null

& $mkcert.Source -install
if ($LASTEXITCODE -ne 0) {
    Write-Error 'mkcert -install failed.'
    exit $LASTEXITCODE
}

& $mkcert.Source -cert-file (Join-Path $certDir 'nginx.crt') -key-file (Join-Path $certDir 'nginx.key') localhost 127.0.0.1 '::1'
if ($LASTEXITCODE -ne 0) {
    Write-Error 'Certificate generation failed.'
    exit $LASTEXITCODE
}

Write-Host ''
Write-Host "Certificates written to $certDir."
Write-Host 'Rebuild the containers so nginx picks them up:'
Write-Host '  cd _docker'
Write-Host '  docker compose --env-file .env up -d --build'
