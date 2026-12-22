---
description: Guida completa al sistema di modelli di Light Portal, modellazione Blade, layout e temi
---

# Crea layout personalizzati

Light Portal utilizza un sistema di template flessibile basato su [BladeOne](https://github.com/EFTEC/BladeOne), un'implementazione standalone del motore di modellazione Blade di Laravel. Questo sistema ti consente di personalizzare l'aspetto e la struttura del tuo portale attraverso layout, temi e componenti riutilizzabili.

## Sistema del template

### Motore del template di Blade

Blade è un potente motore di modellazione che fornisce una sintassi pulita e leggibile per mescolare PHP con HTML. Funzionalità chiave:

- **Ereditarietà template**: utilizza le direttive `@extends` e `@section` per creare gerarchie di layout
- **Inclusioni**: Riutilizzare i componenti con le direttive `@include`
- **Controllo della struttura**: sintassi simile a PHP con `@if`, `@foreach`, `@while`, ecc.

Puoi vedere informazioni dettagliate sul markup Blade [qui](https://github.com/EFTEC/BladeOne/wiki/Template-variables).

### Layouts

I layout definiscono la struttura generale della tua prima pagina. Situato in `/Themes/default/LightPortal/layouts/`, determinano come sono disposti gli articoli in prima pagina. Ad esempio:

- `default.blade.php` - Layout standard della griglia
- `simple.blade.php` - Design minimalista
- `modern.blade.php` - Stile contemporaneo
- `featured_grid.blade.php` - Griglia di contenuto evidenziata
- `journal.blade.php` - Articoli in evidenza seguiti dal resto dell’elenco
- `chronicle.blade.php` - Articoli raggruppati per data

### Parziali

Componenti di template riutilizzabili salvati in `/Themes/default/LightPortal/layouts/partials/`:

- `base.blade.php` - wrapper del layout principale
- `card.blade.php` - Modello della scheda dell'articolo
- `pagination.blade.php` - Navigazione della pagina
- `image.blade.php` - Componente di visualizzazione dell'immagine

### Temi e risorse

- `/Themes/default/LightPortal`: File del template del portale
- `/languages/LightPortal`: File di localizzazione
- `/css/light_portal`: Miglioramenti CSS
- `/scripts/light_portal`: Miglioramenti JavaScript

## Esempio layout

Oltre ai layout della prima pagina già esistenti, puoi sempre aggiungerne i tuoi.

Crea `custom.blade.php` in `/Themes/default/portal_layouts`. L’esempio mostra due colonne sugli schermi più grandi e riutilizza i frammenti integrati per scheda, immagine e paginazione.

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

Nelle impostazioni del portale, apri **Pagina iniziale → Schede degli articoli** e scegli **Custom** in **Layout delle schede degli articoli**.

![Selezionare un modello personalizzato](set_custom_template.png)

Usa come esempi i layout integrati in `/Themes/default/LightPortal/layouts`. Per altri formati abilita un motore adatto, come **LatteLayouts** o **TwigLayouts**. Questi plugin registrano l’estensione del file e il motore tramite [layoutExtensions](../plugins/all-hooks.md#layoutextensions) e [frontLayouts](../plugins/all-hooks.md#frontlayouts).

## Personalizzazione CSS

Puoi facilmente cambiare l'aspetto di qualsiasi cosa aggiungendo i tuoi stili. Basta creare un nuovo file chiamato `portal_custom.css` nella cartella `Themes/default/css` e mettere il CSS lì.

```css
/*
  Colore di accento comune ai plugin del portale. Imposta un qualsiasi colore CSS per cambiarlo in tutti i plugin.
  Rimuovi la proprietà per mantenere l’arancione predefinito del tema (#ff9400).
*/
:root {
	--lp-accent: #4a90d9;
}
```

:::tip Suggerimento

Se hai creato il tuo modello di prima pagina e vuoi condividerlo con lo sviluppatore e altri utenti, utilizza https://codepen.io/pen/ o altre risorse simili.

:::
