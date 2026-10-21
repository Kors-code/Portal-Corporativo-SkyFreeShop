# Revisión del VPS — 20 de octubre de 2026

Revisión de solo lectura por SSH como `adminsky` y solicitudes HTTP/TLS. No se cambió configuración, no se reiniciaron servicios y no se inició sesión con una cuenta del portal.

## Comprobaciones correctas

- `https://skyfreeshopdutyfree.com/login`: HTTP 200 desde el exterior y desde Nginx local.
- Certificado público de Cloudflare: verificación TLS correcta, TLS 1.3, cubre el dominio y sus subdominios; vence el 16 de enero de 2027, según la conexión comprobada.
- Login: formulario POST al propio dominio, recursos declarados de JavaScript y CSS en el mismo dominio, título esperado. No se evaluó visualmente ni se comprobó el flujo autenticado.
- Cabeceras de seguridad presentes: CSP, HSTS, protección contra inclusión en marcos y `nosniff`. Cookie de sesión marcada Secure, HttpOnly y SameSite=Strict.
- Laravel: entorno `production`, `debug=false`, URL de aplicación correcta.
- `/up`: HTTP 200 al consultar Nginx local.
- Conexiones `mysql`, `budget`, `mysql_personal`: `SELECT 1` correcto, sin modificar datos.
- Nginx, PHP 8.3 FPM, MySQL, cron y `pm2-root`: active/running.
- Disco: 56 % utilizado, unos 43 GB disponibles. RAM disponible: unos 6,1 GiB, swap sin uso. Carga baja.
- `/.env` y `/.git/HEAD`: HTTP 404 en Nginx local. Desde el VPS, Cloudflare devuelve 403 a las comprobaciones Python externas; no se atribuye ese bloqueo a Laravel.
- Sin entradas ERROR/CRITICAL/ALERT/EMERGENCY en los últimos 200 KB revisados de `storage/logs/laravel.log`. No equivale a comprobar todo el historial.

## Hallazgos pendientes

1. **Certificado del origen vencido y de otro nombre.** Nginx presenta para el SNI `skyfreeshopdutyfree.com` un certificado exclusivo de `vps.skyfreeshopdutyfree.com`, vencido el 23 de septiembre de 2026. Confirmado por conexión local TLS y por configuración en `/etc/nginx/sites-enabled/skyfree`.
2. **Renovación antigua fallando.** `certbot.service` está fallido. Los logs aportados por el responsable muestran NXDOMAIN al validar `vps.skyfreeshopdutyfree.com`. El temporizador de Certbot sigue programado.
3. **HTTP sin redirección correcta.** `http://skyfreeshopdutyfree.com/login` devuelve 404; debe revisarse la redirección al HTTPS del portal.

El certificado público de Cloudflare y el del origen son distintos. No se accedió al panel de Cloudflare: no se confirmó el modo SSL/TLS ni el origen configurado allí. Que la conexión pública funcione no demuestra que Cloudflare esté verificando correctamente el certificado de este VPS.

El certificado de origen de contabilidad figura válido hasta el 18 de diciembre de 2026 en la salida aportada por el responsable. Su respuesta HTTPS pública fue HTTP 200. No se auditó la aplicación de contabilidad.

## Corrección propuesta

Respaldar Nginx, emitir/configurar un certificado para el dominio real del portal, comprobar y corregir redirección HTTP, verificar renovación, y retirar la renovación obsoleta de `vps` solamente después de confirmar que no quedan referencias. Revisar después en Cloudflare si corresponde Full (strict), asegurando certificados válidos en todos los orígenes afectados antes de cambiar un ajuste global.

## Límites

`sudo -n whoami` exige contraseña; no se obtuvo acceso elevado. No se pudieron revisar directamente los logs de Certbot protegidos, administrar PM2 de root ni confirmar desde PM2 el estado y los últimos envíos de Gmail. `pm2-root` activo no certifica que todas sus aplicaciones estén sanas.

Estas pruebas no son una auditoría completa de seguridad, malware, integridad de archivos, vulnerabilidades o funcionamiento de todos los módulos. No se comprobó inicio automático tras un reinicio ni restauración de copias. No se ejecutó una importación real de correo.

Referencia: [Cloudflare Full](https://developers.cloudflare.com/ssl/origin-configuration/ssl-modes/full/) y [Full (strict)](https://developers.cloudflare.com/ssl/origin-configuration/ssl-modes/full-strict/).
