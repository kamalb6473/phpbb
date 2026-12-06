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
 * Native activity stream and profile visitor message foundations.
 */
class native_activity_profile_wall extends migration
{
	public static function depends_on(): array
	{
		return ['\\phpbb\\db\\migration\\data\\v400\\native_reputation_achievements'];
	}

	public function effectively_installed(): bool
	{
		return $this->db_tools->sql_table_exists($this->table_prefix . 'activity_events')
			&& $this->db_tools->sql_table_exists($this->table_prefix . 'profile_messages');
	}

	public function update_schema(): array
	{
		return [
			'add_tables' => [
				$this->table_prefix . 'activity_events' => [
					'COLUMNS' => [
						'event_id' => ['UINT', null, 'auto_increment'],
						'actor_id' => ['ULINT', 0],
						'target_user_id' => ['ULINT', 0],
						'event_type' => ['VCHAR:40', ''],
						'source_type' => ['VCHAR:24', ''],
						'source_id' => ['ULINT', 0],
						'visibility' => ['VCHAR:12', 'members'],
						'event_data' => ['TEXT', ''],
						'event_time' => ['TIMESTAMP', 0],
					],
					'PRIMARY_KEY' => 'event_id',
					'KEYS' => [
						'activity_actor_source' => ['UNIQUE', ['actor_id', 'source_type', 'source_id']],
						'activity_target_time' => ['INDEX', ['target_user_id', 'event_time']],
						'activity_visibility_time' => ['INDEX', ['visibility', 'event_time']],
					],
				],
				$this->table_prefix . 'profile_messages' => [
					'COLUMNS' => [
						'message_id' => ['UINT', null, 'auto_increment'],
						'profile_user_id' => ['ULINT', 0],
						'author_id' => ['ULINT', 0],
						'message' => ['MTEXT_UNI', ''],
						'message_time' => ['TIMESTAMP', 0],
						'message_status' => ['VCHAR:10', 'visible'],
					],
					'PRIMARY_KEY' => 'message_id',
					'KEYS' => [
						'profile_wall_time' => ['INDEX', ['profile_user_id', 'message_time']],
						'profile_wall_author' => ['INDEX', ['author_id', 'message_time']],
					],
				],
			],
		];
	}

	public function revert_schema(): array
	{
		return [
			'drop_tables' => [
				$this->table_prefix . 'profile_messages',
				$this->table_prefix . 'activity_events',
			],
			'drop_columns' => [],
		];
	}

	public function update_data(): array
	{
		return [
			['permission.add', ['u_post_profile', true]],
			['if', [
				['permission.role_exists', ['ROLE_USER_FULL']],
				['permission.permission_set', ['ROLE_USER_FULL', 'u_post_profile']],
			]],
			['if', [
				['permission.role_exists', ['ROLE_USER_STANDARD']],
				['permission.permission_set', ['ROLE_USER_STANDARD', 'u_post_profile']],
			]],
		];
	}

	public function revert_data(): array
	{
		return [
			['permission.remove', ['u_post_profile']],
		];
	}
}
