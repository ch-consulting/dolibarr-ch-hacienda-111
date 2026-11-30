<?php
/* Copyright (C) 2026 CH Consulting
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

if (!defined('DOL_DOCUMENT_ROOT') && !empty($_SERVER['CONTEXT_DOCUMENT_ROOT'])) {
	@include $_SERVER['CONTEXT_DOCUMENT_ROOT'].'/main.inc.php';
}
if (!defined('DOL_DOCUMENT_ROOT') && file_exists('../main.inc.php')) {
	@include '../main.inc.php';
}
if (!defined('DOL_DOCUMENT_ROOT') && file_exists('../../main.inc.php')) {
	@include '../../main.inc.php';
}
if (!defined('DOL_DOCUMENT_ROOT') && file_exists('../../../main.inc.php')) {
	@include '../../../main.inc.php';
}
if (!defined('DOL_DOCUMENT_ROOT')) {
	die('Include of main fails');
}

require_once dol_buildpath('/ch-hacienda-111/class/modelo111calculator.class.php', 0);
require_once dol_buildpath('/ch-hacienda-111/class/modelo111docs.class.php', 0);
require_once dol_buildpath('/ch-hacienda-111/class/modelo111exporter.class.php', 0);
dol_include_once('/ch-hacienda-111/lib/chhacienda111.lib.php');

$langs->loadLangs(array('chhacienda111@ch-hacienda-111'));

if (!$user->hasRight('chhacienda111', 'read')) {
	accessforbidden();
}

chhacienda111TelemetryPing($db);
chhacienda111EnsureFormRegistry($db);

$action = GETPOST('action', 'aZ09');
$year = GETPOSTINT('year') > 0 ? GETPOSTINT('year') : (int) date('Y');
$trimestre = GETPOSTINT('trimestre');
if ($trimestre < 1 || $trimestre > 4) {
	$trimestre = (int) ceil((int) date('n') / 3);
}
$id = GETPOSTINT('id');

$calc = new ChHacienda111Calculator($db);
$doc = new ChHacienda111Doc($db);
$canGen = $user->hasRight('chhacienda111', 'generate');

// --- actions ---------------------------------------------------------------
if ($action == 'save' && $canGen) {
	$doc->year = $year;
	$doc->trimestre = $trimestre;
	$r = $calc->calculate($year, $trimestre);
	if (!empty($r['boxes'])) {
		$doc->n_perceptores = $r['boxes']['01'];
		$doc->percepciones = $r['boxes']['02'];
		$doc->retenciones = $r['boxes']['03'];
		$doc->resultado = $r['boxes']['30'];
		$doc->detail_json = json_encode($r['rows']);
		$docId = $doc->create($user);
		if ($docId > 0) {
			$doc->saveDraft(array());
			setEventMessages($langs->trans('ChHacienda111Saved'), null, 'mesgs');
			header('Location: modelo111.php?id='.$docId);
			exit;
		}
		if ($doc->fetchByPeriod($year, $trimestre) > 0) {
			$doc->n_perceptores = $r['boxes']['01'];
			$doc->percepciones = $r['boxes']['02'];
			$doc->retenciones = $r['boxes']['03'];
			$doc->resultado = $r['boxes']['30'];
			$doc->detail_json = json_encode($r['rows']);
			$doc->saveDraft($doc->lines);
			setEventMessages($langs->trans('ChHacienda111Saved'), null, 'mesgs');
			header('Location: modelo111.php?id='.$doc->id);
			exit;
		}
		setEventMessages($doc->error ? $langs->trans($doc->error) : 'Error', null, 'errors');
	}
}
if ($action == 'presented' && $id > 0 && $canGen) {
	if ($doc->fetch($id) > 0 && $doc->markPresented(dol_now()) > 0) {
		setEventMessages($langs->trans('ChHacienda111Presented'), null, 'mesgs');
	}
	header('Location: modelo111.php?id='.$id);
	exit;
}
if ($action == 'addline' && $id > 0 && $canGen) {
	if ($doc->fetch($id) > 0 && $doc->status == 0) {
		$doc->addLine(GETPOST('tipo', 'alphanohtml'), GETPOST('perceptor', 'alphanohtml'), GETPOST('concepto', 'alphanohtml'), price2num(GETPOST('base', 'alphanohtml')), price2num(GETPOST('retencion', 'alphanohtml')));
	}
	header('Location: modelo111.php?id='.$id);
	exit;
}
if ($action == 'delline' && $id > 0 && $canGen) {
	if ($doc->fetch($id) > 0 && $doc->status == 0) {
		$doc->deleteLine(GETPOSTINT('lineid'));
	}
	header('Location: modelo111.php?id='.$id);
	exit;
}
if ($action == 'download' && $id > 0 && $canGen) {
	if ($doc->fetch($id) > 0) {
		$r = $calc->calculate($doc->year, $doc->trimestre);
		ChHacienda111Exporter::outputCsv($doc, $r);
	}
	exit;
}
if ($action == 'confirm_delete' && GETPOST('confirm') == 'yes' && $id > 0 && $canGen) {
	if ($doc->fetch($id) > 0) {
		$doc->delete();
	}
	header('Location: modelo111.php');
	exit;
}

llxHeader('', $langs->trans('MenuModelo111'));

$form = new Form($db);
$token = newToken();
$self = 'modelo111.php';

print load_fiche_titre($langs->trans('MenuModelo111'), '', 'generic');

// period selector
print '<form method="get" action="'.$self.'" class="noborder">';
print $langs->trans('Year').' <input name="year" size="4" value="'.$year.'"> ';
print $langs->trans('ChHacienda111Trimestre').' '.$form->selectarray('trimestre', array(1 => '1T', 2 => '2T', 3 => '3T', 4 => '4T'), $trimestre).' ';
print '<input type="submit" class="button small" value="'.$langs->trans('ChHacienda111Calculate').'"></form><br>';

// current computed result for the selected period
$result = $calc->calculate($year, $trimestre);
$existing = new ChHacienda111Doc($db);
$existsPeriod = $existing->fetchByPeriod($year, $trimestre) > 0;

foreach (array_merge($result['errors'], $result['warnings']) as $w) {
	print '<div class="warning">'.dol_escape_htmltag($langs->trans($w)).'</div>';
}

// boxes
print '<table class="border" style="max-width:560px">';
print '<tr class="liste_titre"><td>Casilla</td><td>Concepto</td><td class="right">Valor</td></tr>';
$boxLabels = array(
	'01' => $langs->trans('ChHacienda111Box01'),
	'02' => $langs->trans('ChHacienda111Box02'),
	'03' => $langs->trans('ChHacienda111Box03'),
	'30' => $langs->trans('ChHacienda111Box30'),
);
foreach ($boxLabels as $k => $lbl) {
	$v = isset($result['boxes'][$k]) ? $result['boxes'][$k] : 0;
	print '<tr class="oddeven"><td><b>'.$k.'</b></td><td>'.$lbl.'</td><td class="right">'.($k == '01' ? (int) $v : price($v).' €').'</td></tr>';
}
print '</table>';

// detail rows
print '<br><h3>'.$langs->trans('ChHacienda111Detail').'</h3>';
print '<table class="noborder centpercent">';
print '<tr class="liste_titre"><td>'.$langs->trans('ChHacienda111Tipo').'</td><td>'.$langs->trans('ChHacienda111Perceptor').'</td><td>'.$langs->trans('ChHacienda111Concepto').'</td><td class="right">'.$langs->trans('ChHacienda111Base').'</td><td class="right">'.$langs->trans('ChHacienda111Retencion').'</td><td></td></tr>';
foreach (array_merge($result['rows'], $result['manual']) as $r) {
	print '<tr class="oddeven"><td>'.dol_escape_htmltag($r['tipo']).'</td><td>'.dol_escape_htmltag($r['perceptor']).'</td><td>'.dol_escape_htmltag((string) $r['concepto']).'</td><td class="right">'.price($r['base']).'</td><td class="right">'.price($r['retencion']).'</td><td></td></tr>';
}

// saved-declaration manual lines (with delete)
if ($id > 0 && $doc->fetch($id) > 0) {
	foreach ($doc->lines as $l) {
		print '<tr class="oddeven"><td>'.dol_escape_htmltag($l->tipo).'</td><td>'.dol_escape_htmltag($l->perceptor).'</td><td>'.dol_escape_htmltag((string) $l->concepto).'</td><td class="right">'.price($l->base).'</td><td class="right">'.price($l->retencion).'</td><td>';
		if ($doc->status == 0 && $canGen) {
			print '<a href="'.$self.'?action=delline&id='.$id.'&lineid='.$l->rowid.'&token='.$token.'">'.img_delete().'</a>';
		}
		print '</td></tr>';
	}
	// add manual line (draft)
	if ($doc->status == 0 && $canGen) {
		print '<tr class="oddeven"><form method="post" action="'.$self.'?id='.$id.'">';
		print '<input type="hidden" name="token" value="'.$token.'"><input type="hidden" name="action" value="addline">';
		print '<td><select name="tipo"><option value="profesional">profesional</option><option value="arrendamiento">arrendamiento</option><option value="premio">premio</option><option value="trabajo">trabajo</option><option value="otro">otro</option></select></td>';
		print '<td><input name="perceptor" size="20" required></td><td><input name="concepto" size="30"></td>';
		print '<td class="right"><input name="base" size="8"></td><td class="right"><input name="retencion" size="8"> <input type="submit" class="button small" value="+"></td><td></td>';
		print '</form></tr>';
	}
}
print '</table>';

// actions
print '<div class="tabsAction">';
if ($canGen) {
	if (!$existsPeriod) {
		print '<a class="butAction" href="'.$self.'?action=save&year='.$year.'&trimestre='.$trimestre.'&token='.$token.'">'.$langs->trans('ChHacienda111Save').'</a>';
	}
	if ($id > 0) {
		if ($doc->status == 0) {
			print '<a class="butAction" href="'.$self.'?action=presented&id='.$id.'&token='.$token.'">'.$langs->trans('ChHacienda111MarkPresented').'</a>';
			print '<a class="butAction" href="'.$self.'?action=download&id='.$id.'&token='.$token.'">CSV</a>';
			print '<a class="butActionDelete" href="'.$self.'?action=confirm_delete&id='.$id.'&token='.$token.'">'.$langs->trans('Delete').'</a>';
		} else {
			print '<a class="butAction" href="'.$self.'?action=download&id='.$id.'&token='.$token.'">CSV</a>';
			print '<span class="badge status4">'.$langs->trans('ChHacienda111StatusPresented').' — '.($doc->date_presentation ? dol_print_date($db->jdate($doc->date_presentation), 'day') : '').'</span>';
		}
	}
}
print '</div>';
if ($action == 'confirm_delete') {
	print $form->formconfirm($self.'?action=confirm_delete&id='.$id.'&confirm=yes&token='.$token, $langs->trans('Delete'), $langs->trans('ChHacienda111DeleteConfirm'), 'confirm_delete', '', '', 1);
}

// history
$history = $doc->fetchAll();
if (!empty($history)) {
	print '<br><h3>'.$langs->trans('ChHacienda111History').'</h3>';
	print '<table class="noborder" style="max-width:720px">';
	print '<tr class="liste_titre"><td>'.$langs->trans('ChHacienda111Ref').'</td><td>'.$langs->trans('ChHacienda111Period').'</td><td class="right">'.$langs->trans('ChHacienda111Retencion').'</td><td>'.$langs->trans('Status').'</td><td>'.$langs->trans('ChHacienda111PresentedOn').'</td></tr>';
	foreach ($history as $h) {
		print '<tr class="oddeven"><td><a href="'.$self.'?id='.$h->id.'&year='.$h->year.'&trimestre='.$h->trimestre.'">'.dol_escape_htmltag($h->ref).'</a></td>';
		print '<td>'.$h->year.' T'.$h->trimestre.'</td><td class="right">'.price($h->retenciones).' €</td>';
		print '<td>'.($h->status == 1 ? '<span class="badge status4">'.$langs->trans('ChHacienda111StatusPresented').'</span>' : '<span class="badge status0">'.$langs->trans('ChHacienda111StatusDraft').'</span>').'</td>';
		print '<td>'.($h->date_presentation ? dol_print_date($db->jdate($h->date_presentation), 'day') : '&mdash;').'</td></tr>';
	}
	print '</table>';
}

llxFooter();
$db->close();
