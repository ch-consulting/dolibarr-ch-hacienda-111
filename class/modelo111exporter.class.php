<?php
/* Copyright (C) 2026 CH Consulting
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file       class/modelo111exporter.class.php
 * \ingroup    chhacienda111
 * \brief      Modelo 111 CSV export (v1 — the AEAT fixed-width file
 *             format is a later milestone, like modelo303exporter).
 */

/**
 * Streams a CSV summary of a computed Modelo 111 quarter.
 */
class ChHacienda111Exporter
{
	/**
	 * Output a CSV (headers + rows) and exit.
	 *
	 * @param object $doc     ChHacienda111Doc (saved declaration)
	 * @param array  $result  calculator result {boxes, rows, manual}
	 * @return void
	 */
	public static function outputCsv($doc, $result)
	{
		$filename = 'modelo111-'.(int) $doc->year.'T'.(int) $doc->trimestre.'.csv';
		header('Content-Type: text/csv; charset=utf-8');
		header('Content-Disposition: attachment; filename="'.$filename.'"');

		$b = isset($result['boxes']) ? $result['boxes'] : array();
		$num = function ($v) {
			return number_format((float) $v, 2, ',', '');
		};

		print "MODELO 111 — RETENCIONES E INGRESOS A CUENTA IRPF\n";
		print "Periodo;".(int) $doc->year." T".(int) $doc->trimestre."\n\n";
		print "CASILLAS\n";
		print "casilla;concepto;valor\n";
		print "01;Nº perceptores;".(isset($b['01']) ? (int) $b['01'] : 0)."\n";
		print "02;Importe de las percepciones;".$num(isset($b['02']) ? $b['02'] : 0)."\n";
		print "03;Retenciones practicadas;".$num(isset($b['03']) ? $b['03'] : 0)."\n";
		print "30;Resultado a ingresar;".$num(isset($b['30']) ? $b['30'] : 0)."\n\n";

		print "DETALLE POR PERCEPTOR\n";
		print "tipo;perceptor;concepto;base;retencion\n";
		foreach (array_merge(isset($result['rows']) ? $result['rows'] : array(), isset($result['manual']) ? $result['manual'] : array()) as $r) {
			print $r['tipo'].';'.str_replace(';', ',', $r['perceptor']).';'.str_replace(';', ',', (string) $r['concepto']).';'.$num($r['base']).';'.$num($r['retencion'])."\n";
		}
		exit;
	}
}
