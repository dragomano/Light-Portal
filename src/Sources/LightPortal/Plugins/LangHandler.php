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

use Bugo\Compat\User;
use LightPortal\Utils\Language;

if (! defined('LP_NAME'))
	die('No direct access...');

class LangHandler
{
	private array $catalogs = [];

	public function get(string $name): array
	{
		return $this->catalogs[$name] ?? [];
	}

	public function getForDisplay(string $name): array
	{
		$plugin = PluginHandler::getLoadedPlugin($name);

		return $plugin instanceof Plugin ? $plugin->getDisplayTexts() : $this->get($name);
	}

	public function load(string $path, string $name): array
	{
		if (! isset($this->catalogs[$name])) {
			if (! isset(User::$me)) {
				User::load();
			}

			$language  = Language::getNameFromLocale(User::$me->language);
			$languages = array_unique([Language::FALLBACK, $language]);

			$this->catalogs[$name] = array_merge(
				...array_map(static function (string $language) use ($path): array {
					$file = $path . 'langs' . DIRECTORY_SEPARATOR . $language . '.php';

					return is_file($file) ? require $file : [];
				}, $languages)
			);
		}

		return $this->catalogs[$name];
	}
}
