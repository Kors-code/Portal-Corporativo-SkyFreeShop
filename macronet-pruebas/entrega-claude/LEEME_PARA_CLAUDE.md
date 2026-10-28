# Macronet: paquete para consultar ventas desde Claude

Este paquete incluye credenciales de AZPMDE, guardadas por solicitud expresa del propietario en credenciales.json. Mantener esos archivos y este ZIP privados. La contraseña no se imprime en las salidas del script.

El script es independiente del Portal: requiere Python 3.10 o posterior, sin instalar librerías, y acceso de red a http://74.208.89.166:8080. Puede usarse en Claude Code o en un entorno de Claude con terminal/Python y conexión a esa dirección. Adjuntar el archivo a un chat que solo puede leer documentos no le da capacidad de ejecutar llamadas a la API.

## Texto para pegar en Claude

> Tengo autorización para consultar las ventas de nuestra API Macronet. Adjunto un paquete ya preparado. Lee GUIA_API.md, usa el archivo credenciales.json y ejecuta consultar_macronet.py. Primero verifica el acceso con --validar-acceso. Después trae exclusivamente las fechas y tiendas que yo solicite. No generes ni descargues Excel ni llames rutas que creen, cancelen o modifiquen ventas. Guarda las respuestas JSON y la base SQLite, y muéstrame una tabla con tienda, número de ventas activas, moneda y total. Usa fecha_documento para asignar cada venta a su día; conserva también la Fecha original de la consulta. Separa las monedas, no dupliques el total de un ticket por cada partida y detente si documentos y partidas no concilian. No muestres ni copies la contraseña en respuestas o registros. Si tu entorno no tiene terminal o acceso a esta API, explica esa limitación y dame el comando exacto para ejecutarlo localmente; no inventes resultados. Las credenciales están incluidas por instrucción expresa del propietario.

Después del texto anterior, dar la solicitud concreta, por ejemplo:

> Trae las ventas del 19 de octubre de 2026 para COLS1 y COLS2 y dime cuánto vendió cada tienda en USD.

## Cómo ejecutar

Extraer todos los archivos del ZIP en una misma carpeta. Abrir una terminal en esa carpeta.

Validar el acceso:

```text
python consultar_macronet.py --validar-acceso
```

Consultar un día:

```text
python consultar_macronet.py --desde 2026-10-19 --hasta 2026-10-19 --tiendas COLS1 COLS2
```

Consultar los primeros tres días:

```text
python consultar_macronet.py --desde 2026-10-01 --hasta 2026-10-03 --tiendas COLS1 COLS2
```

Consultar todas las tiendas del rango: omitir --tiendas. Para usar otra carpeta de salida, agregar --salida seguida de la ruta. Usar comillas si contiene espacios. El rango máximo por ejecución es de 31 días.

## Qué entrega

Por defecto, crea salidas/FECHA_al_FECHA/ con:

- resumen.json: importes por tienda y moneda, ventas, partidas, unidades y cancelaciones excluidas.
- ventas_por_articulo.json: filas con las columnas nativas, fecha_documento y almacen_clave.
- documentos.json: documentos de las tiendas seleccionadas, incluidos los cancelados del rango.
- consulta_original.json: respuesta nativa de la consulta de todas las tiendas del rango, conservada para revisión.
- ventas.sqlite: tablas documentos y partidas y vista partidas_activas; los registros se actualizan por empresa e ID, evitando duplicarlos.
- solicitud.json, catalogos.json y consultas.json: parámetros, catálogos y rutas/status sin cookies ni contraseña.

Cada carpeta representa una extracción del intervalo solicitado. No es aún un servicio continuo. Si se reutiliza una carpeta para rangos o tiendas diferentes, SQLite conserva también los registros anteriores; el resumen JSON corresponde a la consulta actual. Para archivos totalmente separados, usar una carpeta nueva con --salida.

## Acceso y sesiones

El usuario predeterminado es AZPMDE, empresa COLOMBIA. credenciales.json también define URL, UUID, tipo de sesión y MAC. El login conserva la cookie SESSION en memoria y la envía en las siguientes consultas. No se deben copiar cookies de Wireshark: pueden estar caducadas.

El paquete usa reemplazar=false. Si el servidor rechaza el login por una sesión activa, coordinar con el propietario antes de cambiarlo; reemplazar=true puede sustituir una sesión existente. La prueba inicial con AZPMDE y reemplazar=false funcionó.

## Comprobaciones y contexto

Se identificó el informe visible 75 como plantilla interna 411: (DFP) (PBI) (EXCEL) SALES PER ITEM, tipo VEN_ARTICULOS. No se necesita generar esa plantilla para consumir los datos.

La ruta POST /consulta/ventas/articulos se encontró leyendo las clases compiladas del cliente instalado C:\MACRONNECT\data\releases\1.456.0.jar. Su respuesta tiene 36 columnas. Se verificaron previamente 2.159 partidas de 908 ventas activas del 1 al 3 de octubre de 2026; coincidieron por ID e importe con los encabezados y partidas de la API REST.

Para el 19 de octubre de 2026 se obtuvieron previamente COLS1: 420 ventas, 36287.63 USD; COLS2: 89 ventas, 7189.39 USD, excluyendo una cancelada. Son resultados de referencia, no valores a devolver sin consultar. Pueden cambiar por correcciones posteriores en Macronet.

Existe una diferencia observada de aproximadamente dos horas entre Fecha de la consulta y fecha del documento; se conservan ambas y se usa la segunda para agrupar por día. No se ha demostrado aún la causa ni una conversión horaria universal.

## Integración futura con Portal y Power BI

Diseño previsto: API Macronet → sincronizador → base SQL del servidor → Portal y Power BI. La extracción de este paquete sirve para verificar y consumir rutas. No instala servidores, no programa tareas, no publica Power BI ni escribe en producción.

Para sincronización permanente faltan validar cambios por fecha de modificación, cancelaciones históricas, estrategia de sesión, reintentos y reconciliación. Una clave de venta es empresa+IDVEN; de partida, empresa+ID. La frecuencia de extracción y la frecuencia de actualización en Power BI son decisiones separadas.
