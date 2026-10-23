# Comisiones y selector de fechas — 23 de octubre de 2026

Destino: `/var/www/skyfree` en la VPS configurada para el portal.

Cambios: cálculo por rango con meta prorrateada, calendario propio sin resaltar el día actual, selección explícita de inicio y fin, aplicar/cancelar, regreso al periodo completo y fechas legibles. Cambiar presupuestos limpia el filtro anterior.

Compilación: `npm run build` correcta; entrada `assets/index-ClWzXmXq.js`.
PHP: sintaxis correcta. Comparación previa de dos presupuestos: reporte completo y detalle sin filtro iguales a producción; rango y detalle correctos.

Despliegue: `deploy.sh` valida las huellas previas, conserva assets existentes, respalda controlador y manifiesto, instala los nuevos archivos y comprueba HTTP y reportes. No ejecuta generación de comisiones ni migraciones.

Respaldo remoto: `/root/skyfree-commissions-range-20261023/backup-before.tar.gz`.
Verificación: `verify.php --live` compara la versión publicada con `BaselineController.php` mediante consultas de lectura.

La revisión visual automatizada local no pudo completarse: el navegador integrado no pudo conectar al servidor local. La compilación y verificaciones del backend son independientes de esa limitación.
