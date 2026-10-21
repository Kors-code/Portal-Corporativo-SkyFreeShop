# Guía rápida: revisión del VPS y del correo

## 1. Conectarse y validar acceso

En Windows, abrir PowerShell:

```powershell
ssh adminsky@IP_DEL_VPS
```

Usar la IP y la clave o llave entregadas. Una vez conectado:

```bash
sudo whoami
```

Debe responder **root**. Los comandos siguientes se ejecutan dentro del VPS.

## 2. Revisar y encender el correo Gmail

```bash
sudo pm2 list
```

El correo debe aparecer **online**. Su ID actualmente es **0**; confirmar que siga siendo el correo antes de usarlo.

Ver sus últimos mensajes y seguir los nuevos:

```bash
sudo pm2 logs 0 --lines 50
```

Si está detenido o necesita reiniciarse, este comando sirve para ambos casos:

```bash
sudo pm2 restart 0
sudo pm2 list
sudo pm2 logs 0 --lines 50
```

Usar siempre **sudo pm2**: el correo está registrado en el PM2 de root. Si no aparece en la lista, consultar al responsable; no crear otro importador.

## 3. Comprobar la aplicación y ver logs de Laravel

Abrir el portal, iniciar sesión y revisar que carguen los módulos y que aparezcan los correos esperados después de su horario de procesamiento. **Online confirma que el proceso está encendido; también comprobar el resultado en el portal.**

En el VPS, para revisar Laravel:

```bash
cd /var/www/skyfree
sudo tail -n 100 -f storage/logs/laravel.log
```

Si no existe ese archivo, listar los logs y usar el nombre que aparezca:

```bash
sudo ls -lt storage/logs/
```

La ruta `/var/www/skyfree` es la indicada en el cron del proyecto; si la instalación es otra, usar la carpeta que contiene `artisan`.

**Ctrl+C** permite salir de los logs de PM2 o Laravel sin apagar el servicio. No siempre habrá mensajes nuevos si no hay actividad o errores.

## 4. Ver el estado del VPS

```bash
uptime
df -h /
free -h
sudo systemctl --failed --no-pager
sudo systemctl list-units --all --type=service 'nginx*' 'php*-fpm*' 'mysql*' 'mariadb*' 'cron*' 'pm2*' --no-pager
```

Revisar disco disponible, memoria y servicios. Los necesarios para la aplicación deben estar **active / running**. Que no haya servicios fallidos no garantiza que la aplicación funcione: completar la prueba del portal.

Si no responde la web, revisar Nginx:

```bash
sudo systemctl status nginx --no-pager
sudo nginx -t
```

Para consultar el error de cualquier servicio, reemplazar `NOMBRE_SERVICIO` por el nombre exacto de la lista, por ejemplo `php8.3-fpm.service`:

```bash
sudo journalctl -u NOMBRE_SERVICIO -n 50 --no-pager
```

## 5. Reiniciar solo lo que esté fallando

| Qué falla | Comando |
|---|---|
| Correo Gmail | `sudo pm2 restart 0` |
| Nginx | `sudo nginx -t && sudo systemctl restart nginx` |
| PHP-FPM, base de datos o cron | `sudo systemctl restart NOMBRE_SERVICIO` |

Usar el nombre exacto mostrado en el paso 4. No reiniciar servicios que funcionan por rutina. Reiniciar la BD interrumpe las conexiones activas.

Después del reinicio, revisar estado, logs y portal de nuevo. Si el error se repite o indica permisos de Google, avisar al responsable.

## 6. Reiniciar el VPS completo si es necesario

Si lo anterior no resuelve el problema y se requiere reiniciar el servidor:

```bash
sudo reboot
```

Esto interrumpe el portal y corta SSH. Esperar a que arranque, conectarse otra vez y repetir los pasos 2, 3 y 4. Si el correo quedó detenido, usar `sudo pm2 restart 0`. No dar por hecho que todos los servicios arrancaron solos.

Si no se puede entrar por SSH después del arranque, revisar desde el panel del proveedor o avisar al responsable.

**Datos que entrega el responsable:** IP del VPS, clave o llave de acceso, URL y acceso al portal, y contacto de soporte. No es necesario instalar bases de datos en el PC para estas revisiones.
