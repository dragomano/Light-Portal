---
description: Seznam vseh razpoložljivih portalnih kavljev.
order: 4
---

# Kavlji portala

V razredu vtičnika napiši metodo z imenom kavlja. Parameter `LightPortal\Plugins\Event` omogoča dostop do `$e->args`. Klicatelj uporabi spremenjene podatke, izpis ali učinke, kot je registracija virov. Metode vrnejo `void`.

`...` v primerih vgrajenih vtičnikov označuje izpuščene vrstice.

## Osnovni kavlji.

### init

Po nalaganju konteksta teme inicializiraj vtičnik. Kljuke SMF registriraj z `applyHook()`. Naloži vire ali pripravi kontekst zahtevka.

```php
use Bugo\Compat\User;
use LightPortal\Enums\ForumHook;

// V razredu vtičnika BlogMode.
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

Poveži ime vtičnika v snake_case z oznako v `$e->args->types`. Seznam se uporablja v meniju za ustvarjanje strani. Urejevalnik blokov privzeto omogoči polje vsebine za vrste na seznamu. Izbirnik prikazuje omogočene vtičnike s prevodom `title`. Blok lahko nastavi `content` tudi prek [prepareBlockParams](#prepareblockparams).

Vtičnik Markdown na primer registrira tip `markdown` z oznako `Markdown`.

```php
// V razredu vtičnika Markdown.
public function contentTypes(Event $e): void
{
    $e->args->types[$this->name] = 'Markdown';
}
```

### parseContent

Obdelaj vsebino strani ali bloka glede na njen tip. Preberi tip iz `$e->args->type` in zapiši rezultat v `$e->args->content`. `Content::parse()` vrne rezultat kot navadno besedilo ali označevalno kodo. Obdelovalniki lahko izrišejo svojo obliko zapisa, pretvorijo besedilo ali uporabijo vgrajeni razčlenjevalnik. Markdown izriše svojo obliko zapisa. AdsBlock uporabi vgrajeni dekodirnik HTML.

`Content::parse()` neposredno obdela BBCode, HTML in PHP. Za druge tipe pokliče obdelovalnike, katerih ime vtičnika v zapisu snake_case se ujema s tipom, in poslušalce `BLOCK_OPTIONS` za ta kavelj. Vtičnik bloka lahko obdela svoj tip neodvisno od oblik zapisa strani, registriranih prek [contentTypes](#contenttypes).

Portal obdela vsebino tudi za predoglede strani in blokov, kartice člankov, izseke rezultatov iskanja in pridobivanje slik. Kavelj se zato lahko med enim zahtevkom večkrat izvede za isto vsebino.

```php
use LightPortal\Utils\Content;

// V razredu vtičnika AdsBlock.
public function parseContent(Event $e): void
{
    $e->args->content = Content::parse($e->args->content, 'html');
}
```

### prepareContent

Izpiši vsebino pri praznem polju bloka. `Content::prepare()` jo zajame tudi v predogledu. Dogodek poda `id`, `type`, `cacheTime` (nič v predogledu) in `Params` v `$e->args->parameters`. Uporabi `$e->args->parameters->get('key', $default)` ali dostop kot do polja. UserInfo uporabi [`HasView`](./create-new.md#blade-templates).

```php
use Bugo\Compat\User;

// V razredu vtičnika UserInfo.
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

Nastavi urejevalnik, ko portal pripravlja obrazec bloka ali strani. Podatki obrazca so na voljo v `$e->args->object`. `Editor` določa tipe z `getSupportedContentTypes()` in preverja `object['type']` ali `object['options']['content']`. Zmaga ustrezni urejevalnik z najmanj tipi, pri izenačenju prvi registrirani. Če noben `servesContent()` ne ustreza, se izvedejo poslušalci brez metode. Primer prikazuje, kako EasyMarkdownEditor naloži vire, preden inicializira urejevalnik.

```php
use Bugo\Compat\Lang;
use LightPortal\Assets\ExternalCss;
use LightPortal\Assets\ExternalJs;

// V razredu vtičnika EasyMarkdownEditor.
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

Light Portal pokliče ta kavelj iz `PreCssOutput`, preden SMF izpiše povezave do slogovnih datotek. Za prednalaganje dodaj URL-je v skupno polje `$e->args->styles`. Po izvedbi obdelovalnikov portal za vsak URL izpiše `<link rel="preload" as="style">` in po nalaganju aktivira povezavo kot slogovno datoteko. Primer je iz LineAwesomeIcons.

```php
// V razredu vtičnika LineAwesomeIcons.
public function preloadStyles(Event $e): void
{
    $e->args->styles[] = 'https://cdn.jsdelivr.net/npm/line-awesome@1/dist/line-awesome/css/line-awesome.min.css';
}
```

Obdelovalniki lahko tudi izpišejo oznake, kot so `<link>`, `<style>` ali `<script>`, neposredno v glavi strani.

### addLayerAbove

Izpiši HTML v zgornji polovici `lp_custom` prek `addLayerAbove(): void` ali pokliči upodabljalnik. Kavelj velja za omogočene vtičnike. AdsBlock izbira oglas po strani, forumu ali temi.

### addLayerBelow

Izpiši HTML v spodnji polovici `lp_custom`. Omogočeni vtičniki lahko z [`HasView`](./create-new.md#blade-templates) izpišejo privzeti pogled.

```php
// V razredu vtičnika Dragula.
public function addLayerBelow(): void
{
    if (! $this->canDrag())
        return;

    echo $this->view();
}
```

## Delo z bloki

### prepareBlockParams

V vtičniku bloka zapiši privzete vrednosti možnosti v `$e->args->params`, kot to naredi ArticleList. Dogodek poda tudi vrsto bloka v `$e->args->type`. Dispečer pokliče ustrezni vtičnik bloka in poslušalce `BLOCK_OPTIONS`. Vtičniki s skupnimi možnostmi, na primer HidingBlocks, svoje privzete vrednosti zapišejo v `$e->args->baseParams`. Razdelek za bloke združi obe polji, pri čemer ima `params` prednost.

```php
// V razredu vtičnika ArticleList.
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

V vtičniku bloka dodeli filtre PHP za poslane možnosti v `$e->args->params`. Uporabi ustrezne ključe iz [prepareBlockParams](#prepareblockparams). Vtičnik `BLOCK_OPTIONS` lahko registrira filtre za skupne možnosti v `$e->args->baseParams`, kjer so tudi vgrajeni filtri. Preverjevalnik združi obe polji, pri čemer ima prednost `params`, ter uporabi filtre pri shranjevanju in predogledu.

```php
// V razredu vtičnika ArticleList.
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

Preveri filtrirane `$e->args->data`, tudi `data['options']`, pri shranjevanju in predogledu. Kljuka se izvede za vse vrste blokov, zato preveri tip ali ustrezna polja, preden uporabiš pravila vtičnika. Dodaj ključ v `$e->args->errors` in sporočilo v `$e->args->errorMessages`. Sicer velja `lp_post_error_<key>`.

```php
// V razredu vtičnika AdsBlock.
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

Dodaj kontrole z razredi polj. Tip in vrednosti so v `$e->args->type` in `$e->args->options`.

```php
use LightPortal\Enums\Tab;
use LightPortal\UI\Fields\CheckboxField;
use LightPortal\UI\Fields\RadioField;
use LightPortal\Utils\Str;

// V razredu vtičnika ArticleList.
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

Kljuka se izvede po vstavljanju ali posodobitvi vrstice bloka, preden se shranijo njegovi prevodi in možnosti. `$e->args->item` vsebuje ID bloka. Spremembe v `$e->args->data` lahko vplivajo na preostale zapise. Repozitorij je na tej točki že zapisal osnovno vrstico bloka.

### onBlockRemoving

Počisti podatke pred brisanjem blokov. `$e->args->items` vsebuje ID-je, s katerimi SimpleChat izbriše sporočila.

```php
// V razredu vtičnika SimpleChat.
public function onBlockRemoving(Event $e): void
{
    $delete = $this->sql->delete('lp_simple_chat_messages')
        ->where(['block_id' => $e->args->items]);

    $this->sql->execute($delete);
}
```

## Delo s stranmi

### preparePageParams

Med pripravo obrazca strani dodaj privzete možnosti v `$e->args->params`. Uporabi svoje ključe v skupnem polju, da lahko tudi drugi vtičniki za strani registrirajo svoje privzete vrednosti. Uporabi `$e->args->type`, če so vrednosti odvisne od vrste vsebine strani.

```php
// V razredu vtičnika ExtendedMetaTags.
public function preparePageParams(Event $e): void
{
    $e->args->params['meta_robots'] = '';
    $e->args->params['meta_rating'] = '';
}
```

### validatePageParams

Registriraj filtre PHP za svoje ključe v skupnem polju `$e->args->params`. Če so filtri odvisni od trenutne vrste vsebine, jo preberi iz `$e->args->type`. Preverjevalnik uporabi filtre za poslane možnosti pri zahtevah za shranjevanje in predogled.

```php
// V razredu vtičnika ExtendedMetaTags.
public function validatePageParams(Event $e): void
{
    $e->args->params['meta_robots'] = FILTER_DEFAULT;
    $e->args->params['meta_rating'] = FILTER_DEFAULT;
}
```

### findPageErrors

Preveri `$e->args->data` pri shranjevanju in predogledu ter povezane podatke, npr. priponke ImageUpload. Uporabi `$e->args->errors` in `$e->args->errorMessages` kot pri [findBlockErrors](#findblockerrors).

### preparePageFields

Dodaj razrede polj na `Tab`. Tip in vrednosti sta v `$e->args->type` in `$e->args->options`. Kontekst strani omogoča lastno oznako. ExtendedMetaTags doda `meta_robots` in `meta_rating` na SEO.

```php
use LightPortal\Enums\Tab;
use LightPortal\UI\Fields\VirtualSelectField;

// V razredu vtičnika ExtendedMetaTags.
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

Kljuka se izvede po vstavljanju ali posodobitvi vrstice strani, preden se shranijo prevodi, možnosti in oznake. `$e->args->item` vsebuje ID strani že pri prvem shranjevanju. `$e->args->data` lahko spremeniš. ImageUpload z novim ID-jem shrani priponke in posodobi možnosti strani. IndexNow uporabi to kljuko za obveščanje iskalnikov o ustreznih straneh.

### onCustomPageImport

Prilagodi strani, preden jih selitev uvozi iz baze. Posodobi `$e->args->items` ali posreduj povezane možnosti in komentarje prek `$e->args->params` in `$e->args->comments`. Kljuka se izvede pri uvozu strani iz baze. Pred obdelavo podatkov posamezne selitve preveri, katero poddejanje uvoza je dejavno. TinyPortalMigration preveri `import_from_tp` in obnovi možnosti ter komentarje strani.

```php
// V razredu vtičnika TinyPortalMigration.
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

Počisti podatke pred trajnim izbrisom. `$e->args->items` vsebuje ID-je strani, ki jih uporabnik lahko izbriše. ImageUpload odstrani priponke.

```php
use Bugo\Compat\Attachment;
use Laminas\Db\Sql\Predicate\Expression;

// V razredu vtičnika ImageUpload.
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

Pripravi podatke strani za javni prikaz ali skrbniški obrazec za urejanje. Ob izvedbi kljuke je `PageRepository::prepareData()` že nastavil `can_view` in `can_edit`. Pri javnih zahtevah dejanje strani po tej kljuki preveri dostop. Prilagodi `$e->args->data` ali te podatke uporabi za obdelavo zahtev za posamezno stran. FavoritePages prebere ID strani, da jo doda med priljubljene ali odstrani iz njih. `$e->args->isAuthor` pove, ali je trenutni uporabnik napisal stran.

```php
// V razredu vtičnika FavoritePages.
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

Izpiši oznake v članku pred vsebino. Argumentov strani ni. Uporabi `Utils::$context['lp_page']`.

### afterPageContent

Izpiši oznake v članku takoj za vsebino. Argumentov strani ni. FavoritePages in Reactions uporabita `Utils::$context['lp_page']`.

### commentProviders

Registriraj ponudnika v `$e->args->providers` za **Prikaži komentarje**. Ključ je shranjeni identifikator, vrednost je oznaka. Identifikator se lahko razlikuje od imena vtičnika. TelegramComments uporabi `telegram` tudi v [comments](#comments).

```php
// V razredu vtičnika TelegramComments.
public function commentProviders(Event $e): void
{
    $e->args->providers['telegram'] = 'Telegram';
}
```

### comments

Portal izvede to kljuko na straneh, kjer so komentarji dovoljeni, če je sistem komentarjev omogočen. Izbrano vrednost primerjaj s ključem iz [commentProviders](#commentproviders) in HTML izbranega ponudnika dodeli v `$e->args->html`. Stran posreduje HTML delni predlogi za prikaz komentarjev. Če vrednost ostane `null`, stran nadaljuje obdelavo z vgrajenim API-jem za komentarje. TelegramComments pred posredovanjem kode gradnika preveri tudi nastavitev ID-ja spletnega mesta.

```php
use LightPortal\Utils\Setting;

// V razredu vtičnika TelegramComments.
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

Dodaj izrisane gumbe v `$e->args->buttons`, ko vgrajeni API za komentarje pripravlja komentar za odgovor. Podatki komentarja so v polju `$e->args->comment`, ki je namenjeno samo branju. Odjemalec prejme HTML v polju `extra_buttons` komentarja.

```php
use Bugo\Compat\User;
use Bugo\Compat\Utils;

// V razredu vtičnika Reactions.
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

## Delo z vtičniki

### addSettings

Opiši polja v `$e->args->settings[$this->name]`. Zaslon naloži tudi izključene nameščene vtičnike. Pripraviš lahko vmesnik ali shrambo.

TelegramComments na primer uporablja `SettingsFactory` za besedilna polja, cela števila, barve, potrditvena polja in sezname z enojno ali večkratno izbiro.

```php
use LightPortal\Plugins\SettingsFactory;
use LightPortal\Utils\Str;

// V razredu vtičnika TelegramComments.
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

Prilagodi filtrirane nastavitve vtičnika, ki se shranjuje. `$e->args->settings` je ravno polje poslanih ključev in vrednosti, ki jih portal shrani po izvedbi kavlja. Zaslon vtičnikov izvede kavelj za nameščene vtičnike, zato preveri `plugin_name` v zahtevku ali enolično nastavitev svojega vtičnika, preden spreminjaš vrednosti ali izvedeš druga dejanja. DiceBear počisti predpomnilnik, MainMenu pa iz zahtevka sestavi dodatne nastavitve.

```php
// V razredu vtičnika DiceBear.
public function saveSettings(Event $e): void
{
    if (isset($e->args->settings['replace_missing_avatars'])) {
        $this->cache()->flush();
    }
}
```

### prepareAssets

Registriraj datoteke, ki naj jih nalagalnik vtičnikov objavi v privzeti temi. Vsak poslušalec prejme `AssetBuilder` v `$e->args->builder`. `add()` in `addMultiple()` prijavita prenose, `addBundled()` priložene datoteke. Kopije se osvežijo ob spremembi velikosti ali datuma v `scripts/light_portal/<plugin_name>`, `css/light_portal/<plugin_name>` ali `images/light_portal/<plugin_name>` privzete teme. Ime je v snake_case.

ChessBoard registrira skripte, slogovno datoteko in slike. Naloži vire v potrebnem kavlju, kot Chart z `Theme::loadJavaScriptFile()` v `prepareContent()`. Korenska `style.css` in `script.js` aktivnih vtičnikov se obravnavata ločeno.

```php
// V razredu vtičnika ChessBoard.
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

## Delo z članki

### frontModes

Dodaj storitev člankov v `$e->args->modes` in vsebnik, preden jo `FrontPage` pridobi. Izberi način za zahtevek prek `$e->args->currentMode`. Nastavitve ločeno prikažejo vgrajene načine. Primer je iz SiteList. BlogMode izbere svoj način le za dejanje spletnega dnevnika.

```php
use function LightPortal\app;

// V razredu vtičnika SiteList.
public function frontModes(Event $e): void
{
    $e->args->modes[$this->mode] = SiteArticle::class;

    app()->add(SiteArticle::class);

    $e->args->currentMode = $this->mode;
}
```

### frontLayouts

Pripravi začetno stran tik pred tem, ko `FrontPage` izriše izbrano postavitev. Obdelovalniki lahko zamenjajo `$e->args->renderer`, spremenijo `$e->args->layout` ali posodobijo `$e->args->params`. Stanje strani lahko spremenijo tudi brez dogodka. MainMenu pred izrisom spremeni oznako v navigacijski poti, LatteLayouts in TwigLayouts pa izbereta izrisovalnik.

```php
// V razredu vtičnika LatteLayouts.
public function frontLayouts(Event $e): void
{
    if (! str_contains($e->args->layout, $this->extension))
        return;

    $e->args->renderer = new LatteRenderer();
}
```

### layoutExtensions

Registriraj pripone v `portal_layouts` in poveži upodabljalnik prek [frontLayouts](#frontlayouts). LatteLayouts uporabi `$this->extension` z `'.latte'`.

```php
// V razredu vtičnika LatteLayouts.
public function layoutExtensions(Event $e): void
{
    $e->args->extensions[] = $this->extension;
}
```

### frontAssets

Pripravi vire začetne strani in podrobnosti kartic, ko `FrontPage::prepareArticles()` izpolni `Utils::$context['lp_frontpage_articles']`. Kavelj ne prejme argumentov o člankih. Uporabi kontekst za posodabljanje kartic ali nalaganje virov strani. Dragula na primer naloži Datastar za vlečenje kartic.

```php
use LightPortal\Assets\ExternalJs;

// V razredu vtičnika Dragula.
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

Spremenjeno kartico zapiši nazaj v `Utils::$context['lp_frontpage_articles'][$id]`. Disqus naloži vire in posodobi kartice. FacebookComments doda oznake s številom komentarjev, TopicRatingBar pa ocene, ki so že v podatkih članka. Privzeta noga kartice prikaže HTML, dodan v `['replies']['after']`, če je omogočen prikaz podrobnosti o ogledih in komentarjih.

### frontTopics

Spremeni poizvedbo tem z `$e->args->columns`, `joins`, `params`, `wheres` in `orders`. Funkcije povezav dobijo objekt select. Povezave in filtri veljajo tudi pri štetju. Vzdevek je `t`. TopicRatingBar tukaj doda povezavo in prebere nastalo vrstico v [frontTopicsRow](#fronttopicsrow).

```php
use Laminas\Db\Sql\Select;

// V razredu vtičnika TopicRatingBar.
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

Prilagodi kartico teme, preden jo portal doda na seznam člankov. `$e->args->articles` vsebuje samo trenutno kartico pod ključem `id_topic`, `$e->args->row` pa izvorno vrstico. Uredi kartico pod obstoječim ključem. Za delo s celotnim seznamom uporabi [frontAssets](#frontassets).

```php
// V razredu vtičnika TopicRatingBar.
public function frontTopicsRow(Event $e): void
{
    $e->args->articles[$e->args->row['id_topic']]['rating'] = empty($e->args->row['total_votes'])
        ? 0 : (number_format($e->args->row['total_value'] / $e->args->row['total_votes']));
}
```

### frontPages

Prilagodi poizvedbo za kartice strani. Dogodek izpostavi ista polja poizvedbe kot [frontTopics](#fronttopics). Uporabi vzdevek `p` za tabelo strani portala.

### frontPagesRow

Prilagodi kartico strani, preden jo portal doda na seznam člankov. Tako kot pri [frontTopicsRow](#fronttopicsrow) dogodek izpostavi eno kartico pod obstoječim ključem `page_id` in izvorno vrstico v `$e->args->row`.

### frontBoards

Prilagodi poizvedbo za kartice razdelkov foruma. Dogodek izpostavi ista polja poizvedbe kot [frontTopics](#fronttopics). Uporabi vzdevek `b` za tabelo razdelkov foruma.

```php
// V razredu vtičnika FaBoardIcons.
public function frontBoards(Event $e): void
{
    if (! $this->isBaseModInstalled())
        return;

    $e->args->columns[] = 'b.fabi_icon, b.fabi_color';
}
```

### frontBoardsRow

Prilagodi kartico razdelka foruma, preden jo portal doda na seznam člankov. Tako kot pri [frontTopicsRow](#fronttopicsrow) dogodek izpostavi eno kartico pod obstoječim ključem `id_board` in izvorno vrstico v `$e->args->row`. FaBoardIcons v tej kljuki uporabi podatke, ki jih izbere v [frontBoards](#frontboards).

```php
use Bugo\Compat\Config;
use LightPortal\Utils\Str;

// V razredu vtičnika FaBoardIcons.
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

## Delo z ikonami

### prepareIconList

Prilagodi seznam v izbirniku ikon, preden se filtrira glede na iskalni izraz. Dodaj ikone v `$e->args->icons` ali zamenjaj seznam. Spremeniš lahko tudi `$e->args->template`, predlogo `sprintf()` za izris posamezne možnosti. Primer temelji na LineAwesomeIcons, ki svoj seznam predpomni v `getIconList()`.

```php
// V razredu vtičnika LineAwesomeIcons.
public function prepareIconList(Event $e): void
{
    $laIcons = $this->cache()->remember('all_la_icons', $this->getIconList(...), 30 * 24 * 60 * 60);

    $e->args->icons = array_merge($e->args->icons, $laIcons);
}
```

### prepareIconTemplate

Spremeni oznako iz `Icon::parse()` za neprazno ikono. Preberi `$e->args->icon` in nastavi `$e->args->template`. Za `Icon::get()` ali `Icon::all()` uporabi [changeIconSet](#changeiconset).

### changeIconSet

Poveži ključe ikon z razredi CSS v `$e->args->set`. Pridobi oznako z `Icon::get()` ali `Icon::all()` iz `LightPortal\Utils\Icon`.

```php
// V razredu vtičnika Events.
public function changeIconSet(Event $e): void
{
    $e->args->set['cake']  = 'fas fa-cake-candles';
    $e->args->set['event'] = 'fas fa-calendar-days';
}
```

## Nastavitve portala

### extendBasicConfig

Dodaj definicije nastavitev SMF v `$e->args->configVars`, preden se prikaže ali shrani obrazec osnovnih nastavitev. Z `tab` postavi polje na enega od zavihkov obrazca. BlogMode s to kljuko doda dovoljenje za objavljanje na zavihek z dovoljenji.

```php
use Bugo\Compat\Lang;
use LightPortal\Areas\Configs\BasicConfig;

// V razredu vtičnika BlogMode.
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

Določi razdelke in podrazdelke v meniju Light Portal v skrbniškem središču. `$e->args->areas` vsebuje definicije menija portala. Za nov podrazdelek uporabi isti ključ tukaj in v kljuki razdelka, ki registrira obdelovalnik za zahtevano vrednost `sa`. Spodnji primeri uvoza uporabljajo `import_from_ep`.

```php
use Bugo\Compat\User;
use LightPortal\Utils\Icon;

// V razredu vtičnika EhPortalMigration.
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

Pripravi razdelek blokov, preden izvede izbrano poddejanje. V `$e->args->areas` dodaj klicljivo funkcijo za novo poddejanje ali pripravi označevalno kodo za obstoječi razdelek. AdsBlock doda skriti obrazec v `Utils::$context['insert_after_template']` brez registracije poddejanja. Primer registrira obdelovalnik uvoza iz EhPortal.

```php
use LightPortal\Database\PortalSqlInterface;
use LightPortal\Utils\ErrorHandlerInterface;

use function LightPortal\app;

// V razredu vtičnika EhPortalMigration.
public function extendBlockAreas(Event $e): void
{
    app()->add(BlockImport::class)
        ->addArguments([PortalSqlInterface::class, ErrorHandlerInterface::class]);

    $e->args->areas[self::AREA] = [app(BlockImport::class), 'main'];
}
```

### extendPageAreas

Registriraj obdelovalnik podrazdelka strani.

```php
use LightPortal\Database\PortalSqlInterface;
use LightPortal\Utils\ErrorHandlerInterface;

use function LightPortal\app;

// V razredu vtičnika EhPortalMigration.
public function extendPageAreas(Event $e): void
{
    app()->add(PageImport::class)
        ->addArguments([PortalSqlInterface::class, ErrorHandlerInterface::class]);

    $e->args->areas[self::AREA] = [app(PageImport::class), 'main'];
}
```

### extendCategoryAreas

Registriraj obdelovalnik podrazdelka kategorij.

```php
use LightPortal\Database\PortalSqlInterface;
use LightPortal\Utils\ErrorHandlerInterface;

use function LightPortal\app;

// V razredu vtičnika EhPortalMigration.
public function extendCategoryAreas(Event $e): void
{
    app()->add(CategoryImport::class)
        ->addArguments([PortalSqlInterface::class, ErrorHandlerInterface::class]);

    $e->args->areas[self::AREA] = [app(CategoryImport::class), 'main'];
}
```

### extendTagAreas

Registriraj obdelovalnike podrazdelkov oznak v `$e->args->areas`. V meni jih dodaj prek [extendAdminAreas](#extendadminareas).

### extendPluginAreas

Registriraj funkcijo v `$e->args->areas` pred poddejanjem vtičnikov. PluginMaker registrira `add` iz [extendAdminAreas](#extendadminareas).

```php
use LightPortal\Events\EventDispatcherInterface;

use function LightPortal\app;

// V razredu vtičnika PluginMaker.
public function extendPluginAreas(Event $e): void
{
    app()->add(Handler::class)->addArgument(EventDispatcherInterface::class);

    $e->args->areas['add'] = [app(Handler::class), 'add'];
}
```

## Razno

### credits

Na stran z zaslugami portala dodaj navedbo avtorstva komponente, ki jo uporablja tvoj vtičnik. Vnos shrani v `$e->args->links` pod ključem z imenom vtičnika.

```php
use LightPortal\Enums\License;
use LightPortal\Plugins\CreditsFactory;

// V razredu vtičnika BootstrapIcons.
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

Razširi iskanje priponk SMF za prenos. `$e->args->attachRequest` se poda po referenci. Ohrani obstoječ rezultat in dodaj rezultat le za svoje priponke.

```php
public function downloadRequest(Event $e): void
{
    if ($e->args->attachRequest['id'] === (int) $this->request()->get('attach')) {
        // Obdelaj priponko.
    }
}
```
