<?php
/**
 *
 * This file is part of the phpBB Forum Software package.
 *
 * @copyright (c) phpBB Limited <https://www.phpbb.com>
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 * For full copyright and license information, please see
 * the docs/CREDITS.txt file.
 *
 */

namespace phpbb\achievement;

use phpbb\auth\auth;
use phpbb\db\driver\driver_interface;
use phpbb\user;

/**
 * Stores achievement definitions and one-time awards.
 */
class manager
{
	/** @var driver_interface */
	protected $db;

	/** @var auth */
	protected $auth;

	/** @var user */
	protected $user;

	/** @var string */
	protected $definitions_table;

	/** @var string */
	protected $awards_table;

	/** @var string */
	protected $users_table;

	public function __construct(driver_interface $db, auth $auth, user $user, string $table_prefix)
	{
		$this->db = $db;
		$this->auth = $auth;
		$this->user = $user;
		$this->definitions_table = $table_prefix . 'achievement_definitions';
		$this->awards_table = $table_prefix . 'user_achievements';
		$this->users_table = $table_prefix . 'users';
	}

	/**
	 * Return all definitions with the number of members who have earned each one.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function get_all(): array
	{
		$this->assert_admin();
		$sql = 'SELECT d.achievement_id, d.title_key, d.description_key, d.icon, d.points, d.enabled,
				(SELECT COUNT(a.user_id)
					FROM ' . $this->awards_table . ' a
					WHERE a.achievement_id = d.achievement_id) AS award_count
			FROM ' . $this->definitions_table . ' d
			ORDER BY d.enabled DESC, d.achievement_id ASC';
		$result = $this->db->sql_query($sql);
		$definitions = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			$definitions[] = $row;
		}
		$this->db->sql_freeresult($result);
		return $definitions;
	}

	/**
	 * Return a single definition or null.
	 *
	 * @return array<string, mixed>|null
	 */
	public function get_definition(string $achievement_id): ?array
	{
		$this->assert_admin();
		$sql = 'SELECT achievement_id, title_key, description_key, icon, points, enabled
			FROM ' . $this->definitions_table . "
			WHERE achievement_id = '" . $this->db->sql_escape($achievement_id) . "'";
		$result = $this->db->sql_query($sql);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		return $row ?: null;
	}

	/**
	 * Create an achievement definition. IDs are unique and duplicate definitions are rejected.
	 */
	public function define(
		string $achievement_id,
		string $title_key,
		string $description_key,
		string $icon,
		int $points = 0
	): void
	{
		$this->assert_admin();
		$this->validate_definition($achievement_id, $title_key, $description_key, $icon, $points);
		if ($this->definition_exists($achievement_id))
		{
			throw new \InvalidArgumentException('An achievement with this ID already exists.');
		}
		$sql_ary = [
			'achievement_id' => $achievement_id,
			'title_key' => $title_key,
			'description_key' => $description_key,
			'icon' => trim($icon),
			'points' => $points,
			'enabled' => 1,
		];
		$sql = 'INSERT INTO ' . $this->definitions_table . ' ' . $this->db->sql_build_array('INSERT', $sql_ary);
		$this->db->sql_query($sql);
	}

	/**
	 * Update the descriptive fields of an existing achievement.
	 */
	public function update_definition(
		string $achievement_id,
		string $title_key,
		string $description_key,
		string $icon,
		int $points
	): void
	{
		$this->assert_admin();
		$this->validate_definition($achievement_id, $title_key, $description_key, $icon, $points);
		if (!$this->definition_exists($achievement_id))
		{
			throw new \InvalidArgumentException('Achievement does not exist.');
		}
		$sql_ary = [
			'title_key' => $title_key,
			'description_key' => $description_key,
			'icon' => trim($icon),
			'points' => $points,
		];
		$sql = 'UPDATE ' . $this->definitions_table . '
			SET ' . $this->db->sql_build_array('UPDATE', $sql_ary) . "
			WHERE achievement_id = '" . $this->db->sql_escape($achievement_id) . "'";
		$this->db->sql_query($sql);
	}

	/**
	 * Enable or disable an achievement without deleting existing awards.
	 */
	public function set_enabled(string $achievement_id, bool $enabled): void
	{
		$this->assert_admin();
		if (!$this->definition_exists($achievement_id))
		{
			throw new \InvalidArgumentException('Achievement does not exist.');
		}
		$this->db->sql_query('UPDATE ' . $this->definitions_table . '
			SET enabled = ' . (int) $enabled . "
			WHERE achievement_id = '" . $this->db->sql_escape($achievement_id) . "'");
	}

	/**
	 * Delete an unused definition. Existing awards must be explicitly reviewed first.
	 */
	public function delete_definition(string $achievement_id): void
	{
		$this->assert_admin();
		if (!$this->definition_exists($achievement_id))
		{
			throw new \InvalidArgumentException('Achievement does not exist.');
		}
		$sql = 'SELECT COUNT(user_id) AS award_count
			FROM ' . $this->awards_table . "
			WHERE achievement_id = '" . $this->db->sql_escape($achievement_id) . "'";
		$result = $this->db->sql_query($sql);
		$award_count = (int) $this->db->sql_fetchfield('award_count');
		$this->db->sql_freeresult($result);
		if ($award_count > 0)
		{
			throw new \RuntimeException('This achievement has existing awards. Disable it instead of deleting it.');
		}
		$this->db->sql_query('DELETE FROM ' . $this->definitions_table . "
			WHERE achievement_id = '" . $this->db->sql_escape($achievement_id) . "'");
	}

	/**
	 * Award an enabled achievement once per member.
	 */
	public function award(int $target_user_id, string $achievement_id): void
	{
		$this->assert_admin();
		if ($target_user_id <= 1)
		{
			throw new \InvalidArgumentException('Invalid target member.');
		}

		$sql = 'SELECT user_id FROM ' . $this->users_table . '
			WHERE user_id = ' . (int) $target_user_id . '
				AND user_type IN (' . USER_NORMAL . ', ' . USER_FOUNDER . ')';
		$result = $this->db->sql_query($sql);
		$target = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		if (!$target)
		{
			throw new \InvalidArgumentException('The selected member does not exist or cannot receive achievements.');
		}

		$sql = 'SELECT achievement_id FROM ' . $this->definitions_table . "
			WHERE achievement_id = '" . $this->db->sql_escape($achievement_id) . "' AND enabled = 1";
		$result = $this->db->sql_query($sql);
		$definition = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		if (!$definition)
		{
			throw new \InvalidArgumentException('Achievement is unavailable.');
		}

		$sql = 'SELECT user_id FROM ' . $this->awards_table . '
			WHERE user_id = ' . (int) $target_user_id . "
				AND achievement_id = '" . $this->db->sql_escape($achievement_id) . "'";
		$result = $this->db->sql_query($sql);
		$existing_award = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		if ($existing_award)
		{
			throw new \RuntimeException('This member already has this achievement.');
		}

		$sql_ary = [
			'user_id' => $target_user_id,
			'achievement_id' => $achievement_id,
			'awarded_time' => time(),
			'awarded_by' => (int) $this->user->data['user_id'],
		];
		$this->db->sql_query('INSERT INTO ' . $this->awards_table . ' ' . $this->db->sql_build_array('INSERT', $sql_ary));
	}

	/**
	 * Award an enabled achievement from an internal event without requiring ACP permissions.
	 *
	 * The user/achievement primary key is the final duplicate-award safeguard. The
	 * preliminary lookup keeps normal repeat event delivery inexpensive.
	 *
	 * @return bool True when a new award was inserted.
	 */
	public function award_automatically(int $target_user_id, string $achievement_id): bool
	{
		if ($target_user_id <= 1 || !preg_match('/^[a-z][a-z0-9_]{0,39}$/', $achievement_id))
		{
			return false;
		}

		$sql = 'SELECT user_id FROM ' . $this->users_table . '
			WHERE user_id = ' . (int) $target_user_id . '
				AND user_type IN (' . USER_NORMAL . ', ' . USER_FOUNDER . ')';
		$result = $this->db->sql_query($sql);
		$target = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		if (!$target)
		{
			return false;
		}

		$sql = 'SELECT achievement_id FROM ' . $this->definitions_table . "
			WHERE achievement_id = '" . $this->db->sql_escape($achievement_id) . "' AND enabled = 1";
		$result = $this->db->sql_query($sql);
		$definition = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		if (!$definition)
		{
			return false;
		}

		$sql = 'SELECT user_id FROM ' . $this->awards_table . '
			WHERE user_id = ' . (int) $target_user_id . "
				AND achievement_id = '" . $this->db->sql_escape($achievement_id) . "'";
		$result = $this->db->sql_query($sql);
		$existing_award = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		if ($existing_award)
		{
			return false;
		}

		$sql_ary = [
			'user_id' => $target_user_id,
			'achievement_id' => $achievement_id,
			'awarded_time' => time(),
			'awarded_by' => 0,
		];
		$this->db->sql_query('INSERT INTO ' . $this->awards_table . ' ' . $this->db->sql_build_array('INSERT', $sql_ary));
		return true;
	}

	/**
	 * Return a member's awarded achievements.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function get_for_user(int $user_id): array
	{
		if ($user_id <= 1)
		{
			return [];
		}
		$sql = 'SELECT d.achievement_id, d.title_key, d.description_key, d.icon, d.points, a.awarded_time
			FROM ' . $this->awards_table . ' a
			JOIN ' . $this->definitions_table . ' d ON d.achievement_id = a.achievement_id
			WHERE a.user_id = ' . (int) $user_id . '
			ORDER BY a.awarded_time DESC';
		$result = $this->db->sql_query($sql);
		$awards = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			$awards[] = $row;
		}
		$this->db->sql_freeresult($result);
		return $awards;
	}

	protected function definition_exists(string $achievement_id): bool
	{
		$sql = 'SELECT achievement_id FROM ' . $this->definitions_table . "
			WHERE achievement_id = '" . $this->db->sql_escape($achievement_id) . "'";
		$result = $this->db->sql_query($sql);
		$exists = (bool) $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		return $exists;
	}

	protected function validate_definition(
		string $achievement_id,
		string $title_key,
		string $description_key,
		string $icon,
		int $points
	): void
	{
		if (!preg_match('/^[a-z][a-z0-9_]{0,39}$/', $achievement_id) ||
			!preg_match('/^[A-Z0-9_]{1,100}$/', $title_key) ||
			!preg_match('/^[A-Z0-9_]{1,100}$/', $description_key) ||
			!preg_match('/^[a-zA-Z0-9 _-]{0,100}$/', $icon) ||
			$points < 0 || $points > 1000)
		{
			throw new \InvalidArgumentException('Invalid achievement definition.');
		}
	}

	protected function assert_admin(): void
	{
		if (!$this->auth->acl_get('a_manage_achievements'))
		{
			throw new \RuntimeException('You are not allowed to manage achievements.');
		}
	}
}
