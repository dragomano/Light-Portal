---
description: Lijst van vereisten voor portaalinstallatie en oplossingen voor mogelijke problemen
order: 1
---

# Installeren

Er zijn geen subtiliteiten. Light Portal kan geïnstalleerd worden zoals elke andere wijziging voor SMF - via de pakketbeheerder.

## Vereisten

- [SMF 2.1.x](https://download.simplemachines.org)
- Moderne browser met JavaScript ingeschakeld
- Internet (de portal en vele plugins laden scripts en stijlen van CDN)
- PHP 8.2 of hoger
- PHP extensie `intl` om sommige taalstrings correct te lokaliseren
- PHP extensies `dom` en `simplexml` om pagina's en blokken te exporteren/importeren
- PHP extensie `zip` voor export/import plugins
- MySQL 5.7+ / MariaDB 10.5+ / PostgreSQL 12+

:::info Opmerking

Het is voldoende om het pakket met de portalbestanden te downloaden van de [officiële catalogus](https://custom.simplemachines.org/mods/index.php?mod=4244) en het via de pakketbeheerder op je forum te uploaden.

:::

## Testing

Probeer de [Docker-bestanden](https://github.com/dragomano/Light-Portal/tree/master/_docker) of gebruik je favoriete LAMP/WAMP/MAMP-omgeving.

### Docker

Ga vanuit de hoofdmap van de repository naar `_docker` en kopieer vóór de eerste start `.env.example` naar `.env`.

```sh
cd _docker
cp .env.example .env
```

Gebruik in PowerShell `Copy-Item .env.example .env`.

Bewerk `.env` en vul `PHP_VERSION` en `SMF_VERSION` in. Controleer de configuratie en start de containers vanuit `_docker`.

```sh
docker compose --env-file .env config --quiet
docker compose --env-file .env up -d --build
```

Compose laadt `.env.example` niet automatisch. Bij ontbrekende of lege versies stopt de configuratie met een melding over `.env`. Zonder die controle overschrijft een lege `PHP_VERSION` de Dockerfile-standaard en ontstaat de ongeldige imagenaam `php:-fpm`.

Mislukt de SMF-download met HTTP 403, bijvoorbeeld door een browsercontrole van Cloudflare, download dan in de browser het volledige installatie-ZIP en de taal-ZIP’s van de [officiële SMF-downloadsite](https://download.simplemachines.org). Zet ze voor `SMF_VERSION=2.1.8` met deze namen in `_docker/dockerfiles/downloads`.

- `smf_2-1-8_install.zip`
- `smf_2-1-8_language-<your_language>.zip` (optioneel, bijvoorbeeld `smf_2-1-8_language-russian.zip` of `smf_2-1-8_language-spanish_es.zip`)

Pas bij een andere versie de bestandsnamen aan `.env` aan en vervang punten door streepjes. Voer dezelfde Compose-opdracht opnieuw uit. De build gebruikt aanwezige lokale archieven, downloadt het installatiepakket als dat ontbreekt, volgt omleidingen en meldt HTTP-fouten. Elk ZIP wordt vóór uitpakken gecontroleerd. Gebruik het volledige installatiepakket. Het GitHub-bronarchief heeft een andere indeling en vergt extra configuratie.

Taalpakketten worden alleen uit `_docker/dockerfiles/downloads` geladen. Elk bestand `smf_<version>_language-<language>.zip` in die map wordt geïnstalleerd, dus voor een andere taal hoef je het Dockerfile niet aan te passen. Zonder taalarchief wordt alleen het installatiepakket gebruikt en behoudt SMF de ingebouwde Engelse bestanden.

`_docker/dockerfiles/dump.sql` is het sjabloon waarmee de database wordt gevuld. Tijdens de build vanuit `_docker/dockerfiles/mariadb/Dockerfile` vervangt `_docker/dockerfiles/mariadb/render-smf-dump.sh` de versie in `smfVersion`, de beheerinformatiebestanden en het installatielog met `SMF_VERSION` uit `.env`. Het sjabloon blijft ongemoeid en bij de start is geen schrijftoegang tot `/docker-entrypoint-initdb.d` vereist. MariaDB importeert de dump alleen bij het aanmaken van het volume. Maak na wijziging van `SMF_VERSION` het volume opnieuw aan met `docker compose --env-file .env down -v` en vervolgens `up -d --build`. Dit verwijdert de databasegegevens.

#### HTTPS zonder browserwaarschuwingen

Het nginx-image bevat een zelfondertekend certificaat. Voer het installatiescript één keer uit. Via [mkcert](https://github.com/FiloSottile/mkcert) voegt het een lokale CA toe aan de vertrouwde certificaten van het systeem en schrijft het certificaat naar `_docker/dockerfiles/nginx/certs`, dat Git negeert.

```sh
sh _docker/setup-https.sh
```

Gebruik op Windows `.\_docker\setup-https.ps1`. Installeer mkcert als het script meldt dat het ontbreekt. Bouw nginx vervolgens opnieuw om het certificaat op te nemen.

```sh
cd _docker
docker compose --env-file .env up -d --build
```

Het certificaat geldt voor `localhost`, `127.0.0.1` en `::1`. `https://localhost` opent zonder waarschuwing. Herhaal het script en de build na afloop. Firefox gebruikt een eigen opslag. Blijft Firefox op Windows of macOS waarschuwen, zet dan `security.enterprise_roots.enabled` op `true` in `about:config`.
