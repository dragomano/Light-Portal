---
description: Всеобъемлющее руководство по системе шаблонов Light Portal, шаблонизатору Blade, макетам и темам
---

# Создание своих макетов

Light Portal использует гибкую систему шаблонов, основанную на [BladeOne](https://github.com/EFTEC/BladeOne) — автономной реализации шаблонизатора Blade от Laravel. Эта система позволяет настраивать внешний вид и структуру вашего портала с помощью макетов, тем и переиспользуемых компонентов.

## Система шаблонов

### Шаблонизатор Blade

Blade — это мощный шаблонизатор, который предоставляет чистый, удобочитаемый синтаксис для совмещения PHP и HTML. Основные возможности:

- **Наследование шаблонов**: Используйте директивы `@extends` и `@section` для создания иерархий макетов.
- **Включения**: Повторное использование компонентов с помощью директив `@include`
- **Управляющие конструкции**: PHP-подобный синтаксис с `@if`, `@foreach`, `@while` и т. д.

Подробную информацию о разметке Blade смотрите [здесь](https://github.com/EFTEC/BladeOne/wiki/Template-variables).

### Макеты

Макеты определяют общую структуру главной страницы. Расположенные в `/Themes/default/LightPortal/layouts/`, они определяют, как размещаются статьи на главной странице. Примеры:

- `default.blade.php` - Стандартный сеточный макет
- `simple.blade.php` - Минималистичный дизайн
- `modern.blade.php` - Современный стиль
- `featured_grid.blade.php` - Сетка с выделенным контентом
- `journal.blade.php` - Избранные статьи перед остальным списком
- `chronicle.blade.php` - Статьи, сгруппированные по датам

### Фрагменты

Повторно используемые компоненты шаблонов, хранящиеся в `/Themes/default/LightPortal/layouts/partials/`:

- `base.blade.php` - Основная обёртка макета
- `card.blade.php` - Шаблон карточки статьи
- `pagination.blade.php` - Пагинация
- `image.blade.php` - Блок вывода изображения

### Темы и ресурсы

- `/Themes/default/LightPortal`: Файлы шаблонов портала
- `/languages/LightPortal`: Файлы локализации
- `/css/light_portal`: Файлы CSS стилей
- `/scripts/light_portal`: Файлы JavaScript

## Пример макета

Помимо существующих макетов главной страницы, вы всегда можете добавить свой собственный.

Создайте `custom.blade.php` в `/Themes/default/portal_layouts`. На больших экранах этот пример показывает статьи в две колонки и использует встроенные фрагменты для карточек, изображений и пагинации.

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

В настройках портала откройте **Главная страница → Карточки статей** и выберите **Custom** в поле **Шаблон оформления карточек статей**.

![Выбор пользовательского макета](set_custom_template.png)

В качестве примеров используйте встроенные макеты из `/Themes/default/LightPortal/layouts`. Для других форматов включите подходящий шаблонизатор, например **LatteLayouts** или **TwigLayouts**. Эти плагины регистрируют расширение файла и шаблонизатор через [layoutExtensions](../plugins/all-hooks.md#layoutextensions) и [frontLayouts](../plugins/all-hooks.md#frontlayouts).

## Кастомизация CSS

Вы можете легко изменить внешний вид чего угодно, добавив свои стили. Просто создайте новый файл под названием `portal_custom.css` в директории `Themes/default/css` и поместите туда свой CSS.

```css
/*
  Акцентный цвет, общий для плагинов портала. Укажите любой цвет CSS, чтобы изменить его во всех плагинах.
  Удалите это свойство, чтобы сохранить стандартный оранжевый цвет темы (#ff9400).
*/
:root {
	--lp-accent: #4a90d9;
}
```

:::tip Совет

Если вы создали свой шаблон главной страницы и хотите поделиться им с разработчиком и другими пользователями, воспользуйтесь https://codepen.io/pen/ или другими подобными ресурсами.

:::
