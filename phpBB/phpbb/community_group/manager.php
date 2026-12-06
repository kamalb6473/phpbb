<?php
/**
 *
 * This file is part of the phpBB Forum Software package.
 *
 * @copyright (c) phpBB Limited <https://www.phpbb.com>
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace phpbb\community_group;

use phpbb\auth\auth;
use phpbb\db\driver\driver_interface;
use phpbb\user;

/**
 * Community groups and membership requests.
 */
class manager
{
	protected $db;
	protected $auth;
	protected $user;
	protected $groups_table;
	protected $members_table;

	public function __construct(driver_interface $db, auth $auth, user $user, string $prefix)
	{
		$this->db = $db;
		$this->auth = $auth;
		$this->user = $user;
		$this->groups_table = $prefix . 'community_groups';
		$this->members_table = $prefix . 'community_group_members';
	}

	public function create(string $name, string $description = '', string $visibility = 'public', string $join_policy = 'open'): int
	{
		$user_id = (int) $this->user->data['user_id'];
		$name = trim($name);
		if ($user_id <= 1 || !$this->auth->acl_get('u_create_group'))
		{
			throw new \RuntimeException('You are not allowed to create groups.');
		}
		if ($name === '' || mb_strlen($name, 'UTF-8') > 120 || mb_strlen($description, 'UTF-8') > 5000 ||
			!in_array($visibility, ['public', 'members', 'private'], true) || !in_array($join_policy, ['open', 'approval', 'invite'], true))
		{
			throw new \InvalidArgumentException('Invalid group details.');
		}
		$data = ['owner_id' => $user_id, 'group_name' => $name, 'description' => trim($description), 'visibility' => $visibility, 'join_policy' => $join_policy, 'created_at' => time()];
		$this->db->sql_query('INSERT INTO ' . $this->groups_table . ' ' . $this->db->sql_build_array('INSERT', $data));
		$group_id = (int) $this->db->sql_nextid();
		$this->db->sql_query('INSERT INTO ' . $this->members_table . ' ' . $this->db->sql_build_array('INSERT', [
			'group_id' => $group_id, 'user_id' => $user_id, 'member_role' => 'owner', 'membership_status' => 'active', 'joined_at' => time(),
		]));
		return $group_id;
	}

	public function join(int $group_id): string
	{
		$user_id = (int) $this->user->data['user_id'];
		if ($user_id <= 1 || $group_id < 1)
		{
			throw new \RuntimeException('You must be logged in to join a group.');
		}
		$sql = 'SELECT join_policy FROM ' . $this->groups_table . ' WHERE group_id = ' . (int) $group_id . ' AND visibility != \'private\'';
		$result = $this->db->sql_query($sql);
		$group = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		if (!$group || $group['join_policy'] === 'invite')
		{
			throw new \RuntimeException('This group is not open for self-joining.');
		}
		$sql = 'SELECT membership_status FROM ' . $this->members_table . ' WHERE group_id = ' . (int) $group_id . ' AND user_id = ' . $user_id;
		$result = $this->db->sql_query($sql);
		$existing = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		if ($existing && in_array($existing['membership_status'], ['active', 'pending'], true))
		{
			return $existing['membership_status'];
		}
		$status = $group['join_policy'] === 'approval' ? 'pending' : 'active';
		$data = ['group_id' => $group_id, 'user_id' => $user_id, 'member_role' => 'member', 'membership_status' => $status, 'joined_at' => time()];
		if ($existing)
		{
			$this->db->sql_query('UPDATE ' . $this->members_table . ' SET ' . $this->db->sql_build_array('UPDATE', [
				'member_role' => 'member', 'membership_status' => $status, 'joined_at' => time(),
			]) . ' WHERE group_id = ' . (int) $group_id . ' AND user_id = ' . $user_id);
		}
		else
		{
			$sql = 'INSERT INTO ' . $this->members_table . ' ' . $this->db->sql_build_array('INSERT', $data);
			$this->db->sql_query($sql);
		}
		return $status;
	}

	public function leave(int $group_id): void
	{
		$user_id = (int) $this->user->data['user_id'];
		$sql = 'SELECT member_role FROM ' . $this->members_table . ' WHERE group_id = ' . (int) $group_id . ' AND user_id = ' . $user_id;
		$result = $this->db->sql_query($sql);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		if (!$row || $row['member_role'] === 'owner')
		{
			throw new \RuntimeException('Group owner cannot leave without transferring ownership.');
		}
		$this->db->sql_query('DELETE FROM ' . $this->members_table . ' WHERE group_id = ' . (int) $group_id . ' AND user_id = ' . $user_id);
	}

	public function approve_member(int $group_id, int $member_id): void
	{
		$actor_id = (int) $this->user->data['user_id'];
		$sql = 'SELECT owner_id FROM ' . $this->groups_table . ' WHERE group_id = ' . (int) $group_id;
		$result = $this->db->sql_query($sql);
		$group = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		if (!$group || ((int) $group['owner_id'] !== $actor_id && !$this->auth->acl_get('a_')))
		{
			throw new \RuntimeException('Only the group owner or an administrator may approve members.');
		}
		$this->db->sql_query("UPDATE " . $this->members_table . " SET membership_status = 'active' WHERE group_id = " . (int) $group_id . " AND user_id = " . (int) $member_id . " AND membership_status = 'pending'");
	}
}
