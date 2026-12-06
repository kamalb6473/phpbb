<?php
/**
 *
 * This file is part of the phpBB Forum Software package.
 *
 * @copyright (c) phpBB Limited <https://www.phpbb.com>
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 * For full copyright and license information, please see
 * the docs/CREDITS.txt file.
 *
 */

namespace phpbb\\db\\migration\\data\\v400;

use phpbb\\db\\migration\\migration;

/**
 * Native post reactions foundation.
 */
class native_reactions extends migration
{
	public static function depends_on(): array
	{
		return ['\\phpbb\\db\\migration\\data\\v400\\dev'];
	}

	public function effectively_installed(): bool
	{
		return $this->db_tools->sql_table_exists($this->table_prefix . 'post_reactions');
	}

	public function update_schema(): array
	{
		return [
			'add_tables' => [
				$this->table_prefix . 'post_reactions' => [
					'COLUMNS' => [
						'post_id' => ['ULINT', 0],
						'user_id' => ['ULINT', 0],
						'reaction' => ['VCHAR:16', 'like'],
						'reaction_time' => ['TIMESTAMP', 0],
					],
					'PRIMARY_KEY' => ['post_id', 'user_id'],
					'KEYS' => [
						'reaction_post' => ['INDEX', ['post_id', 'reaction']],
						'reaction_user' => ['INDEX', ['user_id', 'reaction_time']],
					],
				],
			],
		];
	}

	public function revert_schema(): array
	{
		return [
			'drop_tables' => [$this->table_prefix . 'post_reactions'],
			'drop_columns' => [],
		];
	}

	public function update_data(): array
	{
		return [
			['permission.add', ['u_react', true]],
			['if', [
				['permission.role_exists', ['ROLE_USER_FULL']],
				['permission.permission_set', ['ROLE_USER_FULL', 'u_react']],
			]],
			['if', [
				['permission.role_exists', ['ROLE_USER_STANDARD']],
				['permission.permission_set', ['ROLE_USER_STANDARD', 'u_react']],
			]],
			['if', [
				['permission.role_exists', ['ROLE_USER_LIMITED']],
				['permission.permission_set', ['ROLE_USER_LIMITED', 'u_react']],
			]],
		];
	}

	public function revert_data(): array
	{
		return [
			['permission.remove', ['u_react']],
		];
	}
}
