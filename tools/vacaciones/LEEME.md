# Kit de operación para vacaciones

Para el suplente, usar [la guía rápida](../../docs/guia-rapida-suplente.md): entrar por SSH, validar con `sudo whoami`, revisar Gmail con `sudo pm2`, consultar Laravel, comprobar el VPS y reiniciar lo necesario. No requiere instalar las bases en su PC.

El correo mostrado en el VPS usa `sudo pm2`, ID `0`. Los scripts Docker de este kit se prepararon a partir del repositorio; no se ha confirmado que administren ese mismo servicio. No usarlos para recuperar el proceso PM2.

La [referencia técnica](../../docs/entrega-vacaciones.md) y los scripts siguientes quedan disponibles para el responsable técnico. No forman parte de la rutina diaria del suplente.

- `operacion.sh`: diagnóstico y reinicios en el VPS Linux.
- `operacion.conf.example`: plantilla sin secretos; completar e instalar como indica la guía.
- `comprobar-bd.php`: comprueba las tres conexiones de Laravel con `SELECT 1`.
- `tunel-bd.ps1`: abre el túnel desde Windows para un cliente SQL.

No ejecutar scripts de Linux desde Windows ni instalar este kit sin completar las rutas y los servicios del VPS. El responsable entrega el acceso por separado. No hay contraseñas ni tokens en este paquete.
