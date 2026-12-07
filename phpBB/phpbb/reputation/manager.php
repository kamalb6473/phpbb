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

namespace phpbb\reputation;

use phpbb\auth\auth;
use phpbb\db\driver\driver_interface;
use phpbb\user;

/**
 * Append-only reputation ledger. Source identity makes writes idempotent.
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
	protected $entries_table;

	/** @var string */
	protected $users_table;

	/** @var string */
	protected $posts_table;

	public function __construct(driver_interface $db, auth $auth, user $user, string $table_prefix)
	{
		$this->db = $db;
		$this->auth = $auth;
		$this->user = $user;
		$this->entries_table = $table_prefix . 'reputation_entries';
		$this->users_table = $table_prefix . 'users';
		$this->posts_table = $table_prefix . 'posts';
	}

	/**
	 * Record one reputation event. Repeating the same source identity is rejected.
	 *
	 * @throws \RuntimeException
	 * @throws \InvalidArgumentException
	 */
	public function record(int $target_user_id, int $points, string $source_type, int $source_id, string $reason): void
	{
		$actor_id = (int) $this->user->data['user_id'];
		if ($actor_id <= 1 || !$this->auth->acl_get('u_give_reputation'))
		{
			throw new \RuntimeException('You are not allowed to give reputation.');
		}
		if ($target_user_id <= 1 || $target_user_id === $actor_id || $source_id < 1 ||
			!preg_match('/^[a-z][a-z0-9_]{0,23}$/', $source_type) || $points === 0 || abs($points) > 10)
		{
			throw new \InvalidArgumentException('Invalid reputation event.');
		}

		$sql = 'SELECT user_id FROM ' . $this->users_table . ' WHERE user_id = ' . (int) $target_user_id;
		$result = $this->db->sql_query($sql);
		$target = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		if (!$target)
		{
			throw new \InvalidArgumentException('Target member does not exist.');
		}

		$sql_ary = [
			'user_id' => $target_user_id,
			'actor_id' => $actor_id,
			'source_type' => $source_type,
			'source_id' => $source_id,
			'points' => $points,
			'reason' => mb_substr(trim($reason), 0, 255, 'UTF-8'),
			'entry_time' => time(),
		];
		$sql = 'INSERT INTO ' . $this->entries_table . ' ' . $this->db->sql_build_array('INSERT', $sql_ary);
		$this->db->sql_query($sql);
	}

	/**
	 * Award or deduct reputation for the author of an approved post.
	 *
	 * The post is looked up server-side so a submitted form cannot choose
	 * an arbitrary recipient. The post ID is also the idempotency source.
	 *
	 * @throws \\RuntimeException
	 * @throws \\InvalidArgumentException
	 */
	public function record_for_post(int $post_id, int $topic_id, int $points, string $reason): void
	{
		if ($post_id < 1 || $topic_id < 1 || !in_array($points, [-1, 1], true))
		{
			throw new \InvalidArgumentException('Invalid post.');
		}

		$sql = 'SELECT poster_id
			FROM ' . $this->posts_table . '
			WHERE post_id = ' . (int) $post_id . '
				AND topic_id = ' . (int) $topic_id . '
				AND post_visibility = 1';
		$result = $this->db->sql_query($sql);
		$post = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		if (!$post)
		{
			throw new \InvalidArgumentException('The post is not available for reputation awards.');
		}

		$this->record((int) $post['poster_id'], $points, 'post', $post_id, $reason);
	}

	/**
	 * Calculate a member's score from the immutable ledger.
	 */
	public function get_score(int $user_id): int
	{
		if ($user_id <= 1)
		{
			return 0;
		}
		$sql = 'SELECT COALESCE(SUM(points), 0) AS reputation_score
			FROM ' . $this->entries_table . '
			WHERE user_id = ' . (int) $user_id;
		$result = $this->db->sql_query($sql);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		return (int) $row['reputation_score'];
	}

	/**
	 * Return members ranked by their net reputation score.
	 *
	 * @return array<int, array{user_id: int, username: string, user_colour: string, reputation_score: int}>
	 */
	public function get_leaderboard(int $limit = 20): array
	{
		$limit = max(1, min(100, $limit));
		$sql = 'SELECT u.user_id, u.username, u.user_colour, COALESCE(SUM(r.points), 0) AS reputation_score
			FROM ' . $this->users_table . ' u
			INNER JOIN ' . $this->entries_table . ' r ON r.user_id = u.user_id
			WHERE u.user_id > 1
			GROUP BY u.user_id, u.username, u.user_colour
			ORDER BY reputation_score DESC, u.user_id ASC';
		$result = $this->db->sql_query_limit($sql, $limit);
		$members = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			$members[] = [
				'user_id' => (int) $row['user_id'],
				'username' => (string) $row['username'],
				'user_colour' => (string) $row['user_colour'],
				'reputation_score' => (int) $row['reputation_score'],
			];
		}
		$this->db->sql_freeresult($result);
		return $members;
	}

	/**
	 * Return recent ledger entries for a member.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function get_history(int $user_id, int $limit = 20): array
	{
		if ($user_id <= 1)
		{
			return [];
		}
		$limit = max(1, min(100, $limit));
		$sql = 'SELECT r.actor_id, u.username AS actor_username, u.user_colour AS actor_colour, r.source_type, r.source_id, r.points, r.reason, r.entry_time
			FROM ' . $this->entries_table . ' r
			LEFT JOIN ' . $this->users_table . ' u ON u.user_id = r.actor_id
			WHERE r.user_id = ' . (int) $user_id . '
			ORDER BY r.entry_time DESC';
		$result = $this->db->sql_query_limit($sql, $limit);
		$entries = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			$entries[] = $row;
		}
		$this->db->sql_freeresult($result);
		return $entries;
	}
}
