---
description: Kratek opis vmesnika za ustvarjanje vtičnikov
order: 2
---

# Dodaj vtičnik

Vtičniki so razširitve, ki povečajo zmogljivosti Light Portala. Za ustvarjanje lastnega vtičnika preprosto sledi spodnjim navodilom.

## Naštevanje PluginType

V `PluginAttribute` uporabi vrednosti `PluginType`. V `type` posreduj eno vrednost ali seznam vrednosti. Če tip ni določen ali podedovan, velja `PluginType::OTHER`.

```php
use LightPortal\Enums\PluginType;
use LightPortal\Plugins\Plugin;
use LightPortal\Plugins\PluginAttribute;

#[PluginAttribute(type: PluginType::PARSER)]
class MyFormat extends Plugin
{
    // Tukaj implementiraj kljuki contentTypes in parseContent.
}
```

Vrednosti PluginType

- `PluginType::ARTICLE` - za obdelavo vsebine člankov
- `PluginType::BLOCK` - za bloke
- `PluginType::BLOCK_OPTIONS` - za možnosti blokov
- `PluginType::COMMENT` - za sistem komentarjev
- `PluginType::EDITOR` - za urejevalnike
- `PluginType::FRONTPAGE` - za spremembe začetne strani
- `PluginType::GAMES` - za igre
- `PluginType::ICONS` - za knjižnice ikon
- `PluginType::IMPEX` - za uvoz/izvoz
- `PluginType::OTHER` - privzeti tip (lahko se izpusti)
- `PluginType::PAGE_OPTIONS` - za možnosti strani
- `PluginType::PARSER` - za parserje
- `PluginType::SEO` - Za SEO
- `PluginType::SSI` - Za bloke s SSI funkcijami

Za vtičnike, ki razširjajo razrede `Block`, `Editor`, `GameBlock` ali `SSIBlock`, se tip samodejno deduje in ga ni treba izrecno določiti.

## Gradnja igralnih blokov

Light Portal namesti objavljena paketa `@dragomano/memory-game` in `@dragomano/chess-board` z različicama iz `pnpm-lock.yaml`. Vmesnika razvijajo v repozitorijih [Memory](https://github.com/dragomano/memory-game) in [ChessBoard](https://github.com/dragomano/chess-board).

Ukaze za namestitev odvisnosti in gradnjo datotek foruma zaženi iz korena repozitorija Light Portal.

```sh
pnpm install --frozen-lockfile
pnpm run build:apps
```

Gradnja združi vmesnike portala z igrama in piše v `src/Sources/LightPortal/Plugins/Memory` in `src/Sources/LightPortal/Plugins/ChessBoard`. ChessBoard vključuje slogovno datoteko, slike SVG, delavca Stockfish in datoteko WASM.

Pri ročni posodobitvi kopiraj zgrajene datoteke in spremembe PHP na ustrezne poti v `Sources/LightPortal` na forumu. [`addBundled()`](./all-hooks.md#prepareassets) registrira priložene datoteke in osveži kopije v privzeti temi, ko se omogočeni vtičniki naložijo.

Besedila v igrah uredi v JSON-datotekah `locales/` v repozitorijih iger. Imena, opisi in oznake nastavitev blokov so v `langs/` vtičnikov PHP. Portal vmesnikoma ob namestitvi posreduje trenutni jezik in nastavitve bloka.

:::info Opomba

Namesti in omogoči **PluginMaker**, nato odpri **Portal → Vtičniki → Dodaj vtičnik** za ustvarjanje osnovne strukture.

![Ustvarjanje novega vtičnika z orodjem PluginMaker](create_plugin.png)

Napake preverjanja, denimo prazno ali zasedeno ime, se pokažejo nad obrazcem brez ponovnega nalaganja.

:::

## Izbira vrste vtičnika

Trenutno so na voljo naslednje vrste vtičnikov:

| Vrsta                           |                                                                                                                      Opis |
| ------------------------------- | ------------------------------------------------------------------------------------------------------------------------: |
| `block`                         |                                                             Vtičniki, ki dodajo nov tip blokov za portal. |
| `ssi`                           |       Vtičniki (ponavadi bloki), ki uporabljajo SSI funkcije za pridobivanje podatkov. |
| `editor`                        |                                  Vtičniki, ki dodajo urejevalnik tretjih strani za različne vrste vsebin. |
| `comment`                       |                                                            Vtičniki, ki namesto vgrajenega dodajo urejevalnik komentarjev |
| `parser`                        |                                           Vtičniki, ki implementirajo parser za vsebino strani in blokov. |
| `article`                       |                                             Vtičniki za obdelavo vsebine kartic člankov na glavni strani. |
| `frontpage`                     |                                                           Vtičniki za prilagoditev glavne strani portala. |
| `impex`                         |                                                    Vtičniki za uvoz in izvoz različnih elementov portala. |
| `block_options`, `page_options` |           Vtičniki, ki dodajo dodatne parametre za ustrezno entiteto (blok ali stran). |
| `icons`                         | Vtičniki, ki dodajo nove knjižnice ikon za zamenjavo elementov vmesnika ali za uporabo v naslovih blokov. |
| `seo`                           |                                          Vtičniki, ki na nek način vplivajo na vidnost foruma na omrežju. |
| `other`                         |                                        Vtičniki, ki niso povezani z nobeno od zgoraj navedenih kategorij. |
| `games` | Vtičniki, ki običajno dodajo igralni blok. |

## Ustvarjanje mape za vtičnike

Ustvari ločeno mapo za datoteke svojega vtičnika znotraj `/Sources/LightPortal/Plugins`. Na primer, če se tvoj vtičnik imenuje `HelloWorld`, bi morala struktura map izgledati takole:

```
...(Plugins)
└── HelloWorld/
    ├── langs/
    │   ├── english.php
    │   └── index.php
    ├── index.php
    └── HelloWorld.php
```

Datoteko `index.php` je mogoče kopirati iz map drugih vtičnikov. Datoteka `HelloWorld.php` vsebuje logiko vtičnika:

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

    // Druge kljuke in metode po meri
}

```

## Nastavitve in prevodi vtičnika

Preberi shranjene nastavitve iz `$this->context`. Polja registriraj v [addSettings](./all-hooks.md#addsettings) in z `$this->addDefaultValues()` shrani manjkajoče privzete vrednosti.

Vsaka datoteka v `langs/` vrne polje prevodov. Portal naloži `langs/english.php` kot osnovo in nanjo uveljavi prevode uporabnikovega jezika. Rezultat preberi prek `$this->txt`.

Za oblikovanje oznak ali opomb prepiši `getDisplayTexts()`. Začni s `parent::getDisplayTexts()` in vrni posodobljeno polje. Ločen obdelovalnik prebere nastavitve z `app(ConfigHandler::class)->get($pluginName)` in prevode z `app(LangHandler::class)->get($pluginName)`. Storitvi sta v `LightPortal\Plugins`, `$pluginName` pa je ime v zapisu snake_case.

Nastavitve ali prevode podaj kot parametre pogleda. Primer Blade uporablja `$pluginTxt` za prevode.

Razčlenjevalnik registriraj prek [contentTypes](./all-hooks.md#contenttypes), ponudnika komentarjev pa prek [commentProviders](./all-hooks.md#commentproviders).

## SSI

Če vtičnik potrebuje pridobivanje podatkov z uporabo SSI funkcij, uporabi vgrajeno metodo `getFromSsi(string $function, ...$params)`. Kot parameter `$function` moraš posredovati ime ene izmed funkcij, ki so vsebovane v datoteki **SSI.php**, brez predpone `ssi_`. Na primer:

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

## Predloge Blade {#blade-templates}

Vtičnik lahko uporablja predlogo v skladnji Blade. Spodaj je primer.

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

**Navodila**

1. Po potrebi ustvari podmapo `views` v mapi vtičnika.
2. Določi prevod `title` v `langs/english.php`.
3. Ustvari `views/default.blade.php` z naslednjo vsebino.

```blade
<div class="some-class-{{ $id }}">
    {{ $pluginTxt['title'] }}
</div>

<style>
/* Tvoja koda CSS */
</style>

<script>
// Tvoja koda JavaScript
</script>
```

## Composer

Tvoj vtičnik lahko uporablja zunanje knjižnice, nameščene preko Composerja. Prepričaj se, da je datoteka `composer.json`, ki vsebuje potrebne odvisnosti, nameščena v mapi vtičnika. Preden objaviš svoj vtičnik, odpri mapo vtičnika v ukazni vrstici in zaženi ukaz: `composer install --no-dev -o`. Po tem lahko celotno vsebino mape vtičnika pakiraš kot ločeno modifikacijo za SMF (na primer glej paket **PluginMaker**).

Na primer:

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
