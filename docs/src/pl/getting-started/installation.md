---
description: Wykaz wymogów dotyczących instalacji portali oraz rozwiązań możliwych problemów
order: 1
---

# Instalacja

Nie ma tutaj żadnych subtelności. Light Portal może być zainstalowany tak jak każda inna modyfikacja dla SMF, poprzez menedżera pakietów.

## Wymagania

- [SMF 2.1.x](https://download.simplemachines.org)
- Nowoczesna przeglądarka z włączonym JavaScript
- Internet (portal i wiele wtyczek ładuje skrypty i style z CDN)
- PHP 8.2 lub nowsze
- Rozszerzenie PHP `intl` do poprawnej lokalizacji niektórych ciągów językowych
- Rozszerzenia PHP `dom` i `simplexml` do eksportu/importu stron i bloków
- Rozszerzenie PHP `zip` do eksportu/importu wtyczek
- MySQL 5.7+ / MariaDB 10.5+ / PostgreSQL 12+

:::info Notatka

Wystarczy pobrać pakiet z plikami portalu z [oficjalnego katalogu](https://custom.simplemachines.org/mods/index.php?mod=4244) i przesłać go za pomocą menedżera pakietów na swoim forum.

:::

## Testowanie

Możesz wypróbować nasze [pliki Docker](https://github.com/dragomano/Light-Portal/tree/master/_docker) lub swoją ulubioną aplikację LAMP/WAMP/MAMP.

### Docker

Z katalogu głównego repozytorium przejdź do `_docker` i przed pierwszym uruchomieniem skopiuj `.env.example` do `.env`.

```sh
cd _docker
cp .env.example .env
```

W PowerShellu użyj `Copy-Item .env.example .env`.

Dostosuj `.env` i podaj wartości `PHP_VERSION` oraz `SMF_VERSION`. Sprawdź konfigurację i uruchom kontenery z katalogu `_docker`.

```sh
docker compose --env-file .env config --quiet
docker compose --env-file .env up -d --build
```

Compose nie wczytuje automatycznie `.env.example`. Brak wersji lub pusta wartość zatrzymuje konfigurację z komunikatem wskazującym na `.env`. Bez tej kontroli pusta wartość `PHP_VERSION` nadpisałaby domyślną wartość z Dockerfile, dając nieprawidłową nazwę obrazu `php:-fpm`.

Gdy pobieranie SMF kończy się błędem HTTP 403, np. podczas weryfikacji Cloudflare, pobierz pełny ZIP instalacyjny i ZIP-y z tłumaczeniami z [oficjalnej strony pobierania SMF](https://download.simplemachines.org). Umieść je w `_docker/dockerfiles/downloads` pod poniższymi nazwami dla `SMF_VERSION=2.1.8`.

- `smf_2-1-8_install.zip`
- `smf_2-1-8_language-<your_language>.zip` (opcjonalnie, np. `smf_2-1-8_language-russian.zip` lub `smf_2-1-8_language-spanish_es.zip`)

Dla innej wersji dopasuj nazwy do `.env`, zastępując kropki łącznikami. Ponów to samo polecenie Compose. Kompilacja korzysta z lokalnych archiwów, pobiera brakujący instalator, podąża za przekierowaniami i zgłasza błędy HTTP. Sprawdza każdy ZIP przed rozpakowaniem. Użyj pełnej paczki instalacyjnej. Archiwum źródeł z GitHuba ma inną strukturę i wymaga dodatkowej konfiguracji.

Pakiety językowe są pobierane wyłącznie z `_docker/dockerfiles/downloads`. Instalowane są wszystkie znajdujące się tam pliki `smf_<version>_language-<language>.zip`, więc użycie innego języka nie wymaga zmian w Dockerfile. Gdy nie ma archiwum językowego, używany jest tylko pakiet instalacyjny, a SMF zachowuje wbudowane pliki angielskie.

`_docker/dockerfiles/dump.sql` jest szablonem inicjalizacji bazy. Podczas budowy obrazu z `_docker/dockerfiles/mariadb/Dockerfile` skrypt `_docker/dockerfiles/mariadb/render-smf-dump.sh` aktualizuje `smfVersion`, pliki informacyjne administratora i dziennik instalacji na podstawie `SMF_VERSION` z `.env`. Zrzut nie wymaga edycji, a uruchomienie nie wymaga zapisu w `/docker-entrypoint-initdb.d`. MariaDB importuje zrzut tylko przy tworzeniu woluminu. Po zmianie `SMF_VERSION` odtwórz wolumin poleceniami `docker compose --env-file .env down -v` i `up -d --build`. Spowoduje to usunięcie danych bazy.

#### HTTPS bez ostrzeżeń przeglądarki

Obraz nginx zawiera samopodpisany certyfikat. Uruchom skrypt konfiguracyjny raz. Używa [mkcert](https://github.com/FiloSottile/mkcert), aby dodać lokalny urząd certyfikacji do magazynu zaufania systemu i zapisać certyfikat w `_docker/dockerfiles/nginx/certs`, pomijanym przez Git.

```sh
sh _docker/setup-https.sh
```

W systemie Windows uruchom `.\_docker\setup-https.ps1`. Zainstaluj mkcert, jeśli skrypt zgłosi jego brak. Następnie przebuduj obraz nginx, aby zawierał certyfikat.

```sh
cd _docker
docker compose --env-file .env up -d --build
```

Certyfikat obejmuje `localhost`, `127.0.0.1` i `::1`. `https://localhost` otwiera się bez ostrzeżeń. Po wygaśnięciu powtórz skrypt i przebudowę. Firefox ma osobny magazyn zaufania. Jeśli ostrzega w Windows lub macOS, ustaw `security.enterprise_roots.enabled` na `true` w `about:config`.
