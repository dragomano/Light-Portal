<?php declare(strict_types=1);

/**
 * @package Light Portal
 * @link https://dragomano.ru/mods/light-portal
 * @author Bugo <bugo@dragomano.ru>
 * @copyright 2019-2026 Bugo
 * @license https://spdx.org/licenses/GPL-3.0-or-later.html GPL-3.0-or-later
 *
 * @version 3.0
 */

namespace LightPortal\Articles\Services;

use LightPortal\Articles\Queries\PageArticleQuery;
use LightPortal\Enums\EntryType;
use LightPortal\Events\EventDispatcherInterface;
use LightPortal\Repositories\PageRepositoryInterface;
use LightPortal\Utils\Traits\HasRequest;

use const LP_PAGE_URL;

if (! defined('SMF'))
	die('No direct access...');

class CategoryPageArticleService extends PageArticleService
{
	use HasRequest;

	public function __construct(
		private readonly PageArticleQuery $categoryQuery,
		EventDispatcherInterface $dispatcher,
		PageRepositoryInterface $repository
	) {
		parent::__construct($categoryQuery, $dispatcher, $repository);
	}

	public function getParams(): array
	{
		return $this->getCategoryParams((int) $this->request()->get('id'));
	}

	public function getAdjacentPages(
		int $pageId,
		int $categoryId,
		string $sort,
		string $entryType = EntryType::DEFAULT->value
	): array
	{
		if ($entryType === EntryType::DRAFT->value) {
			return [];
		}

		$params = $this->getCategoryParams($categoryId);

		$params['entry_type'] = $entryType;

		$this->categoryQuery->init($params);
		$this->categoryQuery->setSorting($sort);

		return $this->categoryQuery->getAdjacentPages($pageId);
	}

	protected function getRules(array $row): array
	{
		$rules  = parent::getRules($row);
		$suffix = ';from_category;sort=' . rawurlencode($this->categoryQuery->getSorting());

		$rules['link'] = static fn($row) => LP_PAGE_URL . $row['slug'] . $suffix;

		return $rules;
	}

	private function getCategoryParams(int $categoryId): array
	{
		$params = parent::getParams();

		$params['selected_categories'] = [$categoryId];

		return $params;
	}
}
