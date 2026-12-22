---
description: Seznam zahtev za namestitev portala ter rešitve morebitnih težav
order: 1
---

# Namestitev

Tukaj ni nobenih posebnosti. Light Portal se lahko namesti kot katera koli druga modifikacija za SMF - preko upravitelja paketov.

## Pogoji

- [SMF 2.1.x](https://download.simplemachines.org)
- Sodoben brskalnik z omogočenim JavaScript-om
- Internet (portal in mnogi vtičniki nalagajo skripte in sloge iz CDN)
- PHP 8.2 ali novejša verzija
- PHP razširitev `intl` za pravilno lokalizacijo nekaterih jezikovnih nizov
- PHP razširitvi `dom` in `simplexml` za izvoz/uvoz strani in blokov
- PHP razširitev `zip` za izvoz/uvoz vtičnikov
- MySQL 5.7+ / MariaDB 10.5+ / PostgreSQL 12+

:::info Opomba

Dovolj je, da preneseš paket z datotekami portala iz [uradnega kataloga](https://custom.simplemachines.org/mods/index.php?mod=4244) in ga naložiš preko upravitelja paketov na svojem forumu.

:::

## Testiranje

Lahko preizkusiš naše [Docker datoteke](https://github.com/dragomano/Light-Portal/tree/master/_docker) ali svojo priljubljeno LAMP/WAMP/MAMP aplikacijo.

### Docker

Iz korena repozitorija se premakni v `_docker` in pred prvim zagonom kopiraj `.env.example` v `.env`.

```sh
cd _docker
cp .env.example .env
```

V PowerShellu uporabi `Copy-Item .env.example .env`.

Uredi `.env` in izpolni `PHP_VERSION` ter `SMF_VERSION`. Preveri konfiguracijo in zaženi vsebnike v mapi `_docker`.

```sh
docker compose --env-file .env config --quiet
docker compose --env-file .env up -d --build
```

Compose ne naloži samodejno `.env.example`. Če različica manjka ali je prazna, se konfiguracija ustavi s sporočilom o `.env`. Brez preverjanja prazna `PHP_VERSION` prepiše privzeto vrednost iz Dockerfile in ustvari neveljavno ime slike `php:-fpm`.

Če prenos SMF spodleti z napako HTTP 403, na primer zaradi preverjanja Cloudflare, v brskalniku prenesi celoten namestitveni ZIP in jezikovne ZIP-e z [uradne strani za prenose SMF](https://download.simplemachines.org). Za `SMF_VERSION=2.1.8` jih shrani v `_docker/dockerfiles/downloads` s spodnjimi imeni.

- `smf_2-1-8_install.zip`
- `smf_2-1-8_language-<your_language>.zip` (izbirno, na primer `smf_2-1-8_language-russian.zip` ali `smf_2-1-8_language-spanish_es.zip`)

Pri drugi različici imena uskladi z `.env` in pike nadomesti z vezaji. Ponovi isti ukaz Compose. Gradnja uporabi lokalne arhive, prenese manjkajoči namestitveni paket, sledi preusmeritvam in poroča o napakah HTTP. Pred razširjanjem preveri vsak ZIP. Uporabi celoten namestitveni paket. Arhiv izvorne kode na GitHubu ima drugačno zgradbo in zahteva dodatne nastavitve.

Jezikovni paketi se berejo samo iz `_docker/dockerfiles/downloads`. Namesti se vsak arhiv `smf_<version>_language-<language>.zip` v tej mapi, zato za drug jezik ni treba spreminjati datoteke Dockerfile. Če ni jezikovnega arhiva, se uporabi samo namestitveni paket, SMF pa ohrani vgrajene angleške datoteke.

`_docker/dockerfiles/dump.sql` je predloga za začetno polnjenje baze. Pri gradnji slike iz `_docker/dockerfiles/mariadb/Dockerfile` skript `_docker/dockerfiles/mariadb/render-smf-dump.sh` iz `SMF_VERSION` v `.env` posodobi `smfVersion`, datoteke skrbniških podatkov in dnevnik namestitve. Predloge ni treba urejati in zagon ne potrebuje pisanja v `/docker-entrypoint-initdb.d`. MariaDB uvozi izvoz le ob nastanku nosilca. Po spremembi `SMF_VERSION` znova ustvari nosilec z `docker compose --env-file .env down -v` in nato `up -d --build`. S tem izbrišeš podatke baze.

#### HTTPS brez opozoril brskalnika

Slika nginx vsebuje samopodpisano potrdilo. Enkrat zaženi namestitveni skript. Z [mkcert](https://github.com/FiloSottile/mkcert) doda krajevni overitelj v sistemsko shrambo zaupanja in shrani potrdilo v `_docker/dockerfiles/nginx/certs`, ki ga Git prezre.

```sh
sh _docker/setup-https.sh
```

V Windows zaženi `.\_docker\setup-https.ps1`. Namesti mkcert, če skript javi, da manjka. Nato znova zgradi nginx, da bo slika vsebovala potrdilo.

```sh
cd _docker
docker compose --env-file .env up -d --build
```

Potrdilo velja za `localhost`, `127.0.0.1` in `::1`. `https://localhost` se odpre brez opozorila. Po izteku znova zaženi skript in zgradi sliko. Firefox ima lastno shrambo zaupanja. Če v Windows ali macOS še opozarja, nastavi `security.enterprise_roots.enabled` na `true` v `about:config`.
