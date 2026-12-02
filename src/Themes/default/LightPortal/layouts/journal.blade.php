@extends('partials.base')

@section('content')
	@php
		$articles      = array_values($context['lp_frontpage_articles'] ?? []);
		$featuredCount = max(1, (int) round(count($articles) / 6));
		$featured      = array_splice($articles, 0, $featuredCount);
		$moreTitle     = ($txt['lang_locale'] ?? '') === 'ru_RU' ? 'Другие материалы' : 'More articles';
	@endphp

	<div class="lp_frontpage_articles lp-portal-journal">
		@include('partials.pagination', ['position' => 'top'])

		@unless (empty($featured))
			<div class="lp-portal-journal__grid">
				<div class="lp-portal-journal__featured">
					@foreach ($featured as $index => $article)
						<article class="lp-portal-journal__lead{{ $index > 0 ? ' lp-portal-journal__lead--secondary' : '' }}">
							@unless (empty($article['image']))
								<img class="lp-portal-journal__cover" src="{{ $article['image'] }}" alt="" decoding="async" @if ($index > 0) loading="lazy" @endif>
							@endunless

							<div class="lp-portal-journal__copy">
								@unless (empty($article['section']['name']))
									@if (empty($article['section']['link']))
										<span class="lp-portal-journal__category">{{ $article['section']['name'] }}</span>
									@else
										<a class="lp-portal-journal__category" href="{{ $article['section']['link'] }}">{{ $article['section']['name'] }}</a>
									@endif
								@endunless

								<h2 class="lp-portal-journal__headline">
									<a href="{{ explode('" rel=', $article['link'], 2)[0] }}" @if (!empty($article['is_redirect'])) rel="nofollow noopener" @endif>{{ $article['title'] }}</a>
								</h2>

								@unless (empty($article['teaser']))
									<p class="lp-portal-journal__teaser">{{ $article['teaser'] }}</p>
								@endunless
							</div>
						</article>
					@endforeach
				</div>

				@unless (empty($articles))
					<section class="lp-portal-journal__more">
						<h2>{{ $moreTitle }}</h2>
						<ul>
							@foreach ($articles as $article)
								@php
									$date = $article['date'] ?? '';

									$dateLabel = is_numeric($date)
										? ((int) $date > 0 ? date('Y-m-d', (int) $date) : '')
										: html_entity_decode(strip_tags((string) $date), ENT_QUOTES | ENT_HTML5, 'UTF-8');

									$dateTime = $article['datetime'] ?? (is_numeric($date) ? $dateLabel : '');
								@endphp

								<li>
									<div class="lp-portal-journal__entry">
										<a href="{{ explode('" rel=', $article['link'], 2)[0] }}" @if (!empty($article['is_redirect'])) rel="nofollow noopener" @endif>{{ $article['title'] }}</a>
										@if ($dateLabel !== '' && $dateTime !== '')
											<time class="lp-portal-journal__date" datetime="{{ $dateTime }}">{{ $dateLabel }}</time>
										@elseif ($dateLabel !== '')
											<span class="lp-portal-journal__date">{{ $dateLabel }}</span>
										@endif
									</div>

									@unless (empty($article['image']))
										<img src="{{ $article['image'] }}" alt="" loading="lazy" decoding="async">
									@endunless
								</li>
							@endforeach
						</ul>
					</section>
				@endunless
			</div>
		@endunless

		@include('partials.pagination', ['position' => 'bottom'])
	</div>
@endsection

<style>
.lp-portal-journal {
	--lp-journal-surface: var(--panel, #fffdf7);
	--lp-journal-text: var(--text-strong, #27332c);
	--lp-journal-muted: var(--muted, #526058);
	--lp-journal-line: var(--border, #ccd3ca);
	--lp-journal-accent: var(--accent, #456649);
	container-type: inline-size;
	min-inline-size: 0;
	inline-size: 100%;
	margin-block-end: 1em;
}

.lp-portal-journal .lp-portal-journal__grid {
	display: grid;
	inline-size: 100%;
	grid-template-columns: minmax(0, 1.6fr) minmax(0, 1fr);
	gap: clamp(16px, 3cqi, 28px);
	align-items: start;
}

.lp-portal-journal .lp-portal-journal__featured:only-child {
	grid-column: 1 / -1;
}

.lp-portal-journal .lp-portal-journal__featured {
	display: grid;
	gap: clamp(16px, 3cqi, 28px);
}

.lp-portal-journal .lp-portal-journal__lead {
	overflow: hidden;
	border: 1px solid var(--lp-journal-line);
	background: var(--lp-journal-surface);
}

.lp-portal-journal .lp-portal-journal__cover {
	display: block;
	inline-size: 100%;
	aspect-ratio: 2.15;
	object-fit: cover;
}

.lp-portal-journal .lp-portal-journal__lead--secondary .lp-portal-journal__cover {
	aspect-ratio: 3;
}

.lp-portal-journal .lp-portal-journal__copy {
	display: grid;
	justify-items: start;
	gap: 0.55em;
	padding: clamp(14px, 3cqi, 24px);
}

.lp-portal-journal .lp-portal-journal__headline {
	margin: 0;
	font: 500 clamp(1.35rem, 4cqi, 2.2rem)/1.12 Georgia, 'Times New Roman', serif;
	overflow-wrap: anywhere;
}

.lp-portal-journal .lp-portal-journal__lead--secondary .lp-portal-journal__headline {
	font-size: clamp(1.15rem, 3cqi, 1.7rem);
}

.lp-portal-journal :is(.lp-portal-journal__headline, .lp-portal-journal__entry) > a {
	color: var(--lp-journal-text);
	overflow-wrap: anywhere;
}

.lp-portal-journal .lp-portal-journal__category {
	color: var(--lp-journal-accent);
	font-weight: 600;
}

.lp-portal-journal .lp-portal-journal__teaser {
	margin: 0;
	color: var(--lp-journal-muted);
	line-height: 1.5;
	overflow-wrap: anywhere;
}

.lp-portal-journal .lp-portal-journal__more h2 {
	margin: 0;
	padding-block-end: 0.55em;
	border-block-end: 1px solid var(--lp-journal-accent);
	color: var(--lp-journal-accent);
	font-size: 1.05rem;
}

.lp-portal-journal .lp-portal-journal__more ul {
	margin: 0;
	padding: 0;
	list-style: none;
}

.lp-portal-journal .lp-portal-journal__more li {
	display: grid;
	grid-template-columns: minmax(0, 1fr) auto;
	align-items: center;
	gap: 0.65em;
	padding-block: 0.65em;
	border-block-end: 1px solid var(--lp-journal-line);
}

.lp-portal-journal .lp-portal-journal__entry {
	display: grid;
	gap: 0.2em;
}

.lp-portal-journal .lp-portal-journal__entry a {
	font-weight: 600;
}

.lp-portal-journal .lp-portal-journal__date {
	color: var(--lp-journal-muted);
	font-size: 0.85em;
}

.lp-portal-journal .lp-portal-journal__more img {
	inline-size: clamp(44px, 8cqi, 72px);
	aspect-ratio: 3 / 2;
	object-fit: cover;
}

@container (width <= 600px) {
	.lp-portal-journal .lp-portal-journal__grid {
		grid-template-columns: minmax(0, 1fr);
		gap: 0;
	}
	.lp-portal-journal :is(.lp-portal-journal__featured, .lp-portal-journal__more) {
		display: contents;
	}
	.lp-portal-journal .lp-portal-journal__lead:first-child {
		margin-block-end: 1em;
	}
	.lp-portal-journal .lp-portal-journal__more h2 {
		order: 1;
	}
	.lp-portal-journal .lp-portal-journal__lead--secondary {
		display: grid;
		grid-template-columns: minmax(0, 1fr) auto;
		align-items: center;
		gap: 0.65em;
		order: 2;
		padding-block: 0.65em;
		border: 0;
		border-block-end: 1px solid var(--lp-journal-line);
		background: none;
	}
	.lp-portal-journal .lp-portal-journal__lead--secondary .lp-portal-journal__copy {
		grid-area: 1 / 1;
		gap: 0.2em;
		padding: 0;
	}
	.lp-portal-journal .lp-portal-journal__lead--secondary .lp-portal-journal__cover {
		grid-area: 1 / 2;
		inline-size: clamp(44px, 8cqi, 72px);
		aspect-ratio: 3 / 2;
	}
	.lp-portal-journal .lp-portal-journal__lead--secondary .lp-portal-journal__headline {
		font: inherit;
		font-weight: 600;
	}
	.lp-portal-journal .lp-portal-journal__lead--secondary .lp-portal-journal__teaser {
		display: none;
	}
	.lp-portal-journal .lp-portal-journal__more ul {
		order: 3;
	}
}
</style>
