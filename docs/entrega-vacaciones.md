# Entrega de operación — Portal Sky Free Shop

**Referencia técnica opcional.** Para el compañero que solo supervisará el funcionamiento, empezar por [la guía de supervisión](guia-supervision-vacaciones.md). Los reinicios de BD, servidor y los cambios de configuración se reservan al responsable técnico; no forman parte de su rutina.

Preparado el 19 de octubre de 2026 a partir del repositorio. **Pendiente de validar en el VPS con el compañero antes de la salida.** Los scripts se han preparado localmente; no se han instalado ni ejecutado contra producción.

Validación local realizada: sintaxis Bash/PHP/PowerShell, simulación de las seis acciones de operación, rechazo de reinicio completo sin confirmación, configuración ausente y argumentos desconocidos. Esto no sustituye la prueba en el VPS.

## 1. Completar la ficha de entrega

No escribir contraseñas, llaves privadas, tokens ni códigos de recuperación aquí. Entregarlos por el gestor de contraseñas de la empresa, con acceso individual.

| Dato | Completar antes de vacaciones |
|---|---|
| Responsable suplente / fechas | PENDIENTE |
| URL del portal | PENDIENTE |
| IP o nombre del VPS / puerto SSH | PENDIENTE |
| Usuario SSH propio del compañero | PENDIENTE |
| Huella SSH verificada por otro canal | PENDIENTE |
| Proveedor del VPS / consola de recuperación | PENDIENTE |
| Carpeta Laravel que contiene `artisan` | `/var/www/skyfree` en el cron del repositorio; confirmar |
| Carpeta que contiene el Compose de Gmail | PENDIENTE; no asumir que coincide con Laravel |
| Servicio PHP-FPM / MySQL o MariaDB | PENDIENTE; confirmar nombres |
| Cuenta Gmail / proyecto Google Cloud | PENDIENTE |
| Última copia de seguridad / ubicación / responsable de restauración | PENDIENTE |
| Contacto de escalamiento y canal | PENDIENTE |
| Ubicación en el gestor de cada acceso | PENDIENTE |

## 2. Mapa del sistema

Ver también [mapa visual](mapa-operacion.svg), que se puede abrir en un navegador e imprimir.

```mermaid
flowchart TD
  C[Compañero en Windows] -->|SSH con llave individual| V[VPS Linux]
  C -->|HTTPS| N[Nginx + PHP-FPM]
  N --> L[Laravel + React compilado]
  G[Gmail / OAuth de Google] --> D[Docker: sky-gmail-import-service]
  D -->|HTTP + X-Automation-Token| L
  P[Volumen persistente: data] --- D
  P --- F[credentials.json / token.json / state.json / downloads]
  CR[Cron cada minuto: schedule:run] --> L
  L --> M[mysql: aplicación principal]
  L --> B[budget: comisiones e inventario]
  L --> R[mysql_personal: personal]
  C -->|Túnel SSH: 127.0.0.1:3307| DB[MySQL del VPS: 127.0.0.1:3306]
  DB --- M
  DB --- B
  DB --- R
```

Los nombres `mysql`, `budget` y `mysql_personal` son **conexiones de Laravel**, no necesariamente los nombres físicos de las bases. Confirmar los motores y puertos reales: la configuración también permite PostgreSQL para algunas conexiones. El túnel incluido está preparado para MySQL/MariaDB.

El frontend en producción es el React compilado servido por el portal; no se levanta Vite para recuperar producción. Gmail descarga adjuntos y los envía a Laravel; no escribe directamente en las bases. La cuenta Gmail utilizada se confirma con el responsable, no por el nombre del archivo del token.

## 3. Accesos que necesita el suplente

| Acceso | Para qué | Prueba de entrega |
|---|---|---|
| Portal, usuario propio y permisos de módulos | Consultar importaciones, inventario y candidatos | Entrar y abrir los módulos necesarios |
| SSH al VPS con su propia llave | Diagnóstico y ejecución de scripts | Entrar desde su PC y verificar `hostname` |
| sudo según la política de la empresa | Reiniciar servicios | Ejecutar diagnóstico con el responsable |
| Base de datos, usuario de consulta propio | Revisar información con DBeaver/MySQL Workbench | `SELECT 1;` en cada base autorizada |
| Gmail y administrador de Google Cloud designado | Revisar correos y renovar OAuth si se revoca | Confirmar quién puede autorizar y cómo contactarlo |
| Panel del proveedor VPS y MFA propio | Recuperación si no funciona SSH | Localizar consola y soporte |
| Copias de seguridad | Escalar restauraciones | Localizar copia reciente y evidencia de restauración de prueba |
| DNS/dominio y responsable del certificado TLS | Fallos de dominio o HTTPS | Confirmar contacto y vencimiento |
| Integraciones activas: OneDrive, correo saliente, WhatsApp, OpenAI | Escalar fallos externos | Confirmar cuáles se usan y sus responsables |

El acceso delegado a una bandeja no garantiza poder renovar el token OAuth: esa capacidad se debe probar por separado. No entregar tu llave privada ni copiar tu sesión personal. Una persona con sudo o Docker puede obtener control amplio del servidor; este kit no configura permisos restringidos. El administrador debe definirlos y probarlos con el usuario del compañero.

## 4. Instalar el kit en el VPS una sola vez

Estos pasos los hace quien administra el servidor. Subir los archivos de `tools/vacaciones` a una carpeta temporal del VPS por SFTP/SCP, entrar a esa carpeta y ejecutar:

```bash
sudo install -d -m 755 /opt/skyfree-operacion
sudo install -o root -g root -m 755 operacion.sh /opt/skyfree-operacion/operacion.sh
sudo install -o root -g root -m 644 comprobar-bd.php /opt/skyfree-operacion/comprobar-bd.php
# Solo si aun NO existe la configuracion; no sobrescribir la existente.
if ! sudo test -e /etc/skyfree-operacion.conf; then
  sudo install -o root -g root -m 600 operacion.conf.example /etc/skyfree-operacion.conf
fi
sudoedit /etc/skyfree-operacion.conf
```

La configuración es un archivo de shell de confianza, sin credenciales, editable solamente por root. Completar **todos** sus campos, incluyendo PHP-FPM y la URL. `APP_DIR` es la carpeta que contiene `artisan`; en el repositorio local es `Backend`, mientras que el cron de producción apunta a `/var/www/skyfree`.

Para identificar los servicios sin cambiar nada:

```bash
systemctl list-unit-files 'php*-fpm.service' 'mysql.service' 'mariadb.service' 'nginx.service' 'cron.service'
docker ps -a --format 'table {{.Names}}\t{{.Status}}'
```

Luego revisar el plan y el estado:

```bash
sudo /opt/skyfree-operacion/operacion.sh --dry-run reiniciar-web
sudo /opt/skyfree-operacion/operacion.sh estado
sudo -u www-data /usr/bin/php /opt/skyfree-operacion/comprobar-bd.php /var/www/skyfree
```

Ajustar usuario, ruta PHP y ruta Laravel en el último comando según lo confirmado. El comprobador solo ejecuta `SELECT 1`, devuelve error si una conexión falla y no imprime credenciales.

## 5. Rutina diaria (cinco minutos)

1. Abrir el portal y comprobar inicio de sesión y un módulo con datos.
2. Ejecutar `operacion.sh estado` y `comprobar-bd.php` como arriba.
3. Revisar espacio disponible. Si el disco está lleno, escalar; no borrar archivos de BD, adjuntos ni logs al azar.
4. Revisar los últimos logs de Gmail y la fecha del último registro importado en el portal.
5. Comprobar que haya copia reciente según la política acordada.

```bash
# Situarse en la carpeta real que contiene docker-compose.gmail-import.yml.
docker compose -f docker-compose.gmail-import.yml logs --tail 80 --since 2h gmail-import-service
```

Los logs pueden contener nombres de candidatos, correos o detalles internos: revisarlos por canal privado, sin publicarlos completos. `estado` retorna código distinto de cero si encuentra un servicio caído o un fallo HTTP, pero no prueba que Gmail esté importando correctamente. `/up` comprueba el arranque de Laravel; las tres BD se comprueban por separado.

## 6. Qué ejecutar cuando algo falla

| Síntoma | Revisar primero | Acción básica |
|---|---|---|
| Portal no abre o responde 502/504 | `estado`, nginx/PHP-FPM, disco | `sudo /opt/skyfree-operacion/operacion.sh reiniciar-web` |
| Gmail detenido o en bucle de reinicios | Logs y estado del contenedor | `sudo /opt/skyfree-operacion/operacion.sh reiniciar-gmail` |
| Gmail responde `invalid_grant` o acceso revocado | Cuenta y autorización Google | Renovar OAuth con el responsable; reiniciar no renueva permisos |
| Importador recibe 401/403 de Laravel | URL, endpoint y token de automatización | Responsable debe comparar el token de ambos entornos por canal privado |
| Gmail activo pero no aparecen registros | Regla de búsqueda, fecha, adjunto válido, vacante/tienda y logs | Verificar el correo esperado en la cuenta correcta y el resultado en el portal |
| Una BD falla | `comprobar-bd.php`, configuración efectiva y servicio | No reiniciar MySQL si solo es un error de usuario/clave/permiso |
| MySQL/MariaDB realmente detenido | Disco y logs del servicio | `sudo /opt/skyfree-operacion/operacion.sh reiniciar-bd` |
| No se ejecutan tareas programadas | Servicio cron, archivo instalado y `schedule:list` | `sudo /opt/skyfree-operacion/operacion.sh reiniciar-cron` |
| VPS no responde a SSH | Panel del proveedor y consola | Escalar; el script no sirve si no hay acceso al sistema |

Después de cada acción, repetir estado, comprobación de BD y prueba del portal. Si el mismo error vuelve, guardar hora y mensaje, y escalar. No programar reinicios periódicos como sustituto de resolver la causa.

`reiniciar-gmail` conserva el contenedor y el volumen: no reconstruye ni borra `state.json`. Con `RUN_ON_START=true` puede empezar a importar al arrancar. No ejecutar `npm run once` en paralelo con el servicio: comparten estado. No borrar el estado para “forzar” importaciones; puede reprocesar adjuntos.

Un cambio de `.env.docker` requiere recrear el contenedor; `restart` no recarga sus variables. Lo debe hacer el responsable tras revisar la configuración:

```bash
docker compose -f docker-compose.gmail-import.yml up -d --no-deps --force-recreate gmail-import-service
```

### Renovar Gmail OAuth solo si se confirma un problema de autorización

Usar la carpeta Compose real. Detener el servicio antes de trabajar sobre sus archivos persistentes:

```bash
docker compose -f docker-compose.gmail-import.yml stop gmail-import-service
docker compose -f docker-compose.gmail-import.yml run --rm --no-deps gmail-import-service npm run auth-url
```

El responsable autoriza la cuenta correcta siguiendo el flujo compatible con sus credenciales Google. Los comandos del repositorio esperan recibir un código; si Google no ofrece un flujo compatible, debe intervenir el administrador OAuth. No crear credenciales nuevas a ciegas. Para intercambiar un código válido sin escribirlo en el historial:

```bash
read -r -s -p 'Codigo OAuth: ' AUTH_CODE; printf '\n'
export AUTH_CODE
docker compose -f docker-compose.gmail-import.yml run --rm --no-deps -e AUTH_CODE gmail-import-service npm run auth-code
unset AUTH_CODE
# Solo si el intercambio termino correctamente:
docker compose -f docker-compose.gmail-import.yml start gmail-import-service
```

El token se guarda en la ruta configurada; confirmar que sea `/app/data/token.json` y esté en el volumen persistente. Si la autorización falla, no declarar resuelto el incidente. Nunca compartir `token.json` o `credentials.json` en este documento.

### Reiniciar el VPS completo (último recurso)

Produce interrupción del portal y corta SSH. Coordinar la ventana y comprobar primero que se tiene acceso a la consola del proveedor:

```bash
sudo /opt/skyfree-operacion/operacion.sh --dry-run reiniciar-servidor --confirmar-reinicio
sudo /opt/skyfree-operacion/operacion.sh reiniciar-servidor --confirmar-reinicio
```

Reconectar cuando el VPS termine de arrancar y ejecutar las comprobaciones. Antes de vacaciones verificar `systemctl is-enabled` para nginx, PHP-FPM, MySQL/MariaDB, cron y Docker. El Compose declara `restart: unless-stopped`: un contenedor detenido manualmente puede continuar detenido después de reiniciar el VPS. No dar por hecho que todos los componentes arrancan solos.

## 7. Conectarse a la base desde Windows

No abrir el puerto MySQL a Internet. El compañero necesita su llave SSH y un usuario de BD autorizado, preferiblemente de consulta. El túnel y la contraseña de BD son accesos distintos.

Desde la raíz de una copia del proyecto en su PC:

```powershell
powershell.exe -ExecutionPolicy Bypass -File .\tools\vacaciones\tunel-bd.ps1 -Servidor "HOST_DEL_VPS" -Usuario "USUARIO_DEL_COMPANERO" -Llave "C:\Users\COMPANERO\.ssh\skyfree_ed25519"
```

La consola permanece abierta. En la primera conexión verificar la huella SSH contra la ficha de entrega. Si el puerto SSH o el de BD son diferentes, usar `-PuertoSsh` o `-PuertoBd`. Si 3307 está ocupado, usar `-PuertoLocal 3308` y ajustar el cliente.

En DBeaver/MySQL Workbench crear conexiones con estos valores:

| Campo | Valor |
|---|---|
| Motor | MySQL/MariaDB, después de confirmarlo |
| Host | `127.0.0.1` |
| Puerto | `3307` (o el local elegido) |
| Base / esquema | Nombre físico de cada base entregado por el administrador |
| Usuario / contraseña | Cuenta propia de consulta en el gestor de contraseñas |
| Túnel SSH del cliente | Desactivado si ya está abierto con el script |

Probar `SELECT 1;`. Para leer inventario o comisiones elegir la base de la conexión `budget`; para personal, `mysql_personal`. Usuarios y candidatos usan la conexión por defecto configurada en Laravel. Confirmar el mapeo en `Backend/config/database.php` y la configuración efectiva del servidor.

Los valores pueden usar `DB_DATABASE_PROFILE` y variables con sufijo de perfil (`DB_VPS_*`, `DB_BUDGET_VPS_*`, `DB_SECOND_VPS_*`). Además, Laravel puede tener configuración cacheada: no asumir que leer una línea de `.env` basta. El administrador debe entregar el mapeo efectivo sin divulgar las claves de la aplicación. Para consulta por cliente SQL no es necesario ejecutar Laravel local ni copiar su `.env`.

## 8. Tareas automáticas y archivos importantes

| Componente | Ubicación o referencia del repositorio |
|---|---|
| Portal / API / React compilado | `Backend`, `Backend/public/react` |
| Conexiones de BD | `Backend/config/database.php` |
| Agenda Laravel actual | `Backend/bootstrap/app.php`; confirmar en servidor con `php artisan schedule:list` |
| Cron del sistema propuesto | `tools/skyfree-laravel.cron`: cada minuto como `www-data` |
| Gmail | `gmail-import-service/index.js`, `docker-compose.gmail-import.yml` |
| Configuración privada Gmail | `gmail-import-service/.env.docker` |
| Datos persistentes Gmail | `gmail-import-service/data` montado en `/app/data` |
| Logs Laravel | Carpeta `storage/logs` dentro de la instalación Laravel |
| Desarrollo local opcional | `docs/desarrollo-local-vps-db.md` |

El cron del repositorio no demuestra que esté instalado. Confirmar `/etc/cron.d/` o el mecanismo real. La línea incluye usuario y corresponde al formato de `/etc/cron.d`, no a pegarla sin adaptar en `crontab -e`.

La agenda en el código incluye métricas 01:00, cierre de presupuestos 02:00, caché de alertas 07:00, alertas 07:15 y pronóstico con correo 08:00. Confirmar zona horaria **efectiva** en Laravel con `schedule:list`; no asumir Bogotá. Gmail tiene su propia frecuencia y `TIMEZONE`, independientes de cron/Laravel. Reiniciar cron no recupera ejecuciones omitidas y lanzar `schedule:run` manualmente puede enviar mensajes o modificar datos.

## 9. Lista de cierre con el compañero

- [ ] Completar ficha, fechas y contactos.
- [ ] Entrar al portal con su usuario y permisos propios.
- [ ] Entrar por SSH con su llave y verificar huella del servidor.
- [ ] Instalar/configurar el kit y ejecutar diagnóstico juntos.
- [ ] Confirmar las tres conexiones y acceso de consulta desde su PC.
- [ ] Revisar última importación real de Gmail y un correo esperado.
- [ ] Confirmar quién puede renovar OAuth y recuperar el VPS.
- [ ] Probar un reinicio de Gmail en una ventana acordada y revisar el resultado.
- [ ] Confirmar arranque automático, cron instalado, zona horaria y copias restaurables.
- [ ] Dejar pendiente de aprobación cualquier cambio de código, datos o restauración.
- [ ] Al regreso, retirar accesos temporales y revisar incidencias.

No ejecutar `migrate:fresh`, `db:wipe`, borrados masivos, `docker compose down -v` ni scripts de endurecimiento como rutina de soporte. Las claves de Laravel también protegen datos cifrados: no cambiar `APP_KEY` para resolver un problema de acceso.

## 10. ¿Ya no debería fallar?

El reinicio automático del contenedor cubre algunas caídas del proceso. No cubre permisos revocados, errores de datos, disco lleno, BD caída ni integraciones externas. Con el repositorio solo no se puede certificar el estado de producción. La entrega queda lista cuando las pruebas anteriores se completen con el suplente y se registren los datos pendientes.
