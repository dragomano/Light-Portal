<?php declare(strict_types=1);

/**
 * @package Light Portal
 * @link https://dragomano.ru/mods/light-portal
 * @author Bugo <bugo@dragomano.ru>
 * @copyright 2019-2026 Bugo
 * @license https://spdx.org/licenses/GPL-3.0-or-later.html GPL-3.0-or-later
 *
 * @version 3.1
 */

namespace LightPortal\Actions;

use Bugo\Compat\Config;
use Bugo\Compat\Lang;
use Bugo\Compat\PageIndex;
use Bugo\Compat\User;
use Bugo\Compat\Utils;
use LightPortal\Articles\ArticleInterface;
use LightPortal\Articles\PageArticle;
use LightPortal\Articles\Queries\PageArticleQuery;
use LightPortal\Enums\FrontPageMode;
use LightPortal\Enums\PortalHook;
use LightPortal\Events\EventDispatcherInterface;
use LightPortal\Renderers\RendererInterface;
use LightPortal\UI\TemplateLoader;
use LightPortal\Utils\FrontPageViewOrder;
use LightPortal\Utils\Icon;
use LightPortal\Utils\Setting;
use LightPortal\Utils\Str;
use LightPortal\Utils\Traits\HasBreadcrumbs;
use LightPortal\Utils\Traits\HasCache;
use LightPortal\Utils\Traits\HasRequest;
use LightPortal\Utils\Traits\HasResponse;
use LightPortal\Utils\Traits\HasSorting;

use function LightPortal\app;

use const LP_BASE_URL;
use const LP_PAGE_URL;

if (! defined('SMF'))
	die('No direct access...');

class FrontPage implements ActionInterface
{
	use HasCache;
	use HasBreadcrumbs;
	use HasRequest;
	use HasResponse;
	use HasSorting;

	private ArticleInterface $article;

	private bool $canFreezeViewOrder;

	private array $modes = [];

	public function __construct(
		private RendererInterface $renderer,
		private readonly EventDispatcherInterface $dispatcher
	)
	{
		foreach (FrontPageMode::cases() as $case) {
			if ($class = $case->getArticleClass()) {
				$this->modes[$case->value] = $class;
			}
		}

		$currentMode = Setting::get('lp_frontpage_mode', 'string', '');

		$this->dispatcher->dispatch(
			PortalHook::frontModes,
			[
				'modes'       => &$this->modes,
				'currentMode' => &$currentMode,
			]
		);

		$this->article = array_key_exists($currentMode, $this->modes)
			? app($this->modes[$currentMode])
			: app($this->modes[FrontPageMode::ALL_PAGES->value]);

		$this->canFreezeViewOrder = $currentMode === FrontPageMode::ALL_PAGES->value
			&& $this->modes[$currentMode] === PageArticle::class;
	}

	public function show(): void
	{
		User::$me->isAllowedTo('light_portal_view');

		$this->prepareArticles();

		Utils::$context['lp_frontpage_num_columns'] = $this->getNumColumns();

		Utils::$context['canonical_url'] = Config::$scripturl;

		Utils::$context['page_title'] = Config::$modSettings['lp_frontpage_title'] ?: (
			Utils::$context['forum_name'] . ' - ' . __('lp_portal')
		);

		$this->breadcrumbs()->add(
			__('lp_portal'),
			after: '(' . __('lp_articles_set', [
				'articles' => Utils::$context['total_articles']
			]) . ')'
		);

		$this->prepareTemplates();
	}

	public function prepareArticles(): void
	{
		$start = Str::typed('int', $this->request()->get('start'));
		$limit = Setting::get('lp_num_items_per_page', 'int', 12);

		$this->article->init();

		$this->prepareSortingOptions($this->article);
		$this->prepareSorting('frontpage_sorting');

		$baseUrl   = LP_BASE_URL;
		$viewOrder = $this->getViewOrder();

		if ($viewOrder === null) {
			[$articlesData, $itemsCount] = $this->getCachedArticles($start, $limit);

			$currentStart = $this->request()->get('start');
		} else {
			Utils::$context['lp_current_sorting'] = $viewOrder['sort'];

			$itemsCount = count($viewOrder['ids']);
			if ($itemsCount !== 0) {
				$this->updateStart($itemsCount, $start, $limit);
			}

			$start        -= $start % $limit;
			$currentStart  = $start;
			$suffix        = FrontPageViewOrder::urlSuffix($viewOrder['token']);
			$baseUrl      .= $suffix;
			$articlesData  = $this->getViewOrderedArticles(array_slice($viewOrder['ids'], $start, $limit), $suffix);
		}

		Utils::$context['total_articles'] = $itemsCount;

		$this->preLoadImages($articlesData);

		Utils::$context['page_index'] = new PageIndex($baseUrl, $start, $itemsCount, $limit);

		Utils::$context['start'] = $currentStart;

		if (Setting::get('lp_use_simple_pagination', 'bool', false)) {
			Utils::$context['page_index'] = $this->simplePaginate($baseUrl, $itemsCount, $limit);
		}

		$start = (int) $currentStart;

		Utils::$context['portal_next_page'] = $start + $limit < $itemsCount
			? $baseUrl . ';start=' . ($start + $limit)
			: '';

		Utils::$context['lp_frontpage_articles'] = $articlesData;

		$this->dispatcher->dispatch(PortalHook::frontAssets);
	}

	private function getCachedArticles(int $start, int $limit): array
	{
		$key = "articles_{$start}_{$limit}_" . Utils::$context['lp_current_sorting'];
		$key = ltrim(($this->request()->get('action') ?? '') . '_' . $key, '_');

		$data = $this->langCache($key)
			->setFallback(function () use ($start, $limit) {
				$total = $this->article->getTotalCount();

				$this->updateStart($total, $start, $limit);

				$articles = $this->article->getData($start, $limit, Utils::$context['lp_current_sorting']);
				$articles = iterator_to_array($articles);

				return ['total' => $total, 'articles' => $articles];
			});

		return [$data['articles'], $data['total']];
	}

	/** @return array{token: string, sort: string, ids: list<int>}|null */
	private function getViewOrder(): ?array
	{
		if (! $this->canFreezeViewOrder) {
			return null;
		}

		$storage = new FrontPageViewOrder();
		$order   = $storage->get($this->request()->get(FrontPageViewOrder::PARAMETER));
		$sort    = Utils::$context['lp_current_sorting'];

		if ($order !== null && (! $this->request()->has('sort') || $order['sort'] === $sort)) {
			return $order;
		}

		if (! FrontPageViewOrder::supports($sort)) {
			return null;
		}

		$query = app(PageArticleQuery::class);
		$query->setSorting($sort);

		return $storage->save($sort, $query->getPageIdsInOrder());
	}

	private function getViewOrderedArticles(array $pageIds, string $suffix): array
	{
		if ($pageIds === []) {
			return [];
		}

		app(PageArticleQuery::class)->restrictDataToPages($pageIds);

		$articles = iterator_to_array(
			$this->article->getData(
				0,
				count($pageIds),
				Utils::$context['lp_current_sorting'],
			),
		);

		$ordered = [];
		foreach ($pageIds as $id) {
			if (! isset($articles[$id])) {
				continue;
			}

			$article = $articles[$id];
			if (empty($article['is_redirect']) && str_starts_with($article['link'], LP_PAGE_URL)) {
				$article['link'] .= $suffix;
			}

			$ordered[$id] = $article;
		}

		return $ordered;
	}

	public function prepareTemplates(): void
	{
		Utils::$context['lp_frontpage_layouts'] = $this->renderer->getLayouts();

		$this->prepareToolbar();

		$currentLayout = Config::$modSettings['lp_frontpage_layout'] ?? $this->renderer::DEFAULT_TEMPLATE;

		$params = [
			'txt'         => Lang::$txt,
			'context'     => Utils::$context,
			'modSettings' => Config::$modSettings,
		];

		$this->dispatcher->dispatch(
			PortalHook::frontLayouts,
			[
				'renderer' => &$this->renderer,
				'layout'   => &$currentLayout,
				'params'   => &$params,
			]
		);

		$content = $this->renderer->render($currentLayout, $params);

		TemplateLoader::fromFile($this->getCurrentTemplate(), compact('content'));
	}

	public function getNumColumns(): int
	{
		$baseColumnsCount = 12;
		$userColumnsCount = Setting::get('lp_frontpage_num_columns', 'string', '');

		if (empty($userColumnsCount)) {
			return $baseColumnsCount;
		}

		return $baseColumnsCount / match ($userColumnsCount) {
			'1'     => 2,
			'2'     => 3,
			'3'     => 4,
			default => 6,
		};
	}

	public function updateStart(int $total, int &$start, int $limit): void
	{
		if ($start >= $total) {
			Utils::sendHttpStatus(404);

			$start = (floor(($total - 1) / $limit) + 1) * $limit - $limit;
		}

		$start = (int) abs($start);
	}

	private function prepareToolbar(): void
	{
		/* @uses template_lp_home_toolbar_above, template_lp_home_toolbar_below */
		Utils::$context['template_layers'][] = 'lp_home_toolbar';

		if ($this->session('lp')->isEmpty('frontpage_layout')) {
			Utils::$context['lp_current_layout'] = $this->request()->get('layout')
				?? Config::$modSettings['lp_frontpage_layout'] ?? $this->renderer::DEFAULT_TEMPLATE;
		} else {
			Utils::$context['lp_current_layout'] = $this->request()->get('layout')
				?? $this->session('lp')->get('frontpage_layout');
		}

		$this->session('lp')->put('frontpage_layout', Utils::$context['lp_current_layout']);

		Config::$modSettings['lp_frontpage_layout'] = $this->session('lp')->get('frontpage_layout');
	}

	private function getCurrentTemplate(): string
	{
		return match (true) {
			empty(Utils::$context['lp_frontpage_articles']) => 'empty',
			empty(Config::$modSettings['lp_frontpage_layout']) => 'wrong',
			default => 'home',
		};
	}

	private function preLoadImages(array $articles): void
	{
		$images = array_filter(array_column($articles, 'image'));

		foreach ($images as $image) {
			Utils::$context['html_headers'] .= "\n\t" . Str::html('link', [
				'rel'  => 'preload',
				'as'   => 'image',
				'href' => $image,
			]);
		}
	}

	private function simplePaginate(string $url, int $total, int $limit): string
	{
		$maxPages = (($total - 1) / $limit) * $limit;
		$prev     = Utils::$context['start'] - $limit;
		$next     = Utils::$context['start'] + $limit > $maxPages ? '' : Utils::$context['start'] + $limit;
		$paginate = '';
		$button   = Str::html('a')->class('button')->href('%s;start=%s');

		if ($prev >= 0) {
			$title     = Icon::get('arrow_left') . ' ' . __('prev');
			$paginate .= sprintf($button->startTag(), $url, $prev) . $title . $button->endTag();
		}

		if ($next) {
			$title     = __('next') . ' ' . Icon::get('arrow_right');
			$paginate .= sprintf($button->startTag(), $url, $next) . $title . $button->endTag();
		}

		return $paginate;
	}
}
