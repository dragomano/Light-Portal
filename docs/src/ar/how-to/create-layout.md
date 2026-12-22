---
description: دليل نظام القوالب والتخطيطات والقوالب المرئية في Light Portal
---

# إنشاء تخطيطات مخصصة

يستخدم Light Portal نظام قوالب قائمًا على [BladeOne](https://github.com/EFTEC/BladeOne)، وهو تنفيذ مستقل لمحرك Blade من Laravel. تتيح التخطيطات والقوالب والمكوّنات القابلة لإعادة الاستخدام تخصيص مظهر البوابة وبنيتها.

## نظام القوالب

### محرك قوالب Blade

Blade محرّك قوالب قوي يتيح الجمع بين PHP وHTML بصيغة واضحة وسهلة القراءة. ومن أهم مزاياه ما يلي.

- **وراثة القوالب** — أنشئ تسلسل التخطيطات عبر `@extends` و`@section`.
- **التضمين** — أعد استخدام المكوّنات عبر `@include`.
- **التحكم** — استخدم `@if` و`@foreach` و`@while` بصيغة تشبه PHP.

راجع [توثيق صيغة Blade](https://github.com/EFTEC/BladeOne/wiki/Template-variables).

### التخطيطات

تحدّد ملفات `/Themes/default/LightPortal/layouts/` بنية الصفحة الرئيسية وترتيب المقالات. فيما يلي بعض الأمثلة.

- `default.blade.php` — شبكة قياسية
- `simple.blade.php` — تصميم مبسّط
- `modern.blade.php` — نمط عصري
- `featured_grid.blade.php` — شبكة للمحتوى المميز
- `journal.blade.php` - المقالات المميزة ثم بقية القائمة
- `chronicle.blade.php` - مقالات مرتبة حسب التاريخ

### القوالب الجزئية

توجد مكوّنات القوالب القابلة لإعادة الاستخدام في `/Themes/default/LightPortal/layouts/partials/`.

- `base.blade.php` — غلاف التخطيط الرئيسي
- `card.blade.php` — قالب بطاقة المقال
- `pagination.blade.php` — التنقل بين الصفحات
- `image.blade.php` — عرض الصور

### القوالب المرئية والموارد

- `/Themes/default/LightPortal` — ملفات قوالب البوابة
- `/languages/LightPortal` — ملفات الترجمة
- `/css/light_portal` — إضافات CSS
- `/scripts/light_portal` — إضافات JavaScript

## مثال على تخطيط

يمكنك إضافة تخطيطاتك إلى التخطيطات المدمجة للصفحة الرئيسية.

أنشئ `custom.blade.php` في `/Themes/default/portal_layouts`. يعرض المثال المقالات في عمودين على الشاشات الكبيرة ويعيد استخدام قوالب البطاقة والصورة والتنقل بين الصفحات.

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

في إعدادات البوابة، افتح **الصفحة الرئيسية ← بطاقات المقالات** واختر **مخصص** ضمن **تخطيط قالب بطاقات المقالات**.

![اختيار قالب مخصص](set_custom_template.png)

استعن بالتخطيطات المدمجة في `/Themes/default/LightPortal/layouts`. لتنسيقات أخرى، فعّل محركًا مناسبًا مثل **LatteLayouts** أو **TwigLayouts**. تسجل هذه الإضافات امتداد الملف والمحرك عبر [layoutExtensions](../plugins/all-hooks.md#layoutextensions) و[frontLayouts](../plugins/all-hooks.md#frontlayouts).

## تخصيص CSS

يمكنك تغيير مظهر أي عنصر بسهولة بإضافة أنماطك الخاصة. أنشئ ملفًا جديدًا باسم `portal_custom.css` في المجلد `Themes/default/css` وأضف إليه شيفرة CSS الخاصة بك.

```css
/*
  لون التمييز المشترك بين إضافات البوابة. حدّد أي لون CSS لتطبيقه عليها جميعًا.
  أزل الخاصية للإبقاء على اللون البرتقالي الافتراضي للقالب (#ff9400).
*/
:root {
	--lp-accent: #4a90d9;
}
```

:::tip نصيحة

لمشاركة قالبك مع المطوّر والمستخدمين، استخدم https://codepen.io/pen/ أو أداة مشابهة.

:::
