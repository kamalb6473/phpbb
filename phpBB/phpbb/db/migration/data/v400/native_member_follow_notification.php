<?php
/**
 *
 * This file is part of the phpBB Forum Software package.
 *
 * @copyright (c) phpBB Limited <https://www.phpbb.com>
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace phpbb\db\migration\data\v400;

use phpbb\db\migration\migration;

/**
 * Register native member follow notifications.
 */
class native_member_follow_notification extends migration
{
	public static function depends_on(): array
	{
		return ['\\phpbb\\db\\migration\\data\\v400\\native_member_follows'];
	}

	public function update_data(): array
	{
		return [
			['notification.type.add', ['notification.type.member_follow']],
		];
	}

	public function revert_data(): array
	{
		return [
			['notification.type.remove', ['notification.type.member_follow']],
		];
	}
}
