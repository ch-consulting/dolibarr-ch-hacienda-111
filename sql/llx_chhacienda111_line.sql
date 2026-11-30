-- Modelo 111 manual lines: retenciones no cubiertas por nóminas
-- (profesionales, arrendamientos, premios...). Attached to a declaration.

CREATE TABLE llx_chhacienda111_line (
  rowid INTEGER AUTO_INCREMENT PRIMARY KEY,
  fk_111 INTEGER NOT NULL,
  tipo VARCHAR(32) NOT NULL,                -- trabajo | profesional | arrendamiento | premio | otro
  perceptor VARCHAR(255) NOT NULL,
  concepto VARCHAR(255) DEFAULT NULL,
  base DOUBLE(24,8) DEFAULT 0,
  retencion DOUBLE(24,8) NOT NULL DEFAULT 0,
  position SMALLINT DEFAULT 0
) ENGINE=InnoDB;
