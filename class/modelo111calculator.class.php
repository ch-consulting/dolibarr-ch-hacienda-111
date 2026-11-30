<?php
/* Copyright (C) 2026 CH Consulting
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file       class/modelo111calculator.class.php
 * \ingroup    chhacienda111
 * \brief      Modelo 111 calculation: quarterly IRPF withholdings.
 */

/**
 * Aggregates payslip IRPF retentions (chnominas) plus manual lines
 * into the Modelo 111 boxes.
 */
class ChHacienda111Calculator
{
	public $db;
	public $errors = array();
	public $warnings = array();
	public $year;
	public $trimestre;
	public $boxes = array();
	public $data = array();
	public $rows = array();      // per-perceptor detail
	public $manual = array();    // manual lines attached

	public function __construct($db)
	{
		$this->db = $db;
	}

	/**
	 * Months covered by a quarter.
	 *
	 * @param int $trimestre 1..4
	 * @return array [m1,m2,m3]
	 */
	public static function quarterMonths($trimestre)
	{
		$m1 = ((int) $trimestre - 1) * 3 + 1;
		return array($m1, $m1 + 1, $m1 + 2);
	}

	/**
	 * Compute the quarter totals. Does not persist anything.
	 *
	 * @param int $year      Year
	 * @param int $trimestre 1..4
	 * @return array {boxes, rows, manual, warnings, errors}
	 */
	public function calculate($year, $trimestre)
	{
		global $conf;
		$this->year = (int) $year;
		$this->trimestre = (int) $trimestre;
		$this->boxes = array();
		$this->rows = array();
		$this->manual = array();
		$this->warnings = array();
		$this->errors = array();

		if ($this->trimestre < 1 || $this->trimestre > 4 || $this->year < 2000) {
			$this->errors[] = 'Periodo no válido';
			return array('boxes' => array(), 'rows' => array(), 'warnings' => $this->warnings, 'errors' => $this->errors);
		}

		$months = implode(',', self::quarterMonths($this->trimestre));

		// --- payslip retentions (chnominas) -----------------------------------
		$tbl = $this->db->query("SHOW TABLES LIKE '".$this->db->prefix()."chnominas_payslip'");
		if ($tbl && $this->db->num_rows($tbl) > 0) {
			$sql = "SELECT u.lastname, u.firstname, u.login, c.ref AS contract_ref,"
				." COUNT(DISTINCT p.rowid) AS n_nominas,"
				." SUM(p.bruto) AS percepciones,"
				." SUM(pl.importe) AS retenciones"
				." FROM ".$this->db->prefix()."chnominas_payslip p"
				." JOIN ".$this->db->prefix()."chnominas_contract c ON c.rowid = p.fk_contract"
				." JOIN ".$this->db->prefix()."user u ON u.rowid = p.fk_user"
				." JOIN ".$this->db->prefix()."chnominas_payslip_line pl"
				."  ON pl.fk_payslip = p.rowid AND pl.tipo = 'deduccion' AND pl.concepto LIKE 'Retención IRPF%'"
				." WHERE p.entity = ".((int) $conf->entity)
				." AND p.year = ".((int) $this->year)." AND p.month IN (".$months.")"
				." AND p.status IN (1,2)"
				." GROUP BY u.rowid ORDER BY u.lastname, u.firstname";
			$res = $this->db->query($sql);
			if ($res) {
				while ($o = $this->db->fetch_object($res)) {
					$this->rows[] = array(
						'tipo' => 'trabajo',
						'perceptor' => trim($o->lastname.' '.$o->firstname) !== '' ? trim($o->lastname.' '.$o->firstname) : $o->login,
						'concepto' => 'Nóminas '.$o->contract_ref.' ('.$o->n_nominas.')',
						'base' => (float) $o->percepciones,
						'retencion' => (float) $o->retenciones,
					);
				}
			} else {
				$this->errors[] = $this->db->lasterror();
			}
		} else {
			$this->warnings[] = 'El módulo chnominas no está instalado — solo se contarán las líneas manuales';
		}

		// --- manual lines of a saved declaration ------------------------------
		$decl = $this->db->query("SELECT rowid FROM ".$this->db->prefix()."chhacienda111 WHERE entity = ".((int) $conf->entity)." AND year = ".((int) $this->year)." AND trimestre = ".((int) $this->trimestre));
		if ($decl && ($d = $this->db->fetch_object($decl))) {
			$res = $this->db->query("SELECT * FROM ".$this->db->prefix()."chhacienda111_line WHERE fk_111 = ".((int) $d->rowid)." ORDER BY position, rowid");
			while ($res && ($o = $this->db->fetch_object($res))) {
				$this->manual[] = array(
					'tipo' => $o->tipo,
					'perceptor' => $o->perceptor,
					'concepto' => $o->concepto,
					'base' => (float) $o->base,
					'retencion' => (float) $o->retencion,
				);
			}
		}

		// --- boxes --------------------------------------------------------------
		$percepciones = 0.0;
		$retenciones = 0.0;
		$perceptores = array();
		foreach ($this->rows as $r) {
			$percepciones += $r['base'];
			$retenciones += $r['retencion'];
			$perceptores[$r['perceptor']] = 1;
		}
		foreach ($this->manual as $m) {
			$percepciones += $m['base'];
			$retenciones += $m['retencion'];
			$perceptores[$m['perceptor']] = 1;
		}

		$this->boxes = array(
			'01' => count($perceptores),                       // nº perceptores
			'02' => round($percepciones, 2),                   // importe percepciones
			'03' => round($retenciones, 2),                    // retenciones practicadas
			'30' => round($retenciones, 2),                    // resultado a ingresar
		);

		return array(
			'boxes' => $this->boxes,
			'rows' => $this->rows,
			'manual' => $this->manual,
			'warnings' => $this->warnings,
			'errors' => $this->errors,
		);
	}
}
