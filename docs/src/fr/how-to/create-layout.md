---
description: Système de modèles, syntaxe Blade, mises en page et thèmes de Light Portal
---

# Créer des mises en page personnalisées

Light Portal utilise [BladeOne](https://github.com/EFTEC/BladeOne), une implémentation indépendante du moteur Blade de Laravel. Les mises en page, thèmes et composants réutilisables permettent de personnaliser l’apparence et la structure du portail.

## Système de modèles

### Moteur de modèles Blade

Blade est un moteur de templates puissant qui associe PHP et HTML dans une syntaxe claire et lisible. Voici ses principales fonctionnalités.

- **Héritage de modèles** — créez des hiérarchies avec `@extends` et `@section`.
- **Inclusions** — réutilisez les composants avec `@include`.
- **Structures de contrôle** — utilisez les directives proches de PHP comme `@if`, `@foreach` et `@while`.

Consultez la [syntaxe Blade](https://github.com/EFTEC/BladeOne/wiki/Template-variables).

### Mises en page

Les fichiers de `/Themes/default/LightPortal/layouts/` définissent la structure de l’accueil et la disposition de ses articles. En voici quelques exemples.

- `default.blade.php` — Grille standard
- `simple.blade.php` — Conception minimaliste
- `modern.blade.php` — Style moderne
- `featured_grid.blade.php` — Grille de contenus mis en avant
- `journal.blade.php` - Articles mis en avant, suivis du reste de la liste
- `chronicle.blade.php` - Articles regroupés par date

### Fragments

Les composants réutilisables se trouvent dans `/Themes/default/LightPortal/layouts/partials/`.

- `base.blade.php` — Conteneur principal
- `card.blade.php` — Modèle de carte d’article
- `pagination.blade.php` — Navigation entre les pages
- `image.blade.php` — Affichage des images

### Thèmes et ressources

- `/Themes/default/LightPortal` — Modèles du portail
- `/languages/LightPortal` — Fichiers de traduction
- `/css/light_portal` — Extensions CSS
- `/scripts/light_portal` — Extensions JavaScript

## Exemple de mise en page

Vous pouvez compléter les mises en page intégrées avec vos propres modèles.

Créez `custom.blade.php` dans `/Themes/default/portal_layouts`. Cet exemple affiche deux colonnes sur les grands écrans et réutilise les fragments intégrés de carte, d’image et de pagination.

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

Dans les paramètres du portail, ouvrez **Page d’accueil → Cartes d’articles** et choisissez **Custom** dans **Modèle de disposition des cartes d’articles**.

![Sélectionner un modèle personnalisé](set_custom_template.png)

Inspirez-vous des mises en page intégrées dans `/Themes/default/LightPortal/layouts`. Pour d’autres formats, activez un moteur adapté comme **LatteLayouts** ou **TwigLayouts**. Ces plugins déclarent l’extension de fichier et le moteur via [layoutExtensions](../plugins/all-hooks.md#layoutextensions) et [frontLayouts](../plugins/all-hooks.md#frontlayouts).

## Personnalisation CSS

Vous pouvez facilement modifier l’apparence de n’importe quel élément en ajoutant vos propres styles. Créez un fichier `portal_custom.css` dans `Themes/default/css` et placez-y votre code CSS.

```css
/*
  Couleur d’accent commune aux plugins du portail. Définissez une couleur CSS pour la modifier dans tous ces plugins.
  Supprimez la propriété pour conserver l’orange par défaut du thème (#ff9400).
*/
:root {
	--lp-accent: #4a90d9;
}
```

:::tip Conseil

Pour partager votre modèle d’accueil avec les autres utilisateurs et le développeur, utilisez https://codepen.io/pen/ ou un service comparable.

:::
