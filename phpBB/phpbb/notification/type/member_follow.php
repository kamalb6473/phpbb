<?php
/**
 *
 * This file is part of the phpBB Forum Software package.
 *
 * @copyright (c) phpBB Limited <https://www.phpbb.com>
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace phpbb\notification\type;

/**
 * Notification sent when another member starts following a user.
 */
class member_follow extends \phpbb\notification\type\base
{
	protected $user_loader;

	public static $notification_option = [
		'lang' => 'NOTIFICATION_TYPE_MEMBER_FOLLOW',
		'group' => 'NOTIFICATION_GROUP_MISCELLANEOUS',
	];

	public function set_user_loader(\phpbb\user_loader $user_loader)
	{
		$this->user_loader = $user_loader;
	}

	public function get_type()
	{
		return 'notification.type.member_follow';
	}

	public static function get_item_id($type_data)
	{
		return (int) $type_data['user_id'];
	}

	public static function get_item_parent_id($type_data)
	{
		return (int) $type_data['follower_id'];
	}

	public function find_users_for_notification($type_data, $options = [])
	{
		$target_id = (int) $type_data['user_id'];
		$follower_id = (int) $type_data['follower_id'];
		if ($target_id <= 1 || $follower_id <= 1 || $target_id === $follower_id)
		{
			return [];
		}
		return $this->check_user_notification_options([$target_id], $options);
	}

	public function get_title()
	{
		$follower = $this->user_loader->get_username((int) $this->item_parent_id, 'no_profile');
		return $this->language->lang('NOTIFICATION_MEMBER_FOLLOW', $follower);
	}

	public function get_avatar()
	{
		return $this->user_loader->get_avatar((int) $this->item_parent_id, false, true);
	}

	public function get_url()
	{
		return append_sid($this->phpbb_root_path . 'memberlist.' . $this->php_ext, 'mode=viewprofile&u=' . (int) $this->item_parent_id);
	}

	public function users_to_query()
	{
		return [(int) $this->item_parent_id];
	}
}
