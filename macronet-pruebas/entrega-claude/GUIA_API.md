# API Macronet: contrato práctico verificado

Base: http://74.208.89.166:8080

Empresa: COLOMBIA. Usuario del paquete: AZPMDE. Contraseña en credenciales.json.

## 1. Autenticación

POST /login

Encabezados: tenantId: COLOMBIA, Content-Type: application/json. El script también envía tipoAcceso: ESCRITORIO, pcName: ClaudeIntegration y pid: 1.

El cuerpo se arma con usuario, contrasena, uuid, tipo_sesion, direccion_mac y reemplazar de credenciales.json. Respuesta esperada: HTTP 200 con estatus=200 y mensaje de autenticación correcta. Conservar la cookie SESSION de la respuesta y enviarla en las llamadas siguientes; el script usa un CookieJar para hacerlo automáticamente.

No hay un token Bearer verificado en esta integración. No imprimir cabeceras de sesión o cookies ni guardar el cuerpo de login en archivos de resultados.

## 2. Consulta directa de ventas por artículo

POST /consulta/ventas/articulos

Es una consulta de lectura, aunque usa POST. No crea ventas ni genera reportes.

```json
{
  "tiposOperacionIds": [4],
  "tiposDocumentoIds": [],
  "monedasIds": [1, 2, 3],
  "estatus": ["ACTIVO"],
  "desdeFecha": "2026-10-19T00:00:00",
  "hastaFecha": "2026-10-19T23:59:59",
  "comentario": ""
}
```

El intervalo incluye ambos días completos según estos parámetros. Las monedas se deben leer del catálogo de la empresa. Para la empresa COLOMBIA se verificaron 1=COP, 2=USD y 3=EUR. Operación 4=NOTA DE VENTA.

La respuesta contiene encabezados, clases_java, valores, valoresSecundarios e informacion_adicional. Convertir cada fila mediante zip(encabezados, fila). Validar que los encabezados sean únicos y todas las filas tengan igual cantidad de columnas.

Columnas verificadas:

```text
ID, Fecha, Folio, Vendedor, Vendedor 2, Vendedor Detalle,
Cliente, Almacen, Código, Descripcion, Subtotal, Total,
Unidades, Devueltos, Surtido, Backorder, Moneda, Operacion,
Tipo de cambio, IVA, IEPS, Tipo Documento, Back Eliminado,
Amortizacion, Descuento global, Cantidad Monedero,
Precio Unitario, Estatus, Usuario Backorder Eliminado,
Orden de compra, Marca, IDVEN, IDOPERACION, IDTIPODOC,
Estatus Autorización, Comentarios
```

ID identifica la partida; IDVEN identifica la venta. No contar una venta por cada fila; usar IDVEN distinto. El campo Total aquí corresponde a cada partida. La suma de Total por venta fue conciliada con total del encabezado.

Filtros opcionales identificados en el cliente: folio, desdeCliente, hastaCliente, almacenId, clasificacionId, articuloId, marcaId, vendedorId, vendedorEncabezadoId y comentario. El filtro folio fue probado con éxito. No se probaron individualmente todos los demás; el script filtra las tiendas usando el almacen_id del documento y el catálogo, sin depender de esos filtros opcionales.

## 3. Encabezados de ventas y filtros por fecha

GET /api/v1/ventas/documentos?limit=200&offset=0&fecha[gte]=2026-10-19T00:00:00&fecha[lte]=2026-10-19T23:59:59

Codificar los parámetros con urllib.parse.urlencode u otra biblioteca, especialmente los corchetes. Aumentar offset en 200 y continuar hasta recibir una lista vacía. No basta con tomar la primera página.

Campos útiles: id, fecha, fecha_modificacion, folio, total, importe, tipo_operacion_id, estatus, status_filtrado, moneda_id, sucursal_id, almacen_id, cliente_id y vendedor_id. La ruta devuelve también documentos cancelados. Para los totales solicitados se usa tipo_operacion_id=4 y status_filtrado=ACTIVO, con estatus como respaldo.

La sintaxis de rango válida es fecha[gte] y fecha[lte]. No sustituirla por fecha_inicio, fecha_fin o fecha-inicial en esta ruta: esos nombres dieron errores de filtro en las pruebas.

## 4. Partidas por documento o por lote

GET /api/v1/ventas/documentos/513902/partidas

GET /api/v1/ventas/partidas?limit=200&offset=0&venta-id[in]=513902,513901

En lotes, paginar hasta lista vacía y validar que venta_id esté dentro del conjunto solicitado. Evitar URLs excesivamente largas: se probaron lotes de 100 IDs.

## 5. Catálogos de lectura

GET /api/v1/inventarios/almacenes

GET /api/v1/generales/monedas

GET /api/v1/generales/sucursales

GET /api/v1/ventas/tipo-operaciones

GET /api/v1/ventas/tipo-documentos?tipo-operacion=4

GET /api/v1/inventarios/articulos?limit=200&offset=0&id[in]=18542,18792

Identificación verificada en COLOMBIA: almacen 3, clave COLS1, MDE DF DEPARTURES; almacen 4, clave COLS2, MDE DF ARRIVALS; almacen 5, clave COLS3, CTG CP. Leer el catálogo al ejecutar y no confundir sucursal_id con almacen_id.

## 6. Informe 75 y rutas a evitar en esta tarea

GET /api/v1/reportes/plantillas/411 permite identificar la plantilla: código 75, SALES PER ITEM, tipo VEN_ARTICULOS. Esto no devuelve sus filas.

POST /reportes/generar/async/411 genera un archivo de reporte: NO usarlo cuando se solicitan datos JSON. GET /api/v1/tareas-asincronas/{id} solo sigue esa tarea; no es la consulta de ventas.

POST /api/v1/ventas/documentos corresponde a creación de documentos: NO usarlo para extraer ventas. La ruta de lectura directa probada es POST /consulta/ventas/articulos.

POST /consulta/ventas/documentos fue identificado en el cliente, pero no se validó en vivo. No presentarlo como ruta comprobada.

## 7. Fechas, importes y límites comprobados

La Fecha de la consulta y la fecha del documento difieren aproximadamente dos horas; se observó una variación de un segundo adicional en parte de los registros. Conservar ambas y relacionar por IDVEN. Para asignar al día solicitado, el script agrega fecha_documento desde el encabezado y verifica las fechas recibidas, sin sumar horas arbitrariamente.

Usar Decimal para sumar importes y agrupar por Moneda. No sumar COP y USD como si fueran equivalentes. No repetir el total completo del documento por cada producto. Una devolución es una operación distinta; estos ejemplos calculan notas de venta activas, no una métrica de ventas netas que reste todas las devoluciones.

La consulta directa se contrastó contra los documentos y partidas. Esto no prueba que todas sus columnas y fórmulas sean idénticas a las de la plantilla personalizada 75.
