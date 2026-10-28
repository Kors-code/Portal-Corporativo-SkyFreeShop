import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import ts from 'typescript';

const compile = source => ts.transpileModule(source, { compilerOptions: { target: ts.ScriptTarget.ES2022, module: ts.ModuleKind.ESNext } }).outputText;
const asModule = source => import(`data:text/javascript;base64,${Buffer.from(source).toString('base64')}`);
const { applyAreaLevel, applyLevel, buildAccessAreas, currentLevel, grant, revoke, sharedViews } = await asModule(compile(readFileSync(new URL('../src/modules/users/permissionViews.ts', import.meta.url), 'utf8')));
const navbarSource = compile(readFileSync(new URL('../src/modules/portal/portalModules.ts', import.meta.url), 'utf8'));
const { PORTAL_AREAS } = await asModule(navbarSource.replace('from "lucide-react"', `from ${JSON.stringify(import.meta.resolve('lucide-react'))}`));
const names = ['portal.view', 'panel.view', 'budget.view', 'budget.admin.view', 'budget.manage', 'budget.edit', 'budget.delete', 'budget.close', 'wishlist.view', 'wishlist.create', 'wishlist.edit', 'wishlist.manage', 'budget.commissions.view', 'budget.commissions.manage', 'budget.advisors.view', 'budget.advisors.manage', 'budget.specialists.view', 'budget.specialists.manage', 'commissions.user.view', 'commissions.asesorSpecialist.view', 'commission_profiles.view', 'commission_profiles.manage', 'commission_profiles.my.view', 'imports.create', 'imports.manage', 'visualizations.view', 'inventarios.importes', 'users.view', 'users.manage', 'future.secret'];
names.push('disciplines.create', 'disciplines.lookup', 'disciplines.view', 'disciplines.manage');
const permissions = names.map((name, index) => ({ id: index + 1, name }));
const ids = (...keys) => new Set(permissions.filter(p => keys.includes(p.name)).map(p => p.id));
const areas = buildAccessAreas(PORTAL_AREAS, permissions);
const card = key => areas.flatMap(area => area.cards).find(item => item.id === key);

test('groups and views follow the real navbar registry, including order and labels', () => {
  assert.deepEqual(areas.slice(0, PORTAL_AREAS.length).map(area => area.id), PORTAL_AREAS.map(area => area.id));
  for (const area of PORTAL_AREAS) assert.deepEqual(areas.find(item => item.id === area.id).cards.map(item => [item.id, item.title, item.href]), area.modules.map(item => [item.id, item.title, item.href]));
  assert.equal(areas.find(area => area.id === 'mi-espacio').cards.some(item => item.id === 'mis-comisiones-especialista'), true);
  assert.equal(areas.find(area => area.id === 'comercial').cards.some(item => item.id === 'mis-comisiones-especialista'), false);
});

test('discipline generation and exact-id lookup never grant the general history or deletion', () => {
  const generated = applyLevel(card('disciplina-positiva'), 'full', ids(), permissions);
  const lookup = applyLevel(card('consulta-disciplina'), 'view', generated, permissions);
  assert.deepEqual(lookup, ids('disciplines.create', 'disciplines.lookup'));
  assert.equal(currentLevel(card('historial-disciplinas'), lookup, permissions), 'none');
});

test('budget levels separate viewing, editing, deletion and closing', () => {
  const result = applyLevel(card('presupuestos'), 'view', ids('future.secret'), permissions);
  assert.deepEqual(result, ids('future.secret', 'budget.admin.view'));
  assert.equal(card('presupuestos').levels.some(level => level.key === 'edit'), true);
  assert.deepEqual(applyLevel(card('presupuestos'), 'edit', result, permissions), ids('future.secret', 'budget.admin.view', 'budget.edit'));
  const full = applyLevel(card('presupuestos'), 'full', result, permissions);
  assert.deepEqual(full, ids('future.secret', 'budget.admin.view', 'budget.edit', 'budget.delete', 'budget.close'));
  assert.deepEqual(applyLevel(card('presupuestos'), 'view', full, permissions), result);
});

test('personal specialist view grants required data without granting the advisor overview', () => {
  const result = applyLevel(card('mis-comisiones-especialista'), 'view', ids(), permissions);
  assert.deepEqual(result, ids('commissions.asesorSpecialist.view'));
  assert.equal(currentLevel(card('presupuestos'), result, permissions), 'none');
  assert.equal(currentLevel(card('desempeno-asesores'), result, permissions), 'none');
  assert.equal(sharedViews(card('mis-comisiones-especialista'), areas).includes('Desempeño de asesores'), false);
});

test('cards sharing an existing permission reflect changes together', () => {
  const result = applyLevel(card('catalogo'), 'full', ids(), permissions);
  assert.equal(currentLevel(card('carga-inventario'), result, permissions), 'full');
  assert.equal(currentLevel(card('catalogo'), result, permissions), 'full');
  assert.equal(currentLevel(card('catalogo'), applyLevel(card('carga-inventario'), 'none', result, permissions), permissions), 'none');
});

test('revocation follows prerequisites but preserves unrelated assignments and original state', () => {
  const original = grant(ids('future.secret', 'users.manage'), ['budget.edit'], permissions);
  const result = revoke(original, ['budget.admin.view'], permissions);
  assert.deepEqual(result, ids('future.secret', 'users.manage'));
  assert.equal(original.has([...ids('budget.admin.view')][0]), true);
});

test('actions without the route entry permission neither grant entry nor rewrite assignments', () => {
  const original = ids('budget.edit');
  assert.equal(currentLevel(card('presupuestos'), original, permissions), 'none');
  assert.equal(original.size, 1);
});

test('shared entry alternatives count as normal access without granting missing actions', () => {
  const selected = ids('budget.commissions.manage', 'budget.commissions.view');
  assert.equal(currentLevel(card('reglas-comision'), selected, permissions), 'access');
  assert.equal(currentLevel(card('categorias-comision'), selected, permissions), 'access');
  assert.equal(currentLevel(card('comisionables'), selected, permissions), 'view');
  assert.equal(currentLevel(card('especializados-admin'), selected, permissions), 'access');
  assert.deepEqual(selected, ids('budget.commissions.manage', 'budget.commissions.view'));
  assert.equal(currentLevel(card('reglas-comision'), ids('commission_profiles.view'), permissions), 'none');
});

test('extra shared actions do not turn a normal view level into a custom combination', () => {
  const selected = ids('wishlist.view', 'wishlist.create', 'wishlist.edit');
  assert.equal(currentLevel(card('wish-list'), selected, permissions), 'edit');
  assert.equal(currentLevel(card('admin-wish-list'), selected, permissions), 'none');
});

test('choosing a view preserves alternative gates used by other routes', () => {
  const original = grant(ids(), ['budget.commissions.manage'], permissions);
  const next = applyLevel(card('comisionables'), 'view', original, permissions);
  assert.equal(next.has([...ids('budget.commissions.manage')][0]), true);
  assert.equal(currentLevel(card('desempeno-asesores'), next, permissions), 'view');
});

test('group shortcuts apply the union once and cannot undo their own shared permissions', () => {
  const area = areas.find(item => item.id === 'comercial');
  const full = applyAreaLevel(area, 'full', ids('future.secret'), permissions, 'seller');
  assert.equal(full.has([...ids('budget.commissions.manage')][0]), true);
  assert.equal(full.has([...ids('budget.advisors.manage')][0]), true);
  assert.equal(full.has([...ids('budget.specialists.manage')][0]), true);
  assert.equal(full.has([...ids('wishlist.manage')][0]), true);
  assert.equal(currentLevel(card('categorias-comision'), full, permissions), 'full');
  assert.equal(currentLevel(card('especializados-admin'), full, permissions), 'full');
  const read = applyAreaLevel(area, 'view', full, permissions, 'seller');
  assert.equal(currentLevel(card('desempeno-asesores'), read, permissions), 'view');
  assert.equal(currentLevel(card('comisionables'), read, permissions), 'view');
  assert.equal(currentLevel(card('wish-list'), read, permissions), 'view');
  assert.equal(currentLevel(card('categorias-comision'), read, permissions), 'none');
  assert.deepEqual(applyAreaLevel(area, 'none', full, permissions, 'seller'), ids('future.secret', 'panel.view', 'budget.advisors.view', 'budget.specialists.view'));
});

test('redundant read-only route alternatives do not incorrectly label a normal read level as custom', () => {
  const selected = grant(ids(), ['commission_profiles.view', 'budget.commissions.view'], permissions);
  assert.equal(currentLevel(card('comisionables'), selected, permissions), 'view');
});

test('missing capabilities disable a level rather than silently granting a partial level', () => {
  const limited = permissions.filter(permission => permission.name !== 'budget.close');
  const limitedCard = buildAccessAreas(PORTAL_AREAS, limited).flatMap(area => area.cards).find(item => item.id === 'presupuestos');
  assert.deepEqual(limitedCard.levels.map(level => level.key), ['view', 'edit']);
});

test('only access administration retains an explicit Super Admin role restriction', () => {
  assert.equal(card('tablero-inventario').roles, undefined);
  assert.deepEqual(card('roles-permisos').roles, ['super_admin']);
});

test('revoking an obsolete budget.view no longer breaks personal views', () => {
  const selected = grant(ids('budget.view'), ['commissions.asesorSpecialist.view'], permissions);
  assert.equal(currentLevel(card('mis-comisiones-especialista'), revoke(selected, ['budget.view'], permissions), permissions), 'view');
});

test('wishlist read is read-only and editing is explicit', () => {
  assert.deepEqual(applyLevel(card('wish-list'), 'view', ids(), permissions), ids('wishlist.view'));
  assert.deepEqual(applyLevel(card('wish-list'), 'edit', ids(), permissions), ids('wishlist.view', 'wishlist.create'));
});

test('reporting wishes is not a partial administrative grant and survives revoking administration', () => {
  const reporting = ids('wishlist.view', 'wishlist.create');
  assert.equal(currentLevel(card('admin-wish-list'), reporting, permissions), 'none');
  assert.deepEqual(applyLevel(card('admin-wish-list'), 'none', reporting, permissions), reporting);
  const admin = applyLevel(card('admin-wish-list'), 'full', reporting, permissions);
  assert.equal(currentLevel(card('admin-wish-list'), admin, permissions), 'full');
  assert.deepEqual(applyLevel(card('admin-wish-list'), 'none', admin, permissions), reporting);
});
