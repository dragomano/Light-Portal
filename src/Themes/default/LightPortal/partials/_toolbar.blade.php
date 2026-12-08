@unless (empty($modSettings['lp_show_layout_switcher']) && empty($modSettings['lp_show_sort_dropdown']))
	@unless (empty($context['lp_frontpage_articles']) || empty($context['lp_frontpage_layouts']))
		<div class="windowbg frontpage_toolbar">
			<div class="floatleft">@icon('views')</div>
			@if (!empty($context['lp_category_sort_form']) && !empty($modSettings['lp_show_sort_dropdown']))
				<form id="lp_category_sort" method="get" action="{{ $context['lp_category_sort_form']['url'] }}">
					@foreach ($context['lp_category_sort_form']['params'] as $name => $value)
						<input type="hidden" name="{{ $name }}" value="{{ $value }}">
					@endforeach
				</form>
			@endif
			<div class="floatright">
				<form method="post">
					@include('partials._layout_switcher')
					@include('partials._sort_dropdown')
				</form>
			</div>
		</div>
	@endunless
@endunless
