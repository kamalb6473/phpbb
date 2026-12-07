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

/**
* DO NOT CHANGE
*/
if (!defined('IN_PHPBB'))
{
	exit;
}

if (empty($lang) || !is_array($lang))
{
	$lang = array();
}

$lang = array_merge($lang, [
	'ACP_ACHIEVEMENTS' => 'Achievements',
	'ACP_ACHIEVEMENTS_EXPLAIN' => 'Create and manage member achievements, review award totals, and manually award achievements to members.',
	'ACHIEVEMENT_CREATE' => 'Create achievement',
	'ACHIEVEMENT_EDIT' => 'Edit achievement',
	'ACHIEVEMENT_DEFINITIONS' => 'Achievement definitions',
	'ACHIEVEMENT_ID' => 'Achievement ID',
	'ACHIEVEMENT_ID_EXPLAIN' => 'Use a unique lowercase ID containing letters, numbers, and underscores. IDs cannot be changed after creation.',
	'ACHIEVEMENT_TITLE_KEY' => 'Title language key',
	'ACHIEVEMENT_DESCRIPTION_KEY' => 'Description language key',
	'ACHIEVEMENT_ICON' => 'Icon identifier',
	'ACHIEVEMENT_ICON_EXPLAIN' => 'Optional text identifier for the icon. HTML and markup are not accepted.',
	'ACHIEVEMENT_POINTS' => 'Points',
	'ACHIEVEMENT_AWARD_COUNT' => 'Members awarded',
	'ACHIEVEMENT_NO_DEFINITIONS' => 'No achievements have been defined yet.',
	'ACHIEVEMENT_MANUAL_AWARD' => 'Manually award an achievement',
	'ACHIEVEMENT_MEMBER_ID' => 'Member user ID',
	'ACHIEVEMENT_MEMBER_ID_EXPLAIN' => 'Enter the numeric phpBB user ID of the member who should receive this achievement.',
	'ACHIEVEMENT_AWARD' => 'Award achievement',
	'ACHIEVEMENT_CREATED' => 'Achievement created successfully.',
	'ACHIEVEMENT_UPDATED' => 'Achievement updated successfully.',
	'ACHIEVEMENT_STATUS_UPDATED' => 'Achievement status updated successfully.',
	'ACHIEVEMENT_DELETED' => 'Achievement deleted successfully.',
	'ACHIEVEMENT_AWARDED' => 'Achievement awarded successfully.',
	'ACHIEVEMENT_OPERATION_FAILED' => 'The achievement operation could not be completed: %s',
	'LOG_ACHIEVEMENT_CREATED' => '<strong>Created achievement</strong><br>» %s',
	'LOG_ACHIEVEMENT_UPDATED' => '<strong>Updated achievement</strong><br>» %s',
	'LOG_ACHIEVEMENT_STATUS_UPDATED' => '<strong>Changed achievement status</strong><br>» %1$s: %2$s',
	'LOG_ACHIEVEMENT_DELETED' => '<strong>Deleted achievement</strong><br>» %s',
	'LOG_ACHIEVEMENT_AWARDED' => '<strong>Awarded achievement</strong><br>» %1$s to member ID %2$s',
]);
