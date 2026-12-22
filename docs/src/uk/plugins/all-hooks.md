---
description: Список усіх доступних хуків порталу
order: 4
---

# Портальні гачки

Оголосіть у класі плагіна метод з іменем хука. Для читання або зміни `$e->args` додайте параметр `LightPortal\Plugins\Event`. Викликаючий код використовує змінені дані, виведену розмітку або побічні ефекти, наприклад реєстрацію ресурсів. Методи повертають `void`.

У прикладах із плагінів Light Portal коментарі `...` позначають пропущені рядки.

## Основні хуки

### init

Ініціалізуйте плагін після завантаження контексту теми. Реєструйте хуки SMF через `applyHook()`. Тут можна завантажити ресурси і підготувати контекст запиту.

```php
use Bugo\Compat\User;
use LightPortal\Enums\ForumHook;

// У класі плагіна BlogMode.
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

У `$e->args->types` зіставте ім’я плагіна в snake_case із підписом формату. Список використовується в меню створення сторінок. Редактор блоків за замовчуванням вмикає поле вмісту для типів із цього списку. Меню блоків показує ввімкнені плагіни з перекладом `title`. Плагін блока також може налаштувати `content` через [prepareBlockParams](#prepareblockparams).

Наприклад, плагін Markdown реєструє тип `markdown` із підписом `Markdown`.

```php
// У класі плагіна Markdown.
public function contentTypes(Event $e): void
{
    $e->args->types[$this->name] = 'Markdown';
}
```

### parseContent

Обробіть вміст сторінки або блока відповідно до його типу. Прочитайте тип із `$e->args->type` і запишіть результат у `$e->args->content`. `Content::parse()` повертає отриманий рядок у вигляді звичайного тексту або розмітки. Обробники можуть відобразити власний формат, перетворити текст або викликати вбудований аналізатор. Markdown обробляє свій формат, а AdsBlock використовує вбудований декодер HTML.

`Content::parse()` безпосередньо обробляє BBCode, HTML і PHP. Для інших типів диспетчер викликає обробники плагіна, назва якого в snake_case відповідає типу, та слухачів `BLOCK_OPTIONS` цього хука. Плагін блока може обробляти власний тип незалежно від форматів сторінок, зареєстрованих через [contentTypes](#contenttypes).

Портал також обробляє вміст для попереднього перегляду сторінок і блоків, карток статей, фрагментів результатів пошуку та вилучення зображень. Тому хук може виконуватися кілька разів для того самого вмісту в межах одного запиту.

```php
use LightPortal\Utils\Content;

// У класі плагіна AdsBlock.
public function parseContent(Event $e): void
{
    $e->args->content = Content::parse($e->args->content, 'html');
}
```

### prepareContent

Виведіть вміст блока, якщо його поле вмісту порожнє. `Content::prepare()` перехоплює вивід під час показу й попереднього перегляду. Подія передає `id`, `type`, `cacheTime` (нуль для попереднього перегляду) та `Params` у `$e->args->parameters`. Використовуйте `$e->args->parameters->get('key', $default)` або доступ як до масиву. Приклад UserInfo використовує [`HasView`](./create-new.md#blade-templates).

```php
use Bugo\Compat\User;

// У класі плагіна UserInfo.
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

Налаштуйте редактор під час підготовки форми блока або сторінки. Дані форми доступні в `$e->args->object`. Плагін `Editor` оголошує типи через `getSupportedContentTypes()` і може перевіряти `object['type']` чи `object['options']['content']`. Серед відповідних редакторів переважає той, що підтримує найменше типів, за рівності — зареєстрований раніше. Якщо відповідного слухача з `servesContent()` немає, запускаються слухачі без цього методу. У прикладі показано, як EasyMarkdownEditor завантажує ресурси перед ініціалізацією редактора.

```php
use Bugo\Compat\Lang;
use LightPortal\Assets\ExternalCss;
use LightPortal\Assets\ExternalJs;

// У класі плагіна EasyMarkdownEditor.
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

Light Portal викликає цей хук із `PreCssOutput`, перш ніж SMF виведе посилання на таблиці стилів. Для попереднього завантаження додайте URL до спільного масиву `$e->args->styles`. Після виконання обробників портал виводить `<link rel="preload" as="style">` для кожного URL і активує посилання як таблицю стилів після завантаження. Приклад узято з LineAwesomeIcons.

```php
// У класі плагіна LineAwesomeIcons.
public function preloadStyles(Event $e): void
{
    $e->args->styles[] = 'https://cdn.jsdelivr.net/npm/line-awesome@1/dist/line-awesome/css/line-awesome.min.css';
}
```

Обробники також можуть виводити розмітку, як-от `<link>`, `<style>` або `<script>`, безпосередньо в секцію `<head>` сторінки.

### addLayerAbove

Хук працює для ввімкнених плагінів під час виведення верхньої частини шару `lp_custom`. Виведіть розмітку з `addLayerAbove(): void` або викличте шаблонізатор. AdsBlock обирає позицію за контекстом сторінки, розділу або теми.

### addLayerBelow

Хук працює для ввімкнених плагінів під час виведення нижньої частини шару `lp_custom`. За допомогою [`HasView`](./create-new.md#blade-templates) можна вивести типове подання.

```php
// У класі плагіна Dragula.
public function addLayerBelow(): void
{
    if (! $this->canDrag())
        return;

    echo $this->view();
}
```

## Робота з блоками

### prepareBlockParams

Запишіть типові значення параметрів блока в `$e->args->params`, як ArticleList. Тип доступний у `$e->args->type`. Викликається відповідний плагін і слухачі `BLOCK_OPTIONS`. Спільні параметри, як у HidingBlocks, задаються в `$e->args->baseParams`. Після об’єднання перевагу має `params`.

```php
// У класі плагіна ArticleList.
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

У плагіні блока задайте в `$e->args->params` PHP-фільтри для надісланих параметрів. Використовуйте відповідні ключі з [prepareBlockParams](#prepareblockparams). Плагін `BLOCK_OPTIONS` може зареєструвати фільтри спільних параметрів у `$e->args->baseParams`, де зберігаються вбудовані фільтри. Валідатор об’єднує обидва масиви, надає перевагу `params` і застосовує фільтри під час збереження й попереднього перегляду.

```php
// У класі плагіна ArticleList.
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

Перевірте відфільтровані `$e->args->data`, зокрема `data['options']`, під час збереження й попереднього перегляду. Хук працює для всіх блоків, тому перевірте тип або потрібні поля. Додайте ключ у `$e->args->errors` і за потреби повідомлення в `$e->args->errorMessages`. Інакше буде використано переклад `lp_post_error_<key>`.

```php
// У класі плагіна AdsBlock.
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

Додайте елементи керування за допомогою класів полів. Тип і значення параметрів доступні в `$e->args->type` та `$e->args->options`.

```php
use LightPortal\Enums\Tab;
use LightPortal\UI\Fields\CheckboxField;
use LightPortal\UI\Fields\RadioField;
use LightPortal\Utils\Str;

// У класі плагіна ArticleList.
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

Хук викликається після вставлення або оновлення запису блока й до збереження перекладів і параметрів. `$e->args->item` містить ID блока. Зміни в `$e->args->data` можуть вплинути на решту операцій запису. Репозиторій на цей момент уже зберіг основний запис блока.

### onBlockRemoving

Очистьте дані плагіна до видалення блоків. Список ID у `$e->args->items`. SimpleChat видаляє за ним повідомлення відповідних блоків.

```php
// У класі плагіна SimpleChat.
public function onBlockRemoving(Event $e): void
{
    $delete = $this->sql->delete('lp_simple_chat_messages')
        ->where(['block_id' => $e->args->items]);

    $this->sql->execute($delete);
}
```

## Робота з сторінками

### preparePageParams

Під час підготовки форми сторінки додайте типові значення до `$e->args->params`. Використовуйте власні ключі в спільному масиві, щоб інші плагіни сторінок також могли зареєструвати свої типові значення. Якщо значення залежать від типу вмісту сторінки, використовуйте `$e->args->type`.

```php
// У класі плагіна ExtendedMetaTags.
public function preparePageParams(Event $e): void
{
    $e->args->params['meta_robots'] = '';
    $e->args->params['meta_rating'] = '';
}
```

### validatePageParams

Зареєструйте PHP-фільтри за власними ключами у спільному масиві `$e->args->params`. Якщо фільтри залежать від поточного типу вмісту, прочитайте його з `$e->args->type`. Валідатор застосовує фільтри до надісланих параметрів під час збереження й попереднього перегляду.

```php
// У класі плагіна ExtendedMetaTags.
public function validatePageParams(Event $e): void
{
    $e->args->params['meta_robots'] = FILTER_DEFAULT;
    $e->args->params['meta_rating'] = FILTER_DEFAULT;
}
```

### findPageErrors

Перевірте `$e->args->data` під час збереження й попереднього перегляду. Можна перевірити пов’язані дані, наприклад файли в ImageUpload. Повідомляйте про помилки в `$e->args->errors` і `$e->args->errorMessages`, як у [findBlockErrors](#findblockerrors).

### preparePageFields

Додайте поля до форми та призначте їм `Tab`. Прочитайте тип і значення з `$e->args->type` і `$e->args->options`. Контекст сторінки можна використати для власної розмітки. ExtendedMetaTags додає `meta_robots` і `meta_rating` на вкладці SEO.

```php
use LightPortal\Enums\Tab;
use LightPortal\UI\Fields\VirtualSelectField;

// У класі плагіна ExtendedMetaTags.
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

Хук викликається після вставлення або оновлення запису сторінки й до збереження її перекладів, параметрів і тегів. `$e->args->item` містить ID сторінки вже при першому збереженні. `$e->args->data` можна змінити. ImageUpload використовує новий ID, щоб зберегти вкладення, і оновлює параметри сторінки. IndexNow через цей хук сповіщає пошукові системи про сторінки, що відповідають умовам.

### onCustomPageImport

Скоригуйте сторінки перед імпортом із бази під час міграції. Оновіть `$e->args->items` або передайте пов’язані параметри й коментарі через `$e->args->params` і `$e->args->comments`. Хук викликається під час імпорту сторінок із бази, тому перед обробкою даних окремої міграції перевірте активну піддію імпорту. TinyPortalMigration перевіряє `import_from_tp` і відновлює параметри та коментарі сторінок.

```php
// У класі плагіна TinyPortalMigration.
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

Видаліть дані плагіна до остаточного видалення сторінок. У `$e->args->items` містяться ID, які користувач має право видаляти. ImageUpload використовує їх для очищення вкладень.

```php
use Bugo\Compat\Attachment;
use Laminas\Db\Sql\Predicate\Expression;

// У класі плагіна ImageUpload.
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

Підготуйте дані сторінки для публічного показу або форми редагування в адмінцентрі. На момент виклику хука `PageRepository::prepareData()` уже заповнив `can_view` і `can_edit`. Для публічних запитів обробник сторінки перевіряє доступ після хука. Змініть `$e->args->data` або використайте ці дані для обробки запитів до конкретної сторінки. FavoritePages читає ID, щоб додати сторінку до обраного або вилучити її звідти. `$e->args->isAuthor` указує, чи написав поточний користувач цю сторінку.

```php
// У класі плагіна FavoritePages.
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

Виведіть розмітку всередині статті перед вмістом. Хук не має аргументів сторінки. Поточна сторінка доступна в `Utils::$context['lp_page']`.

### afterPageContent

Виведіть розмітку всередині статті одразу після вмісту. Хук не має аргументів сторінки. FavoritePages і Reactions обирають елементи керування за `Utils::$context['lp_page']`.

### commentProviders

Зареєструйте постачальника в `$e->args->providers` для параметра **Показувати коментарі сторінки**. Ключ — збережений ID, значення — підпис. ID може відрізнятися від назви плагіна. TelegramComments реєструє `telegram` і перевіряє цей ключ у [comments](#comments).

```php
// У класі плагіна TelegramComments.
public function commentProviders(Event $e): void
{
    $e->args->providers['telegram'] = 'Telegram';
}
```

### comments

Портал викликає цей хук на сторінках, де дозволено коментарі, коли ввімкнено систему коментарів. Зіставте вибране значення з ключем, зареєстрованим у [commentProviders](#commentproviders), і запишіть HTML вибраного постачальника в `$e->args->html`. Сторінка передає цей HTML до фрагмента шаблону коментарів для відображення. Якщо значення залишається `null`, сторінка обробляє коментарі через вбудований API. TelegramComments також перевіряє, чи налаштовано ID сайту, перш ніж передати розмітку віджета.

```php
use LightPortal\Utils\Setting;

// У класі плагіна TelegramComments.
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

Додайте розмітку кнопок до `$e->args->buttons`, коли вбудований API коментарів готує коментар для відповіді. Дані коментаря доступні в масиві `$e->args->comment` лише для читання. Клієнт отримує HTML у полі `extra_buttons` коментаря.

```php
use Bugo\Compat\User;
use Bugo\Compat\Utils;

// У класі плагіна Reactions.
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

## Робота з плагінами

### addSettings

Оголосіть поля в `$e->args->settings[$this->name]`. Екран плагінів завантажує всі встановлені плагіни, включно з вимкненими. Можна підготувати інтерфейс або сховище.

Наприклад, TelegramComments використовує `SettingsFactory` для полів тексту, цілого числа й кольору, прапорців і списків одиничного та множинного вибору.

```php
use LightPortal\Plugins\SettingsFactory;
use LightPortal\Utils\Str;

// У класі плагіна TelegramComments.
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

Скоригуйте відфільтровані налаштування плагіна, який зберігається. `$e->args->settings` — плаский масив надісланих ключів і значень, який портал зберігає після хука. Розділ плагінів викликає хук для встановлених плагінів. Перед зміною значень або виконанням інших дій перевірте `plugin_name` у запиті або налаштування, властиве лише вашому плагіну. DiceBear очищує свій кеш, а MainMenu формує додаткові налаштування із запиту.

```php
// У класі плагіна DiceBear.
public function saveSettings(Event $e): void
{
    if (isset($e->args->settings['replace_missing_avatars'])) {
        $this->cache()->flush();
    }
}
```

### prepareAssets

Зареєструйте файли, які завантажувач плагінів має опублікувати в типовій темі. Кожен слухач отримує свій `AssetBuilder` у `$e->args->builder`. `add()` і `addMultiple()` реєструють завантаження, `addBundled()` — файли з каталогу плагіна. Вбудовані копії оновлюються зі зміною дати або розміру. Шляхи типової теми — `scripts/light_portal/<plugin_name>`, `css/light_portal/<plugin_name>` і `images/light_portal/<plugin_name>` із назвою в snake_case.

ChessBoard реєструє скрипти, таблицю стилів і зображення. Завантажуйте підготовлені файли в потрібному хуку, як Chart через `Theme::loadJavaScriptFile()` у `prepareContent()`. Кореневі `style.css` і `script.js` опрацьовуються окремо для ввімкнених плагінів.

```php
// У класі плагіна ChessBoard.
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

## Робота з статтями

### frontModes

Реєструйте сервіс статей для режиму в `$e->args->modes` і контейнері. `FrontPage` викликає хук до отримання сервісу. Установіть `$e->args->currentMode` для запиту. У налаштуваннях список формується окремо з вбудованих режимів. Приклад із SiteList. BlogMode обирає режим лише для власної дії.

```php
use function LightPortal\app;

// У класі плагіна SiteList.
public function frontModes(Event $e): void
{
    $e->args->modes[$this->mode] = SiteArticle::class;

    app()->add(SiteArticle::class);

    $e->args->currentMode = $this->mode;
}
```

### frontLayouts

Підготуйте головну сторінку безпосередньо перед тим, як `FrontPage` відобразить вибраний макет. Обробники можуть замінити `$e->args->renderer`, змінити `$e->args->layout` або оновити `$e->args->params`. Вони також можуть змінити стан сторінки без використання події. MainMenu перед відображенням змінює підпис у ланцюжку навігації, а LatteLayouts і TwigLayouts вибирають шаблонізатор.

```php
// У класі плагіна LatteLayouts.
public function frontLayouts(Event $e): void
{
    if (! str_contains($e->args->layout, $this->extension))
        return;

    $e->args->renderer = new LatteRenderer();
}
```

### layoutExtensions

Зареєструйте розширення макетів у `portal_layouts`. Шаблонізатор підключіть через [frontLayouts](#frontlayouts). LatteLayouts використовує `$this->extension` зі значенням `'.latte'` в обох хуках.

```php
// У класі плагіна LatteLayouts.
public function layoutExtensions(Event $e): void
{
    $e->args->extensions[] = $this->extension;
}
```

### frontAssets

Підготуйте ресурси головної сторінки й деталі карток після того, як `FrontPage::prepareArticles()` заповнить `Utils::$context['lp_frontpage_articles']`. Хук не отримує аргументів зі статтями. Використовуйте контекст, щоб оновити підготовлені картки або завантажити ресурси сторінки. Наприклад, Dragula завантажує Datastar для перетягування карток.

```php
use LightPortal\Assets\ExternalJs;

// У класі плагіна Dragula.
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

Запишіть змінену картку назад у `Utils::$context['lp_frontpage_articles'][$id]`. Disqus завантажує ресурси й оновлює картки. FacebookComments додає розмітку лічильника коментарів, а TopicRatingBar виводить оцінки з даних статті. Стандартна нижня частина картки показує HTML, доданий до `['replies']['after']`, якщо ввімкнено показ подробиць про перегляди та коментарі.

### frontTopics

Змініть запит карток тем через `$e->args->columns`, `joins`, `params`, `wheres` і `orders`. Додавайте з’єднання функціями, які отримують об’єкт вибірки. З’єднання та фільтри застосовуються і до вибірки, і до підрахунку. Псевдонім тем — `t`. TopicRatingBar додає з’єднання й читає рядок у [frontTopicsRow](#fronttopicsrow).

```php
use Laminas\Db\Sql\Select;

// У класі плагіна TopicRatingBar.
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

Скоригуйте картку теми, перш ніж портал додасть її до списку статей. `$e->args->articles` містить лише поточну картку під ключем `id_topic`, а `$e->args->row` — вихідний рядок. Редагуйте картку за її наявним ключем. Для роботи з усім списком використовуйте [frontAssets](#frontassets).

```php
// У класі плагіна TopicRatingBar.
public function frontTopicsRow(Event $e): void
{
    $e->args->articles[$e->args->row['id_topic']]['rating'] = empty($e->args->row['total_votes'])
        ? 0 : (number_format($e->args->row['total_value'] / $e->args->row['total_votes']));
}
```

### frontPages

Налаштуйте запит для карток сторінок. Подія надає ті самі масиви запиту, що й [frontTopics](#fronttopics). Для таблиці сторінок порталу використовуйте псевдонім `p`.

### frontPagesRow

Скоригуйте картку сторінки, перш ніж портал додасть її до списку статей. Як і в [frontTopicsRow](#fronttopicsrow), подія надає одну картку під її наявним ключем `page_id` та вихідний рядок у `$e->args->row`.

### frontBoards

Налаштуйте запит для карток розділів форуму. Подія надає ті самі масиви запиту, що й [frontTopics](#fronttopics). Для таблиці розділів форуму використовуйте псевдонім `b`.

```php
// У класі плагіна FaBoardIcons.
public function frontBoards(Event $e): void
{
    if (! $this->isBaseModInstalled())
        return;

    $e->args->columns[] = 'b.fabi_icon, b.fabi_color';
}
```

### frontBoardsRow

Скоригуйте картку розділу форуму, перш ніж портал додасть її до списку статей. Як і в [frontTopicsRow](#fronttopicsrow), подія надає одну картку під її наявним ключем `id_board` та вихідний рядок у `$e->args->row`. FaBoardIcons використовує в цьому хуку дані, які вибирає у [frontBoards](#frontboards).

```php
use Bugo\Compat\Config;
use LightPortal\Utils\Str;

// У класі плагіна FaBoardIcons.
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

## Робота з іконками

### prepareIconList

Налаштуйте список у меню вибору іконок до фільтрування за пошуковим запитом. Додайте іконки до `$e->args->icons` або замініть список. Можна також змінити `$e->args->template` — шаблон `sprintf()` для відображення кожного варіанта. Приклад узято з LineAwesomeIcons, який кешує власний список у `getIconList()`.

```php
// У класі плагіна LineAwesomeIcons.
public function prepareIconList(Event $e): void
{
    $laIcons = $this->cache()->remember('all_la_icons', $this->getIconList(...), 30 * 24 * 60 * 60);

    $e->args->icons = array_merge($e->args->icons, $laIcons);
}
```

### prepareIconTemplate

Змініть розмітку `Icon::parse()` для непорожньої іконки. Значення в `$e->args->icon`, розмітка в `$e->args->template`. Для `Icon::get()` і `Icon::all()` використовуйте [changeIconSet](#changeiconset).

### changeIconSet

Зіставте ключі іконок із класами CSS у `$e->args->set` до їх виведення. Отримуйте розмітку через `Icon::get()` або `Icon::all()` з `LightPortal\Utils\Icon`.

```php
// У класі плагіна Events.
public function changeIconSet(Event $e): void
{
    $e->args->set['cake']  = 'fas fa-cake-candles';
    $e->args->set['event'] = 'fas fa-calendar-days';
}
```

## Налаштування порталу

### extendBasicConfig

Додайте визначення налаштувань SMF до `$e->args->configVars` перед показом або збереженням форми основних налаштувань. Використайте `tab`, щоб розмістити поле на одній із вкладок форми. BlogMode використовує цей хук, щоб додати право публікації на вкладці дозволів.

```php
use Bugo\Compat\Lang;
use LightPortal\Areas\Configs\BasicConfig;

// У класі плагіна BlogMode.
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

Оголосіть розділи й підрозділи Light Portal в адмінцентрі. `$e->args->areas` містить визначення пунктів меню порталу. Для нового підрозділу використайте той самий ключ тут і в хуку розділу, який реєструє обробник для запитаного значення `sa`. У прикладах імпорту нижче використано `import_from_ep`.

```php
use Bugo\Compat\User;
use LightPortal\Utils\Icon;

// У класі плагіна EhPortalMigration.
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

Підготуйте розділ блоків до виклику вибраної піддії. Додайте обробник у `$e->args->areas` для нової піддії або підготуйте розмітку для наявного розділу. AdsBlock додає приховану форму в `Utils::$context['insert_after_template']` без реєстрації піддії. Приклад нижче реєструє обробник імпорту з EhPortal.

```php
use LightPortal\Database\PortalSqlInterface;
use LightPortal\Utils\ErrorHandlerInterface;

use function LightPortal\app;

// У класі плагіна EhPortalMigration.
public function extendBlockAreas(Event $e): void
{
    app()->add(BlockImport::class)
        ->addArguments([PortalSqlInterface::class, ErrorHandlerInterface::class]);

    $e->args->areas[self::AREA] = [app(BlockImport::class), 'main'];
}
```

### extendPageAreas

Зареєструйте обробник підрозділу сторінок.

```php
use LightPortal\Database\PortalSqlInterface;
use LightPortal\Utils\ErrorHandlerInterface;

use function LightPortal\app;

// У класі плагіна EhPortalMigration.
public function extendPageAreas(Event $e): void
{
    app()->add(PageImport::class)
        ->addArguments([PortalSqlInterface::class, ErrorHandlerInterface::class]);

    $e->args->areas[self::AREA] = [app(PageImport::class), 'main'];
}
```

### extendCategoryAreas

Зареєструйте обробник підрозділу категорій.

```php
use LightPortal\Database\PortalSqlInterface;
use LightPortal\Utils\ErrorHandlerInterface;

use function LightPortal\app;

// У класі плагіна EhPortalMigration.
public function extendCategoryAreas(Event $e): void
{
    app()->add(CategoryImport::class)
        ->addArguments([PortalSqlInterface::class, ErrorHandlerInterface::class]);

    $e->args->areas[self::AREA] = [app(CategoryImport::class), 'main'];
}
```

### extendTagAreas

Зареєструйте обробники підрозділів тегів у `$e->args->areas`. Щоб показати їх у меню, використайте [extendAdminAreas](#extendadminareas).

### extendPluginAreas

Додайте обробник у `$e->args->areas` до виконання піддії контролером плагінів. PluginMaker реєструє обробник пункту `add` із [extendAdminAreas](#extendadminareas).

```php
use LightPortal\Events\EventDispatcherInterface;

use function LightPortal\app;

// У класі плагіна PluginMaker.
public function extendPluginAreas(Event $e): void
{
    app()->add(Handler::class)->addArgument(EventDispatcherInterface::class);

    $e->args->areas['add'] = [app(Handler::class), 'add'];
}
```

## Додатково

### credits

Зазначте автора компонента, який використовує ваш плагін, на сторінці авторства порталу. Збережіть запис у `$e->args->links` під ключем з іменем плагіна.

```php
use LightPortal\Enums\License;
use LightPortal\Plugins\CreditsFactory;

// У класі плагіна BootstrapIcons.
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

Доповніть пошук вкладень SMF для завантаження з порталу. Результат `$e->args->attachRequest` передається за посиланням. Зберігайте результат SMF чи іншого обробника і додавайте результат лише для вкладень свого плагіна.

```php
public function downloadRequest(Event $e): void
{
    if ($e->args->attachRequest['id'] === (int) $this->request()->get('attach')) {
        // Обробіть вкладення.
    }
}
```
