# ch-hacienda-111 — Modelo 111 para Dolibarr

Generación del **Modelo 111** (retenciones e ingresos a cuenta IRPF — rendimientos del trabajo) para AEAT.

## Qué hace

- Agrega las retenciones IRPF de las nóminas del trimestre del módulo **chnominas** (nóminas validadas/pagadas)
- Líneas manuales para lo que chnominas no cubre: profesionales, arrendamientos, premios
- Casillas 01 (nº perceptores), 02 (percepciones), 03 (retenciones), 30 (resultado a ingresar)
- Declaraciones guardadas por trimestre, estado borrador → presentada, histórico
- Export CSV del resumen (el fichero oficial AEAT de registro general es roadmap, como en el 303)
- Se **autorregistra** en `CH_FORM_111` → el panel del gestor (chgestor) ofrece deep-link SSO directo a este formulario
- Telemetría opt-in (`CHHACIENDA111_TELEMETRY`, off por defecto)

## Flujo

`Facturación → Impuestos → Modelo 111` → elige año + trimestre → Calcular → revisar detalle por perceptor → Guardar declaración → añade líneas manuales si hay → Marcar presentada → CSV.

## Limitaciones fiscales

- Las líneas manuales se reparten por tipo de rendimiento: trabajo → casillas 01/02/03, actividades económicas → 04/05/06, premios → 07/08/09, arrendamientos de inmuebles urbanos → 13/14/15. La casilla 30 es la suma de todas las retenciones.
- Las nóminas (chnominas) siempre alimentan el grupo de trabajo (01-03).
- Exporta un CSV resumen; el fichero de registro fijo de la AEAT es un hito posterior.
- Solo nóminas validadas/pagadas (`status` 1-2).

