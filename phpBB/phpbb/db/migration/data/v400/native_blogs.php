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
 * Install native member blog storage and publishing permissions.
 */
class native_blogs extends migration
{
	public static function depends_on(): array
	{
		return ['\\\\phpbb\\\\db\\\\migration\\\\data\\\\v400\\\\native_community_suite'];
	}

	public function effectively_installed(): bool
	{
		return $this->db_tools->sql_table_exists($this->table_prefix . 'blog_entries')
			&& $this->db_tools->sql_table_exists($this->table_prefix . 'blog_comments');
	}

	public function update_schema(): array
	{
		return [
			'add_tables' => [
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
			],
		];
	}

	public function update_data(): array
	{
		return [
			['permission.add', ['u_blog', true]],
			['if', [
				['permission.role_exists', ['ROLE_USER_FULL']],
				['permission.permission_set', ['ROLE_USER_FULL', 'u_blog']],
			]],
			['if', [
				['permission.role_exists', ['ROLE_USER_STANDARD']],
				['permission.permission_set', ['ROLE_USER_STANDARD', 'u_blog']],
			]],
		];
	}

	public function revert_data(): array
	{
		return [
			['permission.remove', ['u_blog']],
		];
	}
}
