---
description: Podroben vodič po Light Portal sistemu predlog, Blade predlogah, layoutih in temah
---

# Naredi prilagojene layout-e

Light Portal uporablja prilagodljiv sistem predlog, ki temelji na [BladeOne](https://github.com/EFTEC/BladeOne), samostojni implementaciji Blade predlogovnega sistema iz Laravel-a. Ta sistem omogoča prilagajanje videza in strukture portala preko postavitev, tem in ponovno uporabnih komponent.

## Sistem predlog

### Blade pogon za predloge

Blade je zmogljiv predlogovni pogon, ki omogoča čisto in berljivo sintakso za združevanje PHP-ja z HTML-jem. Glavne funkcije:

- **Dedovanje predlog**: uporabi direktive `@extends` in `@section` za ustvarjanje hierarhij postavitev
- **Vključitve**: ponovno uporabi komponente z direktivami `@include`
- **Kontrolne strukture**: sintaksa podobna PHP-ju z `@if`, `@foreach`, `@while` itd.

Za več podrobnosti o Blade oznakah obišči to [povezavo](https://github.com/EFTEC/BladeOne/wiki/Template-variables).

### Postavitev

Postavitve določajo splošno strukturo tvoje začetne strani. Nahajajo se v `/Themes/default/LightPortal/layouts/` in določajo, kako so članki na začetni strani razporejeni. Primeri vključujejo:

- `default.blade.php` - standardna mrežna postavitev
- `simple.blade.php` - minimalističen dizajn
- `modern.blade.php` - sodoben slog
- `featured_grid.blade.php` - mreža z izpostavljeno vsebino
- `journal.blade.php` - Izpostavljeni članki, ki jim sledi preostanek seznama
- `chronicle.blade.php` - Članki razvrščeni po datumih

### Podpredloge

Ponovno uporabne komponente predlog, shranjene v `/Themes/default/LightPortal/layouts/partials/`:

- `base.blade.php` - glavni ovoj postavitve
- `card.blade.php` - predloga kartice članka
- `pagination.blade.php` - navigacija po straneh
- `image.blade.php` - komponenta za prikaz slik

### Teme in sredstva

- `/Themes/default/LightPortal`: datoteke predlog portala
- `/languages/LightPortal`: datoteke za lokalizacijo
- `/css/light_portal`: izboljšave CSS
- `/scripts/light_portal`: izboljšave JavaScript

## Primer postavitve

Poleg obstoječih postavitev začetne strani lahko vedno dodaš svoje.

Ustvari `custom.blade.php` v `/Themes/default/portal_layouts`. Primer na večjih zaslonih prikaže dva stolpca ter uporabi vgrajene delne predloge za kartico, sliko in oštevilčevanje strani.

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

V nastavitvah portala odpri **Začetna stran → Kartice člankov** in pri **Predloga postavitve kartic člankov** izberi **Custom**.

![Izbira predloge po meri](set_custom_template.png)

Kot primere uporabi vgrajene postavitve v `/Themes/default/LightPortal/layouts`. Za druge formate omogoči ustrezen upodabljalnik, na primer **LatteLayouts** ali **TwigLayouts**. Vtičnika registrirata pripono in upodabljalnik prek [layoutExtensions](../plugins/all-hooks.md#layoutextensions) in [frontLayouts](../plugins/all-hooks.md#frontlayouts).

## Prilagajanje CSS

S preprostimi CSS pravili lahko spremeniš videz kateregakoli elementa. Preprosto ustvari novo datoteko z imenom `portal_custom.css` v mapi `Themes/default/css` in vanjo dodaj svoje CSS.

```css
/*
  Skupna barva poudarka vtičnikov portala. Določi poljubno barvo CSS, da jo spremeniš v vseh vtičnikih.
  Odstrani lastnost, da ohraniš privzeto oranžno barvo teme (#ff9400).
*/
:root {
	--lp-accent: #4a90d9;
}
```

:::tip Nasvet

Če želiš svojo predlogo začetne strani deliti z razvijalcem in drugimi uporabniki, uporabi https://codepen.io/pen/ ali podobno storitev.

:::
