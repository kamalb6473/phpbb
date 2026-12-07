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
			'\\phpbb\\db\\migration\\data\\v400\\native_reputation_achievements',
		];
	}

	public function effectively_installed(): bool
	{
		return $this->db_tools->sql_table_exists($this->table_prefix . 'advanced_polls')
			&& $this->db_tools->sql_table_exists($this->table_prefix . 'advanced_poll_options')
			&& $this->db_tools->sql_table_exists($this->table_prefix . 'advanced_poll_votes')
			&& $this->db_tools->sql_table_exists($this->table_prefix . 'blog_entries')
			&& $this->db_tools->sql_table_exists($this->table_prefix . 'blog_comments');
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
				$this->table_prefix . 'blog_entries' => [
					'COLUMNS' => [
						'entry_id' => ['UINT', null, 'auto_increment'],
						'user_id' => ['ULINT', 0],
						'title' => ['VCHAR:255', ''],
						'body' => ['MTEXT', ''],
						'visibility' => ['VCHAR:8', 'private'],
						'entry_status' => ['VCHAR:12', 'draft'],
						'created_at' => ['TIMESTAMP', 0],
						'updated_at' => ['TIMESTAMP', 0],
					],
					'PRIMARY_KEY' => 'entry_id',
					'KEYS' => [
						'blog_user_updated' => ['INDEX', ['user_id', 'updated_at']],
						'blog_public_updated' => ['INDEX', ['entry_status', 'visibility', 'updated_at']],
					],
				],
				$this->table_prefix . 'blog_comments' => [
					'COLUMNS' => [
						'comment_id' => ['UINT', null, 'auto_increment'],
						'entry_id' => ['ULINT', 0],
						'user_id' => ['ULINT', 0],
						'body' => ['MTEXT', ''],
						'comment_status' => ['VCHAR:8', 'visible'],
						'created_at' => ['TIMESTAMP', 0],
					],
					'PRIMARY_KEY' => 'comment_id',
					'KEYS' => [
						'blog_comment_entry' => ['INDEX', ['entry_id', 'created_at']],
					],
				],
			],
		];
	}

	public function revert_schema(): array
	{
		return [
			'drop_tables' => [
				$this->table_prefix . 'blog_comments',
				$this->table_prefix . 'blog_entries',
				$this->table_prefix . 'advanced_poll_votes',
				$this->table_prefix . 'advanced_poll_options',
				$this->table_prefix . 'advanced_polls',
			],
		];
	}

	public function update_data(): array
	{
		return [
			['permission.add', ['u_create_advanced_poll']],
			['permission.add', ['u_blog']],
		];
	}

	public function revert_data(): array
	{
		return [
			['permission.remove', ['u_blog']],
			['permission.remove', ['u_create_advanced_poll']],
		];
	}
}
