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

namespace LightPortal\Articles\Queries;

use Laminas\Db\Sql\Predicate\Expression;
use Laminas\Db\Sql\Select;
use LightPortal\Enums\PortalHook;
use LightPortal\Utils\Setting;
use LightPortal\Utils\Traits\HasParamJoins;
use LightPortal\Utils\Traits\HasTranslationJoins;

if (! defined('SMF'))
	die('No direct access...');

class PageArticleQuery extends AbstractArticleQuery
{
	use HasParamJoins;
	use HasTranslationJoins;

	/** @return list<int> */
	public function getPageIdsInOrder(): array
	{
		$select = $this->buildCountSelect()->order(
			new Expression($this->orders[$this->sorting]),
		);

		$this->applyJoins($select);
		$this->applyWheres($select);

		$ids = [];
		foreach ($this->sql->execute($select) as $row) {
			$id       = (int) $row['page_id'];
			$ids[$id] = $id;
		}

		return array_values($ids);
	}

	public function restrictDataToPages(array $pageIds): void
	{
		$this->params['data_page_ids'] = $pageIds;
	}

	public function getAdjacentPagesInOrder(int $pageId, array $pageIds): array
	{
		$index = array_search($pageId, $pageIds, true);
		if ($index === false) {
			return [];
		}

		$neighbors = array_filter([
			'prev' => $pageIds[$index - 1] ?? null,
			'next' => $pageIds[$index + 1] ?? null,
		]);
		if ($neighbors === []) {
			return [];
		}

		$select = $this->buildCountSelect()
			->columns(['page_id', 'slug', ...$this->getTranslationColumns(['title'], 't', 'tf')])
			->where(['p.page_id' => [$pageId, ...array_values($neighbors)]]);

		$this->applyJoins($select);
		$this->applyWheres($select);

		$pages = [];
		foreach ($this->sql->execute($select) as $row) {
			$pages[$row['page_id']] = $row;
		}

		return isset($pages[$pageId])
			? array_map(static fn(int $id) => $pages[$id] ?? [], $neighbors)
			: [];
	}

	public function getAdjacentPages(int $pageId): array
	{
		[$name, $direction] = explode(';', $this->sorting) + [1 => 'asc'];

		$field     = $this->getSortFields()[$name];
		$ascending = $direction === 'asc';

		$base = $this->buildPageSelect()->columns([
			'slug',
			'sort_value' => new Expression($field),
			...$this->getTranslationColumns(['title'], 't', 'tf'),
		]);

		$this->applyJoins($base);
		$this->applyWheres($base);

		$current = $this->sql->execute((clone $base)->where(['p.page_id' => $pageId]))->current();
		if (empty($current)) {
			return [];
		}

		$nearby = [];
		foreach (['prev' => ! $ascending, 'next' => $ascending] as $side => $forward) {
			$op    = $forward ? '>' : '<';
			$order = $forward ? 'ASC' : 'DESC';

			$select = (clone $base)
				->where(new Expression("($field, p.page_id) $op (?, ?)", [$current['sort_value'], $pageId]))
				->order(new Expression("$field $order, p.page_id $order"))
				->limit(1);

			$nearby[$side] = $this->sql->execute($select)->current() ?: [];
		}

		return $nearby;
	}

	protected function getOrders(): array
	{
		$orders = [];
		foreach ($this->getSortFields() as $name => $field) {
			$orders[$name . ';desc'] = "$field DESC, p.page_id DESC";

			$orders[$name] = "$field ASC, p.page_id ASC";
		}

		return $orders;
	}

	protected function getEventHook(): PortalHook
	{
		return PortalHook::frontPages;
	}

	protected function buildDataSelect(): Select
	{
		$select = $this->buildPageSelect()->join(
			['com_mem' => 'members'],
			'com.author_id = com_mem.id_member',
			['comment_author_name' => new Expression("COALESCE(com_mem.real_name, '')")],
			Select::JOIN_LEFT
		);

		$this->addTranslationJoins($select, [
			'primary' => 'cat.category_id',
			'entity'  => 'category',
			'fields'  => ['cat_title' => 'title'],
			'alias'   => 'cat_t',
		]);

		if (isset($this->params['data_page_ids'])) {
			$select->where(['p.page_id' => $this->params['data_page_ids']]);
		}

		return $select->columns([
			Select::SQL_STAR,
			'date' => new Expression('GREATEST(p.created_at, p.updated_at)'),
			...$this->getTranslationColumns(['title', 'content', 'description'], 't', 'tf'),
		]);
	}

	protected function buildCountSelect(): Select
	{
		return $this->sql->select()
			->from(['p' => 'lp_pages'])
			->columns(['page_id'])
			->join(
				['cat' => 'lp_categories'],
				'cat.category_id = p.category_id',
				[],
				Select::JOIN_LEFT
			);
	}

	protected function applyBaseConditions(Select $select): void
	{
		$this->addTranslationJoins($select, ['columns' => []]);

		$select->where([
			'p.status'          => $this->params['status'],
			'p.deleted_at'      => $this->params['deleted_at'],
			'p.entry_type'      => $this->params['entry_type'],
			'p.created_at <= ?' => $this->params['current_time'],
		]);

		if (! empty($this->params['selected_categories'])) {
			$select->where(['p.category_id' => $this->params['selected_categories']]);
		}

		$select->where(['p.permissions' => $this->params['permissions']]);
		$select->where(new Expression('(cat.status = ? OR p.category_id = 0)', $this->params['status']));
		$select->where(new Expression("COALESCE(NULLIF(t.title, ''), tf.title, '') <> ''"));
	}

	private function getSortFields(): array
	{
		return [
			'created'      => 'p.created_at',
			'updated'      => 'GREATEST(p.created_at, p.updated_at)',
			'last_comment' => 'COALESCE(com.created_at, 0)',
			'title'        => "COALESCE(NULLIF(t.title, ''), tf.title, '')",
			'author_name'  => "COALESCE(mem.real_name, '')",
			'num_views'    => 'p.num_views',
			'num_replies'  => $this->getVisibleCommentCount(),
		];
	}

	private function getVisibleCommentCount(): string
	{
		return 'CASE WHEN ' . $this->getCommentsEnabledCondition() . ' THEN p.num_comments ELSE 0 END';
	}

	private function getCommentsEnabledCondition(): string
	{
		return Setting::getCommentBlock() === 'default' ? "COALESCE(par.value, '0') != '0'" : '1 = 0';
	}

	private function buildPageSelect(): Select
	{
		$select = $this->sql->select()
			->from(['p' => 'lp_pages'])
			->join(
				['cat' => 'lp_categories'],
				'cat.category_id = p.category_id',
				['cat_icon' => 'icon'],
				Select::JOIN_LEFT
			)
			->join(
				['mem' => 'members'],
				'p.author_id = mem.id_member',
				['author_name' => new Expression("COALESCE(mem.real_name, '')")],
				Select::JOIN_LEFT
			);

		$this->addParamJoins($select, [
			'params' => [
				'allow_comments' => [
					'alias'   => 'par',
					'columns' => ['num_comments' => new Expression($this->getVisibleCommentCount())],
				]
			]
		]);

		return $select->join(
			['com' => 'lp_comments'],
			new Expression('p.last_comment_id = com.id AND ' . $this->getCommentsEnabledCondition()),
			[
				'comment_date'      => 'created_at',
				'comment_author_id' => 'author_id',
			],
			Select::JOIN_LEFT
		);
	}
}
