@extends('partials.base')

@section('content')
	@php
		$groups       = [];
		$undated      = [];
		$undatedTitle = ($txt['lang_locale'] ?? '') === 'ru_RU' ? 'Без даты' : 'Undated';
		$currentYear  = date('Y');

		foreach (($context['lp_frontpage_articles'] ?? []) as $article) {
			$day       = substr((string) ($article['datetime'] ?? ''), 0, 10);
			$timestamp = $article['raw_date'] ?? $article['date'] ?? null;

			if (! preg_match('/^\d{4}-\d{2}-\d{2}$/D', $day)) {
				$day = is_numeric($timestamp) && (int) $timestamp > 0
					? date('Y-m-d', (int) $timestamp)
					: '';
			}

			if ($day !== '') {
				$groups[$day][] = $article;
			} else {
				$undated[] = $article;
			}
		}

		if (in_array($context['lp_current_sorting'] ?? '', ['created', 'updated'], true)) {
			ksort($groups, SORT_STRING);
		} else {
			krsort($groups, SORT_STRING);
		}

		if ($undated !== []) {
			$groups[''] = $undated;
		}
	@endphp

	<div class="lp_frontpage_articles lp-portal-chronicle">
		@include('partials.pagination', ['position' => 'top'])

		<div class="lp-portal-chronicle__days">
			@foreach ($groups as $day => $articles)
				<section class="lp-portal-chronicle__day">
					<h2>
						@if ($day === '')
							{{ $undatedTitle }}
						@else
							@php
								[$year, $month, $dayNumber] = explode('-', $day);

								$monthName = $txt['months'][(int) $month] ?? '';
								$showYear  = $year !== $currentYear;

								$dayLabel = $monthName !== ''
									? (int) $dayNumber . ' ' . $monthName . ($showYear ? ' ' . $year : '')
									: ($showYear ? $day : substr($day, 5));
							@endphp
							<time datetime="{{ $day }}">{{ $dayLabel }}</time>
						@endif
					</h2>

					<ul>
						@foreach ($articles as $article)
							@php
								$sectionName = $article['section']['name'] ?? $article['category'] ?? '';
							@endphp
							<li>
								<div class="lp-portal-chronicle__copy">
									@unless (empty($sectionName))
										@if (empty($article['section']['link']))
											<span class="lp-portal-chronicle__category">{{ $sectionName }}</span>
										@else
											<a class="lp-portal-chronicle__category" href="{{ $article['section']['link'] }}">{{ $sectionName }}</a>
										@endif
									@endunless

									<h3>
										<a href="{{ explode('" rel=', $article['link'], 2)[0] }}" @if (!empty($article['is_redirect'])) rel="nofollow noopener" @endif>{{ $article['title'] }}</a>
									</h3>
								</div>

								@unless (empty($article['image']))
									<img src="{{ $article['image'] }}" alt="" loading="lazy" decoding="async">
								@endunless
							</li>
						@endforeach
					</ul>
				</section>
			@endforeach
		</div>

		@include('partials.pagination', ['position' => 'bottom'])
	</div>
@endsection

<style>
.lp-portal-chronicle {
	--lp-chronicle-text: var(--text-strong, #27332c);
	--lp-chronicle-line: var(--border, #ccd3ca);
	--lp-chronicle-accent: var(--accent, #456649);
	container-type: inline-size;
	min-inline-size: 0;
	inline-size: 100%;
	margin-block-end: 1em;
}

.lp-portal-chronicle .lp-portal-chronicle__days {
	display: grid;
	inline-size: 100%;
	gap: clamp(14px, 2.4cqi, 24px);
}

.lp-portal-chronicle .lp-portal-chronicle__day {
	display: grid;
	grid-template-columns: minmax(7.5rem, 0.2fr) minmax(0, 1fr);
	gap: 0.75em 1em;
}

.lp-portal-chronicle .lp-portal-chronicle__day h2 {
	margin: 0;
	padding-block-start: 0.5em;
	padding-inline-start: clamp(8px, 1.2cqi, 14px);
	color: var(--lp-chronicle-accent);
	font: 500 1.15rem/1.2 Georgia, 'Times New Roman', serif;
}

.lp-portal-chronicle .lp-portal-chronicle__day ul {
	margin: 0;
	padding: 0;
	padding-inline-start: clamp(10px, 2cqi, 20px);
	border-inline-start: 1px solid var(--lp-chronicle-line);
	list-style: none;
}

.lp-portal-chronicle .lp-portal-chronicle__day li {
	display: grid;
	grid-template-columns: minmax(0, 1fr) auto;
	gap: 0.75em;
	align-items: center;
	min-block-size: 3.75rem;
	padding-block: 0.55em;
}

.lp-portal-chronicle .lp-portal-chronicle__day li + li {
	border-block-start: 1px solid var(--lp-chronicle-line);
}

.lp-portal-chronicle .lp-portal-chronicle__copy {
	display: grid;
	justify-items: start;
	gap: 0.2em;
}

.lp-portal-chronicle .lp-portal-chronicle__copy h3 {
	margin: 0;
	font-size: 1rem;
	overflow-wrap: anywhere;
}

.lp-portal-chronicle .lp-portal-chronicle__copy h3 a {
	color: var(--lp-chronicle-text);
}

.lp-portal-chronicle .lp-portal-chronicle__category {
	color: var(--lp-chronicle-accent);
	font-size: 0.85em;
	font-weight: 600;
	overflow-wrap: anywhere;
}

.lp-portal-chronicle .lp-portal-chronicle__day img {
	display: block;
	justify-self: end;
	inline-size: clamp(55px, 12cqi, 96px);
	aspect-ratio: 3 / 2;
	object-fit: cover;
}

@container (width <= 500px) {
	.lp-portal-chronicle .lp-portal-chronicle__day {
		grid-template-columns: minmax(0, 1fr);
		gap: 0.4em;
	}

	.lp-portal-chronicle .lp-portal-chronicle__day h2 {
		padding-block-start: 0;
	}
}
</style>
