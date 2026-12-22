---
description: Korte beschrijving van de plugin creatie interface
order: 2
---

# Plug-in toevoegen

Plugins zijn de extensies die de mogelijkheden van de Light Portaal uitbreiden. Volg de onderstaande instructies om je eigen plugin aan te maken.

## Enumeratie PluginType

Gebruik gevallen uit `PluginType` in `PluginAttribute`. Geef één geval of een array door aan `type`. Zonder opgegeven of geërfd type geldt `PluginType::OTHER`.

```php
use LightPortal\Enums\PluginType;
use LightPortal\Plugins\Plugin;
use LightPortal\Plugins\PluginAttribute;

#[PluginAttribute(type: PluginType::PARSER)]
class MyFormat extends Plugin
{
    // Implementeer hier de hooks contentTypes en parseContent.
}
```

Waarden van PluginType

- `PluginType::ARTICLE` — Artikelinhoud verwerken
- `PluginType::BLOCK` — Blokken
- `PluginType::BLOCK_OPTIONS` — Blokopties
- `PluginType::COMMENT` — Reactiesystemen
- `PluginType::EDITOR` — Editors
- `PluginType::FRONTPAGE` — Aanpassingen aan de startpagina
- `PluginType::GAMES` — Spellen
- `PluginType::ICONS` — Pictogrambibliotheken
- `PluginType::IMPEX` — Importeren en exporteren
- `PluginType::OTHER` — Standaardtype, mag worden weggelaten
- `PluginType::PAGE_OPTIONS` — Paginaopties
- `PluginType::PARSER` — Parsers
- `PluginType::SEO` — Zoekmachineoptimalisatie
- `PluginType::SSI` — Blokken met SSI-functies

Plugins die `Block`, `Editor`, `GameBlock` of `SSIBlock` uitbreiden, erven het type automatisch. Je hoeft het type dus niet expliciet op te geven.

## Spelblokken bouwen

Light Portal installeert de gepubliceerde pakketten `@dragomano/memory-game` en `@dragomano/chess-board` in de versies uit `pnpm-lock.yaml`. De interfaces worden onderhouden in [Memory](https://github.com/dragomano/memory-game) en [ChessBoard](https://github.com/dragomano/chess-board).

Voer deze opdrachten uit vanuit de hoofdmap van de Light Portal-repository om afhankelijkheden te installeren en forumbestanden te bouwen.

```sh
pnpm install --frozen-lockfile
pnpm run build:apps
```

De build combineert de adapters met de spellen en schrijft naar `src/Sources/LightPortal/Plugins/Memory` en `src/Sources/LightPortal/Plugins/ChessBoard`. ChessBoard bevat een stijlblad, SVG-sprites, de Stockfish-worker en het WASM-bestand.

Kopieer bij een handmatige update de gebouwde bestanden en PHP-wijzigingen naar de bijbehorende paden onder `Sources/LightPortal` van het forum. [`addBundled()`](./all-hooks.md#prepareassets) registreert meegeleverde bestanden en werkt de kopieën in het standaardthema bij wanneer actieve plugins laden.

Bewerk spelteksten in de JSON-bestanden in `locales/` van de spelrepository. Pluginnamen, beschrijvingen en labels voor blokinstellingen staan in `langs/` van de PHP-plugins. Het portal geeft de taal en blokinstellingen mee wanneer de interfaces worden gekoppeld.

:::info Notitie

Installeer en activeer **PluginMaker**. Open **Portal → Plugins → Plugin toevoegen** om een basisstructuur te genereren.

![Een nieuwe plugin maken met PluginMaker](create_plugin.png)

Validatiefouten, bijvoorbeeld een lege of dubbele naam, verschijnen boven het formulier zonder de pagina opnieuw te laden.

:::

## Het type plug-in kiezen

Momenteel zijn de volgende plugins beschikbaar:

| Type                            |                                                                                                                              Description |
| ------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------: |
| `block`                         |                                                            Plugins die een nieuw type blokken toevoegen aan het portaal. |
| `ssi`                           |                         Plugins (meestal blokken) die SSI-functies gebruiken om gegevens op te halen. |
| `editor`                        |                                         Plugins die een derde partij editor voor verschillende soorten inhoud toevoegen. |
| `comment`                       |                                                       Plugins die een commentaar van derden toevoegen in plaats van de ingebouwde widget |
| `parser`                        |                                              Plugins die de parser implementeren voor de inhoud van pagina's en blokken. |
| `article`                       |                                        Plugins voor het verwerken van de inhoud van de artikelkaarten op de hoofdpagina. |
| `frontpage`                     |                                                              Plugins voor het wijzigen van de hoofdpagina van de portal. |
| `impex`                         |                                             Plugins voor het importeren en exporteren van verschillende portalelementen. |
| `block_options`, `page_options` | Plugins die extra parameters voor de bijbehorende entiteit toevoegen (blok of .page). |
| `icons`                         |                    Plugins die nieuwe icoonbibliotheken toevoegen om interface elementen te vervangen of om te gebruiken in blok headers |
| `seo`                           |                        Plugins die de zichtbaarheid van het forum op het netwerk op de een of andere manier beïnvloeden. |
| `other`                         |                                               Plugins die niet gerelateerd zijn aan een van de bovenstaande categorieën. |
| `games` | Plugins die doorgaans een spelblok toevoegen. |

## Aanmaken van een plugin map

Maak een aparte map voor je pluginbestanden, binnen `/Sources/LightPortal/Plugins`. Bijvoorbeeld, als uw plugin `HelloWorld` heet, zou de mapstructuur er als volgt uit moeten zien:

```
...(Plugins)
└── HelloWorld/
    ├── langs/
    │   ├── english.php
    │   └── index.php
    ├── index.php
    └── HelloWorld.php
```

Bestand `index.php` kan worden gekopieerd uit mappen van andere plugins. Het bestand `HelloWorld.php` bevat de plugin logica:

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

    // Andere hooks en aangepaste methoden
}

```

## Plugininstellingen en vertalingen

Lees de opgeslagen instellingen uit `$this->context`. Registreer velden in [addSettings](./all-hooks.md#addsettings) en sla ontbrekende standaardwaarden op met `$this->addDefaultValues()`.

Elk taalbestand in `langs/` geeft een array met vertalingen terug. Het portal laadt `langs/english.php` als basis en past daarna de vertalingen van de gebruiker toe. Lees de catalogus binnen de plugin via `$this->txt`.

Overschrijf `getDisplayTexts()` om labels en opmerkingen op te maken. Begin met `parent::getDisplayTexts()` en geef de bijgewerkte array terug. Een aparte handler leest instellingen via `app(ConfigHandler::class)->get($pluginName)` en vertalingen via `app(LangHandler::class)->get($pluginName)`. Beide services staan in `LightPortal\Plugins` en `$pluginName` is de naam in snake_case.

Geef instellingen of vertalingen als viewparameters door aan een sjabloon. Het Blade-voorbeeld geeft vertalingen door als `$pluginTxt`.

Registreer parsers via [contentTypes](./all-hooks.md#contenttypes) en reactieaanbieders via [commentProviders](./all-hooks.md#commentproviders).

## SSI

Gebruik de ingebouwde methode `getFromSsi(string $function, ...$params)` als je plugin gegevens nodig heeft via SSI. Geef in `$function` de naam van een functie uit `SSI.php` op, zonder het voorvoegsel `ssi_`. Hieronder staat een voorbeeld.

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

## Blade-sjablonen {#blade-templates}

Je plugin kan een sjabloon met Blade-syntaxis gebruiken. Hieronder zie je een voorbeeld.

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

**Instructies**

1. Maak zo nodig de submap `views` in de pluginmap.
2. Definieer de vertaling `title` in `langs/english.php`.
3. Maak `views/default.blade.php` met de volgende inhoud.

```blade
<div class="some-class-{{ $id }}">
    {{ $pluginTxt['title'] }}
</div>

<style>
/* Je CSS-code */
</style>

<script>
// Je JavaScript-code
</script>
```

## Composer

Uw plugin kan gebruik maken van bibliotheken van derden die zijn geïnstalleerd via Composer. Zorg ervoor dat het `composer.json` bestand, dat de benodigde afhankelijkheden bevat, zich in de plugin map bevindt. Voordat u de plugin publiceert, open de plugin map in de command line en voer de opdracht uit `composer install --no-dev -o`. Daarna kan de gehele inhoud van de plugin directory worden verpakt als een afzonderlijke wijziging voor SMF (bijvoorbeeld zie **PluginMaker** pakket).

Bijvoorbeeld:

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
