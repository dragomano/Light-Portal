---
description: Список всех доступных хуков портала
order: 4
---

# Хуки портала

Объявите в классе плагина метод с именем хука. Если нужно прочитать входные данные события или изменить его выходные данные в `$e->args`, объявите параметр типа `LightPortal\Plugins\Event`. Вызывающий код использует изменения выходных данных события, разметку, которую выводят соответствующие хуки, или результаты действий вроде регистрации ресурсов. Методы хуков возвращают `void`.

Примеры взяты из плагинов, входящих в состав Light Portal. Комментарии с `...` обозначают пропущенные строки.

## Основные хуки

### init

Инициализируйте плагин после того, как Light Portal загрузит контекст темы. Используйте `applyHook()` для регистрации хуков интеграции с SMF. Здесь плагины также могут загрузить ресурсы и подготовить контекст текущего запроса.

```php
use Bugo\Compat\User;
use LightPortal\Enums\ForumHook;

// В классе плагина BlogMode.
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

Зарегистрируйте тип содержимого в `$e->args->types`: сопоставьте имя плагина в snake_case с подписью для отображения. Этот список используется в меню создания страниц. Для перечисленных в нём типов редактор блоков по умолчанию включает поле содержимого. В меню выбора блока отображаются включённые плагины, у которых в каталоге переводов есть ключ `title`. Плагин блока также может включить поле содержимого, задав параметр `content` через [prepareBlockParams](#prepareblockparams).

Например, плагин Markdown регистрирует тип `markdown` с подписью `Markdown`.

```php
// В классе плагина Markdown.
public function contentTypes(Event $e): void
{
    $e->args->types[$this->name] = 'Markdown';
}
```

### parseContent

Обработайте содержимое страницы или блока в соответствии с его типом. Прочитайте тип из `$e->args->type` и запишите результат в `$e->args->content`. `Content::parse()` возвращает полученную строку в виде обычного текста или разметки. Обработчик может отобразить содержимое в собственном формате, преобразовать текст или вызвать встроенный парсер. Markdown обрабатывает свой формат. AdsBlock использует встроенный декодер HTML.

`Content::parse()` напрямую обрабатывает BBCode, HTML и PHP. Для остальных типов диспетчер вызывает обработчики плагина, чьё имя в snake_case совпадает с типом, а также слушателей `BLOCK_OPTIONS` для этого хука. Плагин блока может обрабатывать свой тип независимо от форматов страниц, зарегистрированных через [contentTypes](#contenttypes).

Портал также обрабатывает содержимое для предпросмотра страниц и блоков, карточек статей, фрагментов результатов поиска и извлечения изображений. Поэтому хук может вызываться несколько раз для одного содержимого в рамках одного запроса.

```php
use LightPortal\Utils\Content;

// В классе плагина AdsBlock.
public function parseContent(Event $e): void
{
    $e->args->content = Content::parse($e->args->content, 'html');
}
```

### prepareContent

Сформируйте вывод для блока с пустым полем содержимого при показе и предпросмотре. `Content::prepare()` перехватывает то, что хук выводит через `echo`. Событие передаёт `id`, `type` и `cacheTime` блока, а также объект `Params` в `$e->args->parameters`. При предпросмотре `cacheTime` равен нулю. Читайте параметры с помощью `$e->args->parameters->get('key', $default)` или обращайтесь к ним как к элементам массива. Пример взят из UserInfo и использует [`HasView`](./create-new.md#blade-templates).

```php
use Bugo\Compat\User;

// В классе плагина UserInfo.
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

Настройте редактор при подготовке формы блока или страницы. Данные формы доступны в `$e->args->object`. Плагин `Editor` объявляет поддерживаемые типы через `getSupportedContentTypes()` и может проверять соответствие по `object['type']` или `object['options']['content']`. Диспетчер выбирает подходящий редактор с наименьшим числом поддерживаемых типов. Если это число совпадает, выбирается редактор, зарегистрированный первым. Если ни один слушатель с методом `servesContent()` не подходит, диспетчер вызывает слушателей без этого метода. В примере EasyMarkdownEditor загружает ресурсы перед инициализацией редактора.

```php
use Bugo\Compat\Lang;
use LightPortal\Assets\ExternalCss;
use LightPortal\Assets\ExternalJs;

// В классе плагина EasyMarkdownEditor.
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

Light Portal вызывает этот хук из `PreCssOutput`, прежде чем SMF выведет ссылки на таблицы стилей. Для предварительной загрузки добавьте URL в общий массив `$e->args->styles`. После вызова обработчиков портал выводит `<link rel="preload" as="style">` для каждого URL и активирует ссылку как таблицу стилей после загрузки. Пример взят из LineAwesomeIcons.

```php
// В классе плагина LineAwesomeIcons.
public function preloadStyles(Event $e): void
{
    $e->args->styles[] = 'https://cdn.jsdelivr.net/npm/line-awesome@1/dist/line-awesome/css/line-awesome.min.css';
}
```

Обработчики также могут вывести разметку, например `<link>`, `<style>` или `<script>`, прямо в секцию `<head>` страницы.

### addLayerAbove

Выведите разметку при отрисовке верхней части слоя шаблона `lp_custom`. Light Portal вызывает этот хук для включённых плагинов. Реализуйте `addLayerAbove(): void` и выведите разметку через `echo` или вызовите шаблонизатор напрямую. AdsBlock использует контекст текущей страницы, раздела форума или темы, чтобы вывести рекламу в подходящем месте.

### addLayerBelow

Выведите разметку при отрисовке нижней части слоя шаблона `lp_custom`. Light Portal вызывает этот хук для включённых плагинов. Плагин с [`HasView`](./create-new.md#blade-templates) может вывести здесь своё представление по умолчанию.

```php
// В классе плагина Dragula.
public function addLayerBelow(): void
{
    if (! $this->canDrag())
        return;

    echo $this->view();
}
```

## Работа с блоками

### prepareBlockParams

В плагине блока запишите значения его параметров по умолчанию в `$e->args->params`, как это делает ArticleList. Событие также передаёт тип блока в `$e->args->type`. Диспетчер вызывает подходящий плагин блока и слушателей `BLOCK_OPTIONS`. Плагины, которые добавляют общие параметры, например HidingBlocks, записывают их значения по умолчанию в `$e->args->baseParams`. При объединении массивов раздел управления блоками отдаёт приоритет `params`.

```php
// В классе плагина ArticleList.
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

В плагине блока задайте PHP-фильтры для отправленных параметров в `$e->args->params`. Используйте соответствующие ключи из [prepareBlockParams](#prepareblockparams). Плагин `BLOCK_OPTIONS` может зарегистрировать фильтры общих параметров в `$e->args->baseParams`, где валидатор хранит встроенные фильтры. Валидатор объединяет оба массива с приоритетом `params` и применяет фильтры при сохранении и предпросмотре.

```php
// В классе плагина ArticleList.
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

При сохранении и предпросмотре проверьте отфильтрованные данные блока из `$e->args->data`, включая пользовательские параметры в `data['options']`. Хук вызывается для всех типов блоков, поэтому перед применением правил плагина проверьте тип или нужные поля. Добавьте ключ ошибки в `$e->args->errors`. Сообщение для этого ключа можно задать в `$e->args->errorMessages`. Если сообщения нет, валидатор возьмёт перевод `lp_post_error_<key>`.

```php
// В классе плагина AdsBlock.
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

Добавьте элементы управления в форму блока с помощью классов полей. Прочитайте текущий тип блока из `$e->args->type`, а значения его параметров — из `$e->args->options`.

```php
use LightPortal\Enums\Tab;
use LightPortal\UI\Fields\CheckboxField;
use LightPortal\UI\Fields\RadioField;
use LightPortal\Utils\Str;

// В классе плагина ArticleList.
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

Хук вызывается после вставки или обновления записи блока и до сохранения его переводов и параметров. `$e->args->item` содержит ID блока. Изменения в `$e->args->data` могут повлиять на оставшиеся операции записи. Основную запись блока репозиторий к этому моменту уже сохранил.

### onBlockRemoving

Удалите данные плагина до удаления блоков. Список ID доступен в `$e->args->items`. SimpleChat использует его для удаления сообщений этих блоков.

```php
// В классе плагина SimpleChat.
public function onBlockRemoving(Event $e): void
{
    $delete = $this->sql->delete('lp_simple_chat_messages')
        ->where(['block_id' => $e->args->items]);

    $this->sql->execute($delete);
}
```

## Работа со страницами

### preparePageParams

При подготовке формы страницы добавьте значения параметров по умолчанию в `$e->args->params`. Записывайте значения только по своим ключам общего массива, чтобы другие плагины страниц тоже могли задать значения по умолчанию. Если значения зависят от типа содержимого страницы, прочитайте его из `$e->args->type`.

```php
// В классе плагина ExtendedMetaTags.
public function preparePageParams(Event $e): void
{
    $e->args->params['meta_robots'] = '';
    $e->args->params['meta_rating'] = '';
}
```

### validatePageParams

Зарегистрируйте PHP-фильтры по своим ключам в общем массиве `$e->args->params`. Если фильтры зависят от текущего типа содержимого, прочитайте его из `$e->args->type`. Валидатор применяет фильтры к отправленным параметрам при сохранении и предпросмотре.

```php
// В классе плагина ExtendedMetaTags.
public function validatePageParams(Event $e): void
{
    $e->args->params['meta_robots'] = FILTER_DEFAULT;
    $e->args->params['meta_rating'] = FILTER_DEFAULT;
}
```

### findPageErrors

При сохранении и предпросмотре проверьте отфильтрованные данные страницы из `$e->args->data`. Можно также проверить связанные данные, например загруженные файлы, как это делает ImageUpload. Сообщайте об ошибках через `$e->args->errors` и `$e->args->errorMessages`, как в [findBlockErrors](#findblockerrors).

### preparePageFields

Добавьте элементы управления в форму страницы с помощью классов полей и привяжите их к вкладке `Tab`. Прочитайте тип содержимого страницы и значения её параметров из `$e->args->type` и `$e->args->options`. Обработчик также может использовать контекст страницы, чтобы вывести собственную разметку полей. Например, ExtendedMetaTags добавляет поля `meta_robots` и `meta_rating` на вкладку SEO.

```php
use LightPortal\Enums\Tab;
use LightPortal\UI\Fields\VirtualSelectField;

// В классе плагина ExtendedMetaTags.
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

Хук вызывается после вставки или обновления записи страницы и до сохранения её переводов, параметров и тегов. `$e->args->item` содержит ID страницы уже при первом сохранении. `$e->args->data` можно изменить. ImageUpload использует новый ID для сохранения вложений и обновляет параметры страницы. IndexNow использует этот хук, чтобы уведомлять поисковые системы о подходящих страницах.

### onCustomPageImport

Скорректируйте данные страниц перед их импортом из базы при миграции. Измените `$e->args->items` или передайте связанные параметры и комментарии через `$e->args->params` и `$e->args->comments`. Хук вызывается при импорте страниц из базы, поэтому проверьте, какое поддействие импорта выполняется, прежде чем обрабатывать данные конкретной миграции. TinyPortalMigration проверяет своё поддействие `import_from_tp` и восстанавливает параметры и комментарии страниц.

```php
// В классе плагина TinyPortalMigration.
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

Очистите данные плагина до окончательного удаления страниц. `$e->args->items` содержит ID страниц, которые текущий пользователь вправе удалить. ImageUpload использует эти ID для поиска и удаления связанных вложений.

```php
use Bugo\Compat\Attachment;
use Laminas\Db\Sql\Predicate\Expression;

// В классе плагина ImageUpload.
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

Подготовьте данные страницы для публичного показа или формы редактирования в админке. К этому моменту `PageRepository::prepareData()` уже заполнил `can_view` и `can_edit`. При публичном запросе обработчик страницы проверяет доступ после этого хука. Измените `$e->args->data` или используйте эти данные для обработки запросов к конкретной странице. FavoritePages читает ID страницы, чтобы добавить её в избранное или удалить оттуда. `$e->args->isAuthor` показывает, является ли текущий пользователь автором страницы.

```php
// В классе плагина FavoritePages.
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

Выведите разметку внутри статьи перед содержимым. Хук не получает аргументов страницы. Текущая страница доступна в `Utils::$context['lp_page']`.

### afterPageContent

Выведите разметку внутри статьи сразу после содержимого. Хук не получает аргументов страницы. FavoritePages и Reactions выбирают элементы управления по `Utils::$context['lp_page']`.

### commentProviders

Зарегистрируйте поставщика комментариев в `$e->args->providers`, когда портал формирует список для настройки **Отображать комментарии**. Ключ — сохраняемый идентификатор поставщика, значение — подпись, которую видит администратор. Идентификатор может отличаться от имени плагина. Например, TelegramComments регистрирует `telegram` и проверяет этот же идентификатор в обработчике [`comments`](#comments).

```php
// В классе плагина TelegramComments.
public function commentProviders(Event $e): void
{
    $e->args->providers['telegram'] = 'Telegram';
}
```

### comments

Портал вызывает этот хук на страницах, где разрешены комментарии, если включена система комментариев. Сравните выбранное значение с ключом, зарегистрированным в [`commentProviders`](#commentproviders), затем запишите HTML выбранного поставщика в `$e->args->html`. Страница передаёт этот HTML в шаблон комментариев для вывода. Если значение остаётся `null`, страница продолжает обработку через встроенный API комментариев. Перед выводом разметки виджета TelegramComments также проверяет, задан ли ID сайта.

```php
use LightPortal\Utils\Setting;

// В классе плагина TelegramComments.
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

Добавьте разметку кнопок в `$e->args->buttons`, когда встроенный API комментариев подготавливает комментарий для ответа. Данные комментария доступны в массиве `$e->args->comment` только для чтения. Клиент получает HTML в поле комментария `extra_buttons`.

```php
use Bugo\Compat\User;
use Bugo\Compat\Utils;

// В классе плагина Reactions.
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

## Работа с плагинами

### addSettings

Объявите поля формы настроек плагина в `$e->args->settings[$this->name]`. Для вызова этого хука раздел «Плагины» загружает все установленные плагины, включая отключённые. Обработчик также может подготовить интерфейс настроек или инициализировать хранилище.

Например, TelegramComments использует `SettingsFactory` для текстового поля, поля целого числа, выбора цвета, флажка, списка с одиночным выбором и списка с множественным выбором.

```php
use LightPortal\Plugins\SettingsFactory;
use LightPortal\Utils\Str;

// В классе плагина TelegramComments.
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

Скорректируйте отфильтрованные настройки сохраняемого плагина. `$e->args->settings` — плоский массив отправленных ключей и значений, который портал сохраняет после выполнения хука. Раздел «Плагины» вызывает хук для установленных плагинов. Прежде чем менять значения или выполнять другие операции, проверьте `plugin_name` в запросе или параметр, характерный только для вашего плагина. DiceBear использует этот хук для очистки своего кеша, а MainMenu формирует дополнительные настройки из запроса.

```php
// В классе плагина DiceBear.
public function saveSettings(Event $e): void
{
    if (isset($e->args->settings['replace_missing_avatars'])) {
        $this->cache()->flush();
    }
}
```

### prepareAssets

Зарегистрируйте файлы, которые загрузчик плагинов должен опубликовать в стандартной теме. Загрузчик вызывает каждого слушателя с собственным экземпляром `AssetBuilder` в `$e->args->builder`. Для файлов, которые нужно скачать, используйте `add()` или `addMultiple()`, а для файлов из каталога плагина — `addBundled()`. Загрузчик обновляет копии файлов из комплекта плагина, если изменилось время их модификации или размер. Файлы сохраняются в каталогах темы `scripts/light_portal/<plugin_name>`, `css/light_portal/<plugin_name>` или `images/light_portal/<plugin_name>`. Вместо `<plugin_name>` подставляется имя плагина в snake_case.

ChessBoard регистрирует скрипты, таблицу стилей и изображения. Загружайте подготовленные файлы из того хука, где они нужны. Например, при выводе диаграммы Chart вызывает `Theme::loadJavaScriptFile()` из `prepareContent()`. Файлы `style.css` и `script.js` в корне каталогов включённых плагинов включаются в сборку отдельно.

```php
// В классе плагина ChessBoard.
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

## Работа со статьями

### frontModes

Зарегистрируйте сервис статей для пользовательского режима в `$e->args->modes` и сделайте его доступным через контейнер сервисов. `FrontPage` вызывает хук перед получением сервиса статей. Укажите `$e->args->currentMode`, чтобы использовать этот сервис в текущем запросе. Выпадающий список в настройках формируется отдельно из встроенных режимов. Пример взят из SiteList. BlogMode использует этот же хук, чтобы выбрать свой режим только для действия блога.

```php
use function LightPortal\app;

// В классе плагина SiteList.
public function frontModes(Event $e): void
{
    $e->args->modes[$this->mode] = SiteArticle::class;

    app()->add(SiteArticle::class);

    $e->args->currentMode = $this->mode;
}
```

### frontLayouts

Подготовьте главную страницу непосредственно перед тем, как `FrontPage` отрисует выбранный макет. Обработчики могут заменить `$e->args->renderer`, изменить `$e->args->layout` или обновить `$e->args->params`. Состояние страницы также можно изменить напрямую, без обращения к объекту события. MainMenu перед отрисовкой меняет подпись в цепочке навигации, а LatteLayouts и TwigLayouts выбирают шаблонизатор.

```php
// В классе плагина LatteLayouts.
public function frontLayouts(Event $e): void
{
    if (! str_contains($e->args->layout, $this->extension))
        return;

    $e->args->renderer = new LatteRenderer();
}
```

### layoutExtensions

Зарегистрируйте расширения имён файлов макетов в каталоге `portal_layouts`. При добавлении шаблонизатора для нового формата используйте этот хук вместе с [frontLayouts](#frontlayouts). LatteLayouts задаёт `$this->extension` значение `'.latte'` и использует его в обоих хуках.

```php
// В классе плагина LatteLayouts.
public function layoutExtensions(Event $e): void
{
    $e->args->extensions[] = $this->extension;
}
```

### frontAssets

Подготовьте ресурсы главной страницы и детали карточек после того, как `FrontPage::prepareArticles()` заполнит `Utils::$context['lp_frontpage_articles']`. Хук не получает аргументов со статьями. Используйте контекст, чтобы обновить подготовленные карточки или загрузить ресурсы страницы. Например, Dragula загружает Datastar для перетаскивания карточек.

```php
use LightPortal\Assets\ExternalJs;

// В классе плагина Dragula.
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

Записывайте изменённую карточку обратно в `Utils::$context['lp_frontpage_articles'][$id]`. Disqus загружает ресурсы и обновляет карточки. FacebookComments добавляет разметку счётчика комментариев, а TopicRatingBar выводит оценки из данных статьи. В нижней части карточки стандартного шаблона отображается HTML, добавленный в `['replies']['after']`, если включён показ просмотров и комментариев.

### frontTopics

Настройте запрос для карточек тем. В событии доступны `$e->args->columns`, `joins`, `params`, `wheres` и `orders`. Описывайте соединения с помощью `callable`, которые получают объект запроса на выборку. Соединения и фильтры применяются и к запросу карточек, и к подсчёту их общего количества. Для таблицы тем используйте псевдоним `t`. TopicRatingBar добавляет здесь соединение и читает полученную строку в [`frontTopicsRow`](#fronttopicsrow).

```php
use Laminas\Db\Sql\Select;

// В классе плагина TopicRatingBar.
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

Скорректируйте карточку темы, прежде чем портал добавит её в список статей. `$e->args->articles` содержит только текущую карточку под ключом `id_topic`. В `$e->args->row` находится исходная строка. Редактируйте карточку по её существующему ключу. Для работы со всем списком используйте [frontAssets](#frontassets).

```php
// В классе плагина TopicRatingBar.
public function frontTopicsRow(Event $e): void
{
    $e->args->articles[$e->args->row['id_topic']]['rating'] = empty($e->args->row['total_votes'])
        ? 0 : (number_format($e->args->row['total_value'] / $e->args->row['total_votes']));
}
```

### frontPages

Настройте запрос для карточек страниц. Событие передаёт те же массивы для запроса, что и [frontTopics](#fronttopics). Для таблицы страниц портала используйте псевдоним `p`.

### frontPagesRow

Скорректируйте карточку страницы, прежде чем портал добавит её в список статей. Как и в [`frontTopicsRow`](#fronttopicsrow), событие передаёт одну карточку под её существующим ключом `page_id` и исходную строку в `$e->args->row`.

### frontBoards

Настройте запрос для карточек разделов форума. Событие передаёт те же массивы для запроса, что и [frontTopics](#fronttopics). Для таблицы разделов используйте псевдоним `b`.

```php
// В классе плагина FaBoardIcons.
public function frontBoards(Event $e): void
{
    if (! $this->isBaseModInstalled())
        return;

    $e->args->columns[] = 'b.fabi_icon, b.fabi_color';
}
```

### frontBoardsRow

Скорректируйте карточку раздела форума, прежде чем портал добавит её в список статей. Как и в [`frontTopicsRow`](#fronttopicsrow), событие передаёт одну карточку под её существующим ключом `id_board` и исходную строку в `$e->args->row`. FaBoardIcons использует в этом хуке данные, которые выбирает в [`frontBoards`](#frontboards).

```php
use Bugo\Compat\Config;
use LightPortal\Utils\Str;

// В классе плагина FaBoardIcons.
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

## Работа с иконками

### prepareIconList

Настройте список в меню выбора иконок до фильтрации по поисковому запросу. Добавьте иконки в `$e->args->icons` или замените весь список. Можно также изменить `$e->args->template` — шаблон `sprintf()`, который формирует разметку каждого варианта. Пример взят из LineAwesomeIcons, который кеширует собственный список в `getIconList()`.

```php
// В классе плагина LineAwesomeIcons.
public function prepareIconList(Event $e): void
{
    $laIcons = $this->cache()->remember('all_la_icons', $this->getIconList(...), 30 * 24 * 60 * 60);

    $e->args->icons = array_merge($e->args->icons, $laIcons);
}
```

### prepareIconTemplate

Скорректируйте разметку, которую `Icon::parse()` формирует для непустого значения иконки. Прочитайте запрошенную иконку из `$e->args->icon` и обновите её разметку в `$e->args->template`. Чтобы изменить иконки, которые возвращают `Icon::get()` и `Icon::all()`, используйте [changeIconSet](#changeiconset).

### changeIconSet

Сопоставьте ключи иконок интерфейса с CSS-классами в `$e->args->set` до вывода. Для получения разметки используйте `Icon::get()` или `Icon::all()` из `LightPortal\Utils\Icon`.

```php
// В классе плагина Events.
public function changeIconSet(Event $e): void
{
    $e->args->set['cake']  = 'fas fa-cake-candles';
    $e->args->set['event'] = 'fas fa-calendar-days';
}
```

## Настройки портала

### extendBasicConfig

Добавьте определения настроек SMF в `$e->args->configVars` до вывода или сохранения формы основных настроек. Укажите `tab`, чтобы разместить поле на нужной вкладке формы. BlogMode использует этот хук, чтобы добавить право публикации на вкладке разрешений.

```php
use Bugo\Compat\Lang;
use LightPortal\Areas\Configs\BasicConfig;

// В классе плагина BlogMode.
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

Объявите разделы и подразделы Light Portal в центре администрирования. `$e->args->areas` содержит определения пунктов меню портала. Для нового подраздела используйте один и тот же ключ здесь и в хуке раздела, который регистрирует обработчик для запрошенного значения `sa`. В следующих примерах импорта используется `import_from_ep`.

```php
use Bugo\Compat\User;
use LightPortal\Utils\Icon;

// В классе плагина EhPortalMigration.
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

Подготовьте раздел «Блоки» до вызова выбранного поддействия. Чтобы обработать новое поддействие, добавьте обработчик в `$e->args->areas`. В этом хуке также можно подготовить разметку для существующего раздела. Например, AdsBlock добавляет скрытую форму в `Utils::$context['insert_after_template']` без регистрации поддействия. В примере ниже регистрируется обработчик импорта из EhPortal.

```php
use LightPortal\Database\PortalSqlInterface;
use LightPortal\Utils\ErrorHandlerInterface;

use function LightPortal\app;

// В классе плагина EhPortalMigration.
public function extendBlockAreas(Event $e): void
{
    app()->add(BlockImport::class)
        ->addArguments([PortalSqlInterface::class, ErrorHandlerInterface::class]);

    $e->args->areas[self::AREA] = [app(BlockImport::class), 'main'];
}
```

### extendPageAreas

Зарегистрируйте обработчик подраздела в разделе «Страницы».

```php
use LightPortal\Database\PortalSqlInterface;
use LightPortal\Utils\ErrorHandlerInterface;

use function LightPortal\app;

// В классе плагина EhPortalMigration.
public function extendPageAreas(Event $e): void
{
    app()->add(PageImport::class)
        ->addArguments([PortalSqlInterface::class, ErrorHandlerInterface::class]);

    $e->args->areas[self::AREA] = [app(PageImport::class), 'main'];
}
```

### extendCategoryAreas

Зарегистрируйте обработчик подраздела в разделе «Категории».

```php
use LightPortal\Database\PortalSqlInterface;
use LightPortal\Utils\ErrorHandlerInterface;

use function LightPortal\app;

// В классе плагина EhPortalMigration.
public function extendCategoryAreas(Event $e): void
{
    app()->add(CategoryImport::class)
        ->addArguments([PortalSqlInterface::class, ErrorHandlerInterface::class]);

    $e->args->areas[self::AREA] = [app(CategoryImport::class), 'main'];
}
```

### extendTagAreas

Зарегистрируйте в `$e->args->areas` обработчики новых подразделов раздела «Теги». Чтобы эти подразделы появились в меню, используйте [extendAdminAreas](#extendadminareas).

### extendPluginAreas

Зарегистрируйте в `$e->args->areas` обработчик поддействия раздела «Плагины». Хук срабатывает до того, как контроллер раздела вызовет выбранное поддействие. PluginMaker регистрирует здесь обработчик для пункта `add`, объявленного в [extendAdminAreas](#extendadminareas).

```php
use LightPortal\Events\EventDispatcherInterface;

use function LightPortal\app;

// В классе плагина PluginMaker.
public function extendPluginAreas(Event $e): void
{
    app()->add(Handler::class)->addArgument(EventDispatcherInterface::class);

    $e->args->areas['add'] = [app(Handler::class), 'add'];
}
```

## Дополнительно

### credits

Укажите авторство компонента, который использует ваш плагин, на странице сведений об авторах портала. Добавьте запись в `$e->args->links` с именем плагина в качестве ключа.

```php
use LightPortal\Enums\License;
use LightPortal\Plugins\CreditsFactory;

// В классе плагина BootstrapIcons.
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

Расширьте поиск вложений в SMF для скачивания файлов с портала. `$e->args->attachRequest` — результат поиска, переданный по ссылке. Сохраните результат, если его уже вернул SMF или другой обработчик. Заполняйте результат только для вложений, которые обрабатывает ваш плагин.

```php
public function downloadRequest(Event $e): void
{
    if ($e->args->attachRequest['id'] === (int) $this->request()->get('attach')) {
        // Обработка вложения.
    }
}
```
