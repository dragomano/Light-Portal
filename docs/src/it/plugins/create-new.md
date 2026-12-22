---
description: Breve descrizione dell'interfaccia di creazione del plugin
order: 2
---

# Aggiungi Plugin

I plugin sono le estensioni che espandono le capacità del Light Portal. Per creare il tuo plugin, basta seguire le istruzioni seguenti.

## Enumerazione PluginType

Usa i casi di `PluginType` in `PluginAttribute`. Passa un caso o un array di casi a `type`. In assenza di un tipo dichiarato o ereditato, viene usato `PluginType::OTHER`.

```php
use LightPortal\Enums\PluginType;
use LightPortal\Plugins\Plugin;
use LightPortal\Plugins\PluginAttribute;

#[PluginAttribute(type: PluginType::PARSER)]
class MyFormat extends Plugin
{
    // Implementa qui gli hook contentTypes e parseContent.
}
```

Valori disponibili di PluginType

- `PluginType::ARTICLE` — Elaborazione del contenuto degli articoli
- `PluginType::BLOCK` — Blocchi
- `PluginType::BLOCK_OPTIONS` — Opzioni dei blocchi
- `PluginType::COMMENT` — Sistemi di commenti
- `PluginType::EDITOR` — Editor
- `PluginType::FRONTPAGE` — Modifiche alla pagina iniziale
- `PluginType::GAMES` — Giochi
- `PluginType::ICONS` — Librerie di icone
- `PluginType::IMPEX` — Importazione ed esportazione
- `PluginType::OTHER` — Tipo predefinito, facoltativo
- `PluginType::PAGE_OPTIONS` — Opzioni delle pagine
- `PluginType::PARSER` — Parser
- `PluginType::SEO` — Ottimizzazione per i motori di ricerca
- `PluginType::SSI` — Blocchi con funzioni SSI

I plugin che estendono `Block`, `Editor`, `GameBlock` o `SSIBlock` ereditano automaticamente il tipo. Non occorre quindi dichiarare il tipo in modo esplicito.

## Compilare i blocchi di gioco

Light Portal installa i pacchetti pubblicati `@dragomano/memory-game` e `@dragomano/chess-board` alle versioni in `pnpm-lock.yaml`. Le interfacce sono mantenute nei repository [Memory](https://github.com/dragomano/memory-game) e [ChessBoard](https://github.com/dragomano/chess-board).

Esegui i comandi dalla radice del repository Light Portal per installare le dipendenze e compilare i file del forum.

```sh
pnpm install --frozen-lockfile
pnpm run build:apps
```

La build combina gli adattatori del portale con i giochi in `src/Sources/LightPortal/Plugins/Memory` e `src/Sources/LightPortal/Plugins/ChessBoard`. ChessBoard include foglio di stile, sprite SVG, worker di Stockfish e file WASM.

Per un aggiornamento manuale, copia i file generati e le modifiche PHP nei percorsi corrispondenti sotto `Sources/LightPortal` del forum. [`addBundled()`](./all-hooks.md#prepareassets) registra i file inclusi e aggiorna le copie nel tema predefinito al caricamento dei plugin abilitati.

Modifica i testi del gioco nei JSON di `locales/` del relativo repository. Nomi, descrizioni ed etichette delle impostazioni dei blocchi sono nei file `langs/` dei plugin PHP. Il portale passa lingua e impostazioni dei blocchi alle interfacce quando vengono montate.

:::info Note

Installa e abilita **PluginMaker**, poi apri **Portale → Plugin → Aggiungi plugin** per generare la struttura iniziale.

![Creare un plugin con PluginMaker](create_plugin.png)

Gli errori di validazione, ad esempio un nome vuoto o già usato, compaiono sopra il modulo senza ricaricare la pagina.

:::

## Scelta del tipo di plugin

Scelta del tipo di plugin

| Tipo                            |                                                                                                                               Descrizione |
| ------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------: |
| `block`                         |                                                               Plugin che aggiungono nuovi tipi di blocchi per il portale. |
| `ssi`                           |                       Plugin (solitamente blocchi) che utilizzano le funzioni SSI per recuperare dati. |
| `editor`                        |                                             Plugin che aggiungono un editor di terze parti per diversi tipi di contenuti. |
| `comment`                       |                                               Plugin che aggiungono un widget di terze parti invece del widget integrato. |
| `parser`                        |                                                      Plugin che implementano l'analisi del contenuto di pagine e blocchi. |
| `article`                       |                              Plugin per l'elaborazione del contenuto delle schede degli articoli nella pagina principale. |
| `frontpage`                     |                                                                   Plugin per modificare la pagina principale del portale. |
| `impex`                         |                                                              Plugin per importare ed esportare vari elementi del portale. |
| `block_options`, `page_options` |              Plugin che aggiungono parametri aggiuntivi per l'entità corrispondente (blocco o pagina). |
| `icons`                         | Plugin che aggiungono nuove librerie di icone per sostituire gli elementi dell'interfaccia o da utilizzare nelle intestazioni dei blocchi |
| `seo`                           |                                                   Plugin che in qualche modo influenzano la visibilità del forum in rete. |
| `other`                         |                                                   Plugin che non sono correlati a nessuna delle categorie sopra indicate. |
| `games` | Plugin che di solito aggiungono un blocco di gioco. |

## Creazione della cartella del plugin

Crea una cartella separata per i file dei plugin, all'interno di `/Sources/LightPortal/Plugins`. Ad esempio, se il tuo plugin si chiama `HelloWorld`, la struttura delle cartelle dovrebbe assomigliare a questa:

```
...(Plugins)
└── HelloWorld/
    ├── langs/
    │   ├── english.php
    │   └── index.php
    ├── index.php
    └── HelloWorld.php
```

Il file `index.php` può essere copiato da cartelle di altri plugin. Il file `HelloWorld.php` contiene la logica del plugin:

```php:line-numbers {16}
<?php declare(strict_types=1);

namespace LightPortal\Plugins\HelloWorld;

use LightPortal\Plugins\Plugin;
use LightPortal\Plugins\PluginAttribute;

if (! defined('LP_NAME'))
    die('No direct access...');

#[PluginAttribute(icon: 'fas fa-globe')]
class HelloWorld extends Plugin
{
    public function init(): void
    {
        echo 'Hello world!';
    }

    // Altri hook e metodi personalizzati
}

```

## Impostazioni e traduzioni dei plugin

Leggi le impostazioni salvate da `$this->context`. Registra i campi in [addSettings](./all-hooks.md#addsettings) e salva i valori predefiniti mancanti con `$this->addDefaultValues()`.

Ogni file in `langs/` restituisce un array di traduzioni. Il portale carica `langs/english.php` come base e applica le traduzioni dell’utente. Il catalogo risulta disponibile in `$this->txt`.

Ridefinisci `getDisplayTexts()` per formattare etichette e note. Parti da `parent::getDisplayTexts()` e restituisci l’array aggiornato. Un gestore separato usa `app(ConfigHandler::class)->get($pluginName)` per le impostazioni e `app(LangHandler::class)->get($pluginName)` per il catalogo. I servizi sono in `LightPortal\Plugins` e `$pluginName` è il nome in snake_case.

Passa impostazioni o traduzioni ai template come parametri della vista. L’esempio Blade passa le traduzioni come `$pluginTxt`.

Registra i parser con [contentTypes](./all-hooks.md#contenttypes) e i servizi di commento con [commentProviders](./all-hooks.md#commentproviders).

## SSI

Se il plugin deve recuperare dati utilizzando le funzioni SSI, utilizzare il metodo integrato `getFromSsi(string $function, ...$params)`. Come parametro `$function` bisogna passare il nome di una delle funzioni contenute nel file **SSI.php**, senza prefisso `ssi_`. Ad esempio:

```php:line-numbers {17}
<?php declare(strict_types=1);

namespace LightPortal\Plugins\TopTopics;

use LightPortal\Plugins\Event;
use LightPortal\Plugins\PluginAttribute;
use LightPortal\Plugins\SsiBlock;

if (! defined('LP_NAME'))
    die('No direct access...');

#[PluginAttribute(icon: 'fas fa-star')]
class TopTopics extends SsiBlock
{
    public function prepareContent(Event $e): void
    {
        $data = $this->getFromSSI('topTopics', 'views', 10, 'array');

        if ($data) {
            var_dump($data);
        } else {
            echo '<p>No top topics found.</p>';
        }
    }
}
```

## Template Blade {#blade-templates}

Il plugin può usare un template con sintassi Blade. Ecco un esempio.

```php:line-numbers {16,20}
<?php declare(strict_types=1);

namespace LightPortal\Plugins\Calculator;

use LightPortal\Plugins\Event;
use LightPortal\Plugins\PluginAttribute;
use LightPortal\Plugins\Block;
use LightPortal\Utils\Traits\HasView;

if (! defined('LP_NAME'))
    die('No direct access...');

#[PluginAttribute(icon: 'fas fa-calculator')]
class Calculator extends Block
{
    use HasView;

    public function prepareContent(Event $e): void
    {
        echo $this->view(params: ['id' => $e->args->id, 'pluginTxt' => $this->txt]);
    }
}
```

**Istruzioni**

1. Crea, se manca, la sottocartella `views` nella cartella del plugin.
2. Definisci la traduzione `title` in `langs/english.php`.
3. Crea `views/default.blade.php` con il contenuto seguente.

```blade
<div class="some-class-{{ $id }}">
    {{ $pluginTxt['title'] }}
</div>

<style>
/* Il tuo codice CSS */
</style>

<script>
// Il tuo codice JavaScript
</script>
```

## Composer

Il tuo plugin può utilizzare librerie di terze parti installate tramite Composer. Assicurati che il file `composer.json`, che contiene le dipendenze necessarie, si trovi nella cartella del plugin. Prima di pubblicare il tuo plugin, apri la cartella dei plugin con il terminale ed esegui il comando: `composer install --no-dev -o`. Successivamente, l'intero contenuto della cartella dei plugin può essere impacchettato come una modifica separata per SMF (vedi ad esempio il pacchetto **PluginMaker**).

Ad esempio:

::: code-group

```php:line-numbers {15} [CarbonDate.php]
<?php declare(strict_types=1);

namespace LightPortal\Plugins\CarbonDate;

use Carbon\Carbon;
use LightPortal\Plugins\Plugin;

if (! defined('LP_NAME'))
    die('No direct access...');

class CarbonDate extends Plugin
{
    public function init(): void
    {
        require_once __DIR__ . '/vendor/autoload.php';

        $date = Carbon::now()->format('l, F j, Y \a\t g:i A');

        echo 'Current date and time: ' . $date;
    }
}
```

```json [composer.json]
{
    "require": {
      "nesbot/carbon": "^3.0"
    },
    "config": {
      "optimize-autoloader": true,
      "platform": {
        "php": "8.2"
      }
    }
}
```
:::
