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
	/**
	 * Return a group only when its visibility permits the current viewer.
	 */
	public function get_group(int $group_id): array
	{
		if ($group_id < 1)
		{
			return [];
		}
		$viewer_id = (int) $this->user->data['user_id'];
		$sql = 'SELECT g.*, (SELECT COUNT(*) FROM ' . $this->members_table . ' m
				WHERE m.group_id = g.group_id AND m.membership_status = \'active\') AS member_count
			FROM ' . $this->groups_table . ' g
			WHERE g.group_id = ' . (int) $group_id;
		$result = $this->db->sql_query($sql);
		$group = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		if (!$group)
		{
			return [];
		}
		$membership = $this->get_membership($group_id, $viewer_id);
		if ($group['visibility'] !== 'public' && (!$membership || $membership['membership_status'] !== 'active') && !$this->auth->acl_get('a_'))
		{
			return [];
		}
		return $group;
	}

	public function get_groups(int $limit = 50): array
	{
		$limit = max(1, min(100, $limit));
		$viewer_id = (int) $this->user->data['user_id'];
		$sql = 'SELECT g.*, (SELECT COUNT(*) FROM ' . $this->members_table . ' m
				WHERE m.group_id = g.group_id AND m.membership_status = \'active\') AS member_count
			FROM ' . $this->groups_table . ' g
			WHERE g.visibility = \'public\'';
		if ($viewer_id > 1)
		{
			$sql .= ' OR g.group_id IN (SELECT group_id FROM ' . $this->members_table . '
				WHERE user_id = ' . $viewer_id . ' AND membership_status IN (\'active\', \'pending\'))';
		}
		$sql .= ' ORDER BY g.created_at DESC';
		$result = $this->db->sql_query_limit($sql, $limit);
		$groups = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			$groups[] = $row;
		}
		$this->db->sql_freeresult($result);
		return $groups;
	}

	public function get_membership(int $group_id, ?int $user_id = null): array
	{
		$user_id = $user_id ?? (int) $this->user->data['user_id'];
		if ($group_id < 1 || $user_id <= 1)
		{
			return [];
		}
		$sql = 'SELECT member_role, membership_status, joined_at FROM ' . $this->members_table . '
			WHERE group_id = ' . (int) $group_id . ' AND user_id = ' . (int) $user_id;
		$result = $this->db->sql_query($sql);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		return $row ?: [];
	}

	public function get_members(int $group_id, string $status = 'active', int $limit = 100): array
	{
		if ($group_id < 1 || !in_array($status, ['active', 'pending'], true))
		{
			return [];
		}
		$limit = max(1, min(200, $limit));
		$sql = 'SELECT u.user_id, u.username, u.user_colour, m.member_role, m.membership_status, m.joined_at
			FROM ' . $this->members_table . ' m
			INNER JOIN ' . $this->users_table . ' u ON u.user_id = m.user_id
			WHERE m.group_id = ' . (int) $group_id . "
				AND m.membership_status = '" . $this->db->sql_escape($status) . "'
			ORDER BY CASE m.member_role WHEN 'owner' THEN 0 WHEN 'moderator' THEN 1 ELSE 2 END, m.joined_at ASC";
		$result = $this->db->sql_query_limit($sql, $limit);
		$members = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			$members[] = $row;
		}
		$this->db->sql_freeresult($result);
		return $members;
	}

	public function can_moderate(int $group_id): bool
	{
		if ($this->auth->acl_get('a_'))
		{
			return true;
		}
		$membership = $this->get_membership($group_id);
		return !empty($membership) && $membership['membership_status'] === 'active'
			&& in_array($membership['member_role'], ['owner', 'moderator'], true);
	}

	public function update_member_role(int $group_id, int $member_id, string $role): void
	{
		$actor_membership = $this->get_membership($group_id);
		if (!in_array($role, ['member', 'moderator'], true) || !$this->auth->acl_get('a_')
			&& (empty($actor_membership) || $actor_membership['member_role'] !== 'owner' || $actor_membership['membership_status'] !== 'active'))
		{
			throw new \\RuntimeException('Only the group owner or an administrator can assign moderator roles.');
		}
		$target = $this->get_membership($group_id, $member_id);
		if (!$target || $target['member_role'] === 'owner' || $member_id === (int) $this->user->data['user_id'])
		{
			throw new \\RuntimeException('The selected member role cannot be changed.');
		}
		$this->db->sql_query('UPDATE ' . $this->members_table . " SET member_role = '" . $this->db->sql_escape($role) . "'
			WHERE group_id = " . (int) $group_id . ' AND user_id = ' . (int) $member_id);
	}

	public function remove_member(int $group_id, int $member_id): void
	{
		if (!$this->can_moderate($group_id))
		{
			throw new \\RuntimeException('You cannot remove members from this group.');
		}
		$actor_membership = $this->get_membership($group_id);
		$target = $this->get_membership($group_id, $member_id);
		if (!$target || $target['member_role'] === 'owner'
			|| $target['member_role'] === 'moderator' && !$this->auth->acl_get('a_') && ($actor_membership['member_role'] ?? '') !== 'owner')
		{
			throw new \\RuntimeException('You cannot remove this member.');
		}
		$this->db->sql_query('DELETE FROM ' . $this->members_table . ' WHERE group_id = ' . (int) $group_id . ' AND user_id = ' . (int) $member_id);
	}

}
