<?php

// Profiles are starting selections, not implicit grants based on a role name.
// Existing users keep their explicit/role assignments until deliberately changed.
$base = ['portal.view', 'panel.view', 'advisor-info.view'];
$commercialRead = [
    'budget.admin.view', 'budget.commissions.view', 'budget.advisors.view',
    'budget.specialists.view', 'budget.cashier.view', 'budget.leader.view',
    'commission_profiles.view', 'reports.view',
];
$commercialManage = [
    ...$commercialRead, 'budget.edit', 'budget.delete', 'budget.close',
    'budget.commissions.manage', 'budget.advisors.manage', 'budget.specialists.manage',
    'budget.cashier.manage', 'budget.leader.manage', 'commission_profiles.manage',
    'imports.create', 'imports.manage',
];
return [
    'delegated_roles' => ['seller', 'lider', 'administrativo', 'cashier', 'especializado', 'degustador'],
    'budget_administration_permissions' => [...$commercialManage, 'commission_profiles.manage', 'advisor-info.view', 'wishlist.view', 'wishlist.create', 'wishlist.edit', 'wishlist.manage', 'commissions.user.view', 'commissions.asesorSpecialist.view', 'commission_profiles.my.view', 'reports.view'],
    // Existing accounts remain manageable, but these roles cannot be assigned anew.
    'legacy_roles' => ['adminseller', 'admin', 'adminpresupuesto', 'contabilidad', 'user', 'user_portal', 'user_disciplina'],
    'delegated_legacy_roles' => ['adminpresupuesto'],
    // Only concrete Budget capabilities qualify. No prefix matching and no
    // "any authenticated user" access to context; unrelated imports do not qualify.
    'budget_modules' => [
        ...$commercialManage, 'commissions.user.view', 'commissions.asesorSpecialist.view',
        'commission_profiles.my.view',
    ],
    'profiles' => [
        'seller' => ['label' => 'Seller', 'description' => 'Consulta sus ventas, comisiones y metas.', 'match' => [...$base, 'commissions.user.view', 'commission_profiles.my.view', 'wishlist.view', 'wishlist.create']],
        'lider' => ['label' => 'Líder', 'description' => 'Minutas, generación de disciplinas, consulta por cédula y lectura de ventas de asesores.', 'match' => ['portal.view', 'panel.view', 'entregas.view', 'entregas.manage', 'disciplines.create', 'disciplines.lookup', 'budget.commissions.view', 'advisor-info.view']],
        'administrativo' => ['label' => 'Administrativo', 'description' => 'Solo acceso al portal. Los módulos se habilitan por permisos.', 'match' => ['portal.view', 'panel.view']],
        'cashier' => ['label' => 'Cajero', 'description' => 'Info asesores y solicitudes de Wish List.', 'match' => [...$base, 'wishlist.view', 'wishlist.create']],
        'especializado' => ['label' => 'Especializado', 'description' => 'Consulta propia de comisiones de Montblanc y Parbel.', 'match' => [...$base, 'commissions.asesorSpecialist.view']],
        'degustador' => ['label' => 'Degustador', 'description' => 'Consulta sus perfiles y reglas de comisión asignados.', 'match' => [...$base, 'commission_profiles.my.view']],
        'super_admin' => ['label' => 'Super Admin', 'description' => 'Acceso completo y administración de permisos.', 'match' => ['*']],
    ],
];
