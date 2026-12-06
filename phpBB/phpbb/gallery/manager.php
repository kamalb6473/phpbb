<?php
/**
 *
 * This file is part of the phpBB Forum Software package.
 *
 * @copyright (c) phpBB Limited <https://www.phpbb.com>
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace phpbb\gallery;

use phpbb\auth\auth;
use phpbb\db\driver\driver_interface;
use phpbb\user;

/**
 * Gallery albums and media references to phpBB-managed attachments.
 */
class manager
{
	protected $db;
	protected $auth;
	protected $user;
	protected $albums_table;
	protected $media_table;
	protected $attachments_table;

	public function __construct(driver_interface $db, auth $auth, user $user, string $prefix)
	{
		$this->db = $db;
		$this->auth = $auth;
		$this->user = $user;
		$this->albums_table = $prefix . 'gallery_albums';
		$this->media_table = $prefix . 'gallery_media';
		$this->attachments_table = $prefix . 'attachments';
	}

	public function create_album(string $title, string $description = '', string $visibility = 'private'): int
	{
		$user_id = (int) $this->user->data['user_id'];
		$title = trim($title);
		if ($user_id <= 1 || !$this->auth->acl_get('u_gallery'))
		{
			throw new \RuntimeException('You are not allowed to create albums.');
		}
		if ($title === '' || mb_strlen($title, 'UTF-8') > 255 || mb_strlen($description, 'UTF-8') > 5000 ||
			!in_array($visibility, ['public', 'members', 'private'], true))
		{
			throw new \InvalidArgumentException('Invalid gallery album.');
		}
		$data = ['user_id' => $user_id, 'title' => $title, 'description' => trim($description), 'visibility' => $visibility, 'created_at' => time()];
		$this->db->sql_query('INSERT INTO ' . $this->albums_table . ' ' . $this->db->sql_build_array('INSERT', $data));
		return (int) $this->db->sql_nextid();
	}

	public function add_attachment(int $album_id, int $attachment_id, string $caption = ''): int
	{
		$user_id = (int) $this->user->data['user_id'];
		if ($user_id <= 1 || !$this->auth->acl_get('u_gallery') || $attachment_id < 1)
		{
			throw new \RuntimeException('You are not allowed to add gallery media.');
		}
		$sql = 'SELECT user_id FROM ' . $this->albums_table . ' WHERE album_id = ' . (int) $album_id;
		$result = $this->db->sql_query($sql);
		$album = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		if (!$album || (int) $album['user_id'] !== $user_id || mb_strlen($caption, 'UTF-8') > 255)
		{
			throw new \RuntimeException('Album not found, not owned by you, or invalid caption.');
		}
		$sql = 'SELECT attach_id FROM ' . $this->attachments_table . ' WHERE attach_id = ' . (int) $attachment_id . ' AND poster_id = ' . $user_id;
		$result = $this->db->sql_query($sql);
		$attachment = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		if (!$attachment)
		{
			throw new \\RuntimeException('The attachment must belong to the album owner.');
		}
		$data = ['album_id' => $album_id, 'attachment_id' => $attachment_id, 'caption' => trim($caption), 'created_at' => time()];
		$this->db->sql_query('INSERT INTO ' . $this->media_table . ' ' . $this->db->sql_build_array('INSERT', $data));
		return (int) $this->db->sql_nextid();
	}

	public function get_album(int $album_id): ?array
	{
		$sql = 'SELECT * FROM ' . $this->albums_table . ' WHERE album_id = ' . (int) $album_id;
		$result = $this->db->sql_query($sql);
		$album = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		if (!$album)
		{
			return null;
		}
		$viewer = (int) $this->user->data['user_id'];
		if ((int) $album['user_id'] !== $viewer && ($album['visibility'] === 'private' || ($album['visibility'] === 'members' && $viewer <= 1)))
		{
			return null;
		}
		$sql = 'SELECT media_id, album_id, attachment_id, caption, created_at FROM ' . $this->media_table . ' WHERE album_id = ' . (int) $album_id . ' ORDER BY created_at DESC';
		$result = $this->db->sql_query($sql);
		$album['media'] = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			$album['media'][] = $row;
		}
		$this->db->sql_freeresult($result);
		return $album;
	}
}
