---
description: Kurze Beschreibung der Plugin-Erstellungsschnittstelle
order: 2
---

# Plugin hinzufügen

Plugins sind die Erweiterungen, die die Möglichkeiten des Light Portals erweitern. Um Ihr eigenes Plugin zu erstellen, folgen Sie einfach den Anweisungen unten.

## Die Enumeration PluginType

Verwenden Sie Fälle von `PluginType` in `PluginAttribute`. Übergeben Sie einen Fall oder ein Array an `type`. Ohne deklarierten oder geerbten Typ gilt `PluginType::OTHER`.

```php
use LightPortal\Enums\PluginType;
use LightPortal\Plugins\Plugin;
use LightPortal\Plugins\PluginAttribute;

#[PluginAttribute(type: PluginType::PARSER)]
class MyFormat extends Plugin
{
    // Implementieren Sie hier die Hooks contentTypes und parseContent.
}
```

Verfügbare Werte von PluginType

- `PluginType::ARTICLE` — Artikelinhalte verarbeiten
- `PluginType::BLOCK` — Blöcke
- `PluginType::BLOCK_OPTIONS` — Blockoptionen
- `PluginType::COMMENT` — Kommentarsysteme
- `PluginType::EDITOR` — Editoren
- `PluginType::FRONTPAGE` — Änderungen der Startseite
- `PluginType::GAMES` — Spiele
- `PluginType::ICONS` — Symbolbibliotheken
- `PluginType::IMPEX` — Import und Export
- `PluginType::OTHER` — Standardtyp, kann entfallen
- `PluginType::PAGE_OPTIONS` — Seitenoptionen
- `PluginType::PARSER` — Parser
- `PluginType::SEO` — Suchmaschinenoptimierung
- `PluginType::SSI` — Blöcke mit SSI-Funktionen

Plugins, die `Block`, `Editor`, `GameBlock` oder `SSIBlock` erweitern, erben den Typ automatisch. Der Typ muss daher nicht ausdrücklich angegeben werden.

## Spielblöcke bauen

Light Portal installiert die veröffentlichten Pakete `@dragomano/memory-game` und `@dragomano/chess-board` in den in `pnpm-lock.yaml` festgehaltenen Versionen. Die Oberflächen werden in den Repositorys [Memory](https://github.com/dragomano/memory-game) und [ChessBoard](https://github.com/dragomano/chess-board) gepflegt.

Führen Sie die Befehle im Stammverzeichnis des Light-Portal-Repositorys aus, um die Abhängigkeiten zu installieren und die Forumsdateien zu bauen.

```sh
pnpm install --frozen-lockfile
pnpm run build:apps
```

Der Build verbindet die Portaladapter mit den Spielen und schreibt nach `src/Sources/LightPortal/Plugins/Memory` und `src/Sources/LightPortal/Plugins/ChessBoard`. ChessBoard enthält ein Stylesheet, SVG-Sprites, den Stockfish-Worker und die WASM-Datei.

Kopieren Sie beim manuellen Update die erzeugten Dateien und die PHP-Änderungen in die entsprechenden Pfade unter `Sources/LightPortal` des Forums. [`addBundled()`](./all-hooks.md#prepareassets) registriert die mitgelieferten Dateien und aktualisiert die Kopien im Standard-Theme beim Laden der aktivierten Plugins.

Spieltexte stehen in den JSON-Dateien unter `locales/` des jeweiligen Spielrepositorys. Plugin-Namen, Beschreibungen und Beschriftungen für Blockeinstellungen stehen in den `langs/`-Dateien der PHP-Plugins. Das Portal übergibt Sprache und Blockeinstellungen beim Einbinden der Oberflächen.

:::info Hinweis

Installieren und aktivieren Sie **PluginMaker**. Unter **Portal → Plugins → Plugin hinzufügen** können Sie ein Plugin-Gerüst erstellen.

![Neues Plugin mit PluginMaker erstellen](create_plugin.png)

Fehler im Formular, beispielsweise ein leerer oder bereits vergebener Name, erscheinen direkt darüber, ohne die Seite neu zu laden.

:::

## Wählen Sie den Typ des Plugins

Zur Zeit sind folgende Plug-In-Typen verfügbar:

| Type                            |                                                                                                                                       Beschreibung |
| ------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------: |
| `block`                         |                                                                  Plugins, die eine neue Art von Blöcken für das Portal hinzufügen. |
| `ssi`                           |                               Plugins (normalerweise Blöcke), die SSI-Funktionen verwenden, um Daten abzurufen. |
| `editor`                        |                                            Plugins, die einen Drittanbieter-Editor für verschiedene Arten von Inhalten hinzufügen. |
| `comment`                       |                                       Plugins, die ein Drittanbieter-Kommentar-Widget anstelle des eingebauten Plugins hinzufügen. |
| `parser`                        |                                                      Plugins, die den Parser für den Inhalt von Seiten und Blöcken implementieren. |
| `article`                       |                                                          Plugins zur Bearbeitung des Inhalts von Artikelkarten auf der Hauptseite. |
| `frontpage`                     |                                                                                     Plugins zum Ändern der Hauptseite des Portals. |
| `impex`                         |                                                             Plugins zum Importieren und Exportieren verschiedener Portal-Elemente. |
| `block_options`, `page_options` | Plugins, die zusätzliche Parameter für die entsprechende Entität (Block oder .page) hinzufügen. |
| `icons`                         |                          Plugins, die neue Icon-Bibliotheken zur Ersetzung von Interface-Elementen oder zur Verwendung in Block-Headern hinzufügen |
| `seo`                           |                                                       Plugins, die irgendwie die Sichtbarkeit des Forums im Netzwerk beeinflussen. |
| `other`                         |                                                           Plugins, die sich nicht auf eine der oben genannten Kategorien beziehen. |
| `games` | Plugins, die üblicherweise einen Spielblock hinzufügen. |

## Plugin-Verzeichnis erstellen

Erstellen Sie einen separaten Ordner für Ihre Plugin-Dateien im Verzeichnis `/Sources/LightPortal/Plugins`. Wenn z. B. dein Plugin `HelloWorld` genannt wird, sollte die Ordnerstruktur so aussehen:

```
...(Plugins)
└── HelloWorld/
    ├── langs/
    │   ├── english.php
    │   └── index.php
    ├── index.php
    └── HelloWorld.php
```

Datei `index.php` kann aus Ordnern anderer Plugins kopiert werden. Die Datei `HelloWorld.php` enthält die Plugin-Logik:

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

    // Weitere Hooks und eigene Methoden
}

```

## Plugin-Einstellungen und Übersetzungen

Lesen Sie gespeicherte Einstellungen über `$this->context`. Registrieren Sie Felder in [addSettings](./all-hooks.md#addsettings) und speichern Sie fehlende Standardwerte mit `$this->addDefaultValues()`.

Jede Sprachdatei in `langs/` liefert ein Array. Das Portal lädt zuerst `langs/english.php` und überschreibt vorhandene Schlüssel mit der Sprache des aktuellen Benutzers. Im Plugin steht das Ergebnis in `$this->txt`.

Überschreiben Sie zur Formatierung von Beschriftungen `getDisplayTexts()`. Beginnen Sie mit `parent::getDisplayTexts()` und geben Sie das geänderte Array zurück. Ein separater Handler liest Einstellungen mit `app(ConfigHandler::class)->get($pluginName)` und Übersetzungen mit `app(LangHandler::class)->get($pluginName)`. Beide Dienste liegen in `LightPortal\Plugins`. `$pluginName` ist der Name in snake_case.

Übergeben Sie Werte als View-Parameter an Vorlagen. Das Blade-Beispiel unten verwendet `$pluginTxt` für Übersetzungen.

Registrieren Sie Parser über [contentTypes](./all-hooks.md#contenttypes) und Kommentaranbieter über [commentProviders](./all-hooks.md#commentproviders).

## SSI

Wenn das Plugin Daten über SSI-Funktionen abrufen muss, verwenden Sie die eingebaute Methode `getFromSsi(string $function, ...$params)`. Als Parameter `$function` musst du den Namen einer der Funktionen übergeben, die in der Datei **SSI.php** enthalten sind, ohne das Präfix `ssi_`. Zum Beispiel:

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

## Blade-Vorlagen {#blade-templates}

Ihr Plugin kann eine Vorlage mit Blade-Syntax verwenden. Das folgende Beispiel zeigt, wie das geht.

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

**Anleitung**

1. Erstellen Sie im Plugin-Verzeichnis bei Bedarf den Unterordner `views`.
2. Definieren Sie die Übersetzung `title` in `langs/english.php`.
3. Erstellen Sie `views/default.blade.php` mit folgendem Inhalt.

```blade
<div class="some-class-{{ $id }}">
    {{ $pluginTxt['title'] }}
</div>

<style>
/* Ihr CSS */
</style>

<script>
// Ihr JavaScript
</script>
```

## Composer

Ihr Plugin kann Drittanbieter-Bibliotheken verwenden, die über Composer installiert sind. Stelle sicher, dass sich die Datei `composer.json` mit den notwendigen Abhängigkeiten im Plugin-Verzeichnis befindet. Bevor Sie Ihr Plugin veröffentlichen, öffnen Sie das Plugin-Verzeichnis in der Kommandozeile und führen Sie den Befehl `composer install --no-dev -o` aus. Danach kann der gesamte Inhalt des Plugin-Verzeichnisses als separate Modifikation für SMF paketiert werden (zum Beispiel **PluginMaker** Paket).

Zum Beispiel:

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
