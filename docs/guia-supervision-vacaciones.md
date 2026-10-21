# Guía del suplente: comprobar que el portal y Gmail funcionen

**Usar [la guía rápida de una hoja](guia-rapida-suplente.md) para la entrega.** El servidor mostrado por el responsable usa `sudo pm2` para el correo. La descripción de Docker de este documento corresponde al repositorio y no identifica ese proceso PM2; queda como referencia previa, no como instrucciones para reiniciar el correo actual.

Tu función durante las vacaciones es revisar que el sistema siga funcionando, recuperar Gmail si se detiene y avisar cuando el problema necesite soporte. No necesitas cambiar código, desplegar versiones ni instalar una copia de las bases de datos en tu PC.

Preparado con el código del repositorio el 19 de octubre de 2026. Falta completar los datos de producción y hacer la revisión inicial con el responsable.

## Datos que se entregan antes de salir

| Dato | Completar |
|---|---|
| URL del portal / usuario propio | PENDIENTE |
| Cuenta Gmail que recibe los adjuntos | PENDIENTE |
| Qué se importa actualmente: CV, inventario, catálogo | PENDIENTE: confirmar lo habilitado |
| Frecuencia real de Gmail / zona horaria | PENDIENTE: confirmar configuración del VPS |
| Ejemplo de un correo válido y dónde verlo importado | PENDIENTE |
| Host VPS / usuario SSH / llave propia | PENDIENTE |
| Responsable de soporte / canal | PENDIENTE |
| Responsable que puede renovar autorización de Google | PENDIENTE |

Las contraseñas y llaves se entregan por separado, usando el medio de la empresa. No se escriben en esta guía.

## Cómo funciona

```text
Correo con adjunto llega a Gmail
             ↓
El importador del VPS busca según las reglas y el horario configurados
             ↓
Descarga el adjunto y lo envía al portal
             ↓
Laravel valida/importa y guarda en la base de datos
             ↓
El registro aparece en el módulo correspondiente del portal
```

El portal y el importador de Gmail son procesos distintos: puede abrir el portal y estar fallando la importación. El importador guarda un registro de adjuntos procesados para evitar repetirlos. No todos los correos son elegibles: deben coincidir con una regla y tener un archivo admitido.

## Revisión diaria

1. Abrir el portal, iniciar sesión y comprobar que carga el módulo habitual.
2. Si llegó un correo que debía procesarse, esperar el siguiente ciclo configurado y buscar su resultado en el portal.
3. Si no aparece, revisar el estado y los logs de Gmail como se indica abajo.
4. Si no llegaron correos elegibles, que no haya nuevos registros no demuestra un fallo.

El código usa cada 30 minutos por defecto, pero el servidor puede tener otro horario. Por ejemplo, si se confirma esa frecuencia, un correo nuevo no tiene por qué aparecer inmediatamente: revisar después del siguiente ciclo y del tiempo necesario para importar.

**La prueba de que funciona es que un correo elegible se convierta en un registro correcto en el portal.** Que Docker diga “activo” es una comprobación adicional.

## Revisar Gmail sin cambiar nada

Entrar por SSH al VPS con el acceso entregado. Estos comandos se ejecutan en el servidor, no en la consola local de Windows:

```bash
sudo docker ps -a --filter name=sky-gmail-import-service --format 'table {{.Names}}\t{{.Status}}'
sudo docker inspect --format 'estado={{.State.Status}} reinicios={{.RestartCount}} politica={{.HostConfig.RestartPolicy.Name}}' sky-gmail-import-service
sudo docker logs --since 2h --tail 100 sky-gmail-import-service
```

| Resultado o mensaje | Qué significa / qué hacer |
|---|---|
| `Up` o `running` | El proceso está activo. Confirmar resultado en el portal. |
| `Exited` | El proceso se detuvo. Revisar logs; se puede intentar la recuperación de abajo. |
| `Restarting` repetido | Está fallando al arrancar. Escalar con el error; no repetir reinicios. |
| `No such container` o no aparece | Puede ser otro servidor/nombre o falta la instalación. Confirmar con soporte. |
| `Importado ...` | El backend respondió sin error al envío. Buscar el registro correspondiente en el portal. |
| `Duplicado detectado ...` | El backend reconoció un duplicado; no es necesariamente una falla. |
| `Sin correos ...` | La búsqueda no encontró correos; revisar si el correo esperado cumple la regla. |
| `No se pudo importar adjunto` | Falló un archivo aunque el proceso siga activo. Revisar mensaje y avisar si persiste. |
| `invalid_grant` / autorización de Google rechazada | Requiere al responsable de Google; reiniciar no renueva permisos. |
| 401/403 al enviar al backend | Posible problema de acceso/token al portal. Escalar. |
| 500, error de BD o falta de espacio | Escalar con la hora y el mensaje. |
| `permission denied` al ejecutar los comandos | Falta acceso al servidor/Docker; pedir al administrador que lo revise. |

Los mensajes pueden contener información personal de candidatos: compartir con soporte solo lo necesario por un canal privado.

## Recuperar Gmail una vez

Si el contenedor existe y está detenido:

```bash
sudo docker start sky-gmail-import-service
```

Si está activo, hay un problema persistente de importación y los logs no indican autorización revocada, credenciales incorrectas o disco lleno, se puede probar un reinicio:

```bash
sudo docker restart sky-gmail-import-service
```

Después, repetir estado y logs. El código normalmente intenta una primera revisión al arrancar (`RUN_ON_START`), salvo que se haya deshabilitado. Confirmar el resultado del correo esperado en el portal. Si vuelve el error, avisar a soporte en vez de seguir reiniciando.

No borrar `state.json`, tokens, archivos del contenedor ni las bases para “destrabarlo”. No ejecutar otro importador manual en paralelo. No hace falta reiniciar todo el VPS por un problema aislado de Gmail.

## Qué cubre el inicio automático

El Compose del repositorio declara `restart: unless-stopped`. Está preparado para recuperar el proceso al salir y arrancarlo cuando vuelva Docker, siempre que Docker esté operativo y el contenedor no se haya dejado detenido manualmente. Confirmar que esta política también está aplicada al contenedor real.

Esto no es una vigilancia de las importaciones: durante una ejecución programada, el código captura errores y puede seguir activo hasta el siguiente ciclo. También captura algunos errores por adjunto. En esos casos Docker no tiene un proceso detenido que reiniciar.

Por tanto, el arranque automático ayuda con caídas del proceso, pero no garantiza permisos de Google, red, backend, datos válidos ni espacio libre. Referencia: [políticas de reinicio de Docker](https://docs.docker.com/engine/containers/start-containers-automatically/).

## ¿Necesito las bases en mi PC?

**Para esta supervisión, no.** Lo habitual es validar los resultados desde el portal. Si soporte necesita revisar conexiones, puede hacerlo en el servidor con el comprobador preparado en el kit.

Solo si se acuerda que el suplente consultará datos directamente, instalar un cliente como DBeaver/MySQL Workbench y entregar acceso de consulta mediante túnel SSH. No es necesario instalar un servidor MySQL ni copiar las bases de producción. El procedimiento opcional está en [la referencia técnica](entrega-vacaciones.md#7-conectarse-a-la-base-desde-windows).

## Cuándo avisar y qué informar

Avisar si no se puede entrar al portal, un correo elegible sigue sin aparecer después del ciclo esperado, Gmail entra en un bucle de reinicio o la recuperación no resuelve el problema.

Enviar: hora de la revisión, qué debía aparecer, estado del contenedor, mensaje de error y si se intentó iniciar/reiniciar una vez. No enviar contraseñas ni archivos de tokens.

## Revisión conjunta antes de las vacaciones

- [ ] El suplente entra al portal y sabe dónde buscar el resultado.
- [ ] Se verifica un correo elegible real y su importación.
- [ ] Se confirma la frecuencia y cuenta Gmail del servidor.
- [ ] Se confirma política `unless-stopped` y arranque automático de Docker en el VPS.
- [ ] El suplente puede revisar estado/logs con su acceso propio.
- [ ] Se acuerda quién atiende una autorización de Google o un problema de servidor.

Esta guía no certifica que el código esté libre de errores. No se ha auditado todo el portal ni validado producción: la confirmación pendiente es una prueba completa de correo a registro en el servidor real.
