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
		print "01;Nº perceptores (trabajo);".(isset($b['01']) ? (int) $b['01'] : 0)."\n";
		print "02;Percepciones trabajo;".$num(isset($b['02']) ? $b['02'] : 0)."\n";
		print "03;Retenciones trabajo;".$num(isset($b['03']) ? $b['03'] : 0)."\n";
		print "04;Nº perceptores (act. económicas);".(isset($b['04']) ? (int) $b['04'] : 0)."\n";
		print "05;Percepciones act. económicas;".$num(isset($b['05']) ? $b['05'] : 0)."\n";
		print "06;Retenciones act. económicas;".$num(isset($b['06']) ? $b['06'] : 0)."\n";
		print "07;Nº perceptores (premios);".(isset($b['07']) ? (int) $b['07'] : 0)."\n";
		print "08;Percepciones premios;".$num(isset($b['08']) ? $b['08'] : 0)."\n";
		print "09;Retenciones premios;".$num(isset($b['09']) ? $b['09'] : 0)."\n";
		print "13;Nº perceptores (arrendamientos);".(isset($b['13']) ? (int) $b['13'] : 0)."\n";
		print "14;Percepciones arrendamientos;".$num(isset($b['14']) ? $b['14'] : 0)."\n";
		print "15;Retenciones arrendamientos;".$num(isset($b['15']) ? $b['15'] : 0)."\n";
		print "30;Resultado a ingresar;".$num(isset($b['30']) ? $b['30'] : 0)."\n\n";

		print "DETALLE POR PERCEPTOR\n";
		print "tipo;perceptor;concepto;base;retencion\n";
		foreach (array_merge(isset($result['rows']) ? $result['rows'] : array(), isset($result['manual']) ? $result['manual'] : array()) as $r) {
			print chCsvSafe($r['tipo']).';'.chCsvSafe(str_replace(';', ',', $r['perceptor'])).';'.chCsvSafe(str_replace(';', ',', (string) $r['concepto'])).';'.$num($r['base']).';'.$num($r['retencion'])."\n";
		}
		exit;
	}
}
