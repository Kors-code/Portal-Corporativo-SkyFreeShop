# Informe 75 identificado

Consulta autenticada en COLOMBIA el 22 de octubre de 2026.

El catálogo GET /api/v1/reportes/plantillas/accesos?modulo=VENTAS&usuario-id=123&activo=true y GET /api/v1/reportes/plantillas/411 confirmaron:

- Código visible: 75.
- ID interno: 411.
- Nombre: (DFP) (PBI) (EXCEL) SALES PER ITEM.
- Tipo: VEN_ARTICULOS.
- Módulo: VENTAS.

El catálogo de consultas disponibles contiene VenArticulosConsultaGenerica y VenDocumentosConsultaGenerica. Son nombres de pantallas, no rutas HTTP confirmadas para obtener filas.

La exportación de Wireshark contiene 87 respuestas y 51 rutas distintas. No incluye los cuerpos JSON desplegados ni los bytes completos. No contiene la solicitud de consulta de artículos de venta ni sus filas.

Sigue pendiente capturar la consulta de ventas por artículos con sus parámetros para reproducir los datos del 1 al 3 de octubre de 2026 y almacenarlos. En esta revisión solo se hizo login y GET de catálogos; no se generó Excel ni se modificaron ventas.
