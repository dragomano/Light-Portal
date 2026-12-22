---
description: قائمة بجميع روابط البوابة المتاحة
order: 4
---

# خطافات البوابة

نفّذ في صنف الإضافة طريقة تحمل اسم الخطاف. استخدم معاملًا من النوع `LightPortal\Plugins\Event` لقراءة `$e->args` أو تعديلها. يستخدم المستدعي البيانات المعدّلة أو المخرجات أو آثارًا مثل تسجيل الموارد. تُرجع الطرق `void`.

تأتي الأمثلة من الإضافات المضمّنة، وتدل `...` على أسطر محذوفة.

## الروابط الأساسية

### init

هيّئ الإضافة بعد تحميل سياق القالب. سجّل خطافات SMF باستخدام `applyHook()`، وحمّل الموارد أو جهّز سياق الطلب.

```php
use Bugo\Compat\User;
use LightPortal\Enums\ForumHook;

// داخل فئة إضافة BlogMode.
public function init(): void
{
    if (empty(User::$me->allowedTo('light_portal_view')))
        return;

    $this->applyHook(ForumHook::actions);
    $this->applyHook(ForumHook::menuButtons);
    $this->applyHook(ForumHook::currentAction);
    $this->applyHook(ForumHook::loadIllegalGuestPermissions);

    // ...
}

public function actions(array &$actions): void
{
    if ($this->blogAction === '')
        return;

    $actions[$this->blogAction] = [false, [new BlogIndex(), 'show']];
}
```

### contentTypes

اربط اسم الإضافة بنمط snake_case بتسمية في `$e->args->types`. تُستخدم القائمة في قائمة إنشاء الصفحات، ويُفعّل محرر الكتل حقل المحتوى افتراضيًا للأنواع المدرجة فيها. يعرض منتقي الكتل الإضافات المفعّلة التي تترجم `title`. يمكن للكتلة أيضًا ضبط `content` عبر [prepareBlockParams](#prepareblockparams).

مثلًا، تسجّل إضافة Markdown النوع `markdown` بالتسمية `Markdown`.

```php
// داخل فئة إضافة Markdown.
public function contentTypes(Event $e): void
{
    $e->args->types[$this->name] = 'Markdown';
}
```

### parseContent

عالج محتوى صفحة أو كتلة بحسب نوعه. اقرأ النوع من `$e->args->type` واكتب النتيجة في `$e->args->content`. تعيد `Content::parse()` النص الناتج، سواء كان نصًا عاديًا أو ترميزًا. يمكن للدالة المعالجة تصيير تنسيق مخصص أو تعديل النص أو استدعاء محلل مضمّن. تصيّر Markdown تنسيقها، ويعيد AdsBlock استخدام مفكّك ترميز HTML المضمّن.

تعالج `Content::parse()` صيغ BBCode وHTML وPHP مباشرة. وفي الأنواع الأخرى يستدعي الموزّع الدوال المعالجة التي يطابق اسم إضافتها النوع بصيغة snake_case، بالإضافة إلى مستمعي `BLOCK_OPTIONS` لهذا الخطاف. يمكن لإضافة كتلة معالجة نوعها بصورة مستقلة عن تنسيقات الصفحات المسجّلة عبر [contentTypes](#contenttypes).

تعالج البوابة المحتوى أيضًا لمعاينة الصفحات والكتل، وبطاقات المقالات، ومقتطفات البحث، واستخراج الصور. لذلك قد يُستدعى الخطاف أكثر من مرة للمحتوى نفسه أثناء الطلب.

```php
use LightPortal\Utils\Content;

// داخل فئة إضافة AdsBlock.
public function parseContent(Event $e): void
{
    $e->args->content = Content::parse($e->args->content, 'html');
}
```

### prepareContent

أخرج محتوى الكتلة حين يكون حقلها فارغًا. تلتقط `Content::prepare()` المخرجات في العرض والمعاينة. يوفّر الحدث `id` و`type` و`cacheTime` (صفر في المعاينة) وكائن `Params` في `$e->args->parameters`. اقرأ الخيارات بواسطة `$e->args->parameters->get('key', $default)` أو مثل مصفوفة. يستخدم UserInfo [`HasView`](./create-new.md#blade-templates).

```php
use Bugo\Compat\User;

// داخل فئة إضافة UserInfo.
public function prepareContent(Event $e): void
{
    if (User::$me->is_guest) {
        echo $this->view('guest');

        return;
    }

    $userData = $this->userCache($this->name . '_addon')
        ->setLifeTime($e->args->cacheTime)
        ->setFallback($this->getData(...));

    echo $this->view(params: [
        'user'        => $userData,
        'pluginTxt'   => $this->txt,
        'zodiac'      => $this->getZodiac($userData['birth_date']),
        'show_zodiac' => $e->args->parameters['show_zodiac'] ?? 1,
    ]);
}
```

### prepareEditor

اضبط المحرّر أثناء تجهيز البوابة لنموذج الكتلة أو الصفحة. تجد بيانات النموذج في `$e->args->object`. تعلن إضافات `Editor` الأنواع عبر `getSupportedContentTypes()` وتطابق `object['type']` أو `object['options']['content']`. يفوز المطابق الذي يدعم أقل عدد من الأنواع، وعند التعادل الأسبق تسجيلًا. إن لم يطابق مستمع له `servesContent()`، تُستدعى المستمعات التي لا تملكها. يوضّح المثال كيف يحمّل EasyMarkdownEditor موارده قبل تهيئة المحرّر.

```php
use Bugo\Compat\Lang;
use LightPortal\Assets\ExternalCss;
use LightPortal\Assets\ExternalJs;

// داخل فئة إضافة EasyMarkdownEditor.
public function prepareEditor(Event $e): void
{
    if (! $this->isContentSupported($e->args->object))
        return;

    Lang::load('Editor');

    $this->loadExternalResources(
        new ExternalCss('https://cdn.jsdelivr.net/npm/easymde@2/dist/easymde.min.css'),
        new ExternalJs('https://cdn.jsdelivr.net/npm/easymde@2/dist/easymde.min.js'),
    );

    // ...
}
```

### preloadStyles

يستدعي Light Portal هذا الخطاف من `PreCssOutput` قبل أن يطبع SMF روابط أوراق الأنماط. أضف عناوين URL إلى المصفوفة المشتركة `$e->args->styles` لتحميلها مسبقًا. بعد تشغيل الدوال المعالجة، تطبع البوابة `<link rel="preload" as="style">` لكل عنوان، وتحوّل الرابط إلى ورقة أنماط عند اكتمال التحميل. المثال مأخوذ من LineAwesomeIcons.

```php
// داخل فئة إضافة LineAwesomeIcons.
public function preloadStyles(Event $e): void
{
    $e->args->styles[] = 'https://cdn.jsdelivr.net/npm/line-awesome@1/dist/line-awesome/css/line-awesome.min.css';
}
```

يمكن للدوال المعالجة أيضًا إخراج وسوم مثل `<link>` أو `<style>` أو `<script>` مباشرةً في رأس الصفحة.

### addLayerAbove

للإضافات المفعّلة، أخرج العلامات في النصف العلوي من `lp_custom` عبر `addLayerAbove(): void` أو محرك العرض. يختار AdsBlock مكان الإعلان حسب الصفحة أو القسم أو الموضوع.

### addLayerBelow

أخرج العلامات في النصف السفلي من `lp_custom`. يمكن للإضافة المفعّلة التي تستخدم [`HasView`](./create-new.md#blade-templates) إخراج العرض الافتراضي.

```php
// داخل فئة إضافة Dragula.
public function addLayerBelow(): void
{
    if (! $this->canDrag())
        return;

    echo $this->view();
}
```

## العمل مع الكتل البرمجية

### prepareBlockParams

اكتب القيم الافتراضية في `$e->args->params` مثل ArticleList. النوع متاح في `$e->args->type`. يستدعى ملحق الكتلة المطابق ومستمعو `BLOCK_OPTIONS`. توضع القيم المشتركة مثل خيارات HidingBlocks في `$e->args->baseParams`. الأولوية لـ`params` عند الدمج.

```php
// داخل فئة إضافة ArticleList.
public function prepareBlockParams(Event $e): void
{
    $e->args->params = [
        'body_class'     => 'descbox',
        'display_type'   => 0,
        'include_topics' => '',
        'include_pages'  => '',
        'seek_images'    => false,
    ];
}
```

### validateBlockParams

في إضافة الكتلة، عيّن مرشحات PHP للخيارات المرسلة في `$e->args->params`. استخدم المفاتيح المقابلة من [prepareBlockParams](#prepareblockparams). يمكن لإضافة `BLOCK_OPTIONS` تسجيل مرشحات الخيارات المشتركة في `$e->args->baseParams`، حيث توجد المرشحات المضمّنة. تدمج أداة التحقق المصفوفتين مع إعطاء الأولوية لـ `params`، ثم تطبّق المرشحات عند الحفظ والمعاينة.

```php
// داخل فئة إضافة ArticleList.
public function validateBlockParams(Event $e): void
{
    $e->args->params = [
        'body_class'     => FILTER_DEFAULT,
        'display_type'   => FILTER_VALIDATE_INT,
        'include_topics' => FILTER_DEFAULT,
        'include_pages'  => FILTER_DEFAULT,
        'seek_images'    => FILTER_VALIDATE_BOOLEAN,
    ];
}
```

### findBlockErrors

تحقّق من `$e->args->data` بعد التصفية، بما فيه `data['options']`، عند الحفظ والمعاينة. افحص النوع أو الحقول أولًا لأن الخطاف يعمل لجميع الكتل. أضف المفاتيح إلى `$e->args->errors` والرسائل إلى `$e->args->errorMessages`. الترجمة الافتراضية هي `lp_post_error_<key>`.

```php
// داخل فئة إضافة AdsBlock.
public function findBlockErrors(Event $e): void
{
    if ($e->args->data['placement'] !== 'ads')
        return;

    $e->args->errorMessages['no_ads_placement'] = $this->txt['no_ads_placement'];

    if (empty($e->args->data['options']['ads_placement'])) {
        $e->args->errors[] = 'no_ads_placement';
    }
}
```

### prepareBlockFields

أضف عناصر تحكم باستخدام أصناف الحقول. النوع والقيم في `$e->args->type` و`$e->args->options`.

```php
use LightPortal\Enums\Tab;
use LightPortal\UI\Fields\CheckboxField;
use LightPortal\UI\Fields\RadioField;
use LightPortal\Utils\Str;

// داخل فئة إضافة ArticleList.
public function prepareBlockFields(Event $e): void
{
    $options = $e->args->options;

    // ...

    RadioField::make('display_type', $this->txt['display_type'])
        ->setTab(Tab::CONTENT)
        ->setOptions($this->txt['display_type_set'])
        ->setValue(Str::typed('int', $options['display_type']));

    // ...

    CheckboxField::make('seek_images', $this->txt['seek_images'])
        ->setValue($options['seek_images']);
}
```

### onBlockSaving

يعمل الخطاف بعد إدراج سجل الكتلة أو تحديثه وقبل حفظ الترجمات والخيارات. معرّف الكتلة في `$e->args->item`. قد تؤثر تغييرات `$e->args->data` في عمليات الكتابة المتبقية. يكون المستودع قد حفظ سجل الكتلة الأساسي في هذه المرحلة.

### onBlockRemoving

نظّف بيانات الإضافة قبل حذف الكتل. المعرّفات في `$e->args->items`. يستخدمها SimpleChat لحذف الرسائل المرتبطة.

```php
// داخل فئة إضافة SimpleChat.
public function onBlockRemoving(Event $e): void
{
    $delete = $this->sql->delete('lp_simple_chat_messages')
        ->where(['block_id' => $e->args->items]);

    $this->sql->execute($delete);
}
```

## العمل مع الصفحات

### preparePageParams

أضف القيم الافتراضية لخيارات الصفحة إلى `$e->args->params` عند تجهيز نموذجها. استخدم مفاتيح إضافتك في المصفوفة المشتركة كي تتمكن إضافات الصفحات الأخرى من تسجيل قيمها الافتراضية. استخدم `$e->args->type` إذا كانت القيم الافتراضية تعتمد على نوع محتوى الصفحة.

```php
// داخل فئة إضافة ExtendedMetaTags.
public function preparePageParams(Event $e): void
{
    $e->args->params['meta_robots'] = '';
    $e->args->params['meta_rating'] = '';
}
```

### validatePageParams

سجّل مرشحات PHP لمفاتيحك في المصفوفة المشتركة `$e->args->params`. إذا كانت المرشحات تعتمد على نوع المحتوى الحالي، فاقرأه من `$e->args->type`. تطبّق أداة التحقق المرشحات على الخيارات المرسلة في طلبات الحفظ والمعاينة.

```php
// داخل فئة إضافة ExtendedMetaTags.
public function validatePageParams(Event $e): void
{
    $e->args->params['meta_robots'] = FILTER_DEFAULT;
    $e->args->params['meta_rating'] = FILTER_DEFAULT;
}
```

### findPageErrors

تحقّق من `$e->args->data` بعد التصفية عند الحفظ والمعاينة ومن المدخلات المرتبطة مثل ملفات ImageUpload. استعمل `$e->args->errors` و`$e->args->errorMessages` كما في [findBlockErrors](#findblockerrors).

### preparePageFields

أضف أصناف الحقول إلى `Tab`. النوع والقيم في `$e->args->type` و`$e->args->options`. استعمل سياق الصفحة لعلامات مخصصة. يضيف ExtendedMetaTags الحقلين `meta_robots` و`meta_rating` إلى تبويب SEO.

```php
use LightPortal\Enums\Tab;
use LightPortal\UI\Fields\VirtualSelectField;

// داخل فئة إضافة ExtendedMetaTags.
public function preparePageFields(Event $e): void
{
    VirtualSelectField::make('meta_robots', $this->txt['meta_robots'])
        ->setTab(Tab::SEO)
        ->setOptions(array_combine($this->meta_robots, $this->txt['meta_robots_set']))
        ->setValue($e->args->options['meta_robots']);

    VirtualSelectField::make('meta_rating', $this->txt['meta_rating'])
        ->setTab(Tab::SEO)
        ->setOptions(array_combine($this->meta_rating, $this->txt['meta_rating_set']))
        ->setValue($e->args->options['meta_rating']);
}
```

### onPageSaving

يعمل الخطاف بعد إدراج سجل الصفحة أو تحديثه وقبل حفظ الترجمات والخيارات والوسوم. يحتوي `$e->args->item` على معرّف الصفحة منذ الحفظ الأول. يمكن تعديل `$e->args->data`. تستخدم ImageUpload المعرّف الجديد لحفظ المرفقات وتحدّث خيارات الصفحة. تستخدم IndexNow الخطاف لإبلاغ محركات البحث بالصفحات المؤهلة.

### onCustomPageImport

عدّل الصفحات قبل أن تستوردها عملية الترحيل من قاعدة البيانات. حدّث `$e->args->items` أو مرّر الخيارات والتعليقات المرتبطة عبر `$e->args->params` و`$e->args->comments`. يعمل هذا الخطاف عند استيراد الصفحات من قاعدة البيانات، لذا تحقّق من إجراء الاستيراد الفرعي النشط قبل معالجة بيانات خاصة بترحيل معيّن. تتحقق TinyPortalMigration من `import_from_tp` وتستعيد خيارات الصفحات وتعليقاتها.

```php
// داخل فئة إضافة TinyPortalMigration.
public function onCustomPageImport(Event $e): void
{
    if ($this->request()->get('sa') !== self::AREA)
        return;

    $items = &$e->args->items;
    $params = &$e->args->params;

    foreach ($items as $pageId => $item) {
        if (in_array('author', $item['options']) || in_array('date', $item['options']))
            $params[] = [
                'item_id' => $pageId,
                'type'    => 'page',
                'name'    => 'show_author_and_date',
                'value'   => 1,
            ];

        if (in_array('commentallow', $item['options'])) {
            $params[] = [
                'item_id' => $pageId,
                'type'    => 'page',
                'name'    => 'allow_comments',
                'value'   => 1,
            ];
        }

        unset($items[$pageId]['options']);
    }

    $e->args->comments = $this->getComments(array_keys($items));
}
```

### onPageRemoving

احذف بيانات الإضافة قبل حذف الصفحات نهائيًا. يحتوي `$e->args->items` المعرّفات التي يحق للمستخدم حذفها. يزيل ImageUpload مرفقاتها.

```php
use Bugo\Compat\Attachment;
use Laminas\Db\Sql\Predicate\Expression;

// داخل فئة إضافة ImageUpload.
public function onPageRemoving(Event $e): void
{
    $select = $this->sql->select()
        ->from(['a' => 'attachments'])
        ->columns(['id_attach'])
        ->join(
            ['lp' => 'lp_params'],
            new Expression(
                'FIND_IN_SET(a.id_attach, lp.value) > 0 AND lp.type = ? AND lp.name = ?',
                ['page', 'uploads']
            ),
            []
        )
        ->where(['lp.item_id' => $e->args->items]);

    $result = $this->sql->execute($select);

    $attachments = [];
    foreach ($result as $row) {
        $attachments[] = $row['id_attach'];
    }

    if (empty($attachments))
        return;

    Attachment::remove(['id_attach' => $attachments]);
}
```

### preparePageData

جهّز بيانات الصفحة للعرض العام أو لنموذج التحرير في الإدارة. يكون `PageRepository::prepareData()` قد ملأ `can_view` و`can_edit` عند تشغيل الخطاف. في الطلبات العامة، يتحقق معالج الصفحة من صلاحية الوصول بعده. عدّل `$e->args->data` أو استخدمها لمعالجة الطلبات الخاصة بالصفحة. تقرأ FavoritePages معرّف الصفحة لتبديل حالة المفضلة. يبيّن `$e->args->isAuthor` ما إذا كان المستخدم الحالي هو مؤلف الصفحة.

```php
// داخل فئة إضافة FavoritePages.
public function preparePageData(Event $e): void
{
    if (! $this->request()->has('lp_favorite'))
        return;

    $pageId = (int) $e->args->data['id'];

    if ($pageId < 1)
        return;

    $this->toggleFavoritePage($pageId);
}
```

### beforePageContent

أخرج العلامات داخل المقال قبل المتن. لا يتلقى الخطاف معاملات صفحة. استعمل `Utils::$context['lp_page']`.

### afterPageContent

أخرج العلامات داخل المقال بعد المتن مباشرة. لا يتلقى الخطاف معاملات صفحة. يعتمد FavoritePages وReactions على `Utils::$context['lp_page']` لاختيار عناصر التحكم.

### commentProviders

سجّل المزوّد في `$e->args->providers` لإعداد **عرض تعليقات الصفحة**. المفتاح هو المعرّف المخزّن والقيمة هي التسمية. قد يختلف المعرّف عن اسم الإضافة. يفحص TelegramComments مفتاح `telegram` أيضًا في [comments](#comments).

```php
// داخل فئة إضافة TelegramComments.
public function commentProviders(Event $e): void
{
    $e->args->providers['telegram'] = 'Telegram';
}
```

### comments

تستدعي البوابة هذا الخطاف في الصفحات التي تسمح بالتعليقات عند تفعيل نظام تعليقات. قارن القيمة المحددة بالمفتاح الذي سجلته في [commentProviders](#commentproviders)، ثم عيّن HTML الخاص بالمزوّد المحدد في `$e->args->html`. تمرّر الصفحة تلك الشيفرة إلى جزء قالب التعليقات لعرضها. إذا بقيت القيمة `null`، تتابع الصفحة معالجة التعليقات عبر واجهة API المضمّنة. تتحقق TelegramComments أيضًا من ضبط معرّف الموقع قبل تمرير شيفرة الأداة.

```php
use LightPortal\Utils\Setting;

// داخل فئة إضافة TelegramComments.
public function comments(Event $e): void
{
    if (Setting::getCommentBlock() !== 'telegram')
        return;

    if (empty($this->context['site_id']))
        return;

    $e->args->html = /** @lang text */ '
        <div class="telegram_comments windowbg"></div>
        <script src="https://comments.app/js/widget.js?3"
            data-comments-app-website="' . $this->context['site_id'] . '"
            data-limit="' . $this->context['comments_per_page'] . '"
            data-color="' . str_replace('#', '', $this->context['widget_color']) . '"
            ' . ($this->context['use_different_colors_for_names'] === '1' ? 'data-colorful="1"' : '') . '
            ' . ($this->context['feedback'] === '1' ? 'data-dislikes="1"' : '') . '
            ' . ($this->context['icons'] === '1' ? 'data-outlined="1"' : '') . '
            data-dark="' . ($this->isDarkTheme($this->context['dark_themes']) ? '1' : '0') . '"
            async
        >
        </script>';
}
```

### commentButtons

أضف شيفرة الأزرار إلى `$e->args->buttons` عندما تجهّز واجهة API المضمّنة للتعليقات تعليقًا للاستجابة. تتوفر بيانات التعليق في المصفوفة `$e->args->comment` المخصصة للقراءة فقط. تُرسل شيفرة HTML إلى العميل في حقل التعليق `extra_buttons`.

```php
use Bugo\Compat\User;
use Bugo\Compat\Utils;

// داخل فئة إضافة Reactions.
public function commentButtons(Event $e): void
{
    if (empty(Utils::$context['lp_page']['options'][self::PARAM]))
        return;

    $comment = $e->args->comment;

    $comment['can_react'] = $comment['poster']['id'] !== User::$me->id;
    $reactions = json_decode($comment['params'][$this->name] ?? '', true) ?? [];

    $e->args->buttons[] = $this->view('comments_reactions', [
        'comment'   => $comment,
        'buttons'   => $this->getButtons(),
        'reactions' => array_count_values($reactions),
    ]);
}
```

## العمل مع الإضافات

### addSettings

عرّف الحقول في `$e->args->settings[$this->name]`. تحمّل شاشة الإضافات كل المثبتة بما فيها المعطّلة. يمكن تجهيز الواجهة أو التخزين.

يستخدم TelegramComments مثلًا `SettingsFactory` لتعريف حقول النص والأعداد الصحيحة والألوان، ومربعات الاختيار، وقوائم الاختيار الفردي والمتعدد.

```php
use LightPortal\Plugins\SettingsFactory;
use LightPortal\Utils\Str;

// داخل فئة إضافة TelegramComments.
public function addSettings(Event $e): void
{
    $this->addDefaultValues(['comments_per_page' => 10]);

    $link = Str::html('a')
        ->class('bbc_link')
        ->target('_blank')
        ->rel('noopener')
        ->href($this->url)
        ->addText($this->txt['site_id_subtext'])
        ->toHtml();

    $e->args->settings[$this->name] = SettingsFactory::make()
        ->text('site_id', [
            'subtext'  => $link,
            'required' => true,
        ])
        ->int('comments_per_page')
        ->color('widget_color')
        ->check('use_different_colors_for_names')
        ->select('feedback', $this->txt['feedback_set'])
        ->select('icons', $this->txt['icons_set'])
        ->multiselect('dark_themes', $this->getForumThemes())
        ->toArray();
}
```

### saveSettings

عدّل الإعدادات المصفّاة للإضافة التي يجري حفظها. تحتوي المصفوفة المسطّحة `$e->args->settings` على المفاتيح والقيم المرسلة، وتحفظها البوابة بعد تنفيذ الخطاف. تستدعي شاشة الإضافات الخطاف لكل الإضافات المثبّتة، لذا تحقّق من `plugin_name` في الطلب أو من إعداد خاص بإضافتك قبل تغيير القيم أو تنفيذ عمليات أخرى. يمسح DiceBear ذاكرته المؤقتة، ويكوّن MainMenu إعدادات إضافية من الطلب.

```php
// داخل فئة إضافة DiceBear.
public function saveSettings(Event $e): void
{
    if (isset($e->args->settings['replace_missing_avatars'])) {
        $this->cache()->flush();
    }
}
```

### prepareAssets

سجّل الملفات ليتمكّن محمّل الإضافات من نشرها في القالب الافتراضي. يتلقى كل مستمع `AssetBuilder` خاصًا في `$e->args->builder`. تسجّل `add()` و`addMultiple()` التنزيلات، و`addBundled()` الملفات المضمّنة. تتجدد النسخ عند تغير الحجم أو التاريخ في `scripts/light_portal/<plugin_name>` أو `css/light_portal/<plugin_name>` أو `images/light_portal/<plugin_name>` ضمن القالب الافتراضي. الاسم بنمط snake_case. يسجل

يسجّل ChessBoard ملفات JavaScript وورقة أنماط وصورًا. حمّل الموارد في الخطاف المطلوب مثل Chart عبر `Theme::loadJavaScriptFile()` في `prepareContent()`. يُحزَّم `style.css` و`script.js` الجذريان للإضافات النشطة على حدة.

```php
// داخل فئة إضافة ChessBoard.
public function prepareAssets(Event $e): void
{
    $e->args->builder->scripts()->addBundled(
        'chessboard.js',
        'stockfish/' . self::ENGINE . '.js',
        'stockfish/' . self::ENGINE . '.wasm',
    );

    $e->args->builder->css()->addBundled('chessboard.css');

    $e->args->builder->images()->addBundled(
        'images/standard.svg',
        'images/staunty.svg',
        'images/markers.svg',
    );
}
```

## العمل مع المقالات

### frontModes

سجّل خدمة المقالات في `$e->args->modes` وحاوية الخدمات قبل أن يطلبها `FrontPage`. اضبط `$e->args->currentMode` للطلب. تُبنى قائمة الإعدادات منفصلة من الأوضاع المضمّنة. المثال من SiteList ويختار BlogMode وضعه لإجراء المدونة فقط.

```php
use function LightPortal\app;

// داخل فئة إضافة SiteList.
public function frontModes(Event $e): void
{
    $e->args->modes[$this->mode] = SiteArticle::class;

    app()->add(SiteArticle::class);

    $e->args->currentMode = $this->mode;
}
```

### frontLayouts

جهّز الصفحة الرئيسية قبل أن يعرض `FrontPage` التخطيط المحدد مباشرةً. يمكن للمعالجات استبدال `$e->args->renderer` أو تغيير `$e->args->layout` أو تحديث `$e->args->params`. ويمكنها أيضًا تحديث حالة الصفحة دون استخدام الحدث. يستخدم MainMenu الخطاف لتغيير تسمية مسار التنقل قبل العرض، بينما يختار LatteLayouts وTwigLayouts محرك العرض.

```php
// داخل فئة إضافة LatteLayouts.
public function frontLayouts(Event $e): void
{
    if (! str_contains($e->args->layout, $this->extension))
        return;

    $e->args->renderer = new LatteRenderer();
}
```

### layoutExtensions

سجّل امتدادات القوالب في `portal_layouts` وأضف محرك العرض عبر [frontLayouts](#frontlayouts). يستخدم LatteLayouts القيمة `'.latte'` في `$this->extension` في الخطافين.

```php
// داخل فئة إضافة LatteLayouts.
public function layoutExtensions(Event $e): void
{
    $e->args->extensions[] = $this->extension;
}
```

### frontAssets

جهّز موارد الصفحة الرئيسية وتفاصيل البطاقات بعد أن يملأ `FrontPage::prepareArticles()` المصفوفة `Utils::$context['lp_frontpage_articles']`. لا يتلقى الخطاف وسائط للمقالات. استخدم السياق لتحديث البطاقات المجهّزة أو تحميل موارد الصفحة. مثلًا، يحمّل Dragula مكتبة Datastar لإتاحة سحب البطاقات.

```php
use LightPortal\Assets\ExternalJs;

// داخل فئة إضافة Dragula.
public function frontAssets(): void
{
    if (! $this->canDrag())
        return;

    $this->loadExternalResources(
        new ExternalJs(
            'https://cdn.jsdelivr.net/gh/starfederation/datastar@v1/bundles/datastar.js',
            attributes: ['type' => 'module']
        ),
    );
}
```

لتعديل بطاقة، أعد حفظها في `Utils::$context['lp_frontpage_articles'][$id]`. يحمّل Disqus الموارد ويحدّث البطاقات، ويضيف FacebookComments ترميز عدد التعليقات، ويضيف TopicRatingBar التقييمات الموجودة أصلًا في بيانات المقال. يعرض تذييل البطاقة الافتراضي ترميز HTML المضاف إلى `['replies']['after']` عند تفعيل تفاصيل المشاهدات والتعليقات.

### frontTopics

عدّل استعلام المواضيع عبر `$e->args->columns` و`joins` و`params` و`wheres` و`orders`. تستقبل دوال الربط كائن select، ويشمل الربط والتصفية استعلام العدد الكلي. الاسم المستعار `t`. يقرأ يضيف TopicRatingBar ربطًا هنا ويقرأ السجل الناتج عبر [frontTopicsRow](#fronttopicsrow).

```php
use Laminas\Db\Sql\Select;

// داخل فئة إضافة TopicRatingBar.
public function frontTopics(Event $e): void
{
    if (! class_exists('TopicRatingBar'))
        return;

    $e->args->joins[] = fn(Select $select) => $select->join(
        ['tr' => 'topic_ratings'],
        't.id_topic = tr.id',
        ['total_votes', 'total_value'],
        Select::JOIN_LEFT
    );
}
```

### frontTopicsRow

عدّل بطاقة الموضوع قبل أن تضيفها البوابة إلى قائمة المقالات. يحتوي `$e->args->articles` على البطاقة الحالية وحدها تحت المفتاح `id_topic`، ويحتوي `$e->args->row` على السجل المصدر. عدّل البطاقة تحت مفتاحها الحالي. استخدم [frontAssets](#frontassets) للعمل على القائمة كاملةً.

```php
// داخل فئة إضافة TopicRatingBar.
public function frontTopicsRow(Event $e): void
{
    $e->args->articles[$e->args->row['id_topic']]['rating'] = empty($e->args->row['total_votes'])
        ? 0 : (number_format($e->args->row['total_value'] / $e->args->row['total_votes']));
}
```

### frontPages

خصّص استعلام بطاقات الصفحات. يوفّر الحدث مصفوفات الاستعلام نفسها المذكورة في [frontTopics](#fronttopics). استخدم الاسم المستعار `p` لجدول صفحات البوابة.

### frontPagesRow

اضبط بطاقة صفحة قبل أن تضيفها البوابة إلى قائمة المقالات. كما في [frontTopicsRow](#fronttopicsrow)، يوفّر الحدث بطاقة واحدة تحت مفتاحها الحالي `page_id`، والسجل المصدر في `$e->args->row`.

### frontBoards

خصّص استعلام بطاقات الأقسام. يوفّر الحدث مصفوفات الاستعلام نفسها المذكورة في [frontTopics](#fronttopics). استخدم الاسم المستعار `b` لجدول الأقسام.

```php
// داخل فئة إضافة FaBoardIcons.
public function frontBoards(Event $e): void
{
    if (! $this->isBaseModInstalled())
        return;

    $e->args->columns[] = 'b.fabi_icon, b.fabi_color';
}
```

### frontBoardsRow

اضبط بطاقة قسم قبل أن تضيفها البوابة إلى قائمة المقالات. كما في [frontTopicsRow](#fronttopicsrow)، يوفّر الحدث بطاقة واحدة تحت مفتاحها الحالي `id_board`، والسجل المصدر في `$e->args->row`. تستخدم FaBoardIcons في هذا الخطاف البيانات التي تختارها في [frontBoards](#frontboards).

```php
use Bugo\Compat\Config;
use LightPortal\Utils\Str;

// داخل فئة إضافة FaBoardIcons.
public function frontBoardsRow(Event $e): void
{
    if (! $this->isBaseModInstalled())
        return;

    $boards = &$e->args->articles;
    $row = $e->args->row;

    $icon = ! empty($row['fabi_icon']) && empty(Config::$modSettings['fabi_force_default_icon'])
        ? $row['fabi_icon']
        : (empty(Config::$modSettings['fabi_default_icon']) ? 'fas fa-comments' : Config::$modSettings['fabi_default_icon']);

    $color = ! empty($row['fabi_color']) && empty(Config::$modSettings['fabi_force_default_color'])
        ? $row['fabi_color']
        : (empty(Config::$modSettings['fabi_default_color']) ? '' : Config::$modSettings['fabi_default_color']);

    $boards[$row['id_board']]['title'] = Str::html('i')->class($icon . ' fa')
        ->style(empty($color) ? null : 'color: ' . $color) . ' ' . $boards[$row['id_board']]['title'];
}
```

## العمل مع الأيقونات

### prepareIconList

خصّص قائمة منتقي الأيقونات قبل تصفيتها بعبارة البحث. أضف أيقونات إلى `$e->args->icons` أو استبدل القائمة. يمكنك أيضًا تغيير `$e->args->template`، وهو قالب `sprintf()` المستخدم لعرض كل خيار. يستند المثال إلى LineAwesomeIcons، التي تخزّن قائمتها مؤقتًا في `getIconList()`.

```php
// داخل فئة إضافة LineAwesomeIcons.
public function prepareIconList(Event $e): void
{
    $laIcons = $this->cache()->remember('all_la_icons', $this->getIconList(...), 30 * 24 * 60 * 60);

    $e->args->icons = array_merge($e->args->icons, $laIcons);
}
```

### prepareIconTemplate

عدّل مخرجات `Icon::parse()` لأيقونة غير فارغة. اقرأ `$e->args->icon` واكتب `$e->args->template`. استخدم [changeIconSet](#changeiconset) مع `Icon::get()` أو `Icon::all()`.

### changeIconSet

اربط مفاتيح الأيقونات بأصناف CSS في `$e->args->set`. اقرأ العلامات بواسطة `Icon::get()` أو `Icon::all()` في `LightPortal\Utils\Icon`.

```php
// داخل فئة إضافة Events.
public function changeIconSet(Event $e): void
{
    $e->args->set['cake']  = 'fas fa-cake-candles';
    $e->args->set['event'] = 'fas fa-calendar-days';
}
```

## إعدادات البوابة

### extendBasicConfig

أضف تعريفات إعدادات SMF إلى `$e->args->configVars` قبل عرض نموذج الإعدادات الأساسية أو حفظه. استخدم `tab` لوضع الحقل في أحد تبويبات النموذج. تستخدم BlogMode هذا الخطاف لإضافة إذن النشر في تبويب الأذونات.

```php
use Bugo\Compat\Lang;
use LightPortal\Areas\Configs\BasicConfig;

// داخل فئة إضافة BlogMode.
public function extendBasicConfig(Event $e): void
{
    Lang::setTxt('groups_light_portal_post_blog_entries', $this->txt['group_permission']);
    Lang::setTxt('permissionname_light_portal_post_blog_entries', $this->txt['permission']);

    $configVars = &$e->args->configVars;

    $key = array_search('light_portal_approve_pages', array_column($configVars, 1)) + 1;

    $configVars = array_merge(
        array_slice($configVars, 0, $key, true),
        [
            [
                'permissions',
                'light_portal_post_blog_entries',
                'tab' => BasicConfig::TAB_PERMISSIONS,
            ],
        ],
        array_slice($configVars, $key, count($configVars), true)
    );
}
```

### extendAdminAreas

عرّف الأقسام والأقسام الفرعية تحت Light Portal في مركز الإدارة. يحتوي `$e->args->areas` على تعريفات قوائم البوابة. للقسم الفرعي الجديد، استخدم المفتاح نفسه هنا وفي خطاف القسم الذي يسجّل الدالة القابلة للاستدعاء لقيمة `sa` المطلوبة. تستخدم أمثلة الاستيراد التالية `import_from_ep`.

```php
use Bugo\Compat\User;
use LightPortal\Utils\Icon;

// داخل فئة إضافة EhPortalMigration.
public function extendAdminAreas(Event $e): void
{
    $areas = &$e->args->areas;

    if (User::$me->is_admin) {
        $areas['lp_blocks']['subsections'][self::AREA] = [
            Icon::get('import') . $this->txt['label_name']
        ];

        $areas['lp_pages']['subsections'][self::AREA] = [
            Icon::get('import') . $this->txt['label_name']
        ];

        $areas['lp_categories']['subsections'][self::AREA] = [
            Icon::get('import') . $this->txt['label_name']
        ];
    }
}
```

### extendBlockAreas

جهّز قسم الكتل قبل تنفيذ الإجراء الفرعي المحدد. أضف دالة قابلة للاستدعاء إلى `$e->args->areas` لمعالجة إجراء فرعي جديد، أو جهّز شيفرة العرض للقسم الحالي. تستخدم AdsBlock الخطاف لإضافة نموذجها المخفي إلى `Utils::$context['insert_after_template']` دون تسجيل إجراء فرعي. يسجّل المثال التالي معالج الاستيراد من EhPortal.

```php
use LightPortal\Database\PortalSqlInterface;
use LightPortal\Utils\ErrorHandlerInterface;

use function LightPortal\app;

// داخل فئة إضافة EhPortalMigration.
public function extendBlockAreas(Event $e): void
{
    app()->add(BlockImport::class)
        ->addArguments([PortalSqlInterface::class, ErrorHandlerInterface::class]);

    $e->args->areas[self::AREA] = [app(BlockImport::class), 'main'];
}
```

### extendPageAreas

سجّل معالجًا لقسم فرعي من الصفحات.

```php
use LightPortal\Database\PortalSqlInterface;
use LightPortal\Utils\ErrorHandlerInterface;

use function LightPortal\app;

// داخل فئة إضافة EhPortalMigration.
public function extendPageAreas(Event $e): void
{
    app()->add(PageImport::class)
        ->addArguments([PortalSqlInterface::class, ErrorHandlerInterface::class]);

    $e->args->areas[self::AREA] = [app(PageImport::class), 'main'];
}
```

### extendCategoryAreas

سجّل معالجًا لقسم فرعي من الفئات.

```php
use LightPortal\Database\PortalSqlInterface;
use LightPortal\Utils\ErrorHandlerInterface;

use function LightPortal\app;

// داخل فئة إضافة EhPortalMigration.
public function extendCategoryAreas(Event $e): void
{
    app()->add(CategoryImport::class)
        ->addArguments([PortalSqlInterface::class, ErrorHandlerInterface::class]);

    $e->args->areas[self::AREA] = [app(CategoryImport::class), 'main'];
}
```

### extendTagAreas

سجّل معالجات أقسام الوسوم في `$e->args->areas`. أظهرها في القائمة عبر [extendAdminAreas](#extendadminareas).

### extendPluginAreas

سجّل معالجًا في `$e->args->areas` قبل تنفيذ الإجراء الفرعي للإضافات. يسجّل PluginMaker معالج `add` من [extendAdminAreas](#extendadminareas).

```php
use LightPortal\Events\EventDispatcherInterface;

use function LightPortal\app;

// داخل فئة إضافة PluginMaker.
public function extendPluginAreas(Event $e): void
{
    app()->add(Handler::class)->addArgument(EventDispatcherInterface::class);

    $e->args->areas['add'] = [app(Handler::class), 'add'];
}
```

## متنوعات

### credits

اذكر اسم صاحب المكوّن الذي تستخدمه إضافتك في صفحة الشكر والتقدير الخاصة بالبوابة. خزّن الإدخال في `$e->args->links` بمفتاح يطابق اسم الإضافة.

```php
use LightPortal\Enums\License;
use LightPortal\Plugins\CreditsFactory;

// داخل فئة إضافة BootstrapIcons.
public function credits(Event $e): void
{
    $e->args->links[$this->name] = CreditsFactory::make()
        ->title('Bootstrap Icons')
        ->link('https://github.com/twbs/icons')
        ->author('The Bootstrap Authors')
        ->license(License::Mit, 'https://github.com/twbs/icons/blob/main/LICENSE.md')
        ->toArray();
}
```

### downloadRequest

وسّع بحث SMF عن المرفقات لعملية تنزيل في البوابة. يُمرّر `$e->args->attachRequest` بالمرجع. أبقِ أي نتيجة موجودة وقدّم نتائج لمرفقات إضافتك فقط.

```php
public function downloadRequest(Event $e): void
{
    if ($e->args->attachRequest['id'] === (int) $this->request()->get('attach')) {
        // معالجة المرفق.
    }
}
```
