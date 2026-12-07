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
]);
