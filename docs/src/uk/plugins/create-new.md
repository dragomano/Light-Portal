---
description: Короткий опис інтерфейсу створення плагінів
order: 2
---

# Додати плагін

Плагіни - це розширення, які розширюють можливості Світлового порталу. Щоб створити свій власний плагін, дотримуйтесь інструкцій нижче.

## Перелік PluginType

Використовуйте значення `PluginType` в `PluginAttribute`. Передайте в `type` одне значення або масив. Якщо тип не оголошено й не успадковано, використовується `PluginType::OTHER`.

```php
use LightPortal\Enums\PluginType;
use LightPortal\Plugins\Plugin;
use LightPortal\Plugins\PluginAttribute;

#[PluginAttribute(type: PluginType::PARSER)]
class MyFormat extends Plugin
{
    // Реалізуйте тут хуки contentTypes і parseContent.
}
```

Доступні значення PluginType

- `PluginType::ARTICLE` — Обробка вмісту статей
- `PluginType::BLOCK` — Блоки
- `PluginType::BLOCK_OPTIONS` — Параметри блоків
- `PluginType::COMMENT` — Системи коментарів
- `PluginType::EDITOR` — Редактори
- `PluginType::FRONTPAGE` — Зміни головної сторінки
- `PluginType::GAMES` — Ігри
- `PluginType::ICONS` — Бібліотеки іконок
- `PluginType::IMPEX` — Імпорт та експорт
- `PluginType::OTHER` — Типове значення, можна пропустити
- `PluginType::PAGE_OPTIONS` — Параметри сторінок
- `PluginType::PARSER` — Парсери вмісту
- `PluginType::SEO` — Оптимізація для пошукових систем
- `PluginType::SSI` — Блоки з функціями SSI

Плагіни, що розширюють `Block`, `Editor`, `GameBlock` або `SSIBlock`, успадковують тип автоматично. Тому явно вказувати тип не потрібно.

## Збирання ігрових блоків

Light Portal встановлює опубліковані пакунки `@dragomano/memory-game` та `@dragomano/chess-board` версій із `pnpm-lock.yaml`. Інтерфейси ігор підтримуються в репозиторіях [Memory](https://github.com/dragomano/memory-game) і [ChessBoard](https://github.com/dragomano/chess-board).

Виконайте команди з кореня репозиторію Light Portal, щоб установити залежності й зібрати ресурси для форуму.

```sh
pnpm install --frozen-lockfile
pnpm run build:apps
```

Збірка поєднує адаптери порталу з іграми й записує файли в `src/Sources/LightPortal/Plugins/Memory` та `src/Sources/LightPortal/Plugins/ChessBoard`. ChessBoard містить таблицю стилів, SVG-спрайти, воркер Stockfish і файл WASM.

Для ручного оновлення скопіюйте зібрані файли й зміни PHP у відповідні каталоги під `Sources/LightPortal` на форумі. Плагіни реєструють вбудовані ресурси через [`addBundled()`](./all-hooks.md#prepareassets), який оновлює копії в типовій темі під час завантаження увімкнених плагінів.

Тексти ігор редагуйте в JSON-файлах у `locales/` відповідних репозиторіїв. Назви, описи й підписи налаштувань блоків розміщено в `langs/` PHP-плагінів. Під час запуску інтерфейсів портал передає їм поточну мову та налаштування блоків.

:::info Примітка

Установіть і ввімкніть **PluginMaker**, тоді відкрийте **Портал → Плагіни → Додати плагін**, щоб згенерувати заготовку.

![Створення нового плагіна за допомогою PluginMaker](create_plugin.png)

Помилки перевірки, наприклад порожня або зайнята назва, з’являються над формою без перезавантаження.

:::

## Вибір типу плагіна

Доступні наступні типи плагінів:

| Type                            |                                                                                                                                   Опис |
| ------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------: |
| `block`                         |                                                                     Плагіни, які додають новий тип блоків для порталу. |
| `ssi`                           |                    Плагіни (як правило, блоки), які використовують функції SSI для отримання даних. |
| `editor`                        |                                                       Плагіни, які додають сторонній редактор для різних типів вмісту. |
| `comment`                       |                                                Плагіни, що додають віджет коментарів третіх сторін замість вбудованої. |
| `parser`                        |                                                                   Плагіни, що реалізують аналізатор сторінок і блоків. |
| `article`                       |                                                         Плагіни для обробки вмісту карток статей на головній сторінці. |
| `frontpage`                     |                                                                           Плагіни для зміни головної сторінки порталу. |
| `impex`                         |                                                              Плагіни для імпорту та експорту різних елементів порталу. |
| `block_options`, `page_options` | Плагини, які додають додаткові параметри для відповідного об'єкта (блок або .page). |
| `icons`                         |                   Плагіни, що додають нові бібліотеки іконок, щоб замінити елементи інтерфейсу або використовувати в заголовках блоків |
| `seo`                           |                                                      Плагіни які якимось чином впливають на видимість форуму в мережі. |
| `other`                         |                                                                   Плагіни, які не пов'язані з жодною з категорій вище. |
| `games` | Плагіни, які зазвичай додають блок гри. |

## Створення каталогу плагінів

Створіть окрему папку для файлів плагінів всередині `/Sources/LightPortal/Plugins`. Наприклад, якщо ваш плагін називається `HelloWorld`, структура папки повинна виглядати наступним чином:

```
...(Plugins)
└── HelloWorld/
    ├── langs/
    │   ├── english.php
    │   └── index.php
    ├── index.php
    └── HelloWorld.php
```

Файл `index.php` може бути скопійований з папок інших плагінів. Файл `HelloWorld.php` містить логіку плагіна:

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

    // Інші хуки та власні методи
}

```

## Налаштування та переклади плагінів

Читайте збережені налаштування з `$this->context`. Реєструйте поля через [addSettings](./all-hooks.md#addsettings), а відсутні типові значення зберігайте за допомогою `$this->addDefaultValues()`.

Кожен мовний файл у `langs/` повертає масив перекладів. Портал завантажує `langs/english.php` як основу й застосовує переклади мовою користувача. У плагіні результат доступний через `$this->txt`.

Перевизначте `getDisplayTexts()` для форматування підписів або приміток. Почніть із `parent::getDisplayTexts()` і поверніть оновлений масив. Інший обробник може читати налаштування через `app(ConfigHandler::class)->get($pluginName)`, а переклади через `app(LangHandler::class)->get($pluginName)`. Обидва сервіси в `LightPortal\Plugins`, а `$pluginName` — назва у форматі snake_case.

Передавайте налаштування або переклади в шаблон як параметри подання. У прикладі Blade переклади передаються як `$pluginTxt`.

Реєструйте парсер через [contentTypes](./all-hooks.md#contenttypes), а постачальника коментарів — через [commentProviders](./all-hooks.md#commentproviders).

## SSI

Якщо плагін потребує отримання будь-яких даних використовуючи функції SSI, використовуйте метод `getFromSsi(string $function, ...$params)` для цього методу. Як параметр `$function` ви повинні передати ім'я однієї з функцій, що містяться у файлі **SSI.php**, без префікса `ssi_`. Наприклад:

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

## Шаблони Blade {#blade-templates}

Плагін може використовувати шаблон із розміткою Blade. Нижче наведено приклад.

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

**Інструкції**

1. За потреби створіть підкаталог `views` у каталозі плагіна.
2. Визначте переклад `title` у `langs/english.php`.
3. Створіть `views/default.blade.php` з таким вмістом.

```blade
<div class="some-class-{{ $id }}">
    {{ $pluginTxt['title'] }}
</div>

<style>
/* Ваш код CSS */
</style>

<script>
// Ваш код JavaScript
</script>
```

## Composer

Ваш плагін може використовувати сторонні бібліотеки, встановлені через Composer. Переконайтеся, що файл `composer.json`, який містить необхідні залежності, розташований в каталозі плагінів. Перед публікацією вашого плагіна відкрийте каталог плагінів у командному рядку і запустіть команду: `composer install --no-dev -o`. Після цього весь вміст каталогу плагінів можна упакувати як окрему модифікацію для SMF (наприклад, див. **PluginMaker** пакет).

Наприклад:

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
