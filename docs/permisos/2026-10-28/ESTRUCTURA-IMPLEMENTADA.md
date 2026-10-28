# Estructura implementada de roles y acceso

Fecha: 28 de octubre de 2026. Esta guía describe el código nuevo y su migración. El mapa de diagnóstico de esta carpeta conserva la situación anterior como referencia.

**Actualización:** el catálogo de roles se simplificó después de esta propuesta. La definición vigente es [ROLES-SIMPLIFICADOS.md](ROLES-SIMPLIFICADOS.md): Seller, Líder, Administrativo y Super Admin. Las descripciones de Admin Seller y Admin operativo de este documento corresponden a la propuesta anterior y ya no se ofrecen como plantillas.

## 1. Decisión de diseño

Los roles tienen **plantillas centrales de capacidades**. Las rutas comprueban la capacidad de la operación y los controladores comprueban la identidad cuando la consulta es personal. No se duplican pantallas ni controladores por cada rol.

Los periodos necesarios para cargar una función se obtienen automáticamente si el usuario posee alguna capacidad de Presupuesto de la lista explícita `access.budget_modules`. No se comparan prefijos arbitrarios ni se abre este catálogo a cualquier usuario autenticado.

La excepción deliberada es `super_admin`: tiene acceso completo, incluso a capacidades nuevas. Los demás roles conservan sus permisos directos y heredados; el nombre del rol por sí solo no concede automáticamente todas las capacidades de una plantilla nueva.

## 2. Roles y motivo

| Rol | Plantilla por defecto | Motivo |
|---|---|---|
| `seller` | Consulta propia de comisiones y perfiles/metas; información de asesores; consulta y registro de solicitudes en Wish List; acceso básico al portal. | La operación personal no necesita consulta administrativa de presupuestos ni ventas de otros asesores. |
| `adminseller` | Lectura comercial general: presupuestos, asesores, especialistas, caja, líderes, perfiles y reportes. No carga ventas, modifica presupuestos, cierra, elimina ni administra cuentas/accesos por defecto. | Se define como supervisión comercial, con un punto de partida de lectura. El alcance es general: no se inventó una asociación a tiendas o equipos que todavía no está definida. |
| `admin` | Gestión operativa comercial, inventario, bancos, pasajeros, talento humano, minutas, Wish List y tableros; lectura de usuarios. Incluye las operaciones de presupuesto de editar, eliminar y cerrar. No incluye administración de accesos ni gestión de cuentas por defecto. | Permite operar las áreas sin convertir al administrador operativo en administrador de seguridad. |
| `super_admin` | Todas las capacidades y administración de accesos/cuentas. | Da un significado real y consistente al acceso completo del sistema. |

Se mantienen las plantillas existentes de `especializado`, `cashier`, `adminpresupuesto`, `administrativo`, `lider` y `contabilidad`. La de `adminpresupuesto` sigue siendo lectura comercial. La de especialista utiliza su consulta propia. La de cajero utiliza la consulta actual de premios; no se presenta como un nuevo reporte estrictamente personal, porque el reporte vigente tiene su propio alcance compartido.

Las plantillas se definen una sola vez en `Backend/config/access.php`. Las usa `RolePermissionPresetService` al crear o cambiar deliberadamente el rol de una cuenta, y el panel las carga mediante `GET /api/v1/permissions/profiles`.

Aplicar una plantilla desde el panel reemplaza los permisos directos seleccionados, pero no cambia el nombre del rol. Los permisos heredados del rol continúan activos y se muestran como tales. La plantilla completa de Super Admin solo se ofrece a cuentas que ya tienen ese rol.

No se reasigna a usuarios existentes al nuevo rol `adminseller`, ni se amplían automáticamente los permisos de los usuarios actuales llamados `admin`. El nuevo rol queda disponible para asignación explícita por Super Admin.

## 3. Familias de rutas de Presupuesto

La definición central está en `Backend/routes/budget.php`, incluida bajo autenticación en `/api/v1`.

| Familia | Ejemplos | Qué autoriza |
|---|---|---|
| `/api/v1/budget/context/*` | `budgets`, `active`, `targets` | Datos de apoyo mínimos para las funciones de Presupuesto. |
| `/api/v1/budget/me/*` | `commissions`, `commissions/export`, `profiles`, `specialist-sales`, `specialist-detail` | Resultados de la identidad autenticada. |
| `/api/v1/budget/supervision/*` | `advisors`, detalle/exportación por asesor, `cashiers`, `leaders` | Consultas generales autorizadas por la capacidad comercial correspondiente. |
| `/api/v1/budget/administration/*` | Listar, crear, modificar, eliminar y cerrar `budgets` | Administración de presupuestos con acciones diferenciadas. |

Se conservan las rutas antiguas necesarias como aliases de compatibilidad, con los controles nuevos equivalentes cuando corresponden. En particular, `/api/v1/budgets` y `/budgets/active` ahora exigen consulta administrativa: ya no son los selectores usados por los asesores.

Las otras operaciones comerciales de categorías, perfiles, turnos y recálculos mantienen sus rutas actuales y capacidades existentes. Los grupos nuevos organizan los flujos principales de contexto, consulta propia, supervisión y administración de presupuestos sin cambiar de una vez todos los contratos de la aplicación.

## 4. Tres respuestas distintas para tres necesidades

| Recurso | Campos/alcance | Quién puede usarlo |
|---|---|---|
| `context/budgets` | Solo `id`, `name`, `start_date`, `end_date`, `is_closed`. Son etiquetas de periodos generales; no metas, premios, ventas ni datos de personas. | Alguna función de Presupuesto expresamente habilitada. |
| `context/active` | El periodo activo con esos mismos campos; respuesta vacía segura cuando no existe. | La misma regla de acceso al módulo. |
| `context/targets` | Campos del periodo y `target_amount`, sin el modelo administrativo completo. | Capacidades de consulta/configuración de presupuestos, asesores, comisiones o líderes. No basta una capacidad personal. |
| `administration/budgets` | Listado administrativo completo. | `budget.admin.view`. |

Por tanto, el asesor puede elegir periodos sin recibir las metas generales. Las pantallas de supervisión y configuración que sí usan metas cargan la respuesta de apoyo autorizada para ellas.

No se implementó un filtro de periodos por tienda/equipo: el catálogo mínimo contiene los periodos generales, y el alcance personal se aplica a los resultados de las consultas. La consulta de perfiles propios ya devuelve sus periodos relacionados.

## 5. Acciones de Presupuestos separadas

| Capacidad | Acción |
|---|---|
| `budget.admin.view` | Consultar el listado administrativo. |
| `budget.edit` | Crear y modificar presupuestos. |
| `budget.delete` | Eliminar presupuestos. |
| `budget.close` | Cerrar presupuestos. |

En la tarjeta Presupuestos:

- **Mirar:** consulta administrativa.
- **Editar:** consulta, creación y modificación. No incluye eliminar ni cerrar.
- **Acceso completo:** las cuatro capacidades.

Los botones de crear, editar, eliminar y cerrar utilizan las mismas capacidades que sus rutas. Los permisos antiguos `budget.view` y `budget.manage` quedan identificados como históricos en el detalle técnico; no se usan para autorizar las rutas nuevas ni se añaden para habilitar una consulta personal.

Los permisos amplios de otros recursos, como configuración de comisiones o alertas de inventario, conservan por ahora su alcance agrupado. La interfaz continúa ofreciendo Acceso completo donde no existe todavía una edición separada y comprobable. Esta entrega no afirma haber dividido todas las acciones de los 52 permisos del diagnóstico.

## 6. Consultas propias sin permisos administrativos

- Mis comisiones utiliza su capacidad personal y el catálogo mínimo de periodos.
- Mis perfiles/metas usa el endpoint personal de perfiles y su identidad por `seller_code`.
- El especialista carga sus ventas mediante `budget/me/specialist-sales`. El servidor obtiene la persona a partir de la cuenta autenticada y verifica su asignación al presupuesto.
- El detalle del especialista usa `budget/me/specialist-detail`, que resuelve la misma identidad. Ya no necesita conceder `budget.commissions.view` para acceder al detalle propio.
- Un `user_id` o una línea de negocio enviados por el cliente no cambian la identidad ni la asignación usadas por el endpoint personal de especialistas.

Los endpoints móviles de periodos usan el mismo catálogo mínimo y la misma comprobación de acceso al módulo. Las consultas móviles de comisiones propias exigen la misma capacidad personal que la web.

## 7. Separación entre áreas y operaciones

### Bancos e importaciones comerciales

Las rutas bancarias, sus entradas del menú y los controles de React utilizan únicamente las capacidades `accounting.bank-imports.*` correspondientes. Se retiran las alternativas `imports.create` y `imports.manage`.

Cargar o administrar lotes de ventas/turnos ya no concede acceso bancario. Una cuenta que dependía de ese acceso implícito necesita una asignación bancaria explícita, por ejemplo la plantilla de Contabilidad. No se conceden permisos bancarios automáticamente a todos los antiguos importadores.

El POST de conversión Davibank exige también `accounting.bank-imports.create`, igual que la entrada a esa función. Los botones de eliminación y exportación bancaria respetan sus capacidades específicas.

### Wish List

- `wishlist.view`: consultas.
- `wishlist.create`: registrar solicitudes/selecciones.
- `wishlist.edit`: modificar solicitudes existentes.
- `wishlist.manage`: entrada a la administración de Wish List, acompañada de las capacidades de acción pertinentes.

La tarjeta Wish List configura consulta y registro; la gestión de solicitudes existentes está en Admin Wish List. Las rutas de escritura ya no aceptan solamente `wishlist.view`.

### Presupuestos de asesores

Las rutas de `advisor-budgets` que antes tenían solo autenticación ahora exigen `budget.advisors.view` o `budget.advisors.manage`, según sea consulta o modificación.

### Tableros

La entrada a Visualizaciones se decide por `visualizations.view`; se elimina la lista de roles duplicada en React y el menú. Así, una capacidad explícitamente asignada tiene el mismo significado para la navegación y las consultas. Las acciones de envío de WhatsApp que ya exigían Super Admin conservan esa restricción especial.

## 8. Gestión de cuentas y roles

- El gestor delegado de cuentas mantiene su catálogo limitado de roles.
- Solo Super Admin puede asignar `adminseller`, `admin` y los perfiles administrativos adicionales desde el gestor.
- El gestor delegado tampoco puede modificar una cuenta administrativa enviando directamente su identificador.
- Los formularios antiguos capaces de asignar Super Admin quedan reservados a Super Admin. No pueden usarse para eludir las restricciones del gestor nuevo.
- La creación/cambio de rol tanto por el gestor como por los formularios antiguos utiliza el servicio central de plantillas.

## 9. Migración incluida

Archivo: `Backend/database/migrations/2026_10_28_000001_restructure_budget_access.php`.

La migración crea `budget.edit`, `budget.delete`, `budget.close`, `wishlist.create` y `wishlist.edit`, y conserva las asignaciones anteriores de acciones de esta manera:

| Asignación antigua | Asignaciones nuevas conservadas |
|---|---|
| `budget.manage` | `budget.edit`, `budget.delete`, `budget.close`. No añade lectura administrativa si no existía. |
| `wishlist.view` | `wishlist.create`, `wishlist.edit`, porque las rutas antiguas de escritura usaban ese permiso. |
| Solo `wishlist.manage`, sin `wishlist.view` | No añade escritura, porque antes esa entrada de menú por sí sola tampoco la autorizaba. |

Se aplica tanto a permisos directos como a relaciones de rol. Repetir la migración no duplica relaciones. Los registros históricos se conservan para auditoría y rollback. El nuevo rol `adminseller` se crea sin usuarios ni permisos de rol heredados asignados automáticamente.

**La migración no se ejecutó sobre la base de datos real durante este trabajo.** Se probó sobre bases SQLite efímeras. Para activar la entrega hay que desplegar el backend, aplicar esta migración y servir los assets React de la misma versión. Si hay cachés de configuración/rutas, hay que regenerarlos o limpiarlos durante el despliegue.

Los cambios de perfil de cuentas existentes y la aplicación de nuevas plantillas son decisiones explícitas, no una actualización masiva automática.

## 10. Validación

La consulta de líderes usa `GET /budget/supervision/leaders/summary` con los líderes, ausencias y porcentajes guardados. Los parámetros de simulación enviados por un lector se ignoran; la simulación administrativa sigue separada. La interfaz bloquea las acciones de configuración de líderes, premios de caja y turnos de asesores cuando solo existe lectura.

Pruebas automáticas específicas cubren:

- Acceso a contexto con una función de Presupuesto y denegación a cuentas ajenas o nombres con prefijos parecidos.
- Ausencia de metas, premios y turnos en el catálogo mínimo.
- Metas de apoyo solo para supervisión/configuración autorizada.
- Consulta administrativa denegada a un asesor sin esa capacidad.
- Separación entre editar, eliminar y cerrar, también en los aliases antiguos.
- Identidad propia del especialista y rechazo de presupuestos sin asignación.
- Mismas capacidades de consulta personal en web y móvil.
- Denegación de escritura con solo lectura de Wish List.
- Denegación de operaciones bancarias con permisos de importaciones comerciales.
- Super Admin con acceso completo; gestores de cuentas sin elevación por rutas nuevas o antiguas.
- Plantillas con coincidencia exacta y creación de Admin Seller con capacidades de lectura.
- Migración repetible, conservación de acciones y ausencia de ampliaciones por entradas de menú históricas.

Las restricciones adicionales por persona de los reportes existentes se mantienen. El alcance comercial de Admin Seller es general y de lectura; no se presenta como acceso limitado a una tienda.

## Archivos centrales

- `Backend/config/access.php`: definición de perfiles y capacidades de entrada a Presupuesto.
- `Backend/routes/budget.php`: familias nuevas de rutas.
- `Backend/app/Http/Middleware/BudgetModuleAccess.php`: comprobación del acceso a datos de apoyo.
- `Backend/app/Http/Controllers/Api/BudgetContextController.php`: respuestas de contexto con campos limitados.
- `Backend/app/Http/Controllers/Api/MyBudgetController.php`: identidad de las consultas personales de especialista.
- `Backend/app/Services/RolePermissionPresetService.php`: aplicación de perfiles sin coincidencias parciales accidentales.
- `Front-React/src/modules/users/permissionViews.ts`: niveles y acciones de las tarjetas.
- `Backend/tests/Feature/BudgetAccessStructureTest.php`: pruebas de fronteras de acceso y migración.
- `Front-React/tests/permissionViews.test.mjs`: pruebas de niveles y dependencias de interfaz.
