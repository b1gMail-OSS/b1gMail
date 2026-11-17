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

if(!defined('ADMIN_MODE'))
	define('ADMIN_MODE', true);
include '../serverlib/init.inc.php';
AdminIpWhitelistEnforce();

// Resume session cookie from login (legacy sid mode keeps use_cookies=0 in init).
SessionEnsureActiveWithCookie();

if(SessionIsLogoutRequest())
{
	SessionHandleAdminLogout();
	exit();
}

$sessionApiActions = array('sessionStatus', 'sessionUnlock', 'sessionKeepAlive', 'sessionLock', 'sessionLockNow');
if(isset($_REQUEST['action']) && in_array($_REQUEST['action'], $sessionApiActions, true))
{
	if(!RequestPrivileges(PRIVILEGES_ADMIN, true))
		SessionJsonResponse(array(
			'ok'             => false,
			'sessionExpired' => true,
			'redirect'       => SessionLoginRedirectUrl(true),
		), 401);

	SessionProcessLifecycleAfterAuth(PRIVILEGES_ADMIN, SessionAllowsLockedAccess());
	SessionHandleAdminApi($_REQUEST['action']);
	exit();
}
if (defined('TOOLBOX_SERVER')) {
    $toolbox_serverurl = TOOLBOX_SERVER;
}
else $toolbox_serverurl = '';

// login as user is off by default (see ENABLE_ADMIN_AUTH in config.inc.php): the buttons only show when it is on
$is_admin_auth_enabled = defined('ENABLE_ADMIN_AUTH') && (ENABLE_ADMIN_AUTH == 1 || ENABLE_ADMIN_AUTH === TRUE) ? 1 : 0;
$tpl->assign('adminauth_button', $is_admin_auth_enabled);

// tables
$customTextsHTML = [
//	'imprint'						=> true
];
$permsTable = [
    'overview' => $lang_admin['overview'],
    'users' => $lang_admin['users'],
    'groups' => $lang_admin['groups'],
    'workgroups' => $lang_admin['workgroups'],
    'activity' => $lang_admin['activity'],
    'abuse' => $lang_admin['abuseprotect'],
    'newsletter' => $lang_admin['newsletter'],
    'payments' => $lang_admin['payments'],
    'optimize' => $lang_admin['optimize'],
    'maintenance' => $lang_admin['maintenance'],
    'stats' => $lang_admin['stats'],
    'logs' => $lang_admin['logs'],
];
$fieldTypeTable = [
    FIELD_CHECKBOX => $lang_admin['checkbox'],
    FIELD_DROPDOWN => $lang_admin['dropdown'],
    FIELD_RADIO => $lang_admin['radio'],
    FIELD_TEXT => $lang_admin['text'],
    FIELD_DATE => $lang_admin['date'],
];
$pluginTypeTable = [
    BMPLUGIN_DEFAULT => $lang_admin['module'],
    BMPLUGIN_FILTER => $lang_admin['filter'],
    BMPLUGIN_WIDGET => $lang_admin['widget'],
];
$statusTable = [
    'yes' => $lang_admin['locked'],
    'no' => $lang_admin['active'],
    'locked' => $lang_admin['notactivated'],
    'delete' => $lang_admin['deleted'],
    'registered' => $lang_admin['registered'],
];
$statusImgTable = [
    'yes' => 'locked',
    'no' => 'active',
    'locked' => 'notactivated',
    'delete' => 'deleted',
    'registered' => 'nologin',
];
$aliasTypeTable = [
    ALIAS_RECIPIENT => $lang_admin['receive'],
    ALIAS_SENDER => $lang_admin['send'],
    ALIAS_SENDER | ALIAS_RECIPIENT => $lang_admin['send'].', '.$lang_admin['receive'],
    ALIAS_SENDER | ALIAS_PENDING => $lang_admin['notconfirmed'],
];
$ruleActionTable = [
    RECVRULE_ACTION_ISRECIPIENT => $lang_admin['isrecipient'],
    RECVRULE_ACTION_SETRECIPIENT => $lang_admin['setrecipient'],
    RECVRULE_ACTION_ADDRECIPIENT => $lang_admin['addrecipient'],
    RECVRULE_ACTION_DELETE => $lang_admin['delete'],
    RECVRULE_ACTION_BOUNCE => $lang_admin['bounce'],
    RECVRULE_ACTION_MARKSPAM => $lang_admin['markspam'],
    RECVRULE_ACTION_MARKINFECTED => $lang_admin['markinfected'],
    RECVRULE_ACTION_SETINFECTION => $lang_admin['setinfection'],
    RECVRULE_ACTION_MARKREAD => $lang_admin['markread'],
];
$ruleTypeTable = [
    RECVRULE_TYPE_INACTIVE => $lang_admin['inactive'],
    RECVRULE_TYPE_RECEIVERULE => $lang_admin['receiverule'],
    RECVRULE_TYPE_CUSTOMRULE => $lang_admin['custom'],
];
$faqRequirementTable = [
    'responder' => $lang_admin['autoresponder'],
    'forward' => $lang_admin['forward'],
    'mail2sms' => $lang_admin['mail2sms'],
    'pop3' => $lang_admin['pop3'],
    'imap' => $lang_admin['imap'],
    'webdav' => $lang_admin['webdav'],
    'checker' => $lang_admin['mailchecker'],
    'webdisk' => $lang_admin['webdisk'],
    'share' => $lang_admin['wdshare'],
    'syncml' => $lang_admin['syncml'],
    'organizerdav' => $lang_admin['organizerdav'],
    'ftsearch' => $lang_admin['ftsearch'],
];
$lockedTypeTable = [
    'start' => $lang_admin['startswith'],
    'mitte' => $lang_admin['contains'],
    'ende' => $lang_admin['endswith'],
    'gleich' => $lang_admin['isequal'],
];
$backupTables = [
    'prefs' => ['prefs', 'ads', 'codes', 'extensions', 'faq', 'gruppen',
                            'locked', 'mods', 'profilfelder', 'recvrules', 'smsgateways',
                            'smstypen', 'staaten', 'texts', 'workgroups', 'workgroups_member',
                            'groupoptions', ],
    'stats' => ['stats'],
    'users' => ['users', 'aliase', 'autoresponder', 'filter', 'filter_actions', 'filter_conditions',
                            'folder_conditions', 'folders', 'pop3', 'signaturen', 'smsend', 'userprefs', ],
    'organizer' => ['adressen', 'adressen_gruppen', 'adressen_gruppen_member', 'addressbooks', 'dates', 'dates_attendees',
                            'dates_groups', 'calendars', 'organizer_shares', 'notes', 'tasks', 'tasklists', ],
    'mails' => ['mails', 'certmails'],
    'webdisk' => ['diskfiles', 'diskfolders', 'diskprops'],
];

// files and folders that should have write permissions
$writeableFiles = [
    'admin/templates/cache/',
    'languages/',
    'logs/',
    'plugins/',
    'plugins/templates/',
    'plugins/templates/images/',
    'plugins/js/',
    'plugins/css/',
    'temp/',
    'temp/session/',
    'temp/cache/',
    'templates/'.$bm_prefs['template'].'/cache/',
];

// htaccess files that should exist
$htaccessFiles = [
    B1GMAIL_DATA_DIR.'.htaccess',
    B1GMAIL_REL.'logs/.htaccess',
    B1GMAIL_REL.'temp/.htaccess',
];

/**
 * check if admin is allowed to do sth.
 *
 * @param string $priv Privilege name
 *
 * @return bool
 */
function AdminAllowed($priv)
{
    global $adminRow;

    return $adminRow['type'] == 0 || isset($adminRow['privileges'][$priv]);
}

/**
 * require privilege.
 *
 * @param string $priv
 */
function AdminRequirePrivilege($priv)
{
    if (!AdminAllowed($priv)) {
        DisplayError(0x02, 'Unauthorized', 'You are not authorized to view or change this dataset or page. Possible reasons are too few permissions or an expired session.',
            sprintf("Requested privileges:\n%s",
                $priv),
            __FILE__,
            __LINE__, 401);
        exit();
    }
}

/**
 * get stat data.
 *
 * @param mixed $types Stat type(s)
 * @param int   $time  Stat time
 *
 * @return array
 */
function GetStatData($types, $time)
{
    global $db;

    // load class, if needed
    if (!class_exists('BMCalendar')) {
        include B1GMAIL_DIR.'serverlib/calendar.class.php';
    }

    // types?
    if (!is_array($types)) {
        $types = [$types];
    }
    $typeList = '\''.implode('\',\'', $types).'\'';

    // pepare result array
    $result = $falseArray = $nullArray = [];
    foreach ($types as $type) {
        $nullArray[$type] = 0;
    }
    foreach ($types as $type) {
        $falseArray[$type] = false;
    }
    for ($i = 1; $i <= BMCalendar::GetDaysInMonth(date('m', $time), date('Y', $time)); ++$i) {
        $result[(int) $i] = (mktime(0, 0, 0, date('m', $time), $i, date('Y', $time)) > time()) ? $falseArray : $nullArray;
    }

    // fetch stats from DB
    $res = $db->Query('SELECT typ,d,SUM(anzahl) AS anzahlSum FROM {pre}stats WHERE typ IN ('.$typeList.') AND m=? AND y=? GROUP BY d ORDER BY d ASC',
        date('m', $time),
        date('Y', $time));
    while ($row = $res->FetchArray(MYSQLI_ASSOC)) {
        $result[(int) $row['d']][$row['typ']] = in_array($row['typ'], ['wd_down', 'wd_up'])
                                                ? round($row['anzahlSum'] / 1024, 2)
                                                : $row['anzahlSum'];
    }
    $res->Free();

    return $result;
}

/**
 * get categorized space usage.
 *
 * @return array
 */
function GetCategorizedSpaceUsage()
{
    global $backupTables, $db, $mysql;

    // get table sizes
    $tableSizes = [];
    $res = $db->Query('SHOW TABLE STATUS');
    while ($row = $res->FetchArray(MYSQLI_ASSOC)) {
        if (substr($row['Name'], 0, strlen($mysql['prefix'])) == $mysql['prefix']) {
            if ($row['Engine'] == 'InnoDB') {
                $val = $row['Data_length'];
            } else {
                $val = $row['Data_length'] - $row['Data_free'];
            }
            $tableSizes[substr($row['Name'], strlen($mysql['prefix']))] = $val;
        }
    }
    $res->Free();

    // estimate sizes
    $sizes = [];
    foreach ($backupTables as $key => $tables) {
        foreach ($tables as $table) {
            if (isset($sizes[$key])) {
                $sizes[$key] += $tableSizes[$table];
            } else {
                $sizes[$key] = $tableSizes[$table];
            }
        }
    }

    // data size for mails + webdisk
    $res = $db->Query('SELECT SUM(size) FROM {pre}mails');
    list($emailSize) = $res->FetchArray(MYSQLI_NUM);
    $res->Free();
    $res = $db->Query('SELECT SUM(size) FROM {pre}diskfiles');
    list($diskSize) = $res->FetchArray(MYSQLI_NUM);
    $res->Free();
    $sizes['mails'] += $emailSize;
    $sizes['webdisk'] += $diskSize;

    // return
    return $sizes;
}

/**
 * get categorizes space usage.
 *
 * @return array
 */
function GetGroupSpaceUsage()
{
    global $db, $mysql;

    $sizes = [];

    // get groups
    $res = $db->Query('SELECT id,titel FROM {pre}gruppen ORDER BY titel ASC');
    while ($row = $res->FetchArray(MYSQLI_ASSOC)) {
        // get sizes
        $res2 = $db->Query('SELECT SUM(mailspace_used),SUM(diskspace_used),COUNT(*) FROM {pre}users WHERE gruppe=?',
            $row['id']);
        list($mailSpace, $diskSpace, $userCount) = $res2->FetchArray(MYSQLI_NUM);
        $res2->Free();
        $sizes[$row['id']] = [
            'title' => $row['titel'],
            'users' => $userCount,
            'size' => $mailSpace + $diskSpace,
        ];
    }
    $res->Free();

    // return
    return $sizes;
}

/**
 * load toolbox config descriptors.
 *
 * @return array
 */
function LoadTbxConfigDescriptors()
{
    global $lang_admin, $lang_user, $lang_client, $bm_prefs;

    $tbxConfig = [];
    include B1GMAIL_DIR.'serverlib/toolbox.config.php';

    function cmpTbxConfig($a, $b)
    {
        if ($a == $b) {
            return 0;
        }

        list($aMajor, $aMinor) = explode('.', $a);
        list($bMajor, $bMinor) = explode('.', $b);

        return ($aMajor * 1000 + $aMinor) - ($bMajor * 1000 + $bMinor);
    }

    uksort($tbxConfig, 'cmpTbxConfig');

    return $tbxConfig;
}

/**
 * block the address of a user and its aliases on own domains for new registrations.
 *
 * @param int    $userID
 * @param string $userMail
 */
function LockUserAddresses($userID, $userMail)
{
    global $db;

    if (!class_exists('BMUser')) {
        include_once B1GMAIL_DIR.'serverlib/user.class.php';
    }

    $addresses = [$userMail];
    $domains   = array_map('strtolower', GetDomainList());
    // only confirmed recipient aliases belong to the user, sender aliases may name other addresses
    $res = $db->Query('SELECT `email` FROM {pre}aliase WHERE `user`=? AND (`type`&?)!=0 AND (`type`&?)=0',
        $userID,
        ALIAS_RECIPIENT,
        ALIAS_PENDING);
    while ($row = $res->FetchArray(MYSQLI_NUM)) {
        if (in_array(strtolower(substr(strrchr($row[0], '@'), 1)), $domains)) {
            $addresses[] = $row[0];
        }
    }
    $res->Free();

    foreach ($addresses as $address) {
        BMUser::LockAddress($address);
    }
}

/**
 * delete an user and associated data.
 *
 * @param int $userID
 */
function DeleteUser($userID, $qAddAND = '')
{
    global $db, $bm_prefs;

    if ($userID <= 0) {
        return false;
    }

    // get mail address
    $res = $db->Query('SELECT email FROM {pre}users WHERE id=?'.$qAddAND,
        $userID);
    if ($res->RowCount() == 0) {
        return false;
    }
    list($userMail) = $res->FetchArray(MYSQLI_NUM);
    $res->Free();

    // nobody may register the address or an alias of the user again
    if (($bm_prefs['lock_deleted_addresses'] ?? 'no') == 'yes') {
        LockUserAddresses($userID, $userMail);
    }

    // module handler
    ModuleFunction('OnDeleteUser', [$userID]);

    // delete blobs
    $blobStorageIDs = [];
    $res = $db->Query('SELECT DISTINCT(`blobstorage`) FROM {pre}mails WHERE userid=?',
        $userID);
    while ($row = $res->FetchArray(MYSQLI_ASSOC)) {
        $blobStorageIDs[] = $row['blobstorage'];
    }
    $res->Free();
    $res = $db->Query('SELECT DISTINCT(`blobstorage`) FROM {pre}diskfiles WHERE `user`=?',
        $userID);
    while ($row = $res->FetchArray(MYSQLI_ASSOC)) {
        $blobStorageIDs[] = $row['blobstorage'];
    }
    $res->Free();
    foreach (array_unique($blobStorageIDs) as $blobStorageID) {
        BMBlobStorage::createProvider($blobStorageID, $userID)->deleteUser();
    }

    // delivery status entries
    $db->Query('DELETE FROM {pre}maildeliverystatus WHERE userid=?',
        $userID);

    // abuse points
    $db->Query('DELETE FROM {pre}abuse_points WHERE userid=?',
        $userID);

    // delete group<->member associations + groups
    $groupIDs = [];
    $res = $db->Query('SELECT id FROM {pre}adressen_gruppen WHERE user=?',
        $userID);
    while ($row = $res->FetchArray(MYSQLI_ASSOC)) {
        $groupIDs[] = $row['id'];
    }
    $res->Free();
    if (count($groupIDs) > 0) {
        $db->Query('DELETE FROM {pre}adressen_gruppen_member WHERE gruppe IN('.implode(',', $groupIDs).')');
        $db->Query('DELETE FROM {pre}adressen_gruppen WHERE user=?',
            $userID);
    }

    // delete addresses
    $db->Query('DELETE FROM {pre}adressen WHERE user=?',
        $userID);

    // delete address books
    $db->Query('DELETE FROM {pre}addressbooks WHERE user=?',
        $userID);

    // delete aliases
    $db->Query('DELETE FROM {pre}aliase WHERE user=?',
        $userID);

    // delete autoresponder
    $db->Query('DELETE FROM {pre}autoresponder WHERE userid=?',
        $userID);

    // delete calendar dates
    $dateIDs = [];
    $res = $db->Query('SELECT id FROM {pre}dates WHERE user=?',
        $userID);
    while ($row = $res->FetchArray(MYSQLI_ASSOC)) {
        $dateIDs[] = $row['id'];
    }
    $res->Free();
    if (count($dateIDs) > 0) {
        $db->Query('DELETE FROM {pre}dates_attendees WHERE date IN('.implode(',', $dateIDs).')');
        $db->Query('DELETE FROM {pre}dates WHERE user=?',
            $userID);
    }

    // delete calendar groups
    $db->Query('DELETE FROM {pre}dates_groups WHERE user=?',
        $userID);

    // delete calendars
    $db->Query('DELETE FROM {pre}calendars WHERE user=?',
        $userID);

    include_once B1GMAIL_DIR.'serverlib/organizer.collections.inc.php';
    bmOrganizerDeleteUserShares($userID);

    // delete disk props
    $db->Query('DELETE FROM {pre}diskprops WHERE user=?',
        $userID);

    // delete disk locks
    $db->Query('DELETE FROM {pre}disklocks WHERE user=?',
        $userID);

    // delete disk folders
    $db->Query('DELETE FROM {pre}diskfolders WHERE user=?',
        $userID);

    // delete disk files
    $db->Query('DELETE FROM {pre}diskfiles WHERE user=?',
        $userID);

    // delete cert mails
    $db->Query('DELETE FROM {pre}certmails WHERE user=?',
        $userID);

    // delete filters
    $filterIDs = [];
    $res = $db->Query('SELECT id FROM {pre}filter WHERE userid=?',
        $userID);
    while ($row = $res->FetchArray(MYSQLI_ASSOC)) {
        $filterIDs[] = $row['id'];
    }
    $res->Free();
    if (count($filterIDs) > 0) {
        $db->Query('DELETE FROM {pre}filter_actions WHERE filter IN('.implode(',', $filterIDs).')');
        $db->Query('DELETE FROM {pre}filter_conditions WHERE filter IN('.implode(',', $filterIDs).')');
        $db->Query('DELETE FROM {pre}filter WHERE userid=?',
            $userID);
    }

    // delete folder conditions + folders
    $folderIDs = [];
    $res = $db->Query('SELECT id FROM {pre}folders WHERE userid=?',
        $userID);
    while ($row = $res->FetchArray(MYSQLI_ASSOC)) {
        $folderIDs[] = $row['id'];
    }
    $res->Free();
    if (count($folderIDs) > 0) {
        $db->Query('DELETE FROM {pre}folder_conditions WHERE folder IN('.implode(',', $folderIDs).')');
        $db->Query('DELETE FROM {pre}folders WHERE userid=?',
            $userID);
    }

    // delete mails
    $db->Query('DELETE FROM {pre}mailnotes WHERE `mailid` IN (SELECT `id` FROM {pre}mails WHERE `userid`=?)',
        $userID);
    $db->Query('DELETE FROM {pre}mails WHERE userid=?',
        $userID);
    $db->Query('DELETE FROM {pre}attachments WHERE userid=?',
        $userID);

    // delete notes
    $db->Query('DELETE FROM {pre}notes WHERE user=?',
        $userID);

    // uid index + ext. pop3s
    $pop3IDs = [];
    $res = $db->Query('SELECT id FROM {pre}pop3 WHERE user=?',
        $userID);
    while ($row = $res->FetchArray(MYSQLI_ASSOC)) {
        $pop3IDs[] = $row['id'];
    }
    $res->Free();
    if (count($pop3IDs) > 0) {
        $db->Query('DELETE FROM {pre}uidindex WHERE pop3 IN('.implode(',', $pop3IDs).')');
        $db->Query('DELETE FROM {pre}pop3 WHERE user=?',
            $userID);
    }

    // sigs
    $db->Query('DELETE FROM {pre}signaturen WHERE user=?',
        $userID);

    // sent sms
    $db->Query('DELETE FROM {pre}smsend WHERE user=?',
        $userID);

    // spam index
    $db->Query('DELETE FROM {pre}spamindex WHERE userid=?',
        $userID);

    // tasks
    $db->Query('DELETE FROM {pre}tasks WHERE user=?',
        $userID);

    // workgroup memberships
    $db->Query('DELETE FROM {pre}workgroups_member WHERE user=?',
        $userID);

    // certificates
    $db->Query('DELETE FROM {pre}certificates WHERE userid=?',
        $userID);

    // user prefs
    $db->Query('DELETE FROM {pre}userprefs WHERE userid=?',
        $userID);

    // search index
    $indexFileName = DataFilename($userID, 'idx', true);
    if (file_exists($indexFileName)) {
        @unlink($indexFileName);
    }

    // finally, the user record itself
    $db->Query('DELETE FROM {pre}users WHERE id=?',
        $userID);

    // log
    PutLog(sprintf('User <%s> (%d) deleted',
        $userMail,
        $userID),
        PRIO_NOTE,
        __FILE__,
        __LINE__);

    return true;
}

/**
 * @return bool
 */
function AdminRequestIsPost()
{
	return isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST';
}

/**
 * Whitelist ORDER BY column names (never pass request values through).
 *
 * @param mixed $sortBy
 * @param array $allowed
 * @param string $default
 * @return string
 */
function AdminSanitizeSortColumn($sortBy, $allowed, $default)
{
	$sortBy = (string)$sortBy;
	return in_array($sortBy, $allowed, true) ? $sortBy : $default;
}

/**
 * @param mixed $sortOrder
 * @param string $default
 * @return string
 */
function AdminSanitizeSortOrder($sortOrder, $default = 'asc')
{
	$sortOrder = strtolower((string)$sortOrder);
	if($sortOrder === 'asc' || $sortOrder === 'desc')
		return $sortOrder;
	return ($default === 'desc') ? 'desc' : 'asc';
}

/**
 * Bind admin session to password hash and admin id (HMAC, not User-Agent).
 *
 * @param string $passwordHash
 * @param int $adminId
 * @return string
 */
function AdminSessionAuthBind($passwordHash, $adminId)
{
	return hash_hmac('sha256', (string)$passwordHash . "\0" . (int)$adminId, B1GMAIL_SIGNKEY);
}

/**
 * @param string $passwordHash
 * @param int $adminId
 * @param mixed $stored
 * @return bool
 */
function AdminSessionAuthEquals($passwordHash, $adminId, $stored)
{
	if(!is_string($stored) || $stored === '')
		return false;
	return hash_equals(AdminSessionAuthBind($passwordHash, $adminId), $stored);
}

/**
 * Relative ACP target after login. Rejects external and protocol-relative URLs.
 *
 * @param mixed $jump
 * @param string $default
 * @return string
 */
function AdminLoginJumpTarget($jump, $default = 'welcome.php')
{
	$jump = str_replace(array('\\', "\r", "\n", "\0"), '', trim((string)$jump));
	if($jump === '' || strpos($jump, '..') !== false)
		return $default;
	if(preg_match('#^(https?:)?//#i', $jump))
		return $default;
	if(!preg_match('/^[a-zA-Z0-9_.-]+\.php(?:[?#][a-zA-Z0-9_&=%+.,~-]*)?$/', $jump))
		return $default;
	return $jump;
}

/**
 * Derive a safe post-login jump target from the current admin request.
 * Used when a session expires mid-request (e.g. phpinfo iframe).
 *
 * @return string Empty string when no useful jump should be preserved
 */
function AdminSessionLoginJumpFromRequest()
{
	if(isset($_REQUEST['jump']))
		return AdminLoginJumpTarget($_REQUEST['jump'], '');

	$script = '';
	if(!empty($_SERVER['SCRIPT_NAME']))
		$script = basename((string)$_SERVER['SCRIPT_NAME']);

	// Pretty-URL front controller keeps SCRIPT_NAME as app.php
	if(($script === 'app.php' || $script === '')
		&& function_exists('RouteMatchAdminPath')
		&& function_exists('RouteParseAdminPathFromRequest'))
	{
		$match = RouteMatchAdminPath(RouteParseAdminPathFromRequest());
		if(is_array($match) && !empty($match['script']))
			$script = basename((string)$match['script']);
	}

	if($script === '' || $script === 'index.php' || $script === 'app.php')
		return '';
	if(!preg_match('/^[a-zA-Z0-9_.-]+\.php$/', $script))
		return '';

	$action = isset($_REQUEST['action']) ? (string)$_REQUEST['action'] : '';
	$skipActions = array(
		'sessionStatus', 'sessionUnlock', 'sessionKeepAlive', 'sessionLock', 'sessionLockNow',
		'login', 'logout', 'mfaVerify',
	);
	if($action !== '' && in_array($action, $skipActions, true))
		return '';

	// phpinfo is shown in a modal iframe — reopen the modal after login
	if($script === 'welcome.php' && $action === 'phpinfo')
		return 'welcome.php?open=phpinfo';

	$params = array();
	foreach($_GET as $key => $value)
	{
		if(!is_scalar($value))
			continue;
		$key = (string)$key;
		if($key === 'sid' || $key === 'expired' || $key === 'jump'
			|| $key === 'csrf_token' || $key === 'theme')
			continue;
		$params[$key] = (string)$value;
	}
	foreach(array('action', 'do', 'id', 'open') as $key)
	{
		if(!isset($_REQUEST[$key]) || isset($params[$key]) || !is_scalar($_REQUEST[$key]))
			continue;
		$params[$key] = (string)$_REQUEST[$key];
	}

	// Omit default welcome action from the jump URL
	if($script === 'welcome.php' && isset($params['action']) && $params['action'] === 'welcome')
		unset($params['action']);

	$qs = http_build_query($params, '', '&', PHP_QUERY_RFC3986);
	$jump = $script . ($qs !== '' ? '?' . $qs : '');
	return AdminLoginJumpTarget($jump, '');
}

/**
 * Tabler icon for a legacy ACP png from admin/templates/images.
 *
 * $file can also be the name of a Tabler icon with the prefix "ti-", for example "ti-shield-lock". A plugin
 * can use that as admin_page_icon. A file that is not known here is shown as a picture if $imgBase is set.
 *
 * @param string $file
 * @param string $size sm, lg or empty
 * @param string $imgBase URL of the folder with pictures of plugins, empty: unknown files get a dot
 * @return string
 */
function AdminAcpIconHtml($file, $size = '', $imgBase = '')
{
	static $map = array(
		'ico_license.png' => 'home',
		'ico_users.png' => 'users',
		'ico_prefs_misc.png' => 'settings',
		'ico_prefs_common.png' => 'adjustments',
		'ico_prefs_email.png' => 'mail',
		'ico_email.png' => 'mail',
		'rule32.png' => 'filter',
		'filter.png' => 'filter',
		'ico_disk.png' => 'folder',
		'ico_data.png' => 'database',
		'gateway32.png' => 'device-mobile-message',
		'abuse.png' => 'shield-exclamation',
		'abuse32.png' => 'shield-exclamation',
		'coupon.png' => 'ticket',
		'coupon32.png' => 'ticket',
		'field32.png' => 'forms',
		'lang32.png' => 'language',
		'phrases32.png' => 'language',
		'template.png' => 'template',
		'template32.png' => 'template',
		'ad32.png' => 'ad-2',
		'faq32.png' => 'help',
		'country.png' => 'world',
		'country32.png' => 'world',
		'wlayout_add.png' => 'layout-dashboard',
		'wlayout_add32.png' => 'layout-grid-add',
		'start32.png' => 'home',
		'ico_prefs_payments.png' => 'credit-card',
		'ico_pay_banktransfer.png' => 'building-bank',
		'ico_prefs_invoices.png' => 'file-invoice',
		'ico_accentries.png' => 'list-details',
		'toolbox.png' => 'tool',
		'toolbox32.png' => 'tool',
		'user_action.png' => 'users',
		'user_search.png' => 'user-search',
		'user_active32.png' => 'user-check',
		'user_inactive32.png' => 'user-off',
		'ico_group.png' => 'users-group',
		'group32.png' => 'users-group',
		'group_add32.png' => 'users-plus',
		'ico_workgroup.png' => 'building',
		'workgroup32.png' => 'building',
		'workgroup_mail32.png' => 'mail',
		'activity.png' => 'activity',
		'activity32.png' => 'activity',
		'newsletter.png' => 'news',
		'db_optimize.png' => 'database',
		'orphans32.png' => 'trash',
		'trash32.png' => 'trash',
		'stats.png' => 'chart-bar',
		'stats32.png' => 'chart-bar',
		'logs.png' => 'file-text',
		'archiving.png' => 'archive',
		'plugin.png' => 'puzzle',
		'plugin32.png' => 'puzzle',
		'plugin_add.png' => 'plus',
		'updates.png' => 'refresh',
		'ico_prefs_receiving.png' => 'inbox',
		'ico_prefs_sending.png' => 'send',
		'antispam.png' => 'shield-check',
		'antivirus.png' => 'virus',
		'cert32.png' => 'certificate',
		'lockedusername32.png' => 'lock',
		'domain32.png' => 'world-www',
		'cache.png' => 'bolt',
		'captcha32.png' => 'shield',
		'ico_prefs_signup.png' => 'user-plus',
		'tab_order32.png' => 'list',
		'search32.png' => 'search',
		'fetch.png' => 'download',
		'info32.png' => 'info-circle',
		'type32.png' => 'category',
		'filetype.png' => 'file',
		'extension.png' => 'puzzle',
		'tempfiles.png' => 'files',
		'dot.png' => 'list-check',
		'sort_asc.png' => 'arrow-narrow-up',
		'sort_desc.png' => 'arrow-narrow-down',
		'yes.png' => 'check text-success',
		'no.png' => 'x text-danger',
		'delete.png' => 'trash',
		'edit.png' => 'pencil',
		'alias.png' => 'at',
		'file.png' => 'file',
		'unlock.png' => 'lock-open',
		'warning.png' => 'alert-triangle text-warning',
		'warning32.png' => 'alert-triangle text-warning',
		'error.png' => 'alert-circle text-danger',
		'ok.png' => 'circle-check text-success',
		'info.png' => 'info-circle text-azure',
		'debug.png' => 'bug',
		'help.png' => 'help',
		'go.png' => 'arrow-right',
		'indicator_yellow.png' => 'alert-triangle text-warning',
		'indicator_red.png' => 'alert-circle text-danger',
		'backup32.png' => 'database-export',
		'certadd32.png' => 'certificate',
		'contract.png' => 'chevron-down',
		'expand.png' => 'chevron-right',
		'ico_prefs_ssl.png' => 'lock',
		'ico_sharedfolder.png' => 'folders',
		'plugin_switch.png' => 'toggle-left',
		'start.png' => 'home',
		'email.png' => 'mail',
		'sms.png' => 'device-mobile-message',
		'webdisk.png' => 'folder',
		'prefs.png' => 'settings',

		// pictures of the bundled plugins (admin_page_icon), they used to be coloured
		'accountmirror_logo.png'	=> 'user-share',
		'addalias_icon.png'			=> 'at',
		'bms_logo.png'				=> 'server',
		'modfax_logo.png'			=> 'printer',
		'modsig_sig32.png'			=> 'signature',
		'mybb32.png'				=> 'messages',
		'news_icon.png'				=> 'news',
		'openfire_icon.png'			=> 'message-2',
		'pacc_logo16.png'			=> 'crown',
	);
	$file = basename(str_replace('\\', '/', (string)$file));
	if(preg_match('/^ti-([a-z0-9-]+)$/', $file, $match))
		$spec = $match[1];
	else if(isset($map[$file]))
		$spec = $map[$file];
	else if($imgBase !== '' && $file !== '')
		return '<img src="' . htmlspecialchars($imgBase . rawurlencode($file), ENT_QUOTES) . '" height="16" alt="" />';
	else
		$spec = 'point';
	$parts = preg_split('/\s+/', trim($spec));
	$icon = array_shift($parts);
	if(!preg_match('/^[a-z0-9-]+$/', (string)$icon))
		$icon = 'point';
	$extra = '';
	foreach($parts as $part)
	{
		if(preg_match('/^[a-z0-9-]+$/', $part))
			$extra .= ' ' . $part;
	}
	$sizeClass = ($size === 'lg') ? ' acp-icon-lg' : (($size === 'sm') ? ' acp-icon-sm' : '');
	return '<i class="ti ti-' . $icon . $extra . $sizeClass . '" aria-hidden="true"></i>';
}

/**
 * Smarty: {acpicon file="ico_users.png"}, optional: size="sm|lg", imgbase="URL of the folder with plugin pictures"
 *
 * @param array $params
 * @param mixed $smarty
 * @return string
 */
function AdminAcpIcon($params, $smarty)
{
	$file = isset($params['file']) ? $params['file'] : '';
	$size = isset($params['size']) ? (string)$params['size'] : '';
	if($size !== 'sm' && $size !== 'lg')
		$size = '';
	$imgBase = isset($params['imgbase']) ? (string)$params['imgbase'] : '';
	return AdminAcpIconHtml($file, $size, $imgBase);
}

$tpl->registerPlugin('function', 'acpicon', 'AdminAcpIcon');
