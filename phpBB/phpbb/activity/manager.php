<?php
/**
 *
 * This file is part of the phpBB Forum Software package.
 *
 * @copyright (c) phpBB Limited <https://www.phpbb.com>
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace phpbb\activity;

use phpbb\auth\auth;
use phpbb\db\driver\driver_interface;
use phpbb\user;

/**
 * Privacy-filtered native activity event store.
 */
class manager
{
	protected $db;
	protected $auth;
	protected $user;
	protected $events_table;
	protected $users_table;

	public function __construct(driver_interface $db, auth $auth, user $user, string $table_prefix)
	{
		$this->db = $db;
		$this->auth = $auth;
		$this->user = $user;
		$this->events_table = $table_prefix . 'activity_events';
		$this->users_table = $table_prefix . 'users';
	}

	/**
	 * Record an idempotent domain event.
	 *
	 * @throws \InvalidArgumentException
	 * @throws \RuntimeException
	 */
	public function record(string $event_type, string $source_type, int $source_id, int $target_user_id = 0, string $visibility = 'members', string $event_data = ''): void
	{
		$actor_id = (int) $this->user->data['user_id'];
		if ($actor_id <= 1 || !preg_match('/^[a-z][a-z0-9_]{0,39}$/', $event_type) ||
			!preg_match('/^[a-z][a-z0-9_]{0,23}$/', $source_type) || $source_id < 1 ||
			!in_array($visibility, ['public', 'members', 'private'], true) || $target_user_id < 0)
		{
			throw new \InvalidArgumentException('Invalid activity event.');
		}
		if ($target_user_id > 0)
		{
			$sql = 'SELECT user_id FROM ' . $this->users_table . ' WHERE user_id = ' . (int) $target_user_id;
			$result = $this->db->sql_query($sql);
			$target = $this->db->sql_fetchrow($result);
			$this->db->sql_freeresult($result);
			if (!$target)
			{
				throw new \InvalidArgumentException('Activity target does not exist.');
			}
		}
		$sql_ary = [
			'actor_id' => $actor_id,
			'target_user_id' => $target_user_id,
			'event_type' => $event_type,
			'source_type' => $source_type,
			'source_id' => $source_id,
			'visibility' => $visibility,
			'event_data' => mb_substr($event_data, 0, 1000, 'UTF-8'),
			'event_time' => time(),
		];
		$this->db->sql_query('INSERT INTO ' . $this->events_table . ' ' . $this->db->sql_build_array('INSERT', $sql_ary));
	}

	/**
	 * Fetch events visible to the current viewer; private events are owner-only.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function get_feed(int $profile_user_id = 0, int $limit = 25): array
	{
		$viewer_id = (int) $this->user->data['user_id'];
		$profile_user_id = max(0, $profile_user_id);
		if ($profile_user_id > 0 && $viewer_id !== $profile_user_id && !$this->auth->acl_get('u_viewprofile'))
		{
			return [];
		}
		$limit = max(1, min(100, $limit));
		$where = $profile_user_id > 0 ? 'target_user_id = ' . $profile_user_id : 'target_user_id = 0';
		$where .= ' AND (visibility = \'public\'';
		if ($viewer_id > 1)
		{
			$where .= ' OR visibility = \'members\'';
		}
		if ($viewer_id > 1 && $viewer_id === $profile_user_id)
		{
			$where .= ' OR visibility = \'private\'';
		}
		$where .= ')';
		$sql = 'SELECT event_id, actor_id, target_user_id, event_type, source_type, source_id, visibility, event_data, event_time
			FROM ' . $this->events_table . '
			WHERE ' . $where . '
			ORDER BY event_time DESC';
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
