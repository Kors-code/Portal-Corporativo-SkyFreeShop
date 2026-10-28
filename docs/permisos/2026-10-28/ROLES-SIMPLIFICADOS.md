# Roles vigentes y administración de usuarios

**Actualización publicada:** [DESPLIEGUE-PERFILES-Y-FOTOS.md](DESPLIEGUE-PERFILES-Y-FOTOS.md) registra la distribución vigente. Se añadieron Cajero, Especializado y Degustador por indicación posterior del usuario, se rectificaron las 58 cuentas y se aplicaron las migraciones en la VPS.

El catálogo activo tiene cuatro roles, definidos en `Backend/config/access.php`. `/panel/users` administra cuentas de presupuesto y ofrece **solo Seller, Líder y Administrativo**. Super Admin continúa como rol especial; no se crea ni asigna desde esa pantalla.

| Rol | Base al crear una cuenta o cambiar deliberadamente su rol |
|---|---|
| Seller | Portal, información de asesores, comisiones y perfiles/metas propios, consulta y registro de Wish List. |
| Líder | Portal, minutas de entrega, generación de disciplinas positivas, consulta de disciplinas por cédula exacta, lectura de ventas/comisiones de asesores e información de asesores. |
| Administrativo | `portal.view` y `panel.view`, únicamente. Los módulos se asignan individualmente desde Roles y permisos. |
| Super Admin | Acceso completo y administración de seguridad. |

Líder no recibe edición de categorías, reglas o presupuestos, importaciones, historial general de disciplinas, exportes disciplinarios, eliminación ni restauración de disciplinas. Los permisos de minutas mantienen el alcance actual de consulta y gestión del módulo; no se dividieron en acciones nuevas en esta entrega.

## Separación de disciplinas

- `disciplines.create`: abrir el formulario, generar y guardar la disciplina. La descarga de documentos generados se limita a los últimos 20 archivos generados en esa sesión cuando no se dispone de consulta general.
- `disciplines.lookup`: consulta de registros activos por cédula exacta. Sin cédula no devuelve registros. La descarga exige la cédula y que coincida con el registro activo y su archivo.
- `disciplines.view`: listado general, empleados y exportes, según las rutas existentes.
- `disciplines.manage`: eliminación/restauración. No forma parte de la base de Líder.

El hub y el panel de permisos muestran generación, consulta por cédula e historial como funciones distintas. Los menús de disciplinas se basan en capacidades, no en nombres de rol.

La migración `2026_10_28_000002_split_discipline_access.php` registra las dos capacidades nuevas. Conserva generación y consulta por cédula para quienes ya tenían `disciplines.view`, que antes autorizaba ambas acciones. Es repetible y no cambia roles ni usuarios. **No se ejecutó sobre la base real.** Debe desplegarse junto con el código.

## Cuentas anteriores

No se renombra masivamente `admin` a `administrativo` ni se convierten otros roles automáticamente. Se conservan las asignaciones directas y heredadas existentes para evitar perder accesos deliberados. Las bases de esta tabla no sustituyen silenciosamente los permisos de cuentas existentes.

Los roles anteriores desaparecen del catálogo de creación y de las plantillas. Las cuentas anteriores siguen visibles para sus gestores autorizados con la indicación «anterior»; se pueden editar datos conservando el rol, o elegir explícitamente uno de los tres roles vigentes. Cambiar el rol reemplaza los permisos directos por su nueva base y muestra un aviso en el formulario. Los permisos heredados de rol se mantienen visibles en el panel y deben revisarse allí si existen asignaciones personalizadas.

El formulario ahora usa tres opciones breves, descripciones separadas, columnas adaptables, desplazamiento vertical, foco de teclado y cierre con Escape. Las cuentas con solo `users.view` no ven acciones de creación, edición o eliminación.

## Permisos compartidos en las tarjetas

Las tarjetas muestran el acceso efectivo de las rutas, no exigen una combinación exacta de permisos. Un permiso compartido es normal: habilita todas las rutas que lo acepten. No se muestra «Personalizado» por tener permisos adicionales de otras vistas.

Si hay un permiso de entrada alternativo, se muestra el nivel comprobable o «Con acceso», sin conceder automáticamente acciones que falten. Sin un permiso de entrada se muestra «Sin acceso», aunque existan permisos de apoyo. Elegir un nivel conserva las entradas alternativas que utilizan otras pantallas. «Sin acceso» revoca explícitamente los permisos compartidos de entrada y por ello también afecta las otras rutas que dependan de ellos; no existe una denegación ficticia por tarjeta.

Los atajos de grupo calculan primero la unión de permisos deseados y realizan la actualización en una sola operación. Así una tarjeta posterior no revoca un permiso necesario para otra tarjeta del mismo grupo. El backend conserva sus comprobaciones por ruta y acción.
