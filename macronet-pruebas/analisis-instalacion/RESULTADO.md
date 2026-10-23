# Revisión de la instalación Macronnect

Se inspeccionó C:\MACRONNECT sin modificar sus archivos ni ejecutar el cliente. Se leyeron manifiestos y clases compiladas con Python zipfile y javap. No se deserializaron objetos Java ni se inspeccionaron contraseñas, certificados o sesiones guardadas.

## Aplicación instalada

- launcher.jar: lanzador 1.5.3.
- data/releases/1.456.0.jar: cliente 1.456.0, compilado para Java 17.
- Contiene módulos cliente-modulos, cliente-dto, cliente-core, cliente-reportes y otros. Esto es código compilado del cliente, no el código fuente del servidor.

## Consulta directa por artículo: verificada HTTP 200

POST http://74.208.89.166:8080/consulta/ventas/articulos

Encabezados: tenantId: COLOMBIA, Content-Type: application/json y cookie de una sesión autenticada. No se guardaron credenciales en las solicitudes de ejemplo.

```json
{
  "tiposOperacionIds": [4],
  "tiposDocumentoIds": [],
  "monedasIds": [1, 2, 3],
  "estatus": ["ACTIVO"],
  "desdeFecha": "2026-10-01T00:00:00",
  "hastaFecha": "2026-10-03T23:59:59",
  "comentario": ""
}
```

La respuesta es un objeto JSON con encabezados, clases_java, valores, valoresSecundarios e informacion_adicional. Cada fila de valores corresponde por posición a encabezados. La prueba limitada al folio MDP000000120421 devolvió 3 partidas; el rango completo devolvió 2.159 filas y 36 columnas.

Entre las columnas están: ID de partida, Fecha, Folio, Vendedor, Vendedor 2, Vendedor Detalle, Cliente, Almacen, Código, Descripcion, Subtotal, Total, Unidades, Devueltos, Surtido, Backorder, Moneda, Operacion, Tipo de cambio, IVA, IEPS, Tipo Documento, Precio Unitario, Estatus, Marca, IDVEN, IDOPERACION e IDTIPODOC. La lista completa está en validacion-consulta-directa.json.

## Evidencia en el cliente

- com.macnt.v2.ven.consulta.VenArticulosConsultaGenerica define /ventas/articulos.
- com.macnt.consulta.ConsultaGenerica crea un Consumidor con prefijo consulta y llama a post en obtenerDatos.
- com.macnt.v2.ven.consulta.FiltroVenArticulosConsultaGenerica.getParametros arma tiposOperacionIds, tiposDocumentoIds, monedasIds, estatus, desdeFecha, hastaFecha y los filtros opcionales.
- Filtros opcionales identificados: folio, comentario, desdeCliente, hastaCliente, almacenId, clasificacionId, articuloId, marcaId, vendedorId y vendedorEncabezadoId. No se validaron todos individualmente contra el servidor.
- VenDocumentosConsultaGenerica usa /ventas/documentos; el mismo mecanismo indica POST /consulta/ventas/documentos. Esta última ruta quedó identificada estáticamente, pero no se probó en esta revisión.

Las rutas GET /api/v1/ventas/documentos y /api/v1/ventas/partidas están confirmadas en las clases VenEncabezadoDTO y VenDetalleDTO y ya fueron probadas durante la extracción anterior.

## Comparación con la extracción anterior

Coinciden exactamente los 2.159 IDs de partidas y los 908 IDs de ventas activas. Coinciden las cantidades y los importes netos; el total de la consulta es 59034.35 USD, igual a la suma de los encabezados.

Hay una diferencia de representación de fechas entre rutas: Fecha en la consulta está 7.199 o 7.200 segundos antes que fecha en el encabezado para las 2.159 partidas. No se estableció la causa ni la zona horaria contractual. Para evitar asignar ventas de medianoche a otro día, se conservan ambas sin modificar: Fecha original de consulta y fecha_documento obtenida por ID de venta de los encabezados. No se corrigieron fechas sumando horas arbitrariamente.

## Datos almacenados

La base ../ventas-colombia-2026-10-01-al-03/ventas.sqlite ahora incluye consulta_ventas_articulos y la vista ventas_por_articulo_enriquecidas, además de los datos de origen. El archivo ventas_por_articulo_enriquecidas.json en esa carpeta tiene las 36 columnas originales y fecha_documento.

No se ha demostrado que todas las columnas y fórmulas de la consulta sean idénticas a la plantilla personalizada 75. La consulta directa permite traer los datos ampliados por artículo sin generar Excel.
