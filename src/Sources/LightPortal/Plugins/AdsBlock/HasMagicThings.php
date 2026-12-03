<?php declare(strict_types=1);

/**
 * @package AdsBlock (Light Portal)
 * @link https://custom.simplemachines.org/index.php?mod=4244
 * @author Bugo <bugo@dragomano.ru>
 * @copyright 2020-2026 Bugo
 * @license https://spdx.org/licenses/GPL-3.0-or-later.html GPL-3.0-or-later
 *
 * @category plugin
 * @version 03.12.26
 */

namespace LightPortal\Plugins\AdsBlock;

use Bugo\Compat\Utils;
use LightPortal\Enums\ContentType;
use LightPortal\UI\TemplateLoader;
use LightPortal\Plugins\ConfigHandler;

use function LightPortal\app;

trait HasMagicThings
{
	protected function isRepliesBelowMinimum(): bool
	{
		$minimum = app(ConfigHandler::class)->get('ads_block')['min_replies'] ?? null;

		return $minimum !== null && Utils::$context['topicinfo']['num_replies'] < (int) $minimum;
	}

	protected function showBlocks(string $panel = ''): void
	{
		echo TemplateLoader::fromFile('partials/_panel', [
			'panel'        => $panel,
			'blocks'       => app(AdsBlock::class)->getAdBlocks(),
			'contentTypes' => ContentType::available(),
		], false);
	}
}
