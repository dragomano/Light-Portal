---
description: Sistema de plantillas, Blade, diseños y temas de Light Portal
---

# Crear diseños personalizados

Light Portal usa [BladeOne](https://github.com/EFTEC/BladeOne), una implementación independiente del motor Blade de Laravel. Los diseños, temas y componentes reutilizables permiten personalizar la apariencia y estructura del portal.

## Sistema de plantillas

### Motor de plantillas Blade

Blade es un motor de plantillas potente que permite combinar PHP y HTML con una sintaxis clara y legible. Estas son sus funciones principales.

- **Herencia de plantillas** — crea jerarquías con `@extends` y `@section`.
- **Inclusiones** — reutiliza componentes con `@include`.
- **Estructuras de control** — usa directivas similares a PHP como `@if`, `@foreach` y `@while`.

Consulta la [sintaxis de Blade](https://github.com/EFTEC/BladeOne/wiki/Template-variables).

### Diseños

Los archivos de `/Themes/default/LightPortal/layouts/` definen la estructura de la página principal y la disposición de sus artículos. A continuación se muestran algunos ejemplos.

- `default.blade.php` — Cuadrícula estándar
- `simple.blade.php` — Diseño minimalista
- `modern.blade.php` — Estilo moderno
- `featured_grid.blade.php` — Cuadrícula de contenido destacado
- `journal.blade.php` - Artículos destacados seguidos del resto de la lista
- `chronicle.blade.php` - Artículos agrupados por fecha

### Parciales

Los componentes reutilizables están en `/Themes/default/LightPortal/layouts/partials/`.

- `base.blade.php` — Contenedor principal
- `card.blade.php` — Plantilla de tarjeta de artículo
- `pagination.blade.php` — Navegación entre páginas
- `image.blade.php` — Componente de imagen

### Temas y recursos

- `/Themes/default/LightPortal` — Plantillas del portal
- `/languages/LightPortal` — Archivos de traducción
- `/css/light_portal` — Extensiones CSS
- `/scripts/light_portal` — Extensiones JavaScript

## Ejemplo de diseño

Puedes añadir tus propios diseños de página principal.

Crea `custom.blade.php` en `/Themes/default/portal_layouts`. El ejemplo muestra dos columnas en pantallas grandes y reutiliza los parciales integrados de tarjeta, imagen y paginación.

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

En la configuración del portal, abre **Página principal → Tarjetas de artículos** y elige **Custom** en **Diseño de plantilla para tarjetas de artículos**.

![Seleccionar una plantilla personalizada](set_custom_template.png)

Usa como referencia los diseños de `/Themes/default/LightPortal/layouts`. Para otros formatos, activa un motor como **LatteLayouts** o **TwigLayouts**. Estos complementos registran la extensión y el motor mediante [layoutExtensions](../plugins/all-hooks.md#layoutextensions) y [frontLayouts](../plugins/all-hooks.md#frontlayouts).

## Personalizar el CSS

Puedes cambiar fácilmente el aspecto de cualquier elemento con tus propios estilos. Crea un archivo llamado `portal_custom.css` en `Themes/default/css` y añade allí tu código CSS.

```css
/*
  Color de acento compartido por los complementos del portal. Define cualquier color CSS para cambiarlo en todos ellos.
  Elimina la propiedad para conservar el naranja predeterminado del tema (#ff9400).
*/
:root {
	--lp-accent: #4a90d9;
}
```

:::tip Consejo

Para compartir tu plantilla con el desarrollador y otros usuarios, usa https://codepen.io/pen/ o un servicio similar.

:::
