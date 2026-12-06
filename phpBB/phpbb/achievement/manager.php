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

	public function __construct(driver_interface $db, auth $auth, user $user, string $table_prefix)
	{
		$this->db = $db;
		$this->auth = $auth;
		$this->user = $user;
		$this->definitions_table = $table_prefix . 'achievement_definitions';
		$this->awards_table = $table_prefix . 'user_achievements';
	}

	/**
	 * Register an achievement definition. IDs are unique and duplicate definitions are rejected. Translation keys are stored,
	 * never arbitrary HTML or executable content.
	 */
	public function define(string $achievement_id, string $title_key, string $description_key, string $icon, int $points = 0): void
	{
		$this->assert_admin();
		if (!preg_match('/^[a-z][a-z0-9_]{0,39}$/', $achievement_id) ||
			!preg_match('/^[A-Z0-9_]{1,100}$/', $title_key) ||
			!preg_match('/^[A-Z0-9_]{1,100}$/', $description_key) ||
			$points < 0 || $points > 1000)
		{
			throw new \\InvalidArgumentException('Invalid achievement definition.');
		}
		$icon = mb_substr(trim($icon), 0, 100, 'UTF-8');
		$sql_ary = [
			'achievement_id' => $achievement_id,
			'title_key' => $title_key,
			'description_key' => $description_key,
			'icon' => $icon,
			'points' => $points,
			'enabled' => 1,
		];
		$this->db->sql_query('INSERT INTO ' . $this->definitions_table . ' ' . $this->db->sql_build_array('INSERT', $sql_ary));
	}

	/**
	 * Award an enabled achievement once per member.
	 */
	public function award(int $target_user_id, string $achievement_id): void
	{
		$this->assert_admin();
		if ($target_user_id <= 1)
		{
			throw new \\InvalidArgumentException('Invalid target member.');
		}
		$sql = 'SELECT achievement_id FROM ' . $this->definitions_table . '
			WHERE achievement_id = \'' . $this->db->sql_escape($achievement_id) . '\' AND enabled = 1
		$result = $this->db->sql_query($sql);
		$definition = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		if (!$definition)
		{
			throw new \\InvalidArgumentException('Achievement is unavailable.');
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
			WHERE a.user_id = ' . (int) $user_id . ' AND d.enabled = 1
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

	protected function assert_admin(): void
	{
		if (!$this->auth->acl_get('a_manage_achievements'))
		{
			throw new \\RuntimeException('You are not allowed to manage achievements.');
		}
	}
}
