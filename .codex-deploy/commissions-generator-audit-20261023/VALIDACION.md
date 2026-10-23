# Validación de comisiones de Diego — octubre de 2026

Validado el 23 de octubre de 2026 contra la BD de producción. Asesor: Diego Alejandro Osorio Loaiza, ID 22, presupuesto 23. Corte solicitado: 1 al 19 de octubre, inclusive.

## Datos usados

- Ventas al 19: USD 55.178,57 / COP 177.278.028,67.
- Turnos asignados actualmente en BD: 15; total del presupuesto: 335.
- Meta mensual: USD 1.000.000,00; exclusión de categoría 25: USD 66.750,00.
- Base mensual para comisiones: USD 933.250,00.
- Meta individual mensual: round(933250 × 15 / 335, 2) = USD 41.787,31.
- El filtro reduce esa meta individual a USD 25.611,58.

## Resultados

| Escenario | Comisión COP |
| --- | ---: |
| Total actualmente guardado | 2.742.396,46 |
| Simulación del generador con periodo mensual completo y ventas actualmente disponibles | 2.742.396,46 |
| Simulación del mismo generador con ventas del 1 al 19, conservando meta mensual y 15 turnos | 2.636.782,31 |
| Simulación con ventas del 1 al 19 y meta proporcional | 2.793.718,74 |
| Respuesta actual del reporte con filtro del 1 al 19 | 2.793.718,74 |

El filtro supera en COP 156.936,43 a la simulación del generador con meta mensual. Diferencias: licores aplica 1% en lugar de 0,8% (+152.695,45); electrónicos aplica 1,5% en lugar de 0% (+4.240,98). Los cambios de escala se deben a la meta prorrateada.

## Alcance y método

Se verificó que CommissionService.php de la VPS coincide por SHA256 con el archivo usado para la simulación: 85c3beb4adfaa988fbb800995728c65a86ee89285d7d1c809ef495c1e26d42ab.

Se creó una copia aislada del generador que conserva sus consultas y fórmulas y sustituye exclusivamente sus dos escrituras de agregados por captura en memoria. Se retiró de esa copia el método de borrado/recalculo, que no se invocó. La sesión SQL se configuró TRANSACTION READ ONLY. Se compararon los registros guardados del asesor antes y después: sin cambios. No se ejecutó el botón Generar ni se modificó el portal.

El escenario al 19 cambia solo la fecha final del objeto de presupuesto usado por la simulación; no modifica el presupuesto real ni su meta ni turnos. El botón real recibe budget_id y usa las fechas completas del presupuesto: no acepta un corte por fechas. Por tanto, pulsarlo hoy genera el mes completo con todas las ventas disponibles.

Los 15 turnos son los actualmente asignados en BD; esta prueba no demuestra cuántos tenía asignados históricamente el 19 ni los reconstruye a partir de asistencia. Si deben usarse otros turnos al corte, el resultado cambia.

Resultado detallado: result.json, con las categorías y comprobaciones de solo lectura.
