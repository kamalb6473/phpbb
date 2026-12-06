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

namespace phpbb\db\migration\data\v400;

use phpbb\db\migration\migration;

/**
 * Native reputation ledger and achievement foundations.
 */
class native_reputation_achievements extends migration
{
	public static function depends_on(): array
	{
		return ['\\phpbb\\db\\migration\\data\\v400\\native_topic_tags'];
	}

	public function effectively_installed(): bool
	{
		return $this->db_tools->sql_table_exists($this->table_prefix . 'reputation_entries')
			&& $this->db_tools->sql_table_exists($this->table_prefix . 'achievement_definitions')
			&& $this->db_tools->sql_table_exists($this->table_prefix . 'user_achievements');
	}

	public function update_schema(): array
	{
		return [
			'add_tables' => [
				$this->table_prefix . 'reputation_entries' => [
					'COLUMNS' => [
						'user_id' => ['ULINT', 0],
						'actor_id' => ['ULINT', 0],
						'source_type' => ['VCHAR:24', ''],
					'source_id' => ['ULINT', 0],
						'points' => ['INT:4', 0],
						'reason' => ['VCHAR:255', ''],
						'entry_time' => ['TIMESTAMP', 0],
				],
				'PRIMARY_KEY' => ['user_id', 'actor_id', 'source_type', 'source_id'],
				'KEYS' => [
					'reputation_user_time' => ['INDEX', ['user_id', 'entry_time']],
					'reputation_actor_time' => ['INDEX', ['actor_id', 'entry_time']],
				],
			],
			$this->table_prefix . 'achievement_definitions' => [
				'COLUMNS' => [
					'achievement_id' => ['VCHAR:40', ''],
					'title_key' => ['VCHAR:100', ''],
					'description_key' => ['VCHAR:100', ''],
					'icon' => ['VCHAR:100', ''],
					'points' => ['INT:4', 0],
					'enabled' => ['BOOL', 1],
				],
				'PRIMARY_KEY' => 'achievement_id',
			],
			$this->table_prefix . 'user_achievements' => [
				'COLUMNS' => [
					'user_id' => ['ULINT', 0],
					'achievement_id' => ['VCHAR:40', ''],
					'awarded_time' => ['TIMESTAMP', 0],
					'awarded_by' => ['ULINT', 0],
				],
				'PRIMARY_KEY' => ['user_id', 'achievement_id'],
				'KEYS' => [
					'achievement_awarded' => ['INDEX', ['achievement_id', 'awarded_time']],
				],
			],
		],
	];
	}

	public function revert_schema(): array
	{
		return [
			'drop_tables' => [
				$this->table_prefix . 'user_achievements',
				$this->table_prefix . 'achievement_definitions',
				$this->table_prefix . 'reputation_entries',
			],
			'drop_columns' => [],
		];
	}

	public function update_data(): array
	{
		return [
			['permission.add', ['u_give_reputation', true]],
			['permission.add', ['a_manage_achievements', false]],
			['if', [
				['permission.role_exists', ['ROLE_USER_FULL']],
				['permission.permission_set', ['ROLE_USER_FULL', 'u_give_reputation']],
			]],
			['if', [
				['permission.role_exists', ['ROLE_USER_STANDARD']],
				['permission.permission_set', ['ROLE_USER_STANDARD', 'u_give_reputation']],
			]],
			['if', [
				['permission.role_exists', ['ROLE_ADMIN_FULL']],
				['permission.permission_set', ['ROLE_ADMIN_FULL', 'a_manage_achievements']],
			]],
		];
	}

	public function revert_data(): array
	{
		return [
			['permission.remove', ['u_give_reputation']],
			['permission.remove', ['a_manage_achievements']],
		];
	}
}
