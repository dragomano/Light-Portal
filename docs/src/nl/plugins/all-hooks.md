---
description: Lijst van alle beschikbare portaalhaken
order: 4
---

# Portalhooks

Maak in de pluginklasse een methode met dezelfde naam als de hook. Gebruik een parameter `LightPortal\Plugins\Event` voor `$e->args`. Het portal verwerkt de gewijzigde gegevens, uitgevoerde HTML of acties zoals de registratie van bestanden. Hookmethoden retourneren `void`.

De voorbeelden komen uit meegeleverde plugins. `...` geeft weggelaten regels aan.

## Basis haken

### init

Initialiseer de plugin na het laden van de themacontext. Registreer SMF-hooks met `applyHook()` en laad zo nodig bestanden en aanvraagcontext.

```php
use Bugo\Compat\User;
use LightPortal\Enums\ForumHook;

// In de klasse van de plugin BlogMode.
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

Koppel in `$e->args->types` de pluginnaam in snake_case aan een label. Het menu voor het aanmaken van pagina’s gebruikt deze lijst. De blokeditor schakelt het inhoudsveld standaard in voor de typen op de lijst. De blokkeuze toont actieve plugins met een vertaling `title`. Een blok kan `content` ook instellen via [prepareBlockParams](#prepareblockparams).

De Markdown-plugin registreert bijvoorbeeld het type `markdown` met het label `Markdown`.

```php
// In de klasse van de plugin Markdown.
public function contentTypes(Event $e): void
{
    $e->args->types[$this->name] = 'Markdown';
}
```

### parseContent

Verwerk de inhoud van een pagina of blok op basis van het type. Lees het type uit `$e->args->type` en schrijf het resultaat naar `$e->args->content`. `Content::parse()` geeft de resulterende tekenreeks terug als platte tekst of opmaak. Handlers kunnen een eigen indeling weergeven, tekst omzetten of een ingebouwde parser aanroepen. Markdown verwerkt zijn eigen indeling. AdsBlock gebruikt de ingebouwde HTML-decoder.

`Content::parse()` verwerkt BBCode, HTML en PHP rechtstreeks. Voor andere typen roept de dispatcher de handlers aan waarvan de pluginnaam in snake_case overeenkomt met het type, samen met de `BLOCK_OPTIONS`-listeners voor deze hook. Een blokplugin kan zijn eigen type verwerken, onafhankelijk van de pagina-indelingen die via [contentTypes](#contenttypes) zijn geregistreerd.

Het portaal verwerkt inhoud ook voor voorvertoningen van pagina’s en blokken, artikelkaarten, zoekfragmenten en het ophalen van afbeeldingen. De hook kan daarom tijdens één verzoek meerdere keren voor dezelfde inhoud worden uitgevoerd.

```php
use LightPortal\Utils\Content;

// In de klasse van de plugin AdsBlock.
public function parseContent(Event $e): void
{
    $e->args->content = Content::parse($e->args->content, 'html');
}
```

### prepareContent

Voer de blokinhoud uit als het inhoudsveld leeg is. `Content::prepare()` vangt ook de voorvertoning op. Het event bevat `id`, `type`, `cacheTime` (nul in een voorvertoning) en `Params` in `$e->args->parameters`. Gebruik `$e->args->parameters->get('key', $default)` of arraytoegang. UserInfo gebruikt [`HasView`](./create-new.md#blade-templates).

```php
use Bugo\Compat\User;

// In de klasse van de plugin UserInfo.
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

Stel de editor in terwijl het portaal het formulier voor een blok of pagina voorbereidt. De formuliergegevens staan in `$e->args->object`. `Editor`-plugins declareren typen via `getSupportedContentTypes()` en kunnen `object['type']` of `object['options']['content']` controleren. De passende editor met de minste typen wint, bij gelijke stand de eerst geregistreerde. Zonder passende `servesContent()` worden listeners zonder die methode aangeroepen. Het voorbeeld laat zien hoe EasyMarkdownEditor zijn bestanden laadt voordat het de editor initialiseert.

```php
use Bugo\Compat\Lang;
use LightPortal\Assets\ExternalCss;
use LightPortal\Assets\ExternalJs;

// In de klasse van de plugin EasyMarkdownEditor.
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

Light Portal roept deze hook aan vanuit `PreCssOutput` voordat SMF de links naar zijn stylesheets uitvoert. Voeg de URL’s toe aan de gedeelde array `$e->args->styles` om ze vooraf te laden. Na uitvoering van de handlers voert het portaal voor elke URL een `<link rel="preload" as="style">` uit en activeert het de link als stylesheet zodra die is geladen. Het voorbeeld komt uit LineAwesomeIcons.

```php
// In de klasse van de plugin LineAwesomeIcons.
public function preloadStyles(Event $e): void
{
    $e->args->styles[] = 'https://cdn.jsdelivr.net/npm/line-awesome@1/dist/line-awesome/css/line-awesome.min.css';
}
```

Handlers kunnen ook opmaak zoals `<link>`, `<style>` of `<script>` rechtstreeks in de paginakop uitvoeren.

### addLayerAbove

Voer opmaak uit in de bovenste helft van `lp_custom` voor actieve plugins. Gebruik `addLayerAbove(): void` of roep een renderer aan. AdsBlock kiest een advertentiepositie op basis van pagina, board of onderwerp.

### addLayerBelow

Voer opmaak uit in de onderste helft van `lp_custom`. Een actieve plugin met [`HasView`](./create-new.md#blade-templates) kan hier de standaardview tonen.

```php
// In de klasse van de plugin Dragula.
public function addLayerBelow(): void
{
    if (! $this->canDrag())
        return;

    echo $this->view();
}
```

## Werk met blokken

### prepareBlockParams

Zet standaardwaarden in `$e->args->params` zoals ArticleList. Het type staat in `$e->args->type`. De passende blokplugin en `BLOCK_OPTIONS`-listeners worden aangeroepen. Gedeelde opties zoals bij HidingBlocks staan in `$e->args->baseParams`. `params` heeft voorrang.

```php
// In de klasse van de plugin ArticleList.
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

Leg in een blokplugin de PHP-filters voor ingediende opties vast in `$e->args->params`. Gebruik de bijbehorende sleutels uit [prepareBlockParams](#prepareblockparams). Een `BLOCK_OPTIONS`-plugin kan filters voor gedeelde opties registreren in `$e->args->baseParams`, waar ook de ingebouwde filters staan. De validator voegt beide arrays samen, geeft `params` voorrang en past de filters toe bij opslaan en voorvertonen.

```php
// In de klasse van de plugin ArticleList.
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

Controleer gefilterde gegevens in `$e->args->data` inclusief `data['options']` bij opslaan en voorvertonen. Controleer het type of de velden, want de hook draait voor elk bloktype. Voeg sleutels toe aan `$e->args->errors` en eigen meldingen aan `$e->args->errorMessages`. Anders geldt `lp_post_error_<key>`.

```php
// In de klasse van de plugin AdsBlock.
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

Voeg bedieningselementen toe via veldklassen. Type en waarden staan in `$e->args->type` en `$e->args->options`.

```php
use LightPortal\Enums\Tab;
use LightPortal\UI\Fields\CheckboxField;
use LightPortal\UI\Fields\RadioField;
use LightPortal\Utils\Str;

// In de klasse van de plugin ArticleList.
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

Deze hook draait nadat de blokrij is ingevoegd of bijgewerkt en voordat vertalingen en opties worden opgeslagen. `$e->args->item` is het blok-ID. Aanpassingen in `$e->args->data` kunnen de resterende schrijfbewerkingen beïnvloeden. De repository heeft de basisrij van het blok dan al opgeslagen.

### onBlockRemoving

Ruim plugingegevens op voor het verwijderen van blokken. `$e->args->items` bevat de ID's. SimpleChat verwijdert daarmee gekoppelde berichten.

```php
// In de klasse van de plugin SimpleChat.
public function onBlockRemoving(Event $e): void
{
    $delete = $this->sql->delete('lp_simple_chat_messages')
        ->where(['block_id' => $e->args->items]);

    $this->sql->execute($delete);
}
```

## Werk met pagina's

### preparePageParams

Voeg standaardopties toe aan `$e->args->params` wanneer het paginaformulier wordt voorbereid. Gebruik eigen sleutels in de gedeelde array, zodat andere paginaplugins ook hun standaardwaarden kunnen vastleggen. Gebruik `$e->args->type` als de waarden afhangen van het inhoudstype van de pagina.

```php
// In de klasse van de plugin ExtendedMetaTags.
public function preparePageParams(Event $e): void
{
    $e->args->params['meta_robots'] = '';
    $e->args->params['meta_rating'] = '';
}
```

### validatePageParams

Registreer PHP-filters voor je eigen sleutels in de gedeelde array `$e->args->params`. Lees het huidige inhoudstype uit `$e->args->type` als de filters daarvan afhangen. De validator past de filters toe op de ingediende opties bij opslaan en voorvertonen.

```php
// In de klasse van de plugin ExtendedMetaTags.
public function validatePageParams(Event $e): void
{
    $e->args->params['meta_robots'] = FILTER_DEFAULT;
    $e->args->params['meta_rating'] = FILTER_DEFAULT;
}
```

### findPageErrors

Valideer gefilterde `$e->args->data` bij opslaan of voorvertonen. Je kunt ook gekoppelde uploads controleren, zoals ImageUpload. Meld fouten in `$e->args->errors` en `$e->args->errorMessages` zoals in [findBlockErrors](#findblockerrors).

### preparePageFields

Voeg velden toe en wijs ze toe aan een `Tab`. Type en waarden staan in `$e->args->type` en `$e->args->options`. Gebruik de paginacontext voor eigen opmaak. ExtendedMetaTags voegt `meta_robots` en `meta_rating` toe op SEO.

```php
use LightPortal\Enums\Tab;
use LightPortal\UI\Fields\VirtualSelectField;

// In de klasse van de plugin ExtendedMetaTags.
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

De hook draait nadat de paginarij is ingevoegd of bijgewerkt en voordat vertalingen, opties en tags worden opgeslagen. `$e->args->item` bevat het pagina-ID, ook bij de eerste opslag. `$e->args->data` kan worden gewijzigd. ImageUpload slaat bijlagen op met het nieuwe ID en werkt de paginaopties bij. IndexNow gebruikt de hook om zoekmachines op de hoogte te stellen van geschikte pagina’s.

### onCustomPageImport

Pas pagina’s aan voordat ze bij een migratie uit de database worden geïmporteerd. Wijzig `$e->args->items` of geef bijbehorende opties en reacties door via `$e->args->params` en `$e->args->comments`. De hook draait wanneer pagina’s uit de database worden geïmporteerd. Controleer daarom de actieve importsubactie voordat je migratiespecifieke gegevens verwerkt. TinyPortalMigration controleert `import_from_tp` en herstelt paginaopties en reacties.

```php
// In de klasse van de plugin TinyPortalMigration.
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

Ruim plugingegevens op vóór permanente verwijdering. `$e->args->items` bevat de ID's die de gebruiker mag verwijderen. ImageUpload ruimt daarmee bijlagen op.

```php
use Bugo\Compat\Attachment;
use Laminas\Db\Sql\Predicate\Expression;

// In de klasse van de plugin ImageUpload.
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

Bereid paginagegevens voor openbare weergave of voor het bewerkformulier in het beheerpaneel voor. Wanneer de hook draait, heeft `PageRepository::prepareData()` `can_view` en `can_edit` al ingevuld. Bij openbare aanvragen controleert de pagina-actie na deze hook de toegang. Pas `$e->args->data` aan of gebruik de gegevens voor paginaspecifieke aanvragen. FavoritePages leest het pagina-ID om de pagina aan favorieten toe te voegen of eruit te verwijderen. `$e->args->isAuthor` geeft aan of de huidige gebruiker de pagina heeft geschreven.

```php
// In de klasse van de plugin FavoritePages.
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

Voer binnen het artikel opmaak uit vóór de inhoud. De hook ontvangt geen pagina-argumenten. Gebruik `Utils::$context['lp_page']`.

### afterPageContent

Voer binnen het artikel opmaak uit direct na de inhoud. De hook ontvangt geen pagina-argumenten. FavoritePages en Reactions gebruiken `Utils::$context['lp_page']`.

### commentProviders

Registreer de aanbieder in `$e->args->providers` voor **Paginareacties tonen**. Sleutel is de opgeslagen identificatie, waarde het label. De identificatie mag afwijken van de pluginnaam. TelegramComments gebruikt `telegram` ook in [comments](#comments).

```php
// In de klasse van de plugin TelegramComments.
public function commentProviders(Event $e): void
{
    $e->args->providers['telegram'] = 'Telegram';
}
```

### comments

Het portaal roept deze hook aan op pagina’s die reacties toestaan wanneer een reactiesysteem actief is. Vergelijk de gekozen waarde met de sleutel die je in [commentProviders](#commentproviders) hebt geregistreerd en plaats de HTML van de gekozen aanbieder in `$e->args->html`. De pagina geeft die HTML door aan het deelsjabloon voor reacties. Als de waarde `null` blijft, handelt de ingebouwde reactie-API de reacties af. TelegramComments controleert ook of het site-ID is ingesteld voordat het de widgetmarkup doorgeeft.

```php
use LightPortal\Utils\Setting;

// In de klasse van de plugin TelegramComments.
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

Voeg de gerenderde knoppen toe aan `$e->args->buttons` wanneer de ingebouwde reactie-API een reactie voorbereidt voor het antwoord. De reactiegegevens staan in de alleen-lezen array `$e->args->comment`. De client ontvangt de HTML in het veld `extra_buttons` van de reactie.

```php
use Bugo\Compat\User;
use Bugo\Compat\Utils;

// In de klasse van de plugin Reactions.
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

## Werk met plugins

### addSettings

Declareer velden in `$e->args->settings[$this->name]`. Het pluginscherm laadt alle geïnstalleerde plugins, ook uitgeschakelde. Bereid zo nodig de interface of opslag voor.

TelegramComments gebruikt bijvoorbeeld `SettingsFactory` voor tekstvelden, gehele getallen, kleurvelden, selectievakjes en lijsten met enkelvoudige of meervoudige selectie.

```php
use LightPortal\Plugins\SettingsFactory;
use LightPortal\Utils\Str;

// In de klasse van de plugin TelegramComments.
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

Pas de gefilterde instellingen aan voor de plugin die wordt opgeslagen. `$e->args->settings` is een platte array van ingediende sleutels en waarden die het portaal na de hook opslaat. Het pluginscherm roept de hook aan voor geïnstalleerde plugins. Controleer `plugin_name` in de aanvraag of een instelling die uniek is voor je plugin voordat je waarden wijzigt of andere acties uitvoert. DiceBear wist zijn cache en MainMenu stelt extra instellingen samen uit de aanvraag.

```php
// In de klasse van de plugin DiceBear.
public function saveSettings(Event $e): void
{
    if (isset($e->args->settings['replace_missing_avatars'])) {
        $this->cache()->flush();
    }
}
```

### prepareAssets

Registreer de bestanden die de pluginlader in het standaardthema moet publiceren. Elke listener krijgt een eigen `AssetBuilder` in `$e->args->builder`. `add()` en `addMultiple()` registreren downloads, `addBundled()` meegeleverde bestanden. De lader vernieuwt kopieën bij gewijzigde grootte of datum in `scripts/light_portal/<plugin_name>`, `css/light_portal/<plugin_name>` en `images/light_portal/<plugin_name>` van het standaardthema. De naam is snake_case.

ChessBoard registreert scripts, een stylesheet en afbeeldingen. Laad bestanden waar nodig, zoals Chart met `Theme::loadJavaScriptFile()` in `prepareContent()`. De hoofdbestanden `style.css` en `script.js` van actieve plugins worden apart verwerkt.

```php
// In de klasse van de plugin ChessBoard.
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

## Werk met artikelen

### frontModes

Registreer de artikeldienst in `$e->args->modes` en de container vóór `FrontPage` hem ophaalt. Stel `$e->args->currentMode` in voor de aanvraag. De keuzelijst bouwt afzonderlijk op ingebouwde modi. Het voorbeeld volgt SiteList. BlogMode kiest de modus alleen bij de blogactie.

```php
use function LightPortal\app;

// In de klasse van de plugin SiteList.
public function frontModes(Event $e): void
{
    $e->args->modes[$this->mode] = SiteArticle::class;

    app()->add(SiteArticle::class);

    $e->args->currentMode = $this->mode;
}
```

### frontLayouts

Bereid de startpagina voor vlak voordat `FrontPage` de gekozen lay-out rendert. Handlers kunnen `$e->args->renderer` vervangen, `$e->args->layout` aanpassen of `$e->args->params` bijwerken. Ze kunnen ook de paginastatus bijwerken zonder het event te gebruiken. MainMenu past vóór het renderen het label in het kruimelpad aan. LatteLayouts en TwigLayouts kiezen een renderer.

```php
// In de klasse van de plugin LatteLayouts.
public function frontLayouts(Event $e): void
{
    if (! str_contains($e->args->layout, $this->extension))
        return;

    $e->args->renderer = new LatteRenderer();
}
```

### layoutExtensions

Registreer extensies voor `portal_layouts` en gebruik [frontLayouts](#frontlayouts) voor de renderer. LatteLayouts gebruikt `$this->extension` met waarde `'.latte'`.

```php
// In de klasse van de plugin LatteLayouts.
public function layoutExtensions(Event $e): void
{
    $e->args->extensions[] = $this->extension;
}
```

### frontAssets

Bereid de bronnen en kaartdetails van de startpagina voor nadat `FrontPage::prepareArticles()` de context in `Utils::$context['lp_frontpage_articles']` heeft gevuld. De hook heeft geen artikelargumenten. Gebruik de context om kaarten te wijzigen of bronnen voor de pagina te laden. Dragula laadt bijvoorbeeld Datastar om kaarten te kunnen verslepen.

```php
use LightPortal\Assets\ExternalJs;

// In de klasse van de plugin Dragula.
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

Schrijf een gewijzigde kaart terug naar `Utils::$context['lp_frontpage_articles'][$id]`. Disqus laadt bronnen en werkt kaarten bij. FacebookComments voegt opmaak voor het aantal reacties toe en TopicRatingBar neemt beoordelingen over die al in de artikelgegevens staan. De standaardkaartvoet toont de HTML die aan `['replies']['after']` is toegevoegd wanneer details over weergaven en reacties zijn ingeschakeld.

### frontTopics

Wijzig de onderwerpquery met `$e->args->columns`, `joins`, `params`, `wheres` en `orders`. Joinfuncties krijgen het selectobject. Joins en filters werken ook bij het tellen. Gebruik alias `t`. TopicRatingBar voegt hier een join toe en leest de resulterende rij in [frontTopicsRow](#fronttopicsrow).

```php
use Laminas\Db\Sql\Select;

// In de klasse van de plugin TopicRatingBar.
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

Pas de onderwerpkaart aan voordat het portaal die aan de artikellijst toevoegt. `$e->args->articles` bevat alleen de huidige kaart onder `id_topic` en `$e->args->row` bevat de bronrij. Bewerk de kaart onder de bestaande sleutel. Gebruik [frontAssets](#frontassets) voor de volledige lijst.

```php
// In de klasse van de plugin TopicRatingBar.
public function frontTopicsRow(Event $e): void
{
    $e->args->articles[$e->args->row['id_topic']]['rating'] = empty($e->args->row['total_votes'])
        ? 0 : (number_format($e->args->row['total_value'] / $e->args->row['total_votes']));
}
```

### frontPages

Pas de query voor paginakaarten aan. Het event biedt dezelfde queryarrays als [frontTopics](#fronttopics). Gebruik de alias `p` voor de tabel met portaalpagina’s.

### frontPagesRow

Pas de paginakaart aan voordat het portaal die aan de artikellijst toevoegt. Net als bij [frontTopicsRow](#fronttopicsrow) biedt het event één kaart onder de bestaande sleutel `page_id` en de bronrij in `$e->args->row`.

### frontBoards

Pas de query voor forumsectiekaarten aan. Het event biedt dezelfde queryarrays als [frontTopics](#fronttopics). Gebruik de alias `b` voor de tabel met forumsecties.

```php
// In de klasse van de plugin FaBoardIcons.
public function frontBoards(Event $e): void
{
    if (! $this->isBaseModInstalled())
        return;

    $e->args->columns[] = 'b.fabi_icon, b.fabi_color';
}
```

### frontBoardsRow

Pas de forumsectiekaart aan voordat het portaal die aan de artikellijst toevoegt. Net als bij [frontTopicsRow](#fronttopicsrow) biedt het event één kaart onder de bestaande sleutel `id_board` en de bronrij in `$e->args->row`. FaBoardIcons gebruikt deze hook met gegevens die het in [frontBoards](#frontboards) selecteert.

```php
use Bugo\Compat\Config;
use LightPortal\Utils\Str;

// In de klasse van de plugin FaBoardIcons.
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

## Werken met pictogrammen

### prepareIconList

Pas de lijst in de pictogramkiezer aan voordat die op de zoekterm filtert. Voeg pictogrammen toe aan `$e->args->icons` of vervang de lijst. Je kunt ook `$e->args->template` aanpassen, het `sprintf()`-sjabloon waarmee elke optie wordt weergegeven. Het voorbeeld komt uit LineAwesomeIcons, dat zijn lijst cachet in `getIconList()`.

```php
// In de klasse van de plugin LineAwesomeIcons.
public function prepareIconList(Event $e): void
{
    $laIcons = $this->cache()->remember('all_la_icons', $this->getIconList(...), 30 * 24 * 60 * 60);

    $e->args->icons = array_merge($e->args->icons, $laIcons);
}
```

### prepareIconTemplate

Wijzig opmaak uit `Icon::parse()` voor een niet-leeg pictogram. Lees `$e->args->icon` en schrijf `$e->args->template`. Gebruik voor `Icon::get()` of `Icon::all()` de hook [changeIconSet](#changeiconset).

### changeIconSet

Koppel pictogramsleutels aan CSS-klassen in `$e->args->set`. Lees de opmaak met `Icon::get()` of `Icon::all()` uit `LightPortal\Utils\Icon`.

```php
// In de klasse van de plugin Events.
public function changeIconSet(Event $e): void
{
    $e->args->set['cake']  = 'fas fa-cake-candles';
    $e->args->set['event'] = 'fas fa-calendar-days';
}
```

## Portaal instellingen

### extendBasicConfig

Voeg SMF-instellingen toe aan `$e->args->configVars` voordat het formulier voor basisinstellingen wordt weergegeven of opgeslagen. Gebruik `tab` om een veld op een tabblad van het formulier te plaatsen. BlogMode gebruikt deze hook om een publicatierecht toe te voegen aan het tabblad met rechten.

```php
use Bugo\Compat\Lang;
use LightPortal\Areas\Configs\BasicConfig;

// In de klasse van de plugin BlogMode.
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

Declareer secties en subsecties voor Light Portal in het beheerpaneel. `$e->args->areas` bevat de menudefinities van het portaal. Gebruik voor een nieuwe subsectie hier dezelfde sleutel als in de sectiehook die de functie voor de gevraagde `sa`-waarde vastlegt. De importvoorbeelden hieronder gebruiken `import_from_ep`.

```php
use Bugo\Compat\User;
use LightPortal\Utils\Icon;

// In de klasse van de plugin EhPortalMigration.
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

Bereid het blokgedeelte voor voordat het de gekozen subactie uitvoert. Voeg een aanroepbare functie toe aan `$e->args->areas` voor een nieuwe subactie, of bereid markup voor het bestaande gedeelte voor. AdsBlock voegt zijn verborgen formulier toe aan `Utils::$context['insert_after_template']` zonder een subactie te registreren. Het voorbeeld registreert de importhandler voor EhPortal.

```php
use LightPortal\Database\PortalSqlInterface;
use LightPortal\Utils\ErrorHandlerInterface;

use function LightPortal\app;

// In de klasse van de plugin EhPortalMigration.
public function extendBlockAreas(Event $e): void
{
    app()->add(BlockImport::class)
        ->addArguments([PortalSqlInterface::class, ErrorHandlerInterface::class]);

    $e->args->areas[self::AREA] = [app(BlockImport::class), 'main'];
}
```

### extendPageAreas

Registreer een handler voor een subsectie van Pagina’s.

```php
use LightPortal\Database\PortalSqlInterface;
use LightPortal\Utils\ErrorHandlerInterface;

use function LightPortal\app;

// In de klasse van de plugin EhPortalMigration.
public function extendPageAreas(Event $e): void
{
    app()->add(PageImport::class)
        ->addArguments([PortalSqlInterface::class, ErrorHandlerInterface::class]);

    $e->args->areas[self::AREA] = [app(PageImport::class), 'main'];
}
```

### extendCategoryAreas

Registreer een handler voor een subsectie van Categorieën.

```php
use LightPortal\Database\PortalSqlInterface;
use LightPortal\Utils\ErrorHandlerInterface;

use function LightPortal\app;

// In de klasse van de plugin EhPortalMigration.
public function extendCategoryAreas(Event $e): void
{
    app()->add(CategoryImport::class)
        ->addArguments([PortalSqlInterface::class, ErrorHandlerInterface::class]);

    $e->args->areas[self::AREA] = [app(CategoryImport::class), 'main'];
}
```

### extendTagAreas

Registreer handlers voor tagsecties in `$e->args->areas`. Neem ze via [extendAdminAreas](#extendadminareas) op in het menu.

### extendPluginAreas

Registreer een handler in `$e->args->areas` voordat de plugincontroller de subactie uitvoert. PluginMaker handelt `add` uit [extendAdminAreas](#extendadminareas) af.

```php
use LightPortal\Events\EventDispatcherInterface;

use function LightPortal\app;

// In de klasse van de plugin PluginMaker.
public function extendPluginAreas(Event $e): void
{
    app()->add(Handler::class)->addArgument(EventDispatcherInterface::class);

    $e->args->areas['add'] = [app(Handler::class), 'add'];
}
```

## Diversen

### credits

Vermeld de maker van een component die je plugin gebruikt op de dankwoordpagina van het portaal. Sla de vermelding op in `$e->args->links` met de pluginnaam als sleutel.

```php
use LightPortal\Enums\License;
use LightPortal\Plugins\CreditsFactory;

// In de klasse van de plugin BootstrapIcons.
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

Breid de SMF-zoekactie naar bijlagen uit voor een download. `$e->args->attachRequest` wordt per referentie doorgegeven. Behoud bestaande resultaten en vul alleen door je eigen plugin beheerde bijlagen in.

```php
public function downloadRequest(Event $e): void
{
    if ($e->args->attachRequest['id'] === (int) $this->request()->get('attach')) {
        // Verwerk de bijlage.
    }
}
```
