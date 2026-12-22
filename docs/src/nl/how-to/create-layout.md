---
description: Sjabloonsysteem, Blade, indelingen en thema’s van Light Portal
---

# Eigen indelingen maken

Light Portal gebruikt [BladeOne](https://github.com/EFTEC/BladeOne), een zelfstandige implementatie van de Blade-sjabloonengine van Laravel. Indelingen, thema’s en herbruikbare componenten bepalen vormgeving en structuur van het portal.

## Sjabloonsysteem

### Blade-sjabloonengine

Blade is een krachtige template-engine die PHP en HTML combineert in een heldere, leesbare syntaxis. Dit zijn de belangrijkste functies.

- **Sjabloonovererving** — bouw hiërarchieën met `@extends` en `@section`.
- **Invoegen** — hergebruik onderdelen met `@include`.
- **Controlestructuren** — gebruik PHP-achtige instructies zoals `@if`, `@foreach` en `@while`.

Raadpleeg de [Blade-syntaxis](https://github.com/EFTEC/BladeOne/wiki/Template-variables).

### Indelingen

De bestanden in `/Themes/default/LightPortal/layouts/` bepalen de opbouw van de startpagina en de plaatsing van artikelen. Hieronder staan enkele voorbeelden.

- `default.blade.php` — Standaardraster
- `simple.blade.php` — Minimalistisch ontwerp
- `modern.blade.php` — Moderne stijl
- `featured_grid.blade.php` — Raster met uitgelichte inhoud
- `journal.blade.php` - Uitgelichte artikelen, gevolgd door de rest van de lijst
- `chronicle.blade.php` - Artikelen gegroepeerd op datum

### Deelsjablonen

Herbruikbare componenten staan in `/Themes/default/LightPortal/layouts/partials/`.

- `base.blade.php` — Hoofdstructuur
- `card.blade.php` — Sjabloon voor artikelkaarten
- `pagination.blade.php` — Paginanavigatie
- `image.blade.php` — Afbeeldingscomponent

### Thema’s en bestanden

- `/Themes/default/LightPortal` — Portaalsjablonen
- `/languages/LightPortal` — Vertaalbestanden
- `/css/light_portal` — CSS-uitbreidingen
- `/scripts/light_portal` — JavaScript-uitbreidingen

## Voorbeeld van een indeling

Je kunt eigen indelingen toevoegen aan de ingebouwde startpagina-indelingen.

Maak `custom.blade.php` in `/Themes/default/portal_layouts`. Dit voorbeeld gebruikt op grotere schermen twee kolommen en hergebruikt de ingebouwde deelsjablonen voor kaarten, afbeeldingen en paginering.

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

Open in de portalinstellingen **Startpagina → Artikelkaarten** en kies **Custom** bij **Sjabloonindeling voor artikelkaarten**.

![Een eigen sjabloon kiezen](set_custom_template.png)

Gebruik de ingebouwde indelingen in `/Themes/default/LightPortal/layouts` als voorbeeld. Activeer voor andere formaten een passende renderer zoals **LatteLayouts** of **TwigLayouts**. Die plugins registreren de extensie en renderer via [layoutExtensions](../plugins/all-hooks.md#layoutextensions) en [frontLayouts](../plugins/all-hooks.md#frontlayouts).

## CSS aanpassen

Met eigen stijlen kun je het uiterlijk van elk element makkelijk aanpassen. Maak in `Themes/default/css` een nieuw bestand met de naam `portal_custom.css` en plaats je CSS daarin.

```css
/*
  Gedeelde accentkleur van de portalplugins. Stel een willekeurige CSS-kleur in om de kleur voor alle plugins te wijzigen.
  Verwijder de eigenschap om het standaardoranje van het thema (#ff9400) te behouden.
*/
:root {
	--lp-accent: #4a90d9;
}
```

:::tip Advies

Deel je eigen sjabloon met de maker en andere gebruikers via https://codepen.io/pen/ of een vergelijkbare dienst.

:::
