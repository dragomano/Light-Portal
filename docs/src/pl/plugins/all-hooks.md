---
description: Lista wszystkich dostępnych haków portalu
order: 4
---

# Haki portalu

Zaimplementuj w klasie wtyczki metodę o nazwie haka. Parametr `LightPortal\Plugins\Event` udostępnia `$e->args`. Portal wykorzystuje zmiany danych, wygenerowany kod lub efekty takie jak rejestracja zasobów. Metody zwracają `void`.

Przykłady pochodzą z dołączonych wtyczek. `...` wskazuje pominięte wiersze.

## Podstawowe haki

### init

Zainicjuj wtyczkę po załadowaniu kontekstu motywu. Rejestruj haki SMF przez `applyHook()`. Możesz załadować zasoby i przygotować kontekst żądania.

```php
use Bugo\Compat\User;
use LightPortal\Enums\ForumHook;

// W klasie wtyczki BlogMode.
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

Przypisz nazwie wtyczki w snake_case etykietę w `$e->args->types`. Z listy korzysta menu tworzenia stron. Edytor bloków domyślnie włącza pole treści dla typów z listy. Wybór bloków pokazuje aktywne wtyczki z tłumaczeniem `title`. Wtyczka bloku może też ustawić `content` przez [prepareBlockParams](#prepareblockparams).

Na przykład wtyczka Markdown rejestruje typ `markdown` z etykietą `Markdown`.

```php
// W klasie wtyczki Markdown.
public function contentTypes(Event $e): void
{
    $e->args->types[$this->name] = 'Markdown';
}
```

### parseContent

Przetwórz treść strony lub bloku zgodnie z jej typem. Odczytaj typ z `$e->args->type` i zapisz wynik w `$e->args->content`. `Content::parse()` zwraca wynikowy ciąg jako zwykły tekst lub znaczniki. Funkcje obsługi mogą renderować własny format, przekształcać tekst lub wywoływać wbudowany parser. Markdown renderuje własny format. AdsBlock korzysta z wbudowanego dekodera HTML.

`Content::parse()` bezpośrednio obsługuje BBCode, HTML i PHP. W przypadku innych typów mechanizm zdarzeń wywołuje funkcje obsługi, których nazwa wtyczki w formacie snake_case odpowiada typowi, oraz funkcje `BLOCK_OPTIONS` nasłuchujące tego haka. Wtyczka bloku może obsługiwać własny typ niezależnie od formatów stron zarejestrowanych przez [contentTypes](#contenttypes).

Portal przetwarza również treść na potrzeby podglądu stron i bloków, kart artykułów, fragmentów wyników wyszukiwania i wyodrębniania obrazów. Dlatego hak może wykonać się kilka razy dla tej samej treści w ramach jednego żądania.

```php
use LightPortal\Utils\Content;

// W klasie wtyczki AdsBlock.
public function parseContent(Event $e): void
{
    $e->args->content = Content::parse($e->args->content, 'html');
}
```

### prepareContent

Wyprowadź treść bloku, jeśli pole treści jest puste. `Content::prepare()` przechwytuje wynik przy wyświetlaniu i podglądzie. Zdarzenie przekazuje `id`, `type`, `cacheTime` (zero w podglądzie) i `Params` w `$e->args->parameters`. Czytaj przez `$e->args->parameters->get('key', $default)` lub jak z tablicy. UserInfo używa [`HasView`](./create-new.md#blade-templates).

```php
use Bugo\Compat\User;

// W klasie wtyczki UserInfo.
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

Skonfiguruj edytor, gdy portal przygotowuje formularz bloku lub strony. Dane formularza są dostępne w `$e->args->object`. `Editor` definiuje typy przez `getSupportedContentTypes()` i może sprawdzać `object['type']` lub `object['options']['content']`. Wybierany jest zgodny edytor o najmniejszej liczbie typów, przy remisie pierwszy zarejestrowany. Gdy brak zgodnego `servesContent()`, wywoływane są procedury bez tej metody. Przykład pokazuje, jak EasyMarkdownEditor ładuje zasoby przed zainicjowaniem edytora.

```php
use Bugo\Compat\Lang;
use LightPortal\Assets\ExternalCss;
use LightPortal\Assets\ExternalJs;

// W klasie wtyczki EasyMarkdownEditor.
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

Light Portal wywołuje ten hak z `PreCssOutput`, zanim SMF wypisze odnośniki do arkuszy stylów. Dodaj adresy URL do współdzielonej tablicy `$e->args->styles`, aby wczytać je z wyprzedzeniem. Po wykonaniu funkcji obsługi portal wypisuje `<link rel="preload" as="style">` dla każdego adresu i aktywuje odnośnik jako arkusz stylów po wczytaniu. Przykład pochodzi z LineAwesomeIcons.

```php
// W klasie wtyczki LineAwesomeIcons.
public function preloadStyles(Event $e): void
{
    $e->args->styles[] = 'https://cdn.jsdelivr.net/npm/line-awesome@1/dist/line-awesome/css/line-awesome.min.css';
}
```

Funkcje obsługi mogą też wypisać znaczniki takie jak `<link>`, `<style>` lub `<script>` bezpośrednio w sekcji nagłówkowej strony.

### addLayerAbove

Wyprowadź znaczniki w górnej części warstwy `lp_custom`. Dla aktywnej wtyczki zaimplementuj `addLayerAbove(): void` lub wywołaj mechanizm renderowania. AdsBlock dobiera pozycję reklamy według strony, działu lub wątku.

### addLayerBelow

Wyprowadź znaczniki w dolnej części warstwy `lp_custom`. Aktywna wtyczka może wyprowadzić domyślny widok przez [`HasView`](./create-new.md#blade-templates).

```php
// W klasie wtyczki Dragula.
public function addLayerBelow(): void
{
    if (! $this->canDrag())
        return;

    echo $this->view();
}
```

## Pracuj z blokami

### prepareBlockParams

Ustaw wartości domyślne w `$e->args->params` jak ArticleList. Typ jest w `$e->args->type`. Wywoływana jest wtyczka bloku i nasłuchujący `BLOCK_OPTIONS`. Wspólne wartości, np. HidingBlocks, trafiają do `$e->args->baseParams`. `params` ma pierwszeństwo.

```php
// W klasie wtyczki ArticleList.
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

We wtyczce bloku zapisz filtry PHP dla przesłanych opcji w `$e->args->params`. Użyj właściwych kluczy z [prepareBlockParams](#prepareblockparams). Wtyczka `BLOCK_OPTIONS` może rejestrować filtry wspólnych opcji w `$e->args->baseParams`, gdzie walidator przechowuje wbudowane filtry. Walidator łączy obie tablice, dając pierwszeństwo `params`, i stosuje filtry przy zapisie i podglądzie.

```php
// W klasie wtyczki ArticleList.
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

Sprawdź przefiltrowane `$e->args->data`, w tym `data['options']`, przy zapisie i podglądzie. Sprawdź typ lub pola, bo hak działa dla wszystkich bloków. Klucze wpisuj w `$e->args->errors`, a komunikaty w `$e->args->errorMessages`. Domyślny przekład to `lp_post_error_<key>`.

```php
// W klasie wtyczki AdsBlock.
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

Dodaj kontrolki klasami pól. Typ i wartości są w `$e->args->type` i `$e->args->options`.

```php
use LightPortal\Enums\Tab;
use LightPortal\UI\Fields\CheckboxField;
use LightPortal\UI\Fields\RadioField;
use LightPortal\Utils\Str;

// W klasie wtyczki ArticleList.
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

Hook działa po wstawieniu lub zaktualizowaniu wiersza bloku, ale przed zapisem jego tłumaczeń i opcji. `$e->args->item` to ID bloku. Zmiany w `$e->args->data` mogą wpłynąć na pozostałe operacje zapisu. Repozytorium zapisało już w tym momencie podstawowy wiersz bloku.

### onBlockRemoving

Usuń dane wtyczki przed usunięciem bloków. `$e->args->items` zawiera ID. SimpleChat usuwa według nich wiadomości.

```php
// W klasie wtyczki SimpleChat.
public function onBlockRemoving(Event $e): void
{
    $delete = $this->sql->delete('lp_simple_chat_messages')
        ->where(['block_id' => $e->args->items]);

    $this->sql->execute($delete);
}
```

## Praca ze stronami

### preparePageParams

Dodaj domyślne opcje strony do `$e->args->params` podczas przygotowywania formularza. Użyj własnych kluczy we wspólnej tablicy, aby inne wtyczki stron również mogły rejestrować swoje wartości domyślne. Jeśli wartości zależą od typu zawartości strony, użyj `$e->args->type`.

```php
// W klasie wtyczki ExtendedMetaTags.
public function preparePageParams(Event $e): void
{
    $e->args->params['meta_robots'] = '';
    $e->args->params['meta_rating'] = '';
}
```

### validatePageParams

Zarejestruj filtry PHP dla własnych kluczy we wspólnej tablicy `$e->args->params`. Jeśli zależą od bieżącego typu zawartości, odczytaj go z `$e->args->type`. Walidator stosuje filtry do przesłanych opcji przy zapisie i podglądzie.

```php
// W klasie wtyczki ExtendedMetaTags.
public function validatePageParams(Event $e): void
{
    $e->args->params['meta_robots'] = FILTER_DEFAULT;
    $e->args->params['meta_rating'] = FILTER_DEFAULT;
}
```

### findPageErrors

Sprawdź dane w `$e->args->data` przy zapisie i podglądzie oraz dodatkowe dane, np. pliki ImageUpload. Zgłoś błędy przez `$e->args->errors` i `$e->args->errorMessages` jak w [findBlockErrors](#findblockerrors).

### preparePageFields

Dodaj pola i przypisz je do `Tab`. Typ i wartości są w `$e->args->type` i `$e->args->options`. Kontekst umożliwia własny kod pól. ExtendedMetaTags dodaje `meta_robots` i `meta_rating` na karcie SEO.

```php
use LightPortal\Enums\Tab;
use LightPortal\UI\Fields\VirtualSelectField;

// W klasie wtyczki ExtendedMetaTags.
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

Hook działa po wstawieniu lub zaktualizowaniu wiersza strony, przed zapisem jej tłumaczeń, opcji i tagów. `$e->args->item` zawiera ID strony już przy pierwszym zapisie. Możesz zmienić `$e->args->data`. ImageUpload używa nowego ID do zapisu załączników i aktualizuje opcje strony. IndexNow używa tego hooka, aby powiadomić wyszukiwarki o stronach spełniających wymagania.

### onCustomPageImport

Dostosuj strony przed importem z bazy podczas migracji. Zmień `$e->args->items` lub przekaż powiązane opcje i komentarze przez `$e->args->params` i `$e->args->comments`. Hook działa przy imporcie stron z bazy, więc przed przetworzeniem danych konkretnej migracji sprawdź aktywną podakcję importu. TinyPortalMigration sprawdza `import_from_tp` i przywraca opcje oraz komentarze stron.

```php
// W klasie wtyczki TinyPortalMigration.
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

Usuń dane przed trwałym usunięciem. `$e->args->items` zawiera ID, które użytkownik ma prawo usunąć. ImageUpload usuwa ich załączniki.

```php
use Bugo\Compat\Attachment;
use Laminas\Db\Sql\Predicate\Expression;

// W klasie wtyczki ImageUpload.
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

Przygotuj dane strony do publicznego wyświetlenia lub formularza edycji w panelu administracyjnym. Gdy działa hook, `PageRepository::prepareData()` uzupełniło już `can_view` i `can_edit`. Przy żądaniach publicznych akcja strony sprawdza dostęp po wywołaniu hooka. Zmień `$e->args->data` lub użyj tych danych do obsługi żądań tej strony. FavoritePages odczytuje ID strony, aby dodać ją do ulubionych lub z nich usunąć. `$e->args->isAuthor` określa, czy bieżący użytkownik jest autorem strony.

```php
// W klasie wtyczki FavoritePages.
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

Wyprowadź znaczniki wewnątrz artykułu przed treścią. Hak nie przyjmuje argumentów strony. Użyj `Utils::$context['lp_page']`.

### afterPageContent

Wyprowadź znaczniki wewnątrz artykułu po treści. Hak nie przyjmuje argumentów strony. FavoritePages i Reactions dobierają kontrolki za pomocą `Utils::$context['lp_page']`.

### commentProviders

Zarejestruj dostawcę w `$e->args->providers` dla opcji **Pokaż komentarze na stronie**. Klucz to zapisany identyfikator, który może różnić się od nazwy wtyczki, a wartość to etykieta. TelegramComments używa `telegram` również w [comments](#comments).

```php
// W klasie wtyczki TelegramComments.
public function commentProviders(Event $e): void
{
    $e->args->providers['telegram'] = 'Telegram';
}
```

### comments

Portal wywołuje ten hook na stronach, które dopuszczają komentarze, gdy system komentarzy jest włączony. Porównaj wybraną wartość z kluczem zarejestrowanym w [commentProviders](#commentproviders) i zapisz HTML wybranego dostawcy w `$e->args->html`. Strona przekazuje HTML do fragmentu szablonu komentarzy. Jeśli pozostanie `null`, strona użyje wbudowanego API komentarzy. TelegramComments przed przekazaniem kodu widżetu sprawdza także, czy ustawiono ID witryny.

```php
use LightPortal\Utils\Setting;

// W klasie wtyczki TelegramComments.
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

Dodaj wyrenderowane przyciski do `$e->args->buttons`, gdy wbudowane API komentarzy przygotowuje komentarz do odpowiedzi. Dane komentarza są dostępne w tablicy `$e->args->comment` tylko do odczytu. Klient otrzymuje HTML w polu `extra_buttons` komentarza.

```php
use Bugo\Compat\User;
use Bugo\Compat\Utils;

// W klasie wtyczki Reactions.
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

## Pracuj ze wtyczkami

### addSettings

Zarejestruj pola w `$e->args->settings[$this->name]`. Ekran ładuje wtyczki zainstalowane, również wyłączone. Tu przygotujesz też interfejs lub magazyn.

Na przykład TelegramComments używa `SettingsFactory` do definiowania pól tekstowych, liczb całkowitych, kolorów, pól wyboru oraz list jednokrotnego i wielokrotnego wyboru.

```php
use LightPortal\Plugins\SettingsFactory;
use LightPortal\Utils\Str;

// W klasie wtyczki TelegramComments.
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

Zmień przefiltrowane ustawienia zapisywanej wtyczki. `$e->args->settings` to płaska tablica przesłanych kluczy i wartości, którą portal zapisuje po wywołaniu hooka. Ekran wtyczek wywołuje go dla zainstalowanych wtyczek. Przed zmianą wartości lub wykonaniem innych działań sprawdź `plugin_name` w żądaniu albo ustawienie charakterystyczne dla twojej wtyczki. DiceBear czyści swoją pamięć podręczną, a MainMenu tworzy dodatkowe ustawienia na podstawie żądania.

```php
// W klasie wtyczki DiceBear.
public function saveSettings(Event $e): void
{
    if (isset($e->args->settings['replace_missing_avatars'])) {
        $this->cache()->flush();
    }
}
```

### prepareAssets

Zarejestruj pliki, które mechanizm ładowania wtyczek ma opublikować w domyślnym motywie. Każdy nasłuchujący dostaje `AssetBuilder` w `$e->args->builder`. `add()` i `addMultiple()` rejestrują pobieranie, `addBundled()` pliki dołączone. Kopie są odświeżane po zmianie daty lub rozmiaru w `scripts/light_portal/<plugin_name>`, `css/light_portal/<plugin_name>` i `images/light_portal/<plugin_name>` w domyślnym motywie. Nazwa ma format snake_case.

ChessBoard rejestruje skrypty, arkusz stylów i obrazy. Ładuj zasoby w miejscu użycia, np. jak Chart przez `Theme::loadJavaScriptFile()` w `prepareContent()`. Główne `style.css` i `script.js` aktywnych wtyczek są przetwarzane oddzielnie.

```php
// W klasie wtyczki ChessBoard.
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

## Pracuj z artykułami

### frontModes

Zarejestruj usługę artykułów w `$e->args->modes` i kontenerze przed jej pobraniem przez `FrontPage`. Ustaw `$e->args->currentMode` dla żądania. Lista w ustawieniach jest budowana oddzielnie z wbudowanych trybów. Przykład pochodzi z SiteList. BlogMode wybiera tryb tylko dla akcji bloga.

```php
use function LightPortal\app;

// W klasie wtyczki SiteList.
public function frontModes(Event $e): void
{
    $e->args->modes[$this->mode] = SiteArticle::class;

    app()->add(SiteArticle::class);

    $e->args->currentMode = $this->mode;
}
```

### frontLayouts

Przygotuj stronę główną tuż przed wyrenderowaniem wybranego układu przez `FrontPage`. Procedury obsługi mogą zastąpić `$e->args->renderer`, zmienić `$e->args->layout` lub zaktualizować `$e->args->params`. Mogą również zmienić stan strony bez korzystania ze zdarzenia. MainMenu przed renderowaniem zmienia etykietę w ścieżce nawigacji, a LatteLayouts i TwigLayouts wybierają silnik renderujący.

```php
// W klasie wtyczki LatteLayouts.
public function frontLayouts(Event $e): void
{
    if (! str_contains($e->args->layout, $this->extension))
        return;

    $e->args->renderer = new LatteRenderer();
}
```

### layoutExtensions

Zarejestruj rozszerzenia plików w `portal_layouts`, a renderowanie przez [frontLayouts](#frontlayouts). LatteLayouts używa `$this->extension` o wartości `'.latte'` w obu hakach.

```php
// W klasie wtyczki LatteLayouts.
public function layoutExtensions(Event $e): void
{
    $e->args->extensions[] = $this->extension;
}
```

### frontAssets

Przygotuj zasoby strony głównej i szczegóły kart po tym, jak `FrontPage::prepareArticles()` wypełni `Utils::$context['lp_frontpage_articles']`. Hak nie otrzymuje argumentów dotyczących artykułów. Użyj kontekstu, aby zmienić karty lub załadować zasoby strony. Na przykład Dragula ładuje Datastar, aby umożliwić przeciąganie kart.

```php
use LightPortal\Assets\ExternalJs;

// W klasie wtyczki Dragula.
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

Zapisz zmienioną kartę z powrotem w `Utils::$context['lp_frontpage_articles'][$id]`. Disqus ładuje zasoby i aktualizuje karty. FacebookComments dodaje znaczniki licznika komentarzy, a TopicRatingBar dodaje oceny dostępne już w danych artykułu. Standardowa stopka karty wyświetla HTML dodany do `['replies']['after']` po włączeniu szczegółów wyświetleń i komentarzy.

### frontTopics

Zmień zapytanie kart wątków przez `$e->args->columns`, `joins`, `params`, `wheres` i `orders`. Funkcja łączenia otrzymuje obiekt select. Połączenia i filtry wpływają na wyniki i liczbę. Alias to `t`. TopicRatingBar dodaje tutaj połączenie i odczytuje uzyskany wiersz w [frontTopicsRow](#fronttopicsrow).

```php
use Laminas\Db\Sql\Select;

// W klasie wtyczki TopicRatingBar.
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

Dostosuj kartę wątku, zanim portal doda ją do listy artykułów. `$e->args->articles` zawiera tylko bieżącą kartę pod kluczem `id_topic`, a `$e->args->row` zawiera wiersz źródłowy. Edytuj kartę pod jej dotychczasowym kluczem. Aby pracować z całą listą, użyj [frontAssets](#frontassets).

```php
// W klasie wtyczki TopicRatingBar.
public function frontTopicsRow(Event $e): void
{
    $e->args->articles[$e->args->row['id_topic']]['rating'] = empty($e->args->row['total_votes'])
        ? 0 : (number_format($e->args->row['total_value'] / $e->args->row['total_votes']));
}
```

### frontPages

Dostosuj zapytanie dla kart stron. Zdarzenie udostępnia te same tablice zapytania co [frontTopics](#fronttopics). Użyj aliasu `p` dla tabeli stron portalu.

### frontPagesRow

Dostosuj kartę strony, zanim portal doda ją do listy artykułów. Podobnie jak w [frontTopicsRow](#fronttopicsrow), zdarzenie udostępnia jedną kartę pod jej dotychczasowym kluczem `page_id`, a w `$e->args->row` wiersz źródłowy.

### frontBoards

Dostosuj zapytanie dla kart działów forum. Zdarzenie udostępnia te same tablice zapytania co [frontTopics](#fronttopics). Użyj aliasu `b` dla tabeli działów forum.

```php
// W klasie wtyczki FaBoardIcons.
public function frontBoards(Event $e): void
{
    if (! $this->isBaseModInstalled())
        return;

    $e->args->columns[] = 'b.fabi_icon, b.fabi_color';
}
```

### frontBoardsRow

Dostosuj kartę działu forum, zanim portal doda ją do listy artykułów. Podobnie jak w [frontTopicsRow](#fronttopicsrow), zdarzenie udostępnia jedną kartę pod jej dotychczasowym kluczem `id_board`, a w `$e->args->row` wiersz źródłowy. FaBoardIcons używa w tym hooku danych wybranych w [frontBoards](#frontboards).

```php
use Bugo\Compat\Config;
use LightPortal\Utils\Str;

// W klasie wtyczki FaBoardIcons.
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

## Pracuj z ikonami

### prepareIconList

Dostosuj listę wyboru ikon przed filtrowaniem na podstawie wyszukiwanej frazy. Dodaj ikony do `$e->args->icons` lub zastąp listę. Możesz także zmienić `$e->args->template`, czyli szablon `sprintf()` używany do wyświetlania każdej opcji. Przykład oparto na LineAwesomeIcons, który buforuje swoją listę w `getIconList()`.

```php
// W klasie wtyczki LineAwesomeIcons.
public function prepareIconList(Event $e): void
{
    $laIcons = $this->cache()->remember('all_la_icons', $this->getIconList(...), 30 * 24 * 60 * 60);

    $e->args->icons = array_merge($e->args->icons, $laIcons);
}
```

### prepareIconTemplate

Zmień wynik `Icon::parse()` dla niepustej ikony. Odczytaj `$e->args->icon`, zapisz `$e->args->template`. Dla `Icon::get()` lub `Icon::all()` użyj [changeIconSet](#changeiconset).

### changeIconSet

Przypisz kluczom klasę CSS w `$e->args->set`. Pobierz wynik przez `Icon::get()` lub `Icon::all()` z `LightPortal\Utils\Icon`.

```php
// W klasie wtyczki Events.
public function changeIconSet(Event $e): void
{
    $e->args->set['cake']  = 'fas fa-cake-candles';
    $e->args->set['event'] = 'fas fa-calendar-days';
}
```

## Ustawienia portalu

### extendBasicConfig

Dodaj definicje ustawień SMF do `$e->args->configVars` przed wyświetleniem lub zapisaniem formularza ustawień podstawowych. Użyj `tab`, aby umieścić pole na jednej z kart formularza. BlogMode używa tego hooka, aby dodać uprawnienie do publikacji na karcie uprawnień.

```php
use Bugo\Compat\Lang;
use LightPortal\Areas\Configs\BasicConfig;

// W klasie wtyczki BlogMode.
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

Zadeklaruj sekcje i podsekcje Light Portal w centrum administracyjnym. `$e->args->areas` zawiera definicje menu portalu. Dla nowej podsekcji użyj tutaj tego samego klucza co w hooku sekcji, który rejestruje funkcję dla żądanej wartości `sa`. Poniższe przykłady importu używają `import_from_ep`.

```php
use Bugo\Compat\User;
use LightPortal\Utils\Icon;

// W klasie wtyczki EhPortalMigration.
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

Przygotuj sekcję bloków, zanim wywoła wybraną podakcję. Dodaj do `$e->args->areas` funkcję obsługującą nową podakcję lub przygotuj kod HTML istniejącej sekcji. AdsBlock dołącza ukryty formularz do `Utils::$context['insert_after_template']` bez rejestracji podakcji. Poniższy przykład rejestruje procedurę importu z EhPortal.

```php
use LightPortal\Database\PortalSqlInterface;
use LightPortal\Utils\ErrorHandlerInterface;

use function LightPortal\app;

// W klasie wtyczki EhPortalMigration.
public function extendBlockAreas(Event $e): void
{
    app()->add(BlockImport::class)
        ->addArguments([PortalSqlInterface::class, ErrorHandlerInterface::class]);

    $e->args->areas[self::AREA] = [app(BlockImport::class), 'main'];
}
```

### extendPageAreas

Zarejestruj obsługę podsekcji stron.

```php
use LightPortal\Database\PortalSqlInterface;
use LightPortal\Utils\ErrorHandlerInterface;

use function LightPortal\app;

// W klasie wtyczki EhPortalMigration.
public function extendPageAreas(Event $e): void
{
    app()->add(PageImport::class)
        ->addArguments([PortalSqlInterface::class, ErrorHandlerInterface::class]);

    $e->args->areas[self::AREA] = [app(PageImport::class), 'main'];
}
```

### extendCategoryAreas

Zarejestruj obsługę podsekcji kategorii.

```php
use LightPortal\Database\PortalSqlInterface;
use LightPortal\Utils\ErrorHandlerInterface;

use function LightPortal\app;

// W klasie wtyczki EhPortalMigration.
public function extendCategoryAreas(Event $e): void
{
    app()->add(CategoryImport::class)
        ->addArguments([PortalSqlInterface::class, ErrorHandlerInterface::class]);

    $e->args->areas[self::AREA] = [app(CategoryImport::class), 'main'];
}
```

### extendTagAreas

Zarejestruj obsługę podsekcji tagów w `$e->args->areas`. Użyj [extendAdminAreas](#extendadminareas), aby pokazać je w menu.

### extendPluginAreas

Zarejestruj funkcję w `$e->args->areas` przed uruchomieniem podakcji wtyczek. PluginMaker rejestruje obsługę `add` z [extendAdminAreas](#extendadminareas).

```php
use LightPortal\Events\EventDispatcherInterface;

use function LightPortal\app;

// W klasie wtyczki PluginMaker.
public function extendPluginAreas(Event $e): void
{
    app()->add(Handler::class)->addArgument(EventDispatcherInterface::class);

    $e->args->areas['add'] = [app(Handler::class), 'add'];
}
```

## Inne

### credits

Dodaj informację o autorstwie komponentu używanego przez wtyczkę na stronie podziękowań portalu. Zapisz wpis w `$e->args->links` pod kluczem z nazwą wtyczki.

```php
use LightPortal\Enums\License;
use LightPortal\Plugins\CreditsFactory;

// W klasie wtyczki BootstrapIcons.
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

Rozszerz wyszukiwanie załączników SMF dla pobierania z portalu. `$e->args->attachRequest` jest przekazywane przez referencję. Zachowaj istniejące wyniki i dodawaj wyniki tylko dla załączników własnej wtyczki.

```php
public function downloadRequest(Event $e): void
{
    if ($e->args->attachRequest['id'] === (int) $this->request()->get('attach')) {
        // Obsłuż załącznik.
    }
}
```
