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
$user->setup('groups');

$mode = $request->variable('mode', 'list');
if (!in_array($mode, ['list', 'create', 'view'], true))
{
	trigger_error('NO_MODE');
}
$group_id = $request->variable('g', 0);
$community_manager = $phpbb_container->get('community_group.manager');
$base_url = append_sid("{$phpbb_root_path}community.$phpEx");
$message = '';

add_form_key('community_groups');

if ($request->is_set_post('community_action'))
{
	if (!$user->data['is_registered'])
	{
		login_box($base_url, $user->lang['LOGIN_EXPLAIN_UCP']);
	}
	if (!check_form_key('community_groups'))
	{
		trigger_error('FORM_INVALID');
	}

	$action = $request->variable('community_action', '');
	$group_id = $request->variable('group_id', 0);
	$member_id = $request->variable('member_id', 0);
	try
	{
		switch ($action)
		{
			case 'create':
				$group_id = $community_manager->create(
					$request->variable('group_name', '', true),
					$request->variable('group_description', '', true),
					$request->variable('visibility', 'public'),
					$request->variable('join_policy', 'open')
				);
				break;
			case 'join':
				$community_manager->join($group_id);
				break;
			case 'leave':
				$community_manager->leave($group_id);
				break;
			case 'approve':
				$community_manager->approve_member($group_id, $member_id);
				break;
			case 'make_moderator':
				$community_manager->update_member_role($group_id, $member_id, 'moderator');
				break;
			case 'make_member':
				$community_manager->update_member_role($group_id, $member_id, 'member');
				break;
			case 'remove':
				$community_manager->remove_member($group_id, $member_id);
				break;
			default:
				trigger_error('NO_MODE');
		}
	}
	catch (\RuntimeException $exception)
	{
		$message = $exception->getMessage();
	}
	catch (\InvalidArgumentException $exception)
	{
		$message = $exception->getMessage();
	}
	if ($message !== '')
	{
		$mode = ($action === 'create') ? 'create' : 'view';
	}

	if ($message === '')
	{
		redirect(append_sid("{$phpbb_root_path}community.$phpEx", $group_id ? 'mode=view&g=' . (int) $group_id : 'mode=list'));
	}
}

$page_title = $user->lang['COMMUNITY_GROUPS'];
$template->assign_vars([
	'U_COMMUNITY' => $base_url,
	'S_COMMUNITY_MESSAGE' => $message !== '',
	'COMMUNITY_MESSAGE' => $message,
	'S_CAN_CREATE_GROUP' => $auth->acl_get('u_create_group'),
	'S_COMMUNITY_LOGGED_IN' => !empty($user->data['is_registered']),
]);

if ($mode === 'create')
{
	if (!$auth->acl_get('u_create_group'))
	{
		trigger_error('NO_AUTH_OPERATION');
	}
	$page_title = $user->lang['CREATE_COMMUNITY_GROUP'];
	$template->assign_vars([
		'S_CREATE_GROUP' => true,
		'S_GROUP_ACTION' => 'create',
	]);
}
else if ($mode === 'view')
{
	$group = $community_manager->get_group($group_id);
	if (!$group)
	{
		trigger_error('NO_GROUP');
	}
	$membership = $community_manager->get_membership($group_id);
	$is_member = !empty($membership) && $membership['membership_status'] === 'active';
	$is_pending = !empty($membership) && $membership['membership_status'] === 'pending';
	$can_moderate = $community_manager->can_moderate($group_id);
	$template->assign_vars([
		'S_VIEW_GROUP' => true,
		'GROUP_ID' => (int) $group['group_id'],
		'GROUP_NAME' => utf8_htmlspecialchars($group['group_name']),
		'GROUP_DESCRIPTION' => nl2br(utf8_htmlspecialchars($group['description'])),
		'GROUP_VISIBILITY' => $user->lang('COMMUNITY_VISIBILITY_' . strtoupper($group['visibility'])),
		'GROUP_JOIN_POLICY' => $user->lang('COMMUNITY_JOIN_' . strtoupper($group['join_policy'])),
		'GROUP_MEMBER_COUNT' => (int) $group['member_count'],
		'S_GROUP_MEMBER' => $is_member,
		'S_GROUP_PENDING' => $is_pending,
		'S_GROUP_MODERATOR' => $can_moderate,
		'S_CAN_JOIN_GROUP' => !$is_member && !$is_pending && !empty($user->data['is_registered']) && $group['visibility'] !== 'private' && $group['join_policy'] !== 'invite',
		'S_CAN_LEAVE_GROUP' => $is_member && $membership['member_role'] !== 'owner',
		'S_SHOW_PENDING_MEMBERS' => $can_moderate,
	]);
	foreach ($community_manager->get_members($group_id, 'active', 100) as $member)
	{
		$template->assign_block_vars('group_member', [
			'USERNAME' => utf8_htmlspecialchars($member['username']),
			'USER_COLOUR' => $member['user_colour'],
			'ROLE' => $user->lang('COMMUNITY_ROLE_' . strtoupper($member['member_role'])),
			'USER_ID' => (int) $member['user_id'],
			'U_PROFILE' => get_username_string('profile', (int) $member['user_id'], $member['username'], $member['user_colour']),
			'S_CAN_MANAGE' => $can_moderate && $member['member_role'] !== 'owner' && (int) $member['user_id'] !== (int) $user->data['user_id'],
			'S_MEMBER_MODERATOR' => $member['member_role'] === 'moderator',
		]);
	}
	if ($can_moderate)
	{
		foreach ($community_manager->get_members($group_id, 'pending', 100) as $member)
		{
			$template->assign_block_vars('pending_member', [
				'USERNAME' => utf8_htmlspecialchars($member['username']),
				'USER_ID' => (int) $member['user_id'],
				'U_PROFILE' => get_username_string('profile', (int) $member['user_id'], $member['username'], $member['user_colour']),
			]);
		}
	}
}
else
{
	$page_title = $user->lang['COMMUNITY_GROUPS'];
	foreach ($community_manager->get_groups(100) as $group)
	{
		$template->assign_block_vars('community_group', [
			'GROUP_ID' => (int) $group['group_id'],
			'GROUP_NAME' => utf8_htmlspecialchars($group['group_name']),
			'GROUP_DESCRIPTION' => utf8_htmlspecialchars($group['description']),
			'MEMBER_COUNT' => (int) $group['member_count'],
			'VISIBILITY' => $user->lang('COMMUNITY_VISIBILITY_' . strtoupper($group['visibility'])),
			'JOIN_POLICY' => $user->lang('COMMUNITY_JOIN_' . strtoupper($group['join_policy'])),
			'U_VIEW' => append_sid("{$phpbb_root_path}community.$phpEx", 'mode=view&g=' . (int) $group['group_id']),
		]);
	}
}

page_header($page_title);
$template->set_filenames(['body' => 'community_groups.html']);
page_footer();
