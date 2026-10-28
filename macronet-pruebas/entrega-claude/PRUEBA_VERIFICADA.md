# Prueba del paquete con AZPMDE

Fecha de ejecución: 23 de octubre de 2026, 20:30 UTC.

Se ejecutó el script incluido, usando credenciales.json y reemplazar=false:

```text
python consultar_macronet.py --validar-acceso
python consultar_macronet.py --desde 2026-10-19 --hasta 2026-10-19 --tiendas COLS1 COLS2
```

Resultados reales:

| Tienda | Ventas activas | Partidas | Unidades | Total USD |
|---|---:|---:|---:|---:|
| COLS1 | 420 | 986 | 1251 | 36287.63 |
| COLS2 | 89 | 225 | 329 | 7189.39 |

Se excluyó una venta cancelada de COLS2. Se comprobó que los IDs de las ventas de la consulta coinciden con los encabezados y que los totales de partidas por venta coinciden con total del documento dentro de una tolerancia de 0.02. Se verificó la integridad de SQLite.

El paquete no incluye los datos detallados de esta prueba en el ZIP; el destinatario puede reproducirlos ejecutando el comando. Incluye las credenciales por solicitud expresa del propietario. No se generó Excel, no se modificó la instalación y no se escribieron ventas en la API.
