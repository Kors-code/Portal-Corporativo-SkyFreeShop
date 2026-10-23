# Corrección de PPTO y comisiones provisionales — 23 de octubre de 2026

El filtro de fechas limita únicamente las ventas y conserva las metas y los turnos del presupuesto. Se retiró el prorrateo por días de CommissionReportController. CommissionService ahora ofrece previewForBudgetRange, que ejecuta el mismo bloque de cálculo de generar sin las escrituras de agregados; la generación normal conserva sus parámetros predeterminados y comportamiento persistente. El listado y el detalle usan esa consulta compartida. El selector y el detalle indican meta mensual y turnos asignados.

## Verificación

- PHPUnit CommissionRangePreviewTest: 4 pruebas y 20 aserciones correctas, con SQLite en memoria. Cubren meta sin recorte, fecha final inclusiva, coincidencia con generación, preservación de totales guardados, tasa superior explícitamente cero y rango vacío.
- npm run build correcto. Entrada assets/index-p1p6SzRK.js.
- Comparación con datos de producción en sesión SQL READ ONLY: dos presupuestos; reporte y detalle sin filtro iguales a la versión anterior; por rango, misma comisión que una copia independiente del generador original con escrituras interceptadas; registros guardados sin cambios.
- Caso Diego, presupuesto 23, del 1 al 19 de octubre: PPTO USD 1.000.000; meta individual USD 41.787,31; 15 turnos asignados de 335; comisión COP 2.636.782,31.
- Segundo caso presupuesto 22, asesor 25, al 19 de septiembre: PPTO USD 960.000; meta individual USD 64.288,38; comisión COP 1.007.115,21.

Destino /var/www/skyfree. Respaldo remoto /root/skyfree-commissions-monthly-target-20261023/backup-before.tar.gz. Script valida huellas anteriores y dispone de rollback. Publica solo CommissionService, CommissionReportController y public/react; no ejecuta Generar comisiones ni migraciones. Conserva assets anteriores. Las verificaciones posteriores leen datos, comprueban bytes públicos del JS/CSS y una página autenticada. Resultado remoto verify-live.json.

El botón Generar comisiones sigue procesando el periodo completo del presupuesto. La consulta por rango es provisional, con los turnos actualmente asignados; no reconstruye turnos históricos de asistencia.
