# Matriz de vistas para decidir el nuevo esquema

Fecha: 28 de octubre de 2026. Documento de trabajo; no cambia permisos.

Se incluyen todas las vistas del registro de navegación, incluso subpáginas, Finanzas y accesos adicionales. La navbar visible puede ocultar grupos por rol/permisos; esta matriz los muestra para diseñar el sistema completo. Los niveles listados son los paquetes de la interfaz actual, no una certificación del comportamiento del backend. Por ejemplo, Wish List figura como Mirar aunque sus rutas actuales permiten escribir: ver MAPA-PERMISOS.md.

Para cada vista, completar acciones, alcance y datos mínimos. Acceso completo debe definirse por recurso; no se debe copiar sin revisar el significado actual de un permiso.

| Grupo | Vista | Permisos de entrada actuales (O si hay varios) | Niveles de interfaz hoy | Alcance por decidir | Estado |
|---|---|---|---|---|---|
| Presupuesto | Presupuestos | `budget.admin.view` | Mirar / Acceso completo | Definir propio / equipo / tienda / general según la función | Pendiente |
| Presupuesto | Reglas de comisión | `budget.commissions.manage` O `commission_profiles.manage` | Acceso completo | Definir propio / equipo / tienda / general según la función | Pendiente |
| Presupuesto | Desempeño de asesores | `budget.commissions.view` | Mirar | Definir propio / equipo / tienda / general según la función | Pendiente |
| Presupuesto | Carga de ventas | `imports.create` | Editar / Acceso completo | Definir propio / equipo / tienda / general según la función | Pendiente |
| Presupuesto | Info asesores | `advisor-info.view` | Mirar | Definir propio / equipo / tienda / general según la función | Pendiente |
| Presupuesto | Comisiones de líderes | `budget.leader.view` | Mirar / Acceso completo | Definir propio / equipo / tienda / general según la función | Pendiente |
| Presupuesto | Wish List | `wishlist.view` | Mirar | Definir propio / equipo / tienda / general según la función | Pendiente |
| Presupuesto | Categorías | `budget.commissions.manage` | Acceso completo | Definir propio / equipo / tienda / general según la función | Pendiente |
| Presupuesto | Comisionables | `budget.commissions.view` O `commission_profiles.view` | Mirar | Definir propio / equipo / tienda / general según la función | Pendiente |
| Presupuesto | Especializados | `budget.commissions.manage` | Acceso completo | Definir propio / equipo / tienda / general según la función | Pendiente |
| Presupuesto | Admin Wish List | `wishlist.manage` | Acceso completo | Definir propio / equipo / tienda / general según la función | Pendiente |
| Inventario | Cobertura | `inventarios.cobertura` | Mirar | Definir propio / equipo / tienda / general según la función | Pendiente |
| Inventario | Alertas | `inventarios.alertas` | Acceso completo | Definir propio / equipo / tienda / general según la función | Pendiente |
| Inventario | Carga de inventario | `inventarios.importes` | Acceso completo | Definir propio / equipo / tienda / general según la función | Pendiente |
| Inventario | Tablero de inventario | `visualizations.view` | Mirar | Definir propio / equipo / tienda / general según la función | Pendiente |
| Inventario | Catálogo | `inventarios.importes` | Acceso completo | Definir propio / equipo / tienda / general según la función | Pendiente |
| Analítica | Tableros ejecutivos | `visualizations.view` | Mirar | Definir propio / equipo / tienda / general según la función | Pendiente |
| Analítica | Daily sales | `visualizations.view` | Mirar | Definir propio / equipo / tienda / general según la función | Pendiente |
| Analítica | Ventas por tienda | `visualizations.view` | Mirar | Definir propio / equipo / tienda / general según la función | Pendiente |
| Analítica | Analítica por categorías | `visualizations.view` | Mirar | Definir propio / equipo / tienda / general según la función | Pendiente |
| Analítica | Pasajeros MDE | `passenger-intelligence.view` | Mirar / Editar / Acceso completo | Definir propio / equipo / tienda / general según la función | Pendiente |
| Analítica | Ventas por asesor | `visualizations.view` | Mirar | Definir propio / equipo / tienda / general según la función | Pendiente |
| Finanzas | Convertir extractos | `accounting.bank-imports.create` O `imports.create` | Editar | Definir propio / equipo / tienda / general según la función | Pendiente |
| Finanzas | Historial de cargas bancarias | `accounting.bank-imports.view` O `imports.create` | Mirar / Acceso completo | Definir propio / equipo / tienda / general según la función | Pendiente |
| Finanzas | Movimientos bancarios | `accounting.bank-imports.view` O `imports.create` | Mirar / Acceso completo | Definir propio / equipo / tienda / general según la función | Pendiente |
| Talento humano | Disciplina positiva | `disciplines.view` | Mirar / Acceso completo | Definir propio / equipo / tienda / general según la función | Pendiente |
| Talento humano | Portal de empleo | `vacancies.view` | Mirar / Acceso completo | Definir propio / equipo / tienda / general según la función | Pendiente |
| Talento humano | Minutas enviadas | `entregas.view` | Mirar / Acceso completo | Definir propio / equipo / tienda / general según la función | Pendiente |
| Talento humano | Minutas por recibir | `entregas.view` | Mirar | Definir propio / equipo / tienda / general según la función | Pendiente |
| Talento humano | Nueva acta | `entregas.manage` | Acceso completo | Definir propio / equipo / tienda / general según la función | Pendiente |
| Talento humano | Actas activas | `entregas.view` | Mirar | Definir propio / equipo / tienda / general según la función | Pendiente |
| Talento humano | Listado | `entregas.view` | Mirar | Definir propio / equipo / tienda / general según la función | Pendiente |
| Administración | Usuarios | `users.view` | Mirar / Acceso completo | Definir propio / equipo / tienda / general según la función | Pendiente |
| Administración | Roles y permisos | `permissions.view` | Acceso completo | Definir propio / equipo / tienda / general según la función | Pendiente |
| Mi espacio | Mis comisiones | `commissions.user.view` | Mirar | Propio; periodos y datos mínimos incluidos | Pendiente |
| Mi espacio | Mis comisiones de especialista | `commissions.asesorSpecialist.view` | Mirar | Propio; periodos y datos mínimos incluidos | Pendiente |
| Mi espacio | Mis metas | `commission_profiles.my.view` | Mirar | Propio; periodos y datos mínimos incluidos | Pendiente |
| Accesos adicionales | Acceso al portal | `portal.view` O `panel.view` | Mirar | Definir propio / equipo / tienda / general según la función | Pendiente |
| Accesos adicionales | Premios de cajeros | `budget.cashier.view` | Mirar / Acceso completo | Definir propio / equipo / tienda / general según la función | Pendiente |
| Accesos adicionales | Hojas de vida | `candidates.view` | Mirar / Acceso completo | Definir propio / equipo / tienda / general según la función | Pendiente |

## Hoja de definición por vista

| Campo | Decisión |
|---|---|
| Acciones de consulta | Pendiente |
| Acciones de edición (crear/modificar) | Pendiente |
| Eliminación | Pendiente |
| Cierre, cálculo, aprobación, firma o envío | Pendiente según el recurso |
| Exportación | Pendiente |
| Alcance permitido | Pendiente |
| Datos de apoyo necesarios | Pendiente; preferir que la API devuelva los mínimos para la capacidad habilitada |
| Roles que conservan una restricción especial | Pendiente |
| Permisos actuales que se reemplazan | Pendiente |
| Regla de migración sin ampliar accesos | Pendiente |

## Primeras vistas recomendadas

1. Mis comisiones: consulta y exportación propias, con periodos incluidos; sin conceder acceso administrativo de presupuesto.
2. Mis comisiones de especialista: resolver lectura propia y detalle propio sin conceder consulta general de asesores.
3. Presupuestos: separar consulta administrativa, crear/modificar, eliminar y cerrar.
4. Reglas de comisión, Categorías y Especializados: desmontar el permiso compartido de gestión por acciones reales.
5. Wish List e Inventario: corregir la mezcla entre consulta y escritura antes de asegurar que un nivel es de solo lectura.
