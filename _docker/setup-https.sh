#!/bin/sh
# Creates a locally trusted HTTPS certificate for the Docker stack.
#
# Run it once from anywhere, then rebuild the containers:
#
#   sh _docker/setup-https.sh
#   cd _docker && docker compose --env-file .env up -d --build
#
# The script delegates trust management to mkcert, because the certificate has
# to be trusted by the host system and browsers, which a container cannot do.
set -eu

script_dir=$(CDPATH= cd -- "$(dirname -- "$0")" && pwd)
cert_dir=$script_dir/dockerfiles/nginx/certs

if ! command -v mkcert >/dev/null 2>&1; then
	printf 'mkcert was not found in PATH.\n' >&2
	printf 'Install it first: https://github.com/FiloSottile/mkcert#installation\n' >&2
	printf 'For example: brew install mkcert (macOS), choco install mkcert (Windows).\n' >&2
	exit 1
fi

mkdir -p "$cert_dir"

mkcert -install
mkcert -cert-file "$cert_dir/nginx.crt" -key-file "$cert_dir/nginx.key" localhost 127.0.0.1 ::1

printf '\nCertificates written to %s.\n' "$cert_dir"
printf 'Rebuild the containers so nginx picks them up:\n'
printf '  cd _docker\n'
printf '  docker compose --env-file .env up -d --build\n'
