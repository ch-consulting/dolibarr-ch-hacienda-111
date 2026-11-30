<?php
/* Copyright (C) 2026 CH Consulting
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file       class/modelo111docs.class.php
 * \ingroup    chhacienda111
 * \brief      Modelo 111 declaration persistence (DAO).
 */

/**
 * A saved quarterly declaration + its manual lines.
 */
class ChHacienda111Doc
{
	public $db;
	public $id;
	public $entity;
	public $ref;
	public $year;
	public $trimestre;
	public $n_perceptores = 0;
	public $percepciones = 0.0;
	public $retenciones = 0.0;
	public $resultado = 0.0;
	public $status = 0;
	public $date_presentation;
	public $detail_json;
	public $date_creation;
	public $error;
	public $lines = array();

	public function __construct($db)
	{
		$this->db = $db;
		$this->entity = 1;
	}

	private function hydrate($o)
	{
		$this->id = $o->rowid;
		foreach (array('entity', 'ref', 'year', 'trimestre', 'n_perceptores', 'percepciones', 'retenciones',
			'resultado', 'status', 'date_presentation', 'detail_json', 'date_creation') as $c) {
			$this->{$c} = isset($o->{$c}) ? $o->{$c} : null;
		}
	}

	public function fetch($id)
	{
		$res = $this->db->query("SELECT * FROM ".$this->db->prefix()."chhacienda111 WHERE entity = ".((int) $this->entity)." AND rowid = ".((int) $id));
		$o = $res ? $this->db->fetch_object($res) : null;
		if (!$o) {
			return 0;
		}
		$this->hydrate($o);
		$this->fetchLines();
		return 1;
	}

	/**
	 * Fetch the saved declaration for a period, if any.
	 *
	 * @return int rowid or 0
	 */
	public function fetchByPeriod($year, $trimestre)
	{
		$res = $this->db->query("SELECT * FROM ".$this->db->prefix()."chhacienda111 WHERE entity = ".((int) $this->entity)." AND year = ".((int) $year)." AND trimestre = ".((int) $trimestre));
		$o = $res ? $this->db->fetch_object($res) : null;
		if (!$o) {
			return 0;
		}
		$this->hydrate($o);
		$this->fetchLines();
		return 1;
	}

	public function fetchLines()
	{
		$this->lines = array();
		$res = $this->db->query("SELECT * FROM ".$this->db->prefix()."chhacienda111_line WHERE fk_111 = ".((int) $this->id)." ORDER BY position, rowid");
		while ($res && ($o = $this->db->fetch_object($res))) {
			$this->lines[] = $o;
		}
		return count($this->lines);
	}

	public function fetchAll()
	{
		$out = array();
		$res = $this->db->query("SELECT * FROM ".$this->db->prefix()."chhacienda111 WHERE entity = ".((int) $this->entity)." ORDER BY year DESC, trimestre DESC");
		while ($res && ($o = $this->db->fetch_object($res))) {
			$d = new self($this->db);
			$d->hydrate($o);
			$out[] = $d;
		}
		return $out;
	}

	/**
	 * Create (or fail if the period already has a declaration).
	 *
	 * @return int id or <0
	 */
	public function create($user)
	{
		if ($this->fetchByPeriod($this->year, $this->trimestre) > 0) {
			$this->error = 'ChHacienda111AlreadyExists';
			return -1;
		}
		$sql = "INSERT INTO ".$this->db->prefix()."chhacienda111";
		$sql .= " (entity, ref, year, trimestre, n_perceptores, percepciones, retenciones, resultado, status, detail_json, date_creation) VALUES (";
		$sql .= ((int) $this->entity).", '(PROV)', ".((int) $this->year).", ".((int) $this->trimestre).",";
		$sql .= " ".((int) $this->n_perceptores).", ".((float) $this->percepciones).", ".((float) $this->retenciones).",";
		$sql .= " ".((float) $this->resultado).", 0, '".$this->db->escape((string) $this->detail_json)."',";
		$sql .= " '".$this->db->idate(dol_now())."')";
		if (!$this->db->query($sql)) {
			$this->error = $this->db->lasterror();
			return -1;
		}
		$this->id = $this->db->last_insert_id($this->db->prefix().'chhacienda111');
		$this->ref = sprintf('111-%dT%d-%04d', $this->id, $this->trimestre, $this->year);
		$this->db->query("UPDATE ".$this->db->prefix()."chhacienda111 SET ref = '".$this->db->escape($this->ref)."' WHERE rowid = ".((int) $this->id));
		return $this->id;
	}

	/**
	 * Replace header totals + manual lines (draft only).
	 *
	 * @param array $manual [{'tipo','perceptor','concepto','base','retencion'},...]
	 * @return int
	 */
	public function saveDraft($manual)
	{
		$sql = "UPDATE ".$this->db->prefix()."chhacienda111 SET";
		$sql .= " n_perceptores = ".((int) $this->n_perceptores).", percepciones = ".((float) $this->percepciones).",";
		$sql .= " retenciones = ".((float) $this->retenciones).", resultado = ".((float) $this->resultado).",";
		$sql .= " detail_json = '".$this->db->escape((string) $this->detail_json)."'";
		$sql .= " WHERE rowid = ".((int) $this->id)." AND entity = ".((int) $this->entity);
		if (!$this->db->query($sql)) {
			return -1;
		}
		$this->db->query("DELETE FROM ".$this->db->prefix()."chhacienda111_line WHERE fk_111 = ".((int) $this->id));
		$pos = 10;
		foreach ($manual as $l) {
			$lsql = "INSERT INTO ".$this->db->prefix()."chhacienda111_line";
			$lsql .= " (fk_111, tipo, perceptor, concepto, base, retencion, position) VALUES (";
			$lsql .= ((int) $this->id).", '".$this->db->escape($l['tipo'])."', '".$this->db->escape($l['perceptor'])."',";
			$lsql .= " '".$this->db->escape((string) $l['concepto'])."', ".((float) $l['base']).", ".((float) $l['retencion']).", ".((int) $pos).")";
			$this->db->query($lsql);
			$pos += 10;
		}
		return 1;
	}

	public function addLine($tipo, $perceptor, $concepto, $base, $retencion)
	{
		$res = $this->db->query("SELECT MAX(position) m FROM ".$this->db->prefix()."chhacienda111_line WHERE fk_111 = ".((int) $this->id));
		$pos = ($res && ($o = $this->db->fetch_object($res))) ? (int) $o->m + 10 : 10;
		$sql = "INSERT INTO ".$this->db->prefix()."chhacienda111_line";
		$sql .= " (fk_111, tipo, perceptor, concepto, base, retencion, position) VALUES (";
		$sql .= ((int) $this->id).", '".$this->db->escape($tipo)."', '".$this->db->escape($perceptor)."',";
		$sql .= " '".$this->db->escape((string) $concepto)."', ".((float) $base).", ".((float) $retencion).", ".((int) $pos).")";
		return $this->db->query($sql) ? 1 : -1;
	}

	public function deleteLine($lineId)
	{
		return $this->db->query("DELETE FROM ".$this->db->prefix()."chhacienda111_line WHERE rowid = ".((int) $lineId)." AND fk_111 = ".((int) $this->id)) ? 1 : -1;
	}

	public function markPresented($date = 0)
	{
		if (!$date) {
			$date = dol_now();
		}
		$this->status = 1;
		$this->date_presentation = $date;
		return $this->db->query("UPDATE ".$this->db->prefix()."chhacienda111 SET status = 1, date_presentation = '".$this->db->idate($date)."' WHERE rowid = ".((int) $this->id)) ? 1 : -1;
	}

	public function delete()
	{
		$this->db->query("DELETE FROM ".$this->db->prefix()."chhacienda111_line WHERE fk_111 = ".((int) $this->id));
		return $this->db->query("DELETE FROM ".$this->db->prefix()."chhacienda111 WHERE rowid = ".((int) $this->id)) ? 1 : -1;
	}
}
