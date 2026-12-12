---
description: List of requirements for portal installation, as well as solutions to possible problems
order: 1
---

# Installation

Nothing tricky here. Light Portal can be installed like any other modification for SMF — through the package manager.

## Requirements

- [SMF 2.1.x](https://download.simplemachines.org)
- Modern browser with JavaScript enabled
- Internet (the portal and many plugins load scripts and styles from CDN)
- PHP 8.2 or higher
- PHP extension `intl` to localize some language strings properly
- PHP extensions `dom` and `simplexml` to export/import pages and blocks
- PHP extension `zip` to export/import plugins
- MySQL 5.7+ / MariaDB 10.5+ / PostgreSQL 12+

:::info Note

It is enough to download the package with the portal files from the [official catalog](https://custom.simplemachines.org/mods/index.php?mod=4244) and upload via the package manager on your forum.

:::

## Testing

You can try our [Docker files](https://github.com/dragomano/Light-Portal/tree/master/_docker) or your preferred LAMP/WAMP/MAMP app.

### Docker

From the repository root, enter `_docker` and copy `.env.example` to `.env` before the first run:

```sh
cd _docker
cp .env.example .env
```

In PowerShell, use `Copy-Item .env.example .env` to copy the file.

Edit `.env` as needed, keeping `PHP_VERSION` and `SMF_VERSION` non-empty. Then validate the configuration and start the containers from `_docker`:

```sh
docker compose --env-file .env config --quiet
docker compose --env-file .env up -d --build
```

Compose does not load `.env.example` automatically. Missing or empty versions stop configuration with a message pointing to `.env`. Without this check, an empty `PHP_VERSION` overrides the Dockerfile default and produces the invalid image name `php:-fpm`.

If downloading SMF fails with HTTP 403 (for example, a Cloudflare browser check), download the full install ZIP and language ZIPs from the [official SMF downloads site](https://download.simplemachines.org) in your browser. Place them in `_docker/dockerfiles/downloads` with these filenames for `SMF_VERSION=2.1.8`:

- `smf_2-1-8_install.zip`
- `smf_2-1-8_language-<your_language>.zip` (optional, for example `smf_2-1-8_language-russian.zip` or `smf_2-1-8_language-spanish_es.zip`)

For another SMF version, adjust the version in the filenames to match `.env`, replacing dots with hyphens. Run the same Compose command again to rebuild. The build uses local archives when present and downloads a missing install package, following redirects and reporting HTTP errors. Each ZIP is checked before extraction. Use the full install package for SMF; the GitHub source archive has a different layout and requires additional setup.

Language packs are taken only from `_docker/dockerfiles/downloads`; every `smf_<version>_language-<language>.zip` found there is installed, so no Dockerfile change is needed for a different language. When no language archive is present, only the install package is used and SMF keeps its built-in English files.

`_docker/dockerfiles/dump.sql` seeds the database and is used as a template. The database image is built from `_docker/dockerfiles/mariadb/Dockerfile`, and `_docker/dockerfiles/mariadb/render-smf-dump.sh` replaces the stored SMF version (`smfVersion`, the admin info files and the install log) with `SMF_VERSION` from `.env` while the image is built. The dump therefore never needs editing when the version changes, and no write access to `/docker-entrypoint-initdb.d` is required at container start. MariaDB imports the dump only while the database volume is created; after changing `SMF_VERSION` recreate the volume with `docker compose --env-file .env down -v` before `up -d --build`, keeping in mind that this deletes the database data.

#### HTTPS without browser warnings

The nginx image contains a self-signed certificate, so browsers report it as untrusted. Run the setup script once; it uses [mkcert](https://github.com/FiloSottile/mkcert) to add a local CA to the system trust store and writes the certificate to `_docker/dockerfiles/nginx/certs` (ignored by Git):

```sh
sh _docker/setup-https.sh
```

On Windows, run `.\_docker\setup-https.ps1` instead. Install mkcert first if the script reports that it is missing. Then rebuild nginx so the certificate is copied into the image:

```sh
cd _docker
docker compose --env-file .env up -d --build
```

The certificate is valid for `localhost`, `127.0.0.1` and `::1`, so `https://localhost` opens without a warning. Re-run the script and rebuild after it expires. Firefox keeps a separate trust store: if it still warns on Windows or macOS, set `security.enterprise_roots.enabled` to `true` in `about:config`.
