<?php
/**
 *
 * This file is part of the phpBB Forum Software package.
 *
 * @copyright (c) phpBB Limited <https://www.phpbb.com>
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace phpbb\advanced_poll;

use phpbb\auth\auth;
use phpbb\db\driver\driver_interface;
use phpbb\user;

/**
 * Manages enhanced single-question polls attached to existing topics.
 *
 * Core topic/forum ACL remains authoritative. Voter identities are only
 * returned when the poll creator selected public voter visibility.
 */
class manager
{
	protected $db;
	protected $auth;
	protected $user;
	protected $topics_table;
	protected $forums_table;
	protected $polls_table;
	protected $options_table;
	protected $votes_table;
	protected $users_table;

	public function __construct(driver_interface $db, auth $auth, user $user, string $table_prefix)
	{
		$this->db = $db;
		$this->auth = $auth;
		$this->user = $user;
		$this->topics_table = $table_prefix . 'topics';
		$this->forums_table = $table_prefix . 'forums';
		$this->polls_table = $table_prefix . 'advanced_polls';
		$this->options_table = $table_prefix . 'advanced_poll_options';
		$this->votes_table = $table_prefix . 'advanced_poll_votes';
		$this->users_table = $table_prefix . 'users';
	}

	/**
	 * Create a poll for an existing readable topic.
	 *
	 * @param string[] $options
	 * @return int New poll ID
	 */
	public function create(int $topic_id, string $title, array $options, int $max_choices = 1, int $closes_at = 0, bool $public_voters = false, bool $allow_vote_change = false): int
	{
		$user_id = (int) $this->user->data['user_id'];
		if ($user_id <= 1 || !$this->auth->acl_get('u_create_advanced_poll'))
		{
			throw new \RuntimeException('You are not allowed to create polls.');
		}
		$forum_id = $this->assert_topic_open($topic_id);
		if (!$this->auth->acl_get('f_poll', $forum_id) || !$this->auth->acl_get('f_post', $forum_id))
		{
			throw new \RuntimeException('You are not allowed to create a poll in this forum.');
		}

		$title = trim($title);
		if ($title === '' || mb_strlen($title, 'UTF-8') > 255)
		{
			throw new \InvalidArgumentException('Poll title must contain 1–255 characters.');
		}
		$clean_options = [];
		foreach ($options as $option)
		{
			if (!is_string($option))
			{
				continue;
			}
			$option = trim($option);
			if ($option !== '')
			{
				if (mb_strlen($option, 'UTF-8') > 255)
				{
					throw new \InvalidArgumentException('Each poll option must contain no more than 255 characters.');
				}
				$clean_options[$option] = $option;
			}
		}
		$clean_options = array_values($clean_options);
		if (count($clean_options) < 2 || count($clean_options) > 20)
		{
			throw new \InvalidArgumentException('A poll requires between 2 and 20 distinct options.');
		}
		$max_choices = max(1, min(count($clean_options), $max_choices));
		if ($closes_at !== 0 && $closes_at <= time())
		{
			throw new \InvalidArgumentException('Poll closing time must be in the future.');
		}

		$this->db->sql_transaction('begin');
		try
		{
			// The unique topic key remains the final safeguard against concurrent creates.
			$sql = 'SELECT poll_id FROM ' . $this->polls_table . ' WHERE topic_id = ' . (int) $topic_id;
			$result = $this->db->sql_query($sql);
			$existing_poll = $this->db->sql_fetchrow($result);
			$this->db->sql_freeresult($result);
			if ($existing_poll)
			{
				throw new \RuntimeException('This topic already has a poll.');
			}

			$poll_data = [
				'topic_id' => $topic_id,
				'creator_id' => $user_id,
				'poll_title' => $title,
				'max_choices' => $max_choices,
				'voter_visibility' => $public_voters ? 'public' : 'hidden',
				'allow_vote_change' => $allow_vote_change ? 1 : 0,
				'closes_at' => $closes_at,
				'created_at' => time(),
			];
			$this->db->sql_query('INSERT INTO ' . $this->polls_table . ' ' . $this->db->sql_build_array('INSERT', $poll_data));
			$poll_id = (int) $this->db->sql_nextid();
			foreach ($clean_options as $order => $option)
			{
				$data = ['poll_id' => $poll_id, 'option_text' => $option, 'display_order' => $order];
				$this->db->sql_query('INSERT INTO ' . $this->options_table . ' ' . $this->db->sql_build_array('INSERT', $data));
			}
			$this->db->sql_transaction('commit');
			return $poll_id;
		}
		catch (\Throwable $exception)
		{
			$this->db->sql_transaction('rollback');
			throw $exception;
		}
	}

	/**
	 * Cast or replace a member's selections.
	 *
	 * @param int[] $option_ids
	 */
	public function vote(int $poll_id, array $option_ids): void
	{
		$user_id = (int) $this->user->data['user_id'];
		if ($user_id <= 1)
		{
			throw new \RuntimeException('You must be logged in to vote.');
		}
		$poll = $this->get_poll($poll_id);
		$forum_id = $this->assert_topic_open((int) $poll['topic_id']);
		if (!$this->auth->acl_get('f_vote', $forum_id))
		{
			throw new \RuntimeException('You are not allowed to vote in this forum.');
		}
		if ((int) $poll['closes_at'] !== 0 && (int) $poll['closes_at'] <= time())
		{
			throw new \RuntimeException('This poll is closed.');
		}
		$option_ids = array_values(array_unique(array_filter(array_map('intval', $option_ids), static function ($id) { return $id > 0; })));
		if (!$option_ids || count($option_ids) > (int) $poll['max_choices'])
		{
			throw new \InvalidArgumentException('Select between one and the permitted maximum number of options.');
		}

		$valid_ids = [];
		$sql = 'SELECT option_id FROM ' . $this->options_table . '
			WHERE poll_id = ' . (int) $poll_id . '
				AND ' . $this->db->sql_in_set('option_id', $option_ids);
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			$valid_ids[] = (int) $row['option_id'];
		}
		$this->db->sql_freeresult($result);
		if (count($valid_ids) !== count($option_ids))
		{
			throw new \InvalidArgumentException('One or more selected options do not belong to this poll.');
		}

		$this->db->sql_transaction('begin');
		try
		{
			// Serialize ballot updates on this poll row before checking prior votes.
			// The no-op update acquires a write lock on supported database engines.
			$this->db->sql_query('UPDATE ' . $this->polls_table . ' SET poll_id = poll_id WHERE poll_id = ' . (int) $poll_id);

			$sql = 'SELECT COUNT(*) AS vote_count FROM ' . $this->votes_table . '
				WHERE poll_id = ' . (int) $poll_id . ' AND user_id = ' . $user_id;
			$result = $this->db->sql_query($sql);
			$existing = (int) $this->db->sql_fetchfield('vote_count', 0, $result);
			$this->db->sql_freeresult($result);
			if ($existing && !(bool) $poll['allow_vote_change'])
			{
				throw new \RuntimeException('You have already voted and vote changes are disabled.');
			}

			$this->db->sql_query('DELETE FROM ' . $this->votes_table . ' WHERE poll_id = ' . (int) $poll_id . ' AND user_id = ' . $user_id);
			foreach ($valid_ids as $option_id)
			{
				$data = ['poll_id' => $poll_id, 'option_id' => $option_id, 'user_id' => $user_id, 'voted_at' => time()];
				$this->db->sql_query('INSERT INTO ' . $this->votes_table . ' ' . $this->db->sql_build_array('INSERT', $data));
			}
			$this->db->sql_transaction('commit');
		}
		catch (\Throwable $exception)
		{
			$this->db->sql_transaction('rollback');
			throw $exception;
		}
	}

	/**
	 * Get poll options, counts and the current member's selections.
	 *
	 * @return array<string, mixed>
	 */
	public function get_results(int $poll_id): array
	{
		$poll = $this->get_poll($poll_id);
		$this->assert_topic_readable((int) $poll['topic_id']);
		$poll['options'] = [];
		$sql = 'SELECT o.option_id, o.option_text, COUNT(v.user_id) AS vote_count
			FROM ' . $this->options_table . ' o
			LEFT JOIN ' . $this->votes_table . ' v ON v.option_id = o.option_id AND v.poll_id = o.poll_id
			WHERE o.poll_id = ' . (int) $poll_id . '
			GROUP BY o.option_id, o.option_text, o.display_order
			ORDER BY o.display_order ASC';
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			$poll['options'][] = [
				'option_id' => (int) $row['option_id'],
				'option_text' => $row['option_text'],
				'vote_count' => (int) $row['vote_count'],
			];
		}
		$this->db->sql_freeresult($result);
		$poll['my_votes'] = [];
		$user_id = (int) $this->user->data['user_id'];
		if ($user_id > 1)
		{
			$sql = 'SELECT option_id FROM ' . $this->votes_table . ' WHERE poll_id = ' . (int) $poll_id . ' AND user_id = ' . $user_id;
			$result = $this->db->sql_query($sql);
			while ($row = $this->db->sql_fetchrow($result))
			{
				$poll['my_votes'][] = (int) $row['option_id'];
			}
			$this->db->sql_freeresult($result);
		}
		$sql = 'SELECT COUNT(DISTINCT user_id) AS total_votes
			FROM ' . $this->votes_table . '
			WHERE poll_id = ' . (int) $poll_id;
		$result = $this->db->sql_query($sql);
		$poll['total_votes'] = (int) $this->db->sql_fetchfield('total_votes', 0, $result);
		$this->db->sql_freeresult($result);
		return $poll;
	}

	/**
	 * Return public voter IDs only when explicitly enabled by the poll creator.
	 *
	 * @return int[]
	 */
	public function get_public_voters(int $poll_id, int $option_id): array
	{
		$poll = $this->get_poll($poll_id);
		$this->assert_topic_readable((int) $poll['topic_id']);
		if ($poll['voter_visibility'] !== 'public')
		{
			throw new \RuntimeException('Voter identities are hidden for this poll.');
		}
		if ($option_id < 1)
		{
			throw new \InvalidArgumentException('Invalid poll option ID.');
		}
		$sql = 'SELECT option_id FROM ' . $this->options_table . '
			WHERE poll_id = ' . (int) $poll_id . ' AND option_id = ' . (int) $option_id;
		$result = $this->db->sql_query($sql);
		$option_exists = (bool) $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		if (!$option_exists)
		{
			throw new \InvalidArgumentException('The selected option does not belong to this poll.');
		}
		$sql = 'SELECT user_id FROM ' . $this->votes_table . '
			WHERE poll_id = ' . (int) $poll_id . ' AND option_id = ' . (int) $option_id;
		$result = $this->db->sql_query($sql);
		$user_ids = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			$user_ids[] = (int) $row['user_id'];
		}
		$this->db->sql_freeresult($result);
		return $user_ids;
	}


	/**
	 * Return public voter display details when voter visibility is enabled.
	 *
	 * @return array<int, array{user_id: int, username: string, user_colour: string}>
	 */
	public function get_public_voter_details(int $poll_id, int $option_id): array
	{
		$poll = $this->get_poll($poll_id);
		$this->assert_topic_readable((int) $poll['topic_id']);
		if ($poll['voter_visibility'] !== 'public')
		{
			throw new \RuntimeException('Voter identities are hidden for this poll.');
		}
		if ($option_id < 1)
		{
			throw new \InvalidArgumentException('Invalid poll option ID.');
		}

		$sql = 'SELECT option_id FROM ' . $this->options_table . '
			WHERE poll_id = ' . (int) $poll_id . ' AND option_id = ' . (int) $option_id;
		$result = $this->db->sql_query($sql);
		$option_exists = (bool) $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		if (!$option_exists)
		{
			throw new \InvalidArgumentException('The selected option does not belong to this poll.');
		}

		$sql = 'SELECT u.user_id, u.username, u.user_colour
			FROM ' . $this->users_table . ' u
			INNER JOIN ' . $this->votes_table . ' v ON v.user_id = u.user_id
			WHERE v.poll_id = ' . (int) $poll_id . ' AND v.option_id = ' . (int) $option_id . '
			ORDER BY u.username_clean ASC';
		$result = $this->db->sql_query($sql);
		$voters = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			$voters[] = [
				'user_id' => (int) $row['user_id'],
				'username' => (string) $row['username'],
				'user_colour' => (string) $row['user_colour'],
			];
		}
		$this->db->sql_freeresult($result);
		return $voters;
	}

	/**
	 * Retrieve the enhanced poll attached to a topic, including live results.
	 *
	 * @return array<string, mixed>|null
	 */
	public function get_for_topic(int $topic_id): ?array
	{
		$this->assert_topic_readable($topic_id);
		$sql = 'SELECT poll_id FROM ' . $this->polls_table . ' WHERE topic_id = ' . (int) $topic_id;
		$result = $this->db->sql_query($sql);
		$poll_id = (int) $this->db->sql_fetchfield('poll_id', 0, $result);
		$this->db->sql_freeresult($result);

		return $poll_id > 0 ? $this->get_results($poll_id) : null;
	}

	/**
	 * Return public voter details grouped by option in a single query.
	 *
	 * @return array<int, array<int, array{user_id: int, username: string, user_colour: string}>>
	 */
	public function get_public_voters_by_option(int $poll_id): array
	{
		$poll = $this->get_poll($poll_id);
		$this->assert_topic_readable((int) $poll['topic_id']);
		if ($poll['voter_visibility'] !== 'public')
		{
			throw new \RuntimeException('Voter identities are hidden for this poll.');
		}

		$sql = 'SELECT v.option_id, u.user_id, u.username, u.user_colour
			FROM ' . $this->votes_table . ' v
			INNER JOIN ' . $this->users_table . ' u ON u.user_id = v.user_id
			WHERE v.poll_id = ' . (int) $poll_id . '
			ORDER BY v.option_id ASC, u.username_clean ASC';
		$result = $this->db->sql_query($sql);
		$voters = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			$option_id = (int) $row['option_id'];
			$voters[$option_id][] = [
				'user_id' => (int) $row['user_id'],
				'username' => (string) $row['username'],
				'user_colour' => (string) $row['user_colour'],
			];
		}
		$this->db->sql_freeresult($result);
		return $voters;
	}

	protected function get_poll(int $poll_id): array
	{
		if ($poll_id < 1)
		{
			throw new \InvalidArgumentException('Invalid poll ID.');
		}
		$sql = 'SELECT * FROM ' . $this->polls_table . ' WHERE poll_id = ' . (int) $poll_id;
		$result = $this->db->sql_query($sql);
		$poll = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		if (!$poll)
		{
			throw new \RuntimeException('Poll not found.');
		}
		return $poll;
	}

	/**
	 * Ensure a topic is readable and remains open for poll creation or voting.
	 */
	protected function assert_topic_open(int $topic_id): int
	{
		$sql = 'SELECT t.forum_id, t.topic_status, f.forum_status
			FROM ' . $this->topics_table . ' t
			INNER JOIN ' . $this->forums_table . ' f ON f.forum_id = t.forum_id
			WHERE t.topic_id = ' . (int) $topic_id;
		$result = $this->db->sql_query($sql);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		if (!$row || !$this->auth->acl_get('f_read', (int) $row['forum_id']))
		{
			throw new \\RuntimeException('Topic not found or not readable.');
		}
		if ((int) $row['topic_status'] === ITEM_LOCKED || (int) $row['forum_status'] === ITEM_LOCKED)
		{
			throw new \\RuntimeException('Polls cannot be created or changed in a locked topic or forum.');
		}
		return (int) $row['forum_id'];
	}

	protected function assert_topic_readable(int $topic_id): int
	{
		$sql = 'SELECT forum_id FROM ' . $this->topics_table . ' WHERE topic_id = ' . (int) $topic_id;
		$result = $this->db->sql_query($sql);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		if (!$row || !$this->auth->acl_get('f_read', (int) $row['forum_id']))
		{
			throw new \RuntimeException('Topic not found or not readable.');
		}
		return (int) $row['forum_id'];
	}
}
