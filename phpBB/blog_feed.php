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

$user->session_begin();
$auth->acl($user->data);
$user->setup('blog');

/** @var \phpbb\blog\manager $blog_manager */
$blog_manager = $phpbb_container->get('blog.manager');
$format = $request->variable('format', 'rss');
if (!in_array($format, ['rss', 'atom'], true))
{
	trigger_error('NO_MODE');
}

$entries = $blog_manager->get_public_entries(30);
$board_url = rtrim(generate_board_url(), '/');
$feed_url = $board_url . '/blog_feed.' . $phpEx . '?format=' . $format;
$xml_escape = static function ($value): string
{
	return htmlspecialchars((string) $value, ENT_QUOTES | ENT_XML1, 'UTF-8');
};

header('Content-Type: ' . (($format === 'atom') ? 'application/atom+xml' : 'application/rss+xml') . '; charset=UTF-8');
header('Cache-Control: public, max-age=300');

if ($format === 'atom')
{
	$updated = count($entries) ? (int) $entries[0]['updated_at'] : time();
	echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
	echo '<feed xmlns="http://www.w3.org/2005/Atom">';
	echo '<title>' . $xml_escape($user->lang['BLOG_TITLE']) . '</title>';
	echo '<id>' . $xml_escape($feed_url) . '</id>';
	echo '<link href="' . $xml_escape($feed_url) . '" rel="self" />';
	echo '<link href="' . $xml_escape($board_url . '/blog.php') . '" />';
	echo '<updated>' . gmdate('Y-m-d\TH:i:s\Z', $updated) . '</updated>';
	foreach ($entries as $entry)
	{
		$entry_url = $board_url . '/blog.php?mode=view&amp;e=' . (int) $entry['entry_id'];
		echo '<entry>';
		echo '<title>' . $xml_escape($entry['title']) . '</title>';
		echo '<id>' . $xml_escape($board_url . '/blog.php?mode=view&e=' . (int) $entry['entry_id']) . '</id>';
		echo '<link href="' . $xml_escape(str_replace('&amp;', '&', $entry_url)) . '" />';
		echo '<updated>' . gmdate('Y-m-d\TH:i:s\Z', (int) $entry['updated_at']) . '</updated>';
		echo '<author><name>' . $xml_escape($entry['username'] ?: $user->lang['GUEST']) . '</name></author>';
		echo '<content type="text">' . $xml_escape($entry['body']) . '</content>';
		echo '</entry>';
	}
	echo '</feed>';
}
else
{
	echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
	echo '<rss version="2.0"><channel>';
	echo '<title>' . $xml_escape($user->lang['BLOG_TITLE']) . '</title>';
	echo '<link>' . $xml_escape($board_url . '/blog.php') . '</link>';
	echo '<description>' . $xml_escape($user->lang['BLOG_FEED_DESCRIPTION']) . '</description>';
	echo '<atom:link xmlns:atom="http://www.w3.org/2005/Atom" href="' . $xml_escape($feed_url) . '" rel="self" type="application/rss+xml" />';
	foreach ($entries as $entry)
	{
		$entry_url = $board_url . '/blog.php?mode=view&amp;e=' . (int) $entry['entry_id'];
		echo '<item>';
		echo '<title>' . $xml_escape($entry['title']) . '</title>';
		echo '<link>' . $xml_escape(str_replace('&amp;', '&', $entry_url)) . '</link>';
		echo '<guid isPermaLink="true">' . $xml_escape(str_replace('&amp;', '&', $entry_url)) . '</guid>';
		echo '<description>' . $xml_escape($entry['body']) . '</description>';
		echo '<author>' . $xml_escape($entry['username'] ?: $user->lang['GUEST']) . '</author>';
		echo '<pubDate>' . gmdate(DATE_RSS, (int) $entry['updated_at']) . '</pubDate>';
		echo '</item>';
	}
	echo '</channel></rss>';
}
exit;
