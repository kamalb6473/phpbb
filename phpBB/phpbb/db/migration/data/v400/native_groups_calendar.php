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
 * Native community groups and calendar event extensions.
 */
class native_groups_calendar extends migration
{
	public static function depends_on(): array
	{
		return ['\\phpbb\\db\\migration\\data\\v400\\native_cms_calendar'];
	}

	public function effectively_installed(): bool
	{
		return $this->db_tools->sql_table_exists($this->table_prefix . 'community_groups')
			&& $this->db_tools->sql_table_exists($this->table_prefix . 'community_group_members')
			&& $this->db_tools->sql_column_exists($this->table_prefix . 'calendar_events', 'owner_id')
			&& $this->db_tools->sql_column_exists($this->table_prefix . 'calendar_events', 'group_id')
			&& $this->db_tools->sql_column_exists($this->table_prefix . 'calendar_events', 'visibility');
	}

	public function update_schema(): array
	{
		return [
			'add_tables' => [
				$this->table_prefix . 'community_groups' => [
					'COLUMNS' => [
						'group_id' => ['UINT', null, 'auto_increment'],
						'owner_id' => ['ULINT', 0],
						'group_name' => ['VCHAR:120', ''],
						'description' => ['MTEXT_UNI', ''],
						'visibility' => ['VCHAR:12', 'public'],
						'join_policy' => ['VCHAR:12', 'open'],
						'created_at' => ['TIMESTAMP', 0],
					],
					'PRIMARY_KEY' => 'group_id',
					'KEYS' => [
						'community_group_owner' => ['INDEX', ['owner_id', 'created_at']],
						'community_group_visibility' => ['INDEX', ['visibility', 'created_at']],
					],
				],
				$this->table_prefix . 'community_group_members' => [
					'COLUMNS' => [
						'group_id' => ['UINT', 0],
						'user_id' => ['ULINT', 0],
						'member_role' => ['VCHAR:12', 'member'],
						'membership_status' => ['VCHAR:12', 'active'],
						'joined_at' => ['TIMESTAMP', 0],
					],
					'PRIMARY_KEY' => ['group_id', 'user_id'],
					'KEYS' => [
						'community_member_user' => ['INDEX', ['user_id', 'membership_status']],
					],
				],
			],
			'add_columns' => [
				$this->table_prefix . 'calendar_events' => [
					'owner_id' => ['ULINT', 0],
					'group_id' => ['UINT', 0],
					'visibility' => ['VCHAR:12', 'public'],
				],
			],
		];
	}

	public function revert_schema(): array
	{
		return [
			'drop_tables' => [
				$this->table_prefix . 'community_group_members',
				$this->table_prefix . 'community_groups',
			],
			'drop_columns' => [
				$this->table_prefix . 'calendar_events' => ['owner_id', 'group_id', 'visibility'],
			],
		];
	}

	public function update_data(): array
	{
		return [
			['permission.add', ['u_create_group', true]],
			['if', [
				['permission.role_exists', ['ROLE_USER_FULL']],
				['permission.permission_set', ['ROLE_USER_FULL', 'u_create_group']],
			]],
			['if', [
				['permission.role_exists', ['ROLE_USER_STANDARD']],
				['permission.permission_set', ['ROLE_USER_STANDARD', 'u_create_group']],
			]],
		];
	}

	public function revert_data(): array
	{
		return [
			['permission.remove', ['u_create_group']],
		];
	}
}
