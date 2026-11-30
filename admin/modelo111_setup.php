<?php
/* Copyright (C) 2026 CH Consulting */

if (!defined('DOL_DOCUMENT_ROOT') && !empty($_SERVER['CONTEXT_DOCUMENT_ROOT'])) {
	@include $_SERVER['CONTEXT_DOCUMENT_ROOT'].'/main.inc.php';
}
if (!defined('DOL_DOCUMENT_ROOT') && file_exists('../../main.inc.php')) {
	@include '../../main.inc.php';
}
if (!defined('DOL_DOCUMENT_ROOT') && file_exists('../../../main.inc.php')) {
	@include '../../../main.inc.php';
}
if (!defined('DOL_DOCUMENT_ROOT') && file_exists('../../../../main.inc.php')) {
	@include '../../../../main.inc.php';
}
if (!defined('DOL_DOCUMENT_ROOT')) {
	die('Include of main fails');
}

require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
dol_include_once('/ch-hacienda-111/lib/chhacienda111.lib.php');

$langs->loadLangs(array('admin', 'chhacienda111@ch-hacienda-111'));

if (!$user->hasRight('chhacienda111', 'admin')) {
	accessforbidden();
}

$action = GETPOST('action', 'aZ09');

if ($action == 'save') {
	dolibarr_set_const($db, 'CHHACIENDA111_CONTACT_NAME', GETPOST('contact_name', 'alphanohtml'), 'chaine', 0, '', $conf->entity);
	dolibarr_set_const($db, 'CHHACIENDA111_CONTACT_PHONE', GETPOST('contact_phone', 'alphanohtml'), 'chaine', 0, '', $conf->entity);
	dolibarr_set_const($db, 'CHHACIENDA111_TELEMETRY', GETPOSTINT('telemetry'), 'chaine', 0, '', $conf->entity);
	setEventMessages($langs->trans('ChHacienda111SetupSaved'), null, 'mesgs');
	header('Location: modelo111_setup.php');
	exit;
}

llxHeader('', $langs->trans('ChHacienda111Setup'));

$head = chhacienda111AdminPrepareHead();
print dol_get_fiche_head($head, 'settings', $langs->trans('ChHacienda111Setup'), -1, '');

print '<form method="post" action="modelo111_setup.php">';
print '<input type="hidden" name="token" value="'.newToken().'"><input type="hidden" name="action" value="save">';
print '<table class="border centpercent" style="max-width:640px">';
print '<tr><td class="titlefield">'.$langs->trans('ChHacienda111ContactName').'</td>';
print '<td><input name="contact_name" size="40" value="'.dol_escape_htmltag(getDolGlobalString('CHHACIENDA111_CONTACT_NAME')).'"></td></tr>';
print '<tr><td>'.$langs->trans('ChHacienda111ContactPhone').'</td>';
print '<td><input name="contact_phone" size="20" value="'.dol_escape_htmltag(getDolGlobalString('CHHACIENDA111_CONTACT_PHONE')).'"></td></tr>';
print '<tr><td>'.$langs->trans('ChHacienda111Telemetry').'</td>';
print '<td><input type="checkbox" name="telemetry" value="1"'.(getDolGlobalInt('CHHACIENDA111_TELEMETRY', 0) ? ' checked' : '').'></td></tr>';
print '</table>';
print '<div class="center" style="margin:14px 0"><input type="submit" class="button" value="'.$langs->trans('Save').'"></div>';
print '</form>';

print dol_get_fiche_end();
llxFooter();
$db->close();
