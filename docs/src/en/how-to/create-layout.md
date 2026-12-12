---
description: Comprehensive guide to Light Portal's template system, Blade templating, layouts, and themes
---

# Create custom layouts

Light Portal uses a flexible template system based on [BladeOne](https://github.com/EFTEC/BladeOne), a standalone implementation of Laravel's Blade templating engine. This system allows you to customize the appearance and structure of your portal through layouts, themes, and reusable components.

## Template system

### Blade templating engine

Blade is a powerful templating engine that provides clean, readable syntax for mixing PHP with HTML. Key features:

- **Template Inheritance**: Use `@extends` and `@section` directives to create layout hierarchies
- **Includes**: Reuse components with `@include` directives
- **Control Structures**: PHP-like syntax with `@if`, `@foreach`, `@while`, etc.

See detailed information about Blade markup [here](https://github.com/EFTEC/BladeOne/wiki/Template-variables).

### Layouts

Layouts define the overall structure of your front page. Located in `/Themes/default/LightPortal/layouts/`, they determine how front page articles are arranged. Examples include:

- `default.blade.php` - Standard grid layout
- `simple.blade.php` - Minimalist design
- `modern.blade.php` - Contemporary styling
- `featured_grid.blade.php` - Highlighted content grid
- `journal.blade.php` - Featured articles followed by the rest of the list
- `chronicle.blade.php` - Articles grouped by date

### Partials

Reusable template components stored in `/Themes/default/LightPortal/layouts/partials/`:

- `base.blade.php` - Main layout wrapper
- `card.blade.php` - Article card template
- `pagination.blade.php` - Page navigation
- `image.blade.php` - Image display component

### Themes and assets

- `/Themes/default/LightPortal`: Portal templates files
- `/languages/LightPortal`: Localization files
- `/css/light_portal`: CSS enhancements
- `/scripts/light_portal`: JavaScript enhancements

## Layout example

In addition to existing front page layouts, you can always add your own.

Create `custom.blade.php` in `/Themes/default/portal_layouts`. This example displays a two-column article grid on larger screens and reuses the built-in card, image, and pagination partials.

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

In the portal settings, open **The front page → Article cards** and choose **Custom** under **Template layout for article cards**.

![Select custom template](set_custom_template.png)

Use the built-in layouts in `/Themes/default/LightPortal/layouts` as examples. For other template formats, enable a matching renderer such as **LatteLayouts** or **TwigLayouts**. These plugins register the file extension and the renderer through [layoutExtensions](../plugins/all-hooks.md#layoutextensions) and [frontLayouts](../plugins/all-hooks.md#frontlayouts).

## CSS customizing

You can easily change the look of anything by adding your own styles. Just create a new file called `portal_custom.css` in the `Themes/default/css` directory and put your CSS there.

```css
/*
  Accent colour shared by the portal plugins. Set any CSS colour to recolour all of them;
  remove it to keep the theme's default orange (#ff9400).
*/
:root {
	--lp-accent: #4a90d9;
}
```

:::tip Tip

If you have created your own front page template and want to share it with the developer and other users, use https://codepen.io/pen/ or other similar resources.

:::
