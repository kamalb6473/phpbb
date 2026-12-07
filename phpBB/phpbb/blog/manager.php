<?php
/**
 *
 * This file is part of the phpBB Forum Software package.
 *
 * @copyright (c) phpBB Limited <https://www.phpbb.com>
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace phpbb\blog;

use phpbb\auth\auth;
use phpbb\db\driver\driver_interface;
use phpbb\user;

/**
 * Member blog entries and comments with owner and visibility enforcement.
 */
class manager
{
	protected $db;
	protected $auth;
	protected $user;
	protected $entries_table;
	protected $comments_table;
	protected $users_table;

	public function __construct(driver_interface $db, auth $auth, user $user, string $prefix)
	{
		$this->db = $db;
		$this->auth = $auth;
		$this->user = $user;
		$this->entries_table = $prefix . 'blog_entries';
		$this->comments_table = $prefix . 'blog_comments';
		$this->users_table = $prefix . 'users';
	}

	public function save(int $entry_id, string $title, string $body, string $visibility = 'private', bool $publish = false): int
	{
		$user_id = (int) $this->user->data['user_id'];
		$title = trim($title);
		$body = trim($body);
		if ($user_id <= 1 || !$this->auth->acl_get('u_blog'))
		{
			throw new \RuntimeException('You are not allowed to publish blog entries.');
		}
		if ($title === '' || mb_strlen($title, 'UTF-8') > 255 || $body === '' || mb_strlen($body, 'UTF-8') > 50000 ||
			!in_array($visibility, ['public', 'members', 'private'], true))
		{
			throw new \InvalidArgumentException('Invalid blog entry.');
		}
		$now = time();
		$data = [
			'title' => $title,
			'body' => $body,
			'visibility' => $visibility,
			'entry_status' => $publish ? 'published' : 'draft',
			'updated_at' => $now,
		];
		if ($entry_id > 0)
		{
			$sql = 'SELECT user_id FROM ' . $this->entries_table . ' WHERE entry_id = ' . (int) $entry_id;
			$result = $this->db->sql_query($sql);
			$row = $this->db->sql_fetchrow($result);
			$this->db->sql_freeresult($result);
			if (!$row || (int) $row['user_id'] !== $user_id)
			{
				throw new \RuntimeException('Blog entry not found or not owned by you.');
			}
			$this->db->sql_query('UPDATE ' . $this->entries_table . ' SET ' . $this->db->sql_build_array('UPDATE', $data) . ' WHERE entry_id = ' . (int) $entry_id);
			return $entry_id;
		}
		$data['user_id'] = $user_id;
		$data['created_at'] = $now;
		$this->db->sql_query('INSERT INTO ' . $this->entries_table . ' ' . $this->db->sql_build_array('INSERT', $data));
		return (int) $this->db->sql_nextid();
	}

	/**
	 * Return entries visible to the current viewer, newest first.
	 *
	 * Published public entries are visible to everyone; member entries require
	 * a registered viewer. Owners can also see their own drafts and private
	 * entries. An optional author filter is applied without weakening visibility.
	 *
	 * @param int $author_id Optional author filter
	 * @param int $limit Maximum number of entries (1-50)
	 * @param int $start Zero-based offset
	 * @return array
	 */
	public function get_entries(int $author_id = 0, int $limit = 20, int $start = 0): array
	{
		$viewer = (int) $this->user->data['user_id'];
		$limit = max(1, min(50, $limit));
		$start = max(0, $start);

		$where = "(entry_status = 'published' AND (visibility = 'public'";
		if ($viewer > 1)
		{
			$where .= " OR visibility = 'members'";
		}
		$where .= '))';
		if ($viewer > 1)
		{
			$where = '(' . $where . ' OR user_id = ' . $viewer . ')';
		}

		if ($author_id > 0)
		{
			$where .= ' AND user_id = ' . (int) $author_id;
		}

		$sql = 'SELECT e.*, u.username, u.user_colour
			FROM ' . $this->entries_table . ' e
			LEFT JOIN ' . $this->users_table . ' u
				ON u.user_id = e.user_id
			WHERE ' . str_replace(['entry_status', 'visibility', 'user_id'], ['e.entry_status', 'e.visibility', 'e.user_id'], $where) . '
			ORDER BY e.updated_at DESC, e.entry_id DESC';
		$result = $this->db->sql_query_limit($sql, $limit, $start);
		$entries = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			$entries[] = $row;
		}
		$this->db->sql_freeresult($result);

		return $entries;
	}


	/**
	 * Public-only published entries for syndication feeds.
	 *
	 * This deliberately does not reuse get_entries(), which can include
	 * member-only entries and an owner's private drafts for authenticated users.
	 */
	public function get_public_entries(int $limit = 20): array
	{
		$limit = max(1, min(50, $limit));
		$sql = "SELECT e.*, u.username, u.user_colour
			FROM " . $this->entries_table . " e
			LEFT JOIN " . $this->users_table . " u ON u.user_id = e.user_id
			WHERE e.entry_status = 'published'
				AND e.visibility = 'public'
			ORDER BY e.updated_at DESC, e.entry_id DESC";
		$result = $this->db->sql_query_limit($sql, $limit);
		$entries = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			$entries[] = $row;
		}
		$this->db->sql_freeresult($result);
		return $entries;
	}


	public function get_entry(int $entry_id): ?array
	{
		$sql = 'SELECT e.*, u.username, u.user_colour FROM ' . $this->entries_table . ' e
			LEFT JOIN ' . $this->users_table . ' u ON u.user_id = e.user_id
			WHERE e.entry_id = ' . (int) $entry_id;
		$result = $this->db->sql_query($sql);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		if (!$row)
		{
			return null;
		}
		$viewer = (int) $this->user->data['user_id'];
		$owner = (int) $row['user_id'] === $viewer;
		if (!$owner && ($row['entry_status'] !== 'published' || ($row['visibility'] === 'private') ||
			($row['visibility'] === 'members' && $viewer <= 1)))
		{
			return null;
		}
		return $row;
	}


	/**
	 * Fetch visible comments for a readable entry. The entry owner can also
	 * inspect hidden comments while moderating their own blog.
	 */
	public function get_comments(int $entry_id, int $limit = 50): array
	{
		$entry = $this->get_entry($entry_id);
		if (!$entry)
		{
			return [];
		}
		$owner = (int) $entry['user_id'] === (int) $this->user->data['user_id'];
		$limit = max(1, min(100, $limit));
		$where = 'c.entry_id = ' . (int) $entry_id;
		if (!$owner)
		{
			$where .= " AND c.comment_status = 'visible'";
		}
		$sql = 'SELECT c.*, u.username, u.user_colour
			FROM ' . $this->comments_table . ' c
			LEFT JOIN ' . $this->users_table . ' u ON u.user_id = c.user_id
			WHERE ' . $where . '
			ORDER BY c.created_at ASC, c.comment_id ASC';
		$result = $this->db->sql_query_limit($sql, $limit);
		$comments = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			$comments[] = $row;
		}
		$this->db->sql_freeresult($result);
		return $comments;
	}

	/**
	 * Blog owners can hide or restore comments on their own entries.
	 */
	public function moderate_comment(int $entry_id, int $comment_id, string $status): void
	{
		$entry = $this->get_entry($entry_id);
		if (!$entry || (int) $entry['user_id'] !== (int) $this->user->data['user_id'] ||
			!in_array($status, ['visible', 'hidden'], true))
		{
			throw new \RuntimeException('You cannot moderate this blog comment.');
		}
		$sql = 'UPDATE ' . $this->comments_table . "
			SET comment_status = '" . $this->db->sql_escape($status) . "'
			WHERE comment_id = " . (int) $comment_id . '
				AND entry_id = ' . (int) $entry_id;
		$this->db->sql_query($sql);
	}


	public function add_comment(int $entry_id, string $body): int
	{
		$user_id = (int) $this->user->data['user_id'];
		if ($user_id <= 1 || !$this->auth->acl_get('u_blog') || !$this->get_entry($entry_id))
		{
			throw new \RuntimeException('You cannot comment on this blog entry.');
		}
		$body = trim($body);
		if ($body === '' || mb_strlen($body, 'UTF-8') > 5000)
		{
			throw new \InvalidArgumentException('Invalid blog comment.');
		}
		$data = ['entry_id' => $entry_id, 'user_id' => $user_id, 'body' => $body, 'comment_status' => 'visible', 'created_at' => time()];
		$this->db->sql_query('INSERT INTO ' . $this->comments_table . ' ' . $this->db->sql_build_array('INSERT', $data));
		return (int) $this->db->sql_nextid();
	}
}
