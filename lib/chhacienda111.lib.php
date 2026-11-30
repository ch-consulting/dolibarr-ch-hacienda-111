<?php
/* Copyright (C) 2026 CH Consulting
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file       lib/chhacienda111.lib.php
 * \ingroup    chhacienda111
 * \brief      Common functions for the ch-hacienda-111 module.
 */

/**
 * Escape a CSV cell against spreadsheet formula injection: prefix a
 * single quote when the value starts (after spaces/tabs) with = + - @.
 *
 * @param mixed $s Cell value
 * @return string
 */
if (!function_exists('chCsvSafe')) {
	function chCsvSafe($s)
	{
		$s = (string) $s;
		return preg_match('/^[\t ]*[=+\-@]/', $s) ? "'".$s : $s;
	}
}

/**
 * Prepare admin pages head (tabs)
 *
 * @return array
 */
function chhacienda111AdminPrepareHead()
{
	global $langs;

	$langs->load('chhacienda111@ch-hacienda-111');

	$head = array();
	$head[] = array(dol_buildpath('/ch-hacienda-111/admin/modelo111_setup.php', 1), $langs->trans('Settings'), 'settings');
	$head[] = array(dol_buildpath('/ch-hacienda-111/modelo111.php', 1), $langs->trans('MenuModelo111'), 'modelo111');

	return $head;
}

/**
 * Self-heal the CH_FORM_111 registry const (written on module init;
 * re-written here if a zip update wiped it). Cheap one-off check.
 *
 * @param DoliDB $db Database
 * @return void
 */
function chhacienda111EnsureFormRegistry($db)
{
	global $conf;
	if (!getDolGlobalString('CH_FORM_111')) {
		if (!function_exists('dolibarr_set_const')) {
			require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
		}
		dolibarr_set_const($db, 'CH_FORM_111', json_encode(array(
			'label' => 'Modelo 111',
			'page' => '/custom/ch-hacienda-111/modelo111.php',
		)), 'chaine', 0, '', $conf->entity);
	}
}

/**
 * Opt-in usage telemetry: one anonymous ping per day (domain + versions +
 * license state). Enabled only via CHHACIENDA111_TELEMETRY in the module setup.
 * No content or user data is ever sent.
 *
 * @param DoliDB $db Database
 * @return void
 */
function chhacienda111TelemetryPing($db)
{
	if (!function_exists('dolibarr_set_const')) {
		require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
	}
	global $conf;
	if (!getDolGlobalInt('CHHACIENDA111_TELEMETRY', 0)) {
		return;
	}
	$last = (int) getDolGlobalString('CHHACIENDA111_TELEMETRY_LAST', '0');
	if ($last > time() - 86400) {
		return;
	}
	dolibarr_set_const($db, 'CHHACIENDA111_TELEMETRY_LAST', (string) time(), 'chaine', 0, '', $conf->entity);

	$host = '';
	if (!empty($conf->global->MAIN_URL_ROOT)) {
		$host = strtolower((string) parse_url($conf->global->MAIN_URL_ROOT, PHP_URL_HOST));
	}
	if ($host === '' || $host === 'localhost') {
		$host = strtolower(preg_replace('/:\d+$/', '', (string) $_SERVER['HTTP_HOST']));
	}
	$engine = 'mysql';
	$v = strtolower((string) $db->getVersion());
	if (strpos($v, 'mariadb') !== false) {
		$engine = 'mariadb';
	} elseif ($db->type == 'pgsql') {
		$engine = 'pgsql';
	}
	$fields = array(
		'product' => 'ch-hacienda-111',
		'domain' => $host,
		'module_version' => '1.0.0',
		'dolibarr_version' => DOL_VERSION,
		'php_version' => PHP_VERSION,
		'db_engine' => $engine,
		'db_version' => $v,
		'license' => 'free',
		'lang' => getDolGlobalString('MAIN_LANG_DEFAULT'),
	);
	$ch = curl_init('https://my.quierohosting.es/api/v1/telemetry');
	curl_setopt_array($ch, array(
		CURLOPT_RETURNTRANSFER => true,
		CURLOPT_POST => true,
		CURLOPT_POSTFIELDS => http_build_query($fields),
		CURLOPT_HTTPHEADER => array('Accept: application/json'),
		CURLOPT_CONNECTTIMEOUT_MS => 500,
		CURLOPT_TIMEOUT_MS => 1500,
	));
	curl_exec($ch);
	curl_close($ch);
}
