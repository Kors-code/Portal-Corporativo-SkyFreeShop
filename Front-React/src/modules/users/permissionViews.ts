import type { PortalArea, PortalModule } from '../portal/portalModules';

export type Permission = { id: number; name: string };
export type LevelKey = 'none' | 'view' | 'edit' | 'full';
export const LEGACY_BUDGET_PERMISSIONS = ['budget.view', 'budget.manage'];
export type AccessLevel = { key: Exclude<LevelKey, 'none'>; names: string[]; description: string };
export type AccessCard = {
  id: string; title: string; description: string; href?: string; roles?: string[];
  levels: AccessLevel[]; gates: string[]; names: string[];
};
export type AccessArea = { id: string; title: string; description: string; cards: AccessCard[] };

const view = (names: string[], description = 'Puede entrar y consultar la información de esta vista.'): AccessLevel => ({ key: 'view', names, description });
const edit = (names: string[], description: string): AccessLevel => ({ key: 'edit', names, description });
const full = (names: string[], description: string): AccessLevel => ({ key: 'full', names, description });

// Explicit capabilities: never infer a safe edit level from a bundled .manage.
// Titles, ordering and URLs come from the navbar's PORTAL_AREAS registry.
const LEVELS: Record<string, AccessLevel[]> = {
  presupuestos: [view(['budget.admin.view'], 'Puede consultar periodos y metas. No puede crear, modificar, eliminar ni cerrar presupuestos.'), edit(['budget.admin.view', 'budget.edit'], 'Puede consultar, crear y modificar presupuestos. No puede eliminar ni cerrar.'), full(['budget.admin.view', 'budget.edit', 'budget.delete', 'budget.close'], 'Puede consultar, crear, modificar, eliminar y cerrar presupuestos.')],
  'reglas-comision': [full(['commission_profiles.manage'], 'Puede crear, modificar, activar, desactivar y eliminar perfiles y reglas de comisión.')],
  'desempeno-asesores': [view(['budget.commissions.view'], 'Puede consultar ventas, cumplimiento y comisiones de asesores.')],
  'carga-ventas': [edit(['imports.create'], 'Puede consultar lotes y cargar turnos y ventas.'), full(['imports.create', 'imports.manage'], 'Puede cargar información y administrar los lotes, incluidas sus eliminaciones.')],
  'info-asesores': [view(['advisor-info.view'])],
  'concursos-admin': [full(['contests.view', 'contests.manage'], 'Puede crear, editar, ocultar y eliminar concursos y push money.')],
  lideres: [view(['budget.leader.view']), full(['budget.leader.view', 'budget.leader.manage'], 'Puede consultar y administrar líderes, asignaciones y configuración de comisiones.')],
  'wish-list': [view(['wishlist.view']), edit(['wishlist.view', 'wishlist.create'], 'Puede consultar y registrar solicitudes o selecciones. La gestión de solicitudes existentes se configura en Admin Wish List.')],
  'categorias-comision': [full(['budget.commissions.manage', 'budget.advisors.manage'], 'Puede administrar categorías, reparto y metas de asesores. Estos permisos también habilitan otras vistas de configuración de comisiones.')],
  comisionables: [view(['commission_profiles.view'])],
  'especializados-admin': [full(['budget.commissions.manage', 'budget.advisors.manage', 'budget.specialists.manage'], 'Puede gestionar la comisión dual, presupuestos de asesores y asignaciones de especialistas. Incluye las acciones de eliminación disponibles.')],
  'admin-wish-list': [full(['wishlist.view', 'wishlist.create', 'wishlist.edit', 'wishlist.manage'], 'Puede consultar y administrar solicitudes y catálogo de Wish List.')],
  cobertura: [view(['inventarios.cobertura'])],
  alertas: [full(['inventarios.alertas'], 'Puede consultar y gestionar alertas de inventario. El permiso actual agrupa estas acciones.')],
  'carga-inventario': [full(['inventarios.importes'], 'Puede consultar, cargar y administrar importes de inventario y catálogo.')],
  catalogo: [full(['inventarios.importes'], 'Puede cargar y administrar el catálogo. Comparte acceso con Carga de inventario.')],
  'tablero-inventario': [view(['visualizations.view'])],
  'tableros-ejecutivos': [view(['visualizations.view'])],
  'cierre-caja': [view(['visualizations.view'])],
  'ventas-tienda': [view(['visualizations.view'])],
  'analitica-categorias': [view(['visualizations.view'])],
  'ventas-asesores': [view(['visualizations.view'])],
  'pasajeros-mde': [view(['passenger-intelligence.view']), edit(['passenger-intelligence.view', 'passenger-intelligence.import'], 'Puede consultar e importar información de pasajeros.'), full(['passenger-intelligence.view', 'passenger-intelligence.import', 'passenger-intelligence.manage'], 'Puede consultar, importar y administrar la información y configuración de pasajeros.')],
  'convertir-extractos': [edit(['accounting.bank-imports.create'], 'Puede cargar y convertir extractos bancarios.')],
  'historial-bancos': [view(['accounting.bank-imports.view']), full(['accounting.bank-imports.view', 'accounting.bank-imports.create', 'accounting.bank-imports.export', 'accounting.bank-imports.manage'], 'Puede consultar, cargar, exportar y administrar lotes bancarios.')],
  'movimientos-bancarios': [view(['accounting.bank-imports.view']), full(['accounting.bank-imports.view', 'accounting.bank-imports.export', 'accounting.bank-imports.manage'], 'Puede consultar, exportar y administrar movimientos bancarios.')],
  'disciplina-positiva': [full(['disciplines.create'], 'Puede generar disciplinas sin consultar el historial general ni eliminar registros.')],
  'consulta-disciplina': [view(['disciplines.lookup'], 'Puede consultar disciplinas activas por cédula exacta, sin listar todo el historial.')],
  'historial-disciplinas': [view(['disciplines.view']), full(['disciplines.view', 'disciplines.manage'], 'Puede consultar el historial general, eliminar y restaurar registros.')],
  'portal-empleo': [view(['vacancies.view']), full(['vacancies.view', 'vacancies.manage'], 'Puede consultar, publicar y administrar vacantes.')],
  'minutas-enviadas': [view(['entregas.view']), full(['entregas.view', 'entregas.manage'], 'Puede consultar, crear y gestionar minutas de entrega.')],
  'minutas-recibir': [view(['entregas.view'])],
  'nueva-acta': [full(['entregas.view', 'entregas.manage'], 'Puede crear y gestionar actas de entrega.')],
  'actas-activas': [view(['entregas.view'])],
  'listado-actas': [view(['entregas.view'])],
  usuarios: [view(['users.view']), full(['users.view', 'users.manage'], 'Puede consultar, crear, modificar y eliminar usuarios.')],
  'roles-permisos': [full(['permissions.view', 'permissions.manage'], 'Puede consultar y administrar accesos. La administración también exige el rol Super Admin.')],
  'mis-comisiones': [view(['commissions.user.view'], 'Puede consultar sus propias ventas y comisiones.')],
  'mis-comisiones-especialista': [view(['commissions.asesorSpecialist.view'], 'Puede consultar sus comisiones de especialista. Se incluye la consulta de presupuestos y especialistas necesaria para cargar la vista.')],
  concursos: [view(['contests.view'], 'Puede ver los concursos activos, el avance del equipo y los rankings de asesores.')],
  'mis-metas': [view(['commission_profiles.my.view'], 'Puede consultar sus perfiles, metas y comisiones asignados.')],
};

const DEPENDENCIES: Record<string, string[]> = {
  'budget.edit': ['budget.admin.view'],
  'budget.delete': ['budget.admin.view'],
  'budget.close': ['budget.admin.view'],
  'budget.commissions.manage': ['budget.commissions.view'],
  'budget.advisors.manage': ['budget.advisors.view'],
  'budget.specialists.manage': ['budget.specialists.view'],
  'budget.leader.manage': ['budget.leader.view'],
  'budget.cashier.manage': ['budget.cashier.view'],
  // Minimal period options are authorized by budget.module on the server.
  // Personal screens never inherit general budget/specialist access.
  'commission_profiles.my.view': ['panel.view'],
  'commission_profiles.view': ['panel.view'],
  'commission_profiles.manage': ['commission_profiles.view'],
  'permissions.view': ['panel.view'],
  'permissions.manage': ['permissions.view'],
  'wishlist.create': ['wishlist.view'],
  'wishlist.edit': ['wishlist.view'],
  'wishlist.manage': ['wishlist.view', 'wishlist.create', 'wishlist.edit'],
};

export function expandNames(names: string[]): string[] {
  const expanded = new Set(names);
  for (const name of expanded) for (const dependency of DEPENDENCIES[name] ?? []) expanded.add(dependency);
  return [...expanded];
}

function cardFor(module: PortalModule, permissions: Permission[]): AccessCard {
  const existing = new Set(permissions.map(permission => permission.name));
  // A level is available only when ALL of its capabilities and prerequisites
  // exist. A missing permission must never turn "full" into a partial grant.
  const levels = (LEVELS[module.id] ?? []).filter(level => expandNames(level.names).every(name => existing.has(name)));
  return { id: module.id, title: module.title, description: module.description, href: module.href,
    roles: module.id === 'roles-permisos' ? ['super_admin'] : module.roles,
    gates: module.permissions ?? ['visualizations.view'], levels,
    // Reading/reporting Wish List is a shared prerequisite, not a partial
    // administrative grant. Revoking administration must preserve that use.
    names: (module.id === 'admin-wish-list'
      ? ['wishlist.manage', 'wishlist.edit']
      : [...new Set([...(module.permissions ?? []), ...(LEVELS[module.id] ?? []).flatMap(level => level.names)])])
      .filter(name => existing.has(name)),
  };
}

export function buildAccessAreas(navbar: PortalArea[], permissions: Permission[]): AccessArea[] {
  const areas: AccessArea[] = navbar.map(area => ({ id: area.id, title: area.title, description: area.description, cards: area.modules.map(module => cardFor(module, permissions)) }));
  const extras: AccessCard[] = [
    { id: 'portal', title: 'Acceso al portal', description: 'Entrada al portal y a las rutas generales del panel.', gates: ['portal.view', 'panel.view'], names: ['portal.view', 'panel.view'], levels: [view(['portal.view', 'panel.view'])] },
    { id: 'cashier', title: 'Premios de cajeros', description: 'Vista adicional de premios y configuración de caja.', gates: ['budget.cashier.view'], names: ['budget.cashier.view', 'budget.cashier.manage'], levels: [view(['budget.cashier.view']), full(['budget.cashier.view', 'budget.cashier.manage'], 'Puede consultar y administrar premios de cajeros.')] },
    { id: 'candidates', title: 'Hojas de vida', description: 'Consulta y gestión de candidatos.', gates: ['candidates.view'], names: ['candidates.view', 'candidates.manage', 'candidates.export'], levels: [view(['candidates.view']), full(['candidates.view', 'candidates.manage', 'candidates.export'], 'Puede consultar, exportar y gestionar candidatos y sus postulaciones.')] },
  ].map(card => ({ ...card, names: card.names.filter(name => permissions.some(p => p.name === name)), levels: card.levels.filter(level => expandNames(level.names).every(name => permissions.some(p => p.name === name))) }));
  areas.push({ id: 'additional', title: 'Accesos adicionales', description: 'Acceso general y funciones que no tienen una tarjeta propia en el menú principal.', cards: extras.filter(card => card.names.length) });
  return areas;
}

export function selectedNames(selected: Set<number>, permissions: Permission[]): Set<string> {
  return new Set(permissions.filter(permission => selected.has(permission.id)).map(permission => permission.name));
}

export function currentLevel(card: AccessCard, selected: Set<number>, permissions: Permission[]): LevelKey | 'access' {
  const names = selectedNames(selected, permissions);
  // Gates are route alternatives (OR), just like PermissionGate and the navbar.
  // Supporting permissions from another screen never imply access to this route.
  if (!card.gates.some(name => names.has(name))) return 'none';
  for (const level of [...card.levels].reverse()) {
    if (level.names.every(name => names.has(name))) return level.key;
  }
  if (card.levels.some(level => level.key === 'view')) return 'view';
  return 'access';
}

export function revoke(selected: Set<number>, removedNames: string[], permissions: Permission[]): Set<number> {
  const names = selectedNames(selected, permissions);
  const removed = new Set(removedNames);
  // Revocation follows only deliberately removed prerequisites, preserving
  // unrelated pre-existing (including incomplete) assignments.
  for (const name of removed) {
    names.delete(name);
    for (const [dependent, dependencies] of Object.entries(DEPENDENCIES)) {
      if (dependencies.includes(name)) removed.add(dependent);
    }
  }
  return new Set([...selected].filter(id => !permissions.some(p => p.id === id && removed.has(p.name))));
}

export function grant(selected: Set<number>, names: string[], permissions: Permission[]): Set<number> {
  const next = new Set(selected);
  for (const name of expandNames(names)) {
    const permission = permissions.find(item => item.name === name);
    if (permission) next.add(permission.id);
  }
  return next;
}

export function applyLevel(card: AccessCard, key: LevelKey, selected: Set<number>, permissions: Permission[]): Set<number> {
  const level = card.levels.find(item => item.key === key);
  if (key !== 'none' && !level) return new Set(selected);
  const wanted = expandNames(level?.names ?? []);
  // Choosing a level controls that level's actions, not alternative entry gates
  // belonging to other modules. Explicit "none" revokes this route's gates too.
  const controlled = key === 'none' ? card.names : [...new Set(card.levels.flatMap(item => item.names))];
  const next = revoke(selected, controlled.filter(name => !wanted.includes(name)), permissions);
  return grant(next, wanted, permissions);
}

export function applyAreaLevel(area: AccessArea, mode: 'none' | 'view' | 'full', selected: Set<number>, permissions: Permission[], role?: string): Set<number> {
  const cards = area.cards.filter(card => !card.roles || card.roles.includes(role ?? ''));
  const wanted = new Set(cards.flatMap(card => {
    const level = mode === 'full' ? card.levels.at(-1) : card.levels.find(item => item.key === 'view');
    return mode === 'none' ? [] : expandNames(level?.names ?? []);
  }));
  // Compute the union first: a later read-only alias must not undo a grant from
  // an earlier card, and group reading must retain its shared entry permissions.
  const removed = [...new Set(cards.flatMap(card => card.names))].filter(name => !wanted.has(name));
  return grant(revoke(selected, removed, permissions), [...wanted], permissions);
}

export function sharedViews(card: AccessCard, areas: AccessArea[]): string[] {
  const grants = expandNames(card.names);
  return areas.flatMap(area => area.cards).filter(other => other.id !== card.id && (other.names.some(name => card.names.includes(name)) || other.gates.some(name => grants.includes(name)))).map(other => other.title);
}

export const LEVEL_LABELS = { none: 'Sin acceso', view: 'Mirar', edit: 'Editar', full: 'Acceso completo', access: 'Con acceso' };
