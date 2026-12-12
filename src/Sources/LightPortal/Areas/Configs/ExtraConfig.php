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

namespace LightPortal\Areas\Configs;

use Bugo\Bricks\Settings\CallbackConfig;
use Bugo\Bricks\Settings\CheckConfig;
use Bugo\Bricks\Settings\ConfigBuilder;
use Bugo\Bricks\Settings\DividerConfig;
use Bugo\Bricks\Settings\IntConfig;
use Bugo\Bricks\Settings\SelectConfig;
use Bugo\Bricks\Settings\TextConfig;
use Bugo\Bricks\Settings\TitleConfig;
use Bugo\Compat\Actions\Admin\ACP;
use Bugo\Compat\{Config, Lang, User, Utils};
use LightPortal\Enums\PortalHook;
use LightPortal\Events\EventDispatcherInterface;
use LightPortal\Utils\InputFilter;
use LightPortal\Utils\Setting;
use LightPortal\Utils\Str;

use function LightPortal\app;

if (! defined('SMF'))
	die('No direct access...');

final class ExtraConfig extends AbstractConfig
{
	public function __construct(private readonly InputFilter $inputFilter) {}

	public function show(): void
	{
		Utils::$context['page_title'] = Utils::$context['settings_title'] = __('lp_extra');
		Utils::$context['post_url']   = Config::$scripturl . '?action=admin;area=lp_settings;sa=extra;save';

		$this->addDefaultValues([
			'lp_num_comments_per_page' => 10,
			'lp_page_maximum_tags'     => 10,
		]);

		$vars = ConfigBuilder::make()->addVars([
			...$this->getPageSettings(),
			...$this->getCommentSettings(),
			...$this->getAdditionalSettings(),
			...$this->getMainMenuSettings(),
			...$this->getFontAwesomeSettings(),
		]);

		$configVars = $vars->build();

		// Save
		if ($this->request()->has('save')) {
			User::$me->checkSession();

			$urlSettings = $this->inputFilter->filter([
				['url', 'lp_menu_separate_subsection_href'],
				['url', 'lp_fa_custom'],
				['url', 'lp_fa_kit'],
			]);

			foreach ($urlSettings as $key => $value) {
				if ($value !== false) {
					$this->post()->put($key, $value);
				} else {
					$this->post()->put($key, '');
				}
			}

			$saveVars = $configVars;
			ACP::saveDBSettings($saveVars);

			$this->session()->put('adm-save', true);
			$this->cache()->flush();

			$this->response()->redirect('action=admin;area=lp_settings;sa=extra');
		}

		ACP::prepareDBSettingContext($configVars);
	}

	private function getPageSettings(): array
	{
		return [
			CheckConfig::make('lp_show_tags_on_page'),

			SelectConfig::make('lp_page_og_image')
				->setOptions(__('lp_page_og_image_set')),

			CheckConfig::make('lp_show_prev_next_links'),

			CheckConfig::make('lp_show_related_pages'),

			DividerConfig::make(),
		];
	}

	private function getCommentSettings(): array
	{
		$labels    = __('lp_comment_block_set');
		$providers = ['none' => $labels[0], 'default' => $labels[1]];

		app(EventDispatcherInterface::class)->dispatch(
			PortalHook::commentProviders,
			['providers' => &$providers],
		);

		asort($providers);

		return [
			/* @uses template_callback_comment_settings_before */
			CallbackConfig::make('comment_settings_before'),

			SelectConfig::make('lp_comment_block')
				->setOptions($providers)
				->setJavaScript('data-bind="comment_block"'),

			IntConfig::make('lp_time_to_change_comments')
				->setPostInput(__('manageposts_minutes'))
				->setJavaScript('data-attr:disabled="$comment_block !== \'default\'"'),

			IntConfig::make('lp_num_comments_per_page')
				->setJavaScript('data-attr:disabled="$comment_block !== \'default\'"'),

			SelectConfig::make('lp_comment_sorting')
				->setOptions([
					__('lp_sort_by_created'),
					__('lp_sort_by_created_desc'),
					__('lp_sort_by_updated'),
					__('lp_sort_by_updated_desc'),
				])
				->setJavaScript('data-attr:disabled="$comment_block !== \'default\'"'),

			/* @uses template_callback_comment_settings_after */
			CallbackConfig::make('comment_settings_after'),

			DividerConfig::make(),
		];
	}

	private function getAdditionalSettings(): array
	{
		return [
			IntConfig::make('lp_page_maximum_tags')
				->setMin(1),

			SelectConfig::make('lp_permissions_default')
				->setOptions(__('lp_permissions')),

			CheckConfig::make('lp_hide_blocks_in_acp'),
		];
	}

	private function getMainMenuSettings(): array
	{
		return [
			TitleConfig::make('mobile_user_menu'),

			/* @uses template_callback_menu_settings_before */
			CallbackConfig::make('menu_settings_before'),

			CheckConfig::make('lp_menu_separate_subsection')
				->setHelp('lp_menu_separate_subsection_help')
				->setJavaScript('data-bind="separate_subsection"'),

			TextConfig::make('lp_menu_separate_subsection_title')
				->setHelp('lp_menu_separate_subsection_title_help')
				->setJavaScript('data-attr:disabled="$separate_subsection === false"')
				->setSize('75" placeholder="{lp_pages}'),

			TextConfig::make('lp_menu_separate_subsection_href')
				->setJavaScript('data-attr:disabled="$separate_subsection === false"')
				->setSize('75" placeholder="' . Config::$scripturl),

			/* @uses template_callback_menu_settings_after */
			CallbackConfig::make('menu_settings_after'),
		];
	}

	private function getFontAwesomeSettings(): array
	{
		Lang::setTxt(
			'lp_fa_source_title',
			__('lp_fa_source_title') . Str::html('img', [
				'class' => 'floatright',
				'src'   => 'https://data.jsdelivr.com/v1/package/npm/@fortawesome/fontawesome-free/badge?style=rounded',
				'alt'   => '',
			])
		);

		return [
			TitleConfig::make('lp_fa_source_title'),

			SelectConfig::make('lp_fa_source')
				->setOptions([
					'none'      => __('no'),
					'css_cdn'   => __('lp_fa_source_css_cdn'),
					'css_local' => __('lp_fa_source_css_local'),
					'custom'    => __('lp_fa_custom'),
					'kit'       => __('lp_fa_kit'),
				])
				->setOnChange('document.getElementById(\'lp_fa_custom\').disabled = this.value !== \'custom\';
					document.getElementById(\'lp_fa_kit\').disabled = this.value !== \'kit\';'),

			TextConfig::make('lp_fa_custom')
				->setDisabled(Setting::get('lp_fa_source', 'string', '') !== 'custom')
				->setSize('75'),

			TextConfig::make('lp_fa_kit')
				->setDisabled(isset(Config::$modSettings['lp_fa_kit']) && Config::$modSettings['lp_fa_source'] !== 'kit')
				->setSize('75" placeholder="https://kit.fontawesome.com/xxx.js'),
		];
	}
}
