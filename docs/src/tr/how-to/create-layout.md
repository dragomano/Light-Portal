---
description: Light Portal'ın şablon sistemi, Blade şablonlama, düzenler ve temalar hakkında kapsamlı rehber
---

# Özel düzenler oluşturun

Light Portal, Laravel'in Blade şablon motorunun tek başına uyarlaması olan [BladeOne](https://github.com/EFTEC/BladeOne) tabanlı, esnek bir şablon sistemi kullanır. Bu sistem portalınızın yapısını ve görünümünü düzenler, temalar ve tekrar kullanılabilir bileşenlerle özelleştirmenizi sağlar.

## Şablon sistemi

### Blade şablon motoru

Blade, PHP ve HTML'yi karıştırmak için okunaklı ve temiz söz dizimi sağlayan güçlü bir şablon motorudur. Temel özellikler:

- **Şablon Kalıtımı**: Düzen hiyerarşileri oluşturmak için `@extends` ve `@section` yönergelerini kullanın
- **Includes**: Bileşenleri `@include` yönergesiyle tekrar kullanın
- **Kontrol Kalıpları**: `@if`, `@foreach`, `@while` vb. PHP-tarzı sözdizimi.

Blade işaretleme ile ilgili ayrıntılı bilgiyi [burada](https://github.com/EFTEC/BladeOne/wiki/Template-variables) görebilirsiniz.

### Düzenler

Düzenler ön sayfanızın genel yapısını belirler. `/Themes/default/LightPortal/layouts/` içerisinde yer alır ve ön sayfa makalelerinin nasıl düzenlendiğini belirler. Örnek olarak:

- `default.blade.php` - Standart ızgara düzeni
- `simple.blade.php` - Minimalist tasarım
- `modern.blade.php` - Çağda stillendirme
- `featured_grid.blade.php` - Vurgulanmış içerik ızgarası
- `journal.blade.php` - Öne çıkan yazılar ve ardından listenin geri kalanı
- `chronicle.blade.php` - Tarihe göre gruplandırılmış yazılar

### Parçalı

`/Themes/default/LightPortal/layouts/partials/` içerisinde saklanan tekrar kullanılabilir şablon bileşenleri:

- `base.blade.php` - Ana düzen sarmalayıcısı
- `card.blade.php` - Makale kartı şablonu
- `pagination.blade.php` - Sayfa gezintisi
- `image.blade.php` - Görsel gösterim bileşeni

### Şablonlar ve varlıklar

- `/Themes/default/LightPortal`: Portal şablon dosyaları
- `/languages/LightPortal`: Yerelleştirme dosyaları
- `/css/light_portal`: CSS geliştirmeleri
- `/scripts/light_portal`: JavaScript geliştirmeleri

## Düzen örneği

Mevcut ön sayfa düzenlerine ek olarak, her zaman kendi düzeninizi ekleyebilirsiniz.

`/Themes/default/portal_layouts` dizininde `custom.blade.php` dosyasını oluşturun. Örnek, geniş ekranlarda iki sütun kullanır ve yerleşik kart, görsel ve sayfalama parçalarını yeniden kullanır.

```blade
@extends('partials.base')

@section('content')
	<div class="lp_frontpage_articles article_view">
		@include('partials.pagination', ['position' => 'top'])

		@foreach ($context['lp_frontpage_articles'] as $article)
			<div class="col-xs-12 col-md-6">
				<article class="roundframe{{ $article['css_class'] ?? '' }}">
					@include('partials.image', ['article' => $article])
					@include('partials.card', ['article' => $article])
				</article>
			</div>
		@endforeach

		@include('partials.pagination', ['position' => 'bottom'])
	</div>
@endsection
```

Portal ayarlarında **Ana sayfa → Yazı kartları** bölümünü açın ve **Yazı kartlarının şablon düzeni** alanında **Custom** seçeneğini seçin.

![Özel şablon seçme](set_custom_template.png)

`/Themes/default/LightPortal/layouts` dizinindeki yerleşik düzenleri örnek alın. Diğer biçimler için **LatteLayouts** veya **TwigLayouts** gibi uygun bir oluşturucu etkinleştirin. Bu eklentiler dosya uzantısını ve oluşturucuyu [layoutExtensions](../plugins/all-hooks.md#layoutextensions) ve [frontLayouts](../plugins/all-hooks.md#frontlayouts) ile kaydeder.

## CSS özelleştirme

Herhangi bir şeyin görünümünü kendi stillerinizi ekleyerek kolayca değiştirebilirsiniz. Sadece `Themes/default/css` dizininde `portal_custom.css` adında yeni bir dosya oluşturun ve CSS kodlarınızı buraya koyun.

```css
/*
  Portal eklentilerinin ortak vurgu rengi. Tüm eklentilerdeki rengi değiştirmek için herhangi bir CSS rengi belirtin.
  Temanın varsayılan turuncu rengini (#ff9400) korumak için özelliği kaldırın.
*/
:root {
	--lp-accent: #4a90d9;
}
```

:::tip Tavsiye

Kendi ana sayfa şablonunuzu oluşturduysanız ve bunu geliştirici ve diğer kullanıcılarla paylaşmak istiyorsanız, https://codepen.io/pen/ veya diğer benzer kaynakları kullanın.

:::
