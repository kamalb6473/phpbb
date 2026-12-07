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

namespace phpbb\reaction;

use phpbb\auth\auth;
use phpbb\db\driver\driver_interface;
use phpbb\user;

/**
 * Stores one reaction per member and post.
 *
 * The service deliberately checks both the global user permission and the
 * target forum's read permission before exposing or changing reaction data.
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
	protected $posts_table;

	/** @var string */
	protected $topics_table;

	/** @var string */
	protected $reactions_table;

	/** @var string */
	protected $users_table;

	/** @var string[] */
	protected $allowed_reactions = ['like', 'love', 'laugh', 'care', 'thanks'];

	public function __construct(driver_interface $db, auth $auth, user $user, string $table_prefix)
	{
		$this->db = $db;
		$this->auth = $auth;
		$this->user = $user;
		$this->posts_table = $table_prefix . 'posts';
		$this->topics_table = $table_prefix . 'topics';
		$this->reactions_table = $table_prefix . 'post_reactions';
		$this->users_table = $table_prefix . 'users';
	}

	/**
	 * Set or replace the current member's reaction to a readable post.
	 *
	 * @throws \RuntimeException If the member is anonymous, lacks permission,
	 *                              the post is unavailable, or reaction is invalid.
	 */
	public function react(int $post_id, string $reaction): void
	{
		$user_id = (int) $this->user->data['user_id'];
		if ($user_id <= 1 || !$this->auth->acl_get('u_react'))
		{
			throw new \RuntimeException('You are not allowed to react to posts.');
		}

		if (!in_array($reaction, $this->allowed_reactions, true))
		{
			throw new \InvalidArgumentException('Unsupported reaction type.');
		}

		$this->assert_post_readable($post_id);

		// Keep replacement atomic and portable across supported DBAL drivers.
		$this->db->sql_transaction('begin');
		try
		{
			// Serialize reaction changes on this post before replacing the member's row.
			$this->db->sql_query('UPDATE ' . $this->posts_table . ' SET post_id = post_id WHERE post_id = ' . (int) $post_id);

			$sql = 'DELETE FROM ' . $this->reactions_table . '
				WHERE post_id = ' . (int) $post_id . '
					AND user_id = ' . $user_id;
			$this->db->sql_query($sql);

			$sql_ary = [
				'post_id' => $post_id,
				'user_id' => $user_id,
				'reaction' => $reaction,
				'reaction_time' => time(),
			];
			$sql = 'INSERT INTO ' . $this->reactions_table . ' ' .
				$this->db->sql_build_array('INSERT', $sql_ary);
			$this->db->sql_query($sql);
			$this->db->sql_transaction('commit');
		}
		catch (\Throwable $exception)
		{
			$this->db->sql_transaction('rollback');
			throw $exception;
		}
	}

	/**
	 * Remove the current member's reaction from a readable post.
	 */
	public function remove(int $post_id): void
	{
		$user_id = (int) $this->user->data['user_id'];
		if ($user_id <= 1 || !$this->auth->acl_get('u_react'))
		{
			throw new \RuntimeException('You are not allowed to remove reactions.');
		}

		$this->assert_post_readable($post_id);
		$sql = 'DELETE FROM ' . $this->reactions_table . '
			WHERE post_id = ' . (int) $post_id . '
				AND user_id = ' . $user_id;
		$this->db->sql_query($sql);
	}

	/**
	 * Return reaction totals keyed by reaction type.
	 *
	 * @return array<string, int>
	 */
	public function get_counts(int $post_id): array
	{
		$this->assert_post_readable($post_id);
		$counts = array_fill_keys($this->allowed_reactions, 0);
		$sql = 'SELECT reaction, COUNT(*) AS reaction_count
			FROM ' . $this->reactions_table . '
			WHERE post_id = ' . (int) $post_id . '
			GROUP BY reaction';
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			$counts[$row['reaction']] = (int) $row['reaction_count'];
		}
		$this->db->sql_freeresult($result);

		return $counts;
	}

	/**
	 * Return the current member's reaction, or null when they have not reacted.
	 */
	public function get_my_reaction(int $post_id): ?string
	{
		$this->assert_post_readable($post_id);
		$user_id = (int) $this->user->data['user_id'];
		if ($user_id <= 1)
		{
			return null;
		}

		$sql = 'SELECT reaction
			FROM ' . $this->reactions_table . '
			WHERE post_id = ' . (int) $post_id . ' AND user_id = ' . $user_id;
		$result = $this->db->sql_query($sql);
		$reaction = $this->db->sql_fetchfield('reaction', 0, $result);
		$this->db->sql_freeresult($result);
		return $reaction === false ? null : (string) $reaction;
	}

	/**
	 * Return the members who reacted to a post, grouped by reaction type.
	 *
	 * @return array<string, array<int, array{user_id: int, username: string, user_colour: string, reaction_time: int}>>
	 */
	public function get_reactions(int $post_id, int $limit = 100): array
	{
		$this->assert_post_readable($post_id);
		$limit = max(1, min(500, $limit));
		$sql = 'SELECT r.user_id, u.username, u.user_colour, r.reaction, r.reaction_time
			FROM ' . $this->reactions_table . ' r
			INNER JOIN ' . $this->users_table . ' u ON u.user_id = r.user_id
			WHERE r.post_id = ' . (int) $post_id . '
			ORDER BY r.reaction_time DESC';
		$result = $this->db->sql_query_limit($sql, $limit);
		$reactions = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			$type = (string) $row['reaction'];
			$reactions[$type][] = [
				'user_id' => (int) $row['user_id'],
				'username' => (string) $row['username'],
				'user_colour' => (string) $row['user_colour'],
				'reaction_time' => (int) $row['reaction_time'],
			];
		}
		$this->db->sql_freeresult($result);
		return $reactions;
	}

	/**
	 * Ensure the post exists and its forum is readable by the current member.
	 */
	protected function assert_post_readable(int $post_id): void
	{
		if ($post_id < 1)
		{
			throw new \InvalidArgumentException('Invalid post ID.');
		}

		$sql = 'SELECT t.forum_id
			FROM ' . $this->posts_table . ' p
			JOIN ' . $this->topics_table . ' t
				ON t.topic_id = p.topic_id
			WHERE p.post_id = ' . (int) $post_id;
		$result = $this->db->sql_query($sql);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		if (!$row || !$this->auth->acl_get('f_read', (int) $row['forum_id']))
		{
			throw new \RuntimeException('Post not found or not readable.');
		}
	}
}
