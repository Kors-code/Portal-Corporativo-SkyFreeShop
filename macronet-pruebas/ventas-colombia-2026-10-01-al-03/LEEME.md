# Ventas de COLOMBIA: 1 al 3 de octubre de 2026

Datos consultados directamente en la API y almacenados localmente el 22 de octubre de 2026. No se ejecutó generación ni descarga de Excel en esta extracción.

## Contenido

- 910 documentos del rango: 908 notas de venta activas y 2 canceladas.
- Detalle de las 908 activas: 2.159 partidas, 2.850 unidades y 295 artículos distintos.
- Ventas activas por fecha: 1 de octubre, 291; 2 de octubre, 310; 3 de octubre, 307.
- Todas las activas tienen moneda ID 2, USD según el catálogo.
- La suma del campo total de las ventas activas es 59034.35 USD.

## Archivos

- ventas.sqlite: base SQLite con tablas documentos, partidas, articulos, catalogos e importaciones; vistas notas_venta_activas y ventas_por_articulo.
- ventas_por_articulo.json: filas consolidadas con venta, fecha, folio, producto, código, nombre, moneda, sucursal, cantidad, precio e importe neto. Incluye IVA e IEPS por partida. No repite el total del documento para evitar sumarlo una vez por producto.
- ventas_con_partidas.json: los documentos activos originales con sus partidas anidadas.
- documentos_rango.json: los 910 documentos originales, incluidos los cancelados.
- notas_venta_activas.json, partidas.json, articulos.json y catalogos.json: respuestas normalizadas conservando los valores de origen.
- resumen.json y conciliacion.json: controles y alcance.

Los importes originales se conservan en raw_json y en los JSON de origen. En SQLite, los campos monetarios de las tablas se almacenan como texto decimal; la vista los convierte a números para facilitar las consultas. No sumar totales de encabezados después de unirlos con varias partidas.

## Rutas y filtros comprobados

Usar tenantId: COLOMBIA y una sesión autenticada.

GET /api/v1/ventas/documentos?limit=200&offset=0&fecha[gte]=2026-10-01T00:00:00&fecha[lte]=2026-10-03T23:59:59

GET /api/v1/ventas/documentos/513902/partidas

GET /api/v1/ventas/partidas?limit=200&offset=0&venta-id[in]=513902,513901

GET /api/v1/inventarios/articulos?limit=200&offset=0&id[in]=18542,18792

Se paginó hasta obtener una página vacía. Las notas se seleccionaron localmente con tipo_operacion_id=4 y status_filtrado=ACTIVO. Los filtros de monedas COP, USD y EUR del reporte capturado están cubiertos: todos los documentos activos obtenidos son USD.

## Verificación y límites

Se comprobó el rango con una consulta de fechas invertidas sin resultados, todas las fechas recibidas, ausencia de IDs duplicados y ausencia de referencias huérfanas. Las 908 ventas tienen partidas. Por venta, la suma de importe_neto de partidas coincide con importe del encabezado dentro de 0.02; las cantidades coinciden dentro de 0.00001. No hubo diferencias.

El informe visible 75 es la plantilla interna 411, SALES PER ITEM, tipo VEN_ARTICULOS. Esta extracción entrega sus datos base por artículo con los filtros observados, pero no se ha validado igualdad de cada columna, fórmula o clasificación personalizada de esa plantilla. No se han calculado conversiones a COP; tipo_cambio y valores originales están conservados en los datos de origen. Los nombres actuales de productos y sucursales proceden de sus catálogos consultados al extraer.

El almacenamiento es local en esta carpeta; no se ha importado a la base de producción del Portal.

Consulta de ejemplo:

```sql
SELECT substr(fecha, 1, 10) AS dia,
       COUNT(DISTINCT venta_id) AS ventas,
       COUNT(*) AS partidas,
       SUM(cantidad) AS unidades
FROM ventas_por_articulo
GROUP BY substr(fecha, 1, 10);
```
