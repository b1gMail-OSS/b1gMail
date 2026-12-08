<?php
/*
 * b1gMail
 * Copyright (c) b1gMail.eu Project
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
	die('Directly calling this file is not supported');

/**
 * BMClientApi class
 */
class BMClientApi
{

	/**
	* @return bool
	*/
	public static function isEnabled()
	{
		global $bm_prefs;

		if(defined('B1GMAIL_CLIENTAPI'))
		{
			$v = B1GMAIL_CLIENTAPI;
			if($v === true || $v === 1 || $v === '1' || $v === 'yes')
				return true;
			return false;
		}

		return is_array($bm_prefs)
			&& isset($bm_prefs['clientapi_enable'])
			&& $bm_prefs['clientapi_enable'] === 'yes';
	}

	/**
	* Methods the official BMToolbox (and Fax plugin) actually call.
	*
	* @return array
	*/
	public static function AllowedMethods()
	{
		return array(
			'CheckLogin',
			'CheckForMails',
			'CreateWebSession',
			'SendSMS',
			'GetSMSOutbox',
			'GetSMSAddressbook',
			'GetWebdiskFolder',
			'CreateWebdiskFolder',
			'DeleteWebdiskFile',
			'DeleteWebdiskFolder',
			'GetWebdiskFileInfo',
			'CreateWebdiskFile',
			'GetWebdiskFile',
			'CreateDraft',
			'DownloadCurrentVersion',
			'GetFaxPrice',
			'SendFax',
		);
	}

	/**
	* @param string $method
	* @return bool
	*/
	public static function MethodAllowed($method)
	{
		return in_array((string)$method, self::AllowedMethods(), true);
	}

	/**
	* @return string
	*/
	public static function Pepper()
	{
		return defined('B1GMAIL_SIGNKEY') ? (string)B1GMAIL_SIGNKEY : '';
	}

	/**
	* HMAC of the MD5 the Toolbox sends (md5 of UTF-8 password).
	*
	* @param string $passwordMd5
	* @return string
	*/
	public static function VerifierFromMd5($passwordMd5)
	{
		return hash_hmac('sha256', strtolower(trim((string)$passwordMd5)), self::Pepper());
	}

	/**
	* Store Toolbox verifier after a plaintext password is known.
	*
	* @param int    $userID
	* @param string $passwordPlain
	*/
	public static function RememberPassword($userID, $passwordPlain)
	{
		global $db;

		$userID = (int)$userID;
		$passwordPlain = (string)$passwordPlain;
		if($userID <= 0 || $passwordPlain === '')
			return;

		$hashes = array(md5($passwordPlain));
		$decoded = CharsetDecode($passwordPlain, false, 'ISO-8859-15');
		if($decoded !== '' && $decoded !== $passwordPlain)
			$hashes[] = md5($decoded);

		$verifier = self::VerifierFromMd5($hashes[0]);
		$db->Query('UPDATE {pre}users SET tbx_pass=? WHERE id=?',
			$verifier,
			$userID);
	}

	/**
	* @param int    $userID
	* @param string $passwordMd5
	*/
	public static function RememberMd5($userID, $passwordMd5)
	{
		global $db;

		$userID = (int)$userID;
		$passwordMd5 = strtolower(trim((string)$passwordMd5));
		if($userID <= 0 || !preg_match('/^[a-f0-9]{32}$/', $passwordMd5))
			return;

		$db->Query('UPDATE {pre}users SET tbx_pass=? WHERE id=?',
			self::VerifierFromMd5($passwordMd5),
			$userID);
	}

	/**
	* IP fail window for Toolbox CheckLogin / CreateWebSession.
	*
	* @return bool
	*/
	public static function RateLimitAllow()
	{
		$ip = isset($_SERVER['REMOTE_ADDR']) ? (string)$_SERVER['REMOTE_ADDR'] : '0';
		$dir = B1GMAIL_DIR . 'temp/';
		if(!is_dir($dir) || !is_writable($dir))
			return true;

		$file = $dir . 'clientapi_rl_' . hash('sha256', $ip) . '.tmp';
		$now = time();
		$window = 15 * TIME_ONE_MINUTE;
		$max = 20;

		$times = array();
		if(is_file($file))
		{
			$decoded = json_decode((string)@file_get_contents($file), true);
			if(is_array($decoded))
				$times = $decoded;
		}

		$fresh = array();
		foreach($times as $stamp)
		{
			if((int)$stamp > $now - $window)
				$fresh[] = (int)$stamp;
		}

		return count($fresh) < $max;
	}

	public static function RateLimitFail()
	{
		$ip = isset($_SERVER['REMOTE_ADDR']) ? (string)$_SERVER['REMOTE_ADDR'] : '0';
		$dir = B1GMAIL_DIR . 'temp/';
		if(!is_dir($dir) || !is_writable($dir))
			return;

		$file = $dir . 'clientapi_rl_' . hash('sha256', $ip) . '.tmp';
		$now = time();
		$window = 15 * TIME_ONE_MINUTE;

		$times = array();
		if(is_file($file))
		{
			$decoded = json_decode((string)@file_get_contents($file), true);
			if(is_array($decoded))
				$times = $decoded;
		}

		$fresh = array();
		foreach($times as $stamp)
		{
			if((int)$stamp > $now - $window)
				$fresh[] = (int)$stamp;
		}
		$fresh[] = $now;
		@file_put_contents($file, json_encode($fresh), LOCK_EX);
	}
}