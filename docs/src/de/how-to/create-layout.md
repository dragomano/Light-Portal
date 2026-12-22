---
description: Vorlagensystem, Blade-Vorlagen, Layouts und Themes in Light Portal
---

# Eigene Layouts erstellen

Light Portal verwendet [BladeOne](https://github.com/EFTEC/BladeOne), eine eigenständige Implementierung der Laravel-Vorlagenengine Blade. Layouts, Themes und wiederverwendbare Komponenten bestimmen Aussehen und Struktur des Portals.

## Vorlagensystem

### Blade-Vorlagenengine

Blade ist eine leistungsfähige Template-Engine, mit der sich PHP und HTML in einer klaren, gut lesbaren Syntax kombinieren lassen. Die folgenden Funktionen sind besonders wichtig.

- **Vererbung** – Erstellen Sie mit `@extends` und `@section` Layout-Hierarchien.
- **Einbindung** – Verwenden Sie Komponenten mit `@include` erneut.
- **Kontrollstrukturen** – Verwenden Sie PHP-ähnliche Direktiven wie `@if`, `@foreach` und `@while`.

Weitere Einzelheiten zur [Blade-Syntax](https://github.com/EFTEC/BladeOne/wiki/Template-variables).

### Layouts

Layouts unter `/Themes/default/LightPortal/layouts/` legen den Aufbau der Startseite und die Anordnung ihrer Artikel fest. Hier sind einige Beispiele.

- `default.blade.php` — Standardraster
- `simple.blade.php` — Minimalistisches Design
- `modern.blade.php` — Moderner Stil
- `featured_grid.blade.php` — Raster für hervorgehobene Inhalte
- `journal.blade.php` - Hervorgehobene Artikel vor der restlichen Liste
- `chronicle.blade.php` - Nach Datum gruppierte Artikel

### Teilvorlagen

Wiederverwendbare Komponenten liegen unter `/Themes/default/LightPortal/layouts/partials/`.

- `base.blade.php` — Grundgerüst
- `card.blade.php` — Vorlage für Artikelkarten
- `pagination.blade.php` — Seitennavigation
- `image.blade.php` — Bildanzeige

### Themes und Ressourcen

- `/Themes/default/LightPortal` — Portalvorlagen
- `/languages/LightPortal` — Übersetzungsdateien
- `/css/light_portal` — CSS-Erweiterungen
- `/scripts/light_portal` — JavaScript-Erweiterungen

## Layoutbeispiel

Sie können die eingebauten Startseitenlayouts durch eigene ergänzen.

Erstellen Sie `custom.blade.php` in `/Themes/default/portal_layouts`. Das Beispiel zeigt auf größeren Bildschirmen zwei Artikelspalten und verwendet die vorhandenen Teilvorlagen für Karten, Bilder und Seitennavigation.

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

Öffnen Sie in den Portaleinstellungen **Startseite → Artikelkarten** und wählen Sie unter **Vorlagenlayout für Artikelkarten** den Eintrag **Custom**.

![Eigenes Layout auswählen](set_custom_template.png)

Nutzen Sie die eingebauten Layouts in `/Themes/default/LightPortal/layouts` als Beispiele. Aktivieren Sie für andere Formate einen passenden Renderer wie **LatteLayouts** oder **TwigLayouts**. Diese Plugins registrieren Dateiendung und Renderer über [layoutExtensions](../plugins/all-hooks.md#layoutextensions) und [frontLayouts](../plugins/all-hooks.md#frontlayouts).

## CSS anpassen

Mit eigenen Stilen können Sie das Aussehen beliebiger Elemente leicht ändern. Legen Sie unter `Themes/default/css` eine neue Datei namens `portal_custom.css` an und fügen Sie dort Ihren CSS-Code ein.

```css
/*
  Gemeinsame Akzentfarbe der Portal-Plugins. Geben Sie eine beliebige CSS-Farbe an, um die Farbe für alle Plugins zu ändern.
  Entfernen Sie die Eigenschaft, um das Standardorange des Themes (#ff9400) beizubehalten.
*/
:root {
	--lp-accent: #4a90d9;
}
```

:::tip Hinweis

Wenn Sie Ihre Startseitenvorlage teilen möchten, verwenden Sie https://codepen.io/pen/ oder einen vergleichbaren Dienst.

:::
