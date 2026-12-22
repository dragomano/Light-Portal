---
description: Krótki opis interfejsu tworzenia wtyczek
order: 2
---

# Dodaj wtyczkę

Wtyczki to rozszerzenia, które rozszerzają możliwości Light Portal. Aby utworzyć własną wtyczkę, postępuj zgodnie z poniższymi instrukcjami.

## Wyliczenie PluginType

Używaj wartości `PluginType` w `PluginAttribute`. Przekaż do `type` jedną wartość lub tablicę wartości. Bez typu jawnego lub odziedziczonego obowiązuje `PluginType::OTHER`.

```php
use LightPortal\Enums\PluginType;
use LightPortal\Plugins\Plugin;
use LightPortal\Plugins\PluginAttribute;

#[PluginAttribute(type: PluginType::PARSER)]
class MyFormat extends Plugin
{
    // Zaimplementuj tutaj hooki contentTypes i parseContent.
}
```

Dostępne wartości PluginType

- `PluginType::ARTICLE` - do przetwarzania treści artykułów
- `PluginType::BLOCK` – dla bloków
- `PluginType::BLOCK_OPTIONS` – dla opcji bloku
- `PluginType::COMMENT` – dla systemów komentarzy
- `PluginType::EDITOR` – dla edytorów
- `PluginType::FRONTPAGE` – do wprowadzania zmian na stronie głównej
- `PluginType::GAMES` – dla gier
- `PluginType::ICONS` – dla bibliotek ikon
- `PluginType::IMPEX` – do importu/eksportu
- `PluginType::OTHER` – typ domyślny (można pominąć)
- `PluginType::PAGE_OPTIONS` – opcje strony
- `PluginType::PARSER` – dla narzędzi analizujących
- `PluginType::SEO` – do pozycjonowania stron
- `PluginType::SSI` – dla bloków zawierających funkcje SSI

Wtyczki rozszerzające `Block`, `Editor`, `GameBlock` lub `SSIBlock` dziedziczą typ automatycznie. Nie trzeba więc jawnie określać tego typu.

## Budowanie bloków gier

Light Portal instaluje opublikowane pakiety `@dragomano/memory-game` i `@dragomano/chess-board` w wersjach z `pnpm-lock.yaml`. Interfejsy gier są rozwijane w repozytoriach [Memory](https://github.com/dragomano/memory-game) i [ChessBoard](https://github.com/dragomano/chess-board).

Uruchom polecenia w katalogu głównym repozytorium Light Portal, aby zainstalować zależności i zbudować zasoby forum.

```sh
pnpm install --frozen-lockfile
pnpm run build:apps
```

Kompilacja łączy adaptery portalu z grami w `src/Sources/LightPortal/Plugins/Memory` i `src/Sources/LightPortal/Plugins/ChessBoard`. ChessBoard obejmuje arkusz stylów, sprite’y SVG, workera Stockfish i plik WASM.

Przy ręcznej aktualizacji skopiuj wygenerowane pliki i odpowiednie zmiany PHP do właściwych ścieżek w `Sources/LightPortal` na forum. [`addBundled()`](./all-hooks.md#prepareassets) rejestruje dołączone pliki i odświeża kopie w domyślnym motywie podczas wczytywania włączonych wtyczek.

Teksty w grach są w plikach JSON w `locales/` odpowiednich repozytoriów. Nazwy, opisy i etykiety ustawień bloków są w `langs/` wtyczek PHP. Portal przekazuje aktualny język i ustawienia przy montowaniu interfejsu.

:::info Uwaga

Zainstaluj i włącz **PluginMaker**, następnie otwórz **Portal → Wtyczki → Dodaj wtyczkę**, aby wygenerować szkielet.

![Tworzenie wtyczki za pomocą PluginMaker](create_plugin.png)

Błędy walidacji, na przykład brak nazwy lub zajęta nazwa, pojawiają się nad formularzem bez przeładowania.

:::

## Wybór typu wtyczki

Obecnie dostępne są następujące typy wtyczek:

| Typ                             |                                                                                                                       Opis |
| ------------------------------- | -------------------------------------------------------------------------------------------------------------------------: |
| `block`                         |                                                         Wtyczki, które dodają nowy typ bloków dla portalu. |
| `ssi`                           |              Wtyczki (zazwyczaj bloki), które używają funkcji SSI do pobierania danych. |
| `editor`                        |                                          Wtyczki, które dodają zewnętrzny edytor dla różnych typów treści. |
| `comment`                       |                           Wtyczki dodające komentarz firm trzecich zamiast wbudowanego widżetu komentarza. |
| `parser`                        |                                        Wtyczki, które zaimplementują parser dla zawartości stron i bloków. |
| `article`                       |                                     Wtyczki do przetwarzania zawartości kart artykułów na stronie głównej. |
| `frontpage`                     |                                                                  Wtyczki do zmiany strony głównej portalu. |
| `impex`                         |                                                   Wtyczki do importu i eksportu różnych elementów portalu. |
| `block_options`, `page_options` | Wtyczki, które dodają dodatkowe parametry dla odpowiedniej jednostki (blok lub strona). |
| `icons`                         |          Wtyczki, które dodają nowe biblioteki ikon do zastępowania elementów interfejsu lub do użytku w nagłówkach bloków |
| `seo`                           |                                        Wtyczki, które w jakiś sposób wpływają na widoczność forum w sieci. |
| `other`                         |                                             Wtyczki, które nie są związane z żadną z powyższych kategorii. |
| `games` | Wtyczki, które zwykle dodają blok z grą. |

## Tworzenie katalogu wtyczek

Utwórz osobny folder dla swoich plików wtyczek w katalogu `/Sources/LightPortal/Plugins`. Jeśli wtyczka nazywa się `HelloWorld`, struktura folderów powinna wyglądać tak:

```
...(Plugins)
└── HelloWorld/
    ├── langs/
    │   ├── english.php
    │   └── index.php
    ├── index.php
    └── HelloWorld.php
```

Plik `index.php` może być skopiowany z folderów innych wtyczek. Plik `HelloWorld.php` zawiera logikę wtyczki:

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

    // Pozostałe hooki i własne metody
}

```

## Ustawienia i tłumaczenia wtyczek

Czytaj zapisane ustawienia z `$this->context`. Rejestruj pola w [addSettings](./all-hooks.md#addsettings) i użyj `$this->addDefaultValues()`, aby zapisać brakujące wartości domyślne.

Każdy plik w `langs/` zwraca tablicę tłumaczeń. Portal ładuje najpierw `langs/english.php`, po czym nakłada tłumaczenia użytkownika. Wynik jest dostępny w `$this->txt`.

Aby formatować etykiety lub uwagi, nadpisz `getDisplayTexts()`. Zacznij od `parent::getDisplayTexts()` i zwróć zmienioną tablicę. Oddzielny moduł może odczytać ustawienia przez `app(ConfigHandler::class)->get($pluginName)` oraz tłumaczenia przez `app(LangHandler::class)->get($pluginName)`. Usługi znajdują się w `LightPortal\Plugins`, a `$pluginName` to nazwa w snake_case.

Przekaż ustawienia lub tłumaczenia do szablonu jako parametry widoku. Przykład Blade przekazuje tłumaczenia jako `$pluginTxt`.

Zarejestruj parser w [contentTypes](./all-hooks.md#contenttypes) lub dostawcę komentarzy w [commentProviders](./all-hooks.md#commentproviders).

## SSI

Jeśli wtyczka musi pobrać jakiekolwiek dane za pomocą funkcji SSI, użyj wbudowanej metody `getFromSsi(string $function, ...$params)`. Jako parametr `$function` musisz podać nazwę jednej z funkcji zawartych w pliku **SSI.php**, bez prefiksu `ssi_`. Na przykład:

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

## Szablony Blade {#blade-templates}

Wtyczka może używać szablonu w składni Blade. Poniżej znajduje się przykład.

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

**Instrukcje**

1. Jeśli nie istnieje, utwórz podkatalog `views` w katalogu wtyczki.
2. Zdefiniuj tłumaczenie `title` w `langs/english.php`.
3. Utwórz `views/default.blade.php` o następującej treści.

```blade
<div class="some-class-{{ $id }}">
    {{ $pluginTxt['title'] }}
</div>

<style>
/* Twój kod CSS */
</style>

<script>
// Twój kod JavaScript
</script>
```

## Composer

Wtyczka może korzystać z bibliotek firm trzecich zainstalowanych przez Composer. Upewnij się, że plik `composer.json`, który zawiera niezbędne zależności, znajduje się w katalogu wtyczki. Przed opublikowaniem wtyczki, otwórz katalog wtyczek w wierszu poleceń i uruchom polecenie: `composer install --no-dev -o`. Następnie cała zawartość katalogu wtyczek może być zapakowana jako oddzielna modyfikacja dla SMF (na przykład patrz pakiet **PluginMaker**).

Na przykład:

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
