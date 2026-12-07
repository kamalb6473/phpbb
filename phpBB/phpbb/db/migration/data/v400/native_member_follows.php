<?php
/**
 *
 * This file is part of the phpBB Forum Software package.
 *
 * @copyright (c) phpBB Limited <https://www.phpbb.com>
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace phpbb\\db\\migration\\data\\v400;

use phpbb\\db\\migration\\migration;

/**
 * Persistent member-follow relationships.
 */
class native_member_follows extends migration
{
	public static function depends_on(): array
	{
		return ['\\\\phpbb\\\\db\\\\migration\\\\data\\\\v400\\\\native_groups_calendar'];
	}

	public function effectively_installed(): bool
	{
		return $this->db_tools->sql_table_exists($this->table_prefix . 'member_follows');
	}

	public function update_schema(): array
	{
		return [
			'add_tables' => [
				$this->table_prefix . 'member_follows' => [
					'COLUMNS' => [
						'follower_id' => ['ULINT', 0],
						'followed_id' => ['ULINT', 0],
						'followed_at' => ['TIMESTAMP', 0],
					],
					'PRIMARY_KEY' => ['follower_id', 'followed_id'],
					'KEYS' => [
						'member_followed_time' => ['INDEX', ['followed_id', 'followed_at']],
						'member_follower_time' => ['INDEX', ['follower_id', 'followed_at']],
					],
				],
			],
		];
	}

	public function revert_schema(): array
	{
		return [
			'drop_tables' => [$this->table_prefix . 'member_follows'],
		];
	}

	public function update_data(): array
	{
		return [
			['permission.add', ['u_follow_members', true]],
			['if', [
				['permission.role_exists', ['ROLE_USER_FULL']],
				['permission.permission_set', ['ROLE_USER_FULL', 'u_follow_members']],
			]],
			['if', [
				['permission.role_exists', ['ROLE_USER_STANDARD']],
				['permission.permission_set', ['ROLE_USER_STANDARD', 'u_follow_members']],
			]],
		];
	}

	public function revert_data(): array
	{
		return [
			['permission.remove', ['u_follow_members']],
		];
	}
}
