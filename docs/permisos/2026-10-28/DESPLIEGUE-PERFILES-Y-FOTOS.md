# Publicación y rectificación de perfiles — 28 de octubre de 2026

Publicado en https://skyfreeshopdutyfree.com. Esta distribución sustituye la propuesta inicial de tres roles de `ROLES-SIMPLIFICADOS.md` e incorpora las excepciones indicadas por el usuario durante el despliegue.

| Rol | Cuentas | Base efectiva |
|---|---:|---|
| Seller | 17 | Portal, Info asesores, comisiones/metas propias y Wish List. |
| Líder | 8 | Portal, minutas, generar disciplinas, consultar por cédula y lectura de ventas de asesores. |
| Administrativo | 17 | Solo portal; 7 cuentas anteriores de Admin Presupuesto tienen además todos los accesos de Presupuesto como permisos individuales. |
| Cajero | 9 | Portal, Info asesores y consulta/registro de Wish List. Sin premios ni configuración de caja. |
| Especializado | 2 | Portal, Info asesores y consulta propia de comisiones Montblanc/Parbel. |
| Degustador | 3 | Portal, Info asesores y perfiles/metas de comisión asignados. Sin edición de reglas. |
| Super Admin | 2 | Acceso completo. |

Se verificaron las 58 cuentas comparando sus permisos efectivos —individuales e heredados— con la base y sus excepciones. Se rectificaron ambas fuentes para que permisos heredados anteriores no mantuvieran accesos fuera de la base.

Las dos cuentas de Especializado y tres de Degustador se identificaron cruzando código de vendedor con las asignaciones vigentes de octubre de 2026. No se modificaron esas asignaciones, los perfiles de comisión, las ventas ni los cálculos. Un Super Admin con asignación de degustador conservó su rol de Super Admin.

## Fotos

`POST /perfil/foto` cambia únicamente la imagen del usuario autenticado. Acepta JPG/PNG/WebP, máximo 3 MB y 6000 × 6000 píxeles. Se almacena en `storage/app/private/profile-photos`; `GET /perfil/foto` exige autenticación y sirve exclusivamente la foto propia. Sustituirla elimina solo la foto anterior de esa cuenta. No se requiere un enlace público de storage.

Se probó en la VPS con una imagen sintética, bajo el usuario del servidor web y dentro de una transacción revertida. Se comprobó la lectura de los mismos bytes y se retiró el archivo de prueba; ningún perfil real quedó modificado por esa comprobación.

## Despliegue

Se aplicaron las migraciones `2026_10_28_000001` a `000004`, incluidas las capacidades separadas, la columna de foto y la conversión del antiguo enum de roles a texto validado por la aplicación. El primer intento revirtió correctamente código y accesos al detectar que el enum no admitía los roles nuevos; el segundo completó la publicación y la rectificación.

Respaldos protegidos en `/root/skyfree-perfiles-fotos-20261028/` y `/root/skyfree-perfiles-fotos-20261028-r2/`: `remote-before-source.tar.gz` y `access-before.json`. Se conserva un script `restore-access.php` para recuperar las asignaciones previas. Los respaldos no se publican en el directorio web.

Se regeneraron cachés de configuración y rutas. `/up` y `/login` respondieron 200; los bytes de JS/CSS públicos coinciden con la compilación. Se comprobaron rutas reales de Perfil, Wish List, creación/consulta por cédula de disciplinas, consulta propia de Especializado y de Degustador, y denegaciones de historial general para Líder y Presupuesto para Cajero.

Validación local: 25 pruebas del backend (157 aserciones), 17 pruebas de permisos de React, compilación y revisión estática de Mi perfil correctas. El comando `access:reset-role-bases` es una rectificación explícita: reemplaza los permisos individuales; no debe ejecutarse rutinariamente después de que se revisen manualmente las excepciones de cada usuario.
