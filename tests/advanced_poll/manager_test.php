<?php
/**
 *
 * This file is part of the phpBB Forum Software package.
 *
 * @copyright (c) phpBB Limited <https://www.phpbb.com>
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

class phpbb_advanced_poll_manager_test extends phpbb_test_case
{
	protected function create_manager($user_id)
	{
		$db = $this->getMockBuilder('\\phpbb\\db\\driver\\driver_interface')
			->getMock();
		$auth = $this->getMockBuilder('\\phpbb\\auth\\auth')
			->disableOriginalConstructor()
			->getMock();
		$user = $this->getMockBuilder('\\phpbb\\user')
			->disableOriginalConstructor()
			->getMock();
		$user->data = array('user_id' => $user_id);

		return new \\phpbb\\advanced_poll\\manager($db, $auth, $user, 'phpbb_');
	}

	public function test_guest_cannot_create_poll()
	{
		$manager = $this->create_manager(ANONYMOUS);

		$this->expectException('RuntimeException');
		$this->expectExceptionMessage('You are not allowed to create polls.');

		$manager->create(1, 'Question', array('First', 'Second'));
	}

	public function test_guest_cannot_vote()
	{
		$manager = $this->create_manager(ANONYMOUS);

		$this->expectException('RuntimeException');
		$this->expectExceptionMessage('You must be logged in to vote.');

		$manager->vote(1, array(1));
	}
}
