---
description: Eklenti oluşturma arayüzünün kısa açıklaması
order: 2
---

# Eklenti ekle

Eklentiler, Light Portal'ın yeteneklerini genişleten uzantılardır. Kendi eklentinizi oluşturmak için aşağıdaki talimatları izleyin.

## PluginType numaralandırması

`PluginAttribute` içinde `PluginType` değerlerini kullanın. `type` alanına bir değer veya dizi verin. Tür belirtilmemiş ve devralınmamışsa `PluginType::OTHER` kullanılır.

```php
use LightPortal\Enums\PluginType;
use LightPortal\Plugins\Plugin;
use LightPortal\Plugins\PluginAttribute;

#[PluginAttribute(type: PluginType::PARSER)]
class MyFormat extends Plugin
{
    // contentTypes ve parseContent kancalarını burada uygulayın.
}
```

Kullanılabilir PluginType değerleri

- `PluginType::ARTICLE` - Makale içeriğini işlemek için
- `PluginType::BLOCK` - Bloklar için
- `PluginType::BLOCK_OPTIONS` - Blok seçenekleri için
- `PluginType::COMMENT` - Yorum sistemleri için
- `PluginType::EDITOR` - Editörler için
- `PluginType::FRONTPAGE` - Ön sayfa düzenlemeleri için
- `PluginType::GAMES` - Oyunlar için
- `PluginType::ICONS` - Simge kütüphaneleri için
- `PluginType::IMPEX` - İçe/dışa aktarım için
- `PluginType::OTHER` - Varsayılan tür (atlanabilir)
- `PluginType::PAGE_OPTIONS` - Sayfa seçenekleri için
- `PluginType::PARSER` - İşleyiciler için
- `PluginType::SEO` - SEO için
- `PluginType::SSI` - SSI işlevli bloklar için

`Block`, `Editor`, `GameBlock` veya `SSIBlock` sınıflarını genişleten eklentiler için tür kalıtım yoluyla otomatik olarak aktarılır ve özel olarak belirtilmesi gerekmez.

## Oyun bloklarını derleme

Light Portal, `@dragomano/memory-game` ve `@dragomano/chess-board` paketlerini `pnpm-lock.yaml` dosyasındaki sürümlerde kurar. Arayüzler [Memory](https://github.com/dragomano/memory-game) ve [ChessBoard](https://github.com/dragomano/chess-board) depolarında geliştirilir.

Bağımlılıkları kurmak ve forum dosyalarını derlemek için Light Portal deposunun kökünde şu komutları çalıştırın.

```sh
pnpm install --frozen-lockfile
pnpm run build:apps
```

Derleme portal bağdaştırıcılarıyla oyunları birleştirerek `src/Sources/LightPortal/Plugins/Memory` ve `src/Sources/LightPortal/Plugins/ChessBoard` dizinlerine yazar. ChessBoard stil dosyası, SVG grafikleri, Stockfish worker’ı ve WASM dosyasını içerir.

Elle güncellerken derlenen dosyaları ve ilgili PHP değişikliklerini forumdaki `Sources/LightPortal` altında eşleşen yollara kopyalayın. Eklentiler dosyaları [`addBundled()`](./all-hooks.md#prepareassets) ile kaydeder. Etkin eklentiler yüklenirken varsayılan temadaki kopyalar yenilenir.

Oyun metinleri ilgili deponun `locales/` dizinindeki JSON dosyalarındadır. Eklenti adları, açıklamaları ve blok ayarı etiketleri PHP eklentilerinin `langs/` dosyalarındadır. Portal, arayüzleri başlatırken güncel dili ve blok ayarlarını iletir.

:::info Not

**PluginMaker** eklentisini kurup etkinleştirin ve iskelet oluşturmak için **Portal → Eklentiler → Eklenti ekle** bölümünü açın.

![PluginMaker ile yeni eklenti oluşturma](create_plugin.png)

Boş veya alınmış eklenti adı gibi doğrulama hataları sayfa yeniden yüklenmeden formun hemen üstünde görünür.

:::

## Eklenti türünü seçme

Şu anda aşağıdaki eklenti türleri mevcuttur:

| Türü                            |                                                                                                                         Açıklama |
| ------------------------------- | -------------------------------------------------------------------------------------------------------------------------------: |
| `block`                         |                                                                Portal için yeni blok türleri ekleyen eklentiler. |
| `ssi`                           |                 Veri almak için SSI fonksiyonlarını kullanan eklentiler (genellikle bloklar). |
| `editor`                        |                                           Farklı içerik türleri için üçüncü taraf bir editör ekleyen eklentiler. |
| `comment`                       |                                       Yerleşik olanın yerine üçüncü taraf bir yorum widget'ı ekleyen eklentiler. |
| `parser`                        |                                         Sayfaların ve blokların içeriği için ayrıştırıcıyı uygulayan eklentiler. |
| `article`                       |                                              Ana sayfadaki makale kartlarının içeriğini işlemek için eklentiler. |
| `frontpage`                     |                                                              Portalın ana sayfasını değiştirmek için eklentiler. |
| `impex`                         |                                            Çeşitli portal öğelerini içe aktarma ve dışa aktarma için eklentiler. |
| `block_options`, `page_options` |      Eklentiler, ilgili varlık (blok veya .sayfa) için ek parametreler ekler. |
| `icons`                         | Arayüz öğelerini değiştirmek veya blok başlıklarında kullanmak için yeni simge kütüphaneleri ekleyen eklentiler. |
| `seo`                           |                                                                  Forumu ağda görünürlüğünü etkileyen eklentiler. |
| `other`                         |                                                              Yukarıdaki kategorilerle ilgili olmayan eklentiler. |
| `games` | Genellikle oyun bloğu ekleyen eklentiler. |

## Eklenti dizini oluşturma

Eklenti dosyalarınız için `/Sources/LightPortal/Plugins` içinde ayrı bir klasör oluşturun. Örneğin, eklentinizin adı `HelloWorld` ise, klasör yapısı şu şekilde olmalıdır:

```
...(Plugins)
└── HelloWorld/
    ├── langs/
    │   ├── english.php
    │   └── index.php
    ├── index.php
    └── HelloWorld.php
```

`index.php` dosyası diğer eklentilerin klasörlerinden kopyalanabilir. `HelloWorld.php` dosyası eklenti mantığını içerir:

```php:line-numbers {16}
<?php declare(strict_types=1);

namespace LightPortal\Plugins\HelloWorld;

use LightPortal\Plugins\Plugin;
use LightPortal\Plugins\PluginAttribute;

if (! defined('LP_NAME'))
    die('No direct access...');

#[PluginAttribute(icon: 'fas fa-globe')]
class HelloWorld extends Plugin
{
    public function init(): void
    {
        echo 'Hello world!';
    }

    // Diğer kancalar ve özel metotlar
}

```

## Eklenti ayarları ve çevirileri

Kayıtlı ayarları `$this->context` üzerinden okuyun. Alanları [addSettings](./all-hooks.md#addsettings) kancasında kaydedin ve eksik ayarların varsayılanlarını `$this->addDefaultValues()` ile yazın.

`langs/` içindeki her dosya bir çeviri dizisi döndürür. Portal önce `langs/english.php` dosyasını yükler, sonra kullanıcının dilindeki çevirileri uygular. Sonuç eklenti içinde `$this->txt` üzerinden okunur.

Etiketleri ve notları biçimlendirmek için `getDisplayTexts()` yöntemini yeniden tanımlayın. `parent::getDisplayTexts()` ile başlayın ve güncel diziyi döndürün. Ayrı bir işleyici ayarları `app(ConfigHandler::class)->get($pluginName)` ile, çevirileri `app(LangHandler::class)->get($pluginName)` ile okuyabilir. İki hizmet de `LightPortal\Plugins` içindedir. `$pluginName` snake_case biçimindedir.

Şablonlara ayarları veya çevirileri görünüm parametresi olarak geçirin. Blade örneği çevirileri `$pluginTxt` olarak geçirir.

Ayrıştırıcıları [contentTypes](./all-hooks.md#contenttypes), yorum sağlayıcılarını [commentProviders](./all-hooks.md#commentproviders) ile kaydedin.

## SSI

Eğer eklenti, SSI fonksiyonlarını kullanarak herhangi bir veri almak gerekiyorsa, yerleşik `getFromSsi(string $function, ...$params)` metodunu kullanın. Parametre olarak `$function` değişkenine **SSI.php** dosyasında bulunan fonksiyonlardan birinin adını, `ssi_` ön ekini eklemeden geçmelisiniz. Örneğin:

```php:line-numbers {17}
<?php declare(strict_types=1);

namespace LightPortal\Plugins\TopTopics;

use LightPortal\Plugins\Event;
use LightPortal\Plugins\PluginAttribute;
use LightPortal\Plugins\SsiBlock;

if (! defined('LP_NAME'))
    die('No direct access...');

#[PluginAttribute(icon: 'fas fa-star')]
class TopTopics extends SsiBlock
{
    public function prepareContent(Event $e): void
    {
        $data = $this->getFromSSI('topTopics', 'views', 10, 'array');

        if ($data) {
            var_dump($data);
        } else {
            echo '<p>No top topics found.</p>';
        }
    }
}
```

## Blade şablonları {#blade-templates}

Eklenti Blade sözdizimiyle yazılmış bir şablon kullanabilir. Aşağıda bir örnek yer alıyor.

```php:line-numbers {16,20}
<?php declare(strict_types=1);

namespace LightPortal\Plugins\Calculator;

use LightPortal\Plugins\Event;
use LightPortal\Plugins\PluginAttribute;
use LightPortal\Plugins\Block;
use LightPortal\Utils\Traits\HasView;

if (! defined('LP_NAME'))
    die('No direct access...');

#[PluginAttribute(icon: 'fas fa-calculator')]
class Calculator extends Block
{
    use HasView;

    public function prepareContent(Event $e): void
    {
        echo $this->view(params: ['id' => $e->args->id, 'pluginTxt' => $this->txt]);
    }
}
```

**Talimatlar**

1. Yoksa eklenti dizininde `views` alt dizinini oluşturun.
2. `langs/english.php` dosyasında `title` çevirisini tanımlayın.
3. `views/default.blade.php` dosyasını aşağıdaki içerikle oluşturun.

```blade
<div class="some-class-{{ $id }}">
    {{ $pluginTxt['title'] }}
</div>

<style>
/* CSS kodunuz */
</style>

<script>
// JavaScript kodunuz
</script>
```

## Composer

Eklentiniz, Composer aracılığıyla kurulan üçüncü taraf kütüphaneleri kullanabilir. Gerekli bağımlılıkları içeren `composer.json` dosyasının eklenti dizininde bulunduğundan emin olun. Eklentinizi yayınlamadan önce, komut satırında eklenti dizinini açın ve şu komutu çalıştırın: `composer install --no-dev -o`. Bunun ardından, eklenti dizininin tamamı SMF için ayrı bir modifikasyon olarak paketlenebilir (örneğin **PluginMaker** paketine bakın).

Örneğin:

::: code-group

```php:line-numbers {15} [CarbonDate.php]
<?php declare(strict_types=1);

namespace LightPortal\Plugins\CarbonDate;

use Carbon\Carbon;
use LightPortal\Plugins\Plugin;

if (! defined('LP_NAME'))
    die('No direct access...');

class CarbonDate extends Plugin
{
    public function init(): void
    {
        require_once __DIR__ . '/vendor/autoload.php';

        $date = Carbon::now()->format('l, F j, Y \a\t g:i A');

        echo 'Current date and time: ' . $date;
    }
}
```

```json [composer.json]
{
    "require": {
      "nesbot/carbon": "^3.0"
    },
    "config": {
      "optimize-autoloader": true,
      "platform": {
        "php": "8.2"
      }
    }
}
```
:::
