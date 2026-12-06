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
 * Install storage and permissions for the native community suite services.
 */
class native_community_suite extends migration
{
	public static function depends_on(): array
	{
		return [
			'\\phpbb\\db\\migration\\data\\v400\\dev',
		];
	}

	public function effectively_installed(): bool
	{
		return $this->db_tools->sql_table_exists($this->table_prefix . 'post_reactions')
			&& $this->db_tools->sql_table_exists($this->table_prefix . 'reputation_entries')
			&& $this->db_tools->sql_table_exists($this->table_prefix . 'advanced_polls')
			&& $this->db_tools->sql_table_exists($this->table_prefix . 'advanced_poll_options')
			&& $this->db_tools->sql_table_exists($this->table_prefix . 'advanced_poll_votes');
	}

	public function update_schema(): array
	{
		return [
			'add_tables' => [
				$this->table_prefix . 'post_reactions' => [
					'COLUMNS' => [
						'post_id' => ['ULINT', 0],
						'user_id' => ['ULINT', 0],
						'reaction' => ['VCHAR:16', ''],
						'reaction_time' => ['TIMESTAMP', 0],
					],
					'PRIMARY_KEY' => ['post_id', 'user_id'],
				],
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
				],
				$this->table_prefix . 'advanced_polls' => [
					'COLUMNS' => [
						'poll_id' => ['UINT', null, 'auto_increment'],
						'topic_id' => ['ULINT', 0],
						'creator_id' => ['ULINT', 0],
						'poll_title' => ['VCHAR:255', ''],
						'max_choices' => ['USINT', 1],
						'voter_visibility' => ['VCHAR:8', 'hidden'],
						'allow_vote_change' => ['BOOL', 0],
						'closes_at' => ['TIMESTAMP', 0],
						'created_at' => ['TIMESTAMP', 0],
					],
					'PRIMARY_KEY' => 'poll_id',
					'KEYS' => [
						'topic_id' => ['UNIQUE', 'topic_id'],
					],
				],
				$this->table_prefix . 'advanced_poll_options' => [
					'COLUMNS' => [
						'option_id' => ['UINT', null, 'auto_increment'],
						'poll_id' => ['ULINT', 0],
						'option_text' => ['VCHAR:255', ''],
						'display_order' => ['USINT', 0],
					],
					'PRIMARY_KEY' => 'option_id',
				],
				$this->table_prefix . 'advanced_poll_votes' => [
					'COLUMNS' => [
						'poll_id' => ['ULINT', 0],
						'option_id' => ['ULINT', 0],
						'user_id' => ['ULINT', 0],
						'voted_at' => ['TIMESTAMP', 0],
					],
					'PRIMARY_KEY' => ['poll_id', 'option_id', 'user_id'],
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
				$this->table_prefix . 'reputation_entries',
				$this->table_prefix . 'post_reactions',
			],
		];
	}

	public function update_data(): array
	{
		return [
			['permission.add', ['u_react']],
			['permission.add', ['u_give_reputation']],
			['permission.add', ['u_create_advanced_poll']],
		];
	}

	public function revert_data(): array
	{
		return [
			['permission.remove', ['u_create_advanced_poll']],
			['permission.remove', ['u_give_reputation']],
			['permission.remove', ['u_react']],
		];
	}
}
