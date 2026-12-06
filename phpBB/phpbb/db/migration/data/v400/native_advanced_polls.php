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
 * Advanced native polls: multiple selections, expiry and voter visibility.
 */
class native_advanced_polls extends migration
{
	public static function depends_on(): array
	{
		return ['\\\\phpbb\\\\db\\\\migration\\\\data\\\\v400\\\\native_groups_calendar'];
	}

	public function effectively_installed(): bool
	{
		return $this->db_tools->sql_table_exists($this->table_prefix . 'advanced_polls')
			&& $this->db_tools->sql_table_exists($this->table_prefix . 'advanced_poll_options')
			&& $this->db_tools->sql_table_exists($this->table_prefix . 'advanced_poll_votes');
	}

	public function update_schema(): array
	{
		return [
			'add_tables' => [
				$this->table_prefix . 'advanced_polls' => [
					'COLUMNS' => [
						'poll_id' => ['UINT', null, 'auto_increment'],
						'topic_id' => ['ULINT', 0],
						'creator_id' => ['ULINT', 0],
						'poll_title' => ['VCHAR:255', ''],
						'max_choices' => ['UINT', 1],
						'voter_visibility' => ['VCHAR:8', 'hidden'],
						'allow_vote_change' => ['BOOL', 0],
						'closes_at' => ['TIMESTAMP', 0],
						'created_at' => ['TIMESTAMP', 0],
					],
					'PRIMARY_KEY' => 'poll_id',
					'KEYS' => [
						'advanced_poll_topic' => ['UNIQUE', 'topic_id'],
						'advanced_poll_expiry' => ['INDEX', ['closes_at']],
					],
				],
				$this->table_prefix . 'advanced_poll_options' => [
					'COLUMNS' => [
						'option_id' => ['UINT', null, 'auto_increment'],
						'poll_id' => ['UINT', 0],
						'option_text' => ['VCHAR:255', ''],
						'display_order' => ['UINT', 0],
					],
					'PRIMARY_KEY' => 'option_id',
					'KEYS' => [
						'advanced_option_poll' => ['INDEX', ['poll_id', 'display_order']],
					],
				],
				$this->table_prefix . 'advanced_poll_votes' => [
					'COLUMNS' => [
						'poll_id' => ['UINT', 0],
						'option_id' => ['UINT', 0],
						'user_id' => ['ULINT', 0],
						'voted_at' => ['TIMESTAMP', 0],
					],
					'PRIMARY_KEY' => ['poll_id', 'option_id', 'user_id'],
					'KEYS' => [
						'advanced_vote_member' => ['INDEX', ['poll_id', 'user_id']],
						'advanced_vote_option' => ['INDEX', ['option_id']],
					],
				],
			],
		];
	}

	public function revert_schema(): array
	{
		return [
			'drop_tables' => [
				$this->table_prefix . 'advanced_poll_votes',
				$this->table_prefix . 'advanced_poll_options',
				$this->table_prefix . 'advanced_polls',
			],
			'drop_columns' => [],
		];
	}

	public function update_data(): array
	{
		return [
			['permission.add', ['u_create_advanced_poll', true]],
			['if', [
				['permission.role_exists', ['ROLE_USER_FULL']],
				['permission.permission_set', ['ROLE_USER_FULL', 'u_create_advanced_poll']],
			]],
			['if', [
				['permission.role_exists', ['ROLE_USER_STANDARD']],
				['permission.permission_set', ['ROLE_USER_STANDARD', 'u_create_advanced_poll']],
			]],
		];
	}

	public function revert_data(): array
	{
		return [
			['permission.remove', ['u_create_advanced_poll']],
		];
	}
}
