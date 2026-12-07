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

namespace phpbb\db\migration\data\v400;

use phpbb\db\migration\migration;

/**
 * Register the native achievement management module in the ACP.
 */
class acp_achievements_module extends migration
{
	public static function depends_on(): array
	{
		return ['\\phpbb\\db\\migration\\data\\v400\\native_reputation_achievements'];
	}

	public function effectively_installed(): bool
	{
		$sql = 'SELECT module_id
			FROM ' . $this->tables['modules'] . "
			WHERE module_class = 'acp'
				AND module_basename = 'acp_achievements'
				AND module_mode = 'manage'";
		$result = $this->db->sql_query($sql);
		$module_id = (int) $this->db->sql_fetchfield('module_id');
		$this->db->sql_freeresult($result);
		return $module_id > 0;
	}

	public function update_data(): array
	{
		return [
			['module.add', [
				'acp',
				'ACP_USER_GROUP',
				[
					'module_basename' => 'acp_achievements',
					'module_langname' => 'ACP_ACHIEVEMENTS',
					'module_mode' => 'manage',
					'module_auth' => 'acl_a_manage_achievements',
				],
			]],
		];
	}
}
