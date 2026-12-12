<?php declare(strict_types=1);

/**
 * @package Carve (Light Portal)
 * @link https://custom.simplemachines.org/index.php?mod=4244
 * @author Bugo <bugo@dragomano.ru>
 * @copyright 2026 Bugo
 * @license https://opensource.org/licenses/MIT MIT
 *
 * @category plugin
 * @version 05.12.26
 */

namespace LightPortal\Plugins\Carve\SMF;

use MarkupCarve\Carve\Attrs;
use MarkupCarve\Carve\Node;

/**
 * Formats Carve admonitions as the callout boxes used by SMF themes.
 */
final class AdmonitionExtension
{
	/**
	 * @var array<string, string>
	 */
	public const SMF_BOXES = [
		'danger'  => 'errorbox',
		'error'   => 'errorbox',
		'warning' => 'noticebox',
		'tip'     => 'noticebox',
		'note'    => 'noticebox',
		'info'    => 'infobox',
		'success' => 'infobox',
		'example' => 'infobox',
	];

	/**
	 * @param array<string, string> $boxes Type to box class overrides.
	 * @param array<string, string> $titles Type to title overrides.
	 */
	public function __construct(
		private array $boxes = self::SMF_BOXES,
		private array $titles = [],
	) {}

	public function format(Node $node): void
	{
		if ($node->type !== 'admonition' && $node->type !== 'div') {
			return;
		}

		$attrs = $node->f['attrs'] ?? new Attrs();
		$type  = $node->f['kind'] ?? $this->getAdmonitionType($attrs);

		if ($type === null || ! isset($this->boxes[$type])) {
			return;
		}

		$attrs->classes = array_values(array_unique([
			$this->boxes[$type],
			...array_diff($attrs->classes, ['admonition', ...array_keys($this->boxes)]),
		]));

		$title = $node->f['title'] ?? [];
		if ($title === []) {
			$title = [Node::text($this->titles[$type] ?? ucfirst($type), -1, -1)];
		}

		$node->type = 'div';

		unset($node->f['kind']);

		$node->f['attrs'] = $attrs;
		$node->f['title'] = [new Node('strong', $title)];
	}

	private function getAdmonitionType(Attrs $attrs): ?string
	{
		foreach ($attrs->classes as $class) {
			if (isset($this->boxes[$class])) {
				return $class;
			}
		}

		return null;
	}
}
