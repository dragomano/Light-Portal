<?php declare(strict_types=1);

/**
 * @package Light Portal
 * @link https://dragomano.ru/mods/light-portal
 * @author Bugo <bugo@dragomano.ru>
 * @copyright 2019-2026 Bugo
 * @license https://spdx.org/licenses/GPL-3.0-or-later.html GPL-3.0-or-later
 * @version 3.0
 */

namespace LightPortal\DataHandlers\Imports\Database;

use Bugo\Compat\Config;
use Bugo\Compat\Sapi;
use Bugo\Compat\Utils;
use LightPortal\DataHandlers\DataHandler;
use LightPortal\Enums\Permission;
use LightPortal\Plugins\LangHandler;
use LightPortal\UI\Tables\ImportButtonsRow;
use LightPortal\UI\Tables\PortalTableBuilder;
use LightPortal\Utils\Traits\HasRequest;
use LightPortal\Utils\Traits\HasTablePresenter;

use function LightPortal\app;

use const LP_NAME;

if (! defined('SMF'))
	die('No direct access...');

abstract class AbstractDatabaseImport extends DataHandler implements DatabaseImportInterface
{
	use HasRequest;
	use HasTablePresenter;

	protected string $type = 'custom';

	protected string $pluginName;

	protected string $formAction;

	protected string $uiTableId;

	protected string $sortColumn = 'title';

	abstract public function getAll(int $start, int $limit, string $sort): array;

	abstract public function getTotalCount(): int;

	public function main(): void
	{
		$texts = app(LangHandler::class)->get($this->pluginName);

		Utils::$context['page_area_title'] = __('lp_' . $this->entity . '_import');
		Utils::$context['page_title']      = __('lp_portal') . ' - ' . ($texts['label_name'] ?? Utils::$context['page_area_title']);

		Utils::$context['form_action'] = Config::$scripturl
			. '?action=admin;area=lp_' . $this->entity . ';sa=' . $this->formAction;

		Utils::$context[Utils::$context['admin_menu_name']]['tab_data'] = [
			'title'       => LP_NAME,
			'description' => $texts[$this->type . '_import_desc'] ?? '',
		];

		$this->run();

		$this->getTablePresenter()->show(
			PortalTableBuilder::make($this->uiTableId, __('lp_' . $this->entity . '_import'))
				->withParams(50, defaultSortColumn: $this->sortColumn)
				->setItems($this->getAll(...))
				->setCount($this->getTotalCount(...))
				->addColumns($this->defineUiColumns())
				->addRow(ImportButtonsRow::make())
		);
	}

	abstract protected function defineUiColumns(): array;

	abstract protected function getItems(array $ids): array;

	abstract protected function getResults(array $items): array;

	protected function run(): void
	{
		if ($this->request()->isEmpty($this->entity) && $this->request()->hasNot('import_all'))
			return;

		Sapi::setTimeLimit();

		$data = $this->request()->has($this->entity) && $this->request()->hasNot('import_all')
			? $this->request()->get($this->entity)
			: [];

		$items = $this->getItems($data);

		$this->startTransaction($items);

		$this->importItems($items);

		$this->finishTransaction();
	}

	protected function importItems(array $items): array
	{
		$translations = [];
		foreach ($items as $id => $item) {
			$translations[] = [
				'type'        => $this->type,
				'lang'        => Config::$language,
				'title'       => $item['title'] ?? '',
				'content'     => $item['content'] ?? '',
				'description' => $item['description'] ?? '',
			];

			unset($items[$id]['title'], $items[$id]['content'], $items[$id]['description']);
		}

		$results = $this->getResults($items);

		if ($translations && $results) {
			foreach ($results as $key => $value) {
				$translations[$key]['item_id'] = $value;
			}

			$results = $this->replaceTranslations($translations, false);
		}

		return $results;
	}

	protected function getPermission(array $row): int
	{
		$permissions = $this->extractPermissions($row);

		if (is_int($permissions)) {
			return $permissions;
		}

		return match (true) {
			count($permissions) == 1 && $permissions[0] == -1 => Permission::GUEST->value,
			count($permissions) == 1 && $permissions[0] == 0 => Permission::MEMBER->value,
			in_array(-1, $permissions, true),
			in_array(0, $permissions, true) => Permission::ALL->value,
			default => Permission::ADMIN->value,
		};
	}
}
