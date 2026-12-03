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

use Bugo\Compat\Config;
use Bugo\Compat\Lang;
use Bugo\Compat\Security;
use Bugo\Compat\User;
use Bugo\Compat\Utils;
use LightPortal\Areas\Traits\HasArea;
use LightPortal\Areas\Traits\HasDatastar;
use LightPortal\Database\PortalSqlInterface;
use LightPortal\Enums\License;
use LightPortal\Enums\PluginType;
use LightPortal\Enums\Tab;
use LightPortal\Events\EventDispatcherInterface;
use LightPortal\Plugins\ConfigHandler;
use LightPortal\Plugins\LangHandler;
use LightPortal\UI\Fields\CheckboxField;
use LightPortal\UI\Fields\CustomField;
use LightPortal\UI\Fields\SelectField;
use LightPortal\UI\Fields\TextField;
use LightPortal\UI\Fields\UrlField;
use LightPortal\UI\Partials\SelectFactory;
use LightPortal\Utils\DatastarSender;
use LightPortal\Utils\Language;
use LightPortal\Utils\Str;
use LightPortal\Utils\Traits\HasRequest;
use LightPortal\Utils\Traits\HasView;

use function LightPortal\app;

use const LP_ADDON_DIR;
use const LP_ADDON_PATTERN;
use const LP_NAME;

if (! defined('LP_NAME'))
	die('No direct access...');

class Handler
{
	use HasArea;
	use HasDatastar;
	use HasRequest;
	use HasView;

	private const PLUGIN_NAME = 'MyNewAddon';

	private array $plugin = [];

	public function __construct(private readonly EventDispatcherInterface $dispatcher) {}

	public function add(): void
	{
		$pluginTxt = app(LangHandler::class)->get('plugin_maker');

		Utils::$context['page_title']  = __('lp_portal') . ' - ' . $pluginTxt['add_title'];
		Utils::$context['form_action'] = Config::$scripturl . '?action=admin;area=lp_plugins;sa=add';

		$this->setFormSubmitContext();

		Utils::$context[Utils::$context['admin_menu_name']]['tab_data'] = [
			'title'       => LP_NAME,
			'description' => $pluginTxt['add_desc'],
		];

		$pluginTxt['add_info'] = sprintf(
			$pluginTxt['add_info'],
			Str::html('strong')
				->style('color', 'initial')
				->setHtml(LP_ADDON_DIR . '/' . Str::html('span', ['data-text' => '$plugin_name'])->setText(self::PLUGIN_NAME))
				->toHtml()
		);

		$directoryError = is_writable(LP_ADDON_DIR)
			? ''
			: sprintf($pluginTxt['addon_dir_not_writable'], LP_ADDON_DIR);

		$languages = $this->getForumLanguages();

		app()->add(Validator::class)->addArguments([PortalSqlInterface::class, EventDispatcherInterface::class]);

		$validator = app(Validator::class);

		$this->validateData($validator->validate(), $languages);

		$errors = $validator->getErrorMessages();

		$this->prepareFormFields($languages);
		$this->setData($errors);

		if (DatastarSender::isDatastarRequest()) {
			$this->sendFormUpdate($errors);
			exit;
		}

		$this->useCustomTemplate(params: [
			'pluginTxt'      => $pluginTxt,
			'languages'      => $languages,
			'postErrors'     => $this->getPostErrorsHtml($errors),
			'directoryError' => $directoryError,
			'options'        => $this->plugin['options'],
			'optionTypes'    => array_combine(
				[
					'text', 'url', 'color', 'int', 'float', 'check',
					'multiselect', 'select', 'range', 'title', 'desc', 'callback'
				],
				$pluginTxt['option_type_set']
			),
		]);

		Utils::obExit();
	}

	private function getForumLanguages(): array
	{
		$default  = 'english';
		$temp     = Lang::get();
		$baseLang = Language::getNameFromLocale(Config::$language);

		if (empty(Config::$modSettings['userLanguage'])) {
			$languages = [$default => $temp[Language::getFallbackValue()]];

			if ($baseLang !== $default) {
				$languages[$baseLang] = $temp[Config::$language];
			}

			return $languages;
		}

		$userLang = Language::getNameFromLocale(User::$me->language);

		return array_merge([
			$default  => $temp[Language::getFallbackValue()],
			$userLang => $temp[User::$me->language],
			$baseLang => $temp[Config::$language],
		]);
	}

	private function validateData(array $postData, array $languages): void
	{
		$defaults = app(ConfigHandler::class)->get('plugin_maker');

		$this->plugin = [
			'name'       => $postData['name'] ?? self::PLUGIN_NAME,
			'type'       => $postData['type'] ?? $this->plugin['type'] ?? PluginType::BLOCK->value,
			'icon'       => $postData['icon'] ?? $this->plugin['icon'] ?? '',
			'author'     => $postData['author']
								?? $this->plugin['author']
								?? $defaults['author']
								?? User::$me->name,
			'email'      => $postData['email'] ?? $this->plugin['email']
								?? $defaults['email']
								?? User::$me->email,
			'site'       => $postData['site']
								?? $this->plugin['site']
								?? $defaults['site']
								?? 'https://custom.simplemachines.org/index.php?mod=4244',
			'license'    => $postData['license']
								?? $this->plugin['license']
								?? $defaults['license']
								?? License::Gpl3->name,
			'smf_hooks'  => $postData['smf_hooks'] ?? $this->plugin['smf_hooks'] ?? false,
			'smf_ssi'    => $postData['smf_ssi'] ?? $this->plugin['smf_ssi'] ?? false,
			'components' => $postData['components'] ?? $this->plugin['components'] ?? false,
			'options'    => $this->plugin['options'] ?? []
		];

		$this->prepareTypes();
		$this->validateIcon();

		if (! empty($postData['option_name'])) {
			foreach ($postData['option_name'] as $id => $option) {
				if (empty($option))
					continue;

				$this->plugin['options'][$id] = [
					'name'         => $option,
					'type'         => $postData['option_type'][$id],
					'default'      => $postData['option_type'][$id] === 'check'
						? isset($postData['option_defaults'][$id])
						: ($postData['option_defaults'][$id] ?? ''),
					'variants'     => $postData['option_variants'][$id] ?? '',
					'translations' => [],
				];
			}
		}

		foreach (array_keys($languages) as $lang) {
			$this->plugin['titles'][$lang]
				= $postData['titles'][$lang] ?? $this->plugin['titles'][$lang] ?? '';

			$this->plugin['descriptions'][$lang]
				= $postData['descriptions'][$lang] ?? $this->plugin['descriptions'][$lang] ?? '';

			if (! empty($postData['option_translations'][$lang])) {
				foreach ($postData['option_translations'][$lang] as $id => $translation) {
					if (! empty($translation)) {
						$this->plugin['options'][$id]['translations'][$lang] = $translation;
					}
				}
			}
		}

		$this->plugin['titles']       = array_filter($this->plugin['titles']);
		$this->plugin['descriptions'] = array_filter($this->plugin['descriptions']);

		Str::cleanBbcode($this->plugin['descriptions']);
	}

	private function prepareFormFields(array $languages): void
	{
		$plugin = $this->plugin;
		$txt    = app(LangHandler::class)->get('plugin_maker');

		Security::checkSubmitOnce('register');

		$this->prepareIconList();

		TextField::make('name', $txt['name'])
			->setTab(Tab::CONTENT)
			->setDescription($txt['name_subtext'])
			->required()
			->setAttributes([
				'maxlength' => 255,
				'pattern'   => LP_ADDON_PATTERN,
				'style'     => 'width: 100%',
				'data-bind' => 'plugin_name',
			])
			->setValue($plugin['name']);

		CustomField::make('type', $txt['type'])
			->setTab(Tab::CONTENT)
			->setValue(static fn() => new TypeSelect(['value' => $plugin['type']]));

		CustomField::make('icon', __('current_icon'))
			->setTab(Tab::CONTENT)
			->setValue(static fn() => SelectFactory::icon([
				'icon' => $plugin['icon'],
				'type' => $plugin['type'],
			]));

		$this->setTitleField($languages);

		TextField::make('author', __('author'))
			->setTab('copyright')
			->setAttribute('maxlength', 255)
			->required()
			->setValue($plugin['author']);

		TextField::make('email', __('email'))
			->setTab('copyright')
			->setAttribute('maxlength', 255)
			->setAttribute('style', 'width: 100%')
			->setType('email')
			->setValue($plugin['email']);

		UrlField::make('site', __('website'))
			->setTab('copyright')
			->setDescription($txt['site_subtext'])
			->placeholder('https://custom.simplemachines.org/index.php?mod=4244')
			->setValue($plugin['site']);

		SelectField::make('license', $txt['license'])
			->setTab('copyright')
			->setOptions(array_merge(
				array_column(License::cases(), 'value', 'name'),
				['own' => $txt['license_own']]
			))
			->setValue($plugin['license']);

		CheckboxField::make('smf_hooks', $txt['use_smf_hooks'])
			->setValue($plugin['smf_hooks']);

		CheckboxField::make('smf_ssi', $txt['use_smf_ssi'])
			->setValue($plugin['smf_ssi']);

		CheckboxField::make('components', $txt['use_components'])
			->setValue($plugin['components']);

		$this->preparePostFields();
	}

	private function setTitleField(array $languages): void
	{
		$value = Str::html('div');

		if (count($languages) > 1) {
			$nav = Str::html('nav');
			if (! Utils::$context['right_to_left']) {
				$nav->class('floatleft');
			}

			foreach ($languages as $key => $lang) {
				$link = Str::html('a')
					->class('button floatnone')
					->setText($lang['name'])
					->setAttribute('data-class:active', "\$tab === '$key'")
					->setAttribute('data-on:click__prevent', implode('; ', [
						"\$tab = '$key'",
						"window.location.hash = '$key'",
						"setTimeout(() => { document.querySelector('input[name=\"descriptions[$key]\"]')?.focus() }, 50)",
					]));

				$nav->addHtml($link);
			}

			$value->addHtml($nav);
		}

		foreach ($languages as $key => $lang) {
			$inputDiv = Str::html('div')
				->setAttribute('data-show', "\$tab === '$key'");

			$inputTitle = Str::html('input')
				->setAttribute('type', 'text')
				->setAttribute('name', "titles[$key]")
				->setAttribute('value', $this->plugin['titles'][$key] ?? '')
				->placeholder(__('lp_title'));

			$inputDescription = Str::html('input')
				->setAttribute('type', 'text')
				->setAttribute('name', "descriptions[$key]")
				->setAttribute('value', $this->plugin['descriptions'][$key] ?? '')
				->placeholder(__('lp_page_description'));

			if ($lang['filename'] === Language::getFallbackValue()) {
				$inputDescription->setAttribute('required', 'required');
			}

			$inputDiv->addHtml($inputTitle);
			$inputDiv->addHtml($inputDescription);

			$value->addHtml($inputDiv);
		}

		CustomField::make('title', __('lp_title') . ' | ' . __('lp_page_description'))
			->setTab(Tab::CONTENT)
			->setValue($value);
	}

	private function setData(array $errors): void
	{
		if (
			$errors !== []
			|| empty($this->plugin)
			|| $this->request()->hasNot('save')
		)
			return;

		Security::checkSubmitOnce('check');

		$generator = new Generator($this->plugin);
		$generator->generate();

		$this->saveAuthorData();

		$this->response()->redirect('action=admin;area=lp_plugins;sa=main');
	}

	private function prepareTypes(): void
	{
		$types = explode(',', $this->plugin['type']);

		if (in_array(PluginType::GAMES->value, $types) || in_array(PluginType::SSI->value, $types)) {
			$types = array_unique(array_merge([PluginType::BLOCK->value], $types));
		}

		$this->plugin['types'] = $types;
	}

	private function validateIcon(): void
	{
		$types = $this->plugin['types'];
		$icon  = $this->plugin['icon'];

		$excludes = [
			PluginType::BLOCK->value,
			PluginType::GAMES->value,
			PluginType::SSI->value,
		];

		if (empty(array_intersect($types, $excludes)) || $icon === 'undefined') {
			$this->plugin['icon'] = '';
		}
	}

	private function saveAuthorData(): void
	{
		app(ConfigHandler::class)->save('plugin_maker', [
			'author'  => $this->plugin['author'],
			'email'   => $this->plugin['email'],
			'site'    => $this->plugin['site'],
			'license' => $this->plugin['license'],
		]);
	}
}
