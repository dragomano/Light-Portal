---
description: Elenco dei requisiti per l'installazione del portale, nonché soluzioni a possibili problemi
order: 1
---

# Installazione

Non c'è molto da dire qui. Light Portal puoi installarlo come qualsiasi altra modifica di SMF - attraverso il gestore pacchetti.

## Requisiti

- [SMF 2.1.x](https://download.simplemachines.org)
- Browser moderno con JavaScript abilitato
- Internet (il portale e molti plugin caricano script e stili dalla CDN)
- PHP 8.2 o superiore
- Estensione PHP `intl` per localizzare correttamente alcune stringhe di lingua
- Estensioni PHP `dom` e `simplexml` per esportare/importare pagine e blocchi
- Estensione PHP `zip` per esportare/importare plugin
- MySQL 5.7+ / MariaDB 10.5+ / PostgreSQL 12+

:::info Nota

È sufficiente scaricare il pacchetto con i file del portale dal [catalogo ufficiale](https://custom.simplemachines.org/mods/index.php?mod=4244) e caricarlo tramite il gestore pacchetti sul tuo forum.

:::

## Testing

Puoi provare il [file Docker](https://github.com/dragomano/Light-Portal/tree/master/_docker) o se preferisci le applicazioni LAMP/WAMP/MAMP.

### Docker

Dalla radice del repository entra in `_docker` e copia `.env.example` in `.env` prima del primo avvio.

```sh
cd _docker
cp .env.example .env
```

In PowerShell usa `Copy-Item .env.example .env`.

Modifica `.env` lasciando valorizzate `PHP_VERSION` e `SMF_VERSION`. Verifica la configurazione e avvia i container da `_docker`.

```sh
docker compose --env-file .env config --quiet
docker compose --env-file .env up -d --build
```

Compose non carica automaticamente `.env.example`. Se una versione manca o è vuota, la configurazione si interrompe con un messaggio che indica `.env`. Senza il controllo, una `PHP_VERSION` vuota sostituirebbe il valore predefinito del Dockerfile creando il nome immagine non valido `php:-fpm`.

Se il download di SMF restituisce HTTP 403, ad esempio per un controllo di Cloudflare, scarica dal browser lo ZIP di installazione completo e gli ZIP delle lingue dal [sito ufficiale di download di SMF](https://download.simplemachines.org). Salvali in `_docker/dockerfiles/downloads` con questi nomi per `SMF_VERSION=2.1.8`.

- `smf_2-1-8_install.zip`
- `smf_2-1-8_language-<your_language>.zip` (facoltativo, ad esempio `smf_2-1-8_language-russian.zip` o `smf_2-1-8_language-spanish_es.zip`)

Per altre versioni, adegua i nomi a `.env` sostituendo i punti con trattini. Ripeti lo stesso comando Compose. La build usa gli archivi locali, scarica il pacchetto di installazione se manca, segue i reindirizzamenti e segnala gli errori HTTP. Verifica ogni ZIP prima di estrarlo. Usa il pacchetto di installazione completo. L’archivio dei sorgenti su GitHub ha una struttura diversa e richiede configurazione aggiuntiva.

I pacchetti di lingua vengono letti solo da `_docker/dockerfiles/downloads`. Viene installato ogni file `smf_<version>_language-<language>.zip` presente nella cartella, quindi non serve modificare il Dockerfile per usare un’altra lingua. In assenza di archivi di lingua, viene usato solo il pacchetto di installazione e SMF mantiene i file inglesi inclusi.

`_docker/dockerfiles/dump.sql` è il modello con cui si inizializza il database. Durante la build da `_docker/dockerfiles/mariadb/Dockerfile`, `_docker/dockerfiles/mariadb/render-smf-dump.sh` legge `SMF_VERSION` da `.env` e aggiorna `smfVersion`, i file informativi di amministrazione e il log di installazione. Il dump non richiede modifiche e all’avvio non serve accesso in scrittura a `/docker-entrypoint-initdb.d`. MariaDB importa il dump solo quando crea il volume. Se cambi `SMF_VERSION`, ricrea il volume con `docker compose --env-file .env down -v` e poi `up -d --build`. L’operazione elimina i dati del database.

#### HTTPS senza avvisi del browser

L’immagine nginx contiene un certificato autofirmato. Esegui una volta lo script di configurazione. Usa [mkcert](https://github.com/FiloSottile/mkcert) per aggiungere un’autorità locale all’archivio attendibile del sistema e salva il certificato in `_docker/dockerfiles/nginx/certs`, ignorato da Git.

```sh
sh _docker/setup-https.sh
```

In Windows esegui `.\_docker\setup-https.ps1`. Installa mkcert se lo script segnala che manca. Ricostruisci l’immagine nginx per includere il certificato.

```sh
cd _docker
docker compose --env-file .env up -d --build
```

Il certificato è valido per `localhost`, `127.0.0.1` e `::1`. `https://localhost` si apre senza avvisi. Ripeti script e build alla scadenza. Firefox ha un archivio di attendibilità separato. Se continua ad avvisare in Windows o macOS, imposta `security.enterprise_roots.enabled` su `true` in `about:config`.
