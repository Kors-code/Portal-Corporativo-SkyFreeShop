# Mapa de permisos del aplicativo

Fecha de revisión: 28 de octubre de 2026. Estado: diagnóstico y propuesta para decidir; no implementa cambios.

## 1. Alcance y resultado

Se revisaron las rutas registradas por Laravel, sus middleware, los controladores relevantes, las vistas personales de React, la navbar, las plantillas de roles, las migraciones de permisos y el administrador de permisos actual.

- **377 rutas registradas**, excluyendo rutas de proveedores externos.
- **52 nombres diferentes de permisos exigidos por middleware de rutas**.
- **1 permiso adicional localizado en configuración/migraciones sin exigencia de ruta encontrada:** `accounting.view`.
- **3 nombres históricos que una migración elimina:** `inventarios.alertas_cobertura`, `inventory-alerts.view` e `inventory-alerts.manage`.
- No se consultó el catálogo ni las asignaciones de la base de datos de producción. Puede haber registros antiguos o permisos creados manualmente que no aparezcan en el código.
- Una ruta registrada no equivale a una pantalla. Un mismo permiso puede proteger varias rutas; una misma ruta puede aceptar permisos alternativos y además exigir autenticación o un rol.

Para revisar y decidir: [matriz por vista](MATRIZ-VISTAS.md) y [anexo legible de rutas por permiso](ANEXO-RUTAS.md).

Evidencia completa: [rutas registradas](rutas-registradas.json), [rutas por permiso](rutas-por-permiso.json) y [referencias en el código](referencias-permisos.json). Los conteos por permiso de `rutas-por-permiso.json` corresponden a rutas efectivas registradas, no al número de veces que aparece un texto.

## 2. El problema principal

Actualmente se mezclan cuatro conceptos:

| Concepto | Ejemplo actual | Problema |
|---|---|---|
| Entrada a una pantalla | `budget.admin.view` | Permite abrir Presupuestos, pero no sustituye el permiso de obtener sus datos. |
| Datos de apoyo para otras pantallas | `budget.view` | Un asesor lo necesita para el selector de periodos; la API devuelve el listado general de presupuestos. |
| Acción de negocio | `budget.manage` | Crear, modificar, eliminar y cerrar están juntos. |
| Alcance de información | Mis comisiones / las de cualquier asesor | A veces lo define un permiso, otras un rol o una comprobación del controlador. |

Por eso ordenar las tarjetas mejora la navegación, pero **no alcanza para volver independientes los accesos**. La interfaz no puede convertir un permiso compartido en permisos distintos.

## 3. Inventario actual de los 52 permisos de rutas

La columna de acciones describe las rutas actuales. No presupone que el sufijo `.view` signifique exclusivamente lectura. Las restricciones por rol y por persona se detallan después.

### Acceso general — 2

| Permiso | Qué habilita actualmente | Decisión pendiente |
|---|---|---|
| `portal.view` | Entradas generales como welcome y redirecciones a presupuesto/contabilidad. | Determinar si es acceso básico al iniciar sesión en vez de una selección por usuario. |
| `panel.view` | Entrada al panel, ruta general de React, dashboard y otras rutas auxiliares. | Separar la entrada al contenedor del permiso de cada función. No usarlo como sustituto del control de la vista. |

### Presupuesto, desempeño y Mi espacio — 18

| Permiso | Qué habilita actualmente | Mezcla o dependencia que debemos resolver |
|---|---|---|
| `budget.admin.view` | Abrir la pantalla Presupuestos. | Para cargar datos también se necesita `budget.view`; no permite administrar por sí solo. |
| `budget.view` | `GET /api/v1/budgets` y `/budgets/active`. Listado general y datos del presupuesto activo. | Lo consumen tanto administradores como consultas personales. Falta una consulta mínima de periodos para el contexto personal. |
| `budget.manage` | Crear, modificar, eliminar y cerrar presupuestos. | Separar edición, eliminación y cierre. |
| `budget.commissions.view` | Desempeño general, detalles de vendedores, exportes, consultas de perfiles y otros datos de comisiones. | Es amplio para usarlo como requisito de una pantalla personal. Incluye exportes y acceso a varias vistas. |
| `budget.commissions.manage` | Categorías, perfiles, asignación de turnos, comisiones, recálculos, generación, finalización y rectificación de roles de ventas. | Es uno de los permisos más amplios. Separar reglas, categorías, turnos, cálculo, finalización y eliminación. |
| `budget.advisors.view` | Asesores del presupuesto, roles, reparto y metas por categoría. | Mezcla catálogos de apoyo con consulta de la configuración. |
| `budget.advisors.manage` | Guardar reparto y crear/modificar/eliminar metas por categoría del asesor. | Separar modificación y eliminación; definir alcance por tienda/equipo si se necesita. |
| `budget.specialists.view` | Listar especialistas y consultar ventas activas de especialistas; abrir su vista adicional. | La consulta personal depende de un permiso que también sirve para consulta administrativa. |
| `budget.specialists.manage` | Asignar o actualizar especialistas mediante la ruta de asignación. | Distinguir asignar especialistas de modificar reglas o metas. |
| `budget.cashier.view` | Premios de caja, reportes, exportes y categorías de cajeros. | La consulta de un cajero y la de administración comparten permiso; hay comprobaciones adicionales de identidad en detalles. |
| `budget.cashier.manage` | Modificar premios y porcentajes de caja; también participa en permitir detalles de otros cajeros. | Separar configurar premios de consultar información de otras personas. |
| `budget.leader.view` | Consulta de líderes, configuración y resumen de comisiones. | Distinguir consulta personal, de equipo o general si el negocio lo requiere. |
| `budget.leader.manage` | Crear, modificar, eliminar y calcular comisiones de líderes; administrar su configuración. | Separar edición, eliminación y cálculo. |
| `commission_profiles.view` | Consultar perfiles, opciones, resúmenes, comisionables y exportes. | Comparte varias rutas como alternativa a `budget.commissions.view`; exportar no está separado. |
| `commission_profiles.manage` | Crear, modificar, eliminar y cambiar el estado de perfiles. | Las mismas rutas aceptan también `budget.commissions.manage`. Separar edición, eliminación y activar/desactivar. |
| `commission_profiles.my.view` | Consulta de perfiles, presupuestos relacionados y resultados propios mediante `/commission-profiles/my`. | Es un ejemplo útil: devuelve sus propios periodos y datos sin depender del listado general de presupuestos. |
| `commissions.user.view` | Pantalla Mis comisiones, API de comisiones propias y exportación propia. | React carga aparte `/budgets`, por lo que además necesita `budget.view`. La identidad se resuelve con `seller_code`. |
| `commissions.asesorSpecialist.view` | Pantalla personal de especialista y comprobación de si el usuario es especialista. | Para completar la pantalla carga `/budgets` y `/advisors/active-sales`, que exigen otros permisos. El detalle adicional por vendedor usa otra autorización. |

### Carga de ventas y turnos — 2

| Permiso | Qué habilita actualmente | Decisión pendiente |
|---|---|---|
| `imports.create` | Cargar ventas/turnos, consultar sus lotes y otros apoyos. También se acepta en rutas bancarias como alternativa a permisos contables. | Separar ventas, turnos y bancos. No debería ser necesario conceder carga para consultar un historial. |
| `imports.manage` | Consultar detalles de lotes, eliminar lotes de ventas/turnos y, como alternativa, exportar/eliminar registros bancarios. | Separar consulta, eliminación y dominio funcional. |

### Inventario — 3

| Permiso | Qué habilita actualmente | Decisión pendiente |
|---|---|---|
| `inventarios.cobertura` | Consulta, filtros y exportación de cobertura/inventario. | Decidir si exportar debe ser independiente. |
| `inventarios.alertas` | Consultar, crear, modificar, eliminar, añadir/quitar productos, probar y enviar alertas. | Separar lectura, edición, eliminación y envío. |
| `inventarios.importes` | Consultar, cargar y eliminar importes de inventario; cargar/administrar catálogo. | Separar importaciones de movimientos, catálogo, consulta y eliminación. |

### Analítica e información — 7

| Permiso | Qué habilita actualmente | Decisión pendiente |
|---|---|---|
| `visualizations.view` | Hub y tableros de caja, tiendas, asesores, categorías e inventario. También rutas de envío/cola de WhatsApp, con rol adicional Super Admin. | Separar cada tablero si se quieren accesos independientes; separar consultar de enviar comunicaciones. |
| `advisor-info.view` | Proveedores, biblioteca, archivos y contenidos informativos. | Mantener como consulta si se conserva ese alcance. |
| `passenger-intelligence.view` | Consultas de pasajeros, lotes, perfiles, pronósticos, señales y auditorías de fuentes. | Definir si todas estas consultas deben ir juntas. |
| `passenger-intelligence.import` | Importar archivos, fuentes de OneDrive y microdatos. | Mantener importación separada de consulta; decidir si se divide por fuente. |
| `passenger-intelligence.manage` | Gestionar perfiles, sincronizar fuentes, recargar y recalcular; también acepta generación de pronósticos y sincronización de señales. | Separar configuración, recálculo y sincronización si tienen responsables distintos. |
| `passenger-intelligence.forecast` | Generar pronósticos, como alternativa a `passenger-intelligence.manage`. | Definir quién puede generar sin administrar el resto. |
| `passenger-intelligence.signals.manage` | Sincronizar señales externas, como alternativa a `passenger-intelligence.manage`. | Definir quién puede sincronizar sin administrar el resto. |

### Finanzas y bancos — 4

| Permiso | Qué habilita actualmente | Decisión pendiente |
|---|---|---|
| `accounting.bank-imports.view` | Historial, movimientos y detalle de lotes bancarios. | Retirar los permisos de importaciones comerciales usados como alternativa si se quieren áreas independientes. |
| `accounting.bank-imports.create` | Importar bancos y abrir Convertir extractos. | El POST de conversión Davibank tiene actualmente autenticación, sin este permiso en su middleware. Alinear entrada y acción. |
| `accounting.bank-imports.export` | Exportar movimientos y archivos de lotes. | Mantener separado de lectura; revisar la alternativa `imports.manage`. |
| `accounting.bank-imports.manage` | Eliminación individual o masiva de lotes bancarios. | Nombrarlo como eliminación o descomponerlo si se añaden otras acciones. |

### Talento humano — 9

| Permiso | Qué habilita actualmente | Decisión pendiente |
|---|---|---|
| `candidates.view` | Consulta de candidatos, CV, postulaciones y provenientes de correo. | Definir alcance por proceso/sede si es necesario. |
| `candidates.manage` | Crear/editar postulaciones y gestionar estados, aprobación, rechazo, correos y reasignaciones. | Separar edición de decisiones del proceso y comunicaciones cuando corresponda. |
| `candidates.export` | Exportar candidatos. | Ya está separado; conservar esa claridad. |
| `vacancies.view` | Entrada y consulta de vacantes. | Distinguir portal público de administración interna. |
| `vacancies.manage` | Crear, modificar y habilitar vacantes; formularios administrativos. | Separar edición y publicación/activación si se requieren responsables distintos. |
| `disciplines.view` | Formularios, listados, empleados, exportes, PDFs y generación de PDF. | No equivale solamente a abrir un listado. Decidir si exportar/generar documentos va aparte. |
| `disciplines.manage` | Guardar registros y operaciones de eliminar/restaurar. | Separar creación/modificación de eliminación/restauración. |
| `entregas.view` | Consultar actas, empleados, firmas, categorías, líderes, dashboards, PDFs y exportes. | Separar catálogos, documentos y alcance de actas; existen restricciones adicionales dentro del controlador. |
| `entregas.manage` | Crear/actualizar actas, recepción, firmas, entregas, novedades y firma de empleado. | Separar crear/editar, enviar, recibir y firmar según el flujo de trabajo. |

### Wish List — 2

| Permiso | Qué habilita actualmente | Decisión pendiente |
|---|---|---|
| `wishlist.view` | Consultar catálogo, solicitudes, estadísticas y selecciones; **también crear solicitudes, registrar selecciones y actualizar solicitudes**. | La etiqueta Mirar del administrador actual no refleja que las rutas permiten escribir. Separar lectura, reporte/creación y gestión. |
| `wishlist.manage` | Abrir Admin Wish List. | No protege las operaciones de escritura de Wish List de manera independiente: varias siguen bajo `wishlist.view`. |

### Administración y reportes — 5

| Permiso | Qué habilita actualmente | Decisión pendiente |
|---|---|---|
| `users.view` | Listados, consulta de usuarios, fotos y exportación. | Separar exportación si se desea; mantener el alcance de los listados explícito. |
| `users.manage` | Crear, editar, eliminar, asignar rol, reenviar verificación, 2FA y determinados listados. | Separar edición básica, eliminación, roles y operaciones de seguridad de cuentas. |
| `permissions.view` | Consultar catálogo, roles y permisos por usuario. Algunas consultas también exigen Super Admin desde el controlador. | Definir quién puede auditar sin poder modificar accesos. |
| `permissions.manage` | Asignar permisos a roles y usuarios; además se exige Super Admin desde el controlador. | Separar roles de usuarios si habrá administradores delegados. |
| `reports.view` | Ventas por usuario, lista de vendedores con ventas y reparto de asesores. | Evitar que un nombre genérico oculte el alcance comercial; decidir a qué grupo de la navbar pertenece. |

## 4. Lo que necesitan hoy las consultas personales

Estas son dependencias observadas en las llamadas de las pantallas, no una propuesta de conceder permisos amplios.

| Pantalla | Permiso principal | Otros accesos usados hoy | Dato de negocio necesario |
|---|---|---|---|
| Mis comisiones | `commissions.user.view` | `budget.view` para el selector; el mismo permiso personal permite exportación propia. | `seller_code` válido y vendedor relacionado en la base de comisiones. |
| Mis comisiones de especialista | `commissions.asesorSpecialist.view` | `budget.view` y `budget.specialists.view`; llamada adicional a detalle de vendedor que exige `budget.commissions.view` en la ruta y puede fallar con fallback. | `seller_code`, persona de comisiones y asignación de especialista. |
| Mis metas | `commission_profiles.my.view` | La API personal ya devuelve sus periodos relacionados. La entrada directa a la ruta React puede pasar por el comodín protegido con `panel.view`. | `seller_code` y asignación al perfil o resultados históricos. |
| Premios de cajero | `budget.cashier.view` | `budget.view`; el mismo permiso de caja sirve para consulta y exportación. Los detalles de otra persona tienen una comprobación adicional. | Vinculación del usuario al cajero cuando corresponda. |

### Caso del asesor

```text
HOY
Mis comisiones
 ├─ permiso personal: commissions.user.view
 ├─ listado de periodos: budget.view
 │   └─ devuelve todos los presupuestos del listado, no solo opciones mínimas
 └─ identidad del vendedor: seller_code

PROPUESTA PARA DECIDIR
Mis comisiones
 ├─ una capacidad personal
 ├─ el servidor determina la persona autenticada
 ├─ devuelve sus resultados y periodos permitidos
 └─ no requiere acceso a la administración general de presupuestos
```

El patrón de `/commission-profiles/my` ya demuestra que es posible devolver los periodos asociados junto con los datos personales. No es necesario dar acceso a la pantalla de administración para resolver un selector.

Para especialistas, no conviene solucionar el detalle opcional concediendo `budget.commissions.view`: ese permiso habilita consulta de otros asesores. La alternativa a evaluar es un detalle propio que compruebe identidad y alcance en el servidor.

## 5. Permisos compartidos y comprobaciones adicionales

| Relación | Efecto actual |
|---|---|
| `budget.commissions.manage` y `commission_profiles.manage` | Se aceptan como alternativas en creación, modificación, eliminación y cambio de estado de perfiles. El primero permite además muchas otras operaciones. |
| `budget.commissions.view` y `commission_profiles.view` | Se aceptan como alternativas en varias consultas y exportaciones de perfiles/comisionables. |
| `imports.create` y permisos bancarios | Cargar ventas/turnos puede habilitar también consulta o carga bancaria por condiciones alternativas. |
| `imports.manage` y permisos bancarios | Administrar importaciones comerciales puede permitir exportar y eliminar lotes bancarios. |
| `inventarios.importes` | Catálogo y carga de inventario comparten acceso. |
| `visualizations.view` | Los tableros comparten permiso; React limita además Visualizaciones a `super_admin` y `lider`. Las rutas de envío de WhatsApp exigen Super Admin. |
| `entregas.view` / `entregas.manage` | Varias pantallas y etapas de actas comparten los mismos permisos; hay filtros de acceso dentro del controlador. |
| Accesos propios / administración | Los controladores de detalle de vendedor y cajero comprueban identidad por `seller_code`, roles y permisos amplios. Tener la ruta habilitada no resume toda la decisión. |

El middleware `CheckPermission` interpreta los nombres separados por coma como **O**: basta cualquiera de ellos. Una restricción de rol aplicada como otro middleware es un requisito adicional, no una alternativa.

## 6. Canales y acciones fuera del mismo esquema

No basta revisar los menús. Estos caminos también deben entrar en el diseño:

| Ruta/canal | Control observado | Decisión pendiente |
|---|---|---|
| `GET` y `POST /api/v1/advisor-budgets` | Autenticación web; sin permiso específico en el middleware. El controlador leído valida/consulta/guarda por presupuesto y rol, sin comprobar un permiso propio. | Asignar capacidad de consulta/edición y alcance consistentes con presupuesto de asesores. |
| `POST /api/v1/davibank/convert` | Autenticación y límite de peticiones; sin permiso bancario en el middleware ni comprobación equivalente en el controlador leído. | Alinear con el permiso elegido para abrir Convertir extractos. |
| `/api/v1/mobile/budgets`, `/mobile/budgets/active` | Autenticación Sanctum; usan el mismo controlador general de presupuestos sin `budget.view` en middleware. | Decidir el mismo alcance de datos para web y móvil. |
| `/api/v1/mobile/commissions/my` y su exportación | Autenticación Sanctum e identidad del vendedor en el controlador; sin `commissions.user.view` en middleware. | Decidir si la capacidad personal debe exigirse también en móvil. |
| Importaciones automáticas de inventario/catálogo | Token de automatización y límite de peticiones. | Mantener capacidades de servicio separadas de las asignaciones humanas; documentar su alcance. |

Esto describe controles observados, no afirma que toda ruta sin `CheckPermission` sea pública. Autenticación, tokens, roles y comprobaciones de negocio son controles diferentes.

## 7. Catálogo adicional, históricos y falsas coincidencias

| Nombre | Estado observado |
|---|---|
| `accounting.view` | Se crea en migración y aparece en una plantilla del administrador. No se encontró exigido en las rutas registradas ni en las comprobaciones revisadas. Confirmar si se conserva como acceso general o se retira. |
| `inventarios.alertas_cobertura` | Histórico: la migración de sincronización de inventario elimina el permiso y sus relaciones. |
| `inventory-alerts.view` | Histórico eliminado por la misma migración. |
| `inventory-alerts.manage` | Histórico eliminado por la misma migración. |

No se contaron como permisos los nombres de rutas/vistas `users.edit`, `users.export`, `candidatos.export`, `vacante.create`, etc., ni nombres de campos o etiquetas de auditoría como `commissions.rectify_sales_roles`. Que un texto tenga un punto no lo convierte en permiso.

## 8. Asignación e interpretación actuales

- El backend acepta permisos directos del usuario **o** permisos heredados de su rol (`User::hasPermission`).
- El frontend usa los permisos incluidos en la página; ocultar un enlace no sustituye la comprobación del servidor.
- Las plantillas son selecciones iniciales: no son una definición completa de quién puede hacer qué. El backend y el panel conservan listas separadas y no idénticas.
- La plantilla backend del asesor (`seller`) incluye `portal.view`, `panel.view`, `budget.view`, `commissions.user.view`, `commission_profiles.my.view`, `wishlist.view` y `advisor-info.view`.
- La del especialista añade consulta de especialistas junto con su consulta personal; la del cajero incluye lectura de presupuestos/caja y también `candidates.view`. Hay que confirmar si ese último acceso sigue siendo intencional.
- El servicio backend de plantillas también compara prefijos/subcadenas sin comodín explícito. No es lo mismo que una comparación exacta del nombre. Debe definirse una única política de coincidencia antes de migrar.
- El administrador actual usa paquetes de permisos y una tabla de dependencias de interfaz. **Esa tabla no crea una regla de autorización en Laravel**: una llamada directa sigue dependiendo de los middleware y del controlador.
- “Personalizado” significa que la combinación vigente no coincide con un paquete de interfaz; puede deberse a permisos históricos, requisitos faltantes o permisos compartidos. No es una categoría propia del negocio.

## 9. Organización propuesta para decidir

Mantener la navbar como mapa visual, pero definir debajo tres dimensiones explícitas:

| Dimensión | Pregunta | Opciones de ejemplo |
|---|---|---|
| Recurso/vista | ¿Sobre qué trabaja? | Presupuestos, comisiones propias, reglas, carga de ventas, catálogo. |
| Acción | ¿Qué puede hacer? | Consultar, crear, modificar, eliminar, cerrar, exportar, importar, calcular, enviar o aprobar. Solo las que existan en el recurso. |
| Alcance | ¿Sobre qué información? | Propia, equipo/tienda, todas. Cada recurso necesita definir los alcances que realmente admite. |

Los datos de apoyo tienen una política aparte: el servidor devuelve lo mínimo que necesita la capacidad habilitada. No obligar al administrador a marcar manualmente permisos de “listas”, “periodos” o “categorías” para que una consulta personal funcione.

La interfaz podría seguir mostrando:

- **Mirar:** acciones de consulta del recurso, con el alcance elegido.
- **Editar:** consultar + crear/modificar; excluye eliminación y cierre.
- **Acceso completo:** las acciones explícitas aprobadas para ese recurso y alcance.

Exportar, cerrar, enviar comunicaciones o gestionar accesos no deben incluirse por accidente. Hay que decidir explícitamente si forman parte de Acceso completo o si se muestran como opciones independientes. El nivel completo de una vista no debe convertirse en acceso general a otros módulos.

### Capas propuestas

```text
ACCESO BÁSICO
  Iniciar sesión y abrir el contenedor del aplicativo

CONSULTAS PERSONALES
  Mis comisiones / Mis comisiones de especialista / Mis metas / Mis premios
  Cada una devuelve sus datos y los periodos necesarios

OPERACIÓN POR ÁREA
  Las vistas de la navbar, con acciones y alcance definidos

ADMINISTRACIÓN
  Configuración, roles, asignación de accesos y seguridad de cuentas

AUTOMATIZACIONES
  Identidades y capacidades de servicio separadas de los usuarios
```

## 10. Decisiones para la siguiente reunión

| Prioridad | Decisión | Propuesta inicial, todavía no aplicada |
|---|---|---|
| 1 | ¿Qué ve un asesor sobre presupuestos? | Solo los periodos y datos que necesita para sus consultas, sin el listado/modelo completo de administración. |
| 2 | ¿Se conserva `budget.view` para administración o se reemplaza? | Separar consulta administrativa de los datos personales; no resolverlo únicamente cambiando el nombre. |
| 3 | ¿Qué incluye Editar frente a Acceso completo? | Editar: crear/modificar. Elegir expresamente qué acciones adicionales incluye Completo por recurso. |
| 4 | ¿Qué información ve cada persona? | Definir propio/equipo/tienda/general antes de crear permisos nuevos. No todos los módulos requieren todos los alcances. |
| 5 | ¿Cuáles permisos amplios se dividen primero? | `budget.manage`, `budget.commissions.manage`, `wishlist.view`, `inventarios.alertas`, `inventarios.importes`, importaciones/bancos y `users.manage`. |
| 6 | ¿Qué papel conserva el rol? | Plantillas coherentes y restricciones especiales explícitas; evitar reglas distintas repartidas entre navbar, React y Laravel. |
| 7 | ¿Web y móvil deben comportarse igual? | Misma capacidad y alcance para la misma operación, aunque cambie la forma de autenticarse. |
| 8 | ¿Cómo migrar los accesos actuales? | Construir una tabla antiguo → nuevo y revisar excepciones. No ampliar accesos ni retirar funciones silenciosamente. |

## 11. Siguiente entregable recomendado

Una matriz de decisión por vista con estas columnas:

`Grupo navbar | Vista | Acción | Alcance | Datos mínimos de apoyo | Perfil habitual | Permiso actual | Permiso/capacidad propuesta | Decisión`

Empezar por Mis comisiones y Presupuestos permite resolver el problema del asesor y fijar el patrón para el resto. Después mapear el resto de vistas usando este inventario, sin inventar tres niveles iguales cuando las acciones reales son diferentes.

## Fuentes principales del repositorio

- `Backend/routes/web.php` y `Backend/routes/api.php`: rutas, alternativas y restricciones.
- `Backend/app/Http/Middleware/CheckPermission.php`: interpretación O de los permisos alternativos.
- `Backend/app/Models/User.php`: permisos directos e heredados.
- `Backend/app/Services/RolePermissionPresetService.php`: plantillas backend y coincidencia por patrones.
- `Backend/app/Http/Controllers/Api/BudgetController.php`: alcance actual del listado de presupuestos.
- `Backend/app/Http/Controllers/Api/CommissionReportController.php`: identidad del vendedor y comprobación de detalles.
- `Backend/app/Http/Controllers/Api/AdvisorController.php`: comprobación personal y consultas de especialistas.
- `Backend/app/Http/Controllers/Api/CommissionProfileController.php`: endpoint personal que devuelve periodos relacionados.
- `Backend/app/Http/Controllers/Api/ReportController.php`: premios y acceso a categorías de cajeros.
- `Backend/app/Http/Controllers/Api/AdvisorBudgetController.php`: consulta/edición de presupuestos de asesores.
- `Backend/app/Http/Controllers/Api/WishItemController.php`: operaciones de Wish List.
- `Backend/app/Http/Controllers/PublicDavibankConverterController.php`: conversión de extractos.
- `Front-React/src/modules/portal/portalModules.ts` y `moduleNav.ts`: agrupaciones y nombres de vistas.
- `Front-React/src/modules/users/permissionViews.ts`: paquetes y dependencias actuales del panel, no reglas del servidor.
- `Front-React/src/modules/commissions/pages/CommisionsUser.tsx`, `SpecialistCommissionsPanel.tsx`, `MyProfileCommissionsPage.tsx` y `CommisionCashierUsers.tsx`: llamadas de datos de las consultas personales.
- `Front-React/src/modules/visualizaciones/components/VisualizacionesGuard.tsx`: restricción adicional por rol en React.

La evidencia JSON permite localizar cada nombre y revisar la lista completa de rutas. Este documento no sustituye una comprobación del catálogo de producción ni pruebas de acceso con cuentas reales.
