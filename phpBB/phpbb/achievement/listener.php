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

use phpbb\db\driver\driver_interface;
use phpbb\event\data;
use phpbb\user;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Awards post-count achievements after phpBB has committed a submitted post.
 */
class listener implements EventSubscriberInterface
{
	/** @var driver_interface */
	protected $db;

	/** @var manager */
	protected $manager;

	/** @var user */
	protected $user;

	/** @var string */
	protected $posts_table;

	/** @var string */
	protected $users_table;

	public function __construct(driver_interface $db, manager $manager, user $user, string $table_prefix)
	{
		$this->db = $db;
		$this->manager = $manager;
		$this->user = $user;
		$this->posts_table = $table_prefix . 'posts';
		$this->users_table = $table_prefix . 'users';
	}

	public static function getSubscribedEvents(): array
	{
		return [
			'core.submit_post_end' => 'on_submit_post_end',
		];
	}

	/**
	 * Award milestones only for newly submitted, approved posts that count toward
	 * the member's post total. Edits and queued/deleted posts are ignored.
	 */
	public function on_submit_post_end(data $event): void
	{
		$event_data = $event->get_data();
		if (!in_array($event_data['mode'], ['post', 'reply', 'quote'], true) ||
			(int) $event_data['post_visibility'] !== ITEM_APPROVED)
		{
			return;
		}

		$post = $event_data['data'];
		$post_id = isset($post['post_id']) ? (int) $post['post_id'] : 0;
		$user_id = (int) $this->user->data['user_id'];
		if ($post_id <= 0 || $user_id <= 1)
		{
			return;
		}

		$sql = 'SELECT post_postcount FROM ' . $this->posts_table . '
			WHERE post_id = ' . $post_id . '
				AND poster_id = ' . $user_id;
		$result = $this->db->sql_query($sql);
		$post_counts = (int) $this->db->sql_fetchfield('post_postcount');
		$this->db->sql_freeresult($result);
		if (!$post_counts)
		{
			return;
		}

		$sql = 'SELECT user_posts FROM ' . $this->users_table . '
			WHERE user_id = ' . $user_id;
		$result = $this->db->sql_query($sql);
		$user_posts = (int) $this->db->sql_fetchfield('user_posts');
		$this->db->sql_freeresult($result);

		$milestones = [
			1 => 'first_post',
			10 => 'posts_10',
			100 => 'posts_100',
		];
		foreach ($milestones as $threshold => $achievement_id)
		{
			if ($user_posts >= $threshold)
			{
				$this->manager->award_automatically($user_id, $achievement_id);
			}
		}
	}
}
