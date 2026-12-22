---
description: Liste der Anforderungen für die Portal-Installation sowie Lösungen für mögliche Probleme
order: 1
---

# Installation

Hier sind keine Besonderheiten zu beachten. Light Portal kann wie jede andere Modifikation für SMF installiert werden – durch die Paketverwaltung.

## Anforderungen

- [SMF 2.1.x](https://download.simplemachines.org)
- Moderner Browser mit aktiviertem JavaScript
- Internet (das Portal und viele Plugins laden Scripts und Styles aus CDNs)
- PHP 8.2 oder höher
- PHP-Erweiterung `intl` um einige Sprachen-Strings korrekt zu lokalisieren
- PHP-Erweiterungen `dom` und `simplexml`, um Seiten und Blöcke zu exportieren/importieren
- PHP-Erweiterung `zip` um Plugins zu exportieren/importieren
- MySQL 5.7+ / MariaDB 10.5+ / PostgreSQL 12+

:::info Hinweis

Es reicht aus, das Paket mit den Portaldateien aus dem [offiziellen Katalog](https://custom.simplemachines.org/mods/index.php?mod=4244) herunterzuladen und über den Paketmanager in deinem Forum hochzuladen.

:::

## Testing

Probieren Sie die [Docker-Dateien](https://github.com/dragomano/Light-Portal/tree/master/_docker) oder eine LAMP/WAMP/MAMP-Umgebung Ihrer Wahl aus.

### Docker

Wechseln Sie vom Stammverzeichnis des Repositorys nach `_docker` und kopieren Sie vor dem ersten Start `.env.example` nach `.env`.

```sh
cd _docker
cp .env.example .env
```

In PowerShell verwenden Sie `Copy-Item .env.example .env`.

Bearbeiten Sie `.env` und setzen Sie `PHP_VERSION` und `SMF_VERSION` auf nicht leere Werte. Prüfen Sie die Konfiguration und starten Sie die Container aus `_docker`.

```sh
docker compose --env-file .env config --quiet
docker compose --env-file .env up -d --build
```

Compose lädt `.env.example` nicht automatisch. Fehlende oder leere Versionen brechen die Prüfung mit einem Hinweis auf `.env` ab. Ohne diese Prüfung würde eine leere `PHP_VERSION` den Dockerfile-Standard überschreiben und den ungültigen Imagenamen `php:-fpm` erzeugen.

Scheitert der SMF-Download mit HTTP 403, etwa durch eine Cloudflare-Browserprüfung, laden Sie das vollständige Installations-ZIP und die Sprachpakete im Browser von der [offiziellen SMF-Downloadseite](https://download.simplemachines.org) herunter. Speichern Sie die Dateien für `SMF_VERSION=2.1.8` unter diesen Namen in `_docker/dockerfiles/downloads`.

- `smf_2-1-8_install.zip`
- `smf_2-1-8_language-<your_language>.zip` (optional, etwa `smf_2-1-8_language-russian.zip` oder `smf_2-1-8_language-spanish_es.zip`)

Passen Sie die Dateinamen bei einer anderen Version an `.env` an und ersetzen Sie Punkte durch Bindestriche. Führen Sie denselben Compose-Befehl erneut aus. Der Build verwendet lokale Archive, lädt ein fehlendes Installationspaket unter Beachtung von Weiterleitungen herunter und meldet HTTP-Fehler. Er prüft jedes ZIP vor dem Entpacken. Verwenden Sie das vollständige Installationspaket. Das GitHub-Quellarchiv ist anders aufgebaut und erfordert zusätzliche Einrichtung.

Sprachpakete werden nur aus `_docker/dockerfiles/downloads` geladen. Alle dort vorhandenen Dateien nach dem Muster `smf_<version>_language-<language>.zip` werden installiert. Für eine andere Sprache ist daher keine Änderung am Dockerfile nötig. Fehlt ein Spracharchiv, wird nur das Installationspaket verwendet und SMF behält die mitgelieferten englischen Dateien.

`_docker/dockerfiles/dump.sql` dient als Vorlage zur Initialisierung der Datenbank. Das Image entsteht aus `_docker/dockerfiles/mariadb/Dockerfile`. Dabei aktualisiert `_docker/dockerfiles/mariadb/render-smf-dump.sh` mit `SMF_VERSION` aus `.env` den Wert `smfVersion`, die Admin-Infodateien und das Installationsprotokoll. Der Dump braucht keine Anpassung und `/docker-entrypoint-initdb.d` beim Start keinen Schreibzugriff. MariaDB importiert den Dump nur beim Anlegen des Volumes. Erstellen Sie das Volume nach einer Änderung von `SMF_VERSION` mit `docker compose --env-file .env down -v` und anschließend `up -d --build` neu. Dabei werden die Daten gelöscht.

#### HTTPS ohne Browserwarnungen

Das nginx-Image enthält ein selbstsigniertes Zertifikat. Führen Sie das Einrichtungsskript einmal aus. Es fügt über [mkcert](https://github.com/FiloSottile/mkcert) eine lokale Zertifizierungsstelle zum Vertrauensspeicher hinzu und speichert das Zertifikat im von Git ignorierten Verzeichnis `_docker/dockerfiles/nginx/certs`.

```sh
sh _docker/setup-https.sh
```

Unter Windows führen Sie `.\_docker\setup-https.ps1` aus. Installieren Sie mkcert, falls das Skript meldet, dass es fehlt. Erstellen Sie danach das nginx-Image neu, damit es das Zertifikat enthält.

```sh
cd _docker
docker compose --env-file .env up -d --build
```

Das Zertifikat gilt für `localhost`, `127.0.0.1` und `::1`. `https://localhost` öffnet sich ohne Warnung. Wiederholen Sie Skript und Build nach Ablauf. Firefox hat einen eigenen Vertrauensspeicher. Warnt er unter Windows oder macOS weiterhin, setzen Sie `security.enterprise_roots.enabled` in `about:config` auf `true`.
