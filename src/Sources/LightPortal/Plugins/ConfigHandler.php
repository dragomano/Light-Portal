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

namespace LightPortal\Plugins;

use LightPortal\Repositories\PluginRepositoryInterface;

if (! defined('LP_NAME'))
	die('No direct access...');

class ConfigHandler
{
	private ?array $settings = null;

	public function __construct(private readonly PluginRepositoryInterface $repository) {}

	public function get(string $name): array
	{
		$this->settings ??= $this->repository->getSettings();

		return $this->settings[$name] ?? [];
	}

	public function save(string $name, array $values): void
	{
		$settings = $this->get($name);

		$this->repository->changeSettings($name, $values);

		$this->settings[$name] = array_replace($settings, $values);
	}
}
