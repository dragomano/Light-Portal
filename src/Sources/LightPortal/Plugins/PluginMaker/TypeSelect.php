<?php declare(strict_types=1);

/**
 * @package PluginMaker (Light Portal)
 * @link https://custom.simplemachines.org/index.php?mod=4244
 * @author Bugo <bugo@dragomano.ru>
 * @copyright 2021-2026 Bugo
 * @license https://spdx.org/licenses/GPL-3.0-or-later.html GPL-3.0-or-later
 *
 * @category plugin
 * @version 03.12.26
 */

namespace LightPortal\Plugins\PluginMaker;

use LightPortal\Enums\PluginType;
use LightPortal\UI\Partials\AbstractSelect;
use LightPortal\Plugins\LangHandler;

use function LightPortal\app;

if (! defined('LP_NAME'))
	die('No direct access...');

final class TypeSelect extends AbstractSelect
{
	public function getData(): array
	{
		$types = PluginType::all();

		$data = [];
		foreach ($types as $key => $value) {
			$data[] = [
				'label' => $value,
				'value' => $key,
			];
		}

		return $data;
	}

	protected function getDefaultParams(): array
	{
		return [
			'id'       => 'type',
			'multiple' => true,
			'hint'     => app(LangHandler::class)->get('plugin_maker')['type_select'],
		];
	}
}
