<?php
/* Copyright (C) 2026 CH Consulting
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

require_once DOL_DOCUMENT_ROOT.'/core/modules/DolibarrModules.class.php';

/**
 * Modelo 111: quarterly IRPF withholdings on employment income —
 * aggregates payslips (chnominas) plus manual lines, exports CSV.
 */
class modChHacienda111 extends DolibarrModules
{
	public function __construct($db)
	{
		$this->db = $db;

		$this->numero = 105070;
		$this->rights_class = 'chhacienda111';
		$this->family = 'financial';
		$this->module_position = '90';
		$this->name = preg_replace('/^mod/i', '', get_class($this));
		$this->description = 'Generación del Modelo 111 (retenciones IRPF del trabajo) para Hacienda / AEAT';
		$this->descriptionlong = 'Agrega las retenciones IRPF de las nóminas del trimestre (módulo chnominas) más líneas manuales de profesionales/arrendamientos y genera el resumen del Modelo 111 listo para presentar.';
		$this->editor_name = 'CH SANTANDER SOFTWARE FACTORY';
		$this->editor_url = 'https://carlos-herrera.com';
		$this$this->version = '1.0.3';
		$this->const_name = 'MAIN_MODULE_'.strtoupper($this->name);
		$this->picto = 'generic';

		$this->phpmin = array(7, 4);
		$this->need_dolibarr_version = array(18, -1);

		$this->depends = array();
		$this->requiredby = array();
		$this->conflictwith = array();
		$this->langfiles = array('chhacienda111@ch-hacienda-111');

		$this->module_parts = array(
			'triggers' => 0,
			'hooks' => array(),
			'css' => array(),
			'js' => array(),
		);

		$this->dirs = array('/ch-hacienda-111', '/ch-hacienda-111/exports');
		$this->config_page_url = array('modelo111_setup.php@ch-hacienda-111');

		$this->const = array(
			array('CHHACIENDA111_TELEMETRY', 'chaine', '0', 'Anonymous daily usage ping (domain + versions) — opt-in, off by default', 0, 'current', 1),
		);

		$this->rights = array();
		$r = 0;

		$this->rights[$r][0] = $this->numero + $r;
		$this->rights[$r][1] = 'Leer el Modelo 111';
		$this->rights[$r][2] = 'r';
		$this->rights[$r][3] = 1;
		$this->rights[$r][4] = 'read';
		$r++;

		$this->rights[$r][0] = $this->numero + $r;
		$this->rights[$r][1] = 'Generar y gestionar declaraciones del Modelo 111';
		$this->rights[$r][2] = 'w';
		$this->rights[$r][3] = 0;
		$this->rights[$r][4] = 'generate';
		$r++;

		$this->rights[$r][0] = $this->numero + $r;
		$this->rights[$r][1] = 'Configurar el Modelo 111';
		$this->rights[$r][2] = 'w';
		$this->rights[$r][3] = 0;
		$this->rights[$r][4] = 'admin';
		$r++;

		$this->menu = array();
		$r = 0;

		$this->menu[$r] = array(
			'fk_menu' => 'fk_mainmenu=billing,fk_leftmenu=tax',
			'type' => 'left',
			'titre' => 'MenuModelo111',
			'mainmenu' => 'billing',
			'leftmenu' => 'modelo111',
			'url' => '/ch-hacienda-111/modelo111.php',
			'langs' => 'chhacienda111@ch-hacienda-111',
			'position' => 100,
			'enabled' => 'isModEnabled("chhacienda111")',
			'perms' => '$user->hasRight("chhacienda111", "read")',
			'target' => '',
			'user' => 2,
		);
		$r++;

		$this->menu[$r] = array(
			'fk_menu' => 'fk_mainmenu=billing,fk_leftmenu=modelo111',
			'type' => 'left',
			'titre' => 'MenuModelo111Setup',
			'mainmenu' => 'billing',
			'leftmenu' => 'modelo111_setup',
			'url' => '/ch-hacienda-111/admin/modelo111_setup.php',
			'langs' => 'chhacienda111@ch-hacienda-111',
			'position' => 102,
			'enabled' => 'isModEnabled("chhacienda111")',
			'perms' => '$user->hasRight("chhacienda111", "admin")',
			'target' => '',
			'user' => 2,
		);
		$r++;
	}

	public function init($options = '')
	{
		global $conf;
		$sql = array();
		$result = $this->_load_tables('/ch-hacienda-111/sql/');
		if ($result < 0) {
			return -1;
		}
		$r = $this->_init($sql, $options);
		if ($r > 0) {
			require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
			// Self-register the form for the chgestor advisor deep-links.
			dolibarr_set_const($this->db, 'CH_FORM_111', json_encode(array(
				'label' => 'Modelo 111',
				'page' => '/custom/ch-hacienda-111/modelo111.php',
			)), 'chaine', 0, '', $conf->entity);
		}
		return $r;
	}

	public function remove($options = '')
	{
		$sql = array("DELETE FROM ".$this->db->prefix()."const WHERE name = 'CH_FORM_111'");
		return $this->_remove($sql, $options);
	}
}
