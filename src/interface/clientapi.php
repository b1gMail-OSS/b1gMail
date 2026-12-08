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

define('INTERFACE_MODE', true);
if(!defined('B1GMAIL_INIT'))
	require '../serverlib/init.inc.php';
if(!class_exists('BMClientApi'))
	require(B1GMAIL_DIR . 'serverlib/clientapi.class.php');

$exportedClasses = array(
	'BMToolInterface'	=> array(
		'fileName'				=> '../serverlib/toolinterface.class.php',
		'constructorParams'		=> array(),
		'requiredPrivileges'	=> 0
	)
);

$response = array();

// Prevent access, if TOOLBOX_SERVER is not set or empty or not enabled
if (!defined('TOOLBOX_SERVER') OR empty(TOOLBOX_SERVER) OR !BMClientApi::isEnabled()) {
	http_response_code(403);
	$response['status'] = 'ACCESS_DENIED';
	NormalArray2XML($response, 'response');
	exit();
}

if(!isset($_REQUEST['class'])
	|| !isset($exportedClasses[$_REQUEST['class']]))
{
	$response['status'] = 'INVALID_CLASS';
}
else
{
	$classInfo = $exportedClasses[$_REQUEST['class']];

	// load class
	if(!class_exists($_REQUEST['class']))
		include($classInfo['fileName']);

	$method = isset($_REQUEST['method']) ? (string)$_REQUEST['method'] : '';

	if(!RequestPrivileges($classInfo['requiredPrivileges'] | PRIVILEGES_CLIENTAPI, true))
	{
		$response['status'] = 'ACCESS_DENIED';
	}
	else if($method === '' || !BMClientApi::MethodAllowed($method))
	{
		$response['status'] = 'INVALID_METHOD';
		if($method !== '')
			$response['method'] = $method;
	}
	else
	{
		$response['class'] = $_REQUEST['class'];
		$response['method'] = $method;
		$instance = _new($_REQUEST['class'], $classInfo['constructorParams']);
		$params = isset($_REQUEST['params']) && is_array($_REQUEST['params']) ? $_REQUEST['params'] : array();

		if(method_exists($instance, $method))
		{
			$response['status'] = 'OK';
			$response['result'] = call_user_func_array(array(&$instance, $method), $params);
		}
		else if(method_exists($instance, 'HandleNonexistentMethod'))
			call_user_func_array(array(&$instance, 'HandleNonexistentMethod'), array($method, $params, &$response));
		else
			$response['status'] = 'INVALID_METHOD';
	}
}

NormalArray2XML($response, 'response');
