---
description: Kompleksowy przewodnik po systemie szablonów serwisu Light Portal, szablonach, układach i motywach
---

# Tworzenie niestandardowych układów

Light Portal wykorzystuje elastyczny system szablonów oparty na [BladeOne](https://github.com/EFTEC/BladeOne), czyli samodzielnej implementacji silnika szablonów Blade z frameworka Laravel. System ten umożliwia dostosowanie wyglądu i struktury portalu za pomocą układów, motywów oraz komponentów wielokrotnego użytku.

## System szablonów

### Silnik szablonów Blade

Blade to potężny silnik szablonów, który oferuje przejrzystą i czytelna składnię umożliwiającą łączenie kodu PHP z HTML. Najważniejsze cechy:

- **Dziedziczenie szablonów**: Użyj dyrektyw `@extends` i `@section`, aby tworzyć hierarchie układów
- **Zawiera**: Ponowne wykorzystanie komponentów za pomocą dyrektyw `@include`
- **Struktury kontrolne**: składnia podobna do PHP z `@if`, `@foreach`, `@while` itp.

Szczegółowe informacje na temat znaczników Blade można znaleźć [tutaj](https://github.com/EFTEC/BladeOne/wiki/Template-variables).

### Układ strony

Układy określają ogólną strukturę strony głównej. Znajdują się w katalogu `/Themes/default/LightPortal/layouts/` i określają sposób rozmieszczenia artykułów na stronie głównej. Przykłady obejmują:

- `default.blade.php` – Standardowy układ siatki
- `simple.blade.php` – Minimalistyczny projekt
- `modern.blade.php` – Współczesna stylistyka
- `featured_grid.blade.php` – Siatka z wyróżnionymi treściami
- `journal.blade.php` - Wyróżnione artykuły, a po nich reszta listy
- `chronicle.blade.php` - Artykuły pogrupowane według daty

### Elementy częściowe

Elementy szablonów wielokrotnego użytku przechowywane w katalogu `/Themes/default/LightPortal/layouts/partials/`:

- `base.blade.php` – Główny element otaczający układ strony
- `card.blade.php` – szablon karty artykułu
- `pagination.blade.php` – Nawigacja po stronach
- `image.blade.php` – komponent do wyświetlania obrazów

### Motywy i elementy graficzne

- `/Themes/default/LightPortal`: Pliki szablonów portalu
- `/languages/LightPortal`: Pliki językowe
- `/css/light_portal`: ulepszenia CSS
- `/scripts/light_portal`: ulepszenia w JavaScript

## Przykładowy układ

Oprócz istniejących układów strony głównej zawsze możesz dodać własny.

Utwórz `custom.blade.php` w `/Themes/default/portal_layouts`. Przykład wyświetla dwie kolumny na większych ekranach i korzysta z wbudowanych fragmentów kart, ilustracji i paginacji.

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

W ustawieniach portalu otwórz **Strona główna → Karty artykułów** i wybierz **Custom** w opcji **Układ szablonu kart artykułów**.

![Wybór własnego szablonu](set_custom_template.png)

Skorzystaj z wbudowanych układów w `/Themes/default/LightPortal/layouts` jako przykładów. Dla innych formatów włącz odpowiedni mechanizm renderowania, np. **LatteLayouts** lub **TwigLayouts**. Wtyczki rejestrują rozszerzenie pliku i mechanizm przez [layoutExtensions](../plugins/all-hooks.md#layoutextensions) i [frontLayouts](../plugins/all-hooks.md#frontlayouts).

## Dostosowywanie CSS

Możesz z łatwością zmienić wygląd dowolnego elementu, dodając własne style. Wystarczy utworzyć nowy plik o nazwie `portal_custom.css` w katalogu `Themes/default/css` i umieścić w nim swój kod CSS.

```css
/*
  Wspólny kolor akcentu wtyczek portalu. Ustaw dowolny kolor CSS, aby zmienić go we wszystkich wtyczkach.
  Usuń właściwość, aby zachować domyślny pomarańczowy kolor motywu (#ff9400).
*/
:root {
	--lp-accent: #4a90d9;
}
```

:::tip Porada

Jeśli stworzyłeś własny szablon strony głównej i chcesz udostępnić go programiście oraz innym użytkownikom, skorzystaj z serwisu https://codepen.io/pen/ lub innych podobnych zasobów.

:::
