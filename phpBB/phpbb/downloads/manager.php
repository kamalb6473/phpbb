<?php
/**
 *
 * This file is part of the phpBB Forum Software package.
 *
 * @copyright (c) phpBB Limited <https://www.phpbb.com>
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace phpbb\downloads;

use phpbb\auth\auth;
use phpbb\db\driver\driver_interface;
use phpbb\user;

/**
 * Download catalogue metadata referencing existing phpBB attachments.
 */
class manager
{
	protected $db;
	protected $auth;
	protected $user;
	protected $items_table;
	protected $categories_table;
	protected $attachments_table;

	public function __construct(driver_interface $db, auth $auth, user $user, string $prefix)
	{
		$this->db = $db;
		$this->auth = $auth;
		$this->user = $user;
		$this->items_table = $prefix . 'download_items';
		$this->categories_table = $prefix . 'download_categories';
		$this->attachments_table = $prefix . 'attachments';
	}

	public function create_category(string $title, string $description = '', int $parent_id = 0): int
	{
		if (!$this->auth->acl_get('a_'))
		{
			throw new \RuntimeException('Only administrators may manage download categories.');
		}
		$title = trim($title);
		if ($title === '' || mb_strlen($title, 'UTF-8') > 255 || mb_strlen($description, 'UTF-8') > 5000 || $parent_id < 0)
		{
			throw new \InvalidArgumentException('Invalid download category.');
		}
		$data = ['parent_id' => $parent_id, 'title' => $title, 'description' => trim($description), 'display_order' => 0];
		$this->db->sql_query('INSERT INTO ' . $this->categories_table . ' ' . $this->db->sql_build_array('INSERT', $data));
		return (int) $this->db->sql_nextid();
	}

	public function submit(int $category_id, int $attachment_id, string $title, string $description = ''): int
	{
		$user_id = (int) $this->user->data['user_id'];
		$title = trim($title);
		if ($user_id <= 1 || !$this->auth->acl_get('u_download'))
		{
			throw new \RuntimeException('You are not allowed to submit downloads.');
		}
		if ($category_id < 1 || $attachment_id < 1 || $title === '' || mb_strlen($title, 'UTF-8') > 255 || mb_strlen($description, 'UTF-8') > 10000)
		{
			throw new \InvalidArgumentException('Invalid download submission.');
		}
		$sql = 'SELECT category_id FROM ' . $this->categories_table . ' WHERE category_id = ' . (int) $category_id;
		$result = $this->db->sql_query($sql);
		$category = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		if (!$category)
		{
			throw new \InvalidArgumentException('Download category does not exist.');
		}
		$sql = 'SELECT attach_id FROM ' . $this->attachments_table . ' WHERE attach_id = ' . (int) $attachment_id . ' AND poster_id = ' . $user_id;
		$result = $this->db->sql_query($sql);
		$attachment = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		if (!$attachment)
		{
			throw new \\RuntimeException('The download attachment must belong to the submitting member.');
		}
		$data = ['category_id' => $category_id, 'user_id' => $user_id, 'attachment_id' => $attachment_id, 'title' => $title, 'description' => trim($description), 'item_status' => 'pending', 'created_at' => time(), 'download_count' => 0];
		$this->db->sql_query('INSERT INTO ' . $this->items_table . ' ' . $this->db->sql_build_array('INSERT', $data));
		return (int) $this->db->sql_nextid();
	}

	public function approve(int $download_id): void
	{
		if (!$this->auth->acl_get('a_') || $download_id < 1)
		{
			throw new \RuntimeException('Only administrators may approve downloads.');
		}
		$this->db->sql_query("UPDATE " . $this->items_table . " SET item_status = 'approved' WHERE download_id = " . (int) $download_id);
	}

	public function list_approved(int $category_id = 0, int $limit = 25): array
	{
		$limit = max(1, min(100, $limit));
		$where = "item_status = 'approved'";
		if ($category_id > 0)
		{
			$where .= ' AND category_id = ' . (int) $category_id;
		}
		$sql = 'SELECT download_id, category_id, user_id, attachment_id, title, description, created_at, download_count FROM ' . $this->items_table . '
			WHERE ' . $where . ' ORDER BY created_at DESC';
		$result = $this->db->sql_query_limit($sql, $limit);
		$items = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			$items[] = $row;
		}
		$this->db->sql_freeresult($result);
		return $items;
	}
}
