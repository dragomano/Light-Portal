<?php declare(strict_types=1);

/**
 * @package ChessBoard (Light Portal)
 * @link https://custom.simplemachines.org/index.php?mod=4244
 * @author Bugo <bugo@dragomano.ru>
 * @copyright 2023-2026 Bugo
 * @license https://opensource.org/licenses/MIT MIT
 *
 * @category plugin
 * @version 09.12.26
 */

namespace LightPortal\Plugins\ChessBoard;

use Bugo\Compat\Theme;
use LightPortal\Enums\License;
use LightPortal\Enums\Tab;
use LightPortal\Plugins\CreditsFactory;
use LightPortal\Plugins\Event;
use LightPortal\Plugins\GameBlock;
use LightPortal\Plugins\PluginAttribute;
use LightPortal\UI\Fields\RadioField;
use LightPortal\UI\Fields\RangeField;
use LightPortal\UI\Fields\SelectField;
use LightPortal\Utils\Str;

if (! defined('LP_NAME'))
	die('No direct access...');

#[PluginAttribute(icon: 'fas fa-chess')]
class ChessBoard extends GameBlock
{
	const ENGINE = 'stockfish-19-lite-single';

	const VERSION = '19';

	const BOARD_STYLE = [
		'default'    => 'default',
		'green'      => 'green',
		'blue'       => 'blue',
		'chess-club' => 'chess-club',
	];

	const PIECE_STYLE = [
		'standard' => 'standard',
		'staunty'  => 'staunty',
	];

	const BORDER_TYPE = [
		'thin'  => 'thin',
		'frame' => 'frame',
		'none'  => 'none',
	];

	const MARKER_TYPE = [
		'frame'              => 'frame',
		'framePrimary'       => 'framePrimary',
		'frameDanger'        => 'frameDanger',
		'circle'             => 'circle',
		'circlePrimary'      => 'circlePrimary',
		'circleDanger'       => 'circleDanger',
		'circleDangerFilled' => 'circleDangerFilled',
		'square'             => 'square',
		'dot'                => 'dot',
		'bevel'              => 'bevel',
	];

	public function getDisplayTexts(): array
	{
		$link = Str::html('a')
			->href('https://github.com/nmrugg/stockfish.js')
			->target('_blank')
			->rel('noopener')
			->addText('Stockfish ' . self::VERSION);

		$txt = parent::getDisplayTexts();

		$txt['description'] .= ' ' . sprintf($txt['engine_note'], $link);

		return $txt;
	}

	public function prepareAssets(Event $e): void
	{
		$e->args->builder->scripts()->addBundled(
			'chessboard.js',
			'stockfish/' . self::ENGINE . '.js',
			'stockfish/' . self::ENGINE . '.wasm',
		);

		$e->args->builder->css()->addBundled('chessboard.css');

		$e->args->builder->images()->addBundled(
			'images/standard.svg',
			'images/staunty.svg',
			'images/markers.svg',
		);
	}

	public function prepareBlockParams(Event $e): void
	{
		$e->args->params = [
			'board_style' => self::BOARD_STYLE['default'],
			'piece_style' => self::PIECE_STYLE['standard'],
			'border_type' => self::BORDER_TYPE['frame'],
			'marker_type' => self::MARKER_TYPE['frame'],
			'skill_level' => 10,
			'depth'       => 10,
		];
	}

	public function validateBlockParams(Event $e): void
	{
		$e->args->params = [
			'board_style'  => FILTER_DEFAULT,
			'piece_style'  => FILTER_DEFAULT,
			'border_type'  => FILTER_DEFAULT,
			'marker_type'  => FILTER_DEFAULT,
			'skill_level'  => FILTER_VALIDATE_INT,
			'depth'        => FILTER_VALIDATE_INT,
		];
	}

	public function prepareBlockFields(Event $e): void
	{
		$options = $e->args->options;

		SelectField::make('board_style', $this->txt['board_style'])
			->setTab(Tab::APPEARANCE)
			->setOptions(self::BOARD_STYLE)
			->setValue($options['board_style']);

		RadioField::make('piece_style', $this->txt['piece_style'])
			->setTab(Tab::APPEARANCE)
			->setOptions(self::PIECE_STYLE)
			->setValue($options['piece_style']);

		SelectField::make('border_type', $this->txt['border_type'])
			->setTab(Tab::APPEARANCE)
			->setOptions(self::BORDER_TYPE)
			->setValue($options['border_type']);

		SelectField::make('marker_type', $this->txt['marker_type'])
			->setTab(Tab::APPEARANCE)
			->setOptions(self::MARKER_TYPE)
			->setValue($options['marker_type']);

		RangeField::make('skill_level', $this->txt['skill_level'])
			->setAttribute('min', 0)
			->setAttribute('max', 20)
			->setValue($options['skill_level']);

		RangeField::make('depth', $this->txt['depth'])
			->setAttribute('min', 1)
			->setAttribute('max', 25)
			->setValue($options['depth']);
	}

	public function prepareContent(Event $e): void
	{
		Theme::loadCSSFile('light_portal/chess_board/chessboard.css');

		$this->handleApiRequest($e);

		$apiData = $this->getApiData($e);

		echo /** @lang text */ '
		<div
			class="chess_board"
			id="chess_board_' . $e->args->id . '"
			data-api-data="' . htmlspecialchars(json_encode($apiData), ENT_QUOTES) . '"
		></div>
		<script type="module">
			loadPortalScript("' . $this->getGameScript('chessboard.js') . '", true)
		</script>';
	}

	public function credits(Event $e): void
	{
		$e->args->links[$this->name] = CreditsFactory::make()
			->title('@dragomano/chess-board')
			->link('https://github.com/dragomano/chess-board')
			->author('Bugo')
			->license(License::Mit)
			->toArray();
	}

	protected function getApiData(Event $e): array
	{
		$scripts = Theme::$current->settings['default_theme_url'] . '/scripts/light_portal';
		$images  = Theme::$current->settings['default_theme_url'] . '/images/light_portal';

		$parameters = $e->args->parameters;

		return [
			'context' => [
				'id'         => $e->args->id,
				'engineUrl'  => $scripts . '/chess_board/' . self::ENGINE . '.js',
				'assetsUrl'  => $images . '/chess_board/',
				'boardStyle' => $parameters['board_style'],
				'pieceStyle' => $parameters['piece_style'],
				'borderType' => $parameters['border_type'],
				'markerType' => $parameters['marker_type'],
				'skillLevel' => $parameters['skill_level'],
				'depth'      => $parameters['depth'],
				'locale'     => $this->getGameLocale(),
			],
		];
	}
}
