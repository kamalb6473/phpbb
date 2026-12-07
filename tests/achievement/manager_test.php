<?php
/**
 *
 * This file is part of the phpBB Forum Software package.
 *
 * @copyright (c) phpBB Limited <https://www.phpbb.com>
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

class phpbb_achievement_manager_test extends phpbb_test_case
{
	protected function create_manager()
	{
		$db = $this->getMockBuilder('\\phpbb\\db\\driver\\driver_interface')
			->getMock();
		$auth = $this->getMockBuilder('\\phpbb\\auth\\auth')
			->disableOriginalConstructor()
			->getMock();
		$user = $this->getMockBuilder('\\phpbb\\user')
			->disableOriginalConstructor()
			->getMock();
		$user->data = array('user_id' => 2);

		return new \phpbb\achievement\manager($db, $auth, $user, 'phpbb_');
	}

	public function test_non_admin_cannot_list_achievements()
	{
		$this->expectException('RuntimeException');
		$this->expectExceptionMessage('You are not allowed to manage achievements.');
		$this->create_manager()->get_all();
	}

	public function test_non_admin_cannot_create_achievement()
	{
		$this->expectException('RuntimeException');
		$this->expectExceptionMessage('You are not allowed to manage achievements.');
		$this->create_manager()->define('first_post', 'ACHIEVEMENT_FIRST_POST', 'ACHIEVEMENT_FIRST_POST_DESC', 'star', 10);
	}

	public function test_non_admin_cannot_edit_achievement()
	{
		$this->expectException('RuntimeException');
		$this->create_manager()->update_definition(
			'first_post',
			'ACHIEVEMENT_FIRST_POST',
			'ACHIEVEMENT_FIRST_POST_DESC',
			'star',
			10
		);
	}

	public function test_non_admin_cannot_change_achievement_status()
	{
		$this->expectException('RuntimeException');
		$this->create_manager()->set_enabled('first_post', false);
	}

	public function test_non_admin_cannot_delete_achievement()
	{
		$this->expectException('RuntimeException');
		$this->create_manager()->delete_definition('first_post');
	}

	public function test_non_admin_cannot_award_achievement()
	{
		$this->expectException('RuntimeException');
		$this->create_manager()->award(3, 'first_post');
	}
}
