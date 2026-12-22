---
description: Mevcut tüm portal kancalarının listesi
order: 4
---

# Portal kancaları

Eklenti sınıfında kanca adında bir yöntem tanımlayın. `$e->args` için `LightPortal\Plugins\Event` parametresini kullanın. Portal güncellenen veriyi, işaretlemeyi veya kaynak kaydı gibi etkileri kullanır. Kancalar `void` döndürür.

Örnekler Light Portal'a dahil olan eklentilerden gelir. `...` atlanan satırlardaki yorumları işaretler.

## Temel kancalar

### init

Tema bağlamı yüklendikten sonra eklentiyi başlatın. `applyHook()` ile SMF kancalarını kaydedin. Kaynakları ve istek bağlamını hazırlayın.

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

`$e->args->types` içinde snake_case eklenti adını etiketle eşleyin. Sayfa oluşturma menüsü bu listeyi kullanır. Blok düzenleyici listedeki türler için içerik alanını varsayılan olarak etkinleştirir. Blok seçici `title` çevirisi olan etkin eklentileri gösterir. Bir blok [prepareBlockParams](#prepareblockparams) ile `content` ayarlayabilir.

Örneğin Markdown eklentisi `markdown` türünü `Markdown` etiketiyle kaydeder.

```php
// Inside the Markdown plugin class.
public function contentTypes(Event $e): void
{
    $e->args->types[$this->name] = 'Markdown';
}
```

### parseContent

Sayfa veya blok içeriğini türüne göre işleyin. Türü `$e->args->type` alanından okuyup sonucu `$e->args->content` alanına yazın. `Content::parse()` ortaya çıkan düz metni veya işaretlemeyi döndürür. İşleyiciler özel bir biçimi oluşturabilir, metni dönüştürebilir veya yerleşik bir ayrıştırıcıyı çağırabilir. Markdown kendi biçimini işler. AdsBlock yerleşik HTML çözücüsünü kullanır.

`Content::parse()` BBCode, HTML ve PHP’yi doğrudan işler. Diğer türlerde dağıtıcı, snake_case biçimindeki eklenti adı türle eşleşen işleyicileri ve bu kancanın `BLOCK_OPTIONS` dinleyicilerini çağırır. Bir blok eklentisi kendi türünü [contentTypes](#contenttypes) ile kaydedilen sayfa biçimlerinden bağımsız olarak işleyebilir.

Portal içeriği sayfa ve blok önizlemeleri, yazı kartları, arama sonucu alıntıları ve görselleri ayıklamak için de işler. Bu nedenle kanca bir istek sırasında aynı içerik için birden fazla kez çalışabilir.

```php
use LightPortal\Utils\Content;

// Inside the AdsBlock plugin class.
public function parseContent(Event $e): void
{
    $e->args->content = Content::parse($e->args->content, 'html');
}
```

### prepareContent

İçerik alanı boşsa blok çıktısı üretin. `Content::prepare()` önizleme dahil çıktıyı yakalar. Olay `id`, `type`, `cacheTime` (önizlemede sıfır) ve `$e->args->parameters` içinde `Params` sağlar. Önizlemelerde `cacheTime` sıfırdır. `$e->args->parameters->get('key', $default)` veya dizi erişimini kullanın. UserInfo [`HasView`](./create-new.md#blade-templates) kullanır.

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

Portal blok veya sayfa formunu hazırlarken editörü yapılandırın. Form verileri `$e->args->object` içinde bulunur. `Editor` türleri `getSupportedContentTypes()` ile bildirir, `object['type']` veya `object['options']['content']` ile eşleştirir. En az türü destekleyen uygun editör, eşitlikte ilk kayıt kazanır. Kayıt sırası beraberliği bozar. Uygun `servesContent()` yoksa yöntemi olmayan dinleyiciler çağrılır. Örnek, EasyMarkdownEditor’ın editörü başlatmadan önce kaynaklarını nasıl yüklediğini gösterir.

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

Light Portal bu kancayı SMF stil sayfası bağlantılarını yazdırmadan önce `PreCssOutput` üzerinden çağırır. Önceden yüklemek istediğiniz stil sayfalarının URL’lerini ortak `$e->args->styles` dizisine ekleyin. İşleyiciler çalıştıktan sonra portal her URL için `<link rel="preload" as="style">` yazdırır ve yükleme bitince bağlantıyı stil sayfası olarak etkinleştirir. Örnek LineAwesomeIcons’tan alınmıştır.

```php
// Inside the LineAwesomeIcons plugin class.
public function preloadStyles(Event $e): void
{
    $e->args->styles[] = 'https://cdn.jsdelivr.net/npm/line-awesome@1/dist/line-awesome/css/line-awesome.min.css';
}
```

İşleyiciler `<link>`, `<style>` veya `<script>` gibi etiketleri doğrudan sayfanın başlık bölümüne de yazdırabilir.

### addLayerAbove

`lp_custom` katmanının alt yarısına çıktı ekleyin. Light Portal bu kancayı etkin eklentiler için çalıştırır. Implement `addLayerAbove(): void` and echo the markup or call a renderer directly. AdsBlock uses the current page, board, or topic context to render the matching ad placement.

### addLayerBelow

Output markup when the bottom half of the `lp_custom` template layer renders. Light Portal bu kancayı etkin eklentiler için çalıştırır. A plugin using [`HasView`](./create-new.md#blade-templates) can echo its default view here.

```php
// Inside the Dragula plugin class.
public function addLayerBelow(): void
{
    if (! $this->canDrag())
        return;

    echo $this->view();
}
```

## Bloklarla çalışma

### prepareBlockParams

Bir blok eklentisinde, ArticleList gibi varsayılan seçenekleri `$e->args->params` dizisine yazın. Olay, blok türünü `$e->args->type` alanında da sunar. Dağıtıcı, eşleşen blok eklentisini ve varsa `BLOCK_OPTIONS` dinleyicilerini çağırır. HidingBlocks gibi ortak seçenek ekleyen eklentiler, varsayılanlarını `$e->args->baseParams` alanına yazar. Bloklar bölümü iki diziyi `params` öncelikli olacak şekilde birleştirir.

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

Blok eklentisinde gönderilen seçeneklerin PHP filtrelerini `$e->args->params` alanına atayın. [prepareBlockParams](#prepareblockparams) içindeki ilgili anahtarları kullanın. Bir `BLOCK_OPTIONS` eklentisi ortak seçeneklerin filtrelerini yerleşik filtrelerin de bulunduğu `$e->args->baseParams` alanına kaydedebilir. Doğrulayıcı iki diziyi `params` öncelikli olacak şekilde birleştirir ve filtreleri kaydetme ve önizleme sırasında uygular.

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

Kaydetme ve önizlemede `$e->args->data` içindeki filtrelenmiş verileri ve `data['options']` içindeki özel seçenekleri doğrulayın. Kanca her blok türü için çalışır, bu nedenle eklentiye özgü kuralları uygulamadan önce türü veya ilgili alanları kontrol edin. Hata anahtarlarını `$e->args->errors`, mesajları `$e->args->errorMessages` alanına ekleyin. You can supply a message for that key in `$e->args->errorMessages`. The validator otherwise reads the `lp_post_error_<key>` translation.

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

Alan sınıflarıyla denetimler ekleyin. Tür ve seçenekler `$e->args->type` ve `$e->args->options` içindedir.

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

Kanca, blok satırı eklendikten veya güncellendikten sonra, çeviriler ve seçenekler kaydedilmeden önce çalışır. `$e->args->item` blok kimliğidir. `$e->args->data` değişiklikleri kalan yazma işlemlerini etkileyebilir. Depo bu aşamada bloğun temel satırını zaten kaydetmiştir.

### onBlockRemoving

Bloklar silinmeden verileri temizleyin. Kimlikler `$e->args->items` içindedir. SimpleChat ilişkili mesajları bu kimliklerle siler.

```php
// Inside the SimpleChat plugin class.
public function onBlockRemoving(Event $e): void
{
    $delete = $this->sql->delete('lp_simple_chat_messages')
        ->where(['block_id' => $e->args->items]);

    $this->sql->execute($delete);
}
```

## Sayfalarla çalışma

### preparePageParams

Sayfa formu hazırlanırken varsayılan seçenekleri `$e->args->params` dizisine ekleyin. Diğer sayfa eklentilerinin de varsayılanlarını kaydedebilmesi için ortak dizide kendi anahtarlarınızı kullanın. Varsayılan değerler sayfanın içerik türüne bağlıysa `$e->args->type` alanını kullanın.

```php
// Inside the ExtendedMetaTags plugin class.
public function preparePageParams(Event $e): void
{
    $e->args->params['meta_robots'] = '';
    $e->args->params['meta_rating'] = '';
}
```

### validatePageParams

Kendi anahtarlarınız için PHP filtrelerini ortak `$e->args->params` dizisine kaydedin. Filtreler geçerli içerik türüne bağlıysa türü `$e->args->type` alanından okuyun. Doğrulayıcı, kaydetme ve önizleme isteklerinde filtreleri gönderilen seçeneklere uygular.

```php
// Inside the ExtendedMetaTags plugin class.
public function validatePageParams(Event $e): void
{
    $e->args->params['meta_robots'] = FILTER_DEFAULT;
    $e->args->params['meta_rating'] = FILTER_DEFAULT;
}
```

### findPageErrors

Validate filtered page data from `$e->args->data` on save and preview requests. You can also validate related inputs such as file uploads, as ImageUpload does. [findBlockErrors](#findblockerrors) gibi `$e->args->errors` ve `$e->args->errorMessages` kullanın.

### preparePageFields

Alan sınıflarıyla denetim ekleyin ve `Tab` seçin. Tür ve seçenekler `$e->args->type` ve `$e->args->options` içindedir. Sayfa bağlamı özel işaretleme sağlar. ExtendedMetaTags `meta_robots` ve `meta_rating` alanlarını SEO’ya ekler.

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

Kanca, sayfa satırı eklendikten veya güncellendikten sonra, çeviriler, seçenekler ve etiketler kaydedilmeden önce çalışır. `$e->args->item` ilk kayıtta bile sayfa kimliğini içerir. `$e->args->data` değiştirilebilir. ImageUpload yeni kimlikle ekleri kaydeder ve sayfa seçeneklerini günceller. IndexNow, uygun sayfaları arama motorlarına bildirmek için kancayı kullanır.

### onCustomPageImport

Geçiş sırasında sayfalar veritabanından içe aktarılmadan önce onları düzenleyin. `$e->args->items` alanını güncelleyin veya ilgili seçenekleri ve yorumları `$e->args->params` ve `$e->args->comments` üzerinden iletin. Bu kanca, sayfalar veritabanından içe aktarılırken çalışır. Belirli bir geçişe özgü verileri işlemeden önce etkin içe aktarma alt eylemini kontrol edin. TinyPortalMigration, `import_from_tp` alt eylemini kontrol eder ve sayfa seçenekleriyle yorumları geri yükler.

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

Kalıcı silmeden önce verileri temizleyin. `$e->args->items` kullanıcının silebildiği kimliklerdir. ImageUpload ilgili ekleri kaldırır.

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

Sayfa verilerini herkese açık gösterim veya yönetici düzenleme formu için hazırlayın. Kanca çalıştığında `PageRepository::prepareData()`, `can_view` ve `can_edit` alanlarını zaten doldurmuştur. Herkese açık isteklerde sayfa eylemi erişimi bu kancadan sonra denetler. `$e->args->data` alanını düzenleyin veya sayfaya özgü istekleri işlemek için kullanın. FavoritePages, sayfayı favorilere eklemek veya çıkarmak için sayfa kimliğini okur. `$e->args->isAuthor`, geçerli kullanıcının sayfayı yazıp yazmadığını belirtir.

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

Yazı içinde içerikten önce çıktı üretin. Sayfa argümanı yoktur. `Utils::$context['lp_page']` değerini kullanın.

### afterPageContent

Yazı içinde içerikten hemen sonra çıktı üretin. Sayfa argümanı yoktur. FavoritePages ve Reactions `Utils::$context['lp_page']` ile denetimleri seçer.

### commentProviders

Sağlayıcıyı **Sayfa yorumlarını göster** için `$e->args->providers` içinde kaydedin. Anahtar kayıtlı kimlik, değer etikettir. Kimlik eklenti adından farklı olabilir. TelegramComments `telegram` anahtarını [comments](#comments) içinde de kullanır.

```php
// Inside the TelegramComments plugin class.
public function commentProviders(Event $e): void
{
    $e->args->providers['telegram'] = 'Telegram';
}
```

### comments

Yorum sistemi etkinse portal bu kancayı yorumlara izin verilen sayfalarda çalıştırır. Seçilen değeri [commentProviders](#commentproviders) içinde kaydettiğiniz anahtarla karşılaştırın ve seçilen sağlayıcının HTML kodunu `$e->args->html` alanına atayın. Sayfa bu HTML kodunu görüntülenmesi için yorum şablon parçasına iletir. Değer `null` kalırsa sayfa yerleşik yorum API’sini kullanmaya devam eder. TelegramComments, bileşenin HTML kodunu vermeden önce site kimliğinin yapılandırılmış olmasını da denetler.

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

Yerleşik yorum API’si yanıt için bir yorum hazırlarken oluşturulan düğmeleri `$e->args->buttons` alanına ekleyin. Yorum verileri salt okunur `$e->args->comment` dizisindedir. HTML, yorumun `extra_buttons` alanında istemciye gönderilir.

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

## Eklentilerle çalışma

### addSettings

Alanları `$e->args->settings[$this->name]` içinde bildirin. Ekran devre dışı olanlar dahil kurulu eklentileri yükler. Arayüz ve depolama da hazırlanabilir.

Örneğin TelegramComments, metin, tam sayı, renk, onay kutusu, tekli seçim ve çoklu seçim alanlarını tanımlamak için `SettingsFactory` kullanır.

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

Kaydedilen eklentinin süzülmüş ayarlarını düzenleyin. `$e->args->settings`, portalın kancadan sonra kaydettiği, gönderilmiş anahtar ve değerlerin düz dizisidir. Eklenti ekranı kurulu eklentiler için bu kancayı çağırır. Değerleri değiştirmeden veya başka bir işlem yapmadan önce istekteki `plugin_name` alanını ya da eklentinize özgü bir ayarı denetleyin. DiceBear önbelleğini temizler, MainMenu ise istekten ek ayarlar oluşturur.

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

Eklenti yükleyicisinin varsayılan temada yayımlaması gereken dosyaları kaydedin. Her dinleyici `$e->args->builder` içinde `AssetBuilder` alır. `add()` ve `addMultiple()` indirmeleri, `addBundled()` paket içi dosyaları kaydeder. Kopyalar boyut veya tarih değişince varsayılan temadaki `scripts/light_portal/<plugin_name>`, `css/light_portal/<plugin_name>` ve `images/light_portal/<plugin_name>` yollarında yenilenir. Ad snake_case biçimindedir.

ChessBoard betikleri, bir stil sayfasını ve görselleri kaydeder. Load prepared files from the hook that needs them. Chart gibi `prepareContent()` içinden `Theme::loadJavaScriptFile()` kullanarak yükleyin. Etkin eklentilerin kök `style.css` ve `script.js` dosyaları ayrıca paketlenir.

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

## Makalelerle çalışma

### frontModes

Register the article service for a custom mode in `$e->args->modes` and make it available through the service container. `FrontPage` dispatches the hook before resolving the article service. `$e->args->currentMode` ile istek kipini seçin. Ayar listesi yerleşik kiplerden ayrı oluşturulur. Örnek SiteList’ten alınmıştır. BlogMode kendi kipini yalnız blog eyleminde seçer.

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

`FrontPage` seçilen düzeni oluşturmadan hemen önce ana sayfayı hazırlayın. İşleyiciler `$e->args->renderer` alanını değiştirebilir, `$e->args->layout` alanını düzenleyebilir veya `$e->args->params` alanını güncelleyebilir. Olayı kullanmadan sayfa durumunu da güncelleyebilirler. MainMenu, görüntülemeden önce gezinme yolundaki etiketi değiştirir. LatteLayouts ve TwigLayouts ise bir görüntüleyici seçer.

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

`portal_layouts` uzantılarını kaydedin. Oluşturucuyu [frontLayouts](#frontlayouts) ile ekleyin. LatteLayouts `'.latte'` değerli `$this->extension` kullanır.

```php
// Inside the LatteLayouts plugin class.
public function layoutExtensions(Event $e): void
{
    $e->args->extensions[] = $this->extension;
}
```

### frontAssets

`FrontPage::prepareArticles()`, `Utils::$context['lp_frontpage_articles']` dizisini doldurduktan sonra ana sayfa kaynaklarını ve kart ayrıntılarını hazırlayın. Kanca yazı argümanı almaz. Kartları güncellemek veya sayfa kaynaklarını yüklemek için bağlamı kullanın. Örneğin Dragula, kartların sürüklenebilmesi için Datastar’ı yükler.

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

Değiştirdiğiniz kartı `Utils::$context['lp_frontpage_articles'][$id]` alanına geri yazın. Disqus kaynakları yükler ve kartları günceller. FacebookComments yorum sayısının işaretlemesini, TopicRatingBar ise yazı verilerindeki mevcut puanları ekler. Görüntülenme ve yorum ayrıntıları etkinse standart kart altbilgisi `['replies']['after']` alanına eklenen HTML’yi gösterir.

### frontTopics

Bölüm kartı sorgusunu [frontTopics](#fronttopics) gibi ayarlayın. Konu sorgusunu `$e->args->columns`, `joins`, `params`, `wheres` ve `orders` ile değiştirin. Birleştirme işlevi select nesnesini alır. Joins and filters apply to both the card query and the total count. Use the `t` alias for the topics table. TopicRatingBar burada bir birleştirme ekler ve elde edilen satırı [frontTopicsRow](#fronttopicsrow) içinde okur.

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

Portal konu kartını makale listesine eklemeden önce kartı düzenleyin. `$e->args->articles` yalnızca geçerli kartı `id_topic` anahtarıyla içerir. `$e->args->row` kaynak satırı içerir. Kartı mevcut anahtarı altında düzenleyin. Listenin tamamı için [frontAssets](#frontassets) kullanın.

```php
// Inside the TopicRatingBar plugin class.
public function frontTopicsRow(Event $e): void
{
    $e->args->articles[$e->args->row['id_topic']]['rating'] = empty($e->args->row['total_votes'])
        ? 0 : (number_format($e->args->row['total_value'] / $e->args->row['total_votes']));
}
```

### frontPages

Sayfa kartları için sorguyu özelleştirin. Olay, [frontTopics](#fronttopics) ile aynı sorgu dizilerini sunar. Portal sayfaları tablosu için `p` takma adını kullanın.

### frontPagesRow

Portal sayfa kartını makale listesine eklemeden önce kartı düzenleyin. [frontTopicsRow](#fronttopicsrow) gibi bu olay, mevcut `page_id` anahtarıyla tek bir kartı ve `$e->args->row` alanında kaynak satırı sunar.

### frontBoards

Forum bölümü kartları için sorguyu özelleştirin. Olay, [frontTopics](#fronttopics) ile aynı sorgu dizilerini sunar. Forum bölümleri tablosu için `b` takma adını kullanın.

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

Portal forum bölümü kartını makale listesine eklemeden önce kartı düzenleyin. [frontTopicsRow](#fronttopicsrow) gibi bu olay, mevcut `id_board` anahtarıyla tek bir kartı ve `$e->args->row` alanında kaynak satırı sunar. FaBoardIcons bu kancayı [frontBoards](#frontboards) içinde seçtiği verilerle kullanır.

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

## İkonlarla çalışma

### prepareIconList

Simge seçicinin listesini arama terimine göre süzülmeden önce özelleştirin. `$e->args->icons` dizisine simgeler ekleyin veya listeyi değiştirin. Her seçeneği görüntülemek için kullanılan `sprintf()` şablonu `$e->args->template` alanından değiştirilebilir. Örnek, listesini `getIconList()` içinde önbelleğe alan LineAwesomeIcons’a dayanır.

```php
// Inside the LineAwesomeIcons plugin class.
public function prepareIconList(Event $e): void
{
    $laIcons = $this->cache()->remember('all_la_icons', $this->getIconList(...), 30 * 24 * 60 * 60);

    $e->args->icons = array_merge($e->args->icons, $laIcons);
}
```

### prepareIconTemplate

`Icon::parse()` çıktısını boş olmayan simgeler için ayarlayın. `$e->args->icon` okuyup `$e->args->template` değiştirin. `Icon::get()` veya `Icon::all()` için [changeIconSet](#changeiconset) kullanın.

### changeIconSet

`$e->args->set` içinde simge anahtarlarını CSS sınıflarına eşleyin. İşaretlemeyi `LightPortal\Utils\Icon` sınıfındaki `Icon::get()` veya `Icon::all()` ile alın.

```php
// Inside the Events plugin class.
public function changeIconSet(Event $e): void
{
    $e->args->set['cake']  = 'fas fa-cake-candles';
    $e->args->set['event'] = 'fas fa-calendar-days';
}
```

## Portal ayarları

### extendBasicConfig

Temel ayarlar formu görüntülenmeden veya kaydedilmeden önce SMF ayar tanımlarını `$e->args->configVars` alanına ekleyin. Formdaki bir alana sekme atamak için `tab` kullanın. BlogMode bu kancayla izinler sekmesine bir paylaşım izni ekler.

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

Yönetim merkezinde Light Portal altında bölümleri ve alt bölümleri tanımlayın. `$e->args->areas` portalın menü tanımlarını içerir. Yeni bir alt bölüm için burada ve istenen `sa` değeri için işlevi kaydeden bölüm kancasında aynı anahtarı kullanın. Aşağıdaki içe aktarma örnekleri `import_from_ep` kullanır.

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

Bloklar bölümü seçilen alt eylemi çağırmadan önce bölümü hazırlayın. Yeni bir alt eylemi işlemek için `$e->args->areas` alanına çağrılabilir bir işlev ekleyin veya mevcut bölümün işaretlemesini hazırlayın. AdsBlock, alt eylem kaydetmeden gizli formunu `Utils::$context['insert_after_template']` alanına ekler. Aşağıdaki örnek EhPortal içe aktarma işleyicisini kaydeder.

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

Sayfalar alt bölümü için işleyici kaydedin.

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

Kategoriler alt bölümü için işleyici kaydedin.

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

Etiket alt bölümleri için `$e->args->areas` içinde işleyiciler kaydedin. Menü için [extendAdminAreas](#extendadminareas) kullanın.

### extendPluginAreas

Eklenti alt eyleminden önce `$e->args->areas` içine işlev kaydedin. This hook runs before the Plugins controller calls the selected subaction. PluginMaker, [extendAdminAreas](#extendadminareas) içindeki `add` girişinin işleyicisini kaydeder.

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

## Çeşitli

### credits

Eklentinizin kullandığı bir bileşenin sahibini portalın katkıda bulunanlar sayfasında belirtin. Kaydı `$e->args->links` alanına eklenti adını anahtar olarak kullanarak ekleyin.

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

İndirmeler için SMF ek aramasını genişletin. `$e->args->attachRequest` başvuru ile aktarılır. Mevcut sonucu koruyun ve yalnız eklentinizin işlediği ekleri sağlayın.

```php
public function downloadRequest(Event $e): void
{
    if ($e->args->attachRequest['id'] === (int) $this->request()->get('attach')) {
        // Some handling
    }
}
```
