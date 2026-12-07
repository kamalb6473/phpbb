<?php
/**
 *
 * This file is part of the phpBB Forum Software package.
 *
 * @copyright (c) phpBB Limited <https://www.phpbb.com>
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

/**
 * @ignore
 */
define('IN_PHPBB', true);
$phpbb_root_path = (defined('PHPBB_ROOT_PATH')) ? PHPBB_ROOT_PATH : './';
$phpEx = substr(strrchr(__FILE__, '.'), 1);
include($phpbb_root_path . 'common.' . $phpEx);
include($phpbb_root_path . 'includes/functions_display.' . $phpEx);

$user->session_begin();
$auth->acl($user->data);
$user->setup('blog');

/** @var \phpbb\blog\manager $blog_manager */
$blog_manager = $phpbb_container->get('blog.manager');
$mode = $request->variable('mode', 'list');
$entry_id = $request->variable('e', 0);
$start = max(0, $request->variable('start', 0));
$base_url = append_sid("{$phpbb_root_path}blog.$phpEx");

if (!in_array($mode, ['list', 'view'], true))
{
	trigger_error('NO_MODE');
}

if ($mode === 'view')
{
	$entry = $blog_manager->get_entry($entry_id);
	if (!$entry)
	{
		trigger_error('BLOG_ENTRY_NOT_FOUND');
	}

	$page_title = $entry['title'];
	$template->assign_vars([
		'PAGE_TITLE' => utf8_htmlspecialchars($page_title),
		'BLOG_TITLE' => utf8_htmlspecialchars($entry['title']),
		'BLOG_BODY' => nl2br(utf8_htmlspecialchars($entry['body'])),
		'BLOG_AUTHOR' => utf8_htmlspecialchars($entry['username'] ?: $user->lang['GUEST']),
		'U_BLOG_AUTHOR' => ((int) $entry['user_id'] > 1) ? get_username_string('profile', (int) $entry['user_id'], $entry['username'], $entry['user_colour']) : '',
		'BLOG_DATE' => $user->format_date((int) $entry['updated_at']),
		'U_BLOG' => $base_url,
		'S_BLOG_VIEW' => true,
	]);
}
else
{
	$page_title = $user->lang['BLOG_TITLE'];
	$entries = $blog_manager->get_entries(0, 21, $start);
	$has_next = count($entries) > 20;
	if ($has_next)
	{
		array_pop($entries);
	}
	foreach ($entries as $entry)
	{
		$template->assign_block_vars('blog_entry', [
			'TITLE' => utf8_htmlspecialchars($entry['title']),
			'EXCERPT' => nl2br(utf8_htmlspecialchars(utf8_substr($entry['body'], 0, 400))),
			'AUTHOR' => utf8_htmlspecialchars($entry['username'] ?: $user->lang['GUEST']),
			'U_AUTHOR' => ((int) $entry['user_id'] > 1) ? get_username_string('profile', (int) $entry['user_id'], $entry['username'], $entry['user_colour']) : '',
			'DATE' => $user->format_date((int) $entry['updated_at']),
			'U_VIEW' => append_sid("{$phpbb_root_path}blog.$phpEx", 'mode=view&e=' . (int) $entry['entry_id']),
		]);
	}
	$template->assign_vars([
		'PAGE_TITLE' => utf8_htmlspecialchars($page_title),
		'U_BLOG' => $base_url,
		'U_PREVIOUS_PAGE' => ($start > 0) ? append_sid("{$phpbb_root_path}blog.$phpEx", 'start=' . max(0, $start - 20)) : '',
		'U_NEXT_PAGE' => $has_next ? append_sid("{$phpbb_root_path}blog.$phpEx", 'start=' . ($start + 20)) : '',
		'S_BLOG_LIST' => true,
	]);
}

page_header($page_title);
$template->set_filenames(['body' => 'blog.html']);
page_footer();
