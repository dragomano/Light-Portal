<?php declare(strict_types=1);

/**
 * @package Light Portal
 * @link https://dragomano.ru/mods/light-portal
 * @author Bugo <bugo@dragomano.ru>
 * @copyright 2019-2026 Bugo
 * @license https://spdx.org/licenses/GPL-3.0-or-later.html GPL-3.0-or-later
 *
 * @version 3.0
 */

namespace LightPortal\Utils;

use LightPortal\Utils\Traits\HasSession;

if (! defined('SMF'))
	die('No direct access...');

final class FrontPageViewOrder
{
	use HasSession;

	public const PARAMETER = 'lp_view_order';

	private const SESSION_KEY = 'frontpage_view_orders';

	private const MAX_ORDERS   = 8;

	public static function supports(mixed $sort): bool
	{
		return in_array($sort, ['num_views', 'num_views;desc'], true);
	}

	/** @return array{token: string, sort: string, ids: list<int>}|null */
	public function get(mixed $token): ?array
	{
		if (! is_string($token)) {
			return null;
		}

		$order = $this->session('lp')->get(self::SESSION_KEY)[$token] ?? null;
		if ($order === null) {
			return null;
		}

		return [
			'token' => $token,
			'sort'  => $order['sort'],
			'ids'   => $order['ids'] === '' ? [] : array_map(intval(...), explode(',', $order['ids'])),
		];
	}

	/** @param list<int> $pageIds
	 * @return array{token: string, sort: string, ids: list<int>}
	 */
	public function save(string $sort, array $pageIds): array
	{
		$session = $this->session('lp');
		$orders  = $session->get(self::SESSION_KEY) ?? [];
		$ids     = implode(',', $pageIds);
		$token   = substr(hash('sha256', "$sort:$ids"), 0, 24);

		unset($orders[$token]);

		$orders[$token] = ['sort' => $sort, 'ids' => $ids];

		$session->put(self::SESSION_KEY, array_slice($orders, -self::MAX_ORDERS, preserve_keys: true));

		return ['token' => $token, 'sort' => $sort, 'ids' => $pageIds];
	}

	public static function urlSuffix(string $token): string
	{
		return ';' . self::PARAMETER . '=' . $token;
	}
}
