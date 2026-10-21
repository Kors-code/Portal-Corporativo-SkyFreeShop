# Kit de operación para vacaciones

Empezar por [la guía sencilla de supervisión](../../docs/guia-supervision-vacaciones.md) y [el mapa visual](../../docs/mapa-operacion.svg). No requiere instalar las bases en el PC del suplente.

La [referencia técnica](../../docs/entrega-vacaciones.md) y los scripts siguientes quedan disponibles para el responsable técnico. No forman parte de la rutina diaria del suplente.

- `operacion.sh`: diagnóstico y reinicios en el VPS Linux.
- `operacion.conf.example`: plantilla sin secretos; completar e instalar como indica la guía.
- `comprobar-bd.php`: comprueba las tres conexiones de Laravel con `SELECT 1`.
- `tunel-bd.ps1`: abre el túnel desde Windows para un cliente SQL.

No ejecutar scripts de Linux desde Windows ni instalar este kit sin completar las rutas y los servicios del VPS. El acceso se entrega por separado, con cuentas propias. No hay contraseñas ni tokens en este paquete.
