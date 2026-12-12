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

namespace LightPortal\Plugins;

use Bugo\Compat\ErrorHandler;
use Bugo\Compat\Utils;
use LightPortal\Assets\AssetBuilder;
use LightPortal\Assets\AssetHandler;
use LightPortal\Enums\PortalHook;
use LightPortal\Events\EventManager;
use LightPortal\Utils\Setting;
use LightPortal\Utils\Str;
use Throwable;

use function LightPortal\app;

if (! defined('LP_NAME'))
	die('No direct access...');

final readonly class PluginHandler
{
	private const SERVICE_PREFIX = 'plugin.';

	public function __construct(
		private EventManager $manager,
		private AssetHandler $assetHandler,
		private LangHandler $langHandler,
		array $plugins = []
	) {
		$this->prepareListeners($plugins);
		$this->prepareAssets();
		$this->assetHandler->minify();
	}

	public static function getLoadedPlugin(string $name): ?PluginInterface
	{
		$service = self::SERVICE_PREFIX . $name;

		return app()->has($service) ? app($service) : null;
	}

	public static function getLoadedPlugins(): array
	{
		if (! app()->has('plugins')) {
			return [];
		}

		$warehouse = [];

		try {
			$warehouse = app()->get('plugins');
		} catch (Throwable $e) {
			ErrorHandler::log(
				'[LP] pluginHandler: ' . $e->getMessage(),
				file: $e->getFile(),
				line: $e->getLine(),
			);
		}

		$processed = array_map(function (PluginInterface $plugin) {
			$data = get_object_vars($plugin);

			$data['name'] = $plugin->getCamelName();

			return [$plugin->getSnakeName() => $data];
		}, $warehouse);

		return array_merge(...$processed);
	}

	public function getManager(): EventManager
	{
		return $this->manager;
	}

	private function prepareAssets(): void
	{
		$assets = [];

		foreach ($this->manager->getAll(PortalHook::prepareAssets->name) as $listener) {
			$builder = new AssetBuilder($listener);
			$event   = new Event((object) ['builder' => $builder]);

			$listener->prepareAssets($event);

			$builder->appendTo($assets);
		}

		$this->assetHandler->prepare($assets);
	}

	private function prepareListeners(array $plugins = []): void
	{
		$plugins = $plugins ?: Setting::getEnabledPlugins();

		if ($plugins === [] || isset(Utils::$context['uninstalling']))
			return;

		foreach ($plugins as $pluginName) {
			$className = __NAMESPACE__ . "\\$pluginName\\$pluginName";

			if (! class_exists($className) || app()->has($className))
				continue;

			$this->handlePlugin($pluginName);

			app()->add($className)->addTag('plugins');

			$plugin = app($className);

			app()->set(self::SERVICE_PREFIX . $plugin->getSnakeName(), $plugin);

			$this->manager->addHookListener($plugin);
		}
	}

	private function handlePlugin(string $pluginName): void
	{
		$snakeName = Str::getSnakeName($pluginName);
		$path      = __DIR__ . DIRECTORY_SEPARATOR . $pluginName . DIRECTORY_SEPARATOR;

		$this->assetHandler->handle($path, $pluginName);
		$this->langHandler->load($path, $snakeName);
	}
}
