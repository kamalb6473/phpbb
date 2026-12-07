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

if ($mode === 'write')
{
	if ((int) $user->data['user_id'] <= 1 || !$auth->acl_get('u_blog'))
	{
		login_box('', $user->lang['BLOG_LOGIN_TO_WRITE']);
	}

	$entry = null;
	if ($entry_id)
	{
		$entry = $blog_manager->get_entry($entry_id);
		if (!$entry || (int) $entry['user_id'] !== (int) $user->data['user_id'])
		{
			trigger_error('BLOG_ENTRY_NOT_FOUND');
		}
	}

	$title = $entry ? $entry['title'] : '';
	$body = $entry ? $entry['body'] : '';
	$visibility = $entry ? $entry['visibility'] : 'public';
	$publish = $entry ? ($entry['entry_status'] === 'published') : false;
	$error = '';

	add_form_key('blog');

	if (($request->is_set_post('submit') || $request->is_set_post('publish')))
	{
		$title = $request->variable('title', '', true);
		$body = $request->variable('body', '', true);
		$visibility = $request->variable('visibility', 'private');
		$publish = $request->is_set_post('publish');

		if (!check_form_key('blog'))
		{
			$error = $user->lang['FORM_INVALID'];
		}
		else
		{
			try
			{
				$saved_entry_id = $blog_manager->save($entry_id, $title, $body, $visibility, $publish);
				$redirect_url = append_sid("{$phpbb_root_path}blog.$phpEx", 'mode=view&e=' . $saved_entry_id);
				meta_refresh(3, $redirect_url);
				trigger_error($user->lang['BLOG_ENTRY_SAVED'] . '<br /><br />' . $user->lang('RETURN_PAGE', '<a href="' . $redirect_url . '">', '</a>'));
			}
			catch (\InvalidArgumentException $exception)
			{
				$error = $user->lang['BLOG_INVALID_ENTRY'];
			}
			catch (\RuntimeException $exception)
			{
				$error = $user->lang['BLOG_SAVE_NOT_ALLOWED'];
			}
		}
	}

	$page_title = $entry ? $user->lang['BLOG_EDIT_ENTRY'] : $user->lang['BLOG_NEW_ENTRY'];
	$template->assign_vars([
		'PAGE_TITLE' => $page_title,
		'BLOG_FORM_TITLE' => utf8_htmlspecialchars($title),
		'BLOG_FORM_BODY' => utf8_htmlspecialchars($body),
		'BLOG_VISIBILITY' => $visibility,
		'S_BLOG_PUBLISHED' => $publish,
		'S_BLOG_FORM' => true,
		'ERROR' => $error,
		'U_BLOG' => $base_url,
		'U_BLOG_SUBMIT' => append_sid("{$phpbb_root_path}blog.$phpEx", 'mode=write' . ($entry_id ? '&e=' . $entry_id : '')),
	]);
}
else if ($mode === 'view')
{
	$entry = $blog_manager->get_entry($entry_id);
	if (!$entry)
	{
		trigger_error('BLOG_ENTRY_NOT_FOUND');
	}

	$comment_error = '';
	$is_owner = (int) $entry['user_id'] === (int) $user->data['user_id'];
	add_form_key('blog_view');

	if ($request->is_set_post('add_comment'))
	{
		$comment_body = $request->variable('comment_body', '', true);
		if (!check_form_key('blog_view'))
		{
			$comment_error = $user->lang['FORM_INVALID'];
		}
		else
		{
			try
			{
				$blog_manager->add_comment($entry_id, $comment_body);
				redirect(append_sid("{$phpbb_root_path}blog.$phpEx", 'mode=view&e=' . $entry_id));
			}
			catch (\InvalidArgumentException $exception)
			{
				$comment_error = $user->lang['BLOG_INVALID_COMMENT'];
			}
			catch (\RuntimeException $exception)
			{
				$comment_error = $user->lang['BLOG_COMMENT_NOT_ALLOWED'];
			}
		}
	}
	else if ($request->is_set_post('moderate_comment'))
	{
		$comment_id = $request->variable('comment_id', 0);
		$status = $request->variable('comment_status', 'hidden');
		if (!check_form_key('blog_view'))
		{
			$comment_error = $user->lang['FORM_INVALID'];
		}
		else
		{
			try
			{
				$blog_manager->moderate_comment($entry_id, $comment_id, $status);
				redirect(append_sid("{$phpbb_root_path}blog.$phpEx", 'mode=view&e=' . $entry_id));
			}
			catch (\RuntimeException $exception)
			{
				$comment_error = $user->lang['BLOG_COMMENT_MODERATION_NOT_ALLOWED'];
			}
		}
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
		'U_BLOG_EDIT' => ($is_owner && $auth->acl_get('u_blog')) ? append_sid("{$phpbb_root_path}blog.$phpEx", 'mode=write&e=' . (int) $entry['entry_id']) : '',
		'U_BLOG_COMMENT' => append_sid("{$phpbb_root_path}blog.$phpEx", 'mode=view&e=' . (int) $entry['entry_id']),
		'S_BLOG_CAN_COMMENT' => ((int) $user->data['user_id'] > 1 && $auth->acl_get('u_blog')),
		'S_BLOG_OWNER' => $is_owner,
		'BLOG_COMMENT_ERROR' => $comment_error,
		'S_BLOG_VIEW' => true,
	]);

	foreach ($blog_manager->get_comments($entry_id) as $comment)
	{
		$template->assign_block_vars('blog_comment', [
			'BODY' => nl2br(utf8_htmlspecialchars($comment['body'])),
			'AUTHOR' => utf8_htmlspecialchars($comment['username'] ?: $user->lang['GUEST']),
			'U_AUTHOR' => ((int) $comment['user_id'] > 1) ? get_username_string('profile', (int) $comment['user_id'], $comment['username'], $comment['user_colour']) : '',
			'DATE' => $user->format_date((int) $comment['created_at']),
			'ID' => (int) $comment['comment_id'],
			'STATUS' => $comment['comment_status'],
		]);
	}
}
else if ($mode === 'list')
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
		'U_BLOG_RSS' => append_sid("{$phpbb_root_path}blog_feed.$phpEx", 'format=rss'),
		'U_BLOG_ATOM' => append_sid("{$phpbb_root_path}blog_feed.$phpEx", 'format=atom'),
		'U_BLOG_NEW' => ((int) $user->data['user_id'] > 1 && $auth->acl_get('u_blog')) ? append_sid("{$phpbb_root_path}blog.$phpEx", 'mode=write') : '',
		'U_PREVIOUS_PAGE' => ($start > 0) ? append_sid("{$phpbb_root_path}blog.$phpEx", 'start=' . max(0, $start - 20)) : '',
		'U_NEXT_PAGE' => $has_next ? append_sid("{$phpbb_root_path}blog.$phpEx", 'start=' . ($start + 20)) : '',
		'S_BLOG_LIST' => true,
	]);
}
else
{
	trigger_error('NO_MODE');
}

page_header($page_title);
$template->set_filenames(['body' => 'blog.html']);
page_footer();
