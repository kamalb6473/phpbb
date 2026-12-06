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
 * Native community groups and calendar events.
 */
class native_groups_calendar extends migration
{
	public static function depends_on(): array
	{
		return ['\\phpbb\\db\\migration\\data\\v400\\native_publishing_media'];
	}

	public function effectively_installed(): bool
	{
		return $this->db_tools->sql_table_exists($this->table_prefix . 'community_groups')
			&& $this->db_tools->sql_table_exists($this->table_prefix . 'calendar_events')
			&& $this->db_tools->sql_table_exists($this->table_prefix . 'calendar_rsvps');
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
				$this->table_prefix . 'calendar_events' => [
					'COLUMNS' => [
						'event_id' => ['UINT', null, 'auto_increment'],
						'owner_id' => ['ULINT', 0],
						'user_id' => ['ULINT', 0],
						'group_id' => ['UINT', 0],
						'title' => ['VCHAR:255', ''],
						'description' => ['MTEXT_UNI', ''],
						'starts_at' => ['TIMESTAMP', 0],
						'ends_at' => ['TIMESTAMP', 0],
						'timezone' => ['VCHAR:64', 'UTC'],
						'recurrence' => ['VCHAR:12', 'none'],
						'repeat_until' => ['TIMESTAMP', 0],
						'visibility' => ['VCHAR:12', 'public'],
						'event_status' => ['VCHAR:12', 'published'],
						'created_at' => ['TIMESTAMP', 0],
					],
					'PRIMARY_KEY' => 'event_id',
					'KEYS' => [
						'calendar_start' => ['INDEX', ['starts_at', 'event_status']],
						'calendar_owner' => ['INDEX', ['owner_id', 'starts_at']],
						'calendar_group' => ['INDEX', ['group_id', 'starts_at']],
					],
				],
				$this->table_prefix . 'calendar_rsvps' => [
					'COLUMNS' => [
						'event_id' => ['UINT', 0],
						'user_id' => ['ULINT', 0],
						'rsvp_status' => ['VCHAR:12', 'going'],
						'updated_at' => ['TIMESTAMP', 0],
					],
					'PRIMARY_KEY' => ['event_id', 'user_id'],
					'KEYS' => [
						'calendar_rsvp_user' => ['INDEX', ['user_id', 'rsvp_status']],
					],
				],
			],
		];
	}

	public function revert_schema(): array
	{
		return [
			'drop_tables' => [
				$this->table_prefix . 'calendar_rsvps',
				$this->table_prefix . 'calendar_events',
				$this->table_prefix . 'community_group_members',
				$this->table_prefix . 'community_groups',
			],
			'drop_columns' => [],
		];
	}

	public function update_data(): array
	{
		return [
			['permission.add', ['u_create_group', true]],
			['permission.add', ['u_create_event', true]],
			['permission.add', ['u_view_calendar', true]],
			['if', [
				['permission.role_exists', ['ROLE_USER_FULL']],
				['permission.permission_set', ['ROLE_USER_FULL', 'u_create_group']],
			]],
			['if', [
				['permission.role_exists', ['ROLE_USER_FULL']],
				['permission.permission_set', ['ROLE_USER_FULL', 'u_create_event']],
			]],
			['if', [
				['permission.role_exists', ['ROLE_USER_FULL']],
				['permission.permission_set', ['ROLE_USER_FULL', 'u_view_calendar']],
			]],
			['if', [
				['permission.role_exists', ['ROLE_USER_STANDARD']],
				['permission.permission_set', ['ROLE_USER_STANDARD', 'u_create_group']],
			]],
			['if', [
				['permission.role_exists', ['ROLE_USER_STANDARD']],
				['permission.permission_set', ['ROLE_USER_STANDARD', 'u_create_event']],
			]],
			['if', [
				['permission.role_exists', ['ROLE_USER_STANDARD']],
				['permission.permission_set', ['ROLE_USER_STANDARD', 'u_view_calendar']],
			]],
		];
	}

	public function revert_data(): array
	{
		return [
			['permission.remove', ['u_create_group']],
			['permission.remove', ['u_create_event']],
			['permission.remove', ['u_view_calendar']],
		];
	}
}
