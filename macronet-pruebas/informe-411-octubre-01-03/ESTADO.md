# Solicitud del 21 de octubre de 2026

La captura aportada identifica POST /reportes/generar/async/411 para tenantId COLOMBIA. No se ha confirmado que el número de informe visible 75 corresponda al ID interno 411.

Se ejecutó una única solicitud de generación con el cuerpo capturado, cambiando la fecha final a 2026-10-03T23:59:59. La fecha inicial es 2026-10-01T00:00:00. Filtros conservados: NOTA DE VENTA (operación 4), ACTIVO y monedas COP, USD y EUR. Se utilizó el usuario previamente autorizado y una sesión nueva, sin guardar credenciales ni cookies.

El servidor respondió HTTP 200 y cuerpo JSON numérico 477. Esto confirma la aceptación de la solicitud, no la generación exitosa del archivo. No devolvió URL ni Excel.

Las seis rutas GET de seguimiento ensayadas constan en comprobaciones-descarga.json. Ninguna permitió descargar el archivo. Se necesita capturar la comunicación posterior a la solicitud de generación de la aplicación para identificar el seguimiento y la entrega.

solicitud.json contiene el cuerpo reproducible, sin credenciales. No se obtuvo un Excel ni se verificaron filas o totales.
