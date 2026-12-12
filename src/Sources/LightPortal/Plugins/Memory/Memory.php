<?php declare(strict_types=1);

/**
 * @package Memory (Light Portal)
 * @link https://custom.simplemachines.org/index.php?mod=4244
 * @author Bugo <bugo@dragomano.ru>
 * @copyright 2025-2026 Bugo
 * @license https://opensource.org/licenses/MIT MIT
 *
 * @category plugin
 * @version 09.12.26
 */

namespace LightPortal\Plugins\Memory;

use LightPortal\Enums\License;
use LightPortal\Plugins\CreditsFactory;
use LightPortal\Plugins\Event;
use LightPortal\Plugins\GameBlock;
use LightPortal\Plugins\PluginAttribute;

if (! defined('LP_NAME'))
	die('No direct access...');

#[PluginAttribute(icon: 'fas fa-memory')]
class Memory extends GameBlock
{
	public function prepareAssets(Event $e): void
	{
		$e->args->builder->scripts()->addBundled('memory.js');
	}

	public function prepareContent(Event $e): void
	{
		$this->handleApiRequest($e);

		$apiData = $this->getApiData($e);

		echo /** @lang text */ '
		<div
			class="memory_game"
			id="memory_game_' . $e->args->id . '"
			data-api-data="' . htmlspecialchars(json_encode($apiData), ENT_QUOTES) . '"
		></div>
		<script type="module">
			loadPortalScript("' . $this->getGameScript('memory.js') . '", true)
		</script>';
	}

	public function credits(Event $e): void
	{
		$e->args->links[$this->name] = CreditsFactory::make()
			->title('@dragomano/memory-game')
			->link('https://github.com/dragomano/memory-game')
			->author('Bugo')
			->license(License::Mit)
			->toArray();
	}

	protected function getApiData(Event $e): array
	{
		return ['context' => ['locale' => $this->getGameLocale()]];
	}
}
