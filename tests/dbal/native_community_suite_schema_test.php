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

class phpbb_dbal_native_community_suite_schema_test extends phpbb_database_test_case
{
	/** @var \phpbb\db\tools\tools_interface */
	protected $db_tools;

	/** @var string */
	protected $table_prefix;

	public function getDataSet()
	{
		return new PHPUnit\DbUnit\DataSet\DefaultDataSet();
	}

	protected function setUp(): void
	{
		global $table_prefix;

		parent::setUp();

		$this->table_prefix = $table_prefix;
		$factory = new \phpbb\db\tools\factory();
		$this->db_tools = $factory->get($this->new_doctrine_dbal());
		$this->db_tools->set_table_prefix($this->table_prefix);
	}

	public function test_community_suite_tables_are_in_install_schema(): void
	{
		$tables = [
			'post_reactions',
			'reputation_entries',
			'advanced_polls',
			'advanced_poll_options',
			'advanced_poll_votes',
			'blog_entries',
			'blog_comments',
			'community_groups',
			'community_group_members',
			'calendar_events',
			'calendar_rsvps',
		];

		foreach ($tables as $table)
		{
			$this->assertTrue(
				$this->db_tools->sql_table_exists($this->table_prefix . $table),
				'Expected community suite table "' . $table . '" to be present in the generated install schema.'
			);
		}
	}
}
