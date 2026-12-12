---
description: List of all available portal hooks
order: 4
---

# Portal hooks

Implement a method with the hook's name in your plugin class. Declare a `LightPortal\Plugins\Event` parameter when you need the inputs or outputs in `$e->args`. The caller uses changes to event outputs, markup emitted by output hooks, or side effects such as registering assets. Hook methods return `void`.

The examples come from plugins included with Light Portal. Comments with `...` mark omitted lines.

## Basic hooks

### init

Initialize the plugin after Light Portal has loaded the theme context. Use `applyHook()` to register SMF integration hooks. Plugins also use this point to load assets and prepare request-specific context.

```php
use Bugo\Compat\User;
use LightPortal\Enums\ForumHook;

// Inside the BlogMode plugin class.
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

Register a content type in `$e->args->types` by mapping the plugin's snake-case name to a display label. The page creation menu uses this list, and the block editor enables its content field by default for types in the list. The block picker lists enabled plugins with a `title` in their translation catalogs. A block plugin can also enable the content field by setting `content` through [prepareBlockParams](#prepareblockparams).

For example, the Markdown plugin registers the type `markdown` with the label `Markdown`.

```php
// Inside the Markdown plugin class.
public function contentTypes(Event $e): void
{
    $e->args->types[$this->name] = 'Markdown';
}
```

### parseContent

Process a page or block content string according to its type. Read the type from `$e->args->type` and write the result back to `$e->args->content`. `Content::parse()` returns the resulting string, which can be plain text or markup. Handlers can render a custom format, transform the text, or delegate to a built-in parser. Markdown renders its own format. AdsBlock reuses the built-in HTML decoder.

`Content::parse()` handles BBCode, HTML, and PHP directly. For other types, the dispatcher calls handlers whose plugin's snake-case name matches the type, along with any `BLOCK_OPTIONS` listeners for this hook. A block plugin can handle its own type independently of the page formats registered through [contentTypes](#contenttypes).

The portal also processes content for page and block previews, article cards, search excerpts, and image extraction. The hook can therefore run more than once for the same content during a request.

```php
use LightPortal\Utils\Content;

// Inside the AdsBlock plugin class.
public function parseContent(Event $e): void
{
    $e->args->content = Content::parse($e->args->content, 'html');
}
```

### prepareContent

Generate output for a block when its content field is empty, both on display and in previews. `Content::prepare()` captures what the hook echoes. The event supplies the block `id`, `type`, `cacheTime`, and a `Params` object in `$e->args->parameters`. In previews, `cacheTime` is zero. Read options with `$e->args->parameters->get('key', $default)` or array access. The example follows UserInfo and uses [`HasView`](./create-new.md#blade-templates).

```php
use Bugo\Compat\User;

// Inside the UserInfo plugin class.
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

Set up the editor while the portal prepares a block or page form. The form data is available in `$e->args->object`. An `Editor` plugin declares supported types through `getSupportedContentTypes()` and can match either `object['type']` or `object['options']['content']`. The dispatcher picks the matching editor with the fewest supported types. Registration order breaks ties. If no listener with `servesContent()` matches, the dispatcher calls the listeners that omit that method. This excerpt shows how EasyMarkdownEditor loads its assets before initializing the editor.

```php
use Bugo\Compat\Lang;
use LightPortal\Assets\ExternalCss;
use LightPortal\Assets\ExternalJs;

// Inside the EasyMarkdownEditor plugin class.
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

Light Portal dispatches this hook from `PreCssOutput` before SMF outputs its stylesheet links. Append stylesheet URLs to the shared `$e->args->styles` array to preload them. After the handlers run, the portal emits a `<link rel="preload" as="style">` for each URL and switches it to a stylesheet on load. This example follows LineAwesomeIcons.

```php
// Inside the LineAwesomeIcons plugin class.
public function preloadStyles(Event $e): void
{
    $e->args->styles[] = 'https://cdn.jsdelivr.net/npm/line-awesome@1/dist/line-awesome/css/line-awesome.min.css';
}
```

Handlers can also echo markup such as `<link>`, `<style>`, or `<script>` tags directly into the page head.

### addLayerAbove

Output markup when the top half of the `lp_custom` template layer renders. Light Portal runs this hook for enabled plugins. Implement `addLayerAbove(): void` and echo the markup or call a renderer directly. AdsBlock uses the current page, board, or topic context to render the matching ad placement.

### addLayerBelow

Output markup when the bottom half of the `lp_custom` template layer renders. Light Portal runs this hook for enabled plugins. A plugin using [`HasView`](./create-new.md#blade-templates) can echo its default view here.

```php
// Inside the Dragula plugin class.
public function addLayerBelow(): void
{
    if (! $this->canDrag())
        return;

    echo $this->view();
}
```

## Work with blocks

### prepareBlockParams

In a block plugin, assign the block's option defaults to `$e->args->params`, as ArticleList does. The event also supplies the block type in `$e->args->type`. The dispatcher calls the matching block plugin and any `BLOCK_OPTIONS` listeners. Plugins that add shared options, such as HidingBlocks, write their defaults to `$e->args->baseParams`. The area merges the two arrays, with `params` taking precedence.

```php
// Inside the ArticleList plugin class.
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

In a block plugin, assign the PHP filters for its submitted options to `$e->args->params`. Use the corresponding keys from [prepareBlockParams](#prepareblockparams). A `BLOCK_OPTIONS` plugin can register filters for shared options in `$e->args->baseParams`, where the validator keeps its built-in option filters. The validator merges both arrays, with `params` taking precedence, and applies the filters on save and preview requests.

```php
// Inside the ArticleList plugin class.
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

Validate filtered block data from `$e->args->data`, including custom options in `data['options']`, on save and preview requests. This hook runs for every block type, so check the type or relevant fields before applying plugin-specific rules. Add an error key to `$e->args->errors`. You can supply a message for that key in `$e->args->errorMessages`. The validator otherwise reads the `lp_post_error_<key>` translation.

```php
// Inside the AdsBlock plugin class.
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

Add controls to the block form with the field classes. Read the current block type and option values from `$e->args->type` and `$e->args->options`.

```php
use LightPortal\Enums\Tab;
use LightPortal\UI\Fields\CheckboxField;
use LightPortal\UI\Fields\RadioField;
use LightPortal\Utils\Str;

// Inside the ArticleList plugin class.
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

Run after the block row is inserted or updated and before its translations and options are saved. `$e->args->item` is the block ID. Changes to `$e->args->data` can affect those remaining writes. The repository has already written the base block row at this point.

### onBlockRemoving

Clean up plugin data before blocks are deleted. The list of block IDs is available in `$e->args->items`. For example, SimpleChat deletes messages stored against those IDs.

```php
// Inside the SimpleChat plugin class.
public function onBlockRemoving(Event $e): void
{
    $delete = $this->sql->delete('lp_simple_chat_messages')
        ->where(['block_id' => $e->args->items]);

    $this->sql->execute($delete);
}
```

## Work with pages

### preparePageParams

Add default page options to `$e->args->params` when the page form is prepared. Set your keys in the shared array so other page plugins can register their defaults as well. Use `$e->args->type` if the defaults depend on the page's content type.

```php
// Inside the ExtendedMetaTags plugin class.
public function preparePageParams(Event $e): void
{
    $e->args->params['meta_robots'] = '';
    $e->args->params['meta_rating'] = '';
}
```

### validatePageParams

Register PHP filters for your own keys in the shared `$e->args->params` array. Read the current content type from `$e->args->type` if the filters depend on it. The validator applies the filters to submitted options on save and preview requests.

```php
// Inside the ExtendedMetaTags plugin class.
public function validatePageParams(Event $e): void
{
    $e->args->params['meta_robots'] = FILTER_DEFAULT;
    $e->args->params['meta_rating'] = FILTER_DEFAULT;
}
```

### findPageErrors

Validate filtered page data from `$e->args->data` on save and preview requests. You can also validate related inputs such as file uploads, as ImageUpload does. Report errors using `$e->args->errors` and `$e->args->errorMessages`, as in [findBlockErrors](#findblockerrors).

### preparePageFields

Add controls to the page form with the field classes and assign them to a `Tab`. Read the page's content type and option values from `$e->args->type` and `$e->args->options`. A handler can also use the page context to render custom field markup. For example, ExtendedMetaTags adds the `meta_robots` and `meta_rating` fields to the SEO tab.

```php
use LightPortal\Enums\Tab;
use LightPortal\UI\Fields\VirtualSelectField;

// Inside the ExtendedMetaTags plugin class.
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

Run after the page row is inserted or updated and before its translations, options, and tags are saved. `$e->args->item` is the page ID, including on the first save. `$e->args->data` is mutable. ImageUpload uses the new ID to save attachments and updates the page options. IndexNow uses the hook to notify search engines about eligible pages.

### onCustomPageImport

Adjust pages before a database migration imports them. Update `$e->args->items` or supply related options and comments through `$e->args->params` and `$e->args->comments`. The hook runs for database page imports, so check the active import subaction before processing data specific to one migration. TinyPortalMigration checks its subaction, `import_from_tp`, and restores page options and comments.

```php
// Inside the TinyPortalMigration plugin class.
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

Clean up plugin data before pages are permanently deleted. `$e->args->items` contains the IDs the current user is allowed to delete. ImageUpload uses these IDs to find and remove related attachments.

```php
use Bugo\Compat\Attachment;
use Laminas\Db\Sql\Predicate\Expression;

// Inside the ImageUpload plugin class.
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

Prepare page data for public display or the admin edit form. `PageRepository::prepareData()` has already populated `can_view` and `can_edit` when the hook runs. On public requests the page action checks access after this hook. Adjust `$e->args->data` or use it to handle page-specific requests. FavoritePages reads the page ID to toggle a favorite. `$e->args->isAuthor` indicates whether the current user wrote the page.

```php
// Inside the FavoritePages plugin class.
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

Echo markup inside the page's article before the page body. The hook receives no page arguments. The template's current page is available in `Utils::$context['lp_page']`.

### afterPageContent

Echo markup inside the page's article, immediately after the page body. The hook receives no page arguments. FavoritePages and Reactions use `Utils::$context['lp_page']` to decide which controls to render.

### commentProviders

Register a provider in `$e->args->providers` when the portal builds **Show page comments** in the settings. The key is the saved provider identifier and the value is the label shown to the administrator. The identifier can differ from the plugin name. For example, TelegramComments registers `telegram` and checks that same identifier in its `comments` handler.

```php
// Inside the TelegramComments plugin class.
public function commentProviders(Event $e): void
{
    $e->args->providers['telegram'] = 'Telegram';
}
```

### comments

The portal runs this hook on pages that allow comments when a comment system is enabled. Compare the selected value with the key you registered in `commentProviders`, then assign the selected provider's HTML to `$e->args->html`. The page passes that HTML to the comments partial for rendering. If the value stays `null`, the page continues to its built-in comments API handling. TelegramComments also checks that the site ID is configured before supplying the widget markup.

```php
use LightPortal\Utils\Setting;

// Inside the TelegramComments plugin class.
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

Append rendered buttons to `$e->args->buttons` when the integrated comments API prepares a comment for its response. The comment data is available in the read-only `$e->args->comment` array. The HTML is returned to the client in the comment's `extra_buttons` field.

```php
use Bugo\Compat\User;
use Bugo\Compat\Utils;

// Inside the Reactions plugin class.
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

## Work with plugins

### addSettings

Declare the fields shown in the plugin's settings form under `$e->args->settings[$this->name]`. The Plugins screen loads installed plugins for this dispatch, including disabled plugins. A handler can also prepare its settings UI or initialize storage.

For example, TelegramComments uses `SettingsFactory` to define text, integer, color, checkbox, select, and multiselect fields.

```php
use LightPortal\Plugins\SettingsFactory;
use LightPortal\Utils\Str;

// Inside the TelegramComments plugin class.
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

Adjust the filtered settings for the plugin being saved. `$e->args->settings` is a flat array of submitted keys and values that the portal saves after the hook. The Plugins screen dispatches to the installed plugins, so check the request's `plugin_name` or a setting unique to your plugin before changing values or running side effects. DiceBear uses this hook to clear its cache, and MainMenu builds additional settings from the request.

```php
// Inside the DiceBear plugin class.
public function saveSettings(Event $e): void
{
    if (isset($e->args->settings['replace_missing_avatars'])) {
        $this->cache()->flush();
    }
}
```

### prepareAssets

Register files for the plugin loader to publish into the default theme. The loader calls each listener with its own `AssetBuilder` in `$e->args->builder`. Use `add()` or `addMultiple()` for downloads and `addBundled()` for files shipped inside the plugin folder. The loader refreshes bundled files when their modification time or size changes. Files are saved under `scripts/light_portal/<plugin_name>`, `css/light_portal/<plugin_name>`, or `images/light_portal/<plugin_name>` in the theme, using the plugin's snake-case name.

ChessBoard registers scripts, a stylesheet, and images. Load prepared files from the hook that needs them. Chart calls `Theme::loadJavaScriptFile()` from `prepareContent()` when rendering a chart. Root-level `style.css` and `script.js` are bundled separately for enabled plugins.

```php
// Inside the ChessBoard plugin class.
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

## Work with articles

### frontModes

Register the article service for a custom mode in `$e->args->modes` and make it available through the service container. `FrontPage` dispatches the hook before resolving the article service. Set `$e->args->currentMode` to use that service for the request. The settings selector builds its list separately from the built-in modes. This example follows SiteList. BlogMode uses the same hook to select its mode only for its blog action.

```php
use function LightPortal\app;

// Inside the SiteList plugin class.
public function frontModes(Event $e): void
{
    $e->args->modes[$this->mode] = SiteArticle::class;

    app()->add(SiteArticle::class);

    $e->args->currentMode = $this->mode;
}
```

### frontLayouts

Prepare the front page just before `FrontPage` renders the selected layout. Handlers can replace `$e->args->renderer`, change `$e->args->layout`, or update `$e->args->params`. They can also update page state without using the event. MainMenu uses this hook to change the breadcrumb label before rendering, while LatteLayouts and TwigLayouts choose a renderer.

```php
// Inside the LatteLayouts plugin class.
public function frontLayouts(Event $e): void
{
    if (! str_contains($e->args->layout, $this->extension))
        return;

    $e->args->renderer = new LatteRenderer();
}
```

### layoutExtensions

Register filename extensions for layouts in the `portal_layouts` directory. Pair this hook with [frontLayouts](#frontlayouts) when adding a renderer for a new format. LatteLayouts defines `$this->extension` as `'.latte'` and uses it in both hooks.

```php
// Inside the LatteLayouts plugin class.
public function layoutExtensions(Event $e): void
{
    $e->args->extensions[] = $this->extension;
}
```

### frontAssets

Prepare front page assets and card details after `FrontPage::prepareArticles()` has populated `Utils::$context['lp_frontpage_articles']`. This hook has no article arguments. Use the context to update the prepared cards, or load assets for the page. For example, Dragula loads Datastar to support dragging cards.

```php
use LightPortal\Assets\ExternalJs;

// Inside the Dragula plugin class.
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

To change a card at this stage, write back to `Utils::$context['lp_frontpage_articles'][$id]`. Disqus loads assets and updates cards. FacebookComments adds comment-count markup, and TopicRatingBar adds ratings already present in the article data. The standard card footer displays HTML appended to `['replies']['after']` when view and comment details are enabled.

### frontTopics

Customize the query for topic cards. The event exposes `$e->args->columns`, `joins`, `params`, `wheres`, and `orders`. Add joins as callables that receive the select object. Joins and filters apply to both the card query and the total count. Use the `t` alias for the topics table. TopicRatingBar adds a join here and reads the resulting row in `frontTopicsRow`.

```php
use Laminas\Db\Sql\Select;

// Inside the TopicRatingBar plugin class.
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

Adjust a topic card before the portal adds it to the article list. `$e->args->articles` contains the current card alone, keyed by `id_topic`, and `$e->args->row` contains the source row. Edit the card under its existing key. To work with the full list, use [frontAssets](#frontassets).

```php
// Inside the TopicRatingBar plugin class.
public function frontTopicsRow(Event $e): void
{
    $e->args->articles[$e->args->row['id_topic']]['rating'] = empty($e->args->row['total_votes'])
        ? 0 : (number_format($e->args->row['total_value'] / $e->args->row['total_votes']));
}
```

### frontPages

Customize the query for page cards. The event exposes the same query arrays as [frontTopics](#fronttopics). Use the `p` alias for the portal pages table.

### frontPagesRow

Adjust a page card before the portal adds it to the article list. As with [frontTopicsRow](#fronttopicsrow), the event exposes one card under its existing key, `page_id`, and the source row in `$e->args->row`.

### frontBoards

Customize the query for board cards. The event exposes the same query arrays as [frontTopics](#fronttopics). Use the `b` alias for the boards table.

```php
// Inside the FaBoardIcons plugin class.
public function frontBoards(Event $e): void
{
    if (! $this->isBaseModInstalled())
        return;

    $e->args->columns[] = 'b.fabi_icon, b.fabi_color';
}
```

### frontBoardsRow

Adjust a board card before the portal adds it to the article list. As with [frontTopicsRow](#fronttopicsrow), the event exposes one card under its existing key, `id_board`, and the source row in `$e->args->row`. FaBoardIcons uses this hook with data it selects in `frontBoards`.

```php
use Bugo\Compat\Config;
use LightPortal\Utils\Str;

// Inside the FaBoardIcons plugin class.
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

## Work with icons

### prepareIconList

Customize the icon picker's list before it filters icons by the search term. Append icons to `$e->args->icons` or replace the list. You can also change `$e->args->template`, the `sprintf()` template used to render each option. This example follows LineAwesomeIcons, which caches its own list in `getIconList()`.

```php
// Inside the LineAwesomeIcons plugin class.
public function prepareIconList(Event $e): void
{
    $laIcons = $this->cache()->remember('all_la_icons', $this->getIconList(...), 30 * 24 * 60 * 60);

    $e->args->icons = array_merge($e->args->icons, $laIcons);
}
```

### prepareIconTemplate

Adjust the markup generated by `Icon::parse()` for a non-empty icon value. Read the requested icon from `$e->args->icon` and update its markup through `$e->args->template`. Use [changeIconSet](#changeiconset) to change the icons returned by `Icon::get()` or `Icon::all()`.

### changeIconSet

Map interface icon keys to CSS classes in `$e->args->set` before the portal renders the icons. Retrieve the rendered markup with `Icon::get()` or `Icon::all()` from `LightPortal\Utils\Icon`.

```php
// Inside the Events plugin class.
public function changeIconSet(Event $e): void
{
    $e->args->set['cake']  = 'fas fa-cake-candles';
    $e->args->set['event'] = 'fas fa-calendar-days';
}
```

## Portal settings

### extendBasicConfig

Add SMF setting definitions to `$e->args->configVars` before the Basic Settings form is rendered or saved. Use `tab` to place a field on one of the form's tabs. BlogMode uses this hook to add a posting permission on the permissions tab.

```php
use Bugo\Compat\Lang;
use LightPortal\Areas\Configs\BasicConfig;

// Inside the BlogMode plugin class.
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

Declare sections and subsections under Light Portal in the Administration Center. `$e->args->areas` contains the portal's menu definitions. For a new subsection, use the same key here and in the area hook that registers the callable for the requested `sa` value. The import examples below use `import_from_ep`.

```php
use Bugo\Compat\User;
use LightPortal\Utils\Icon;

// Inside the EhPortalMigration plugin class.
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

Prepare the Blocks area before it calls the selected subaction. Add a callable to `$e->args->areas` to handle a new subaction, or prepare markup for the existing area. AdsBlock uses this hook to append its hidden form to `Utils::$context['insert_after_template']` without registering a subaction. The example below registers the EhPortal import handler.

```php
use LightPortal\Database\PortalSqlInterface;
use LightPortal\Utils\ErrorHandlerInterface;

use function LightPortal\app;

// Inside the EhPortalMigration plugin class.
public function extendBlockAreas(Event $e): void
{
    app()->add(BlockImport::class)
        ->addArguments([PortalSqlInterface::class, ErrorHandlerInterface::class]);

    $e->args->areas[self::AREA] = [app(BlockImport::class), 'main'];
}
```

### extendPageAreas

Register a handler for a subsection of the Pages area.

```php
use LightPortal\Database\PortalSqlInterface;
use LightPortal\Utils\ErrorHandlerInterface;

use function LightPortal\app;

// Inside the EhPortalMigration plugin class.
public function extendPageAreas(Event $e): void
{
    app()->add(PageImport::class)
        ->addArguments([PortalSqlInterface::class, ErrorHandlerInterface::class]);

    $e->args->areas[self::AREA] = [app(PageImport::class), 'main'];
}
```

### extendCategoryAreas

Register a handler for a subsection of the Categories area.

```php
use LightPortal\Database\PortalSqlInterface;
use LightPortal\Utils\ErrorHandlerInterface;

use function LightPortal\app;

// Inside the EhPortalMigration plugin class.
public function extendCategoryAreas(Event $e): void
{
    app()->add(CategoryImport::class)
        ->addArguments([PortalSqlInterface::class, ErrorHandlerInterface::class]);

    $e->args->areas[self::AREA] = [app(CategoryImport::class), 'main'];
}
```

### extendTagAreas

Register callables for new Tags subsections in `$e->args->areas`. Use [extendAdminAreas](#extendadminareas) to make those subsections visible in the menu.

### extendPluginAreas

Register a callable in `$e->args->areas` for a subaction of the Plugins area. This hook runs before the Plugins controller calls the selected subaction. PluginMaker uses it to supply a handler for the `add` entry it declares in [extendAdminAreas](#extendadminareas).

```php
use LightPortal\Events\EventDispatcherInterface;

use function LightPortal\app;

// Inside the PluginMaker plugin class.
public function extendPluginAreas(Event $e): void
{
    app()->add(Handler::class)->addArgument(EventDispatcherInterface::class);

    $e->args->areas['add'] = [app(Handler::class), 'add'];
}
```

## Miscellaneous

### credits

Add attribution for a component used by your plugin to the portal credits page. Store the entry in `$e->args->links`, keyed by plugin name.

```php
use LightPortal\Enums\License;
use LightPortal\Plugins\CreditsFactory;

// Inside the BootstrapIcons plugin class.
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

Extend SMF's attachment lookup for a portal download. `$e->args->attachRequest` is the lookup result passed by reference. Leave a result supplied by SMF or another handler in place and supply a result only for an attachment your plugin handles.

```php
public function downloadRequest(Event $e): void
{
    if ($e->args->attachRequest['id'] === (int) $this->request()->get('attach')) {
        // Some handling
    }
}
```
