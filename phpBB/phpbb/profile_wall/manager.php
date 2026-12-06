<?php
/**
 *
 * This file is part of the phpBB Forum Software package.
 *
 * @copyright (c) phpBB Limited <https://www.phpbb.com>
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace phpbb\profile_wall;

use phpbb\auth\auth;
use phpbb\db\driver\driver_interface;
use phpbb\user;

/**
 * Visitor messages with author/owner deletion and profile ACL checks.
 */
class manager
{
	protected $db;
	protected $auth;
	protected $user;
	protected $messages_table;
	protected $users_table;

	public function __construct(driver_interface $db, auth $auth, user $user, string $table_prefix)
	{
		$this->db = $db;
		$this->auth = $auth;
		$this->user = $user;
		$this->messages_table = $table_prefix . 'profile_messages';
		$this->users_table = $table_prefix . 'users';
	}

	public function post(int $profile_user_id, string $message): int
	{
		$author_id = (int) $this->user->data['user_id'];
		$message = trim($message);
		if ($author_id <= 1 || !$this->auth->acl_get('u_post_profile'))
		{
			throw new \RuntimeException('You are not allowed to post profile messages.');
		}
		if ($profile_user_id <= 1 || $message === '' || mb_strlen($message, 'UTF-8') > 2000)
		{
			throw new \InvalidArgumentException('Invalid profile message.');
		}
		$sql = 'SELECT user_id FROM ' . $this->users_table . ' WHERE user_id = ' . (int) $profile_user_id;
		$result = $this->db->sql_query($sql);
		$profile = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		if (!$profile || ($author_id !== $profile_user_id && !$this->auth->acl_get('u_viewprofile')))
		{
			throw new \RuntimeException('Profile not found or not accessible.');
		}
		$sql_ary = [
			'profile_user_id' => $profile_user_id,
			'author_id' => $author_id,
			'message' => $message,
			'message_time' => time(),
			'message_status' => 'visible',
		];
		$this->db->sql_query('INSERT INTO ' . $this->messages_table . ' ' . $this->db->sql_build_array('INSERT', $sql_ary));
		return (int) $this->db->sql_nextid();
	}

	/**
	 * @return array<int, array<string, mixed>>
	 */
	public function get_messages(int $profile_user_id, int $limit = 25): array
	{
		$viewer_id = (int) $this->user->data['user_id'];
		if ($profile_user_id <= 1 || ($viewer_id !== $profile_user_id && !$this->auth->acl_get('u_viewprofile')))
		{
			return [];
		}
		$limit = max(1, min(100, $limit));
		$sql = 'SELECT message_id, profile_user_id, author_id, message, message_time
			FROM ' . $this->messages_table . '
			WHERE profile_user_id = ' . (int) $profile_user_id . '
				AND message_status = \'visible\'
			ORDER BY message_time DESC';
		$result = $this->db->sql_query_limit($sql, $limit);
		$messages = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			$messages[] = $row;
		}
		$this->db->sql_freeresult($result);
		return $messages;
	}

	public function delete(int $message_id): void
	{
		$viewer_id = (int) $this->user->data['user_id'];
		if ($viewer_id <= 1 || $message_id < 1)
		{
			throw new \RuntimeException('Invalid profile message deletion.');
		}
		$sql = 'SELECT profile_user_id, author_id FROM ' . $this->messages_table . ' WHERE message_id = ' . (int) $message_id;
		$result = $this->db->sql_query($sql);
		$message = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		if (!$message || ($viewer_id !== (int) $message['profile_user_id'] && $viewer_id !== (int) $message['author_id'] && !$this->auth->acl_get('a_')))
		{
			throw new \RuntimeException('You are not allowed to delete this profile message.');
		}
		$this->db->sql_query('DELETE FROM ' . $this->messages_table . ' WHERE message_id = ' . (int) $message_id);
	}
}
