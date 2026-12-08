<?php
/**
 *
 * This file is part of the phpBB Forum Software package.
 *
 * @copyright (c) phpBB Limited <https://www.phpbb.com>
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

class phpbb_calendar_manager_test extends phpbb_test_case
{
	protected function create_manager($user_id, $can_create = true, $is_admin = false)
	{
		$db = $this->getMockBuilder('\\phpbb\\db\\driver\\driver_interface')
			->getMock();
		$auth = $this->getMockBuilder('\\phpbb\\auth\\auth')
			->disableOriginalConstructor()
			->getMock();
		$auth->method('acl_get')->willReturnCallback(static function ($permission) use ($can_create, $is_admin) {
			if ($permission === 'a_')
			{
				return $is_admin;
			}
			if ($permission === 'u_create_event')
			{
				return $can_create;
			}
			return false;
		});
		$user = $this->getMockBuilder('\\phpbb\\user')
			->disableOriginalConstructor()
			->getMock();
		$user->data = ['user_id' => $user_id];

		return new \phpbb\calendar\manager($db, $auth, $user, 'phpbb_');
	}

	public function test_guest_cannot_create_event()
	{
		$manager = $this->create_manager(ANONYMOUS);

		$this->expectException('RuntimeException');
		$this->expectExceptionMessage('You are not allowed to create calendar events.');

		$manager->create('Event', '', time() + 3600, time() + 7200);
	}

	public function test_guest_cannot_update_event()
	{
		$manager = $this->create_manager(ANONYMOUS);

		$this->expectException('RuntimeException');
		$this->expectExceptionMessage('You are not allowed to update calendar events.');

		$manager->update(1, 'Event', '', time() + 3600, time() + 7200);
	}

	public function test_guest_cannot_cancel_event()
	{
		$manager = $this->create_manager(ANONYMOUS);

		$this->expectException('RuntimeException');
		$this->expectExceptionMessage('You are not allowed to cancel calendar events.');

		$manager->cancel(1);
	}

	public function test_guest_cannot_view_calendar_event()
	{
		$manager = $this->create_manager(ANONYMOUS);

		$this->expectException('InvalidArgumentException');
		$this->expectExceptionMessage('Calendar event does not exist.');

		$manager->get_event(1);
	}

	public function test_invalid_event_id_is_rejected_before_database_access()
	{
		$manager = $this->create_manager(2);

		$this->expectException('InvalidArgumentException');
		$this->expectExceptionMessage('Invalid calendar event ID.');

		$manager->cancel(0);
	}
}
