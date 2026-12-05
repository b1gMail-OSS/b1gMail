<?php
/*
 * b1gMail forwarding user overview
 * Copyright (c) 2026, Sebijk and the b1gMail Project
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 * 
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU Affero General Public License for more details.
 * You should have received a copy of the GNU Affero General Public License
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 *
 */
class forwardingoverviewPlugin extends BMPlugin
{
	public function __construct()
	{
		$this->name = 'Forwarding overview for user';
		$this->version = '1.0.0';
		$this->designedfor = '7.4.1';
		$this->type = BMPLUGIN_DEFAULT;
		$this->author = 'Sebijk, b1gMail Project';
	}

	public function OnReadLang(&$lang_user, &$lang_client, &$lang_custom, &$lang_admin, $lang): void
	{
		if (strpos($lang, 'deutsch') === 0)
		{
			$lang_user['forwardoverview'] = 'Weiterleitungs-Übersicht';
			$lang_user['prefs_d_forwardoverview'] = 'Übersicht über die eingerichteten Weiterleitungen und Weiterleitungen aus Filter-Regeln.';
			$lang_user['forwardoverview_regular'] = 'Normale Weiterleitung';
			$lang_user['forwardoverview_filter'] = 'Weiterleitung aus Filter-Regel';
			$lang_user['forwardoverview_target'] = 'Zieladresse';
			$lang_user['forwardoverview_status'] = 'Status';
			$lang_user['forwardoverview_delete'] = 'Weitergeleitete E-Mails löschen';
			$lang_user['forwardoverview_enabled'] = 'Aktiv';
			$lang_user['forwardoverview_disabled'] = 'Inaktiv';
			$lang_user['forwardoverview_filter_active'] = 'Filter aktiv';
			$lang_user['forwardoverview_filter_inactive'] = 'Filter inaktiv';
			$lang_user['forwardoverview_empty'] = 'Es sind keine Weiterleitungen eingerichtet.';
			$lang_user['forwardoverview_none'] = 'Keine';
			$lang_user['forwardoverview_delete_note'] = 'Diese Einstellung gilt für normale Weiterleitungen und Weiterleitungen aus Filter-Regeln.';
		}
		else
		{
			$lang_user['forwardoverview'] = 'Forwarding overview';
			$lang_user['prefs_d_forwardoverview'] = 'Overview of configured forwarding addresses, including forwards created by filter rules.';
			$lang_user['forwardoverview_regular'] = 'Regular forwarding';
			$lang_user['forwardoverview_filter'] = 'Forwarding from filter rule';
			$lang_user['forwardoverview_target'] = 'Destination address';
			$lang_user['forwardoverview_status'] = 'Status';
			$lang_user['forwardoverview_delete'] = 'Delete forwarded messages';
			$lang_user['forwardoverview_enabled'] = 'Active';
			$lang_user['forwardoverview_disabled'] = 'Inactive';
			$lang_user['forwardoverview_filter_active'] = 'Filter active';
			$lang_user['forwardoverview_filter_inactive'] = 'Filter inactive';
			$lang_user['forwardoverview_empty'] = 'No forwarding addresses are configured.';
			$lang_user['forwardoverview_none'] = 'None';
			$lang_user['forwardoverview_delete_note'] = 'This setting applies to regular forwarding and forwarding from filter rules.';
		}
	}

	public function FileHandler($file, $action)
	{
		if($file == 'prefs.php')
		{
			$GLOBALS['prefsItems']['forwardoverview'] = true;
			$GLOBALS['prefsfaIcons']['forwardoverview'] = 'fa-share';
		}
	}

	public function UserPrefsPageHandler($action)
	{
		global $tpl, $thisUser, $userRow, $lang_user;

		if($action != 'forwardoverview')
			return(false);

		$rows = array();
		$deleteForwarded = isset($userRow['forward_delete']) && $userRow['forward_delete'] == 'yes';

		// The account-wide forward is shown even when disabled, so saved settings remain visible.
		$forwardAddress = isset($userRow['forward_to']) ? trim(DecodeEMail($userRow['forward_to'])) : '';
		if($forwardAddress != '')
		{
			$rows[] = array(
				'type' => $lang_user['forwardoverview_regular'],
				'target' => $forwardAddress,
				'status' => isset($userRow['forward']) && $userRow['forward'] == 'yes'
					? $lang_user['forwardoverview_enabled']
					: $lang_user['forwardoverview_disabled'],
				'delete' => $deleteForwarded ? $lang_user['forwardoverview_enabled'] : $lang_user['forwardoverview_disabled']
			);
		}

		// Filter action destinations are stored in text_val; GetFilterActions is user-scoped via each owned filter.
		$filters = $thisUser->GetFilters('orderpos', 'ASC');
		foreach($filters as $filterID => $filter)
		{
			$actions = $thisUser->GetFilterActions((int)$filterID);
			foreach($actions as $filterAction)
			{
				if((int)$filterAction['op'] != FILTER_ACTION_FORWARD)
					continue;

				$address = trim($filterAction['text_val']);
				if($address == '')
					continue;

				$rows[] = array(
					'type' => $lang_user['forwardoverview_filter'] . ': ' . $filter['title'],
					'target' => $address,
					'status' => (int)$filter['active'] == 1
						? $lang_user['forwardoverview_filter_active']
						: $lang_user['forwardoverview_filter_inactive'],
					'delete' => $deleteForwarded ? $lang_user['forwardoverview_enabled'] : $lang_user['forwardoverview_disabled']
				);
			}
		}

		$tpl->assign('forwardOverviewRows', $rows);
		$tpl->assign('forwardOverviewDelete', $deleteForwarded);
		$tpl->assign('pageTitle', $lang_user['forwardoverview']);
		$tpl->assign('pageContent', $this->_templatePath('forwardoverview.user.tpl'));
		$tpl->display('li/index.tpl');
		return(true);
	}
}

$plugins->registerPlugin('forwardingoverviewPlugin');