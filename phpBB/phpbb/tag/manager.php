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

namespace phpbb\tag;

use phpbb\auth\auth;
use phpbb\db\driver\driver_interface;
use phpbb\user;

/**
 * Manages normalized tags attached to readable topics.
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
	protected $topics_table;

	/** @var string */
	protected $tags_table;

	public function __construct(driver_interface $db, auth $auth, user $user, string $table_prefix)
	{
		$this->db = $db;
		$this->auth = $auth;
		$this->user = $user;
		$this->topics_table = $table_prefix . 'topics';
		$this->tags_table = $table_prefix . 'topic_tags';
	}

	/**
	 * Replace a topic's tags. Empty input clears all tags.
	 *
	 * @param int $topic_id
	 * @param string[] $tags
	 */
	public function set_tags(int $topic_id, array $tags): void
	{
		$user_id = (int) $this->user->data['user_id'];
		if ($user_id <= 1 || !$this->auth->acl_get('u_tag_topics'))
		{
			throw new \RuntimeException('You are not allowed to tag topics.');
		}
		$forum_id = $this->assert_topic_readable($topic_id);
		if (!$this->auth->acl_get('f_post', $forum_id))
		{
			throw new \RuntimeException('You are not allowed to change tags in this forum.');
		}

		$normalized = [];
		foreach ($tags as $tag)
		{
			if (!is_string($tag))
			{
				continue;
			}
			$tag = trim($tag);
			$tag = preg_replace('/[^\\pL\\pN_-]+/u', '-', $tag);
			$tag = trim((string) $tag, '-_');
			if ($tag !== '')
			{
				$tag = mb_substr(mb_strtolower($tag, 'UTF-8'), 0, 60, 'UTF-8');
				$normalized[$tag] = $tag;
			}
		}
		if (count($normalized) > 10)
		{
			throw new \InvalidArgumentException('A topic may have no more than 10 tags.');
		}

		$this->db->sql_transaction('begin');
		try
		{
			$this->db->sql_query('DELETE FROM ' . $this->tags_table . ' WHERE topic_id = ' . (int) $topic_id);
			foreach ($normalized as $tag)
			{
				$sql_ary = [
					'topic_id' => $topic_id,
					'tag' => $tag,
					'user_id' => $user_id,
					'tag_time' => time(),
				];
				$this->db->sql_query('INSERT INTO ' . $this->tags_table . ' ' . $this->db->sql_build_array('INSERT', $sql_ary));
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
	 * Return tags for a readable topic.
	 *
	 * @return string[]
	 */
	public function get_tags(int $topic_id): array
	{
		$this->assert_topic_readable($topic_id);
		$tags = [];
		$sql = 'SELECT tag FROM ' . $this->tags_table . '
			WHERE topic_id = ' . (int) $topic_id . '
			ORDER BY tag ASC';
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			$tags[] = $row['tag'];
		}
		$this->db->sql_freeresult($result);
		return $tags;
	}

	/**
	 * Return topics using a tag, limited to forums the member can read.
	 *
	 * @return int[]
	 */
	public function find_topics(string $tag, int $limit = 25): array
	{
		$tag = mb_substr(mb_strtolower(trim($tag), 'UTF-8'), 0, 60, 'UTF-8');
		if ($tag === '')
		{
			return [];
		}
		$limit = max(1, min(100, $limit));
		$sql = 'SELECT tt.topic_id, t.forum_id
			FROM ' . $this->tags_table . ' tt
			JOIN ' . $this->topics_table . ' t ON t.topic_id = tt.topic_id
			WHERE tt.tag = \' ' . $this->db->sql_escape($tag) . ' \'
			ORDER BY tt.tag_time DESC';
		$result = $this->db->sql_query_limit($sql, $limit * 5);
		$topic_ids = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			if ($this->auth->acl_get('f_read', (int) $row['forum_id']))
			{
				$topic_ids[] = (int) $row['topic_id'];
				if (count($topic_ids) >= $limit)
				{
					break;
				}
			}
		}
		$this->db->sql_freeresult($result);
		return $topic_ids;
	}

	protected function assert_topic_readable(int $topic_id): int
	{
		if ($topic_id < 1)
		{
			throw new \InvalidArgumentException('Invalid topic ID.');
		}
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
