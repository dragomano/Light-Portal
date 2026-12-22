---
description: وصف موجز لواجهة إنشاء الملحق
order: 2
---

# إضافة إضافة

الإضافات هي الإضافات التي توسع قدرات بوابة الضوء. لإنشاء البرنامج المساعد الخاص بك، فقط اتبع الإرشادات أدناه.

## قيم PluginType

استخدم قيم `PluginType` في `PluginAttribute`. مرّر قيمة واحدة أو مصفوفة إلى `type`. النوع الافتراضي عند غياب النوع المعلن أو الموروث هو `PluginType::OTHER`.

```php
use LightPortal\Enums\PluginType;
use LightPortal\Plugins\Plugin;
use LightPortal\Plugins\PluginAttribute;

#[PluginAttribute(type: PluginType::PARSER)]
class MyFormat extends Plugin
{
    // نفّذ الخطافين contentTypes وparseContent هنا.
}
```

قيم PluginType المتاحة

- `PluginType::ARTICLE` — معالجة محتوى المقالات
- `PluginType::BLOCK` — الكتل
- `PluginType::BLOCK_OPTIONS` — خيارات الكتل
- `PluginType::COMMENT` — أنظمة التعليقات
- `PluginType::EDITOR` — المحررات
- `PluginType::FRONTPAGE` — تعديلات الصفحة الرئيسية
- `PluginType::GAMES` — الألعاب
- `PluginType::ICONS` — مكتبات الأيقونات
- `PluginType::IMPEX` — الاستيراد والتصدير
- `PluginType::OTHER` — النوع الافتراضي، ويمكن حذفه
- `PluginType::PAGE_OPTIONS` — خيارات الصفحات
- `PluginType::PARSER` — محللات المحتوى
- `PluginType::SEO` — تحسين محركات البحث
- `PluginType::SSI` — كتل تستخدم دوال SSI

ترث الإضافات المشتقة من `Block` أو `Editor` أو `GameBlock` أو `SSIBlock` نوعها تلقائيًا. لا حاجة إلى التصريح بالنوع صراحةً.

## بناء كتل الألعاب

يثبّت Light Portal الحزمتين المنشورتين `@dragomano/memory-game` و`@dragomano/chess-board` بالإصدارين المثبتين في `pnpm-lock.yaml`. تُطوَّر واجهتا اللعب في مستودعي [Memory](https://github.com/dragomano/memory-game) و[ChessBoard](https://github.com/dragomano/chess-board).

نفّذ الأوامر التالية من جذر مستودع Light Portal لتثبيت التبعيات وبناء ملفات المنتدى.

```sh
pnpm install --frozen-lockfile
pnpm run build:apps
```

يجمّع البناء مهايئات البوابة مع اللعبتين ويكتب الملفات في `src/Sources/LightPortal/Plugins/Memory` و`src/Sources/LightPortal/Plugins/ChessBoard`. تشمل ملفات ChessBoard ورقة الأنماط ورسوم SVG وعامل Stockfish وملف WASM.

للتحديث اليدوي، انسخ الملفات الناتجة وتغييرات PHP إلى المسارات المقابلة في `Sources/LightPortal` على المنتدى. تسجّل الإضافات الملفات المضمّنة عبر [`addBundled()`](./all-hooks.md#prepareassets)، ما يحدّث نسخ القالب الافتراضي عند تحميل الإضافات النشطة.

عدّل نص اللعبة في ملفات JSON داخل `locales/` في مستودع اللعبة، وأسماء الإضافات وأوصافها وعناوين إعدادات الكتل في `langs/` لإضافات PHP. تمرّر البوابة اللغة الحالية وإعدادات الكتلة إلى الواجهة عند تهيئتها.

:::info ملاحظة

ثبّت **PluginMaker** وفعّله، ثم افتح **البوابة ← الإضافات ← إضافة إضافة** لإنشاء بنية أولية.

![إنشاء إضافة جديدة باستخدام PluginMaker](create_plugin.png)

تظهر أخطاء التحقق فوق النموذج مباشرة دون إعادة تحميل الصفحة، مثل ترك الاسم فارغًا أو تكراره.

:::

## اختيار نوع الملحق

تتوفر حاليا الأنواع التالية من الإضافات:

| Type                            |                                                                                          Description |
| ------------------------------- | ---------------------------------------------------------------------------------------------------: |
| `block`                         |                                   الإضافات التي تضيف نوعا جديدا من البلوكات للبوابة. |
| `ssi`                           |      الإضافات (عادة كتل) التي تستخدم وظائف SSI لاسترداد البيانات. |
| `editor`                        |                               الإضافات التي تضيف محرر ثالث لأنواع مختلفة من المحتوى. |
| `comment`                       |                             الإضافات التي تضيف أداة تعليق طرف ثالث بدلاً من المدمجة. |
| `parser`                        |                                     الإضافات التي تنفذ المحلل لمحتوى الصفحات والكتل. |
| `article`                       |                           الإضافات لمعالجة محتوى بطاقات المقالات في الصفحة الرئيسية. |
| `frontpage`                     |                                          الإضافات لتغيير الصفحة الرئيسية من البوابة. |
| `impex`                         |                                        الإضافات لاستيراد وتصدير مختلف عناصر البوابة. |
| `block_options`, `page_options` | الإضافات التي تضيف معلمات إضافية للكيان المقابل (الكتلة أو صفحة). |
| `icons`                         |       الإضافات التي تضيف مكتبات الأيقونات الجديدة لاستبدال عناصر الواجهة أو لاستخدامها في رؤوس الكتل |
| `seo`                           |                            الإضافات التي تؤثر بطريقة ما على بروز المنتدى على الشبكة. |
| `other`                         |                                           الإضافات التي لا تتصل بأي من الفئات أعلاه. |
| `games` | إضافات تضيف عادة كتلة لعبة. |

## إنشاء دليل البرنامج المساعد

أنشئ مجلدًا منفصلًا لملفات المكون الإضافي الخاصة بك، داخل `/Sources/LightPortal/Plugins`. على سبيل المثال، إذا كان البرنامج المساعد الخاص بك يسمى `HelloWorld`، يجب أن تبدو بنية المجلد مثل هذا:

```
...(Plugins)
└── HelloWorld/
    ├── langs/
    │   ├── english.php
    │   └── index.php
    ├── index.php
    └── HelloWorld.php
```

يمكن نسخ الملف `index.php` من مجلدات الإضافات الأخرى. الملف `HelloWorld.php` يحتوي على منطق الإضافة:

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

    // خطافات أخرى وطرق مخصصة
}

```

## إعدادات الإضافة وترجماتها

اقرأ الإعدادات من `$this->context`. سجّل الحقول في [addSettings](./all-hooks.md#addsettings) واستخدم `$this->addDefaultValues()` لحفظ قيم الإعدادات الناقصة.

يعيد كل ملف في `langs/` مصفوفة ترجمات. تحمّل البوابة `langs/english.php` أساسًا ثم تستبدل القيم بترجمة لغة المستخدم. اقرأ الناتج داخل الإضافة عبر `$this->txt`.

لتنسيق العناوين أو الملاحظات، أعد تعريف `getDisplayTexts()` بدءًا من `parent::getDisplayTexts()` وأعد المصفوفة المعدّلة. يمكن لمعالج مستقل قراءة الإعدادات عبر `app(ConfigHandler::class)->get($pluginName)` والترجمات عبر `app(LangHandler::class)->get($pluginName)`. الخدمتان في `LightPortal\Plugins` و`$pluginName` هو الاسم بنمط snake_case.

مرّر الإعدادات والترجمات إلى القالب كمعاملات للعرض. يمرّر مثال Blade أدناه الترجمات في `$pluginTxt`.

سجّل محلّل المحتوى عبر [contentTypes](./all-hooks.md#contenttypes) أو موفّر التعليقات عبر [commentProviders](./all-hooks.md#commentproviders).

## SSI

إذا كان البرنامج المساعد يحتاج إلى استرداد أي بيانات باستخدام دوال SSI، استخدم طريقة `getFromSsi(string $function, ...$params)` المدمجة. كمعلمة `$function` يجب عليك تمرير اسم إحدى الدوال الواردة في الملف **SSI.php**، بدون بادئة `ssi_`. وعلى سبيل المثال:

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

## قوالب Blade {#blade-templates}

يمكن للإضافة استخدام قالب بمكوّنات Blade. إليك مثالًا.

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

**التعليمات**

1. أنشئ مجلد `views` داخل مجلد الإضافة إذا لم يكن موجودًا.
2. عرّف ترجمة `title` في `langs/english.php`.
3. أنشئ `views/default.blade.php` بالمحتوى التالي.

```blade
<div class="some-class-{{ $id }}">
    {{ $pluginTxt['title'] }}
</div>

<style>
/* تنسيقات CSS الخاصة بك */
</style>

<script>
// شيفرة JavaScript الخاصة بك
</script>
```

## Composer

يمكن لإضافتك استخدام مكتبات خارجية مثبّتة عبر Composer. تأكّد من وجود ملف `composer.json` الذي يحدّد التبعيات المطلوبة في مجلد الإضافة. قبل نشر الإضافة، افتح مجلدها في سطر الأوامر ونفّذ `composer install --no-dev -o`. يمكنك بعدها حزم محتويات المجلد كاملةً كتعديل مستقل لـ SMF، كما في حزمة **PluginMaker**.

وعلى سبيل المثال:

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
