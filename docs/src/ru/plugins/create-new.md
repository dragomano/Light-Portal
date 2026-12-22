---
description: Краткое описание интерфейса создания плагина
order: 2
---

# Создание плагина

Плагины — дополнения, расширяющие возможности портала. Чтобы создать собственный плагин для Light Portal, достаточно следовать инструкциям ниже.

## Перечисление PluginType

Используйте значения `PluginType` в `PluginAttribute`. Передайте в `type` одно значение или массив. Если тип не объявлен и не унаследован, используется `PluginType::OTHER`.

```php
use LightPortal\Enums\PluginType;
use LightPortal\Plugins\Plugin;
use LightPortal\Plugins\PluginAttribute;

#[PluginAttribute(type: PluginType::PARSER)]
class MyFormat extends Plugin
{
    // Реализуйте здесь хуки contentTypes и parseContent.
}
```

Доступные значения `PluginType` перечислены ниже.

- `PluginType::ARTICLE` — Для обработки контента статей
- `PluginType::BLOCK` — Для блоков
- `PluginType::BLOCK_OPTIONS` — Для параметров блоков
- `PluginType::COMMENT` — Для систем комментариев
- `PluginType::EDITOR` — Для редакторов
- `PluginType::FRONTPAGE` — Для модификаций главной страницы
- `PluginType::GAMES` — Для игр
- `PluginType::ICONS` — Для библиотек иконок
- `PluginType::IMPEX` — Для импорта/экспорта
- `PluginType::OTHER` — Тип по умолчанию (можно опустить)
- `PluginType::PAGE_OPTIONS` — Для параметров страниц
- `PluginType::PARSER` — Для парсеров
- `PluginType::SEO` — Для SEO
- `PluginType::SSI` — Для блоков с SSI-функциями

Для плагинов, расширяющих классы `Block`, `Editor`, `GameBlock` или `SSIBlock`, тип наследуется автоматически и не требует явного указания.

## Сборка игровых блоков

Light Portal устанавливает опубликованные пакеты `@dragomano/memory-game` и `@dragomano/chess-board` в версиях из `pnpm-lock.yaml`. Интерфейсы игр поддерживаются в репозиториях [Memory](https://github.com/dragomano/memory-game) и [ChessBoard](https://github.com/dragomano/chess-board).

Выполните команды из корня репозитория Light Portal, чтобы установить зависимости и собрать ресурсы форума.

```sh
pnpm install --frozen-lockfile
pnpm run build:apps
```

Сборка объединяет адаптеры портала с опубликованными пакетами игр и записывает файлы в `src/Sources/LightPortal/Plugins/Memory` и `src/Sources/LightPortal/Plugins/ChessBoard`. Сборка ChessBoard включает таблицу стилей, SVG-спрайты, воркер Stockfish и файл WASM.

При ручном обновлении скопируйте собранные ресурсы и соответствующие PHP-файлы по тем же путям внутри `Sources/LightPortal` на форуме. Плагины регистрируют поставляемые ресурсы через [`addBundled()`](./all-hooks.md#prepareassets). При загрузке включённых плагинов обновляются копии ресурсов в стандартной теме.

Тексты игр редактируйте в JSON-файлах `locales/` в репозиториях игр. Названия, описания и подписи настроек блоков — в `langs/` PHP-плагинов. При запуске интерфейсов портал передаёт им текущий язык и настройки блока.

:::info Примечание

Установите и включите **PluginMaker**, затем откройте **Портал → Плагины → Добавить плагин**, чтобы создать заготовку.

![Создание нового плагина с помощью PluginMaker](create_plugin.png)

Ошибки проверки формы, например пустое или занятое имя, появляются прямо над формой без перезагрузки.

:::

## Выбор типа плагина

На данный момент в Light Portal доступны следующие типы дополнений:

| Тип                             |                                                                                                                            Описание |
| ------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------: |
| `block`                         |                                                                  Плагины, добавляющие новый вид блоков для портала. |
| `ssi`                           |                     Плагины (как правило, блоки), использующие SSI-функции для получения данных. |
| `editor`                        |                                                  Плагины, добавляющие сторонний редактор для разных типов контента. |
| `comment`                       |                                            Плагины, добавляющие сторонний виджет комментариев, вместо стандартного. |
| `parser`                        |                                                              Плагины, реализующие парсер контента страниц и блоков. |
| `article`                       |                                                       Плагины для обработки содержимого карточек статей на главной. |
| `frontpage`                     |                                                                     Плагины для изменения главной страницы портала. |
| `impex`                         |                                                         Плагины для импорта и экспорта различных элементов портала. |
| `block_options`, `page_options` | Плагины, добавляющие дополнительные параметры для соответствующей сущности (блока или страницы). |
| `icons`                         | Плагины, добавляющие новые библиотеки иконок для замены элементов интерфейса или использования в заголовках блоков. |
| `seo`                           |                                                  Плагины, тем или иным образом влияющие на видимость форума в сети. |
| `other`                         |                                                                   Плагины, не входящие ни в одну из категорий выше. |
| `games` | Плагины, которые обычно добавляют блок с игрой. |

## Создание директории плагина

Создайте отдельную папку для файлов плагина в `/Sources/LightPortal/Plugins`. Для плагина `HelloWorld` структура папки будет такой.

```
...(Plugins)
└── HelloWorld/
    ├── langs/
    │   ├── english.php
    │   └── index.php
    ├── index.php
    └── HelloWorld.php
```

Файл `index.php` можно скопировать из папок других дополнений. В файле `HelloWorld.php` содержится логика плагина:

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

    // Другие хуки и собственные методы
}

```

## Настройки и переводы плагина

Читайте сохранённые настройки из `$this->context`. Регистрируйте настраиваемые поля через хук [addSettings](./all-hooks.md#addsettings) и сохраняйте значения по умолчанию для отсутствующих настроек с помощью `$this->addDefaultValues()`.

Каждый языковой файл в `langs/` возвращает массив переводов. Портал загружает `langs/english.php` как основу, затем заменяет доступные строки переводом для текущего языка пользователя. В плагине итоговый словарь доступен через `$this->txt`.

Переопределите `getDisplayTexts()`, чтобы оформить подписи или примечания. Начните с `parent::getDisplayTexts()` и верните изменённый массив. Из отдельного обработчика читайте настройки через `app(ConfigHandler::class)->get($pluginName)`, а переводы через `app(LangHandler::class)->get($pluginName)`. Оба сервиса находятся в `LightPortal\Plugins`, а `$pluginName` — имя плагина в формате snake_case.

Чтобы использовать в шаблоне настройки или переводы плагина, передайте их как параметры представления. В примере Blade ниже переводы передаются как `$pluginTxt`.

Регистрируйте плагины-парсеры через хук [contentTypes](./all-hooks.md#contenttypes), а плагины комментариев — через [commentProviders](./all-hooks.md#commentproviders).

## SSI

Если в плагине требуется получить какие-либо данные с помощью SSI-функций, используйте метод `getFromSsi(string $function, ...$params)`. В качестве параметра `$function` нужно передать имя одной из функций, находящихся в файле **SSI.php**, без приставки `ssi_`. Например:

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

## Шаблоны Blade {#blade-templates}

Плагин может использовать шаблон с разметкой Blade, как показано в примере ниже.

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

**Инструкции**

1. Создайте подкаталог `views` в каталоге плагина, если его ещё нет.
2. Определите перевод `title` в `langs/english.php`.
3. Создайте `views/default.blade.php` со следующим содержимым.

```blade
<div class="some-class-{{ $id }}">
    {{ $pluginTxt['title'] }}
</div>

<style>
/* Ваши стили CSS */
</style>

<script>
// Ваш код JavaScript
</script>
```

## Composer

Ваш плагин может использовать сторонние библиотеки, устанавливающиеся через Composer. Убедитесь, что в директории плагина расположен файл `composer.json`, в котором указаны необходимые зависимости. Перед публикацией вашего плагина откройте директорию плагина в командной строке и выполните команду: `composer install --no-dev -o`. После этого всё содержимое директории плагина можно упаковать как отдельную модификацию для SMF (для примера см. пакет **PluginMaker**).

Например:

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
