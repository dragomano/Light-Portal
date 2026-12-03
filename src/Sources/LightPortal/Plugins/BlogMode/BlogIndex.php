<?php declare(strict_types=1);

/**
 * @package BlogMode (Light Portal)
 * @link https://custom.simplemachines.org/index.php?mod=4244
 * @author Bugo <bugo@dragomano.ru>
 * @copyright 2024-2026 Bugo
 * @license https://spdx.org/licenses/GPL-3.0-or-later.html GPL-3.0-or-later
 *
 * @category plugin
 * @version 03.12.26
 */

namespace LightPortal\Plugins\BlogMode;

use Bugo\Compat\Config;
use Bugo\Compat\Utils;
use LightPortal\Actions\FrontPage;
use LightPortal\Utils\Traits\HasBreadcrumbs;
use LightPortal\Plugins\LangHandler;
use LightPortal\Plugins\ConfigHandler;

use function LightPortal\app;

if (! defined('LP_NAME'))
	die('No direct access...');

class BlogIndex
{
	use HasBreadcrumbs;

	private readonly FrontPage $front;

	private readonly string $action;

	public function __construct()
	{
		$this->front = app(FrontPage::class);

		$this->action = app(ConfigHandler::class)->get('blog_mode')['blog_action'] ?? '';
	}

	public function show(): void
	{
		$this->front->show();

		Utils::$context['canonical_url'] = Config::$scripturl . '?action=' . $this->action;

		Utils::$context['page_title'] = Utils::$context['forum_name'] . ' - ' . app(LangHandler::class)->get('blog_mode')['menu_item_title'];

		$this->breadcrumbs()
			->remove(1)
			->add(app(LangHandler::class)->get('blog_mode')['menu_item_title']);
	}
}
