<?php
/**
 *
 * This file is part of the phpBB Forum Software package.
 *
 * @copyright (c) phpBB Limited <https://www.phpbb.com>
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace phpbb\member_follow;

use phpbb\auth\auth;
use phpbb\db\driver\driver_interface;
use phpbb\user;

/**
 * One-way member follow relationships.
 */
class manager
{
	protected $db;
	protected $auth;
	protected $user;
	protected $follows_table;
	protected $users_table;

	public function __construct(driver_interface $db, auth $auth, user $user, string $table_prefix)
	{
		$this->db = $db;
		$this->auth = $auth;
		$this->user = $user;
		$this->follows_table = $table_prefix . 'member_follows';
		$this->users_table = $table_prefix . 'users';
	}

	/**
	 * Follow a member. Repeating an existing follow is harmless.
	 */
	public function follow(int $target_user_id): bool
	{
		$actor_id = (int) $this->user->data['user_id'];
		if ($actor_id <= 1 || !$this->auth->acl_get('u_follow_members'))
		{
			throw new \RuntimeException('You are not allowed to follow members.');
		}
		if ($target_user_id <= 1 || $target_user_id === $actor_id)
		{
			throw new \InvalidArgumentException('Choose another registered member to follow.');
		}

		$sql = 'SELECT user_id FROM ' . $this->users_table . '
			WHERE user_id = ' . (int) $target_user_id . '
				AND user_type IN (' . USER_NORMAL . ', ' . USER_FOUNDER . ')';
		$result = $this->db->sql_query($sql);
		$target = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		if (!$target)
		{
			throw new \InvalidArgumentException('The selected member cannot be followed.');
		}

		$sql = 'SELECT follower_id FROM ' . $this->follows_table . '
			WHERE follower_id = ' . $actor_id . ' AND followed_id = ' . $target_user_id;
		$result = $this->db->sql_query($sql);
		$existing = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		if ($existing)
		{
			return false;
		}

		$sql_ary = [
			'follower_id' => $actor_id,
			'followed_id' => $target_user_id,
			'followed_at' => time(),
		];
		$this->db->sql_query('INSERT INTO ' . $this->follows_table . ' ' . $this->db->sql_build_array('INSERT', $sql_ary));
		return true;
	}

	/**
	 * Stop following a member. Returns false when no relationship existed.
	 */
	public function unfollow(int $target_user_id): bool
	{
		$actor_id = (int) $this->user->data['user_id'];
		if ($actor_id <= 1 || !$this->auth->acl_get('u_follow_members') || $target_user_id <= 1 || $target_user_id === $actor_id)
		{
			throw new \InvalidArgumentException('Invalid follow relationship.');
		}
		$this->db->sql_query('DELETE FROM ' . $this->follows_table . '
			WHERE follower_id = ' . $actor_id . ' AND followed_id = ' . (int) $target_user_id);
		return $this->db->sql_affectedrows() > 0;
	}

	public function is_following(int $target_user_id, ?int $follower_id = null): bool
	{
		$follower_id = $follower_id ?? (int) $this->user->data['user_id'];
		if ($follower_id <= 1 || $target_user_id <= 1 || $follower_id === $target_user_id)
		{
			return false;
		}
		$sql = 'SELECT follower_id FROM ' . $this->follows_table . '
			WHERE follower_id = ' . $follower_id . ' AND followed_id = ' . $target_user_id;
		$result = $this->db->sql_query($sql);
		$exists = (bool) $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		return $exists;
	}

	/**
	 * List members following a profile.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function get_followers(int $user_id, int $limit = 25): array
	{
		return $this->get_members($user_id, 'followed_id', 'follower_id', $limit);
	}

	/**
	 * List members followed by a profile.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function get_following(int $user_id, int $limit = 25): array
	{
		return $this->get_members($user_id, 'follower_id', 'followed_id', $limit);
	}

	public function get_counts(int $user_id): array
	{
		if ($user_id <= 1)
		{
			return ['followers' => 0, 'following' => 0];
		}
		$sql = 'SELECT
				(SELECT COUNT(follower_id) FROM ' . $this->follows_table . ' WHERE followed_id = ' . (int) $user_id . ') AS followers,
				(SELECT COUNT(followed_id) FROM ' . $this->follows_table . ' WHERE follower_id = ' . (int) $user_id . ') AS following';
		$result = $this->db->sql_query($sql);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		return ['followers' => (int) $row['followers'], 'following' => (int) $row['following']];
	}

	protected function get_members(int $profile_user_id, string $relationship_column, string $member_column, int $limit): array
	{
		$viewer_id = (int) $this->user->data['user_id'];
		if ($profile_user_id <= 1 || ($viewer_id !== $profile_user_id && !$this->auth->acl_get('u_viewprofile')))
		{
			return [];
		}
		$limit = max(1, min(100, $limit));
		$sql = 'SELECT u.user_id, u.username, u.user_colour, f.followed_at
			FROM ' . $this->follows_table . ' f
			INNER JOIN ' . $this->users_table . ' u ON u.user_id = f.' . $member_column . '
			WHERE f.' . $relationship_column . ' = ' . (int) $profile_user_id . '
				AND u.user_type IN (' . USER_NORMAL . ', ' . USER_FOUNDER . ')
			ORDER BY f.followed_at DESC';
		$result = $this->db->sql_query_limit($sql, $limit);
		$members = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			$members[] = $row;
		}
		$this->db->sql_freeresult($result);
		return $members;
	}
}
