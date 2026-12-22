---
description: Система шаблонів, синтаксис Blade, макети й теми Light Portal
---

# Створення власних макетів

Light Portal використовує [BladeOne](https://github.com/EFTEC/BladeOne), незалежну реалізацію шаблонізатора Blade від Laravel. Макети, теми й повторно використовувані компоненти дають змогу налаштувати вигляд і структуру порталу.

## Система шаблонів

### Шаблонізатор Blade

Blade — потужний шаблонізатор із чітким, читабельним синтаксисом для поєднання PHP та HTML. Нижче наведено його основні можливості.

- **Успадкування шаблонів** — створюйте ієрархії через `@extends` і `@section`.
- **Підключення** — повторно використовуйте компоненти через `@include`.
- **Керувальні структури** — використовуйте подібні до PHP директиви `@if`, `@foreach` і `@while`.

Дивіться [довідку із синтаксису Blade](https://github.com/EFTEC/BladeOne/wiki/Template-variables).

### Макети

Файли в `/Themes/default/LightPortal/layouts/` визначають структуру головної сторінки й розташування статей. Нижче наведено кілька прикладів.

- `default.blade.php` — Стандартна сітка
- `simple.blade.php` — Мінімалістичний дизайн
- `modern.blade.php` — Сучасний стиль
- `featured_grid.blade.php` — Сітка вибраного вмісту
- `journal.blade.php` - Вибрані статті перед рештою списку
- `chronicle.blade.php` - Статті, згруповані за датою

### Фрагменти

Повторно використовувані компоненти зберігаються в `/Themes/default/LightPortal/layouts/partials/`.

- `base.blade.php` — Основний контейнер макета
- `card.blade.php` — Шаблон картки статті
- `pagination.blade.php` — Навігація між сторінками
- `image.blade.php` — Компонент показу зображень

### Теми та ресурси

- `/Themes/default/LightPortal` — Шаблони порталу
- `/languages/LightPortal` — Файли перекладів
- `/css/light_portal` — Доповнення CSS
- `/scripts/light_portal` — Доповнення JavaScript

## Приклад макета

До вбудованих макетів головної сторінки можна додати власні.

Створіть `custom.blade.php` у `/Themes/default/portal_layouts`. На великих екранах приклад показує статті у дві колонки й повторно використовує вбудовані фрагменти картки, зображення та навігації між сторінками.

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

У налаштуваннях порталу відкрийте **Головна сторінка → Картки статей** і виберіть **Custom** у полі **Шаблон карток статей**.

![Вибір власного шаблону](set_custom_template.png)

Візьміть за приклад вбудовані макети з `/Themes/default/LightPortal/layouts`. Для інших форматів увімкніть відповідний шаблонізатор, наприклад **LatteLayouts** або **TwigLayouts**. Ці плагіни реєструють розширення файлу й шаблонізатор через [layoutExtensions](../plugins/all-hooks.md#layoutextensions) та [frontLayouts](../plugins/all-hooks.md#frontlayouts).

## Налаштування CSS

Щоб легко змінити вигляд будь-якого елемента, додайте власні стилі. Створіть новий файл `portal_custom.css` у каталозі `Themes/default/css` і додайте до нього свій CSS.

```css
/*
  Спільний колір акценту плагінів порталу. Задайте будь-який колір CSS, щоб змінити його в усіх плагінах.
  Видаліть властивість, щоб зберегти типовий помаранчевий колір теми (#ff9400).
*/
:root {
	--lp-accent: #4a90d9;
}
```

:::tip Порада

Щоб поділитися шаблоном головної сторінки з автором та іншими користувачами, скористайтеся https://codepen.io/pen/ або подібним сервісом.

:::
