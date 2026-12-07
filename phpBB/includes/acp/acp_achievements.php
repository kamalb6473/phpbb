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

use phpbb\achievement\manager;
use phpbb\language\language;
use phpbb\request\request;
use phpbb\template\template;
use phpbb\user;

/**
* @ignore
*/
if (!defined('IN_PHPBB'))
{
	exit;
}

class acp_achievements
{
	/** @var language */
	protected $lang;

	/** @var log_interface */
	protected $log;

	/** @var request */
	protected $request;

	/** @var template */
	protected $template;

	/** @var user */
	protected $user;

	/** @var manager */
	protected $achievement_manager;

	public $tpl_name;
	public $page_title;
	public $u_action;

	public function main($id, $mode)
	{
		global $phpbb_container;

		$this->lang = $phpbb_container->get('language');
		$this->log = $phpbb_container->get('log');
		$this->request = $phpbb_container->get('request');
		$this->template = $phpbb_container->get('template');
		$this->user = $phpbb_container->get('user');
		$this->achievement_manager = $phpbb_container->get('achievement.manager');

		$this->lang->add_lang('acp/achievements');
		$this->tpl_name = 'acp_achievements';
		$this->page_title = 'ACP_ACHIEVEMENTS';

		if ($mode !== 'manage')
		{
			trigger_error('NO_MODE', E_USER_ERROR);
		}

		$this->manage();
	}

	protected function manage(): void
	{
		$form_key = 'acp_achievements';
		add_form_key($form_key);

		$action = $this->request->variable('action', '');
		if ($this->request->is_set_post('submit') && $action !== '')
		{
			if (!check_form_key($form_key))
			{
				trigger_error($this->lang->lang('FORM_INVALID') . adm_back_link($this->u_action), E_USER_WARNING);
			}

			$achievement_id = $this->request->variable('achievement_id', '');
			try
			{
				switch ($action)
				{
					case 'create':
						$this->achievement_manager->define(
							$achievement_id,
							$this->request->variable('title_key', ''),
							$this->request->variable('description_key', ''),
							$this->request->variable('icon', ''),
							$this->request->variable('points', 0)
						);
						$this->log_action('LOG_ACHIEVEMENT_CREATED', [$achievement_id]);
						$this->success('ACHIEVEMENT_CREATED');
					break;

					case 'edit':
						$this->achievement_manager->update_definition(
							$achievement_id,
							$this->request->variable('title_key', ''),
							$this->request->variable('description_key', ''),
							$this->request->variable('icon', ''),
							$this->request->variable('points', 0)
						);
						$this->log_action('LOG_ACHIEVEMENT_UPDATED', [$achievement_id]);
						$this->success('ACHIEVEMENT_UPDATED');
					break;

					case 'toggle':
						$enabled = (bool) $this->request->variable('enabled', 0);
						$this->achievement_manager->set_enabled($achievement_id, $enabled);
						$this->log_action('LOG_ACHIEVEMENT_STATUS_UPDATED', [$achievement_id, $enabled ? 'enabled' : 'disabled']);
						$this->success('ACHIEVEMENT_STATUS_UPDATED');
					break;

					case 'delete':
						$this->achievement_manager->delete_definition($achievement_id);
						$this->log_action('LOG_ACHIEVEMENT_DELETED', [$achievement_id]);
						$this->success('ACHIEVEMENT_DELETED');
					break;

					case 'award':
						$target_user_id = $this->request->variable('target_user_id', 0);
						$this->achievement_manager->award($target_user_id, $achievement_id);
						$this->log_action('LOG_ACHIEVEMENT_AWARDED', [$achievement_id, $target_user_id]);
						$this->success('ACHIEVEMENT_AWARDED');
					break;

					default:
						trigger_error('NO_ACTION', E_USER_ERROR);
				}
			}
			catch (\InvalidArgumentException | \RuntimeException $e)
			{
				$message = $this->lang->lang('ACHIEVEMENT_OPERATION_FAILED', $e->getMessage());
				trigger_error($message . adm_back_link($this->u_action), E_USER_WARNING);
			}
		}

		$edit_id = $this->request->variable('edit_id', '');
		$edit_definition = $edit_id !== '' ? $this->achievement_manager->get_definition($edit_id) : null;
		$this->template->assign_vars([
			'S_EDIT_FORM' => $edit_definition !== null,
			'EDIT_ACHIEVEMENT_ID' => $edit_definition['achievement_id'] ?? '',
			'EDIT_TITLE_KEY' => $edit_definition['title_key'] ?? '',
			'EDIT_DESCRIPTION_KEY' => $edit_definition['description_key'] ?? '',
			'EDIT_ICON' => $edit_definition['icon'] ?? '',
			'EDIT_POINTS' => $edit_definition['points'] ?? 0,
			'U_ACTION' => $this->u_action,
			'U_CANCEL_EDIT' => $this->u_action,
		]);

		foreach ($this->achievement_manager->get_all() as $achievement)
		{
			$this->template->assign_block_vars('achievements', [
				'ID' => $achievement['achievement_id'],
				'TITLE_KEY' => $achievement['title_key'],
				'DESCRIPTION_KEY' => $achievement['description_key'],
				'ICON' => $achievement['icon'],
				'POINTS' => (int) $achievement['points'],
				'ENABLED' => (bool) $achievement['enabled'],
				'AWARD_COUNT' => (int) $achievement['award_count'],
				'NEXT_ENABLED' => empty($achievement['enabled']) ? 1 : 0,
				'U_EDIT' => $this->u_action . '&amp;edit_id=' . rawurlencode($achievement['achievement_id']),
			]);
		}
	}

	protected function log_action(string $language_key, array $params): void
	{
		$this->log->add('admin', (int) $this->user->data['user_id'], $this->user->ip, $language_key, false, $params);
	}

	protected function success(string $language_key): void
	{
		trigger_error($this->lang->lang($language_key) . adm_back_link($this->u_action));
	}
}
