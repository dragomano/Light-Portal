---
description: Elenco di tutti gli hook del portale disponibili
order: 4
---

# Hook portale

Implementa nel plugin un metodo con il nome dell’hook. Dichiara un parametro `LightPortal\Plugins\Event` per accedere a `$e->args`. Il chiamante usa i dati modificati, il markup emesso o azioni come la registrazione degli asset. I metodi restituiscono `void`.

Gli esempi provengono da plugin inclusi con Light Portal. Commenti con `...` indicano righe omesse.

## Hook base

### init

Inizializza il plugin dopo il caricamento del contesto del tema. Registra gli hook di SMF con `applyHook()`. Puoi caricare risorse e preparare il contesto della richiesta.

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

Associa il nome in snake_case a un’etichetta in `$e->args->types`. Il menu di creazione delle pagine usa questo elenco e l’editor dei blocchi abilita per impostazione predefinita il campo del contenuto per i tipi elencati. Il selettore dei blocchi propone i plugin attivi con traduzione `title`. Un blocco può anche impostare `content` con [prepareBlockParams](#prepareblockparams).

Ad esempio, il plugin Markdown registra il tipo `markdown` con l’etichetta `Markdown`.

```php
// Inside the Markdown plugin class.
public function contentTypes(Event $e): void
{
    $e->args->types[$this->name] = 'Markdown';
}
```

### parseContent

Elabora il contenuto di una pagina o di un blocco in base al tipo. Leggi il tipo da `$e->args->type` e scrivi il risultato in `$e->args->content`. `Content::parse()` restituisce la stringa risultante come testo semplice o markup. I gestori possono renderizzare un formato personalizzato, trasformare il testo o delegare a un parser integrato. Markdown renderizza il proprio formato. AdsBlock riusa il decodificatore HTML integrato.

`Content::parse()` gestisce direttamente BBCode, HTML e PHP. Per gli altri tipi il dispatcher richiama i gestori il cui nome del plugin in snake_case corrisponde al tipo, oltre ai listener `BLOCK_OPTIONS` di questo hook. Un plugin di blocco può gestire il proprio tipo indipendentemente dai formati di pagina registrati tramite [contentTypes](#contenttypes).

Il portale elabora il contenuto anche per le anteprime di pagine e blocchi, le schede degli articoli, gli estratti di ricerca e l’estrazione delle immagini. L’hook può quindi essere eseguito più volte per lo stesso contenuto durante una richiesta.

```php
use LightPortal\Utils\Content;

// Inside the AdsBlock plugin class.
public function parseContent(Event $e): void
{
    $e->args->content = Content::parse($e->args->content, 'html');
}
```

### prepareContent

Emetti il contenuto quando il relativo campo è vuoto. `Content::prepare()` acquisisce l’output anche in anteprima. `Content::prepare()` cattura ciò che l'hook stampa a video. L’evento fornisce `id`, `type`, `cacheTime` (zero in anteprima) e un oggetto `Params` in `$e->args->parameters`. Nelle anteprime, `cacheTime` è pari a zero. Usa `$e->args->parameters->get('key', $default)` o l’accesso via array. UserInfo usa [`HasView`](./create-new.md#blade-templates).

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

Configura l’editor mentre il portale prepara il modulo di un blocco o di una pagina. I dati del modulo sono disponibili in `$e->args->object`. I plugin `Editor` dichiarano i tipi con `getSupportedContentTypes()` e verificano `object['type']` oppure `object['options']['content']`. Il dispatcher seleziona l'editor corrispondente che gestisce il minor numero di tipi. L'ordine di registrazione risolve i pareggi. Se nessun listener con `servesContent()` corrisponde, vengono chiamati quelli senza il metodo. L’esempio mostra come EasyMarkdownEditor carica gli asset prima di inizializzare l’editor.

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

Light Portal esegue questo hook da `PreCssOutput` prima che SMF emetta i collegamenti ai fogli di stile. Aggiungi gli URL all’array condiviso `$e->args->styles` per precaricarli. Dopo l’esecuzione dei gestori, il portale emette un `<link rel="preload" as="style">` per ogni URL e attiva il collegamento come foglio di stile al termine del caricamento. L’esempio riprende LineAwesomeIcons.

```php
// Inside the LineAwesomeIcons plugin class.
public function preloadStyles(Event $e): void
{
    $e->args->styles[] = 'https://cdn.jsdelivr.net/npm/line-awesome@1/dist/line-awesome/css/line-awesome.min.css';
}
```

I gestori possono anche emettere markup come `<link>`, `<style>` o `<script>` direttamente nell’head della pagina.

### addLayerAbove

Genera markup quando viene renderizzata la metà superiore del template `lp_custom`. Light Portal esegue questo hook per i plugin abilitati. Per i plugin attivi, emetti markup nella parte superiore di `lp_custom` da `addLayerAbove(): void` oppure invoca un motore di rendering. AdsBlock determina il posizionamento in base a pagina, sezione o discussione.

### addLayerBelow

Genera markup quando viene renderizzata la metà inferiore del template `lp_custom`. Light Portal esegue questo hook per i plugin abilitati. Un plugin attivo con [`HasView`](./create-new.md#blade-templates) può emettere la vista predefinita.

```php
// Inside the Dragula plugin class.
public function addLayerBelow(): void
{
    if (! $this->canDrag())
        return;

    echo $this->view();
}
```

## Lavorare con i blocchi

### prepareBlockParams

Definisci i valori predefiniti in `$e->args->params` come ArticleList. Il tipo è in `$e->args->type`. Vengono chiamati il plugin corrispondente e i listener `BLOCK_OPTIONS`. Per opzioni condivise come in HidingBlocks usa `$e->args->baseParams`. `params` ha la precedenza.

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

In un plugin per blocchi, assegna i filtri PHP per le opzioni inviate a `$e->args->params`. Usa le chiavi corrispondenti di [prepareBlockParams](#prepareblockparams). Un plugin `BLOCK_OPTIONS` può registrare i filtri delle opzioni condivise in `$e->args->baseParams`, dove il validatore conserva quelli integrati. Il validatore unisce i due array, dà la precedenza a `params` e applica i filtri al salvataggio e in anteprima.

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

Valida `$e->args->data` filtrati, compreso `data['options']`, al salvataggio e in anteprima. Verifica il tipo o i campi, dato che l’hook vale per tutti i blocchi. Aggiunge una chiave di errore a `$e->args->errors`. Usa `$e->args->errors` per le chiavi e `$e->args->errorMessages` per i messaggi. Il valore di riserva è `lp_post_error_<key>`.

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

Aggiungi controlli con le classi dei campi. Tipo e valori sono in `$e->args->type` e `$e->args->options`.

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

L’hook viene eseguito dopo l’inserimento o l’aggiornamento della riga del blocco e prima del salvataggio delle traduzioni e delle opzioni. `$e->args->item` contiene l’ID del blocco. Le modifiche a `$e->args->data` possono influire sulle scritture ancora da eseguire. Il repository ha già scritto la riga principale del blocco.

### onBlockRemoving

Pulisci i dati prima di eliminare i blocchi. Gli ID sono in `$e->args->items`. SimpleChat li usa per rimuovere i messaggi.

```php
// Inside the SimpleChat plugin class.
public function onBlockRemoving(Event $e): void
{
    $delete = $this->sql->delete('lp_simple_chat_messages')
        ->where(['block_id' => $e->args->items]);

    $this->sql->execute($delete);
}
```

## Lavorare con le pagine

### preparePageParams

Aggiungi le opzioni predefinite in `$e->args->params` durante la preparazione del modulo della pagina. Usa le tue chiavi nell’array condiviso, così anche gli altri plugin per pagine potranno registrare i propri valori predefiniti. Usa `$e->args->type` se i valori dipendono dal tipo di contenuto della pagina.

```php
// Inside the ExtendedMetaTags plugin class.
public function preparePageParams(Event $e): void
{
    $e->args->params['meta_robots'] = '';
    $e->args->params['meta_rating'] = '';
}
```

### validatePageParams

Registra i filtri PHP per le tue chiavi nell’array condiviso `$e->args->params`. Leggi il tipo di contenuto corrente da `$e->args->type` se i filtri ne dipendono. Il validatore applica i filtri alle opzioni inviate al salvataggio e in anteprima.

```php
// Inside the ExtendedMetaTags plugin class.
public function validatePageParams(Event $e): void
{
    $e->args->params['meta_robots'] = FILTER_DEFAULT;
    $e->args->params['meta_rating'] = FILTER_DEFAULT;
}
```

### findPageErrors

Valida i dati filtrati in `$e->args->data` al salvataggio e in anteprima. Puoi controllare input correlati come gli upload di ImageUpload. Usa `$e->args->errors` e `$e->args->errorMessages` come in [findBlockErrors](#findblockerrors).

### preparePageFields

Aggiungi controlli al modulo e assegnali a un `Tab`. Tipo e opzioni sono in `$e->args->type` e `$e->args->options`. Puoi usare il contesto per markup personalizzato. ExtendedMetaTags aggiunge `meta_robots` e `meta_rating` alla scheda SEO.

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

L’hook viene eseguito dopo l’inserimento o l’aggiornamento della riga della pagina e prima del salvataggio di traduzioni, opzioni e tag. `$e->args->item` contiene l’ID della pagina già al primo salvataggio. Puoi modificare `$e->args->data`. ImageUpload usa il nuovo ID per salvare gli allegati e aggiorna le opzioni della pagina. IndexNow usa l’hook per segnalare le pagine idonee ai motori di ricerca.

### onCustomPageImport

Modifica le pagine prima che la migrazione le importi dal database. Aggiorna `$e->args->items` oppure passa opzioni e commenti tramite `$e->args->params` e `$e->args->comments`. L’hook viene eseguito per le importazioni di pagine dal database. Verifica la sottoazione di importazione attiva prima di elaborare dati specifici di una migrazione. TinyPortalMigration verifica `import_from_tp` e ripristina le opzioni e i commenti delle pagine.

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

Rimuovi i dati del plugin prima della cancellazione definitiva. `$e->args->items` contiene gli ID eliminabili dall’utente. ImageUpload li usa per rimuovere gli allegati associati.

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

Prepara i dati per la visualizzazione pubblica della pagina o per il modulo di modifica nell’area di amministrazione. Al momento dell’esecuzione dell’hook, `PageRepository::prepareData()` ha già impostato `can_view` e `can_edit`. Per le richieste pubbliche, l’azione della pagina verifica l’accesso dopo l’hook. Modifica `$e->args->data` oppure usalo per gestire richieste specifiche della pagina. FavoritePages legge l’ID per aggiungere o rimuovere la pagina dai preferiti. `$e->args->isAuthor` indica se l’utente corrente ha scritto la pagina.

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

Emetti markup nell’articolo prima del corpo. L’hook non riceve argomenti di pagina. Usa `Utils::$context['lp_page']`.

### afterPageContent

Emetti markup nell’articolo subito dopo il corpo. L’hook non riceve argomenti di pagina. FavoritePages e Reactions scelgono i controlli da `Utils::$context['lp_page']`.

### commentProviders

Registra il fornitore in `$e->args->providers` per **Mostra i commenti della pagina**. La chiave è l'identificativo del provider salvato, mentre il valore è l'etichetta mostrata all'amministratore. L'identificativo può differire dal nome del plugin. Ad esempio, TelegramComments registra `telegram` e verifica quello stesso identificativo nel proprio gestore `commenti`.

```php
// Inside the TelegramComments plugin class.
public function commentProviders(Event $e): void
{
    $e->args->providers['telegram'] = 'Telegram';
}
```

### comments

Con un sistema di commenti attivo, il portale esegue questo hook sulle pagine che consentono i commenti. Confronta il valore selezionato con la chiave registrata in [commentProviders](#commentproviders), quindi assegna l’HTML del fornitore scelto a `$e->args->html`. La pagina passa l’HTML al frammento del template che visualizza i commenti. Se il valore resta `null`, la pagina prosegue con l’API integrata dei commenti. TelegramComments verifica anche che l’ID del sito sia configurato prima di fornire il markup del widget.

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

Aggiungi i pulsanti renderizzati a `$e->args->buttons` mentre l’API integrata dei commenti prepara un commento per la risposta. I dati del commento sono disponibili nell’array di sola lettura `$e->args->comment`. Il client riceve l’HTML nel campo `extra_buttons` del commento.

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

## Lavorare con i plugin

### addSettings

Dichiara i campi in `$e->args->settings[$this->name]`. Vengono caricati tutti i plugin installati, anche disattivati. Puoi preparare interfaccia e archiviazione.

Ad esempio, TelegramComments usa `SettingsFactory` per definire campi di testo, numeri interi, colori, caselle di controllo e liste a selezione singola e multipla.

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

Modifica le impostazioni filtrate del plugin in fase di salvataggio. `$e->args->settings` è un array piatto di chiavi e valori inviati che il portale salva dopo l’hook. La schermata richiama l’hook per tutti i plugin installati. Verifica `plugin_name` nella richiesta o un’impostazione esclusiva del tuo plugin prima di modificare valori o eseguire altre azioni. DiceBear svuota la propria cache e MainMenu ricava impostazioni aggiuntive dalla richiesta.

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

Registra i file che il caricatore dei plugin deve pubblicare nel tema predefinito. Ogni listener riceve `AssetBuilder` in `$e->args->builder`. `add()` e `addMultiple()` registrano download, `addBundled()` i file inclusi. Il caricatore aggiorna le copie quando data o dimensione cambiano nei percorsi `scripts/light_portal/<plugin_name>`, `css/light_portal/<plugin_name>` e `images/light_portal/<plugin_name>` del tema predefinito. Il nome è in snake_case.

ChessBoard registra script, un foglio di stile e immagini. Carica i file preparati dall'hook che li richiede. Carica i file al bisogno, come Chart con `Theme::loadJavaScriptFile()` in `prepareContent()`. I file radice `style.css` e `script.js` sono raggruppati separatamente per i plugin attivi.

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

## Lavorare con articoli

### frontModes

Registra il servizio articoli in `$e->args->modes` e nel container prima della risoluzione in `FrontPage`. `FrontPage` invia l'hook prima di risolvere il servizio relativo agli articoli. Imposta `$e->args->currentMode` per la richiesta. L’elenco nelle impostazioni deriva separatamente dalle modalità integrate. L’esempio usa SiteList. BlogMode sceglie la modalità per la sola azione blog.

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

Prepara la pagina iniziale appena prima che `FrontPage` visualizzi il layout selezionato. I gestori possono sostituire `$e->args->renderer`, cambiare `$e->args->layout` o aggiornare `$e->args->params`. Possono anche aggiornare lo stato della pagina senza usare l’evento. MainMenu cambia l’etichetta del percorso di navigazione prima del rendering, mentre LatteLayouts e TwigLayouts scelgono un motore di rendering.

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

Registra le estensioni in `portal_layouts`. Usa [frontLayouts](#frontlayouts) per il motore. LatteLayouts condivide `$this->extension` con valore `'.latte'`.

```php
// Inside the LatteLayouts plugin class.
public function layoutExtensions(Event $e): void
{
    $e->args->extensions[] = $this->extension;
}
```

### frontAssets

Prepara le risorse della pagina iniziale e i dettagli delle schede dopo che `FrontPage::prepareArticles()` ha popolato `Utils::$context['lp_frontpage_articles']`. L’hook non riceve argomenti relativi agli articoli. Usa il contesto per aggiornare le schede o caricare risorse per la pagina. Ad esempio, Dragula carica Datastar per consentire il trascinamento delle schede.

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

Per modificare una scheda, riscrivila in `Utils::$context['lp_frontpage_articles'][$id]`. Disqus carica le risorse e aggiorna le schede. FacebookComments aggiunge il markup del numero di commenti e TopicRatingBar aggiunge le valutazioni già presenti nei dati dell’articolo. Il piè di scheda standard mostra l’HTML aggiunto a `['replies']['after']` quando sono attivi i dettagli delle visualizzazioni e dei commenti.

### frontTopics

Personalizza la query per le schede delle discussioni. Personalizza le schede discussione con `$e->args->columns`, `joins`, `params`, `wheres` e `orders`. Aggiungi i join sotto forma di callable che ricevono l'oggetto select. I join e i filtri si applicano sia alla query della scheda che al conteggio totale. Utilizza l'alias `t` per la tabella topics. TopicRatingBar aggiunge qui un join e legge la riga ottenuta in [frontTopicsRow](#fronttopicsrow).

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

Modifica la scheda della discussione prima che il portale la aggiunga all’elenco degli articoli. `$e->args->articles` contiene solo la scheda corrente con chiave `id_topic` e `$e->args->row` contiene la riga di origine. Modifica la scheda sotto la chiave esistente. Per lavorare sull’intero elenco usa [frontAssets](#frontassets).

```php
// Inside the TopicRatingBar plugin class.
public function frontTopicsRow(Event $e): void
{
    $e->args->articles[$e->args->row['id_topic']]['rating'] = empty($e->args->row['total_votes'])
        ? 0 : (number_format($e->args->row['total_value'] / $e->args->row['total_votes']));
}
```

### frontPages

Personalizza la query delle schede delle pagine. L’evento espone gli stessi array di query di [frontTopics](#fronttopics). Usa l’alias `p` per la tabella delle pagine del portale.

### frontPagesRow

Modifica la scheda della pagina prima che il portale la aggiunga all’elenco degli articoli. Come in [frontTopicsRow](#fronttopicsrow), l’evento espone una sola scheda con la sua chiave esistente, `page_id`, e la riga di origine in `$e->args->row`.

### frontBoards

Personalizza la query delle schede delle sezioni del forum. L’evento espone gli stessi array di query di [frontTopics](#fronttopics). Usa l’alias `b` per la tabella delle sezioni del forum.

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

Modifica la scheda della sezione del forum prima che il portale la aggiunga all’elenco degli articoli. Come in [frontTopicsRow](#fronttopicsrow), l’evento espone una sola scheda con la sua chiave esistente, `id_board`, e la riga di origine in `$e->args->row`. FaBoardIcons usa questo hook con i dati selezionati in [frontBoards](#frontboards).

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

## Lavorare con le icone

### prepareIconList

Personalizza l’elenco del selettore di icone prima che venga filtrato in base al termine di ricerca. Aggiungi icone a `$e->args->icons` o sostituisci l’elenco. Puoi anche cambiare `$e->args->template`, il modello `sprintf()` usato per visualizzare ciascuna opzione. L’esempio si basa su LineAwesomeIcons, che mette in cache il proprio elenco in `getIconList()`.

```php
// Inside the LineAwesomeIcons plugin class.
public function prepareIconList(Event $e): void
{
    $laIcons = $this->cache()->remember('all_la_icons', $this->getIconList(...), 30 * 24 * 60 * 60);

    $e->args->icons = array_merge($e->args->icons, $laIcons);
}
```

### prepareIconTemplate

Modifica il markup di `Icon::parse()` per un’icona non vuota. Leggi `$e->args->icon` e aggiorna `$e->args->template`. Per `Icon::get()` o `Icon::all()` usa [changeIconSet](#changeiconset).

### changeIconSet

Associa le chiavi a classi CSS in `$e->args->set`. Ottieni il markup con `Icon::get()` o `Icon::all()` di `LightPortal\Utils\Icon`.

```php
// Inside the Events plugin class.
public function changeIconSet(Event $e): void
{
    $e->args->set['cake']  = 'fas fa-cake-candles';
    $e->args->set['event'] = 'fas fa-calendar-days';
}
```

## Impostazioni Portale

### extendBasicConfig

Aggiungi le definizioni delle impostazioni SMF a `$e->args->configVars` prima che il modulo delle impostazioni di base venga visualizzato o salvato. Usa `tab` per inserire un campo in una delle schede del modulo. BlogMode usa questo hook per aggiungere un permesso di pubblicazione nella scheda dei permessi.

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

Dichiara sezioni e sottosezioni di Light Portal nel centro di amministrazione. `$e->args->areas` contiene le definizioni del menu del portale. Per una nuova sottosezione, usa qui la stessa chiave che usi nell’hook della sezione che registra la funzione per il valore richiesto di `sa`. Gli esempi di importazione qui sotto usano `import_from_ep`.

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

Prepara la sezione dei blocchi prima che invochi la sottoazione selezionata. Aggiungi una funzione invocabile a `$e->args->areas` per gestire una nuova sottoazione oppure prepara il markup per la sezione esistente. AdsBlock aggiunge il suo modulo nascosto a `Utils::$context['insert_after_template']` senza registrare una sottoazione. L’esempio registra il gestore di importazione da EhPortal.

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

Registra un gestore per una sottosezione di Pagine.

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

Registra un gestore per una sottosezione di Categorie.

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

Registra una funzione in `$e->args->areas` prima che il controller dei plugin esegua la sottoazione. PluginMaker registra la funzione `add` di [extendAdminAreas](#extendadminareas).

### extendPluginAreas

Registra funzioni per le sottosezioni dei tag in `$e->args->areas` e rendile visibili con [extendAdminAreas](#extendadminareas). Questo hook viene eseguito prima che il controller dei plugin richiami la sottoazione selezionata. PluginMaker lo utilizza per fornire un gestore per la voce `aggiungi` dichiarata in [extendAdminAreas](#extendadminareas).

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

## Varie

### credits

Attribuisci nella pagina dei crediti del portale un componente usato dal tuo plugin. Salva la voce in `$e->args->links` usando come chiave il nome del plugin.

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

Estendi la ricerca degli allegati SMF per un download. Il risultato `$e->args->attachRequest` è passato per riferimento. Mantieni risultati già impostati e gestisci gli allegati del tuo plugin.

```php
public function downloadRequest(Event $e): void
{
    if ($e->args->attachRequest['id'] === (int) $this->request()->get('attach')) {
        // Some handling
    }
}
```
