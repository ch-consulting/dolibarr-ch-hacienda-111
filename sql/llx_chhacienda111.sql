-- Modelo 111 declaration record: quarterly IRPF withholdings summary.

CREATE TABLE llx_chhacienda111 (
  rowid INTEGER AUTO_INCREMENT PRIMARY KEY,
  entity INTEGER NOT NULL DEFAULT 1,
  ref VARCHAR(64) NOT NULL,
  year SMALLINT NOT NULL,
  trimestre SMALLINT NOT NULL,              -- 1..4
  n_perceptores INTEGER DEFAULT 0,          -- box 01
  percepciones DOUBLE(24,8) DEFAULT 0,      -- box 02 (gross income)
  retenciones DOUBLE(24,8) DEFAULT 0,       -- box 03 (withholdings)
  resultado DOUBLE(24,8) DEFAULT 0,         -- a ingresar
  status SMALLINT NOT NULL DEFAULT 0,       -- 0 borrador, 1 presentada
  date_presentation DATETIME DEFAULT NULL,
  detail_json TEXT,                         -- per-employee breakdown snapshot
  date_creation DATETIME,
  tms TIMESTAMP
) ENGINE=InnoDB;
