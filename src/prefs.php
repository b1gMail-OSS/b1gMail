<?php
/*
 * b1gMail
 * Copyright (c) 2021 Patrick Schlangen et al
 *
 * This program is free software; you can redistribute it and/or
 * modify it under the terms of the GNU General Public License
 * as published by the Free Software Foundation; either version 2
 * of the License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, write to the Free Software
 * Foundation, Inc., 51 Franklin Street, Fifth Floor, Boston, MA  02110-1301, USA.
 *
 */

if(!defined('B1GMAIL_INIT'))
	require './serverlib/init.inc.php';
include('./serverlib/mailbox.class.php');
include('./serverlib/payment.class.php');
RequestPrivileges(PRIVILEGES_USER);

$prefsItems = $prefsImages = $prefsIcons = array();

/**
 * file handler for modules
 */
ModuleFunction('FileHandler',
	array(substr(__FILE__, strlen(__DIR__)+1),
	isset($_REQUEST['action']) ? $_REQUEST['action'] : ''));

/**
 * default action = start
 */
$tpl->addJSFile('li', $tpl->tplDir . 'js/prefs.js');
if(!isset($_REQUEST['action']))
	$_REQUEST['action'] = 'start';
$tpl->assign('activeTab', 'prefs');
$tpl->assign('pageTitle', $lang_user['prefs']);
$null = null;

/**
 * open mailbox
 */
$mailbox = _new('BMMailbox', array($userRow['id'], $userRow['email'], $thisUser));

/**
 * features
 */
$prefsItems['common'] = true;
$prefsItems['contact'] = true;
if($groupRow['smime'] == 'yes')
	$prefsItems['keyring'] = true;
$prefsItems['signatures'] = true;
$prefsItems['filters'] = true;
if($bm_prefs['use_clamd'] == 'yes')
	$prefsItems['antivirus'] = true;
if($bm_prefs['use_bayes'] == 'yes' || $bm_prefs['spamcheck'] == 'yes')
	$prefsItems['antispam'] = true;
if($groupRow['aliase'] > 0)
	$prefsItems['aliases'] = true;
if($groupRow['responder'] == 'yes')
	$prefsItems['autoresponder'] = true;
if($groupRow['ownpop3'] > 0)
	$prefsItems['extpop3'] = true;
if($bm_prefs['gut_regged'] == 'yes')
	$prefsItems['coupons'] = true;
$tbxRelease = false;
if($groupRow['checker'] == 'yes')
{
	// check if toolbox is available
	$res = $db->Query('SELECT `versionid`,`base_version`,`release_files`,`config` FROM {pre}tbx_versions WHERE `status`=? ORDER BY `versionid` DESC LIMIT 1',
		'released');
	while($tbxRow = $res->FetchArray(MYSQLI_ASSOC))
	{
		$tbxRelease = @unserialize($tbxRow['release_files']);
		if(!is_array($tbxRelease))
			$tbxRelease = false;
		$tbxConfig = @unserialize($tbxRow['config']);
		break;
	}
	$res->Free();

	if($tbxRelease)
		$prefsItems['software'] = true;
}
$prefsItems['faq'] = true;
if(BMPayment::Available())
	$prefsItems['orders'] = true;
$prefsItems['membership'] = true;
if(BMMfa::LiUserMayManageMfa((int)$groupRow['id']) && empty($_SESSION['bm_mfaSetupRequired']))
	$prefsItems['mfa'] = true;
if(BMAppPassword::LiUserMayManage((int)$groupRow['id']) && empty($_SESSION['bm_mfaSetupRequired']))
	$prefsItems['apppasswords'] = true;

function PrefsDone()
{
	$action = isset($_REQUEST['action']) ? $_REQUEST['action'] : 'start';
	if($action === '' || $action === 'start')
		SessionRedirect('prefs.php');
	else
		SessionRedirect('prefs.php?action=' . rawurlencode($action));
}

function _prefsItemsSort($a, $b)
{
	global $lang_user;
	return(strcmp($lang_user[$a], $lang_user[$b]));
}
uksort($prefsItems, '_prefsItemsSort');

$tpl->assign('prefsItems', $prefsItems);
$tpl->assign('prefsImages', $prefsImages);
$tpl->assign('prefsIcons', $prefsIcons);
if(isset($prefsfaIcons)) {
	$tpl->assign('prefsfaIcons', $prefsfaIcons);
}

/**
 * page sidebar
 */
$tpl->assign('pageMenuFile', 'li/prefs.sidebar.tpl');

/**
 * start page
 */
if($_REQUEST['action'] == 'start')
{
	$tpl->assign('pageContent', 'li/prefs.start.tpl');
	$tpl->display('li/index.tpl');
}

/**
 * avatar upload / delete
 */
else if($_REQUEST['action'] == 'avatar' && isset($_REQUEST['do']) && IsPOSTRequest())
{
	CsrfEnforceOnPost();

	if($_REQUEST['do'] == 'upload')
	{
		$errKey = AvatarHandleUpload('user', (int)$thisUser->_id, $_FILES['avatar_file'] ?? null);
		if($errKey === '')
		{
			$thisUser->SetPref('avatar_source', 'upload');
			$_SESSION['bm_avatarFlash'] = 'ok';
		}
		else
			$_SESSION['bm_avatarFlash'] = $errKey;
	}
	else if($_REQUEST['do'] == 'delete')
	{
		AvatarDeleteCustom('user', (int)$thisUser->_id);
		$thisUser->SetPref('avatar_source', 'initials');
		$_SESSION['bm_avatarFlash'] = 'deleted';
	}

	SessionRedirect('prefs.php?action=common');
}

/**
 * common
 */
else if($_REQUEST['action'] == 'common')
{
	$defaultName			= $userRow['vorname'] . ' ' . $userRow['nachname'];
	$composeDefaults		= @unserialize($thisUser->GetPref('composeDefaults'));
	if(!is_array($composeDefaults))
		$composeDefaults	= array();
	if(!array_key_exists('savecopy', $composeDefaults)) $composeDefaults['savecopy']	= '';
	if(!array_key_exists('priority', $composeDefaults)) $composeDefaults['priority']	= '';
	if(!array_key_exists('signature', $composeDefaults)) $composeDefaults['signature']	= '';
	$loginNotifyAllowed = isset($bm_prefs['login_notify_li']) && $bm_prefs['login_notify_li'] == 'yes'
		&& MfaGroupOption((int)$groupRow['id'], 'login_notify', 'no') == 'yes';
	// save?
	if(isset($_REQUEST['do']) && $_REQUEST['do']=='save'
		&& IsPOSTRequest())
	{
		if($_REQUEST['absendername'] == $defaultName)
			$_REQUEST['absendername'] = '';
		$notifyLoginNewIp = (!isset($userRow['notify_login_new_ip']) || $userRow['notify_login_new_ip'] == 'yes');
		if($loginNotifyAllowed)
			$notifyLoginNewIp = isset($_REQUEST['notify_login_new_ip']);
		$thisUser->UpdateCommonSettings(isset($_REQUEST['in_refresh_active']) ? max(15, (int)$_REQUEST['in_refresh']) : 0,
			isset($_REQUEST['soforthtml']),
			(int)$_REQUEST['c_firstday'],
			$_REQUEST['datumsformat'],
			$_REQUEST['absendername'],
			(int)$_REQUEST['defaultSender'],
			$_REQUEST['re'],
			$_REQUEST['fwd'],
			isset($_REQUEST['mail2sms']),
			isset($_REQUEST['forward']),
			$groupRow['forward'] == 'yes' ? EncodeEMail($_REQUEST['forward_to']) : '',
			isset($_REQUEST['forward_delete']),
			isset($_REQUEST['preview']),
			isset($_REQUEST['conversation_view']),
			isset($_REQUEST['newsletter_optin']),
			isset($_REQUEST['plaintext_courier']),
			isset($_REQUEST['reply_quote']),
			isset($_REQUEST['hotkeys']),
			isset($_REQUEST['attcheck']),
			isset($_REQUEST['search_details_default']),
			$_REQUEST['preferred_language'],
			isset($_REQUEST['notify_sound']),
			isset($_REQUEST['notify_email']),
			isset($_REQUEST['notify_birthday']),
			$notifyLoginNewIp,
			isset($_REQUEST['auto_save_drafts']),
			$_REQUEST['auto_save_drafts_interval']);
		if(!empty($_REQUEST['preferred_language']))
			$_SESSION['bm_sessionLanguage'] = $_REQUEST['preferred_language'];
		else
			unset($_SESSION['bm_sessionLanguage']);
		if($groupRow['smime'] == 'yes')
		{
			$thisUser->SetPref('smimeSign', isset($_REQUEST['smimeSign']));
			$thisUser->SetPref('smimeEncrypt', isset($_REQUEST['smimeEncrypt']));
		}
		$thisUser->SetPref('webdisk_hideHidden', isset($_REQUEST['webdisk_hidehidden']));
		$thisUser->SetPref('autosend_dn', isset($_REQUEST['autosend_dn']));
		$thisUser->SetPref('linesep', isset($_REQUEST['linesep']));
		$thisUser->SetPref('avatar_source', AvatarNormalizeSource(isset($_REQUEST['avatar_source']) ? $_REQUEST['avatar_source'] : 'initials'));
		$composeDefaults = isset($_REQUEST['composeDefaults']) && is_array($_REQUEST['composeDefaults'])
			? $_REQUEST['composeDefaults']
			: array();
		$thisUser->SetPref('composeDefaults', serialize($composeDefaults));

		if (!class_exists('BMPush', false)) {
			include B1GMAIL_DIR.'serverlib/push.class.php';
		}
		if (BMPush::isEnabled() && isset($_REQUEST['push_prefs_save'])) {
			$existing = BMPush::getUserPushPrefs($thisUser->_id);
			$subCount = BMPush::countSubscriptions(BMPush::AREA_USER, $thisUser->_id);
			$postTypes = isset($_REQUEST['push_type']) && is_array($_REQUEST['push_type'])
				? $_REQUEST['push_type']
				: [];
			BMPush::setUserPushPrefs($thisUser->_id, [
				'enabled' => !empty($existing['enabled']) || $subCount > 0,
				'types' => BMPush::pushTypesFromPost($postTypes),
			]);
		}

		PrefsDone();
	}

	// assign prefs
	$tpl->assign('composeDefaults',		$composeDefaults);
	$tpl->assign('allownewsoptout', 	$groupRow['allow_newsletter_optout']);
	$tpl->assign('newsletter_optin', 	$userRow['newsletter_optin']);
	$tpl->assign('preview',				$userRow['preview']);
	$tpl->assign('mail2sms', 			$userRow['mail2sms']);
	$tpl->assign('forward', 			$userRow['forward']);
	$tpl->assign('forward_to', 			$userRow['forward_to']);
	$tpl->assign('forward_delete',	 	$userRow['forward_delete']);
	$tpl->assign('in_refresh', 			(int)$userRow['in_refresh']);
	$tpl->assign('soforthtml', 			$userRow['soforthtml']);
	$tpl->assign('datumsformat', 		$userRow['datumsformat']);
	$tpl->assign('c_firstday', 			$userRow['c_firstday']);
	$tpl->assign('defaultSender',	 	$userRow['defaultSender']);
	$tpl->assign('re', 					$userRow['re']);
	$tpl->assign('fwd', 				$userRow['fwd']);
	$tpl->assign('conversation_view', 	$userRow['conversation_view']);
	$tpl->assign('preferred_language',	$userRow['preferred_language']);
	$tpl->assign('absendername', 		trim($userRow['absendername']) != '' ? $userRow['absendername'] : $defaultName);
	$tpl->assign('plaintext_courier', 	$userRow['plaintext_courier']);
	$tpl->assign('smimeSign',			$thisUser->GetPref('smimeSign'));
	$tpl->assign('smimeEncrypt',		$thisUser->GetPref('smimeEncrypt'));
	$tpl->assign('reply_quote',			$userRow['reply_quote']);
	$tpl->assign('hotkeys',				$thisUser->GetPref('hotkeys'));
	$tpl->assign('webdisk_hidehidden',	$thisUser->GetPref('webdisk_hidehidden'));
	$tpl->assign('attcheck',			$userRow['attcheck']);
	$tpl->assign('autosend_dn',			$thisUser->GetPref('autosend_dn'));
	$tpl->assign('linesep',				$thisUser->GetPref('linesep'));
	$avatarSource = AvatarGetUserSource($thisUser);
	$tpl->assign('avatar_source',		$avatarSource);
	$tpl->assign('avatarDisplayMode',	AvatarResolveDisplayMode($avatarSource, 'user', (int)$thisUser->_id));
	$tpl->assign('avatarHasCustom',		AvatarHasCustomImage('user', (int)$thisUser->_id));
	$tpl->assign('avatarError',			'');
	$tpl->assign('avatarMessage',		'');
	if(isset($_SESSION['bm_avatarFlash']))
	{
		$flash = $_SESSION['bm_avatarFlash'];
		unset($_SESSION['bm_avatarFlash']);
		if($flash === 'ok')
			$tpl->assign('avatarMessage', $lang_user['avatar_upload_ok']);
		else if($flash === 'deleted')
			$tpl->assign('avatarMessage', $lang_user['avatar_delete_ok']);
		else if(isset($lang_user[$flash]))
			$tpl->assign('avatarError', $lang_user[$flash]);
	}
	$tpl->assign('notifySound', 		$userRow['notify_sound'] == 'yes');
	$tpl->assign('notifyEMail', 		$userRow['notify_email'] == 'yes');
	$tpl->assign('notifyBirthday', 		$userRow['notify_birthday'] == 'yes');
	$tpl->assign('loginNotifyAllowed',	$loginNotifyAllowed);
	$tpl->assign('notifyLoginNewIp',	!isset($userRow['notify_login_new_ip']) || $userRow['notify_login_new_ip'] == 'yes');
	if (!class_exists('BMPush', false)) {
		include B1GMAIL_DIR.'serverlib/push.class.php';
	}
	$tpl->assign('bmPushEnabled', BMPush::isEnabled());
	if (BMPush::isEnabled()) {
		$pushPrefs = BMPush::getUserPushPrefs($thisUser->_id);
		$tpl->assign('bmPushSubscribed', !empty($pushPrefs['enabled']));
		$tpl->assign('bmPushTypes', BMPush::getPushTypes(BMPush::AREA_USER));
		$tpl->assign('bmPushTypePrefs', BMPush::getPushTypePrefsForUi($thisUser->_id));
	}
	$tpl->assign('autoSaveDrafts',		$userRow['auto_save_drafts'] == 'yes');
	$tpl->assign('autoSaveDraftsInterval', max($bm_prefs['min_draft_save_interval'], $userRow['auto_save_drafts_interval']));

	// display
	$tpl->assign('availableLanguages', 	GetAvailableLanguages());
	$tpl->assign('signatures',			$thisUser->GetSignatures());
	$tpl->assign('dropdownFolderList',	$mailbox->GetDropdownFolderList(-1, $null));
	$tpl->assign('smimeAllowed',		$groupRow['smime'] == 'yes');
	$tpl->assign('mail2smsAllowed', 	$groupRow['mail2sms'] == 'yes');
	$tpl->assign('forwardingAllowed', 	$groupRow['forward'] == 'yes');
	$tpl->assign('draftAutoSaveAllowed',$groupRow['auto_save_drafts'] == 'yes');
	$tpl->assign('fullWeekdays',		$lang_user['full_weekdays']);
	$tpl->assign('possibleSenders', 	$thisUser->GetPossibleSenders());
	$tpl->assign('pageContent', 		'li/prefs.common.tpl');
	$tpl->assign('activeItem',			'common');
	$tpl->display('li/index.tpl');
}

/**
 * contact
 */
else if($_REQUEST['action'] == 'contact')
{
	// save?
	if(isset($_REQUEST['do']) && $_REQUEST['do']=='save' && IsPOSTRequest())
	{
		$invalidFields = array();
		$errorInfo = '';

		//
		// check fields
		//

		$userRow['vorname'] = trim($_POST['vorname']);
		if(strlen($userRow['vorname']) < 2)
			$invalidFields[] = 'vorname';

		$userRow['nachname'] = $_POST['nachname'];
		if(strlen($userRow['nachname']) < 2)
			$invalidFields[] = 'nachname';

		// firma + taxid
		$userRow['company'] = trim($_POST['company']);
		$userRow['taxid'] = trim($_POST['taxid']);

		// salutation
		if($bm_prefs['f_anrede'] != 'n')
		{
			$userRow['anrede'] = trim($_POST['salutation']);
			if((!in_array($userRow['anrede'], array('herr', 'frau')) && $bm_prefs['f_anrede'] == 'p')
			   || ($bm_prefs['f_anrede'] == 'v' && !in_array($userRow['anrede'], array('herr', 'frau', ''))))
				$invalidFields[] = 'salutation';
		}
		else
			$userRow['anrede'] = '';

		// 'strasse'-group
		if($bm_prefs['f_strasse'] != 'n')
		{
			// street
			$userRow['strasse'] = trim($_POST['strasse']);
			if((strlen($userRow['strasse']) < 3) && (strlen($userRow['strasse']) > 0 || $bm_prefs['f_strasse'] == 'p'))
				$invalidFields[] = 'strasse';

			// no
			$userRow['hnr'] = trim($_POST['hnr']);
			if((strlen($userRow['hnr']) < 1) && (strlen($userRow['hnr']) > 0 || $bm_prefs['f_strasse'] == 'p'))
				$invalidFields[] = 'hnr';

			// zip
			$userRow['plz'] = trim($_POST['plz']);
			if((strlen($userRow['plz']) < 3) && (strlen($userRow['plz']) > 0 || $bm_prefs['f_strasse'] == 'p'))
				$invalidFields[] = 'plz';

			// city
			$userRow['ort'] = trim($_POST['ort']);
			if((strlen($userRow['ort']) < 3) && (strlen($userRow['ort']) > 0 || $bm_prefs['f_strasse'] == 'p'))
				$invalidFields[] = 'ort';

			// country
			$userRow['land'] = (int)$_POST['land'];

			// zip/city check?
			if(!in_array('plz', $invalidFields)
				&& !in_array('ort', $invalidFields)
				&& $bm_prefs['plz_check'] == 'yes'
				&& !ZIPCheck($userRow['plz'], $userRow['ort'], $userRow['land']))
			{
				$invalidFields[] = 'plz';
				$invalidFields[] = 'ort';
				$errorInfo .= ' ' . $lang_user['plzerror'];
			}
		}

		// 'telefon'-field
		if($bm_prefs['f_telefon'] != 'n')
		{
			$userRow['tel'] = trim($_POST['tel']);
			if((strlen($userRow['tel']) < 5) && (strlen($userRow['tel']) > 0 || $bm_prefs['f_telefon'] == 'p'))
				$invalidFields[] = 'tel';
		}

		// 'fax'-field
		if($bm_prefs['f_fax'] != 'n')
		{
			$userRow['fax'] = trim($_POST['fax']);
			if((strlen($userRow['fax']) < 5) && (strlen($userRow['fax']) > 0 || $bm_prefs['f_fax'] == 'p'))
				$invalidFields[] = 'fax';
		}

		// 'altmail'-field
		if($bm_prefs['f_alternativ'] != 'n')
		{
			$userRow['altmail'] = trim($_POST['altmail']);
			if((strlen($userRow['altmail']) > 0 || $bm_prefs['f_alternativ'] == 'p') && (!BMUser::AddressValid($userRow['altmail'], false) || AltMailLocked($userRow['altmail']) || ($bm_prefs['alt_check'] == 'yes' && !ValidateMailAddress($userRow['altmail']))))
			{
				$invalidFields[] = 'altmail';
			}
			else
			{
				if($bm_prefs['check_double_altmail'] == 'yes'
						&& strlen($userRow['altmail']) > 0)
				{
					$res = $db->Query('SELECT COUNT(*) FROM {pre}users WHERE `altmail`=? AND `id`!=?',
									  $userRow['altmail'],
									  $userRow['id']);
					list($altMailCount) = $res->FetchArray(MYSQLI_NUM);
					$res->Free();

					if($altMailCount > 0)
					{
						$invalidFields[] = 'altmail';
						$errorInfo .= ' ' . $lang_user['doublealtmail'];
					}
				}
			}
		}

		// profile fields
		$suProfile = array();
		if(strlen($userRow['profilfelder']) > 2)
		{
			$suProfile = @unserialize($userRow['profilfelder']);
			if(!is_array($suProfile))
				$suProfile = array();
		}
		$res = $db->Query('SELECT id,rule,pflicht,typ FROM {pre}profilfelder WHERE show_li=\'yes\'');
		while($row = $res->FetchArray())
		{
			$feld_ok = false;
			$feld_name = 'field_' . $row['id'];
			switch($row['typ'])
			{
			case FIELD_CHECKBOX:
				$feld_ok = true;
				$suProfile[$row['id']] = isset($_POST[$feld_name]);
				break;
			case FIELD_DROPDOWN:
				$feld_ok = true;
				if($feld_ok)
					$suProfile[$row['id']] = $_POST[$feld_name];
				break;
			case FIELD_RADIO:
				$feld_ok = isset($_POST[$feld_name]);
				if($feld_ok)
					$suProfile[$row['id']] = $_POST[$feld_name];
				break;
			case FIELD_TEXT:
				$feld_ok = (trim($row['rule']) == '') || (preg_match('/'.$row['rule'].'/', $_POST[$feld_name]));
				if(isset($_POST[$feld_name]))
					$suProfile[$row['id']] = $_POST[$feld_name];
				break;
			case FIELD_DATE:
				$feld_ok = !empty($_POST[$feld_name.'Day'])
							&& !empty($_POST[$feld_name.'Month'])
							&& !empty($_POST[$feld_name.'Year'])
							&& $_POST[$feld_name.'Day'] != '--'
							&& $_POST[$feld_name.'Month'] != '--'
							&& $_POST[$feld_name.'Year'] != '--'
							&& CheckDateValidity(mktime(0, 0, 0, $_POST[$feld_name.'Month'], $_POST[$feld_name.'Day'], $_POST[$feld_name.'Year']), $row['rule']);
				if($feld_ok)
				{
					$suProfile[$row['id']] = sprintf('%04d-%02d-%02d',
						$_POST[$feld_name.'Year'],
						$_POST[$feld_name.'Month'],
						$_POST[$feld_name.'Day']);
				}
				break;
			}
			if(($row['pflicht']=='yes' || (isset($_POST[$feld_name]) && strlen($_POST[$feld_name]) > 0)) && (!$feld_ok))
			{
				if($row['typ'] != FIELD_DATE)
				{
					$invalidFields[] = $feld_name;
				}
				else
				{
					$invalidFields[] = $feld_name . 'Day';
					$invalidFields[] = $feld_name . 'Month';
					$invalidFields[] = $feld_name . 'Year';
				}
			}
		}
		$res->Free();

		// 'mail2sms_nummer'-field
		if($bm_prefs['f_mail2sms_nummer'] != 'n')
		{
			$oldNo = $userRow['mail2sms_nummer'];
			$userRow['mail2sms_nummer'] = SmartyCellphoneNo('mail2sms_nummer');

			if((strlen($userRow['mail2sms_nummer']) < 6) && (strlen($userRow['mail2sms_nummer']) > 0 || $bm_prefs['f_mail2sms_nummer'] == 'p'))
			{
				if(trim($groupRow['sms_pre']) != '')
				{
					$invalidFields[] = 'mail2sms_nummer_pre';
					$invalidFields[] = 'mail2sms_nummer_no';
				}
				else
				{
					$invalidFields[] = 'mail2sms_nummer';
				}
			}
			else
			{
				$noInvalid = false;
				if($bm_prefs['check_double_cellphone'] == 'yes'
						&& strlen($userRow['mail2sms_nummer']) > 0)
				{
					$res = $db->Query('SELECT COUNT(*) FROM {pre}users WHERE `mail2sms_nummer`=? AND `id`!=?',
									  $userRow['mail2sms_nummer'],
									  $userRow['id']);
					list($mobileNrCount) = $res->FetchArray(MYSQLI_NUM);
					$res->Free();

					if($mobileNrCount > 0)
					{
						$invalidFields[] = 'mail2sms_nummer';
						$errorInfo .= ' ' . $lang_user['doublecellphone'];
						$noInvalid = true;
					}
				}

				// valid?
				if(!$noInvalid)
				{
					if($userRow['mail2sms_nummer'] != '' && trim($groupRow['sms_pre']) != '')
					{
						$ok = false;
						$entries = explode(':', $groupRow['sms_pre']);
						foreach($entries as $entry)
							if(substr($userRow['mail2sms_nummer'], 0, strlen($entry)) == $entry)
								$ok = true;

						if(!$ok)
						{
							$invalidFields[] = 'mail2sms_nummer_pre';
							$invalidFields[] = 'mail2sms_nummer_no';
						}
					}

					// a number that was just typed must be one that can exist (unchanged old numbers are left alone)
					if($userRow['mail2sms_nummer'] != ''
						&& trim($userRow['mail2sms_nummer']) != trim($oldNo)
						&& !CellphoneNoPlausible($userRow['mail2sms_nummer']))
					{
						if(trim($groupRow['sms_pre']) != '')
						{
							$invalidFields[] = 'mail2sms_nummer_pre';
							$invalidFields[] = 'mail2sms_nummer_no';
						}
						else
						{
							$invalidFields[] = 'mail2sms_nummer';
						}
						$errorInfo .= ' ' . $lang_user['invalidcellphone'];
					}
				}
			}

			// changed?
			if((trim($userRow['mail2sms_nummer']) != trim($oldNo) || ($userRow['sms_validation'] == 0 && $userRow['sms_validation_time']  == 0 && $groupRow['smsvalidation'] == 'yes'))
				&& trim($userRow['mail2sms_nummer']) != '')
			{
				// allow validation every 24 hours only
				if($groupRow['smsvalidation'] == 'yes'
					&& $userRow['sms_validation_time'] > time()-TIME_ONE_DAY)
				{
					if(trim($groupRow['sms_pre']) != '')
					{
						$invalidFields[] = 'mail2sms_nummer_pre';
						$invalidFields[] = 'mail2sms_nummer_no';
					}
					else
					{
						$invalidFields[] = 'mail2sms_nummer';
					}

					$errorInfo .= ' ' . $lang_user['val24error'];
				}
			}
		}

		// no web addresses in names and other text fields
		$webFields = webAddressFields($_POST,
			array('vorname', 'nachname', 'company', 'taxid', 'strasse', 'hnr', 'plz', 'ort', 'tel', 'fax'),
			array('vorname', 'nachname'));
		if(count($webFields) > 0)
		{
			$invalidFields = array_merge($invalidFields, $webFields);
			$errorInfo    .= ' ' . $lang_user['nowebaddress'];
		}

		// go on
		if(count($invalidFields) > 0)
		{
			// errors => mark fields red and show form again
			$tpl->assign('errorStep', true);
			$tpl->assign('errorInfo', $lang_user['checkfields'] . $errorInfo);
			$tpl->assign('invalidFields', $invalidFields);
		}
		else
		{
			$thisUser->UpdateContactData($userRow, $suProfile);
			PrefsDone();
		}
	}

	// contact data
	$tpl->assign('anrede',				$userRow['anrede']);
	$tpl->assign('vorname',				$userRow['vorname']);
	$tpl->assign('nachname',			$userRow['nachname']);
	$tpl->assign('strasse',				$userRow['strasse']);
	$tpl->assign('hnr',					$userRow['hnr']);
	$tpl->assign('plz',					$userRow['plz']);
	$tpl->assign('ort',					$userRow['ort']);
	$tpl->assign('land',				$userRow['land']);
	$tpl->assign('tel',					$userRow['tel']);
	$tpl->assign('fax',					$userRow['fax']);
	$tpl->assign('altmail',				$userRow['altmail']);
	$tpl->assign('mail2sms_nummer',		$userRow['mail2sms_nummer']);
	$tpl->assign('company',				$userRow['company']);
	$tpl->assign('taxid',				$userRow['taxid']);

	// profile fields
	$profileFields = array();
	$profileData = array();
	if(strlen($userRow['profilfelder']) > 2)
	{
		$profileData = @unserialize($userRow['profilfelder']);
		if(!is_array($profileData))
			$profileData = array();
	}
	$res = $db->Query('SELECT id,pflicht,typ,feld,extra FROM {pre}profilfelder WHERE show_li=\'yes\' ORDER BY feld ASC');
	while($row = $res->FetchArray())
		$profileFields[] = array(
			'id'		=> $row['id'],
			'title'		=> $row['feld'],
			'needed'	=> $row['pflicht']=='yes',
			'type'		=> $row['typ'],
			'extra'		=> explode(',', $row['extra']),
			'value'		=> isset($profileData[$row['id']]) ? $profileData[$row['id']] : false
		);
	$res->Free();

	// required fields
	$tpl->assign('f_anrede', 			$bm_prefs['f_anrede']);
	$tpl->assign('f_strasse', 			$bm_prefs['f_strasse']);
	$tpl->assign('f_telefon', 			$bm_prefs['f_telefon']);
	$tpl->assign('f_fax', 				$bm_prefs['f_fax']);
	$tpl->assign('f_alternativ', 		$bm_prefs['f_alternativ']);
	$tpl->assign('f_mail2sms_nummer', 	$bm_prefs['f_mail2sms_nummer']);

	// display
	$tpl->assign('profileFields',		$profileFields);
	$tpl->assign('countryList',			CountryList());
	$tpl->assign('pageContent',			'li/prefs.contact.tpl');
	$tpl->assign('activeItem',			'contact');
	$tpl->display('li/index.tpl');
}

/**
 * coupons
 */
else if($_REQUEST['action'] == 'coupons'
		&& isset($prefsItems['coupons']))
{
	$tpl->assign('activeItem',		'coupons');

	//
	// form
	//
	if(!isset($_REQUEST['do']))
	{
		// display
		$tpl->assign('pageContent',		'li/prefs.coupons.tpl');
		$tpl->display('li/index.tpl');
	}

	//
	// redeem
	//
	else if($_REQUEST['do'] == 'redeem' && IsPOSTRequest())
	{
		if($thisUser->RedeemCoupon($_REQUEST['code'], 'loggedin'))
		{
			// success
			$tpl->assign('title', $lang_user['redeemcoupon']);
			$tpl->assign('msg', $lang_user['couponok']);
			$tpl->assign('backLink', SessionUrl('prefs.php'));
			$tpl->assign('pageContent', 'li/msg.tpl');
		}
		else
		{
			// failed
			$couponMsg = $lang_user['couponerror'];
			if(BMUser::CouponHasPaccDiscount(trim((string)$_REQUEST['code']))
				&& !empty($lang_user['pacc_coupon_at_order']))
				$couponMsg = $lang_user['pacc_coupon_at_order'];
			$tpl->assign('msg', $couponMsg);
			$tpl->assign('pageContent', 'li/error.tpl');
		}

		$tpl->display('li/index.tpl');
	}
}

/**
 * filters
 */
else if($_REQUEST['action'] == 'filters'
		&& isset($prefsItems['filters']))
{
	$tpl->assign('activeItem',		'filters');

	//
	// edit
	//
	if(isset($_REQUEST['do']) && $_REQUEST['do'] == 'edit'
		&& isset($_REQUEST['id']))
	{
		$filter = $thisUser->GetFilter((int)$_REQUEST['id']);

		if($filter !== false)
		{
			// page output
			$tpl->assign('filter', $filter);
			$tpl->assign('pageContent', 'li/prefs.filters.edit.tpl');
			$tpl->display('li/index.tpl');
		}
	}

	//
	// add
	//
	else if(isset($_REQUEST['do']) && $_REQUEST['do'] == 'add')
	{
		// page output
		$tpl->assign('pageContent', 'li/prefs.filters.add.tpl');
		$tpl->display('li/index.tpl');
	}

	//
	// save filter
	//
	else if(isset($_REQUEST['do']) && $_REQUEST['do'] == 'saveFilter'
			&& isset($_REQUEST['id'])
			&& IsPOSTRequest())
	{
		$thisUser->UpdateFilter((int)$_REQUEST['id'],
			$_REQUEST['title'],
			isset($_REQUEST['active']),
			(int)$_REQUEST['link'],
			isset($_REQUEST['flags']) && is_array($_REQUEST['flags'])
				? (int)array_sum($_REQUEST['flags'])
				: 0);
		SessionRedirect('prefs.php?action=filters');
	}

	//
	// edit conditions
	//
	else if(isset($_REQUEST['do']) && $_REQUEST['do'] == 'editConditions'
			&& isset($_REQUEST['id']))
	{
		$filter = $thisUser->GetFilter((int)$_REQUEST['id']);
		if($filter !== false)
		{
			if(isset($_REQUEST['do2']) && $_REQUEST['do2'] == 'save')
			{
				$conditions = $thisUser->GetFilterConditions((int)$_REQUEST['id']);

				// save
				foreach($_POST as $key=>$val)
				{
					if(substr($key, 0, 6) == 'field_')
					{
						$id = substr($key, 6);
						if(isset($conditions[$id]))
						{
							$field = $val;
							$op = 1;

							if(in_array($field, array(10)))
								$val = $_POST['bool_val_'.$id];
							else if($field == 9)
								$val = $_POST['priority_val_'.$id];
							else if($field == 13)
							{
								$op = BMOP_CONTAINS;
								$val = $_POST['att_val_'.$id];
							}
							else
							{
								$op = $_POST['op_'.$id];
								$val = $_POST['text_val_'.$id];
							}

							$thisUser->UpdateFilterCondition($id, (int)$_REQUEST['id'], $field, $op, $val);
						}
					}
				}

				// delete a condition?
				if(count($conditions) > 1)
					foreach($_POST as $key=>$val)
					{
						if(substr($key, 0, 7) == 'remove_')
						{
							$id = substr($key, 7);
							if(isset($conditions[$id]) && count($conditions) > 1)
								$thisUser->DeleteFilterCondition($id, (int)$_REQUEST['id']);
						}
					}

				// add a condition?
				if(isset($_POST['add']))
					$thisUser->AddFilterCondition((int)$_REQUEST['id']);
			}

			$conditions = $thisUser->GetFilterConditions((int)$_REQUEST['id']);
			$tpl->assign('id', (int)$_REQUEST['id']);
			$tpl->assign('conditions', $conditions);
			$tpl->assign('conditionCount', count($conditions));
			$tpl->display('li/prefs.filters.conditions.tpl');
		}
	}

	//
	// edit actions
	//
	else if(isset($_REQUEST['do']) && $_REQUEST['do'] == 'editActions'
			&& isset($_REQUEST['id']))
	{
		$filter = $thisUser->GetFilter((int)$_REQUEST['id']);
		if($filter !== false)
		{
			if(isset($_REQUEST['do2']) && $_REQUEST['do2'] == 'save')
			{
				$actions = $thisUser->GetFilterActions((int)$_REQUEST['id']);

				// save
				foreach($_POST as $key=>$val)
				{
					if(substr($key, 0, 3) == 'op_')
					{
						$id = substr($key, 3);
						if(isset($actions[$id]))
						{
							$op = $val;

							$val = 0;
							$textVal = '';

							if($op == 1)
							{
								$val = $_POST['folder_val_'.$id];
							}
							else if($op == FILTER_ACTION_RESPOND)
							{
								$val = $_POST['draft_val_'.$id];
							}
							else if($op == FILTER_ACTION_FORWARD)
							{
								$textVal = $_POST['mail_val_'.$id];
							}
							else if($op == FILTER_ACTION_SETCOLOR)
							{
								$val = $_POST['color_val_'.$id];
							}

							$thisUser->UpdateFilterAction($id, (int)$_REQUEST['id'], $op, $val, $textVal);
						}
					}
				}

				// delete a action?
				if(count($actions) > 1)
					foreach($_POST as $key=>$val)
					{
						if(substr($key, 0, 7) == 'remove_')
						{
							$id = substr($key, 7);
							if(isset($actions[$id]) && count($actions) > 1)
								$thisUser->DeleteFilterAction($id, (int)$_REQUEST['id']);
						}
					}

				// add a action?
				if(isset($_POST['add']))
					$thisUser->AddFilterAction((int)$_REQUEST['id']);
			}

			$actions = $thisUser->GetFilterActions((int)$_REQUEST['id']);
			$tpl->assign('draftList', $mailbox->GetMailList(FOLDER_DRAFTS, 1, 100, 'betreff', 'ASC'));
			$tpl->assign('dropdownFolderList', $mailbox->GetDropdownFolderList(-1, $null));
			$tpl->assign('id', (int)$_REQUEST['id']);
			$tpl->assign('actions', $actions);
			$tpl->assign('actionCount', count($actions));
			$tpl->assign('forwardingAllowed', 	$groupRow['forward'] == 'yes');
			$tpl->display('li/prefs.filters.actions.tpl');
		}
	}

	//
	// create filter
	//
	else if(isset($_REQUEST['do']) && $_REQUEST['do'] == 'createFilter' && IsPOSTRequest())
	{
		$id = $thisUser->AddFilter($_REQUEST['title'], isset($_REQUEST['active']));

		// redirect to edit form
		SessionRedirect('prefs.php?action=filters&do=edit&id=' . $id);
	}

	//
	// list
	//
	else
	{
		// delete? — F2: CSRF-token required.
		if(isset($_REQUEST['do']) && $_REQUEST['do'] == 'delete'
			&& isset($_REQUEST['id']))
		{
			CsrfEnforceOnStateChange();
			$thisUser->DeleteFilter((int)$_REQUEST['id']);
		}

		// mass delete? — F2: CSRF-token required.
		else if(isset($_REQUEST['do']) && $_REQUEST['do'] == 'action'
				&& isset($_REQUEST['do2']) && $_REQUEST['do2'] == 'delete')
		{
			CsrfEnforceOnStateChange();
			foreach($_POST as $key=>$val)
				if(substr($key, 0, 7) == 'filter_')
				{
					$id = (int)substr($key, 7);
					$thisUser->DeleteFilter($id);
				}
		}

		// up?
		else if(isset($_REQUEST['up']))
		{
			$thisUser->MoveFilter((int)$_REQUEST['up'], -1);
		}

		// down?
		else if(isset($_REQUEST['down']))
		{
			$thisUser->MoveFilter((int)$_REQUEST['down'], 1);
		}

		$sortColumns = array('orderpos', 'title', 'applied', 'active');

		// get sort info
		$sortColumn = (isset($_REQUEST['sort']) && in_array($_REQUEST['sort'], $sortColumns))
						? $_REQUEST['sort']
						: 'orderpos';
		$sortOrder = (isset($_REQUEST['order']) && in_array($_REQUEST['order'], array('asc', 'desc')))
						? $_REQUEST['order']
						: 'asc';
		$sortOrderFA = ($sortOrder=="desc")?'fa-arrow-down': 'fa-arrow-up';

		// filter list
		$filterList = $thisUser->GetFilters($sortColumn, $sortOrder);

		// page output
		$tpl->assign('filterList', $filterList);
		$tpl->assign('sortColumn', $sortColumn);
		$tpl->assign('sortOrder', $sortOrderFA);
		$tpl->assign('sortOrderInv', $sortOrder == 'asc' ? 'desc' : 'asc');
		$tpl->assign('pageContent', 'li/prefs.filters.tpl');
		$tpl->display('li/index.tpl');
	}
}

/**
 * antivirus
 */
else if($_REQUEST['action'] == 'antivirus'
		&& isset($prefsItems['antivirus']))
{
	if(isset($_REQUEST['do']) && $_REQUEST['do'] == 'save' && IsPOSTRequest())
	{
		$thisUser->SetAntivirusSettings(isset($_REQUEST['virusfilter']),
			$_REQUEST['virusaction']);
		PrefsDone();
	}

	// page output
	$tpl->assign('virusFilter', $userRow['virusfilter'] == 'yes');
	$tpl->assign('virusAction', $userRow['virusaction']);
	$tpl->assign('dropdownFolderList', $mailbox->GetDropdownFolderList(-1, $null));
	$tpl->assign('pageContent', 'li/prefs.antivirus.tpl');
	$tpl->assign('activeItem',	'antivirus');
	$tpl->display('li/index.tpl');
}

/**
 * antispam
 */
else if($_REQUEST['action'] == 'antispam'
		&& isset($prefsItems['antispam']))
{
	if(isset($_REQUEST['do']) && $_REQUEST['do'] == 'resetDB'
		&& IsPOSTRequest())
	{
		$thisUser->ResetSpamIndex();
	}
	else if(isset($_REQUEST['do']) && $_REQUEST['do'] == 'save' && IsPOSTRequest())
	{
		$thisUser->SetAntispamSettings(isset($_REQUEST['spamfilter']),
			$_REQUEST['spamaction'],
			isset($_REQUEST['unspamme']),
			isset($_REQUEST['bayes_border']) ? (int)$_REQUEST['bayes_border'] : false,
			isset($_REQUEST['addressbook_nospam']));
		PrefsDone();
	}

	// filter
	if($bm_prefs['bayes_mode'] == 'local')
		$tpl->assign('dbEntries', $thisUser->GetSpamIndexSize());
	$tpl->assign('localMode', $bm_prefs['bayes_mode'] == 'local');
	$tpl->assign('bayes_border', $userRow['bayes_border']);

	// page output
	$tpl->assign('spamFilter', $userRow['spamfilter'] == 'yes');
	$tpl->assign('unspamMe', $userRow['unspamme'] == 'yes');
	$tpl->assign('addressbookNoSpam', $userRow['addressbook_nospam'] == 'yes');
	$tpl->assign('spamAction', $userRow['spamaction']);
	$tpl->assign('dropdownFolderList', $mailbox->GetDropdownFolderList(-1, $null));
	$tpl->assign('pageContent', 'li/prefs.antispam.tpl');
	$tpl->assign('activeItem', 'antispam');
	$tpl->display('li/index.tpl');
}

/**
 * autoresponder
 */
else if($_REQUEST['action'] == 'autoresponder'
		&& isset($prefsItems['autoresponder']))
{
	if(isset($_REQUEST['do']) && $_REQUEST['do'] == 'save' && IsPOSTRequest())
	{
		$thisUser->SetAutoresponder(isset($_REQUEST['active']),
			$_REQUEST['betreff'],
			$_REQUEST['mitteilung']);
		PrefsDone();
	}

	// fetch info
	list($active, $subject, $text) = $thisUser->GetAutoresponder();

	// page output
	$tpl->assign('active', $active);
	$tpl->assign('betreff', $subject);
	$tpl->assign('mitteilung', $text);
	$tpl->assign('pageContent', 'li/prefs.autoresponder.tpl');
	$tpl->assign('activeItem', 'autoresponder');
	$tpl->display('li/index.tpl');
}

/**
 * signatures
 */
else if($_REQUEST['action'] == 'signatures')
{
	$tpl->assign('activeItem', 'signatures');

	//
	// add
	//
	if(isset($_REQUEST['do']) && $_REQUEST['do'] == 'add')
	{
		$tpl->assign('pageContent', 'li/prefs.signatures.edit.tpl');
		$tpl->display('li/index.tpl');
	}

	//
	// create signature
	//
	else if(isset($_REQUEST['do']) && $_REQUEST['do'] == 'createSignature' && IsPOSTRequest())
	{
		$id = $thisUser->AddSignature($_REQUEST['titel'],
			$_REQUEST['text'],
			$_REQUEST['html']);
		SessionRedirect('prefs.php?action=signatures');
	}

	//
	// edit
	//
	else if(isset($_REQUEST['do']) && $_REQUEST['do'] == 'edit'
		&& isset($_REQUEST['id']))
	{
		$signature = $thisUser->GetSignature((int)$_REQUEST['id']);

		if($signature !== false)
		{
			// page output
			$tpl->assign('signature', $signature);
			$tpl->assign('lineSep', $thisUser->GetPref('linesep'));
			$tpl->assign('pageContent', 'li/prefs.signatures.edit.tpl');
			$tpl->display('li/index.tpl');
		}
	}

	//
	// save signature
	//
	else if(isset($_REQUEST['do']) && $_REQUEST['do'] == 'saveSignature'
		&& isset($_REQUEST['id'])
		&& IsPOSTRequest())
	{
		$id = $thisUser->UpdateSignature($_REQUEST['id'],
			$_REQUEST['titel'],
			$_REQUEST['text'],
			$_REQUEST['html']);
		SessionRedirect('prefs.php?action=signatures');
	}

	//
	// list
	//
	else
	{
		// delete? — F2: CSRF-token required.
		if(isset($_REQUEST['do']) && $_REQUEST['do'] == 'delete'
			&& isset($_REQUEST['id']))
		{
			CsrfEnforceOnStateChange();
			$thisUser->DeleteSignature((int)$_REQUEST['id']);
		}

		// mass delete? — F2: CSRF-token required.
		else if(isset($_REQUEST['do']) && $_REQUEST['do'] == 'action'
				&& isset($_REQUEST['do2']) && $_REQUEST['do2'] == 'delete')
		{
			CsrfEnforceOnStateChange();
			foreach($_POST as $key=>$val)
				if(substr($key, 0, 10) == 'signature_')
				{
					$id = (int)substr($key, 10);
					$thisUser->DeleteSignature($id);
				}
		}

		$tpl->assign('signatureList', $thisUser->GetSignatures());
		$tpl->assign('pageContent', 'li/prefs.signatures.tpl');
		$tpl->display('li/index.tpl');
	}
}

/**
 * aliases
 */
else if($_REQUEST['action'] == 'aliases'
		&& isset($prefsItems['aliases']))
{
	$domainList = GetDomainList('aliases');
	if(trim($groupRow['saliase']) != '')
		$domainList = array_merge($domainList, explode(':', $groupRow['saliase']));
	if(trim($userRow['saliase']) != '')
		$domainList = array_merge($domainList, explode(':', $userRow['saliase']));

	//
	// add
	//
	if(isset($_REQUEST['do']) && $_REQUEST['do'] == 'add')
	{
		$tpl->assign('senderAliases', $groupRow['sender_aliases'] == 'yes');
		$tpl->assign('domainList', $domainList);
		$tpl->assign('pageContent', 'li/prefs.aliases.add.tpl');
		$tpl->display('li/index.tpl');
	}

	//
	// edit
	//
	else if(isset($_REQUEST['do']) && $_REQUEST['do'] == 'edit' && isset($_REQUEST['id']))
	{
		$aliases = $thisUser->GetAliases();
		$alias = $aliases[(int)$_REQUEST['id']];
		$tpl->assign('alias', $alias);
		$tpl->assign('pageContent', 'li/prefs.aliases.edit.tpl');
		$tpl->display('li/index.tpl');
	}

	//
	// create
	//
	else if(isset($_REQUEST['do']) && $_REQUEST['do'] == 'create'
			&& IsPOSTRequest())
	{
		if(count($thisUser->GetAliases()) < $groupRow['aliase'])
		{
			$typ = (int)$_REQUEST['typ'];

			//
			// internal alias
			//
			if($typ == (ALIAS_SENDER|ALIAS_RECIPIENT))
			{
				$emailAddress = $_REQUEST['email_local'] . '@' . $_REQUEST['email_domain'];
				if(in_array($_REQUEST['email_domain'], $domainList)
					&& BMUser::AddressValid($emailAddress)
					&& BMUser::AddressAvailable($emailAddress)
					&& !BMUser::AddressLocked(trim($_REQUEST['email_local']))
					&& strlen(trim($_REQUEST['email_local'])) >= $bm_prefs['minuserlength'])
				{
					$thisUser->AddAlias($emailAddress, ALIAS_SENDER|ALIAS_RECIPIENT,
					strip_tags($_REQUEST['email_name']),isset($_REQUEST['email_login']) ? 'yes' : 'no');
					SessionRedirect('prefs.php?action=aliases');
				}
				else
				{
					$tpl->assign('title', $lang_user['addalias']);
					$tpl->assign('msg', $lang_user['addresstaken']);
					$tpl->assign('pageContent', 'li/msg.tpl');
				}
			}

			//
			// external alias
			//
			else if($typ == ALIAS_SENDER && $groupRow['sender_aliases'] == 'yes')
			{
				$emailAddress = EncodeSingleEMail(trim($_REQUEST['typ_1_email']));
				if(BMUser::AddressValid($emailAddress, false))
				{
					list(, $emailDomain) = explode('@', strtolower($_REQUEST['typ_1_email']));
					$myDomain = in_array($emailDomain, MyDomains());

					if($myDomain && BMUser::GetID($emailAddress) == 0)
					{
						$tpl->assign('title', $lang_user['addalias']);
						$tpl->assign('msg', $lang_user['addressmustexist']);
						$tpl->assign('pageContent', 'li/msg.tpl');
					}
					else
					{
						$thisUser->AddAlias($emailAddress, ALIAS_SENDER,strip_tags($_REQUEST['typ_1_email_name']));
						$tpl->assign('title', $lang_user['addalias']);
						$tpl->assign('msg', sprintf($lang_user['confirmalias'], DecodeEMail($emailAddress)));
						$tpl->assign('backLink', SessionUrl('prefs.php?action=aliases'));
						$tpl->assign('pageContent', 'li/msg.tpl');
					}
				}
				else
				{
					$tpl->assign('title', $lang_user['addalias']);
					$tpl->assign('msg', $lang_user['addressinvalid']);
					$tpl->assign('pageContent', 'li/msg.tpl');
				}
			}
		}
		else
		{
			$tpl->assign('title', $lang_user['addalias']);
			$tpl->assign('msg', $lang_user['toomanyaliases']);
			$tpl->assign('pageContent', 'li/msg.tpl');
		}

		// display page
		$tpl->display('li/index.tpl');
	}

	//
	// list
	//
	else
	{
		// login flag from the alias list
		if(isset($_REQUEST['do']) && $_REQUEST['do'] == 'toggleLogin'
			&& isset($_REQUEST['id'])
			&& IsPOSTRequest())
		{
			CsrfEnforceOnStateChange();
			$login = (isset($_REQUEST['login']) && $_REQUEST['login'] === 'yes') ? 'yes' : 'no';
			$db->Query('UPDATE {pre}aliase SET `login`=? WHERE `id`=? AND `user`=? AND (`type`&'.(int)ALIAS_RECIPIENT.')!=0 AND (`type`&'.(int)ALIAS_PENDING.')=0',
				$login,
				(int)$_REQUEST['id'],
				(int)$userRow['id']);
			SessionRedirect('prefs.php?action=aliases');
		}
		// update?
		else if(isset($_REQUEST['do']) && $_REQUEST['do'] == 'update'
			&& isset($_REQUEST['id']))
		{
			$db->Query('UPDATE {pre}aliase SET sendername=?,login=? WHERE id=? AND user=?',
			strip_tags($_REQUEST['email_name']),
			isset($_REQUEST['email_login']) ? 'yes' : 'no',
			(int)$_REQUEST['id'],
			$userRow['id']);
		}
		// delete? — F2: CSRF-token required.
		else if(isset($_REQUEST['do']) && $_REQUEST['do'] == 'delete'
			&& isset($_REQUEST['id']))
		{
			CsrfEnforceOnStateChange();
			if($userRow['defaultSender'] == 10+$_REQUEST['id']*2
				|| $userRow['defaultSender'] == 11+$_REQUEST['id']*2)
				$thisUser->SetDefaultSender(1);
			$thisUser->DeleteAlias((int)$_REQUEST['id']);
		}

		// mass delete?
		else if(isset($_REQUEST['do']) && $_REQUEST['do'] == 'action'
				&& isset($_REQUEST['do2']) && $_REQUEST['do2'] == 'delete')
		{
			foreach($_POST as $key=>$val)
				if(substr($key, 0, 6) == 'alias_')
				{
					$id = (int)substr($key, 6);
					if($userRow['defaultSender'] == 10+$id*2
						|| $userRow['defaultSender'] == 11+$id*2)
						$thisUser->SetDefaultSender(1);
					$thisUser->DeleteAlias($id);
				}
		}

		$sortColumns = array('email', 'type', 'login');

		// get sort info
		$sortColumn = (isset($_REQUEST['sort']) && in_array($_REQUEST['sort'], $sortColumns))
						? $_REQUEST['sort']
						: 'email';
		$sortOrder = (isset($_REQUEST['order']) && in_array($_REQUEST['order'], array('asc', 'desc')))
						? $_REQUEST['order']
						: 'asc';
		$sortOrderFA = ($sortOrder=="desc")?'fa-arrow-down': 'fa-arrow-up';

		// alias list
		$aliasList = $thisUser->GetAliases($sortColumn, $sortOrder);

		// page output
		$tpl->assign('allowAdd', count($aliasList) < $groupRow['aliase']);
		$tpl->assign('aliasUsage', sprintf($lang_user['aliasusage'], count($aliasList), $groupRow['aliase']));
		$tpl->assign('aliasList', $aliasList);
		$tpl->assign('sortColumn', $sortColumn);
		$tpl->assign('sortOrder', $sortOrderFA);
		$tpl->assign('sortOrderInv', $sortOrder == 'asc' ? 'desc' : 'asc');
		$tpl->assign('pageContent', 'li/prefs.aliases.tpl');
		$tpl->display('li/index.tpl');
	}
}

/**
 * pop3 accounts
 */
else if($_REQUEST['action'] == 'extpop3')
{
	//
	// add
	//
	if(isset($_REQUEST['do']) && $_REQUEST['do'] == 'add')
	{
		$tpl->assign('dropdownFolderList', $mailbox->GetDropdownFolderList(-1, $null));
		$tpl->assign('pageContent', 'li/prefs.extpop3.edit.tpl');
		$tpl->display('li/index.tpl');
	}

	//
	// create
	//
	else if(isset($_REQUEST['do']) && $_REQUEST['do'] == 'createAccount' && IsPOSTRequest())
	{
		if(count($thisUser->GetPOP3Accounts()) < $groupRow['ownpop3'])
		{
			$_REQUEST['p_host'] = str_replace(array("/", "\\"), '', $_REQUEST['p_host']);
			$_REQUEST['p_user'] = str_replace(array("\n", "\r"), '', $_REQUEST['p_user']);
			$_REQUEST['p_pass'] = str_replace(array("\n", "\r"), '', $_REQUEST['p_pass']);

			// check if the user tries to add his own account (this would create a loop)
			if($groupRow['selfpop3_check'] == 'yes')
			{
				$isOwnAccount = (trim(strtolower($_REQUEST['p_user'])) == strtolower($userRow['email']));
				if(!$isOwnAccount)
				{
					$userAliases = $thisUser->GetAliases();
					foreach($userAliases as $aliasInfo)
					{
						if(($aliasInfo['type'] & ALIAS_RECIPIENT) == 0)
							continue;

						if(trim(strtolower($_REQUEST['p_user'])) == strtolower($aliasInfo['email']))
						{
							$isOwnAccount = true;
							break;
						}
					}
				}
			}
			else
				$isOwnAccount = false;

			if(!$isOwnAccount)
			{
				if(CheckPOP3Login($_REQUEST['p_host'], (int)$_REQUEST['p_port'], $_REQUEST['p_user'], $_REQUEST['p_pass'], isset($_REQUEST['p_ssl'])))
				{
					$thisUser->AddPOP3Account($_REQUEST['p_host'],
						$_REQUEST['p_user'],
						$_REQUEST['p_pass'],
						(int)$_REQUEST['p_target'],
						(int)$_REQUEST['p_port'],
						isset($_REQUEST['p_keep']),
						isset($_REQUEST['p_ssl']));
					SessionRedirect('prefs.php?action=extpop3');
				}
				else
				{
					$tpl->assign('title', $lang_user['addpop3']);
					$tpl->assign('msg', $lang_user['pop3loginerror']);
					$tpl->assign('pageContent', 'li/msg.tpl');
				}
			}
			else
			{
				$tpl->assign('title', $lang_user['addpop3']);
				$tpl->assign('msg', $lang_user['pop3ownerror']);
				$tpl->assign('pageContent', 'li/msg.tpl');
			}
		}
		else
		{
			$tpl->assign('title', $lang_user['addpop3']);
			$tpl->assign('msg', $lang_user['toomanyaccounts']);
			$tpl->assign('pageContent', 'li/msg.tpl');
		}

		// display page
		$tpl->display('li/index.tpl');
	}

	//
	// edit
	//
	else if(isset($_REQUEST['do']) && $_REQUEST['do'] == 'edit'
		&& isset($_REQUEST['id']))
	{
		$account = $thisUser->GetPOP3Account((int)$_REQUEST['id']);

		if($account !== false)
		{
			// page output
			$tpl->assign('account', $account);
			$tpl->assign('dropdownFolderList', $mailbox->GetDropdownFolderList(-1, $null));
			$tpl->assign('pageContent', 'li/prefs.extpop3.edit.tpl');
			$tpl->display('li/index.tpl');
		}
	}

	//
	// save
	//
	else if(isset($_REQUEST['do']) && $_REQUEST['do'] == 'saveAccount'
		&& isset($_REQUEST['id'])
		&& IsPOSTRequest())
	{
		$_REQUEST['p_user'] = str_replace(array("\n", "\r"), '', $_REQUEST['p_user']);
		if(empty($_REQUEST['p_pass'])) {
			$account = $thisUser->GetPOP3Account((int)$_REQUEST['id']);
			$_REQUEST['p_pass'] = $account['p_pass'];
		}
		else {
			$_REQUEST['p_pass'] = str_replace(array("\n", "\r"), '', $_REQUEST['p_pass']);
		}

		if(CheckPOP3Login($_REQUEST['p_host'], (int)$_REQUEST['p_port'], $_REQUEST['p_user'], $_REQUEST['p_pass'], isset($_REQUEST['p_ssl'])))
		{
			$thisUser->UpdatePOP3Account((int)$_REQUEST['id'],
				$_REQUEST['p_host'],
				$_REQUEST['p_user'],
				$_REQUEST['p_pass'],
				(int)$_REQUEST['p_target'],
				(int)$_REQUEST['p_port'],
				isset($_REQUEST['p_keep']),
				isset($_REQUEST['p_ssl']),
				isset($_REQUEST['paused']));
			SessionRedirect('prefs.php?action=extpop3');
		}
		else
		{
			$tpl->assign('title', $lang_user['editpop3']);
			$tpl->assign('msg', $lang_user['pop3loginerror']);
			$tpl->assign('pageContent', 'li/msg.tpl');
		}

		// display page
		$tpl->display('li/index.tpl');
	}

	//
	// list
	//
	else
	{
		// delete? — F2: CSRF-token required.
		if(isset($_REQUEST['do']) && $_REQUEST['do'] == 'delete'
			&& isset($_REQUEST['id']))
		{
			CsrfEnforceOnStateChange();
			$thisUser->DeletePOP3Account((int)$_REQUEST['id']);
		}

		// mass delete? — F2: CSRF-token required.
		else if(isset($_REQUEST['do']) && $_REQUEST['do'] == 'action'
				&& isset($_REQUEST['do2']) && $_REQUEST['do2'] == 'delete')
		{
			CsrfEnforceOnStateChange();
			foreach($_POST as $key=>$val)
				if(substr($key, 0, 5) == 'pop3_')
				{
					$id = (int)substr($key, 5);
					$thisUser->DeletePOP3Account($id);
				}
		}

		$sortColumns = array('p_host', 'p_user', 'last_fetch');

		// get sort info
		$sortColumn = (isset($_REQUEST['sort']) && in_array($_REQUEST['sort'], $sortColumns))
						? $_REQUEST['sort']
						: 'p_user';
		$sortOrder = (isset($_REQUEST['order']) && in_array($_REQUEST['order'], array('asc', 'desc')))
						? $_REQUEST['order']
						: 'asc';
		$sortOrderFA = ($sortOrder=="desc")?'fa-arrow-down': 'fa-arrow-up';

		// account list
		$accountList = $thisUser->GetPOP3Accounts($sortColumn, $sortOrder);

		// page output
		$tpl->assign('allowAdd', count($accountList) < $groupRow['ownpop3']);
		$tpl->assign('accountUsage', sprintf($lang_user['pop3usage'], count($accountList), $groupRow['ownpop3']));
		$tpl->assign('accountList', $accountList);
		$tpl->assign('sortColumn', $sortColumn);
		$tpl->assign('sortOrder', $sortOrderFA);
		$tpl->assign('sortOrderInv', $sortOrder == 'asc' ? 'desc' : 'asc');
		$tpl->assign('pageContent', 'li/prefs.extpop3.tpl');
		$tpl->display('li/index.tpl');
	}
}

/**
 * software
 */
else if($_REQUEST['action'] == 'software' && $tbxRelease)
{
	// download?
	if(isset($_REQUEST['do']) && $_REQUEST['do'] == 'download' && isset($_REQUEST['os'])
		&& isset($tbxRelease[$_REQUEST['os']]))
	{
		$fileName = B1GMAIL_DATA_DIR . $tbxRelease[$_REQUEST['os']];
		header('Pragma: public');
		header('Content-Type: application/octet-stream');
		header('Content-Length: ' . filesize($fileName));
		header(sprintf('Content-Disposition: attachment; filename="%s-Toolbox-%s.%d-%s.%s"',
			preg_replace('/[^a-zA-Z0-9]/', '', $tbxConfig['branding']['serviceTitle']),
			$tbxRow['base_version'],
			$tbxRow['versionid'],
			$_REQUEST['os'],
			$_REQUEST['os'] == 'win' ? 'exe' : 'zip'));
		readfile($fileName);
		exit();
	}

	// get sizes
	$fileSizes = array();
	foreach($tbxRelease as $os=>$fileName)
	{
		$fileName = B1GMAIL_DATA_DIR . $fileName;
		$fileSizes[$os] = @filesize($fileName);
	}

	// page output
	$tpl->assign('introText', sprintf($lang_user['software_intro'],
								HTMLFormat($tbxConfig['branding']['appTitle']),
								HTMLFormat($tbxConfig['branding']['appTitle'])));
	$tpl->assign('releaseFiles', $tbxRelease);
	$tpl->assign('fileSizes', $fileSizes);
	$tpl->assign('verNo', sprintf('%s.%d', $tbxRow['base_version'], $tbxRow['versionid']));
	$tpl->assign('pageContent', 'li/prefs.software.tpl');
	$tpl->display('li/index.tpl');
}

/**
 * faq
 */
else if($_REQUEST['action'] == 'faq')
{
	// get faq
	$faq = array();
	$res = $db->Query('SELECT id,required,frage,antwort FROM {pre}faq WHERE (typ=? OR typ=?) AND (lang=? OR lang=?) ORDER BY frage ASC',
		'li',
		'both',
		':all:',
		$currentLanguage);
	while($row = $res->FetchArray(MYSQLI_ASSOC))
	{
		if((($row['required'] == 'webdisk')
				&& ($groupRow['webdisk']>0))
			|| !$row['required']
			|| (isset($groupRow[$row['required']]) && $groupRow[$row['required']] == 'yes'))
		{
			$row['antwort'] = str_replace('%%user%%', $userRow['email'], $row['antwort']);
			$row['antwort'] = str_replace('%%wddomain%%', str_replace('@', '.', $userRow['email']), $row['antwort']);
			$row['antwort'] = str_replace('%%selfurl%%', $bm_prefs['selfurl'], $row['antwort']);
			$row['antwort'] = str_replace('%%hostname%%', $bm_prefs['b1gmta_host'], $row['antwort']);
			$faq[] = $row;
		}
	}
	$res->Free();

	// page output
	$tpl->assign('faq', $faq);
	$tpl->assign('pageContent', 'li/prefs.faq.tpl');
	$tpl->display('li/index.tpl');
}

/**
 * membership
 */
else if($_REQUEST['action'] == 'membership')
{
	$tpl->assign('activeItem', 'membership');

	//
	// overview
	//
	if(!isset($_REQUEST['do'])
		|| $_REQUEST['do'] == 'changePW')
	{
		if(isset($_REQUEST['do']) && $_REQUEST['do'] == 'changePW' && IsPOSTRequest())
		{
			// password
			$suPass1 = CharsetDecode($_POST['pass1'], false, 'ISO-8859-15');
			$suPass2 = CharsetDecode($_POST['pass2'], false, 'ISO-8859-15');
			if(strlen($suPass1) < $bm_prefs['min_pass_length'] || $suPass1 != $suPass2)
			{
				$tpl->assign('errorStep', true);
				$tpl->assign('errorInfo', sprintf($lang_user['pwerror'], $bm_prefs['min_pass_length']));
			}
			else
			{
				$userRow['passwort'] = PasswordHashCreate($suPass1, 'li');
				$userRow['passwort_salt'] = '';
				$thisUser->UpdateContactData($userRow, false, true, 0, $suPass1);
				$db->Query('UPDATE {pre}users SET passwort_salt=? WHERE id=?', '', (int)$userRow['id']);
				BMUser::InvalidateOtherSessionsForUser((int)$userRow['id']);
				BMUser::InvalidateRememberMeForUser((int)$userRow['id']);

				BMSecureSetCookie('bm_savedUser', '', time() - TIME_ONE_HOUR);
				BMSecureSetCookie('bm_savedToken', '', time() - TIME_ONE_HOUR);
				BMSecureSetCookie('bm_savedPassword', '', time() - TIME_ONE_HOUR);

				PrefsDone();
			}
		}

		// balance
		$tpl->assign('allowCharge', $bm_prefs['sms_enable_charge'] == 'yes'
									&& BMPayment::Available());
		$tpl->assign('accBalance', $thisUser->GetBalance());

		// workgroup membership
		$tpl->assign('workgroups', $thisUser->GetWorkgroups(true));

		// membership
		$tpl->assign('allowCancel', $bm_prefs['autocancel'] == 'yes');
		$tpl->assign('regDate', $thisUser->_row['reg_date']);

		// page output
		$tpl->assign('pageContent', 'li/prefs.membership.tpl');
		$tpl->display('li/index.tpl');
	}

	//
	// charge
	//
	else if($_REQUEST['do'] == 'chargeAccount'
			&& $bm_prefs['sms_enable_charge'] == 'yes'
			&& BMPayment::Available())
	{
		// min credits?
		$minCredits = ceil($bm_prefs['charge_min_amount']/$groupRow['sms_price_per_credit']);

		// credits given?
		if(isset($_REQUEST['credits'])
			&& $_REQUEST['credits'] > 0)
		{
			$credits 	= max(1, ceil($_REQUEST['credits']));
			$amount 	= round($credits * ($groupRow['sms_price_per_credit']/100), 2);

			if($amount >= $bm_prefs['charge_min_amount']/100)
			{
				$tpl->assign('credits', 	$credits);

				BMPayment::PreparePaymentForm($tpl,
											  sprintf('%s: %d %s (%.02f %s)', $lang_user['charge'], $credits, $lang_user['credits'], $amount, $bm_prefs['currency']),
											  $amount);

				if(isset($_REQUEST['submitOrder']))
				{
					$cart = array();
					$cart[] = array(
						'key'		=> 'b1gMail.credits',
						'count'		=> $credits,
						'amount'	=> $groupRow['sms_price_per_credit'],
						'total'		=> $credits * $groupRow['sms_price_per_credit'],
						'text'		=> sprintf('%s (%s)', $lang_user['credits'], $lang_user['charge'])
					);

					if($orderID = BMPayment::ProcessPaymentForm($tpl, $cart))
					{
						BMPayment::InitiatePayment($tpl, $orderID);
						$tpl->display('li/index.tpl');
						exit();
					}
				}
			}
			else
			{
				$tpl->assign('error',		sprintf($lang_user['charge_min_err'], $bm_prefs['charge_min_amount']/100, $bm_prefs['currency'], $amount, $bm_prefs['currency'], $minCredits));
			}
		}

		// page output
		$minAmount  = $bm_prefs['charge_min_amount'] > 0 ? sprintf($lang_user['charge_min'], $bm_prefs['charge_min_amount']/100, $bm_prefs['currency']) : '';
		$tpl->assign('minCredits', max(10, $minCredits));
		$tpl->assign('minAmount', $minAmount);
		$tpl->assign('priceText', sprintf($lang_user['creditseach'],
			$groupRow['sms_price_per_credit']/100,
			$bm_prefs['currency']));
		$tpl->assign('pageContent', 'li/prefs.membership.charge.tpl');
		$tpl->display('li/index.tpl');
	}

	//
	// transactions statement
	//
	else if($_REQUEST['do'] == 'statement')
	{
		if(!isset($_REQUEST['date_Month']))
			$month = date('n');
		else
			$month = min(12, max(1, $_REQUEST['date_Month']));

		if(!isset($_REQUEST['date_Year']))
			$year = date('Y');
		else
			$year = $_REQUEST['date_Year'];

		$timeFrom = mktime(0, 0, 0, $month, 1, $year);
		$timeTo = min(time(), mktime(23, 59, 59, $month, date('t', $timeFrom), $year));

		$endBalanceStatic = $thisUser->GetStaticBalance($timeTo);

		if($timeTo >= time())
		{
			$endBalance = $thisUser->GetBalance();
			$dynamicBalance = max(0, $endBalance - $endBalanceStatic);
		}
		else
		{
			$endBalance = $endBalanceStatic;
			$dynamicBalance = 0;
		}

		$tpl->assign('startBalance', $thisUser->GetStaticBalance($timeFrom));
		$tpl->assign('endBalance', $endBalance);
		$tpl->assign('dynamicBalance', $dynamicBalance);
		$tpl->assign('timeFrom', $timeFrom);
		$tpl->assign('timeTo', $timeTo);
		$tpl->assign('timeToIsCurrent', $timeTo >= time());
		$tpl->assign('transactions', $thisUser->GetTransactions($timeFrom, $timeTo));
		$tpl->display('li/dialog.statement.tpl');
	}

	//
	// cancel account
	//
	else if($_REQUEST['do'] == 'cancelAccount'
			&& $bm_prefs['autocancel'] == 'yes')
	{
		// page output
		$_SESSION['allowCancel'] = time();
		$tpl->assign('pageContent', 'li/prefs.membership.cancelaccount.tpl');
		$tpl->display('li/index.tpl');
	}

	//
	// really cancel account
	//
	else if($_REQUEST['do'] == 'reallyCancelAccount'
			&& isset($_POST['really'])
			&& $_POST['really'] === 'true'
			&& $bm_prefs['autocancel'] == 'yes'
			&& isset($_SESSION['allowCancel'])
			&& $_SESSION['allowCancel']+30 <= time())
	{
		// log, cancel, logout
		PutLog(sprintf('User <%s> (%d) cancelled his account from IP address <%s>',
			$userRow['email'],
			$userRow['id'],
			$_SERVER['REMOTE_ADDR']),
			PRIO_NOTE,
			__FILE__,
			__LINE__);
		$thisUser->CancelAccount();
		$thisUser->Logout();

		// delete cookies
		if(isset($_COOKIE['bm_savedToken']))
			BMUser::DeleteSavedLogin($_COOKIE['bm_savedToken']);
		BMSecureSetCookie('bm_savedUser', '', time() - TIME_ONE_HOUR);
		BMSecureSetCookie('bm_savedToken', '', time() - TIME_ONE_HOUR);
		BMSecureSetCookie('bm_savedPassword', '', time() - TIME_ONE_HOUR);

		// page output
		$tpl->assign('ssl_url',				$bm_prefs['ssl_url']);
		$tpl->assign('ssl_login_enable',	$bm_prefs['ssl_login_enable'] == 'yes');
		$tpl->assign('ssl_login_option',	$bm_prefs['ssl_login_option'] == 'yes');
		$tpl->assign('ssl_signup_enable',	$bm_prefs['ssl_signup_enable'] == 'yes');
		$tpl->assign('domain_combobox',		$bm_prefs['domain_combobox'] == 'yes');
		$tpl->assign('domainList', 			GetDomainList('login'));
		$tpl->assign('timezone',			date('Z'));
		$tpl->assign('year',				date('Y'));
		$tpl->assign('title', 				$lang_user['cancelmembership']);
		$tpl->assign('msg', 				$lang_user['cancelledtext']);
		$tpl->assign('languageList', 		GetAvailableLanguages());
		$tpl->assign('page', 				'nli/msg.tpl');
		$tpl->display('nli/index.tpl');
	}
}

/**
 * orders
 */
else if($_REQUEST['action'] == 'orders'
		&& BMPayment::Available())
{
	if(!isset($_REQUEST['do']))
	{
		$orders = $thisUser->GetOrderList();

		foreach($orders as $orderID=>$order)
			foreach($order['cart'] as $id=>$pos)
			{
				$orders[$orderID]['cart'][$id]['amount'] 	= sprintf('%.02f', $pos['amount']/100);
				$orders[$orderID]['cart'][$id]['total'] 	= sprintf('%.02f', $pos['total']/100);
			}

		$tpl->assign('currency', $bm_prefs['currency']);
		$tpl->assign('orders', $orders);
		$tpl->assign('pageContent', 'li/prefs.orders.tpl');
		$tpl->display('li/index.tpl');
	}
	else if($_REQUEST['do'] == 'showInvoice'
			&& isset($_REQUEST['id']))
	{
		$invoice = $thisUser->GetOrderInvoice($_REQUEST['id']);

		$tpl->assign('print', isset($_REQUEST['print']));
		$tpl->assign('id', (int)$_REQUEST['id']);
		$tpl->assign('invoice', $invoice);
		$tpl->display('li/prefs.orders.invoice.tpl');
	}
	else if($_REQUEST['do'] == 'initiatePayment'
			&& isset($_REQUEST['id']))
	{
		BMPayment::InitiatePayment($tpl, $_REQUEST['id']);
		$tpl->display('li/index.tpl');
	}
	else if($_REQUEST['do'] == 'deleteOrder'
			&& isset($_REQUEST['id']))
	{
		// F2: order deletion GET-CSRF was limited to unpaid orders
		// but still enabled spam-cleanup of a legit user's basket.
		CsrfEnforceOnStateChange();
		$db->Query('DELETE FROM {pre}orders WHERE `orderid`=? AND `userid`=? AND `status`=?',
				   $_REQUEST['id'],
				   $userRow['id'],
				   ORDER_STATUS_CREATED);
		if($db->AffectedRows() == 1)
		{
			$db->Query('DELETE FROM {pre}invoices WHERE `orderid`=?',
					   $_REQUEST['id']);
		}
		SessionRedirect('prefs.php?action=orders');
	}
}

/**
 * payment return page
 */
else if(strcasecmp((string)$_REQUEST['action'], 'paymentReturn') === 0)
{
	$tpl->assign('title', $lang_user['thankyou']);
	$tpl->assign('msg', $lang_user['paymentreturn_txt']);
	$tpl->assign('msgTone', 'success');
	$tpl->assign('backLink', SessionUrl('prefs.php?action=orders'));
	$payReturnTpl = 'li/prefs.paymentreturn.tpl';
	$tplName = isset($bm_prefs['template']) ? trim((string)$bm_prefs['template']) : '';
	if($tplName === '' || !is_file(B1GMAIL_DIR . 'templates/' . $tplName . '/' . $payReturnTpl))
		$payReturnTpl = 'li/msg.tpl';
	$tpl->assign('pageContent', $payReturnTpl);
	$tpl->display('li/index.tpl');
}

/**
 * keyring
 */
else if($_REQUEST['action'] == 'keyring'
	&& $groupRow['smime'] == 'yes')
{
	$tpl->assign('pkcs12Support', PKCS12_SUPPORT);

	//
	// key ring main page
	//
	if(!isset($_REQUEST['do'])
		|| in_array($_REQUEST['do'], array('action', 'delete')))
	{
		// F2: CSRF-token required.
		if(isset($_REQUEST['do']) && $_REQUEST['do'] == 'delete'
			&& isset($_REQUEST['hash']))
		{
			CsrfEnforceOnStateChange();
			$thisUser->DeleteCertificateByHash($_REQUEST['hash'], (int)$_REQUEST['type']);
		}
		else if(isset($_REQUEST['do']) && $_REQUEST['do'] == 'action'
			&& isset($_REQUEST['cert']) && is_array($_REQUEST['cert']))
		{
			CsrfEnforceOnStateChange();
			$ownCerts = $thisUser->GetKeyRing('cn', 'asc', CERTIFICATE_TYPE_PRIVATE);

			foreach($_REQUEST['cert'] as $certHash)
			{
				$certType = CERTIFICATE_TYPE_PUBLIC;

				foreach($ownCerts as $ownCert)
					if($ownCert['hash'] == $certHash)
					{
						$certType = CERTIFICATE_TYPE_PRIVATE;
						break;
					}

				$thisUser->DeleteCertificateByHash($certHash, $certType);
			}
		}

		$sortColumns = array('cn', 'email', 'validto');

		// get sort info
		$sortColumn = (isset($_REQUEST['sort']) && in_array($_REQUEST['sort'], $sortColumns))
						? $_REQUEST['sort']
						: 'cn';
		$sortOrder = (isset($_REQUEST['order']) && in_array($_REQUEST['order'], array('asc', 'desc')))
						? $_REQUEST['order']
						: 'asc';
		$sortOrderFA = ($sortOrder=="desc")?'fa-arrow-down': 'fa-arrow-up';

		// get key ring
		$ownCerts 		= $thisUser->GetKeyRing($sortColumn, $sortOrder, CERTIFICATE_TYPE_PRIVATE);
		$publicCerts 	= $thisUser->GetKeyRing($sortColumn, $sortOrder, CERTIFICATE_TYPE_PUBLIC);

		// page output
		$tpl->assign('uploadCerts', $groupRow['upload_certificates'] == 'yes');
		$tpl->assign('issueCerts', $groupRow['issue_certificates'] == 'yes');
		$tpl->assign('sortColumn', $sortColumn);
		$tpl->assign('sortOrder', $sortOrderFA);
		$tpl->assign('sortOrderInv', $sortOrder == 'asc' ? 'desc' : 'asc');
		$tpl->assign('now', time());
		$tpl->assign('ownCerts', $ownCerts);
		$tpl->assign('publicCerts', $publicCerts);
		$tpl->assign('pageContent', 'li/prefs.keyring.tpl');
		$tpl->display('li/index.tpl');
	}

	//
	// import private certificate dialog
	//
	else if($_REQUEST['do'] == 'importPrivateCertificate'
			&& $groupRow['upload_certificates'] == 'yes')
	{
		// page output
		$tpl->display('li/prefs.keyring.importprivate.tpl');
	}

	//
	// upload private certificate
	//
	else if($_REQUEST['do'] == 'uploadPrivateCertificate' && IsPOSTRequest())
	{
		// PKCS12 import
		if(PKCS12_SUPPORT)
		{
			$pkcs12TempID = RequestTempFile($userRow['id'], time() + TIME_ONE_HOUR);
			$pkcs12TempName = TempFileName($pkcs12TempID);
			$pkcs12UploadFile = getUploadedFile('pkcs12File', $pkcs12TempName);

			echo '<script>' . "\n";
			echo '<!--' . "\n";

			if($pkcs12UploadFile
				&& $pkcs12UploadFile['size'] <= 1024*50
				&& in_array(strtolower(substr($pkcs12UploadFile['name'], -4)), array('.p12', '.pfx')))
			{
				$outCerts = false;
				$success = false;

				if(openssl_pkcs12_read(getFileContents($pkcs12TempName), $outCerts, $_REQUEST['pkeyPass'])
					&& is_array($outCerts))
				{
					// crypt PK
					$pKey = openssl_pkey_get_private($outCerts['pkey']);
					if($pKey && openssl_pkey_export($pKey, $pKey, $_REQUEST['pkeyPass']))
					{
						// store
						$success = $thisUser->StorePrivateCertificate($outCerts['cert'],
										$pKey,
										$_REQUEST['pkeyPass'],
										isset($outCerts['extracerts']) && is_array($outCerts['extracerts']) ? $outCerts['extracerts'] : false);
					}
				}

				if(!$success)
				{
					echo 'alert(\'' . addslashes($lang_user['privcertstoreerr']) . '\');' . "\n";
				}
				else
				{
					echo 'parent.document.location.reload();' . "\n";
				}
			}
			else
			{
				echo 'alert(\'' . addslashes($lang_user['invalidformat']) . '\');' . "\n";
			}

			ReleaseTempFile($userRow['id'], $pkcs12TempID);

			echo 'parent.hideOverlay();' . "\n";
			echo '//-->' . "\n";
			echo '</script>' . "\n";
		}

		// PEM import
		else
		{
			$certTempID = RequestTempFile($userRow['id'], time() + TIME_ONE_HOUR);
			$pkeyTempID = RequestTempFile($userRow['id'], time() + TIME_ONE_HOUR);
			$chainTempID = RequestTempFile($userRow['id'], time() + TIME_ONE_HOUR);
			$certTempName = TempFileName($certTempID);
			$pkeyTempName = TempFileName($pkeyTempID);
			$chainTempName = TempFileName($chainTempID);
			$certUploadFile = getUploadedFile('certFile', $certTempName);
			$pkeyUploadFile = getUploadedFile('pkeyFile', $pkeyTempName);
			$chainUploadFile = getUploadedFile('chainFile', $chainTempName);

			echo '<script>' . "\n";
			echo '<!--' . "\n";

			if($certUploadFile
				&& $certUploadFile['size'] <= 1024*50
				&& $pkeyUploadFile
				&& $pkeyUploadFile['size'] <= 1024*50
				&& in_array(strtolower(substr($certUploadFile['name'], -4)), array('.pem', '.crt'))
				&& in_array(strtolower(substr($pkeyUploadFile['name'], -4)), array('.pem', '.key')))
			{
				$certData = getFileContents($certTempName);
				$pkeyData = getFileContents($pkeyTempName);

				$chainCerts = false;
				if($chainUploadFile)
				{
					$chainData = getFileContents($chainTempName);
					$chainCerts = explode('-----END CERTIFICATE-----', $chainData);

					foreach($chainCerts as $key=>$val)
					{
						if(trim($val) == '')
							unset($chainCerts[$key]);
						else
							$chainCerts[$key] = trim($val) . "\n" . '-----END CERTIFICATE-----';
					}
				}

				if(!$thisUser->StorePrivateCertificate($certData, $pkeyData, $_REQUEST['pkeyPass'], $chainCerts))
				{
					echo 'alert(\'' . addslashes($lang_user['privcertstoreerr']) . '\');' . "\n";
				}
				else
				{
					echo 'parent.document.location.href=\'' . addslashes(SessionUrl('prefs.php?action=keyring')) . '\';' . "\n";
				}
			}
			else
			{
				echo 'alert(\'' . addslashes($lang_user['invalidformat']) . '\');' . "\n";
			}

			ReleaseTempFile($userRow['id'], $certTempID);
			ReleaseTempFile($userRow['id'], $pkeyTempID);
			ReleaseTempFile($userRow['id'], $chainTempID);

			echo 'parent.hideOverlay();' . "\n";
			echo '//-->' . "\n";
			echo '</script>' . "\n";
		}
	}

	//
	// import certificate dialog
	//
	else if($_REQUEST['do'] == 'importPublicCertificate')
	{
		// page output
		$tpl->assign('title', $lang_user['addcert']);
		$tpl->assign('text', $lang_user['addcerttext']);
		$tpl->assign('formAction', SessionUrl('prefs.php?action=keyring&do=uploadPublicCertificate'));
		$tpl->assign('fieldName', 'certFile');
		$tpl->display('li/dialog.openfile.tpl');
	}

	//
	// upload certificate
	//
	else if($_REQUEST['do'] == 'uploadPublicCertificate' && IsPOSTRequest())
	{
		$tempID = RequestTempFile($userRow['id'], time() + TIME_ONE_HOUR);
		$tempName = TempFileName($tempID);
		$uploadFile = getUploadedFile('certFile', $tempName);

		echo '<script>' . "\n";
		echo '<!--' . "\n";

		if($uploadFile
			&& $uploadFile['size'] <= 1024*50
			&& in_array(strtolower(substr($uploadFile['name'], -4)), array('.pem', '.crt')))
		{
			$pemData = getFileContents($tempName);

			if(!$thisUser->StoreCertificate($pemData))
			{
				echo 'alert(\'' . addslashes($lang_user['certstoreerr']) . '\');' . "\n";
			}
			else
			{
				echo 'parent.document.location.href=\'' . addslashes(SessionUrl('prefs.php?action=keyring')) . '\';' . "\n";
			}
		}
		else
		{
			echo 'alert(\'' . addslashes($lang_user['invalidformat']) . '\');' . "\n";
		}

		ReleaseTempFile($userRow['id'], $tempID);

		echo 'parent.hideOverlay();' . "\n";
		echo '//-->' . "\n";
		echo '</script>' . "\n";
	}

	//
	// issue certificate
	//
	else if($_REQUEST['do'] == 'issuePrivateCertificate'
		&& $groupRow['issue_certificates'] == 'yes')
	{
		// get all addresses the user owns
		$availableAddresses = array(strtolower($userRow['email']));
		$aliases = $thisUser->GetAliases();
		foreach($aliases as $aliasInfo)
		{
			if(($aliasInfo['type'] & ALIAS_SENDER) != 0
				&& ($aliasInfo['type'] & ALIAS_SENDER) != 0)
			{
				$aliasEMail = strtolower($aliasInfo['email']);
				if(!in_array($aliasEMail, $availableAddresses))
					$availableAddresses[] = $aliasEMail;
			}
		}

		// remove addresses with active certificates
		$availableAddresses = $thisUser->GetRecipientsWithMissingCertificate($availableAddresses, CERTIFICATE_TYPE_PRIVATE);

		// addresses available?
		if(count($availableAddresses) == 0)
		{
			$tpl->assign('title', $lang_user['error']);
			$tpl->assign('msg', $lang_user['issuecert_noaddr']);
			$tpl->assign('pageContent', 'li/msg.tpl');
			$tpl->display('li/index.tpl');
		}
		else
		{
			if(!isset($_REQUEST['step']))
			{
				$tpl->assign('availableAddresses', $availableAddresses);
				$tpl->assign('pageContent', 'li/prefs.keyring.issuecert.step1.tpl');
				$tpl->display('li/index.tpl');
			}

			else if($_REQUEST['step'] == 2
				&& isset($_REQUEST['address'])
				&& in_array($_REQUEST['address'], $availableAddresses))
			{
				$tpl->assign('userRow', $userRow);
				$tpl->assign('address', $_REQUEST['address']);
				$tpl->assign('pageContent', 'li/prefs.keyring.issuecert.step2.tpl');
				$tpl->display('li/index.tpl');
			}

			else if($_REQUEST['step'] == 3
				&& isset($_REQUEST['address'])
				&& in_array($_REQUEST['address'], $availableAddresses))
			{
				$password = CharsetDecode($_REQUEST['password'], false, 'ISO-8859-15');

				// password wrong
				if(!BMUser::VerifyPassword($password, $userRow))
				{
					$tpl->assign('title', $lang_user['error']);
					$tpl->assign('msg', $lang_user['issuecert_wrongpw']);
					$tpl->assign('pageContent', 'li/msg.tpl');
					$tpl->display('li/index.tpl');
				}

				// password OK
				else
				{
					// DN array
					$dn = array(
						'localityName'		=> $userRow['ort'],
						'commonName'		=> $userRow['vorname'] . ' ' . $userRow['nachname'],
						'emailAddress'		=> $_REQUEST['address']
					);
					if(empty($dn['localityName'])) unset($dn['localityName']);

					// config args
					$configArgs = array(
						'config'			=> B1GMAIL_DIR . 'res/openssl.cnf'
					);

					// generate private/public key pair
					$privKey = openssl_pkey_new($configArgs);

					// generate CSR
					$csr = openssl_csr_new($dn, $privKey, $configArgs);

					// get CA cert
					$caCert = @openssl_x509_read($bm_prefs['ca_cert']);
					$caPKKey = $bm_prefs['ca_cert_pk'];
					$caPKPass = $bm_prefs['ca_cert_pk_pass'];
					if($caPKPass != '')
						$caPKPass = CryptPKPassPhrase(base64_decode($caPKPass), true);
					$caPK = $caPKPass != '' ? array($caPKKey, $caPKPass) : $caPKKey;

					// sign
					$cert = openssl_csr_sign($csr, $caCert, $caPK, CERTIFICATE_ISSUE_DAYS, $configArgs);

					// store
					$certPEMData = $privKeyPEMData = '';
					if($cert
						&& openssl_x509_export($cert, $certPEMData)
						&& openssl_pkey_export($privKey, $privKeyPEMData, $_REQUEST['password'], $configArgs)
						&& $thisUser->StorePrivateCertificate($certPEMData, $privKeyPEMData, $_REQUEST['password']))
					{
						PutLog(sprintf('Issued private certificate for "%s" <%s>',
							$dn['commonName'], $dn['emailAddress']),
							PRIO_NOTE,
							__FILE__,
							__LINE__);
						SessionRedirect('prefs.php?action=keyring');
					}

					// error
					else
					{
						$tpl->assign('title', $lang_user['error']);
						$tpl->assign('msg', $lang_user['issuecert_err']);
						$tpl->assign('pageContent', 'li/msg.tpl');
						$tpl->display('li/index.tpl');
					}
				}
			}
		}
	}

	//
	// show certificate
	//
	else if($_REQUEST['do'] == 'showCertificate'
		&& isset($_REQUEST['hash']))
	{
		$hash = $_REQUEST['hash'];

		$certRow = $thisUser->GetCertificateByHash($hash);
		if($certRow)
		{
			$certInfo = $publicKeyInfo = false;

			$cert = @openssl_x509_read($certRow['pemdata']);
			if($cert)
			{
				$certInfo = openssl_x509_parse($cert);
			}

			$pkey = @openssl_pkey_get_public($certRow['pemdata']);
			if($pkey)
			{
				$publicKeyInfo = openssl_pkey_get_details($pkey);

				if($publicKeyInfo)
				{
					if($publicKeyInfo['type'] == OPENSSL_KEYTYPE_RSA)
						$publicKeyInfo['typeText'] = 'RSA';
					else if($publicKeyInfo['type'] == OPENSSL_KEYTYPE_DSA)
						$publicKeyInfo['typeText'] = 'DSA';
					else if($publicKeyInfo['type'] == OPENSSL_KEYTYPE_DH)
						$publicKeyInfo['typeText'] = 'DH';
					else if($publicKeyInfo['type'] == OPENSSL_KEYTYPE_EC)
						$publicKeyInfo['typeText'] = 'EC';
					else
						$publicKeyInfo['typeText'] = $lang_user['unknown'];
				}
			}

			$tpl->assign('isValid', $certInfo['validFrom_time_t'] <= time() && $certInfo['validTo_time_t'] >= time());
			$tpl->assign('certInfo', postProcessCertInfo($certInfo));
			$tpl->assign('publicKeyInfo', $publicKeyInfo);
			$tpl->display('li/prefs.keyring.showcert.tpl');
		}
	}

	//
	// download certificate
	//
	else if($_REQUEST['do'] == 'downloadCertificate'
		&& isset($_REQUEST['hash']))
	{
		$hash = $_REQUEST['hash'];

		$certRow = $thisUser->GetCertificateByHash($hash);
		if($certRow)
		{
			header('Pragma: public');
			header('Content-Type: application/x-pem-file');
			header('Content-Length: ' . strlen($certRow['pemdata']));
			header(sprintf('Content-Disposition: attachment; filename=cert-%s.pem',
				$certRow['hash']));
			echo $certRow['pemdata'];
			exit();
		}
	}

	//
	// export private certificate dialog
	//
	else if($_REQUEST['do'] == 'exportPrivateCertificate'
		&& isset($_REQUEST['hash'])
		&& PKCS12_SUPPORT)
	{
		// page output
		$tpl->assign('hash', $_REQUEST['hash']);
		$tpl->display('li/prefs.keyring.exportprivate.tpl');
	}

	//
	// export private certificate
	//
	else if($_REQUEST['do'] == 'downloadPrivateCertificate'
		&& isset($_REQUEST['hash'])
		&& isset($_REQUEST['pw1'])
		&& isset($_REQUEST['pw2'])
		&& PKCS12_SUPPORT)
	{
		echo '<script>' . "\n";
		echo '<!--' . "\n";

		$hash = $_REQUEST['hash'];
		$pw1 = $_REQUEST['pw1'];
		$pw2 = $_REQUEST['pw2'];

		// check pw
		if($pw1 == $pw2 && strlen($pw1) >= 4)
		{
			$pkcs12Data = $thisUser->ExportPrivateCertificateAsPKCS12($hash, $pw1);

			if(!$pkcs12Data)
			{
				echo 'alert(\'' . addslashes($lang_user['certexporterror']) . '\');' . "\n";
				echo 'parent.hideOverlay();' . "\n";
			}
			else
			{
				$tempFileID = RequestTempFile($userRow['id'], time()+TIME_ONE_MINUTE);
				$tempFileName = TempFileName($tempFileID);

				$fp = fopen($tempFileName, 'wb');
				fwrite($fp, $pkcs12Data);
				fclose($fp);

				echo 'parent.document.location.href=\'' . addslashes(SessionUrl('prefs.php?action=keyring&do=getPrivateCertificate&id=' . $tempFileID . '&name=' . urlencode($hash))) . '\';' . "\n";
				echo 'parent.hideOverlay();' . "\n";
			}
		}
		else
		{
			echo 'alert(\'' . addslashes($lang_user['certexportpwerror']) . '\');' . "\n";
			echo 'history.back(1);' . "\n";
		}

		echo '//-->' . "\n";
		echo '</script>' . "\n";
	}

	//
	// get exported private certificate
	//
	else if($_REQUEST['do'] == 'getPrivateCertificate'
		&& isset($_REQUEST['id'])
		&& PKCS12_SUPPORT)
	{
		$tempFileID = (int)$_REQUEST['id'];

		if(ValidTempFile($userRow['id'], $tempFileID))
		{
			header('Pragma: public');
			header(sprintf('Content-Disposition: attachment; filename="cert-%s.p12"',
				preg_replace('/[^a-zA-Z0-9]/', '', $_REQUEST['name'])));
			header('Content-Type: application/x-pkcs12');
			header(sprintf('Content-Length: %d',
				filesize(TempFileName($tempFileID))));

			SendFile(TempFileName($tempFileID), -1);

			ReleaseTempFile($userRow['id'], $tempFileID);

			exit();
		}
	}
}

/**
 * two-factor authentication (MFA)
 */
else if($_REQUEST['action'] == 'mfa')
{
	$userID = (int)$userRow['id'];
	$groupID = (int)$groupRow['id'];

	if(!BMMfa::LiUserMayManageMfa($groupID))
	{
		$tpl->assign('title', $lang_user['error']);
		$tpl->assign('msg', $lang_user['errorsaving']);
		$tpl->assign('pageContent', 'li/msg.tpl');
		$tpl->display('li/index.tpl');
		exit();
	}

	$mfaAccount = BMMfa::GetAccount('user', $userID);
	$mfaMandatory = BMMfa::IsMandatoryForAccount('user', $userID, $groupID);
	$mfaCanUseEmail = BMMfa::UserCanUseEmailMfa($userID);
	$mfaAltMail = $mfaCanUseEmail ? BMMfa::EmailAddressForUserMfa($userID) : false;

	if(isset($_REQUEST['do']) && $_REQUEST['do'] == 'mfaSave' && isset($_POST['switch_method']))
	{
		BMMfa::SetSetupMethod($_POST['switch_method'], $userID, $groupID, 'bm_mfaPrefsMethod');
		unset($_SESSION['bm_mfaPrefsSwitch']);
		SessionRedirect('prefs.php?action=mfa');
	}

	$mfaSetupMethod = BMMfa::ResolveSetupMethod($userID, $groupID, 'bm_mfaPrefsMethod');
	$mfaPrefsSwitch = isset($_SESSION['bm_mfaPrefsSwitch']) ? $_SESSION['bm_mfaPrefsSwitch'] : '';

	if(isset($_REQUEST['do']) && $_REQUEST['do'] == 'mfaSave')
	{
		$needsPassword = isset($_POST['mfa_action'])
			&& !in_array($_POST['mfa_action'], array('resend_enable_email', 'resend_switch_email'), true);
		$password = isset($_POST['password']) ? CharsetDecode($_POST['password'], false, 'ISO-8859-15') : '';

		if($needsPassword && ($password === '' || !BMMfa::VerifyUserPassword($userID, $password)))
			$tpl->assign('mfaError', isset($lang_user['mfa_wrong_password']) ? $lang_user['mfa_wrong_password'] : 'Wrong password.');
		else if(isset($_POST['mfa_action']))
		{
			$action = $_POST['mfa_action'];

			if($action === 'resend_enable_email' || $action === 'resend_switch_email')
			{
				if(BMMfa::SendSetupEmailCode($userID, $groupID, 'prefs_resend'))
					$tpl->assign('mfaInfo', isset($lang_user['mfa_code_sent']) ? $lang_user['mfa_code_sent'] : '');
				else
					$tpl->assign('mfaError', isset($lang_user['mfa_email_send_failed']) ? $lang_user['mfa_email_send_failed'] : '');
			}
			else if($action === 'enable_totp')
			{
				$secret = isset($_SESSION['bm_mfaPrefsSecret']) ? $_SESSION['bm_mfaPrefsSecret'] : BMMfa::GenerateTotpSecret();
				if(isset($_POST['totp_code']) && BMMfa::VerifyTotp($secret, $_POST['totp_code']))
				{
					$mfaID = is_array($mfaAccount) ? (int)$mfaAccount['id'] : BMMfa::EnsureUserAccount($userID, $groupID, 'totp', $secret);
					$db->Query('UPDATE {pre}mfa_accounts SET totp_secret=?,totp_enabled=?,email_enabled=?,method=? WHERE id=?',
						$secret, 'yes', 'no', 'totp', $mfaID);
					BMMfa::ActivateMethod($mfaID, 'totp');
					$tpl->assign('backupCodes', BMMfa::GenerateBackupCodes($mfaID));
					BMMfa::CompleteSetup($mfaID);
					unset($_SESSION['bm_mfaPrefsSecret'], $_SESSION['bm_mfaPrefsMethod']);
					PutLog(sprintf('User <%d> enabled MFA (TOTP) from <%s>', $userID, $_SERVER['REMOTE_ADDR']), PRIO_NOTE, __FILE__, __LINE__);
					$tpl->assign('mfaInfo', isset($lang_user['mfa_enabled']) ? $lang_user['mfa_enabled'] : 'MFA enabled.');
				}
				else
					$tpl->assign('mfaError', isset($lang_user['mfa_verify_failed']) ? $lang_user['mfa_verify_failed'] : 'Invalid code.');
			}
			else if($action === 'enable_email' && $mfaCanUseEmail)
			{
				$acc = BMMfa::GetAccount('user', $userID);
				$mfaID = is_array($acc) ? (int)$acc['id'] : 0;
				if($mfaID <= 0)
				{
					BMMfa::SendSetupEmailCode($userID, $groupID, 'prefs_enable');
					$acc = BMMfa::GetAccount('user', $userID);
					$mfaID = is_array($acc) ? (int)$acc['id'] : 0;
				}
				if($mfaID > 0 && isset($_POST['email_code']) && BMMfa::VerifyEmailCode($mfaID, $_POST['email_code']))
				{
					BMMfa::ActivateMethod($mfaID, 'email');
					$tpl->assign('backupCodes', BMMfa::GenerateBackupCodes($mfaID));
					BMMfa::CompleteSetup($mfaID);
					unset($_SESSION['bm_mfaPrefsMethod']);
					PutLog(sprintf('User <%d> enabled MFA (e-mail) from <%s>', $userID, $_SERVER['REMOTE_ADDR']), PRIO_NOTE, __FILE__, __LINE__);
					$tpl->assign('mfaInfo', isset($lang_user['mfa_enabled']) ? $lang_user['mfa_enabled'] : 'MFA enabled.');
				}
				else
					$tpl->assign('mfaError', isset($lang_user['mfa_verify_failed']) ? $lang_user['mfa_verify_failed'] : 'Invalid code.');
			}
			else if($action === 'switch_to_email' && $mfaCanUseEmail && is_array($mfaAccount) && $mfaAccount['enabled'] == 'yes')
			{
				if(BMMfa::SendSetupEmailCode($userID, $groupID, 'prefs_switch'))
				{
					$_SESSION['bm_mfaPrefsSwitch'] = 'email';
					BMMfa::ResolveSetupMethod($userID, $groupID, 'bm_mfaPrefsMethod');
					$_SESSION['bm_mfaPrefsMethod'] = 'email';
					$tpl->assign('mfaInfo', sprintf(
						isset($lang_user['mfa_email_sent_to']) ? $lang_user['mfa_email_sent_to'] : 'Code sent to %s.',
						BMMfa::MaskEmail($mfaAltMail)
					));
				}
				else
					$tpl->assign('mfaError', isset($lang_user['mfa_email_send_failed']) ? $lang_user['mfa_email_send_failed'] : '');
			}
			else if($action === 'switch_to_totp' && is_array($mfaAccount) && $mfaAccount['enabled'] == 'yes')
			{
				$_SESSION['bm_mfaPrefsSwitch'] = 'totp';
				$_SESSION['bm_mfaPrefsMethod'] = 'totp';
				if(!isset($_SESSION['bm_mfaPrefsSecret']))
					$_SESSION['bm_mfaPrefsSecret'] = BMMfa::GenerateTotpSecret();
			}
			else if($action === 'confirm_switch_email' && $mfaCanUseEmail && is_array($mfaAccount))
			{
				$mfaID = (int)$mfaAccount['id'];
				if(isset($_POST['email_code']) && BMMfa::VerifyEmailCode($mfaID, $_POST['email_code']))
				{
					BMMfa::ActivateMethod($mfaID, 'email');
					BMMfa::CompleteSetup($mfaID);
					unset($_SESSION['bm_mfaPrefsSwitch'], $_SESSION['bm_mfaPrefsMethod']);
					PutLog(sprintf('User <%d> switched MFA to e-mail from <%s>', $userID, $_SERVER['REMOTE_ADDR']), PRIO_NOTE, __FILE__, __LINE__);
					$tpl->assign('mfaInfo', isset($lang_user['mfa_method_switched']) ? $lang_user['mfa_method_switched'] : 'Method updated.');
				}
				else
					$tpl->assign('mfaError', isset($lang_user['mfa_verify_failed']) ? $lang_user['mfa_verify_failed'] : 'Invalid code.');
			}
			else if($action === 'confirm_switch_totp' && is_array($mfaAccount))
			{
				$secret = isset($_SESSION['bm_mfaPrefsSecret']) ? $_SESSION['bm_mfaPrefsSecret'] : BMMfa::GenerateTotpSecret();
				if(isset($_POST['totp_code']) && BMMfa::VerifyTotp($secret, $_POST['totp_code']))
				{
					$mfaID = (int)$mfaAccount['id'];
					$db->Query('UPDATE {pre}mfa_accounts SET totp_secret=?,totp_enabled=?,email_enabled=?,method=? WHERE id=?',
						$secret, 'yes', 'no', 'totp', $mfaID);
					BMMfa::ActivateMethod($mfaID, 'totp');
					BMMfa::CompleteSetup($mfaID);
					unset($_SESSION['bm_mfaPrefsSecret'], $_SESSION['bm_mfaPrefsSwitch'], $_SESSION['bm_mfaPrefsMethod']);
					PutLog(sprintf('User <%d> switched MFA to TOTP from <%s>', $userID, $_SERVER['REMOTE_ADDR']), PRIO_NOTE, __FILE__, __LINE__);
					$tpl->assign('mfaInfo', isset($lang_user['mfa_method_switched']) ? $lang_user['mfa_method_switched'] : 'Method updated.');
				}
				else
					$tpl->assign('mfaError', isset($lang_user['mfa_verify_failed']) ? $lang_user['mfa_verify_failed'] : 'Invalid code.');
			}
			else if($action === 'disable' && !$mfaMandatory)
			{
				BMMfa::ResetAccount('user', $userID, 'full');
				unset($_SESSION['bm_mfaPrefsSecret'], $_SESSION['bm_mfaPrefsMethod'], $_SESSION['bm_mfaPrefsSwitch']);
				PutLog(sprintf('User <%d> disabled MFA from <%s>', $userID, $_SERVER['REMOTE_ADDR']), PRIO_NOTE, __FILE__, __LINE__);
				$mfaAccount = false;
				$tpl->assign('mfaInfo', isset($lang_user['mfa_disabled']) ? $lang_user['mfa_disabled'] : 'MFA disabled.');
			}
			else if($action === 'regen_backup' && is_array($mfaAccount) && $mfaAccount['enabled'] == 'yes')
			{
				$tpl->assign('backupCodes', BMMfa::GenerateBackupCodes((int)$mfaAccount['id']));
				PutLog(sprintf('User <%d> regenerated MFA backup codes from <%s>', $userID, $_SERVER['REMOTE_ADDR']), PRIO_NOTE, __FILE__, __LINE__);
			}
			else if($action === 'reset_setup' && is_array($mfaAccount) && $mfaAccount['enabled'] == 'yes')
			{
				BMMfa::PrepareUserSelfServiceReset($userID, $groupID);
				PutLog(sprintf('User <%d> reset MFA for self-service re-setup from <%s>', $userID, $_SERVER['REMOTE_ADDR']), PRIO_NOTE, __FILE__, __LINE__);
				SessionRedirect('start.php?action=mfaSetup');
				exit();
			}
		}
		$mfaAccount = BMMfa::GetAccount('user', $userID);
		$mfaPrefsSwitch = isset($_SESSION['bm_mfaPrefsSwitch']) ? $_SESSION['bm_mfaPrefsSwitch'] : '';
	}

	if($mfaSetupMethod === 'email' && $mfaCanUseEmail
		&& (!is_array($mfaAccount) || $mfaAccount['enabled'] != 'yes')
		&& empty($mfaPrefsSwitch)
		&& empty($_SESSION['bm_mfaPrefsEmailSent']))
	{
		if(BMMfa::SendSetupEmailCode($userID, $groupID, 'prefs_auto'))
		{
			$_SESSION['bm_mfaPrefsEmailSent'] = true;
			$tpl->assign('mfaInfo', sprintf(
				isset($lang_user['mfa_email_sent_to']) ? $lang_user['mfa_email_sent_to'] : 'Code sent to %s.',
				BMMfa::MaskEmail($mfaAltMail)
			));
		}
	}

	if($mfaSetupMethod !== 'email')
		unset($_SESSION['bm_mfaPrefsEmailSent']);

	if(!isset($_SESSION['bm_mfaPrefsSecret']))
		$_SESSION['bm_mfaPrefsSecret'] = BMMfa::GenerateTotpSecret();
	$setupSecret = $_SESSION['bm_mfaPrefsSecret'];
	$issuer = isset($bm_prefs['titel']) ? $bm_prefs['titel'] : 'b1gMail';
	$uri = BMMfa::ProvisioningUri(DecodeEMail($userRow['email']), $setupSecret, $issuer);

	$tpl->assign('mfaAccount', $mfaAccount);
	$tpl->assign('mfaMandatory', $mfaMandatory);
	$tpl->assign('mfaCanUseEmail', $mfaCanUseEmail);
	$tpl->assign('mfaSetupMethod', $mfaSetupMethod);
	$tpl->assign('mfaAltMailMasked', $mfaAltMail !== false ? BMMfa::MaskEmail($mfaAltMail) : '');
	$tpl->assign('mfaPrefsSwitch', $mfaPrefsSwitch);
	$tpl->assign('mfaActiveMethod', is_array($mfaAccount) ? BMMfa::ActiveMethod($mfaAccount) : '');
	$mfaEnabledAt = is_array($mfaAccount) ? BMMfa::GetEnabledAtTimestamp($mfaAccount) : 0;
	$tpl->assign('mfaEnabledAtFormatted', $mfaEnabledAt > 0 ? FormatDate($mfaEnabledAt) : '');
	$tpl->assign('mfaQrSvg', $mfaSetupMethod === 'totp' ? BMMfa::QrSvg($uri) : '');
	$tpl->assign('mfaSecret', $setupSecret);
	$tpl->assign('pageTitle', isset($lang_user['mfa']) ? $lang_user['mfa'] : 'Two-factor authentication');
	$tpl->assign('pageContent', 'li/prefs.mfa.tpl');
	$tpl->display('li/index.tpl');
}

/**
 * App-specific passwords (DAV now; SMTP/IMAP/POP3 prepared but gated off
 * until b1gMailServer supports the shared table).
 */
else if($_REQUEST['action'] == 'apppasswords')
{
	$userID = (int)$userRow['id'];
	$groupID = (int)$groupRow['id'];

	if(!BMAppPassword::LiUserMayManage($groupID))
	{
		$tpl->assign('title', $lang_user['error']);
		$tpl->assign('msg', $lang_user['errorsaving']);
		$tpl->assign('pageContent', 'li/msg.tpl');
		$tpl->display('li/index.tpl');
		exit();
	}

	$appPwError = '';
	$appPwInfo  = '';
	$newAppPwPlain = '';
	$newAppPwLabel = '';

	if(isset($_REQUEST['do']) && IsPOSTRequest())
	{
		$do = (string)$_REQUEST['do'];

		if($do === 'create')
		{
			$label = isset($_POST['label']) ? (string)$_POST['label'] : '';
			$clientHint = isset($_POST['client_hint']) ? (string)$_POST['client_hint'] : '';
			$expiresInDays = isset($_POST['expires_days']) ? max(0, (int)$_POST['expires_days']) : 0;

			$scopes = array();
			if(isset($_POST['scope']) && is_array($_POST['scope']))
			{
				foreach($_POST['scope'] as $s)
				{
					$s = strtolower(trim((string)$s));
					if(in_array($s, BMAppPassword::AllScopes(), true))
						$scopes[] = $s;
				}
			}

			// Silently drop scopes the admin has gated off (belt & braces:
			// BMAppPassword::Create() also filters).
			$scopes = array_values(array_intersect($scopes, BMAppPassword::SelectableScopesForGroup($groupID)));

			if(trim($label) === '')
			{
				$appPwError = isset($lang_user['apppw_error_label_missing'])
					? $lang_user['apppw_error_label_missing'] : 'Please enter a label.';
			}
			else if(empty($scopes))
			{
				$appPwError = isset($lang_user['apppw_error_scope_missing'])
					? $lang_user['apppw_error_scope_missing'] : 'Please choose at least one scope.';
			}
			else
			{
				$created = BMAppPassword::Create($userID, $label, $scopes, $expiresInDays, $clientHint);
				if($created === false)
				{
					$appPwError = isset($lang_user['apppw_error_create'])
						? $lang_user['apppw_error_create'] : 'Could not create app password (limit reached?).';
				}
				else
				{
					$newAppPwPlain = $created['plain'];
					$newAppPwLabel = $created['label'];
					$appPwInfo = isset($lang_user['apppw_created'])
						? $lang_user['apppw_created'] : 'App password created. Copy it now - it will not be shown again.';
				}
			}
		}
		else if($do === 'revoke')
		{
			$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
			if($id > 0 && BMAppPassword::Revoke($userID, $id))
			{
				$appPwInfo = isset($lang_user['apppw_revoked'])
					? $lang_user['apppw_revoked'] : 'App password has been revoked.';
			}
			else
			{
				$appPwError = isset($lang_user['apppw_error_generic'])
					? $lang_user['apppw_error_generic'] : 'Operation failed.';
			}
		}
		else if($do === 'rename')
		{
			$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
			$label = isset($_POST['label']) ? (string)$_POST['label'] : '';
			if($id > 0 && trim($label) !== '' && BMAppPassword::Rename($userID, $id, $label))
			{
				$appPwInfo = isset($lang_user['apppw_renamed'])
					? $lang_user['apppw_renamed'] : 'App password renamed.';
			}
			else
			{
				$appPwError = isset($lang_user['apppw_error_generic'])
					? $lang_user['apppw_error_generic'] : 'Operation failed.';
			}
		}
		else if($do === 'revokeall')
		{
			BMAppPassword::RevokeAllForUser($userID, 'user_selfservice');
			$appPwInfo = isset($lang_user['apppw_revoked_all'])
				? $lang_user['apppw_revoked_all'] : 'All app passwords have been revoked.';
		}
	}

	$rows = BMAppPassword::ListForUser($userID);
	$selectable = BMAppPassword::SelectableScopesForGroup($groupID);
	$selectableMap = array();
	foreach(BMAppPassword::AllScopes() as $s)
		$selectableMap[$s] = in_array($s, $selectable, true);
	$mailPrepared = !BMAppPassword::AreMailScopesEnabled();

	$hasMfa = BMMfa::IsLoginReady('user', $userID);
	$davEnforceMode = BMAppPassword::EnforcementMode(BMAppPassword::SCOPE_CALDAV);

	$tpl->assign('appPwRows', $rows);
	$tpl->assign('appPwSelectableScopes', $selectable);
	$tpl->assign('appPwSelectable', $selectableMap);
	$tpl->assign('appPwAllScopes', BMAppPassword::AllScopes());
	$tpl->assign('appPwMailPrepared', $mailPrepared);
	$tpl->assign('appPwNowTs', time());
	$tpl->assign('appPwError', $appPwError);
	$tpl->assign('appPwInfo',  $appPwInfo);
	$tpl->assign('appPwNewPlain', $newAppPwPlain);
	$tpl->assign('appPwNewLabel', $newAppPwLabel);
	$tpl->assign('appPwUserHasMfa', $hasMfa);
	$tpl->assign('appPwDavEnforceMode', $davEnforceMode);
	$tpl->assign('appPwAdminMaxExpiryDays', isset($bm_prefs['app_password_expiry_days'])
		? (int)$bm_prefs['app_password_expiry_days'] : 0);
	$tpl->assign('appPwMaxPerUser', isset($bm_prefs['app_password_max_per_user'])
		? (int)$bm_prefs['app_password_max_per_user'] : 20);
	$tpl->assign('pageTitle', isset($lang_user['apppasswords']) ? $lang_user['apppasswords'] : 'App passwords');
	$tpl->assign('pageContent', 'li/prefs.apppasswords.tpl');
	$tpl->display('li/index.tpl');
}

/**
 * Try out modules
 */
else
	ModuleFunction('UserPrefsPageHandler', array($_REQUEST['action']));
