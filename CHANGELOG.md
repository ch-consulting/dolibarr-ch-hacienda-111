# Changelog

## [1.0.3] - 2026-12-02

### Changed
- Titulo de pagina/menu descriptivo (para que sirve el modelo) + logo AEAT en la cabecera

## [1.0.1] - 2026-11-30

### Fixed
- `SUM(bruto)` duplicaba percepciones cuando una nómina tenía varias líneas 'Retención IRPF%' — ahora se pre-agregan por nómina
- Las líneas manuales ya no van todas a las casillas 01-03: se reparten por tipo (trabajo 01-03, actividades económicas 04-06, premios 07-09, arrendamientos 13-15) y la casilla 30 suma todas las retenciones
- Los totales guardados de la declaración cubren todos los grupos de casillas

### Security
- `CSRFCHECK_WITH_TOKEN` en modelo111.php; celdas CSV protegidas contra inyección de fórmulas

## [1.0.0] - 2026-11-29

### Added
- Modelo 111: retenciones IRPF trimestrales desde nóminas chnominas + líneas manuales (profesionales/arrendamientos/premios)
- Casillas 01/02/03/30, detalle por perceptor, declaraciones por trimestre con estado borrador→presentada
- Export CSV, setup (contacto + telemetría opt-in)
- Autorregistro `CH_FORM_111` para deep-links SSO del panel chgestor

## [1.0.2] - 2026-11-30

### Fixed
- Edge-case fatal al re-guardar una declaración existente con líneas manuales (stdClass→array antes de saveDraft)
