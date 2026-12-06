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
 * Native topic tags foundation.
 */
class native_topic_tags extends migration
{
	public static function depends_on(): array
	{
		return ['\\phpbb\\db\\migration\\data\\v400\\native_reactions'];
	}

	public function effectively_installed(): bool
	{
		return $this->db_tools->sql_table_exists($this->table_prefix . 'topic_tags');
	}

	public function update_schema(): array
	{
		return [
			'add_tables' => [
				$this->table_prefix . 'topic_tags' => [
					'COLUMNS' => [
						'topic_id' => ['ULINT', 0],
						'tag' => ['VCHAR:60', ''],
					'user_id' => ['ULINT', 0],
						'tag_time' => ['TIMESTAMP', 0],
					],
					'PRIMARY_KEY' => ['topic_id', 'tag'],
					'KEYS' => [
						'tag_lookup' => ['INDEX', ['tag', 'topic_id']],
						'tag_user' => ['INDEX', ['user_id', 'tag_time']],
					],
				],
			],
		];
	}

	public function revert_schema(): array
	{
		return [
			'drop_tables' => [$this->table_prefix . 'topic_tags'],
			'drop_columns' => [],
		];
	}

	public function update_data(): array
	{
		return [
			['permission.add', ['u_tag_topics', true]],
			['if', [
				['permission.role_exists', ['ROLE_USER_FULL']],
				['permission.permission_set', ['ROLE_USER_FULL', 'u_tag_topics']],
			]],
			['if', [
				['permission.role_exists', ['ROLE_USER_STANDARD']],
				['permission.permission_set', ['ROLE_USER_STANDARD', 'u_tag_topics']],
			]],
			['if', [
				['permission.role_exists', ['ROLE_USER_LIMITED']],
				['permission.permission_set', ['ROLE_USER_LIMITED', 'u_tag_topics']],
			]],
		];
	}

	public function revert_data(): array
	{
		return [
			['permission.remove', ['u_tag_topics']],
		];
	}
}
