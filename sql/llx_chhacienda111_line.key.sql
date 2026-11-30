ALTER TABLE llx_chhacienda111_line ADD INDEX idx_chhacienda111_line (fk_111);
ALTER TABLE llx_chhacienda111_line ADD CONSTRAINT fk_chhacienda111_line_111 FOREIGN KEY (fk_111) REFERENCES llx_chhacienda111 (rowid);
