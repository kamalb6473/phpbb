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
 * Native member publishing, galleries, and download catalogue schema.
 */
class native_publishing_media extends migration
{
	public static function depends_on(): array
	{
		return ['\\phpbb\\db\\migration\\data\\v400\\native_activity_profile_wall'];
	}

	public function effectively_installed(): bool
	{
		return $this->db_tools->sql_table_exists($this->table_prefix . 'blog_entries')
			&& $this->db_tools->sql_table_exists($this->table_prefix . 'gallery_albums')
			&& $this->db_tools->sql_table_exists($this->table_prefix . 'download_items');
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
						'body' => ['MTEXT_UNI', ''],
						'visibility' => ['VCHAR:12', 'private'],
						'entry_status' => ['VCHAR:12', 'draft'],
						'created_at' => ['TIMESTAMP', 0],
						'updated_at' => ['TIMESTAMP', 0],
					],
					'PRIMARY_KEY' => 'entry_id',
					'KEYS' => [
						'blog_owner_time' => ['INDEX', ['user_id', 'created_at']],
						'blog_status_time' => ['INDEX', ['entry_status', 'created_at']],
					],
				],
				$this->table_prefix . 'blog_comments' => [
					'COLUMNS' => [
						'comment_id' => ['UINT', null, 'auto_increment'],
						'entry_id' => ['UINT', 0],
						'user_id' => ['ULINT', 0],
						'body' => ['MTEXT_UNI', ''],
						'comment_status' => ['VCHAR:10', 'visible'],
						'created_at' => ['TIMESTAMP', 0],
					],
					'PRIMARY_KEY' => 'comment_id',
					'KEYS' => [
						'blog_comment_entry' => ['INDEX', ['entry_id', 'created_at']],
					],
				],
				$this->table_prefix . 'gallery_albums' => [
					'COLUMNS' => [
						'album_id' => ['UINT', null, 'auto_increment'],
						'user_id' => ['ULINT', 0],
						'title' => ['VCHAR:255', ''],
						'description' => ['MTEXT_UNI', ''],
						'visibility' => ['VCHAR:12', 'private'],
						'created_at' => ['TIMESTAMP', 0],
					],
					'PRIMARY_KEY' => 'album_id',
					'KEYS' => [
						'gallery_owner_time' => ['INDEX', ['user_id', 'created_at']],
					],
				],
				$this->table_prefix . 'gallery_media' => [
					'COLUMNS' => [
						'media_id' => ['UINT', null, 'auto_increment'],
						'album_id' => ['UINT', 0],
						'attachment_id' => ['UINT', 0],
						'caption' => ['VCHAR:255', ''],
						'created_at' => ['TIMESTAMP', 0],
					],
					'PRIMARY_KEY' => 'media_id',
					'KEYS' => [
						'gallery_media_album' => ['INDEX', ['album_id', 'created_at']],
						'gallery_media_attachment' => ['UNIQUE', ['attachment_id']],
					],
				],
				$this->table_prefix . 'download_categories' => [
					'COLUMNS' => [
						'category_id' => ['UINT', null, 'auto_increment'],
						'parent_id' => ['UINT', 0],
						'title' => ['VCHAR:255', ''],
						'description' => ['MTEXT_UNI', ''],
						'display_order' => ['UINT', 0],
					],
					'PRIMARY_KEY' => 'category_id',
					'KEYS' => [
						'download_category_parent' => ['INDEX', ['parent_id', 'display_order']],
					],
				],
				$this->table_prefix . 'download_items' => [
					'COLUMNS' => [
						'download_id' => ['UINT', null, 'auto_increment'],
						'category_id' => ['UINT', 0],
						'user_id' => ['ULINT', 0],
						'attachment_id' => ['UINT', 0],
						'title' => ['VCHAR:255', ''],
						'description' => ['MTEXT_UNI', ''],
						'item_status' => ['VCHAR:12', 'pending'],
						'created_at' => ['TIMESTAMP', 0],
						'download_count' => ['UINT', 0],
					],
					'PRIMARY_KEY' => 'download_id',
					'KEYS' => [
						'download_category_status' => ['INDEX', ['category_id', 'item_status']],
						'download_owner_time' => ['INDEX', ['user_id', 'created_at']],
						'download_attachment' => ['UNIQUE', ['attachment_id']],
					],
				],
			],
		];
	}

	public function revert_schema(): array
	{
		return [
			'drop_tables' => [
				$this->table_prefix . 'download_items',
				$this->table_prefix . 'download_categories',
				$this->table_prefix . 'gallery_media',
				$this->table_prefix . 'gallery_albums',
				$this->table_prefix . 'blog_comments',
				$this->table_prefix . 'blog_entries',
			],
			'drop_columns' => [],
		];
	}

	public function update_data(): array
	{
		return [
			['permission.add', ['u_blog', true]],
			['permission.add', ['u_gallery', true]],
			['permission.add', ['u_download', true]],
			['if', [
				['permission.role_exists', ['ROLE_USER_FULL']],
				['permission.permission_set', ['ROLE_USER_FULL', 'u_blog']],
			]],
			['if', [
				['permission.role_exists', ['ROLE_USER_FULL']],
				['permission.permission_set', ['ROLE_USER_FULL', 'u_gallery']],
			]],
			['if', [
				['permission.role_exists', ['ROLE_USER_FULL']],
				['permission.permission_set', ['ROLE_USER_FULL', 'u_download']],
			]],
			['if', [
				['permission.role_exists', ['ROLE_USER_STANDARD']],
				['permission.permission_set', ['ROLE_USER_STANDARD', 'u_blog']],
			]],
			['if', [
				['permission.role_exists', ['ROLE_USER_STANDARD']],
				['permission.permission_set', ['ROLE_USER_STANDARD', 'u_gallery']],
			]],
			['if', [
				['permission.role_exists', ['ROLE_USER_STANDARD']],
				['permission.permission_set', ['ROLE_USER_STANDARD', 'u_download']],
			]],
		];
	}

	public function revert_data(): array
	{
		return [
			['permission.remove', ['u_blog']],
			['permission.remove', ['u_gallery']],
			['permission.remove', ['u_download']],
		];
	}
}
