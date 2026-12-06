<?php
/**
 *
 * This file is part of the phpBB Forum Software package.
 *
 * @copyright (c) phpBB Limited <https://www.phpbb.com>
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace phpbb\calendar;

use phpbb\auth\auth;
use phpbb\db\driver\driver_interface;
use phpbb\user;

/**
 * Community events and member RSVP records.
 */
class manager
{
	protected $db;
	protected $auth;
	protected $user;
	protected $events_table;
	protected $rsvps_table;
	protected $group_members_table;

	public function __construct(driver_interface $db, auth $auth, user $user, string $prefix)
	{
		$this->db = $db;
		$this->auth = $auth;
		$this->user = $user;
		$this->events_table = $prefix . 'calendar_events';
		$this->rsvps_table = $prefix . 'calendar_rsvps';
		$this->group_members_table = $prefix . 'community_group_members';
	}

	public function create(string $title, string $description, int $starts_at, int $ends_at, string $timezone = 'UTC', string $recurrence = 'none', int $repeat_until = 0, string $visibility = 'public', int $group_id = 0): int
	{
		$user_id = (int) $this->user->data['user_id'];
		if ($user_id <= 1 || !$this->auth->acl_get('u_create_event'))
		{
			throw new \RuntimeException('You are not allowed to create calendar events.');
		}
		if (trim($title) === '' || mb_strlen($title, 'UTF-8') > 255 || mb_strlen($description, 'UTF-8') > 10000 ||
			$starts_at <= 0 || $ends_at <= $starts_at || !in_array($recurrence, ['none', 'daily', 'weekly', 'monthly'], true) ||
			($recurrence !== 'none' && $repeat_until < $starts_at) || !in_array($timezone, timezone_identifiers_list(), true) || !in_array($visibility, ['public', 'members', 'private'], true) || $group_id < 0)
		{
			throw new \InvalidArgumentException('Invalid calendar event.');
		}
		if ($group_id > 0)
		{
			$sql = "SELECT group_id FROM " . $this->group_members_table . " WHERE group_id = " . (int) $group_id . " AND user_id = " . $user_id . " AND membership_status = 'active'";
			$result = $this->db->sql_query($sql);
			$membership = $this->db->sql_fetchrow($result);
			$this->db->sql_freeresult($result);
			if (!$membership)
			{
				throw new \\RuntimeException('Only active group members may create group events.');
			}
		}
		$data = [
			'user_id' => $user_id,
			'group_id' => $group_id,
			'visibility' => $visibility,
			'owner_id' => $user_id,
			'title' => trim($title),
			'description' => trim($description),
			'starts_at' => $starts_at,
			'ends_at' => $ends_at,
			'timezone' => $timezone,
			'recurrence' => $recurrence,
			'repeat_until' => $repeat_until,
			'event_status' => 'published',
		];
		$this->db->sql_query('INSERT INTO ' . $this->events_table . ' ' . $this->db->sql_build_array('INSERT', $data));
		return (int) $this->db->sql_nextid();
	}

	public function rsvp(int $event_id, string $status = 'going'): void
	{
		$user_id = (int) $this->user->data['user_id'];
		if ($user_id <= 1 || !$this->auth->acl_get('u_view_calendar') || !in_array($status, ['going', 'maybe', 'declined'], true))
		{
			throw new \RuntimeException('You are not allowed to RSVP to calendar events.');
		}
		$sql = "SELECT event_id, group_id FROM " . $this->events_table . " WHERE event_id = " . (int) $event_id . " AND event_status = 'published' AND (visibility = 'public' OR visibility = 'members' OR user_id = " . $user_id . ")";
		$result = $this->db->sql_query($sql);
		$event = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		if (!$event)
		{
			throw new \InvalidArgumentException('Calendar event does not exist.');
		}
		if ((int) $event['group_id'] > 0)
		{
			$sql = "SELECT group_id FROM " . $this->group_members_table . " WHERE group_id = " . (int) $event['group_id'] . " AND user_id = " . $user_id . " AND membership_status = 'active'";
			$result = $this->db->sql_query($sql);
			$membership = $this->db->sql_fetchrow($result);
			$this->db->sql_freeresult($result);
			if (!$membership)
			{
				throw new \\RuntimeException('Only active group members may RSVP to group events.');
			}
		}
		$data = ['event_id' => $event_id, 'user_id' => $user_id, 'rsvp_status' => $status, 'updated_at' => time()];
		$sql = 'SELECT event_id FROM ' . $this->rsvps_table . ' WHERE event_id = ' . (int) $event_id . ' AND user_id = ' . $user_id;
		$result = $this->db->sql_query($sql);
		$existing = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		if ($existing)
		{
			$this->db->sql_query('UPDATE ' . $this->rsvps_table . ' SET ' . $this->db->sql_build_array('UPDATE', ['rsvp_status' => $status, 'updated_at' => time()]) . ' WHERE event_id = ' . (int) $event_id . ' AND user_id = ' . $user_id);
		}
		else
		{
			$this->db->sql_query('INSERT INTO ' . $this->rsvps_table . ' ' . $this->db->sql_build_array('INSERT', $data));
		}
	}

	public function upcoming(int $from = 0, int $limit = 50): array
	{
		if (!$this->auth->acl_get('u_view_calendar'))
		{
			return [];
		}
		$from = $from > 0 ? $from : time();
		$limit = max(1, min(100, $limit));
		$sql = "SELECT event_id, user_id, title, description, starts_at, ends_at, timezone, recurrence, repeat_until
			FROM " . $this->events_table . " WHERE event_status = 'published' AND starts_at >= " . (int) $from . "
			AND (visibility = 'public' OR (visibility = 'members' AND " . (int) $this->user->data['user_id'] . " > 1) OR user_id = " . (int) $this->user->data['user_id'] . ")
			AND (group_id = 0 OR EXISTS (SELECT 1 FROM " . $this->group_members_table . " gm WHERE gm.group_id = " . $this->events_table . ".group_id AND gm.user_id = " . (int) $this->user->data['user_id'] . " AND gm.membership_status = 'active'))
			ORDER BY starts_at ASC";
		$result = $this->db->sql_query_limit($sql, $limit);
		$events = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			$events[] = $row;
		}
		$this->db->sql_freeresult($result);
		return $events;
	}
}
