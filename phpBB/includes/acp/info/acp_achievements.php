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

class acp_achievements_info
{
	function module()
	{
		return array(
			'filename' => 'acp_achievements',
			'title' => 'ACP_ACHIEVEMENTS',
			'modes' => array(
				'manage' => array(
					'title' => 'ACP_ACHIEVEMENTS',
					'auth' => 'acl_a_manage_achievements',
					'cat' => array('ACP_USER_GROUP'),
				),
			),
		);
	}

	function install()
	{
	}

	function uninstall()
	{
	}
}
