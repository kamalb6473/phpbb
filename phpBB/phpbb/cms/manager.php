<?php
/**
 *
 * This file is part of the phpBB Forum Software package.
 *
 * @copyright (c) phpBB Limited <https://www.phpbb.com>
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace phpbb\cms;

use phpbb\auth\auth;
use phpbb\db\driver\driver_interface;
use phpbb\user;

/**
 * Administrator-managed pages with immutable revision history.
 */
class manager
{
	protected $db;
	protected $auth;
	protected $user;
	protected $pages_table;
	protected $revisions_table;

	public function __construct(driver_interface $db, auth $auth, user $user, string $prefix)
	{
		$this->db = $db;
		$this->auth = $auth;
		$this->user = $user;
		$this->pages_table = $prefix . 'cms_pages';
		$this->revisions_table = $prefix . 'cms_revisions';
	}

	public function save(int $page_id, string $slug, string $title, string $content, bool $publish = false): int
	{
		$author_id = (int) $this->user->data['user_id'];
		$slug = strtolower(trim($slug));
		$title = trim($title);
		if (!$this->auth->acl_get('a_') || $author_id <= 1)
		{
			throw new \RuntimeException('Only administrators may manage CMS pages.');
		}
		if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) || strlen($slug) > 100 ||
			$title === '' || mb_strlen($title, 'UTF-8') > 255 || trim($content) === '' || mb_strlen($content, 'UTF-8') > 100000)
		{
			throw new \InvalidArgumentException('Invalid CMS page content or slug.');
		}
		$this->db->sql_transaction('begin');
		try
		{
			if ($page_id > 0)
			{
				$sql = 'SELECT page_id FROM ' . $this->pages_table . ' WHERE page_id = ' . (int) $page_id;
				$result = $this->db->sql_query($sql);
				$existing = $this->db->sql_fetchrow($result);
				$this->db->sql_freeresult($result);
				if (!$existing)
				{
					throw new \InvalidArgumentException('CMS page does not exist.');
				}
				$data = ['slug' => $slug, 'title' => $title, 'content' => $content, 'page_status' => $publish ? 'published' : 'draft', 'updated_at' => time()];
				$this->db->sql_query('UPDATE ' . $this->pages_table . ' SET ' . $this->db->sql_build_array('UPDATE', $data) . ' WHERE page_id = ' . (int) $page_id);
			}
			else
			{
				$data = ['slug' => $slug, 'title' => $title, 'content' => $content, 'page_status' => $publish ? 'published' : 'draft', 'author_id' => $author_id, 'created_at' => time(), 'updated_at' => time()];
				$this->db->sql_query('INSERT INTO ' . $this->pages_table . ' ' . $this->db->sql_build_array('INSERT', $data));
				$page_id = (int) $this->db->sql_nextid();
			}
			$revision = ['page_id' => $page_id, 'author_id' => $author_id, 'title' => $title, 'content' => $content, 'created_at' => time()];
			$this->db->sql_query('INSERT INTO ' . $this->revisions_table . ' ' . $this->db->sql_build_array('INSERT', $revision));
			$this->db->sql_transaction('commit');
		}
		catch (\Throwable $exception)
		{
			$this->db->sql_transaction('rollback');
			throw $exception;
		}
		return $page_id;
	}

	public function get_by_slug(string $slug): ?array
	{
		$slug = strtolower(trim($slug));
		$sql = 'SELECT page_id, slug, title, content, author_id, updated_at FROM ' . $this->pages_table . "
			WHERE slug = '" . $this->db->sql_escape($slug) . "' AND page_status = 'published'";
		$result = $this->db->sql_query($sql);
		$page = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		return $page ?: null;
	}
}
