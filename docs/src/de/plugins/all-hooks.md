---
description: Liste aller verfügbaren Portal-Hooks
order: 4
---

# Portal-Hooks

Implementieren Sie in der Plugin-Klasse eine Methode mit dem Namen des Hooks. Für Ein- und Ausgaben in `$e->args` deklarieren Sie einen Parameter vom Typ `LightPortal\Plugins\Event`. Der Aufrufer verwendet Änderungen, ausgegebenes Markup oder Aktionen wie das Registrieren von Ressourcen. Hooks geben `void` zurück.

Die Beispiele stammen aus mitgelieferten Plugins. `...` steht für ausgelassene Zeilen.

## Grundlegende Hooks

### init

Initialisieren Sie das Plugin nach dem Laden des Theme-Kontexts. Registrieren Sie SMF-Hooks mit `applyHook()` und laden Sie bei Bedarf Ressourcen oder Anfragekontext.

```php
use Bugo\Compat\User;
use LightPortal\Enums\ForumHook;

// In der Klasse des Plugins BlogMode.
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

Ordnen Sie in `$e->args->types` dem Plugin-Namen in snake_case eine Beschriftung zu. Diese Liste bestimmt das Seitenerstellungsmenü und die standardmäßige Aktivierung des Inhaltsfelds im Blockeditor. Die Blockauswahl zeigt aktivierte Plugins mit der Übersetzung `title`. Über [prepareBlockParams](#prepareblockparams) kann ein Block zusätzlich `content` setzen.

Das Markdown-Plugin registriert beispielsweise den Typ `markdown` mit der Beschriftung `Markdown`.

```php
// In der Klasse des Plugins Markdown.
public function contentTypes(Event $e): void
{
    $e->args->types[$this->name] = 'Markdown';
}
```

### parseContent

Verarbeiten Sie den Inhalt einer Seite oder eines Blocks entsprechend seinem Typ. Lesen Sie den Typ aus `$e->args->type` und schreiben Sie das Ergebnis nach `$e->args->content`. `Content::parse()` gibt das Ergebnis als Klartext oder Markup zurück. Handler können ein eigenes Format rendern, den Text umwandeln oder einen eingebauten Parser aufrufen. Markdown rendert sein eigenes Format. AdsBlock verwendet den eingebauten HTML-Decoder.

`Content::parse()` verarbeitet BBCode, HTML und PHP direkt. Bei anderen Typen ruft der Dispatcher die Handler auf, deren Plugin-Name in snake_case dem Typ entspricht, sowie die `BLOCK_OPTIONS`-Listener für diesen Hook. Ein Block-Plugin kann seinen eigenen Typ unabhängig von den über [contentTypes](#contenttypes) registrierten Seitenformaten verarbeiten.

Das Portal verarbeitet Inhalte auch für Seiten- und Blockvorschauen, Artikelkarten, Suchauszüge und die Bildextraktion. Der Hook kann daher für denselben Inhalt innerhalb einer Anfrage mehrmals laufen.

```php
use LightPortal\Utils\Content;

// In der Klasse des Plugins AdsBlock.
public function parseContent(Event $e): void
{
    $e->args->content = Content::parse($e->args->content, 'html');
}
```

### prepareContent

Geben Sie den Inhalt bei leerem Blockinhaltsfeld aus. `Content::prepare()` erfasst ihn auch in der Vorschau. Das Event liefert `id`, `type`, `cacheTime` (in der Vorschau 0) und ein `Params`-Objekt in `$e->args->parameters`. Verwenden Sie `$e->args->parameters->get('key', $default)` oder Arrayzugriff. UserInfo verwendet [`HasView`](./create-new.md#blade-templates).

```php
use Bugo\Compat\User;

// In der Klasse des Plugins UserInfo.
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

Richten Sie den Editor ein, während das Portal ein Block- oder Seitenformular vorbereitet. Die Formulardaten stehen in `$e->args->object`. `Editor`-Plugins deklarieren Typen mit `getSupportedContentTypes()` und prüfen `object['type']` oder `object['options']['content']`. Unter passenden Editoren gewinnt der mit den wenigsten Typen, bei Gleichstand der zuerst registrierte. Passt kein Listener mit `servesContent()`, werden Listener ohne diese Methode aufgerufen. Das Beispiel zeigt, wie EasyMarkdownEditor seine Ressourcen vor der Initialisierung des Editors lädt.

```php
use Bugo\Compat\Lang;
use LightPortal\Assets\ExternalCss;
use LightPortal\Assets\ExternalJs;

// In der Klasse des Plugins EasyMarkdownEditor.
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

Light Portal ruft den Hook aus `PreCssOutput` auf, bevor SMF seine Stylesheet-Links ausgibt. Hängen Sie die URLs zum Vorladen an das gemeinsame Array `$e->args->styles` an. Nach den Handlern gibt das Portal für jede URL `<link rel="preload" as="style">` aus und aktiviert den Link nach dem Laden als Stylesheet. Das Beispiel stammt aus LineAwesomeIcons.

```php
// In der Klasse des Plugins LineAwesomeIcons.
public function preloadStyles(Event $e): void
{
    $e->args->styles[] = 'https://cdn.jsdelivr.net/npm/line-awesome@1/dist/line-awesome/css/line-awesome.min.css';
}
```

Handler können auch Markup wie `<link>`, `<style>` oder `<script>` direkt im Seitenkopf ausgeben.

### addLayerAbove

Geben Sie Markup in der oberen Hälfte der Ebene `lp_custom` aus oder rufen Sie in `addLayerAbove(): void` einen Renderer auf. Der Hook läuft für aktive Plugins. AdsBlock wählt die Werbefläche anhand von Seite, Board oder Thema.

### addLayerBelow

Geben Sie in der unteren Hälfte von `lp_custom` Markup aus. Aktivierte Plugins können mit [`HasView`](./create-new.md#blade-templates) die Standard-View ausgeben.

```php
// In der Klasse des Plugins Dragula.
public function addLayerBelow(): void
{
    if (! $this->canDrag())
        return;

    echo $this->view();
}
```

## Arbeiten mit Blöcken

### prepareBlockParams

Setzen Sie Standardoptionen in `$e->args->params` wie bei ArticleList. Der Typ steht in `$e->args->type`. Das passende Block-Plugin und `BLOCK_OPTIONS`-Listener werden aufgerufen. Gemeinsame Vorgaben wie bei HidingBlocks stehen in `$e->args->baseParams`. Beim Zusammenführen gewinnt `params`.

```php
// In der Klasse des Plugins ArticleList.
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

Hinterlegen Sie im Block-Plugin die PHP-Filter für übermittelte Optionen in `$e->args->params`. Verwenden Sie die entsprechenden Schlüssel aus [prepareBlockParams](#prepareblockparams). Ein `BLOCK_OPTIONS`-Plugin kann Filter für gemeinsame Optionen in `$e->args->baseParams` registrieren, wo auch die eingebauten Filter liegen. Die Validierung führt beide Arrays mit Vorrang für `params` zusammen und wendet die Filter beim Speichern und in der Vorschau an.

```php
// In der Klasse des Plugins ArticleList.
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

Prüfen Sie beim Speichern und in der Vorschau die gefilterten Daten aus `$e->args->data` einschließlich `data['options']`. Prüfen Sie zuerst Typ oder Felder, da der Hook für alle Blöcke läuft. Schreiben Sie Schlüssel nach `$e->args->errors`, eigene Meldungen nach `$e->args->errorMessages`. Sonst gilt `lp_post_error_<key>`.

```php
// In der Klasse des Plugins AdsBlock.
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

Ergänzen Sie das Formular mit Feldklassen. Blocktyp und Optionen stehen in `$e->args->type` und `$e->args->options`.

```php
use LightPortal\Enums\Tab;
use LightPortal\UI\Fields\CheckboxField;
use LightPortal\UI\Fields\RadioField;
use LightPortal\Utils\Str;

// In der Klasse des Plugins ArticleList.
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

Der Hook läuft nach dem Einfügen oder Aktualisieren des Blockdatensatzes und vor dem Speichern seiner Übersetzungen und Optionen. `$e->args->item` enthält die Block-ID. Änderungen an `$e->args->data` können sich auf die ausstehenden Schreibvorgänge auswirken. Das Repository hat den Basisdatensatz zu diesem Zeitpunkt bereits geschrieben.

### onBlockRemoving

Bereinigen Sie Plugin-Daten vor dem Löschen von Blöcken. `$e->args->items` enthält die IDs. SimpleChat löscht damit gespeicherte Nachrichten.

```php
// In der Klasse des Plugins SimpleChat.
public function onBlockRemoving(Event $e): void
{
    $delete = $this->sql->delete('lp_simple_chat_messages')
        ->where(['block_id' => $e->args->items]);

    $this->sql->execute($delete);
}
```

## Mit Seiten arbeiten

### preparePageParams

Setzen Sie beim Aufbau des Seitenformulars Standardwerte in `$e->args->params`. Verwenden Sie eigene Schlüssel im gemeinsamen Array, damit andere Seiten-Plugins ebenfalls Standardwerte registrieren können. Wenn die Werte vom Inhaltstyp abhängen, verwenden Sie `$e->args->type`.

```php
// In der Klasse des Plugins ExtendedMetaTags.
public function preparePageParams(Event $e): void
{
    $e->args->params['meta_robots'] = '';
    $e->args->params['meta_rating'] = '';
}
```

### validatePageParams

Registrieren Sie PHP-Filter für Ihre eigenen Schlüssel im gemeinsamen Array `$e->args->params`. Lesen Sie den aktuellen Inhaltstyp aus `$e->args->type`, wenn die Filter davon abhängen. Die Validierung wendet die Filter beim Speichern und in der Vorschau auf die übermittelten Optionen an.

```php
// In der Klasse des Plugins ExtendedMetaTags.
public function validatePageParams(Event $e): void
{
    $e->args->params['meta_robots'] = FILTER_DEFAULT;
    $e->args->params['meta_rating'] = FILTER_DEFAULT;
}
```

### findPageErrors

Prüfen Sie `$e->args->data` beim Speichern und in der Vorschau. ImageUpload prüft auch zugehörige Uploads. Melden Sie Fehler in `$e->args->errors` und `$e->args->errorMessages` wie bei [findBlockErrors](#findblockerrors).

### preparePageFields

Fügen Sie Feldklassen einem `Tab` zu. Inhaltstyp und Werte stehen in `$e->args->type` und `$e->args->options`. Der Seitenkontext ermöglicht eigenes Markup. ExtendedMetaTags fügt `meta_robots` und `meta_rating` zum SEO-Reiter hinzu.

```php
use LightPortal\Enums\Tab;
use LightPortal\UI\Fields\VirtualSelectField;

// In der Klasse des Plugins ExtendedMetaTags.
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

Der Hook läuft nach dem Einfügen oder Aktualisieren des Seitendatensatzes und vor dem Speichern seiner Übersetzungen, Optionen und Tags. `$e->args->item` enthält die Seiten-ID, auch beim ersten Speichern. `$e->args->data` lässt sich ändern. ImageUpload speichert Anhänge mit der neuen ID und aktualisiert die Seitenoptionen. IndexNow nutzt den Hook, um Suchmaschinen über geeignete Seiten zu informieren.

### onCustomPageImport

Passen Sie Seiten vor dem Datenbankimport an. Ändern Sie `$e->args->items` oder ergänzen Sie Optionen und Kommentare über `$e->args->params` und `$e->args->comments`. Der Hook läuft beim Seitenimport aus der Datenbank. Prüfen Sie deshalb die aktive Import-Unteraktion, bevor Sie migrationsspezifische Daten bearbeiten. TinyPortalMigration prüft `import_from_tp` und stellt Seitenoptionen und Kommentare wieder her.

```php
// In der Klasse des Plugins TinyPortalMigration.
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

Bereinigen Sie Plugin-Daten vor dem endgültigen Löschen. `$e->args->items` enthält die IDs, die der Benutzer löschen darf. ImageUpload entfernt ihre Anhänge.

```php
use Bugo\Compat\Attachment;
use Laminas\Db\Sql\Predicate\Expression;

// In der Klasse des Plugins ImageUpload.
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

Bereiten Sie Seitendaten für die öffentliche Anzeige oder das Bearbeitungsformular der Administration vor. Beim Aufruf des Hooks hat `PageRepository::prepareData()` bereits `can_view` und `can_edit` gesetzt. Bei öffentlichen Anfragen prüft die Seitenaktion den Zugriff nach diesem Hook. Ändern Sie `$e->args->data` oder nutzen Sie die Daten für seitenspezifische Anfragen. FavoritePages liest die Seiten-ID, um den Favoritenstatus umzuschalten. `$e->args->isAuthor` zeigt an, ob der aktuelle Benutzer die Seite erstellt hat.

```php
// In der Klasse des Plugins FavoritePages.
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

Geben Sie Markup im Artikel vor dem Inhalt aus. Es gibt keine Seitenparameter. Die aktuelle Seite steht in `Utils::$context['lp_page']`.

### afterPageContent

Geben Sie Markup direkt nach dem Seiteninhalt aus. Es gibt keine Seitenparameter. FavoritePages und Reactions verwenden `Utils::$context['lp_page']` für ihre Bedienelemente.

### commentProviders

Registrieren Sie den Anbieter in `$e->args->providers` für **Seitenkommentare anzeigen**. Der Schlüssel ist die gespeicherte Kennung, der Wert die Beschriftung. Die Kennung kann vom Plugin-Namen abweichen. TelegramComments verwendet `telegram` auch in [comments](#comments).

```php
// In der Klasse des Plugins TelegramComments.
public function commentProviders(Event $e): void
{
    $e->args->providers['telegram'] = 'Telegram';
}
```

### comments

Das Portal ruft den Hook auf Seiten mit erlaubten Kommentaren auf, wenn ein Kommentarsystem aktiv ist. Vergleichen Sie die ausgewählte Einstellung mit dem Schlüssel aus [commentProviders](#commentproviders) und weisen Sie `$e->args->html` das HTML des gewählten Anbieters zu. Die Seitenlogik übergibt dieses HTML an die Kommentarvorlage. Bleibt der Wert `null`, verwendet die Seite weiterhin ihre integrierte Kommentar-API. TelegramComments prüft vor der Ausgabe des Widgets außerdem, ob die Website-ID konfiguriert ist.

```php
use LightPortal\Utils\Setting;

// In der Klasse des Plugins TelegramComments.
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

Hängen Sie gerenderte Schaltflächen an `$e->args->buttons` an, wenn die integrierte Kommentar-API einen Kommentar für die Antwort vorbereitet. Die Kommentardaten stehen im schreibgeschützten Array `$e->args->comment`. Der Client erhält das HTML im Kommentarfeld `extra_buttons`.

```php
use Bugo\Compat\User;
use Bugo\Compat\Utils;

// In der Klasse des Plugins Reactions.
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

## Mit Plugins arbeiten

### addSettings

Registrieren Sie Formularfelder in `$e->args->settings[$this->name]`. Die Plugin-Seite lädt alle installierten Plugins, auch deaktivierte. Sie können Oberfläche und Speicher vorbereiten.

TelegramComments verwendet beispielsweise `SettingsFactory` für Text-, Ganzzahl- und Farbfelder, Kontrollkästchen sowie Einfach- und Mehrfachauswahl.

```php
use LightPortal\Plugins\SettingsFactory;
use LightPortal\Utils\Str;

// In der Klasse des Plugins TelegramComments.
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

Passen Sie die gefilterten Einstellungen des Plugins an, das gerade gespeichert wird. `$e->args->settings` ist ein flaches Array aus übermittelten Schlüsseln und Werten, das das Portal nach dem Hook speichert. Die Plugin-Verwaltung ruft den Hook für alle installierten Plugins auf. Prüfen Sie deshalb `plugin_name` in der Anfrage oder eine eindeutige Einstellung Ihres Plugins, bevor Sie Werte ändern oder weitere Aktionen ausführen. DiceBear leert seinen Cache und MainMenu erzeugt zusätzliche Einstellungen aus der Anfrage.

```php
// In der Klasse des Plugins DiceBear.
public function saveSettings(Event $e): void
{
    if (isset($e->args->settings['replace_missing_avatars'])) {
        $this->cache()->flush();
    }
}
```

### prepareAssets

Registrieren Sie Dateien, die der Plugin-Loader im Standard-Theme bereitstellen soll. Jeder Listener erhält einen `AssetBuilder` in `$e->args->builder`. `add()` und `addMultiple()` registrieren Downloads, `addBundled()` mitgelieferte Dateien. Änderungen an Größe oder Datum aktualisieren die Kopien unter `scripts/light_portal/<plugin_name>`, `css/light_portal/<plugin_name>` oder `images/light_portal/<plugin_name>` im Standard-Theme. Verwenden Sie den Plugin-Namen in snake_case.

ChessBoard registriert Skripte, ein Stylesheet und Bilder. Laden Sie die Ressourcen am Einsatzort, etwa wie Chart über `Theme::loadJavaScriptFile()` in `prepareContent()`. `style.css` und `script.js` im Wurzelverzeichnis aktiver Plugins werden separat eingebunden.

```php
// In der Klasse des Plugins ChessBoard.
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

## Mit Artikeln arbeiten

### frontModes

Registrieren Sie den Artikeldienst in `$e->args->modes` und im Container vor dessen Auflösung durch `FrontPage`. Stellen Sie den Modus über `$e->args->currentMode` je Anfrage ein. Die Einstellungsliste nutzt separat die eingebauten Modi. Das Beispiel nutzt SiteList, BlogMode wählt seinen Modus nur für seine Aktion.

```php
use function LightPortal\app;

// In der Klasse des Plugins SiteList.
public function frontModes(Event $e): void
{
    $e->args->modes[$this->mode] = SiteArticle::class;

    app()->add(SiteArticle::class);

    $e->args->currentMode = $this->mode;
}
```

### frontLayouts

Bereiten Sie die Startseite unmittelbar vor dem Rendern des ausgewählten Layouts durch `FrontPage` vor. Handler können `$e->args->renderer` austauschen, `$e->args->layout` ändern oder `$e->args->params` aktualisieren. Sie können den Seitenzustand auch ohne das Event ändern. MainMenu ändert vor dem Rendern die Beschriftung im Navigationspfad. LatteLayouts und TwigLayouts wählen einen Renderer.

```php
// In der Klasse des Plugins LatteLayouts.
public function frontLayouts(Event $e): void
{
    if (! str_contains($e->args->layout, $this->extension))
        return;

    $e->args->renderer = new LatteRenderer();
}
```

### layoutExtensions

Registrieren Sie Layoutendungen für `portal_layouts`. Binden Sie den Renderer über [frontLayouts](#frontlayouts) ein. LatteLayouts nutzt `$this->extension` mit `'.latte'` in beiden Hooks.

```php
// In der Klasse des Plugins LatteLayouts.
public function layoutExtensions(Event $e): void
{
    $e->args->extensions[] = $this->extension;
}
```

### frontAssets

Bereiten Sie Ressourcen und Kartendetails für die Startseite vor, nachdem `FrontPage::prepareArticles()` den Kontext unter `Utils::$context['lp_frontpage_articles']` gefüllt hat. Der Hook erhält keine Artikelargumente. Aktualisieren Sie die Karten im Kontext oder laden Sie Ressourcen für die Seite. Dragula lädt zum Beispiel Datastar, damit sich die Karten ziehen lassen.

```php
use LightPortal\Assets\ExternalJs;

// In der Klasse des Plugins Dragula.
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

Schreiben Sie eine geänderte Karte nach `Utils::$context['lp_frontpage_articles'][$id]` zurück. Disqus lädt Ressourcen und aktualisiert Karten. FacebookComments fügt Markup für die Kommentaranzahl hinzu, TopicRatingBar übernimmt Bewertungen aus den Artikeldaten. Die Standard-Kartenfußzeile zeigt das an `['replies']['after']` angehängte HTML, wenn Aufruf- und Kommentardetails aktiviert sind.

### frontTopics

Passen Sie die Themenabfrage über `$e->args->columns`, `joins`, `params`, `wheres` und `orders` an. Join-Funktionen erhalten das Select-Objekt. Joins und Filter gelten auch für die Gesamtzahl. Verwenden Sie den Alias `t`. TopicRatingBar fügt hier einen Join hinzu und liest die resultierende Zeile in [frontTopicsRow](#fronttopicsrow).

```php
use Laminas\Db\Sql\Select;

// In der Klasse des Plugins TopicRatingBar.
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

Passen Sie die Themenkarte an, bevor das Portal sie zur Artikelliste hinzufügt. `$e->args->articles` enthält nur die aktuelle Karte unter `id_topic`. `$e->args->row` enthält die Quellzeile. Bearbeiten Sie die Karte unter ihrem bestehenden Schlüssel. Für die gesamte Liste nutzen Sie [frontAssets](#frontassets).

```php
// In der Klasse des Plugins TopicRatingBar.
public function frontTopicsRow(Event $e): void
{
    $e->args->articles[$e->args->row['id_topic']]['rating'] = empty($e->args->row['total_votes'])
        ? 0 : (number_format($e->args->row['total_value'] / $e->args->row['total_votes']));
}
```

### frontPages

Passen Sie die Abfrage für Seitenkarten an. Das Event stellt dieselben Abfrage-Arrays wie [frontTopics](#fronttopics) bereit. Verwenden Sie den Alias `p` für die Tabelle der Portalseiten.

### frontPagesRow

Bearbeiten Sie eine Seitenkarte, bevor das Portal sie der Artikelliste hinzufügt. Wie bei [frontTopicsRow](#fronttopicsrow) stellt das Event eine einzelne Karte unter ihrem bestehenden Schlüssel `page_id` und die Quellzeile in `$e->args->row` bereit.

### frontBoards

Passen Sie die Abfrage für Karten von Forenbereichen an. Das Event stellt dieselben Abfrage-Arrays wie [frontTopics](#fronttopics) bereit. Verwenden Sie den Alias `b` für die Tabelle der Forenbereiche.

```php
// In der Klasse des Plugins FaBoardIcons.
public function frontBoards(Event $e): void
{
    if (! $this->isBaseModInstalled())
        return;

    $e->args->columns[] = 'b.fabi_icon, b.fabi_color';
}
```

### frontBoardsRow

Bearbeiten Sie eine Bereichskarte, bevor das Portal sie der Artikelliste hinzufügt. Wie bei [frontTopicsRow](#fronttopicsrow) stellt das Event eine einzelne Karte unter ihrem bestehenden Schlüssel `id_board` und die Quellzeile in `$e->args->row` bereit. FaBoardIcons nutzt in diesem Hook Daten, die es in [frontBoards](#frontboards) auswählt.

```php
use Bugo\Compat\Config;
use LightPortal\Utils\Str;

// In der Klasse des Plugins FaBoardIcons.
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

## Mit Symbolen arbeiten

### prepareIconList

Passen Sie die Liste der Symbolauswahl an, bevor sie nach dem Suchbegriff gefiltert wird. Hängen Sie Symbole an `$e->args->icons` an oder ersetzen Sie die Liste. Sie können auch `$e->args->template` ändern, die `sprintf()`-Vorlage für die Ausgabe jeder Option. Das Beispiel stammt aus LineAwesomeIcons, das seine Liste in `getIconList()` zwischenspeichert.

```php
// In der Klasse des Plugins LineAwesomeIcons.
public function prepareIconList(Event $e): void
{
    $laIcons = $this->cache()->remember('all_la_icons', $this->getIconList(...), 30 * 24 * 60 * 60);

    $e->args->icons = array_merge($e->args->icons, $laIcons);
}
```

### prepareIconTemplate

Ändern Sie das von `Icon::parse()` erzeugte Markup für nicht leere Werte. Lesen Sie `$e->args->icon` und setzen Sie `$e->args->template`. Für `Icon::get()` oder `Icon::all()` verwenden Sie [changeIconSet](#changeiconset).

### changeIconSet

Ordnen Sie Icon-Schlüsseln CSS-Klassen in `$e->args->set` zu. Nutzen Sie `Icon::get()` oder `Icon::all()` aus `LightPortal\Utils\Icon` für das Markup.

```php
// In der Klasse des Plugins Events.
public function changeIconSet(Event $e): void
{
    $e->args->set['cake']  = 'fas fa-cake-candles';
    $e->args->set['event'] = 'fas fa-calendar-days';
}
```

## Portaleinstellungen

### extendBasicConfig

Fügen Sie SMF-Einstellungsdefinitionen zu `$e->args->configVars` hinzu, bevor das Formular für die Grundeinstellungen angezeigt oder gespeichert wird. Verwenden Sie `tab`, um ein Feld einem Reiter des Formulars zuzuweisen. BlogMode ergänzt mit diesem Hook ein Veröffentlichungsrecht im Berechtigungsreiter.

```php
use Bugo\Compat\Lang;
use LightPortal\Areas\Configs\BasicConfig;

// In der Klasse des Plugins BlogMode.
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

Definieren Sie Bereiche und Unterbereiche für Light Portal im Administrationszentrum. `$e->args->areas` enthält die Menüdefinitionen des Portals. Verwenden Sie für einen neuen Unterbereich hier denselben Schlüssel wie im Bereichs-Hook, der den Handler für den angeforderten Wert von `sa` registriert. Die folgenden Importbeispiele verwenden `import_from_ep`.

```php
use Bugo\Compat\User;
use LightPortal\Utils\Icon;

// In der Klasse des Plugins EhPortalMigration.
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

Bereiten Sie den Blockbereich vor dem Aufruf der ausgewählten Unteraktion vor. Ergänzen Sie in `$e->args->areas` eine aufrufbare Funktion für eine neue Unteraktion oder bereiten Sie Markup für den bestehenden Bereich vor. AdsBlock hängt sein verborgenes Formular an `Utils::$context['insert_after_template']` an, ohne eine Unteraktion zu registrieren. Das Beispiel registriert den Handler für den Import aus EhPortal.

```php
use LightPortal\Database\PortalSqlInterface;
use LightPortal\Utils\ErrorHandlerInterface;

use function LightPortal\app;

// In der Klasse des Plugins EhPortalMigration.
public function extendBlockAreas(Event $e): void
{
    app()->add(BlockImport::class)
        ->addArguments([PortalSqlInterface::class, ErrorHandlerInterface::class]);

    $e->args->areas[self::AREA] = [app(BlockImport::class), 'main'];
}
```

### extendPageAreas

Registrieren Sie einen Handler für einen Unterbereich der Seitenverwaltung.

```php
use LightPortal\Database\PortalSqlInterface;
use LightPortal\Utils\ErrorHandlerInterface;

use function LightPortal\app;

// In der Klasse des Plugins EhPortalMigration.
public function extendPageAreas(Event $e): void
{
    app()->add(PageImport::class)
        ->addArguments([PortalSqlInterface::class, ErrorHandlerInterface::class]);

    $e->args->areas[self::AREA] = [app(PageImport::class), 'main'];
}
```

### extendCategoryAreas

Registrieren Sie einen Handler für einen Unterbereich der Kategorienverwaltung.

```php
use LightPortal\Database\PortalSqlInterface;
use LightPortal\Utils\ErrorHandlerInterface;

use function LightPortal\app;

// In der Klasse des Plugins EhPortalMigration.
public function extendCategoryAreas(Event $e): void
{
    app()->add(CategoryImport::class)
        ->addArguments([PortalSqlInterface::class, ErrorHandlerInterface::class]);

    $e->args->areas[self::AREA] = [app(CategoryImport::class), 'main'];
}
```

### extendTagAreas

Registrieren Sie Handler für Tag-Unterbereiche in `$e->args->areas`. Mit [extendAdminAreas](#extendadminareas) machen Sie sie im Menü sichtbar.

### extendPluginAreas

Registrieren Sie einen Handler in `$e->args->areas`, bevor der Plugin-Controller die Unteraktion ausführt. PluginMaker registriert dort `add` aus [extendAdminAreas](#extendadminareas).

```php
use LightPortal\Events\EventDispatcherInterface;

use function LightPortal\app;

// In der Klasse des Plugins PluginMaker.
public function extendPluginAreas(Event $e): void
{
    app()->add(Handler::class)->addArgument(EventDispatcherInterface::class);

    $e->args->areas['add'] = [app(Handler::class), 'add'];
}
```

## Sonstiges

### credits

Nennen Sie auf der Danksagungsseite des Portals die Urheber einer von Ihrem Plugin verwendeten Komponente. Speichern Sie den Eintrag in `$e->args->links` unter dem Plugin-Namen.

```php
use LightPortal\Enums\License;
use LightPortal\Plugins\CreditsFactory;

// In der Klasse des Plugins BootstrapIcons.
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

Erweitern Sie die SMF-Anhangssuche für Downloads. `$e->args->attachRequest` ist das per Referenz übergebene Ergebnis. Behalten Sie vorhandene Ergebnisse bei und liefern Sie nur Daten für Anhänge des eigenen Plugins.

```php
public function downloadRequest(Event $e): void
{
    if ($e->args->attachRequest['id'] === (int) $this->request()->get('attach')) {
        // Anhang verarbeiten.
    }
}
```
