<?php declare(strict_types=1);

/**
 * @package TwigLayouts (Light Portal)
 * @link https://custom.simplemachines.org/index.php?mod=4244
 * @author Bugo <bugo@dragomano.ru>
 * @copyright 2023-2026 Bugo
 * @license https://opensource.org/licenses/MIT MIT
 *
 * @category plugin
 * @version 03.12.26
 */

namespace LightPortal\Plugins\TwigLayouts;

use Bugo\Compat\Theme;
use LightPortal\Enums\ContentClass;
use LightPortal\Enums\License;
use LightPortal\Enums\PluginType;
use LightPortal\Plugins\CreditsFactory;
use LightPortal\Plugins\Event;
use LightPortal\Plugins\Plugin;
use LightPortal\Plugins\PluginAttribute;
use LightPortal\Plugins\SettingsFactory;
use LightPortal\Utils\Str;

if (! defined('LP_NAME'))
	die('No direct access...');

#[PluginAttribute(type: PluginType::FRONTPAGE, showSaveButton: false)]
class TwigLayouts extends Plugin
{
	private string $extension = '.twig';

	public function getDisplayTexts(): array
	{
		$txt = parent::getDisplayTexts();

		$txt['note'] = sprintf(
			$txt['note'],
			$this->extension,
			Theme::$current->settings['default_theme_dir'] . DIRECTORY_SEPARATOR . 'portal_layouts'
		);

		return $txt;
	}

	public function addSettings(Event $e): void
	{
		$e->args->settings[$this->name] = SettingsFactory::make()
			->desc('note')
			->title('example')
			->custom('_', $this->showExamples())
			->toArray();
	}

	public function frontLayouts(Event $e): void
	{
		if (! str_contains($e->args->layout, $this->extension))
			return;

		$e->args->renderer = new TwigRenderer();
	}

	public function layoutExtensions(Event $e): void
	{
		$e->args->extensions[] = $this->extension;
	}

	public function credits(Event $e): void
	{
		$e->args->links[$this->name] = CreditsFactory::make()
			->title('Twig')
			->link('https://github.com/twigphp/Twig')
			->author('Twig Team')
			->license(License::Bsd3, 'https://github.com/twigphp/Twig/blob/3.x/LICENSE')
			->toArray();
	}

	private function showExamples(): string
	{
		$examples = glob(__DIR__ . '/layouts/*' . $this->extension);

		$list = Str::html('ul', ['class' => 'bbc_list']);

		foreach ($examples as $file) {
			$file = basename($file);
			$list->addHtml(
				Str::html('li')->setHtml(
					Str::html('a', $file)->href(LP_ADDON_URL . '/TwigLayouts/layouts/' . $file)
				)
			);
		}

		return Str::html('div', ['class' => ContentClass::ROUNDFRAME->value])
			->setHtml($list)
			->toHtml();
	}
}
