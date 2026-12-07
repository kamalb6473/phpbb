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

if (!defined('IN_PHPBB'))
{
	exit;
}

if (empty($lang) || !is_array($lang))
{
	$lang = [];
}

$lang = array_merge($lang, [
	'BLOG_TITLE' => 'Community blogs',
	'BLOG_BY' => 'By',
	'BLOG_BACK_TO_INDEX' => 'Back to all blogs',
	'BLOG_READ_MORE' => 'Read more',
	'BLOG_NO_ENTRIES' => 'There are no published blog entries yet.',
	'BLOG_ENTRY_NOT_FOUND' => 'The requested blog entry could not be found.',
	'BLOG_LOGIN_TO_WRITE' => 'Please log in with an account that can publish blog entries.',
	'BLOG_NEW_ENTRY' => 'Write a blog entry',
	'BLOG_EDIT_ENTRY' => 'Edit blog entry',
	'BLOG_ENTRY_TITLE' => 'Title',
	'BLOG_ENTRY_BODY' => 'Entry',
	'BLOG_VISIBILITY' => 'Who can read this entry?',
	'BLOG_PUBLIC' => 'Everyone',
	'BLOG_MEMBERS' => 'Registered members',
	'BLOG_PRIVATE' => 'Only me',
	'BLOG_SAVE_AND_PUBLISH' => 'Publish',
	'BLOG_ENTRY_SAVED' => 'Your blog entry has been saved.',
	'BLOG_INVALID_ENTRY' => 'Enter a title and body within the allowed length, and choose a valid visibility.',
	'BLOG_SAVE_NOT_ALLOWED' => 'This blog entry could not be saved because you do not own it or lack permission.',
	'BLOG_COMMENTS' => 'Comments',
	'BLOG_NO_COMMENTS' => 'There are no comments yet.',
	'BLOG_ADD_COMMENT' => 'Add a comment',
	'BLOG_LOGIN_TO_COMMENT' => 'Log in with an account that has permission to comment.',
	'BLOG_INVALID_COMMENT' => 'Enter a comment of no more than 5,000 characters.',
	'BLOG_COMMENT_NOT_ALLOWED' => 'You cannot comment on this blog entry.',
	'BLOG_HIDE_COMMENT' => 'Hide comment',
	'BLOG_RESTORE_COMMENT' => 'Restore comment',
	'BLOG_COMMENT_MODERATION_NOT_ALLOWED' => 'You cannot moderate this comment.',
	'BLOG_RSS' => 'RSS feed',
	'BLOG_ATOM' => 'Atom feed',
	'BLOG_FEED_DESCRIPTION' => 'Latest public entries from community member blogs.',
]);
