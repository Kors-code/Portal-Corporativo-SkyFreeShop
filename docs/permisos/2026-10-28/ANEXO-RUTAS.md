# Anexo: rutas efectivas por permiso

Revisión: 28 de octubre de 2026. Fuente: `php artisan route:list --json --except-vendor`. 52 permisos. No se consultaron datos de negocio ni asignaciones de usuarios.

En una celda con varios permisos separados por coma basta cualquiera de ellos (O). Los roles de otra columna se exigen además del permiso. Las comprobaciones internas de los controladores se explican en MAPA-PERMISOS.md y no pueden deducirse solo de esta tabla.

## `accounting.bank-imports.create` — 2 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| POST | `api/v1/bank-imports/import` | `BankImportBatchController@import` | `accounting.bank-imports.create,imports.create` | — |
| GET / HEAD | `panel/davibank-converter` | `Closure` | `accounting.bank-imports.create,imports.create` | — |

## `accounting.bank-imports.export` — 3 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| GET / HEAD | `api/v1/bank-imports/movements/export` | `BankImportBatchController@exportMovements` | `accounting.bank-imports.export,imports.manage` | — |
| GET / HEAD | `api/v1/bank-imports/{id}/export` | `BankImportBatchController@export` | `accounting.bank-imports.export,imports.manage` | — |
| GET / HEAD | `api/v1/bank-imports/{id}/export-davibank` | `BankImportBatchController@exportDavibank` | `accounting.bank-imports.export,imports.manage` | — |

## `accounting.bank-imports.manage` — 2 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| POST | `api/v1/bank-imports/bulk-delete` | `BankImportBatchController@bulkDestroy` | `accounting.bank-imports.manage,imports.manage` | — |
| DELETE | `api/v1/bank-imports/{id}` | `BankImportBatchController@destroy` | `accounting.bank-imports.manage,imports.manage` | — |

## `accounting.bank-imports.view` — 6 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| GET / HEAD | `api/v1/bank-imports` | `BankImportBatchController@index` | `accounting.bank-imports.view,imports.create` | — |
| GET / HEAD | `api/v1/bank-imports/movements` | `BankImportBatchController@movements` | `accounting.bank-imports.view,imports.create` | — |
| GET / HEAD | `api/v1/bank-imports/movements/audit` | `BankImportBatchController@movementsAudit` | `accounting.bank-imports.view,imports.create` | — |
| GET / HEAD | `api/v1/bank-imports/{id}` | `BankImportBatchController@show` | `accounting.bank-imports.view,imports.manage` | — |
| GET / HEAD | `panel/BankImportsManagerPage` | `Closure` | `accounting.bank-imports.view,imports.create` | — |
| GET / HEAD | `panel/BankMovementsPage` | `Closure` | `accounting.bank-imports.view,imports.create` | — |

## `advisor-info.view` — 5 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| GET / HEAD | `api/v1/advisor-info` | `AdvisorInfoController@index` | `advisor-info.view` | — |
| GET / HEAD | `api/v1/advisor-info/files/{itemId}` | `AdvisorInfoController@file` | `advisor-info.view` | — |
| GET / HEAD | `api/v1/advisor-info/files/{itemId}/content` | `AdvisorInfoController@content` | `advisor-info.view` | — |
| GET / HEAD | `api/v1/advisor-info/providers/{providerId}` | `AdvisorInfoController@provider` | `advisor-info.view` | — |
| GET / HEAD | `panel/info-asesores` | `Closure` | `advisor-info.view` | — |

## `budget.admin.view` — 1 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| GET / HEAD | `panel/budget` | `Closure` | `budget.admin.view` | — |

## `budget.advisors.manage` — 4 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| POST | `api/v1/advisors/category-budgets` | `AdvisorController@upsertCategoryBudget` | `budget.advisors.manage` | — |
| POST | `api/v1/advisors/category-budgets/bulk` | `AdvisorController@bulkUpsert` | `budget.advisors.manage` | — |
| DELETE | `api/v1/advisors/category-budgets/{id}` | `AdvisorController@deleteCategoryBudget` | `budget.advisors.manage` | — |
| POST | `api/v1/advisors/save-split` | `AdvisorController@saveAdvisorSplit` | `budget.advisors.manage` | — |

## `budget.advisors.view` — 6 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| GET / HEAD | `api/v1/advisors/budget-sellers` | `AdvisorController@budgetSellers` | `budget.advisors.view` | — |
| GET / HEAD | `api/v1/advisors/category-budgets` | `AdvisorController@indexCategoryBudgets` | `budget.advisors.view` | — |
| GET / HEAD | `api/v1/advisors/get-split` | `AdvisorController@getAdvisorSplit` | `budget.advisors.view` | — |
| GET / HEAD | `api/v1/advisors/split-pool` | `AdvisorController@splitAdvisorPool` | `budget.advisors.view` | — |
| GET / HEAD | `api/v1/roles` | `RoleController@index` | `budget.advisors.view` | — |
| GET / HEAD | `panel/advisors` | `Closure` | `budget.advisors.view` | — |

## `budget.cashier.manage` — 3 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| PATCH | `api/v1/budgets/{id}/cashier-prize` | `BudgetController@updateCashierPrize` | `budget.cashier.manage` | — |
| PATCH | `api/v1/budgets/{id}/cashier-prizes` | `BudgetController@updateCashierPrizes` | `budget.cashier.manage` | — |
| POST | `api/v1/cashier-adjustments` | `ReportController@storeCashierAdjustment` | `budget.cashier.manage` | — |

## `budget.cashier.view` — 7 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| GET / HEAD | `api/v1/advisors/cashier-awards` | `AdvisorController@cashierAwards` | `budget.cashier.view` | — |
| GET / HEAD | `api/v1/advisors/cashier/{userId}/categories` | `AdvisorController@cashierCategories` | `budget.cashier.view` | — |
| GET / HEAD | `api/v1/reports/cashier-awards` | `ReportController@cashierAwards` | `budget.cashier.view` | — |
| GET / HEAD | `api/v1/reports/cashier-awards/export` | `ReportController@cashierAwardsExport` | `budget.cashier.view` | — |
| GET / HEAD | `api/v1/reports/cashier/{userId}/categories` | `ReportController@cashierCategories` | `budget.cashier.view` | — |
| GET / HEAD | `panel/CashierAwards` | `Closure` | `budget.cashier.view` | — |
| GET / HEAD | `panel/CashierAwardsUsers` | `Closure` | `budget.cashier.view` | — |

## `budget.commissions.manage` — 19 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| POST | `api/v1/commission-profiles` | `CommissionProfileController@store` | `budget.commissions.manage,commission_profiles.manage` | — |
| PUT | `api/v1/commission-profiles/{id}` | `CommissionProfileController@update` | `budget.commissions.manage,commission_profiles.manage` | — |
| DELETE | `api/v1/commission-profiles/{id}` | `CommissionProfileController@destroy` | `budget.commissions.manage,commission_profiles.manage` | — |
| PATCH | `api/v1/commission-profiles/{id}/status` | `CommissionProfileController@setLifecycleStatus` | `budget.commissions.manage,commission_profiles.manage` | — |
| PUT | `api/v1/commissions/assign-turns/{userId}/{budget_id}` | `CommissionReportController@assignTurns` | `budget.commissions.manage` | — |
| POST | `api/v1/commissions/assign-turns/{userId}/{budget_id}` | `CommissionReportController@assignTurns` | `budget.commissions.manage` | — |
| POST | `api/v1/commissions/categories` | `CategoryCommissionController@upsert` | `budget.commissions.manage` | — |
| POST | `api/v1/commissions/categories/bulk` | `CategoryCommissionController@bulkUpdate` | `budget.commissions.manage` | — |
| POST | `api/v1/commissions/categories/overrides` | `AdvisorController@saveCommissionOverrides` | `budget.commissions.manage` | — |
| DELETE | `api/v1/commissions/categories/{id}` | `CategoryCommissionController@destroy` | `budget.commissions.manage` | — |
| POST | `api/v1/commissions/category-commissions/overrides` | `AdvisorController@saveCommissionOverrides` | `budget.commissions.manage` | — |
| POST | `api/v1/commissions/finalize` | `CommissionController@finalize` | `budget.commissions.manage` | — |
| POST | `api/v1/commissions/generate` | `CommissionController@generate` | `budget.commissions.manage` | — |
| POST | `api/v1/commissions/recalc-sale/{id}` | `CommissionController@recalcSale` | `budget.commissions.manage` | — |
| POST | `api/v1/commissions/recalc-user/{userId}/{month}` | `CommissionController@recalcUserMonth` | `budget.commissions.manage` | — |
| POST | `api/v1/commissions/rectify-sales-roles` | `CommissionController@rectifySalesRoles` | `budget.commissions.manage` | — |
| POST | `api/v1/commissions/save-store-split` | `CommissionLideres@saveStoreSplit` | `budget.commissions.manage` | — |
| GET / HEAD | `panel/commissions/DualCommissionAdmin` | `Closure` | `budget.commissions.manage` | — |
| GET / HEAD | `panel/commissions/categories` | `Closure` | `budget.commissions.manage` | — |

## `budget.commissions.view` — 16 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| GET / HEAD | `api/v1/commission-profiles` | `CommissionProfileController@index` | `budget.commissions.view,commission_profiles.view` | — |
| GET / HEAD | `api/v1/commission-profiles/earners` | `CommissionProfileController@earners` | `budget.commissions.view,commission_profiles.view` | — |
| GET / HEAD | `api/v1/commission-profiles/earners/export` | `CommissionProfileController@exportEarners` | `budget.commissions.view,commission_profiles.view` | — |
| GET / HEAD | `api/v1/commission-profiles/options` | `CommissionProfileController@options` | `budget.commissions.view,commission_profiles.view` | — |
| GET / HEAD | `api/v1/commission-profiles/{id}/summary` | `CommissionProfileController@summary` | `budget.commissions.view,commission_profiles.view` | — |
| GET / HEAD | `api/v1/commissions` | `CommissionController@userSummary` | `budget.commissions.view` | — |
| GET / HEAD | `api/v1/commissions/by-seller` | `CommissionReportController@bySeller` | `budget.commissions.view` | — |
| GET / HEAD | `api/v1/commissions/by-seller/{userId}` | `CommissionReportController@bySellerDetail` | `budget.commissions.view` | — |
| GET / HEAD | `api/v1/commissions/by-seller/{userId}/export` | `CommissionReportController@exportSellerDetail` | `budget.commissions.view` | — |
| GET / HEAD | `api/v1/commissions/categories` | `CategoryCommissionController@index` | `budget.commissions.view` | — |
| GET / HEAD | `api/v1/commissions/categories/overrides` | `AdvisorController@getCommissionOverrides` | `budget.commissions.view` | — |
| GET / HEAD | `api/v1/commissions/category-commissions/overrides` | `AdvisorController@getCommissionOverrides` | `budget.commissions.view` | — |
| GET / HEAD | `api/v1/commissions/export` | `CommissionReportController@exportExcel` | `budget.commissions.view` | — |
| GET / HEAD | `api/v1/commissions/store-split/{budgetId}` | `CommissionLideres@getStoreSplit` | `budget.commissions.view` | — |
| GET / HEAD | `api/v1/commissions/summary` | `CommissionController@userSummary` | `budget.commissions.view` | — |
| GET / HEAD | `panel/CommissionCardsPage` | `Closure` | `budget.commissions.view` | — |

## `budget.leader.manage` — 8 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| POST | `api/v1/commission-leaders` | `CommissionLideres@storeLeader` | `budget.leader.manage` | — |
| POST | `api/v1/commission-leaders/calculate` | `CommissionLideres@calculateCommissions` | `budget.leader.manage` | — |
| POST | `api/v1/commission-leaders/config` | `CommissionLideres@saveConfig` | `budget.leader.manage` | — |
| POST | `api/v1/commission-leaders/save-store-split` | `CommissionLideres@saveStoreSplit` | `budget.leader.manage` | — |
| PUT | `api/v1/commission-leaders/{id}` | `CommissionLideres@updateLeader` | `budget.leader.manage` | — |
| DELETE | `api/v1/commission-leaders/{id}` | `CommissionLideres@destroyLeader` | `budget.leader.manage` | — |
| POST | `api/v1/commission-leaders/{id}/absences` | `CommissionLideres@addAbsence` | `budget.leader.manage` | — |
| DELETE | `api/v1/commission-leaders/{id}/absences/{aid}` | `CommissionLideres@deleteAbsence` | `budget.leader.manage` | — |

## `budget.leader.view` — 4 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| GET / HEAD | `api/v1/commission-leaders` | `CommissionLideres@index` | `budget.leader.view` | — |
| GET / HEAD | `api/v1/commission-leaders/config` | `CommissionLideres@getConfig` | `budget.leader.view` | — |
| GET / HEAD | `api/v1/commission-leaders/{id}/absences` | `CommissionLideres@listAbsences` | `budget.leader.view` | — |
| GET / HEAD | `panel/commissions/CommissionLeadersPage` | `Closure` | `budget.leader.view` | — |

## `budget.manage` — 4 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| POST | `api/v1/budgets` | `BudgetController@store` | `budget.manage` | — |
| PUT | `api/v1/budgets/{id}` | `BudgetController@update` | `budget.manage` | — |
| DELETE | `api/v1/budgets/{id}` | `BudgetController@destroy` | `budget.manage` | — |
| POST | `api/v1/budgets/{id}/close` | `BudgetController@close` | `budget.manage` | — |

## `budget.specialists.manage` — 1 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| POST | `api/v1/advisors/specialists` | `AdvisorController@assignSpecialist` | `budget.specialists.manage` | — |

## `budget.specialists.view` — 3 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| GET / HEAD | `api/v1/advisors/active-sales` | `AdvisorController@activeSpecialistsSales` | `budget.specialists.view` | — |
| GET / HEAD | `api/v1/advisors/specialists` | `AdvisorController@getSpecialistsForBudget` | `budget.specialists.view` | — |
| GET / HEAD | `panel/specialists` | `Closure` | `budget.specialists.view` | — |

## `budget.view` — 2 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| GET / HEAD | `api/v1/budgets` | `BudgetController@index` | `budget.view` | — |
| GET / HEAD | `api/v1/budgets/active` | `BudgetController@active` | `budget.view` | — |

## `candidates.export` — 1 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| GET / HEAD | `candidatos/{slug}/export` | `CandidatoController@export` | `candidates.export` | — |

## `candidates.manage` — 15 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| POST | `candidatos` | `CandidatoController@store` | `candidates.manage` | — |
| GET / HEAD | `candidatos/create` | `CandidatoController@create` | `candidates.manage` | — |
| POST | `candidatos/provenientes-correo/{candidato}/pendiente` | `CandidatoController@marcarCorreoPendiente` | `candidates.manage` | — |
| POST | `candidatos/provenientes-correo/{candidato}/reasignar` | `CandidatoController@reasignarVacanteCorreo` | `candidates.manage` | — |
| POST | `candidatos/provenientes-correo/{candidato}/visto` | `CandidatoController@marcarCorreoVisto` | `candidates.manage` | — |
| PUT / PATCH | `candidatos/{candidato}` | `CandidatoController@update` | `candidates.manage` | — |
| DELETE | `candidatos/{candidato}` | `CandidatoController@destroy` | `candidates.manage` | — |
| POST | `candidatos/{candidato}/aprobar` | `CandidatoController@aprobar` | `candidates.manage` | — |
| GET / HEAD | `candidatos/{candidato}/edit` | `CandidatoController@edit` | `candidates.manage` | — |
| POST | `candidatos/{candidato}/pendiente` | `CandidatoController@marcarCorreoPendiente` | `candidates.manage` | — |
| POST | `candidatos/{candidato}/rechazar` | `CandidatoController@rechazar` | `candidates.manage` | — |
| POST | `candidatos/{candidato}/visto` | `CandidatoController@marcarCorreoVisto` | `candidates.manage` | — |
| POST | `candidatos/{id}/correo` | `CandidatoController@enviarCorreo` | `candidates.manage` | — |
| GET / HEAD | `carga-masiva` | `CandidatoController@subirAllCv` | `candidates.manage` | — |
| POST | `masivo/subircv` | `CandidatoController@storeMasivo` | `candidates.manage` | — |

## `candidates.view` — 7 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| GET / HEAD | `candidatos` | `CandidatoController@index` | `candidates.view` | — |
| GET / HEAD | `candidatos/provenientes-correo` | `CandidatoController@provenientesCorreo` | `candidates.view` | — |
| GET / HEAD | `candidatos/{id}/cv` | `CandidatoController@descargarCV` | `candidates.view` | — |
| GET / HEAD | `candidatos/{slug}` | `CandidatoController@show` | `candidates.view` | — |
| GET / HEAD | `candidatos/{slug}/aprobados` | `CandidatoController@showaprobados` | `candidates.view` | — |
| GET / HEAD | `candidatos/{slug}/rechazados` | `CandidatoController@showrechazados` | `candidates.view` | — |
| GET / HEAD | `panel/candidatos` | `CandidatoController@mostrarCandidatos` | `candidates.view` | — |

## `commission_profiles.manage` — 4 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| POST | `api/v1/commission-profiles` | `CommissionProfileController@store` | `budget.commissions.manage,commission_profiles.manage` | — |
| PUT | `api/v1/commission-profiles/{id}` | `CommissionProfileController@update` | `budget.commissions.manage,commission_profiles.manage` | — |
| DELETE | `api/v1/commission-profiles/{id}` | `CommissionProfileController@destroy` | `budget.commissions.manage,commission_profiles.manage` | — |
| PATCH | `api/v1/commission-profiles/{id}/status` | `CommissionProfileController@setLifecycleStatus` | `budget.commissions.manage,commission_profiles.manage` | — |

## `commission_profiles.my.view` — 1 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| GET / HEAD | `api/v1/commission-profiles/my` | `CommissionProfileController@myCommissions` | `commission_profiles.my.view` | — |

## `commission_profiles.view` — 5 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| GET / HEAD | `api/v1/commission-profiles` | `CommissionProfileController@index` | `budget.commissions.view,commission_profiles.view` | — |
| GET / HEAD | `api/v1/commission-profiles/earners` | `CommissionProfileController@earners` | `budget.commissions.view,commission_profiles.view` | — |
| GET / HEAD | `api/v1/commission-profiles/earners/export` | `CommissionProfileController@exportEarners` | `budget.commissions.view,commission_profiles.view` | — |
| GET / HEAD | `api/v1/commission-profiles/options` | `CommissionProfileController@options` | `budget.commissions.view,commission_profiles.view` | — |
| GET / HEAD | `api/v1/commission-profiles/{id}/summary` | `CommissionProfileController@summary` | `budget.commissions.view,commission_profiles.view` | — |

## `commissions.asesorSpecialist.view` — 2 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| GET / HEAD | `api/v1/advisors/specialistCheck` | `AdvisorController@specialistCheck` | `commissions.asesorSpecialist.view` | — |
| GET / HEAD | `panel/commissions/SpecialistCommissionsPanel` | `Closure` | `commissions.asesorSpecialist.view` | — |

## `commissions.user.view` — 3 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| GET / HEAD | `api/v1/commissions/my` | `CommissionReportController@myCommissions` | `commissions.user.view` | — |
| GET / HEAD | `api/v1/commissions/my/export` | `CommissionReportController@myExport` | `commissions.user.view` | — |
| GET / HEAD | `panel/CommisionsUser` | `Closure` | `commissions.user.view` | — |

## `disciplines.manage` — 3 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| POST | `disciplinas/delete` | `ListController@eliminarDisciplina` | `disciplines.manage` | — |
| POST | `disciplinas/restore` | `ListController@restaurarDisciplina` | `disciplines.manage` | — |
| POST | `form` | `FormController@handleForm` | `disciplines.manage` | — |

## `disciplines.view` — 10 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| GET / HEAD | `DisciplinaPositiva` | `FormController@showForm` | `disciplines.view` | — |
| GET / HEAD | `Disciplinas` | `ListController@mostrarDisciplinasPositivas` | `disciplines.view` | — |
| GET / HEAD | `DisciplinasUsers` | `ListController@mostrarDisciplinasPositivasUsers` | `disciplines.view` | — |
| GET / HEAD | `buscar-empleado/{cedula}` | `EmpleadoController@buscarPorCedula` | `disciplines.view` | — |
| GET / HEAD | `descargar-pdf` | `FormatoController@descargarPDF` | `disciplines.view` | — |
| GET / HEAD | `disciplinas/eliminadas` | `ListController@MostrarEliminados` | `disciplines.view` | — |
| GET / HEAD | `disciplinas/export` | `ListController@exportarDisciplinasExcel` | `disciplines.view` | — |
| GET / HEAD | `empleados` | `ListController@mostrarEmpleados` | `disciplines.view` | — |
| GET / HEAD | `empleados/export` | `ListController@exportarEmpleadosExcel` | `disciplines.view` | — |
| POST | `generar-pdf` | `FormatoController@generarPDF` | `disciplines.view` | — |

## `entregas.manage` — 11 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| POST | `api/v1/empleados/{id}/firma` | `EntregaController@guardarFirmaEmpleado` | `entregas.manage` | — |
| POST | `api/v1/entregas` | `EntregaController@store` | `entregas.manage` | — |
| PUT | `api/v1/entregas/{id}` | `EntregaController@update` | `entregas.manage` | — |
| DELETE | `api/v1/entregas/{id}` | `EntregaController@destroy` | `entregas.manage` | — |
| POST | `api/v1/entregas/{id}/cerrar` | `EntregaController@cerrarActa` | `entregas.manage` | — |
| POST | `api/v1/entregas/{id}/firmar` | `EntregaController@firmar` | `entregas.manage` | — |
| PATCH | `api/v1/entregas/{id}/novedades/{novedadId}` | `EntregaController@actualizarNovedad` | `entregas.manage` | — |
| POST | `api/v1/entregas/{id}/novedades/{novedadId}/observacion` | `EntregaController@agregarObservacionNovedad` | `entregas.manage` | — |
| PATCH | `api/v1/entregas/{id}/novedades/{novedadId}/resuelto` | `EntregaController@actualizarEstadoNovedad` | `entregas.manage` | — |
| POST | `api/v1/entregas/{id}/rechazar` | `EntregaController@rechazar` | `entregas.manage` | — |
| GET / HEAD | `panel/CrearEntregaPage` | `Closure` | `entregas.manage` | — |

## `entregas.view` — 15 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| GET / HEAD | `api/v1/empleados/{id}/firma` | `EntregaController@obtenerFirmaEmpleado` | `entregas.view` | — |
| GET / HEAD | `api/v1/entregas` | `EntregaController@index` | `entregas.view` | — |
| GET / HEAD | `api/v1/entregas/categorias` | `EntregaController@categorias` | `entregas.view` | — |
| GET / HEAD | `api/v1/entregas/dashboard` | `EntregaController@dashboard` | `entregas.view` | — |
| GET / HEAD | `api/v1/entregas/empleados` | `EntregaController@empleados` | `entregas.view` | — |
| GET / HEAD | `api/v1/entregas/export/resumen` | `EntregaController@exportarResumen` | `entregas.view` | — |
| GET / HEAD | `api/v1/entregas/lideres` | `EntregaController@lideres` | `entregas.view` | — |
| GET / HEAD | `api/v1/entregas/me` | `EntregaController@empleadoActual` | `entregas.view` | — |
| GET / HEAD | `api/v1/entregas/{id}` | `EntregaController@show` | `entregas.view` | — |
| GET / HEAD | `api/v1/entregas/{id}/pdf` | `EntregaController@descargarPdf` | `entregas.view` | — |
| GET / HEAD | `api/v1/entregas/{id}/pdf-view` | `EntregaController@verPdf` | `entregas.view` | — |
| GET / HEAD | `panel/DetalleEntregaPage` | `Closure` | `entregas.view` | — |
| GET / HEAD | `panel/EntregasDashboardPage` | `Closure` | `entregas.view` | — |
| GET / HEAD | `panel/ListadoEntregasPage` | `Closure` | `entregas.view` | — |
| GET / HEAD | `panel/entregas/{any?}` | `Closure` | `entregas.view` | — |

## `imports.create` — 20 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| GET / HEAD | `api/v1/bank-imports` | `BankImportBatchController@index` | `accounting.bank-imports.view,imports.create` | — |
| POST | `api/v1/bank-imports/import` | `BankImportBatchController@import` | `accounting.bank-imports.create,imports.create` | — |
| GET / HEAD | `api/v1/bank-imports/movements` | `BankImportBatchController@movements` | `accounting.bank-imports.view,imports.create` | — |
| GET / HEAD | `api/v1/bank-imports/movements/audit` | `BankImportBatchController@movementsAudit` | `accounting.bank-imports.view,imports.create` | — |
| POST | `api/v1/catalog/import` | `ProductCatalogImportController@import` | `imports.create` | — |
| POST | `api/v1/catalog/import/chunk` | `ProductCatalogImportController@chunk` | `imports.create` | — |
| POST | `api/v1/catalog/import/start` | `ProductCatalogImportController@start` | `imports.create` | — |
| POST | `api/v1/import-sales` | `ImportSalesController@import` | `imports.create` | — |
| POST | `api/v1/import-sales/chunk` | `ImportSalesController@chunk` | `imports.create` | — |
| POST | `api/v1/import-sales/start` | `ImportSalesController@startChunked` | `imports.create` | — |
| POST | `api/v1/import-turns` | `TurnsImportController@import` | `imports.create` | — |
| GET / HEAD | `api/v1/imports` | `ImportBatchController@index` | `imports.create` | — |
| GET / HEAD | `api/v1/imports/turns` | `TurnsImportController@index` | `imports.create` | — |
| GET / HEAD | `import-excel` | `ExcelController@showForm` | `imports.create` | — |
| POST | `llamados/importar` | `FormatoController@importarExcel` | `imports.create` | — |
| GET / HEAD | `panel/BankImportsManagerPage` | `Closure` | `accounting.bank-imports.view,imports.create` | — |
| GET / HEAD | `panel/BankMovementsPage` | `Closure` | `accounting.bank-imports.view,imports.create` | — |
| GET / HEAD | `panel/ImportsManagerPage` | `Closure` | `imports.create` | — |
| GET / HEAD | `panel/davibank-converter` | `Closure` | `accounting.bank-imports.create,imports.create` | — |
| POST | `upload-excel` | `EmpleadoController@importExcel` | `imports.create` | — |

## `imports.manage` — 12 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| POST | `api/v1/bank-imports/bulk-delete` | `BankImportBatchController@bulkDestroy` | `accounting.bank-imports.manage,imports.manage` | — |
| GET / HEAD | `api/v1/bank-imports/movements/export` | `BankImportBatchController@exportMovements` | `accounting.bank-imports.export,imports.manage` | — |
| GET / HEAD | `api/v1/bank-imports/{id}` | `BankImportBatchController@show` | `accounting.bank-imports.view,imports.manage` | — |
| DELETE | `api/v1/bank-imports/{id}` | `BankImportBatchController@destroy` | `accounting.bank-imports.manage,imports.manage` | — |
| GET / HEAD | `api/v1/bank-imports/{id}/export` | `BankImportBatchController@export` | `accounting.bank-imports.export,imports.manage` | — |
| GET / HEAD | `api/v1/bank-imports/{id}/export-davibank` | `BankImportBatchController@exportDavibank` | `accounting.bank-imports.export,imports.manage` | — |
| POST | `api/v1/imports/bulk-delete` | `ImportBatchController@bulkDestroy` | `imports.manage` | — |
| DELETE | `api/v1/imports/turns` | `TurnsImportController@bulkDelete` | `imports.manage` | — |
| GET / HEAD | `api/v1/imports/turns/{id}` | `TurnsImportController@show` | `imports.manage` | — |
| DELETE | `api/v1/imports/turns/{id}` | `TurnsImportController@deleteBatch` | `imports.manage` | — |
| GET / HEAD | `api/v1/imports/{id}` | `ImportBatchController@show` | `imports.manage` | — |
| DELETE | `api/v1/imports/{id}` | `ImportBatchController@destroy` | `imports.manage` | — |

## `inventarios.alertas` — 16 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| GET / HEAD | `api/v1/inventory-alerts` | `InventoryAlertController@index` | `inventarios.alertas` | — |
| POST | `api/v1/inventory-alerts` | `InventoryAlertController@store` | `inventarios.alertas` | — |
| GET / HEAD | `api/v1/inventory-alerts/filter-options` | `InventoryAlertController@filterOptions` | `inventarios.alertas` | — |
| GET / HEAD | `api/v1/inventory-alerts/history` | `InventoryAlertController@history` | `inventarios.alertas` | — |
| GET / HEAD | `api/v1/inventory-alerts/products` | `InventoryAlertController@products` | `inventarios.alertas` | — |
| POST | `api/v1/inventory-alerts/top` | `InventoryAlertController@top` | `inventarios.alertas` | — |
| GET / HEAD | `api/v1/inventory-alerts/{id}` | `InventoryAlertController@show` | `inventarios.alertas` | — |
| PUT | `api/v1/inventory-alerts/{id}` | `InventoryAlertController@update` | `inventarios.alertas` | — |
| DELETE | `api/v1/inventory-alerts/{id}` | `InventoryAlertController@destroy` | `inventarios.alertas` | — |
| GET / HEAD | `api/v1/inventory-alerts/{id}/current-alerts` | `InventoryAlertController@current` | `inventarios.alertas` | — |
| POST | `api/v1/inventory-alerts/{id}/products` | `InventoryAlertController@addProduct` | `inventarios.alertas` | — |
| DELETE | `api/v1/inventory-alerts/{id}/products/{productId}` | `InventoryAlertController@removeProduct` | `inventarios.alertas` | — |
| POST | `api/v1/inventory-alerts/{id}/send` | `InventoryAlertController@send` | `inventarios.alertas` | — |
| POST | `api/v1/inventory-alerts/{id}/test` | `InventoryAlertController@test` | `inventarios.alertas` | — |
| POST | `api/v1/inventory-alerts/{id}/top` | `InventoryAlertController@addTop` | `inventarios.alertas` | — |
| GET / HEAD | `panel/inventarios/alertas` | `Closure` | `inventarios.alertas` | — |

## `inventarios.cobertura` — 5 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| GET / HEAD | `api/v1/inventory` | `InventoryController@index` | `inventarios.cobertura` | — |
| GET / HEAD | `api/v1/inventory/export` | `InventoryController@export` | `inventarios.cobertura` | — |
| GET / HEAD | `api/v1/inventory/latest` | `InventoryMetricsController@latestInventory` | `inventarios.cobertura` | — |
| GET / HEAD | `api/v1/inventory/metrics` | `InventoryMetricsController@index` | `inventarios.cobertura` | — |
| GET / HEAD | `panel/inventarios/cobertura` | `Closure` | `inventarios.cobertura` | — |

## `inventarios.importes` — 11 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| GET / HEAD | `api/v1/inventory-imports` | `InventoryImportBatchController@index` | `inventarios.importes` | — |
| POST | `api/v1/inventory-imports/bulk-delete` | `InventoryImportBatchController@bulkDestroy` | `inventarios.importes` | — |
| POST | `api/v1/inventory-imports/import` | `InventoryImportBatchController@import` | `inventarios.importes` | — |
| GET / HEAD | `api/v1/inventory-imports/{id}` | `InventoryImportBatchController@show` | `inventarios.importes` | — |
| DELETE | `api/v1/inventory-imports/{id}` | `InventoryImportBatchController@destroy` | `inventarios.importes` | — |
| DELETE | `api/v1/inventory/batches/{batchId}` | `InventoryImportController@deleteBatch` | `inventarios.importes` | — |
| POST | `api/v1/inventory/import` | `InventoryImportController@import` | `inventarios.importes` | — |
| POST | `api/v1/inventory/metrics/run` | `InventoryMetricsController@run` | `inventarios.importes` | — |
| GET / HEAD | `api/v1/inventory/stores` | `InventoryImportController@stores` | `inventarios.importes` | — |
| GET / HEAD | `api/v1/stores` | `InventoryImportController@stores` | `inventarios.importes` | — |
| GET / HEAD | `panel/InventoryImportsManagerPage` | `Closure` | `inventarios.importes` | — |

## `panel.view` — 4 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| GET / HEAD | `api/firmas` | `Closure` | `panel.view` | — |
| GET / HEAD | `dashboard` | `Closure` | `panel.view` | — |
| GET / HEAD | `panel` | `Closure` | `panel.view` | — |
| GET / HEAD | `panel/{any?}` | `Closure` | `panel.view` | — |

## `passenger-intelligence.forecast` — 1 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| POST | `api/v1/passenger-intelligence/forecasts/generate` | `PassengerIntelligenceController@generateForecast` | `passenger-intelligence.manage,passenger-intelligence.forecast` | — |

## `passenger-intelligence.import` — 3 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| POST | `api/v1/passenger-intelligence/import` | `PassengerIntelligenceController@import` | `passenger-intelligence.import` | — |
| POST | `api/v1/passenger-intelligence/migration-microdata/import` | `PassengerIntelligenceController@importMigrationMicrodata` | `passenger-intelligence.import` | — |
| POST | `api/v1/passenger-intelligence/onedrive/import` | `PassengerIntelligenceController@importOneDriveFile` | `passenger-intelligence.import` | — |

## `passenger-intelligence.manage` — 9 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| POST | `api/v1/passenger-intelligence/exposure/recalculate` | `PassengerIntelligenceController@recalculateExposure` | `passenger-intelligence.manage` | — |
| POST | `api/v1/passenger-intelligence/external-signals/sync` | `PassengerIntelligenceController@syncExternalSignals` | `passenger-intelligence.manage,passenger-intelligence.signals.manage` | — |
| POST | `api/v1/passenger-intelligence/flight-estimates/recalculate` | `PassengerIntelligenceController@recalculateFlightEstimates` | `passenger-intelligence.manage` | — |
| POST | `api/v1/passenger-intelligence/forecasts/generate` | `PassengerIntelligenceController@generateForecast` | `passenger-intelligence.manage,passenger-intelligence.forecast` | — |
| POST | `api/v1/passenger-intelligence/onedrive/reload-all` | `PassengerIntelligenceController@reloadOneDrivePax` | `passenger-intelligence.manage` | — |
| POST | `api/v1/passenger-intelligence/onedrive/sync-files` | `PassengerIntelligenceController@syncOneDriveFiles` | `passenger-intelligence.manage` | — |
| POST | `api/v1/passenger-intelligence/profiles` | `PassengerIntelligenceController@storeProfile` | `passenger-intelligence.manage` | — |
| POST | `api/v1/passenger-intelligence/recalculate-all` | `PassengerIntelligenceController@recalculateAll` | `passenger-intelligence.manage` | — |
| POST | `api/v1/passenger-intelligence/sync-official-sources` | `PassengerIntelligenceController@syncOfficialSources` | `passenger-intelligence.manage` | — |

## `passenger-intelligence.signals.manage` — 1 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| POST | `api/v1/passenger-intelligence/external-signals/sync` | `PassengerIntelligenceController@syncExternalSignals` | `passenger-intelligence.manage,passenger-intelligence.signals.manage` | — |

## `passenger-intelligence.view` — 13 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| GET / HEAD | `api/v1/passenger-intelligence/batches` | `PassengerIntelligenceController@batches` | `passenger-intelligence.view` | — |
| GET / HEAD | `api/v1/passenger-intelligence/external-signals` | `PassengerIntelligenceController@externalSignals` | `passenger-intelligence.view` | — |
| GET / HEAD | `api/v1/passenger-intelligence/external-signals/impact` | `PassengerIntelligenceController@externalSignalImpact` | `passenger-intelligence.view` | — |
| GET / HEAD | `api/v1/passenger-intelligence/flight-estimates` | `PassengerIntelligenceController@flightEstimates` | `passenger-intelligence.view` | — |
| GET / HEAD | `api/v1/passenger-intelligence/forecasts` | `PassengerIntelligenceController@forecasts` | `passenger-intelligence.view` | — |
| GET / HEAD | `api/v1/passenger-intelligence/migration-microdata/audit` | `PassengerIntelligenceController@migrationMicrodataAudit` | `passenger-intelligence.view` | — |
| GET / HEAD | `api/v1/passenger-intelligence/monthly-estimates` | `PassengerIntelligenceController@monthlyEstimateAnalytics` | `passenger-intelligence.view` | — |
| GET / HEAD | `api/v1/passenger-intelligence/monthly-facts` | `PassengerIntelligenceController@monthlyFacts` | `passenger-intelligence.view` | — |
| GET / HEAD | `api/v1/passenger-intelligence/profiles` | `PassengerIntelligenceController@profiles` | `passenger-intelligence.view` | — |
| GET / HEAD | `api/v1/passenger-intelligence/source-audit` | `PassengerIntelligenceController@sourceAudit` | `passenger-intelligence.view` | — |
| GET / HEAD | `api/v1/passenger-intelligence/source-files` | `PassengerIntelligenceController@sourceFiles` | `passenger-intelligence.view` | — |
| GET / HEAD | `api/v1/passenger-intelligence/summary` | `PassengerIntelligenceController@summary` | `passenger-intelligence.view` | — |
| GET / HEAD | `panel/passenger-intelligence` | `Closure` | `passenger-intelligence.view` | — |

## `permissions.manage` — 2 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| POST | `api/v1/roles/{id}/permissions` | `PermissionController@updateRolePermissions` | `permissions.manage` | super_admin |
| POST | `api/v1/users/{id}/permissions` | `PermissionController@updateUserPermissions` | `permissions.manage` | super_admin |

## `permissions.view` — 4 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| GET / HEAD | `api/v1/admin/users-with-permissions` | `PermissionController@usersWithPermissions` | `permissions.view` | — |
| GET / HEAD | `api/v1/permissions` | `PermissionController@permissions` | `permissions.view` | super_admin |
| GET / HEAD | `api/v1/permissions/roles` | `PermissionController@roles` | `permissions.view` | super_admin |
| GET / HEAD | `api/v1/users/{id}/permissions` | `PermissionController@userPermissions` | `permissions.view` | — |

## `portal.view` — 3 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| GET / HEAD | `contabilidad` | `Closure` | `portal.view` | — |
| GET / HEAD | `presupuesto` | `ShowInicioController@showPortal` | `portal.view` | — |
| GET / HEAD | `welcome` | `ShowInicioController@showWelcome` | `portal.view` | — |

## `reports.view` — 4 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| GET / HEAD | `api/v1/reports/advisors-split` | `CommissionReportController@advisorsSplit` | `reports.view` | — |
| GET / HEAD | `api/v1/sales` | `SalesByUserController@getSalesByUser` | `reports.view` | — |
| GET / HEAD | `api/v1/sales/by-user` | `SalesByUserController@getSalesByUser` | `reports.view` | — |
| GET / HEAD | `api/v1/sales/users` | `SalesByUserController@getUsersWithSales` | `reports.view` | — |

## `users.manage` — 13 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| POST | `api/v1/manage/users` | `UserController@storeManagedUser` | `users.manage` | — |
| PUT | `api/v1/manage/users/{id}` | `UserController@updateManagedUser` | `users.manage` | — |
| DELETE | `api/v1/manage/users/{id}` | `UserController@destroyManagedUser` | `users.manage` | — |
| GET / HEAD | `api/v1/users` | `UserController@index` | `users.manage` | — |
| POST | `api/v1/users/{id}/assign-role` | `UserController@assignRole` | `users.manage` | — |
| GET / HEAD | `enviar-email` | `UserController@enviarVerificacion` | `users.manage` | — |
| POST | `users` | `UserController@store` | `users.manage` | — |
| PUT | `users/{id}` | `UserController@update` | `users.manage` | — |
| GET / HEAD | `users/{id}/edit` | `UserController@edit` | `users.manage` | — |
| DELETE | `users/{user}` | `UserController@destroy` | `users.manage` | — |
| POST | `usuarios` | `UserController@store` | `users.manage` | — |
| GET / HEAD | `usuarios/crear` | `UserController@create` | `users.manage` | — |
| POST | `usuarios/{id}/enviar-verificacion` | `UserController@enviarVerificacion` | `users.manage` | — |

## `users.view` — 7 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| GET / HEAD | `api/v1/manage/users` | `UserController@indexForManagedRoles` | `users.view` | — |
| GET / HEAD | `panel/users` | `Closure` | `users.view` | — |
| GET / HEAD | `photo/{id}` | `PhotoController@show` | `users.view` | — |
| GET / HEAD | `users` | `UserController@index` | `users.view` | — |
| GET / HEAD | `users/export` | `UserExportController@export` | `users.view` | — |
| GET / HEAD | `users/{user}/ver_user` | `UserController@verusuario` | `users.view` | — |
| GET / HEAD | `view-users` | `UserController@index` | `users.view` | — |

## `vacancies.manage` — 7 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| GET / HEAD | `vacante/create` | `VacanteController@create` | `vacancies.manage` | — |
| POST | `vacantes` | `VacanteController@store` | `vacancies.manage` | — |
| GET / HEAD | `vacantes/create` | `VacanteController@create` | `vacancies.manage` | — |
| POST | `vacantes/{slug}/habilitar` | `VacanteController@habilitar` | `vacancies.manage` | — |
| PUT / PATCH | `vacantes/{vacante}` | `VacanteController@update` | `vacancies.manage` | — |
| DELETE | `vacantes/{vacante}` | `VacanteController@destroy` | `vacancies.manage` | — |
| GET / HEAD | `vacantes/{vacante}/edit` | `VacanteController@edit` | `vacancies.manage` | — |

## `vacancies.view` — 2 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| GET / HEAD | `inicio` | `VacanteController@inicio` | `vacancies.view` | — |
| GET / HEAD | `vacantes` | `VacanteController@index` | `vacancies.view` | — |

## `visualizations.view` — 25 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| GET / HEAD | `api/v1/visualizaciones/asesores-analytics` | `VisualizationController@advisorAnalytics` | `visualizations.view` | — |
| GET / HEAD | `api/v1/visualizaciones/categorias-analytics` | `VisualizationController@categoryAnalytics` | `visualizations.view` | — |
| GET / HEAD | `api/v1/visualizaciones/cierre-caja` | `VisualizationController@cashRegisterClosure` | `visualizations.view` | — |
| GET / HEAD | `api/v1/visualizaciones/daily-whatsapp/preview` | `VisualizationController@whatsappDailyReportPreview` | `visualizations.view` | — |
| POST | `api/v1/visualizaciones/daily-whatsapp/queue` | `VisualizationController@queueWhatsappDailyReport` | `visualizations.view` | super_admin |
| POST | `api/v1/visualizaciones/daily-whatsapp/send` | `VisualizationController@sendWhatsappDailyReport` | `visualizations.view` | super_admin |
| POST | `api/v1/visualizaciones/daily-whatsapp/send-to-recipients` | `VisualizationController@sendWhatsappDailyNumberReport` | `visualizations.view` | super_admin |
| GET / HEAD | `api/v1/visualizaciones/inventario` | `VisualizationController@inventoryMonitoring` | `visualizations.view` | — |
| GET / HEAD | `api/v1/visualizaciones/inventario/tiendas` | `VisualizationController@inventoryMonitoringStores` | `visualizations.view` | — |
| GET / HEAD | `api/v1/visualizaciones/ventas-asesores` | `VisualizationController@advisorSalesSummary` | `visualizations.view` | — |
| GET / HEAD | `api/v1/visualizaciones/ventas-asesores/whatsapp/preview` | `VisualizationController@advisorSalesWhatsappPreview` | `visualizations.view` | — |
| POST | `api/v1/visualizaciones/ventas-asesores/whatsapp/queue` | `VisualizationController@queueAdvisorSalesWhatsappReport` | `visualizations.view` | super_admin |
| POST | `api/v1/visualizaciones/ventas-asesores/whatsapp/send` | `VisualizationController@sendAdvisorSalesWhatsappReport` | `visualizations.view` | super_admin |
| GET / HEAD | `api/v1/visualizaciones/ventas-tiendas` | `VisualizationController@storeSalesSummary` | `visualizations.view` | — |
| GET / HEAD | `api/v1/visualizaciones/ventas-tiendas/whatsapp/preview` | `VisualizationController@storeSalesWhatsappPreview` | `visualizations.view` | — |
| POST | `api/v1/visualizaciones/ventas-tiendas/whatsapp/queue` | `VisualizationController@queueStoreSalesWhatsappReport` | `visualizations.view` | super_admin |
| POST | `api/v1/visualizaciones/ventas-tiendas/whatsapp/send` | `VisualizationController@sendStoreSalesWhatsappReport` | `visualizations.view` | super_admin |
| GET / HEAD | `panel/visualizaciones` | `Closure` | `visualizations.view` | — |
| GET / HEAD | `panel/visualizaciones/asesores-analytics` | `Closure` | `visualizations.view` | — |
| GET / HEAD | `panel/visualizaciones/categorias-analytics` | `Closure` | `visualizations.view` | — |
| GET / HEAD | `panel/visualizaciones/cierre-caja` | `Closure` | `visualizations.view` | — |
| GET / HEAD | `panel/visualizaciones/daily-sales` | `Closure` | `visualizations.view` | — |
| GET / HEAD | `panel/visualizaciones/inventario` | `Closure` | `visualizations.view` | — |
| GET / HEAD | `panel/visualizaciones/ventas-asesores` | `Closure` | `visualizations.view` | — |
| GET / HEAD | `panel/visualizaciones/ventas-tiendas` | `Closure` | `visualizations.view` | — |

## `wishlist.manage` — 1 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| GET / HEAD | `panel/AdminWishList` | `Closure` | `wishlist.manage` | — |

## `wishlist.view` — 10 rutas

| Método | Ruta | Acción | Permisos admitidos | Roles adicionales en middleware |
|---|---|---|---|---|
| GET / HEAD | `api/v1/catalog-products` | `WishItemController@searchCatalog` | `wishlist.view` | — |
| GET / HEAD | `api/v1/catalog/categories` | `WishItemController@categories` | `wishlist.view` | — |
| GET / HEAD | `api/v1/users/sellers` | `WishItemController@sellers` | `wishlist.view` | — |
| GET / HEAD | `api/v1/wish-items` | `WishItemController@listWishItems` | `wishlist.view` | — |
| POST | `api/v1/wish-items` | `WishItemController@create` | `wishlist.view` | — |
| POST | `api/v1/wish-items/select` | `WishItemController@select` | `wishlist.view` | — |
| GET / HEAD | `api/v1/wish-items/selections` | `WishItemController@selectionsList` | `wishlist.view` | — |
| GET / HEAD | `api/v1/wish-items/stats` | `WishItemController@stats` | `wishlist.view` | — |
| PATCH | `api/v1/wish-items/{id}` | `WishItemController@update` | `wishlist.view` | — |
| GET / HEAD | `panel/CatalogMatchPage` | `Closure` | `wishlist.view` | — |

