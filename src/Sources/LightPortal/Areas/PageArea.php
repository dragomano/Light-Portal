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

namespace LightPortal\Areas;

use Bugo\Bricks\Tables\DateColumn;
use Bugo\Bricks\Tables\IdColumn;
use Bugo\Compat\Config;
use Bugo\Compat\ErrorHandler;
use Bugo\Compat\Lang;
use Bugo\Compat\Logging;
use Bugo\Compat\Theme;
use Bugo\Compat\User;
use Bugo\Compat\Utils;
use LightPortal\Areas\Traits\HasPageBrowseTypes;
use LightPortal\Areas\Traits\HasPageFilters;
use LightPortal\Enums\ContentType;
use LightPortal\Plugins\PluginHandler;
use LightPortal\Enums\EntryType;
use LightPortal\Enums\FrontPageMode;
use LightPortal\Enums\PortalHook;
use LightPortal\Enums\Status;
use LightPortal\Enums\Tab;
use LightPortal\Events\EventDispatcherInterface;
use LightPortal\Models\PageFactory;
use LightPortal\Repositories\PageRepositoryInterface;
use LightPortal\UI\TemplateLoader;
use LightPortal\UI\Fields\CheckboxField;
use LightPortal\UI\Fields\CustomField;
use LightPortal\UI\Fields\TextareaField;
use LightPortal\UI\Fields\TextField;
use LightPortal\UI\Partials\SelectFactory;
use LightPortal\UI\Tables\NumViewsColumn;
use LightPortal\UI\Tables\PageContextMenuColumn;
use LightPortal\UI\Tables\PageSearchRow;
use LightPortal\UI\Tables\PageSlugColumn;
use LightPortal\UI\Tables\PageStatusColumn;
use LightPortal\UI\Tables\PageTypeSelectRow;
use LightPortal\UI\Tables\PortalTableBuilderInterface;
use LightPortal\UI\Tables\TitleColumn;
use LightPortal\Utils\DatastarSender;
use LightPortal\Utils\Setting;
use LightPortal\Utils\Str;
use LightPortal\Validators\PageValidator;

use const LP_NAME;

if (! defined('SMF'))
	die('No direct access...');

final class PageArea extends AbstractArea
{
	use HasPageBrowseTypes;
	use HasPageFilters;

	public function __construct(PageRepositoryInterface $repository, EventDispatcherInterface $dispatcher)
	{
		parent::__construct($repository, $dispatcher);
	}

	protected function checkPermissions(): void
	{
		User::$me->isAllowedTo(['light_portal_manage_pages_own', 'light_portal_manage_pages_any']);
	}

	protected function getEntityName(): string
	{
		return 'page';
	}

	protected function getEntityNamePlural(): string
	{
		return 'pages';
	}

	protected function getCustomActionHandlers(): array
	{
		return [
			'search_items'   => fn($data) => $this->handleSearch(
				$data['search_items'] ?? '',
				$data['page_type'] ?? null
			),
			'restore_item'   => fn($data) => $this->handleRestore($data['restore_item']),
			'remove_forever' => fn($data) => $this->handleRemoveForever($data['remove_forever']),
		];
	}

	protected function setupMainContext(): void
	{
		// The browse view (own pages, moderation, deleted ones) and the search are parts of the request
		$this->calculateParams();
		$this->calculateTypes();

		parent::setupMainContext();

		$suffix = ';sa=main' . $this->type;

		if (! empty(Utils::$context['search_params'])) {
			$suffix .= ';params=' . Utils::$context['search_params'];
		}

		$search = (string) $this->request()->get('search');

		if ($search !== '') {
			$suffix .= ';search=' . urlencode($search);
		}

		// Datastar encodes semicolons, so the action URL uses ampersands as separators
		Utils::$context['lp_actions_url'] .= str_replace(';', '&', $suffix);
	}

	/**
	 * The signals live outside the list, so patching the list never rewrites what is being typed or selected
	 */
	protected function showMainContent(): void
	{
		// The number of pages matching the current filters, shown and patched with the search row
		Utils::$context['lp_pages_found'] = $this->getRowCount();

		echo Str::html('div', [
			'hidden'       => true,
			'data-signals' => '{ search: ' . Utils::$smcFunc['json_encode']($this->searchString ?? '')
				. ', page_type: ' . Utils::$smcFunc['json_encode']($this->entryType ?? EntryType::DEFAULT->value)
				. ', pages_found: ' . Utils::$context['lp_pages_found'] . ' }',
		])->toHtml();

		parent::showMainContent();
	}

	/**
	 * Pages keep a counter for every browse view, so there is no single value to return
	 */
	protected function patchCounters(?int $delta = null): ?int
	{
		return null;
	}

	protected function afterRowRemoved(int $id): void
	{
		$this->calculateTypes();

		$views = array_merge([$this->browseType, 'del'], $this->getRowViews($this->getEntityRow($id)));

		$this->patchBrowseCounts($views);
	}

	protected function getRowCount(): int
	{
		$this->calculateParams();

		return $this->getRepository()->getTotalCount(...$this->params);
	}

	protected function getRowCondition(int $id): array
	{
		return ['p.page_id = ?' => $id];
	}

	protected function getValidatorClass(): string
	{
		return PageValidator::class;
	}

	protected function getFactoryClass(): string
	{
		return PageFactory::class;
	}

	protected function shouldFlushCache(): bool
	{
		return true;
	}

	protected function beforeMain(): void
	{
		$this->loadParamsFromRequest();
		$this->checkUser();

		Lang::load('Packages');

		if ($this->isModerate) {
			Theme::addInlineCss('
        #lp_pages .num_views, #lp_pages .num_comments {
            display: none;
        }');
		}
	}

	protected function getMainFormActionSuffix(): string
	{
		return ';sa=main';
	}

	protected function getMainTabData(): array
	{
		$key = User::$me->allowedTo('light_portal_manage_pages_any') && ! $this->userId ? 'all' : 'own';

		$description = implode('', [
			__('lp_pages_manage_' . $key . '_pages') . ' ',
			__('lp_pages_manage_description'),
		]);

		if ($this->isModerate) {
			$description = __('lp_pages_unapproved_description');
		}

		if ($this->isDeleted) {
			$description = __('lp_pages_deleted_description');
		}

		return [
			'title'       => LP_NAME,
			'description' => $description,
		];
	}

	protected function getBulkActionOptions(): array
	{
		$options = [];

		if (User::$me->allowedTo('light_portal_approve_pages')) {
			$options['toggle'] = 'lp_action_toggle';
		}

		$options += $this->request()->has('deleted')
			? ['delete_forever' => 'lp_action_remove_permanently']
			: ['delete' => 'remove'];

		if (Setting::isFrontpageMode(FrontPageMode::CHOSEN_PAGES->value)) {
			$options['promote_up']   = 'lp_promote_to_fp';
			$options['promote_down'] = 'lp_remove_from_fp';
		}

		return $options;
	}

	protected function getBulkActionName(): string
	{
		return 'page_actions';
	}

	protected function getBulkActionsRedirect(): string
	{
		return filter_input(INPUT_SERVER, 'HTTP_REFERER', FILTER_DEFAULT, [
			'options' => ['default' => 'action=admin;area=lp_pages']
		]);
	}

	protected function handleBulkAction(string $action, array $items): bool
	{
		switch ($action) {
			case 'delete_forever':
				$this->getRepository()->removePermanently($items);
				return true;

			case 'promote_up':
				$this->promote($items);
				return true;

			case 'promote_down':
				$this->promote($items, 'down');
				return true;

			default:
				return parent::handleBulkAction($action, $items);
		}
	}

	protected function buildTable(): PortalTableBuilderInterface
	{
		$this->calculateParams();
		$this->calculateTypes();

		Utils::$context['lp_selected_page_type'] = $this->entryType;

		$params = empty(Utils::$context['search_params']) ? '' : ';params=' . Utils::$context['search_params'];
		$action = Utils::$context['form_action'] . $this->type . $params;

		$contentTypes = ContentType::available();

		$builder = $this->createTableBuilder(__('lp_pages_extra'))
			->withParams(
				action: $action,
				defaultSortColumn: 'date'
			)
			->setItems($this->repository->getAll(...), $this->params)
			->setCount($this->repository->getTotalCount(...), $this->params)
			->addColumns([
				IdColumn::make()->setSort('p.page_id'),
				DateColumn::make(title: __('date')),
				NumViewsColumn::make(),
				PageSlugColumn::make(),
				TitleColumn::make()->setData(
					fn($entry) => Str::html('i', [
						'class' => $this->getPageIcon($entry['type']),
						'title' => $contentTypes[$entry['type']]
							?? strtoupper((string) $entry['type']),
					]) . ' ' . Str::html('a', [
						'class' => 'bbc_link' . ($entry['is_front'] ? ' _highlight' : ''),
						'href'  => $entry['is_front'] ? Config::$scripturl : (LP_PAGE_URL . $entry['slug']),
					])->setText($entry['title']),
				),
				PageStatusColumn::make(status: $this->status),
				PageContextMenuColumn::make()
			])
			->addRows([
				PageSearchRow::make(),
				PageTypeSelectRow::make(),
			])
			->addFormData($this->getTableFormData());

		$this->addBulkActionsToTable($builder);

		return $builder;
	}

	protected function createTableBuilder(?string $title = null): PortalTableBuilderInterface
	{
		return parent::createTableBuilder($title)
			->setScript('const entity = new Page();');
	}

	protected function getTableFormData(): array
	{
		return [
			'name'          => 'manage_pages',
			'href'          => Utils::$context['form_action'] . $this->type,
			'include_sort'  => true,
			'hidden_fields' => [
				Utils::$context['session_var'] => Utils::$context['session_id'],
				'params' => Utils::$context['search_params'],
			],
		];
	}

	protected function afterMain(): void
	{
		$this->changeTableTitle();
	}

	protected function setupAdditionalAddContext(): void
	{
		$this->preparePageList();

		TemplateLoader::fromFile('admin/page_add');

		$json = $this->request()->json();
		$type = $json['add_page'] ?? $this->request()->get('add_page') ?? '';

		$this->shouldProcessAddForm = ! (empty($type) && empty($json['search']));

		if (! $this->shouldProcessAddForm)
			return;

		Utils::$context['lp_current_page']['type'] = $type;
	}

	protected function prepareValidationContext(): void
	{
		$options = $this->getDefaultOptions();

		$this->post()->put('type', Utils::$context['lp_current_page']['type']);

		Utils::$context['lp_current_page']['options'] ??= $options;
	}

	protected function postProcessValidation(): void
	{
		$options = $this->getDefaultOptions();

		$missingKeys = array_diff_key($options, Utils::$context['lp_page']['options']);

		foreach (array_keys($missingKeys) as $key) {
			settype(Utils::$context['lp_page']['options'][$key], get_debug_type($options[$key]));
		}
	}

	protected function prepareCommonFields(): void {}

	protected function prepareSpecificFields(): void
	{
		if (Utils::$context['lp_page']['type'] !== ContentType::BBC->value) {
			TextareaField::make('content', __('lp_content'))
				->setTab(Tab::CONTENT)
				->setAttribute('style', 'height: 300px')
				->setValue($this->prepareContent(Utils::$context['lp_page']));
		} else {
			$this->createBbcEditor(Utils::$context['lp_page']['content']);
		}

		if (Utils::$context['user']['is_admin']) {
			CustomField::make('show_in_menu', __('lp_page_show_in_menu'))
				->setTab(Tab::ACCESS_PLACEMENT)
				->setValue(SelectFactory::pageIcon(...));

			CustomField::make('status', __('status'))
				->setTab(Tab::ACCESS_PLACEMENT)
				->setValue(SelectFactory::status(...));
		}

		CustomField::make('permissions', __('edit_permissions'))
			->setTab(Tab::ACCESS_PLACEMENT)
			->setValue(SelectFactory::permission(...));

		CustomField::make('category_id', __('lp_category'))
			->setTab(Tab::ACCESS_PLACEMENT)
			->setValue(static fn() => SelectFactory::category([
				'id'       => 'category_id',
				'multiple' => false,
				'wide'     => false,
				'value'    => Utils::$context['lp_page']['category_id'],
			]));

		CustomField::make('entry_type', __('lp_page_type'))
			->setTab(Tab::ACCESS_PLACEMENT)
			->setValue(SelectFactory::entryType(...));

		$this->prepareSlugField();

		TextareaField::make('description', __('lp_page_description'))
			->setTab(Tab::SEO)
			->setAttribute('maxlength', 255)
			->setValue(Utils::$context['lp_page']['description']);

		if (empty(Utils::$context['lp_quantities']['active_tags'])) {
			TextField::make('tags', '')
				->setAttribute('hidden', true)
				->setValue('');
		} else {
			CustomField::make('tags', __('lp_tags'))
				->setTab(Tab::SEO)
				->setValue(SelectFactory::tag(...));
		}

		if (Utils::$context['lp_page']['created_at'] >= time()) {
			CustomField::make('datetime', __('lp_page_publish_datetime'))
				->setValue(Str::html('input', [
						'type'  => 'date',
						'id'    => 'datetime',
						'name'  => 'date',
						'min'   => date('Y-m-d'),
						'value' => Utils::$context['lp_page']['date'],
					]) . ' ' . Str::html('input', [
						'type'  => 'time',
						'name'  => 'time',
						'value' => Utils::$context['lp_page']['time'],
					])
				);
		}

		CheckboxField::make('show_title', __('lp_page_show_title'))
			->setValue(Utils::$context['lp_page']['options']['show_title']);

		CheckboxField::make('show_author_and_date', __('lp_page_show_author_and_date'))
			->setValue(Utils::$context['lp_page']['options']['show_author_and_date']);

		if (Setting::showRelatedPages()) {
			CheckboxField::make('show_related_pages', __('lp_page_show_related_pages'))
				->setValue(Utils::$context['lp_page']['options']['show_related_pages']);
		}

		if (Setting::getCommentBlock() !== '' && Setting::getCommentBlock() !== 'none') {
			CheckboxField::make('allow_comments', __('lp_page_allow_comments'))
				->setValue(Utils::$context['lp_page']['options']['allow_comments']);
		}
	}

	protected function dispatchFieldsEvent(): void
	{
		$this->dispatcher->dispatch(
			PortalHook::preparePageFields,
			[
				'options' => Utils::$context['lp_page']['options'],
				'type'    => Utils::$context['lp_page']['type'],
			]
		);
	}

	protected function prepareEditor(): void
	{
		$this->dispatcher->dispatch(PortalHook::prepareEditor, ['object' => Utils::$context['lp_page']]);
	}

	protected function finalizePreviewTitle(array $entity): void
	{
		Utils::$context['preview_title'] = $this->getPreviewTitle();
	}

	protected function beforeRemove(int $item): void
	{
		if (Utils::$context['lp_current_page']['author_id'] !== User::$me->id) {
			Logging::logAction('remove_lp_page', [
				'page' => Utils::$context['lp_current_page']['title'],
			]);
		}
	}

	protected function postProcessLoadedData(array &$data): void
	{
		$this->getRepository()->prepareData($data);
	}

	protected function validateEntityPermissions(): void
	{
		if (Utils::$context['lp_current_page']['can_edit'] === false) {
			ErrorHandler::fatalLang('lp_page_not_editable', false);
		}
	}

	private function checkUser(): void
	{
		if ($this->request()->has('actions') && $this->request()->method() === 'POST') {
			return;
		}

		if (! User::$me->allowedTo('light_portal_manage_pages_any') && ! $this->userId) {
			$this->response()->redirect('action=admin;area=lp_pages;u=' . User::$me->id);
		}
	}

	/**
	 * The list is re-rendered on the server, so one patch replaces the rows, the pagination and the links
	 */
	private function handleSearch(mixed $term, mixed $type = null): void
	{
		$this->loadParamsFromRequest();
		$this->calculateParams((string) $term, $type === null ? null : (string) $type);

		if (! DatastarSender::isDatastarRequest())
			return;

		Utils::$context['lp_pages_found'] = $this->getRowCount();

		$this->getDatastarSender()->patchSignals(['pages_found' => Utils::$context['lp_pages_found']]);

		$this->getDatastarSender()->patchElements(
			$this->renderList(),
			'#' . $this->getTableFormData()['name']
		);
	}

	private function handleRestore(mixed $item): void
	{
		if (empty($item))
			return;

		$id  = (int) $item;
		$row = $this->getEntityRow($id);

		$this->getRepository()->restore([$id]);

		if (! DatastarSender::isDatastarRequest())
			return;

		$this->getDatastarSender()->removeElements($this->getRowSelector($id));

		$this->patchBrowseCounts($this->getRestoreViews($row));

		$this->patchNoItemsRow();
	}

	private function handleRemoveForever(mixed $item): void
	{
		if (empty($item))
			return;

		$id = (int) $item;

		$this->getRepository()->removePermanently([$id]);

		if (! DatastarSender::isDatastarRequest())
			return;

		$this->getDatastarSender()->removeElements($this->getRowSelector($id));

		$this->patchBrowseCounts(['del']);

		$this->patchNoItemsRow();
	}

	/**
	 * A page belongs to the views which match its status and author
	 */
	private function getRowViews(?array $row): array
	{
		if ((int) ($row['status'] ?? 0) === Status::UNAPPROVED->value) {
			return ['mod'];
		}

		return (int) ($row['author_id'] ?? 0) === User::$me->id ? ['all', 'own'] : ['all'];
	}

	/**
	 * A restored page returns to the view which matches its status and author
	 */
	private function getRestoreViews(?array $row): array
	{
		return array_merge(['del'], $this->getRowViews($row));
	}

	private function patchBrowseCounts(array $types): void
	{
		$sender = $this->getDatastarSender();

		foreach (array_unique($types) as $type) {
			$sender->patchElements(
				'<span data-lp-quantity="pages_' . $type . '">(' . $this->getBrowseTypeCount($type) . ')</span>',
				'[data-lp-quantity="pages_' . $type . '"]'
			);
		}
	}

	private function promote(array $items, string $type = 'up'): void
	{
		if ($items === [])
			return;

		if ($type === 'down') {
			$items = array_diff(Setting::getFrontpagePages(), $items);
		} else {
			$items = array_merge(
				array_diff($items, Setting::getFrontpagePages()),
				Setting::getFrontpagePages()
			);
		}

		Config::updateModSettings(['lp_frontpage_pages' => implode(',', $items)]);
	}

	private function getDefaultOptions(): array
	{
		$baseParams = [
			'page_icon'            => '',
			'show_in_menu'         => false,
			'show_title'           => true,
			'show_author_and_date' => true,
			'show_related_pages'   => false,
			'allow_comments'       => false,
		];

		$params = [];

		$this->dispatcher->dispatch(
			PortalHook::preparePageParams,
			[
				'params' => &$params,
				'type'   => Utils::$context['lp_current_page']['type'],
			]
		);

		return array_merge($baseParams, $params);
	}

	private function preparePageList(): void
	{
		Utils::$context['lp_all_pages'] = [];

		foreach (ContentType::available() as $type => $title) {
			$txt = ContentType::getTexts($type);

			Utils::$context['lp_all_pages'][$type] = [
				'type'  => $type,
				'icon'  => $this->getPageIcon($type),
				'title' => $txt['title'] ?? $title,
				'desc'  => $txt['block_desc'] ?? $txt['description'] ?? '',
			];
		}

		$titles = array_column(Utils::$context['lp_all_pages'], 'title');

		array_multisort($titles, SORT_ASC, Utils::$context['lp_all_pages']);
	}

	private function getPageIcon(string $type): string
	{
		return ContentType::icon($type)
			?: PluginHandler::getLoadedPlugin($type)->icon
			?? 'fas fa-question';
	}

	private function getRepository(): PageRepositoryInterface
	{
		$repository = $this->repository;

		assert($repository instanceof PageRepositoryInterface);

		return $repository;
	}
}
