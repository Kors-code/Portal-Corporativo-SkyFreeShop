import { useEffect, useMemo, useRef, useState } from 'react';
import { Save, Search, Users, Shield, ChevronDown, Eye, Pencil, KeyRound, LockKeyhole } from 'lucide-react';
import { PORTAL_AREAS } from '../../portal/portalModules';
import { applyAreaLevel, applyLevel, buildAccessAreas, currentLevel, expandNames, grant, LEGACY_BUDGET_PERMISSIONS, LEVEL_LABELS, revoke, sharedViews, type AccessCard, type AccessArea, type LevelKey, type Permission } from '../permissionViews';

type User = { id: number; name: string; email?: string; role?: string };
type RawUser = Omit<User, 'role'> & { role?: string | { name?: string } | null };
const normalize = (value: string) => value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
const sameSet = (a: Set<number>, b: Set<number>) => a.size === b.size && [...a].every(id => b.has(id));

export default function AdminPermissionsPanel() {
  const [profiles, setProfiles] = useState<Record<string, { label: string; match: string[] }>>({});
  const [permissions, setPermissions] = useState<Permission[]>([]);
  const [users, setUsers] = useState<User[]>([]);
  const [user, setUser] = useState<User | null>(null);
  const [selected, setSelected] = useState<Set<number>>(new Set());
  const [saved, setSaved] = useState<Set<number>>(new Set());
  const [inherited, setInherited] = useState<Set<number>>(new Set());
  const [loading, setLoading] = useState(true);
  const [loadingUser, setLoadingUser] = useState(false);
  const [saving, setSaving] = useState(false);
  const [message, setMessage] = useState('');
  const [search, setSearch] = useState('');
  const [roleFilter, setRoleFilter] = useState('all');
  const [viewSearch, setViewSearch] = useState('');
  const [areaId, setAreaId] = useState('comercial');
  const [expanded, setExpanded] = useState<Set<string>>(new Set());
  const version = useRef(0);
  const dirty = !sameSet(selected, saved);
  const busy = loading || loadingUser || saving || !user;
  const effective = new Set([...selected, ...inherited]);
  const original = new Set([...saved, ...inherited]);
  const areas = useMemo(() => buildAccessAreas(PORTAL_AREAS, permissions), [permissions]);
  const area = areas.find(item => item.id === areaId) ?? areas[0];
  const allCards = areas.flatMap(item => item.cards);
  const changedCards = user ? allCards.filter(card => currentLevel(card, effective, permissions) !== currentLevel(card, original, permissions)) : [];
  const unassigned = permissions.filter(permission => !allCards.some(card => expandNames(card.names).includes(permission.name)));
  const visibleUsers = users.filter(item => normalize(`${item.name} ${item.email ?? ''}`).includes(normalize(search)) && (roleFilter === 'all' || item.role === roleFilter));

  useEffect(() => {
    const controller = new AbortController();
    async function load() {
      try {
        const responses = await Promise.all([
          fetch('/api/v1/permissions', { credentials: 'include', signal: controller.signal }),
          fetch('/api/v1/admin/users-with-permissions', { credentials: 'include', signal: controller.signal }),
          fetch('/api/v1/permissions/profiles', { credentials: 'include', signal: controller.signal }),
        ]);
        if (responses.some(response => !response.ok)) throw new Error('No fue posible cargar usuarios y permisos. Recarga la página para reintentar.');
        const [permissionData, userData, profileData] = await Promise.all(responses.map(response => response.json()));
        if (controller.signal.aborted) return;
        setProfiles(profileData);
        setPermissions(permissionData.data ?? permissionData.permissions ?? permissionData);
        const list: RawUser[] = userData.data ?? userData.users ?? userData;
        setUsers(list.map(item => ({ ...item, role: typeof item.role === 'string' ? item.role : item.role?.name ?? '' })));
      } catch (error) {
        if (!controller.signal.aborted) setMessage(error instanceof Error ? error.message : 'Error cargando datos.');
      } finally {
        if (!controller.signal.aborted) setLoading(false);
      }
    }
    void load();
    return () => controller.abort();
  }, []);

  useEffect(() => {
    if (!dirty) return;
    const protect = (event: BeforeUnloadEvent) => { event.preventDefault(); event.returnValue = ''; };
    window.addEventListener('beforeunload', protect);
    return () => window.removeEventListener('beforeunload', protect);
  }, [dirty]);

  async function chooseUser(nextUser: User) {
    if (saving || user?.id === nextUser.id) return;
    if (dirty && !window.confirm('¿Descartar los cambios pendientes y cambiar de persona?')) return;
    const request = ++version.current;
    setUser(nextUser);
    setSelected(new Set());
    setSaved(new Set());
    setInherited(new Set());
    setExpanded(new Set());
    setMessage('');
    setLoadingUser(true);
    try {
      const response = await fetch(`/api/v1/users/${nextUser.id}/permissions`, { credentials: 'include' });
      if (!response.ok) throw new Error('No fue posible cargar los permisos. Selecciona de nuevo la persona para reintentar.');
      const data = await response.json();
      if (!Array.isArray(data.user_permissions)) throw new Error('La respuesta no contiene los permisos individuales. No se habilitó la edición.');
      if (request !== version.current) return;
      const ids = new Set<number>(data.user_permissions.map((p: Permission) => Number(p.id)));
      setSelected(ids);
      setSaved(new Set(ids));
      setInherited(new Set<number>((data.role_permissions ?? []).map((p: Permission) => Number(p.id))));
    } catch (error) {
      if (request !== version.current) return;
      setUser(null);
      setMessage(error instanceof Error ? error.message : 'Error cargando permisos.');
    } finally {
      if (request === version.current) setLoadingUser(false);
    }
  }

  function setLevel(card: AccessCard, level: LevelKey) {
    setSelected(previous => applyLevel(card, level, previous, permissions));
  }

  function togglePermission(permission: Permission) {
    setSelected(previous => previous.has(permission.id) ? revoke(previous, [permission.name], permissions) : grant(previous, [permission.name], permissions));
  }

  function applyArea(target: AccessArea, mode: 'none' | 'view' | 'full') {
    setSelected(previous => applyAreaLevel(target, mode, previous, permissions, user?.role));
  }

  function applyPreset(key: string) {
    const preset = profiles[key];
    if (!preset) return;
    const names = permissions.filter(permission => preset.match.some(pattern => pattern === '*' || (pattern.endsWith('*') ? permission.name.startsWith(pattern.slice(0, -1)) : permission.name === pattern))).map(permission => permission.name);
    setSelected(grant(new Set(), names, permissions));
    setMessage('Plantilla aplicada a todos los módulos. No cambia el rol. Revisa la selección antes de guardar.');
  }

  async function save() {
    if (busy || !user || !dirty) return;
    setSaving(true);
    setMessage('');
    const snapshot = new Set(selected);
    try {
      const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
      const response = await fetch(`/api/v1/users/${user.id}/permissions`, {
        method: 'POST', credentials: 'include',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
        body: JSON.stringify({ permissions: [...snapshot], replace: true }),
      });
      if (!response.ok) throw new Error(response.status === 419 ? 'La sesión expiró. Inicia sesión de nuevo antes de guardar.' : 'No se guardaron los permisos. Los cambios siguen aquí para reintentar.');
      setSaved(snapshot);
      setMessage('Permisos guardados correctamente.');
    } catch (error) {
      setMessage(error instanceof Error ? error.message : 'Error guardando permisos.');
    } finally {
      setSaving(false);
    }
  }

  const permissionCheckbox = (permission: Permission) => <label key={permission.id} className="flex items-start gap-2 rounded-lg border bg-white p-2 text-xs">
    <input type="checkbox" className="mt-0.5 h-4 w-4" disabled={inherited.has(permission.id) || (LEGACY_BUDGET_PERMISSIONS.includes(permission.name) && !selected.has(permission.id))} checked={effective.has(permission.id)} onChange={() => togglePermission(permission)} />
    <span className="min-w-0 break-all"><code>{permission.name}</code>{inherited.has(permission.id) && <span className="block text-amber-700">Heredado del rol</span>}{LEGACY_BUDGET_PERMISSIONS.includes(permission.name) && <span className="block text-slate-500">Histórico. Las rutas nuevas usan las tarjetas actuales.</span>}</span>
  </label>;

  return <div className="min-h-screen bg-gray-50 p-3 sm:p-6">
    <div className="mx-auto max-w-7xl">
      <header className="mb-5"><h1 className="flex items-center gap-3 text-2xl font-bold text-slate-900"><Shield className="h-6 w-6 text-emerald-600" /> Administración de permisos</h1><p className="mt-2 text-sm text-slate-500">Los mismos grupos y vistas del menú. Selecciona una persona y elige qué puede hacer en cada vista.</p></header>
      {message && <div role="status" className="mb-4 rounded-lg border border-blue-200 bg-blue-50 p-3 text-sm text-blue-900">{message}</div>}
      <div className="grid gap-5 lg:grid-cols-12">
        <aside className="rounded-xl border bg-white p-4 lg:col-span-3">
          <h2 className="mb-4 flex items-center gap-2 font-semibold"><Users className="h-4 w-4" /> Personas ({visibleUsers.length})</h2>
          <div className="relative mb-3"><Search className="absolute left-3 top-3 h-4 w-4 text-slate-400" /><input aria-label="Buscar usuario" placeholder="Buscar persona…" value={search} onChange={event => setSearch(event.target.value)} className="w-full rounded-lg border py-2 pl-9 pr-3 text-sm" /></div>
          <select aria-label="Filtrar por rol" value={roleFilter} onChange={event => setRoleFilter(event.target.value)} className="mb-3 w-full rounded-lg border p-2 text-sm"><option value="all">Todos los roles</option>{[...new Set(users.map(item => item.role).filter(Boolean))].sort().map(role => <option key={role} value={role}>{role}</option>)}</select>
          <div className="max-h-[65vh] space-y-2 overflow-auto">{loading ? <p className="text-sm text-slate-500">Cargando…</p> : !visibleUsers.length ? <p className="text-sm text-slate-500">No hay personas para esta búsqueda.</p> : visibleUsers.map(item => <button key={item.id} disabled={saving} aria-pressed={item.id === user?.id} onClick={() => void chooseUser(item)} className={`w-full rounded-lg border p-3 text-left disabled:opacity-50 ${item.id === user?.id ? 'border-emerald-300 bg-emerald-50' : 'hover:bg-gray-50'}`}><span className="block truncate text-sm font-semibold">{item.name}</span><span className="block truncate text-xs text-slate-500">{item.email}</span><span className="mt-1 block text-xs text-slate-500">{item.role || 'Sin rol'}</span></button>)}</div>
        </aside>
        <main className="min-w-0 space-y-4 lg:col-span-9">
          <div className="flex flex-wrap items-center justify-between gap-3 rounded-xl border bg-white p-4">
            <div><h2 className="font-semibold">{user?.name ?? 'Selecciona una persona'}</h2><p className="mt-1 text-xs text-slate-500">{loadingUser ? 'Cargando permisos…' : dirty ? 'Cambios pendientes de guardar' : user ? 'Sin cambios pendientes' : 'La edición se habilita al cargar sus permisos.'}</p></div>
            <div className="flex gap-2"><button disabled={busy || !dirty} onClick={() => setSelected(new Set(saved))} className="rounded-lg border px-3 py-2 text-sm disabled:opacity-40">Descartar</button><button disabled={busy || !dirty} onClick={() => void save()} className="flex items-center gap-2 rounded-lg bg-emerald-600 px-4 py-2 text-sm text-white disabled:opacity-40"><Save className="h-4 w-4" />{saving ? 'Guardando…' : 'Guardar cambios'}</button></div>
          </div>
          {dirty && <details className="rounded-xl border border-slate-200 bg-slate-50 p-3 text-sm text-slate-700"><summary className="cursor-pointer font-medium">Vistas que reflejan estos permisos ({changedCards.length})</summary><p className="mt-2 text-xs">Un permiso compartido habilita las rutas que lo aceptan, también en otros grupos. Esto es normal. Los cambios se aplican al guardar.</p><ul className="mt-2 space-y-1">{changedCards.map(card => <li key={card.id}>{card.title}: {LEVEL_LABELS[currentLevel(card, original, permissions)]} → {LEVEL_LABELS[currentLevel(card, effective, permissions)]}</li>)}</ul>{!changedCards.length && <p className="mt-2 text-xs">Se modificaron acciones específicas. Puedes revisarlas en el detalle de permisos.</p>}</details>}
          <fieldset disabled={busy} className="min-w-0 space-y-4 disabled:opacity-50">
            {inherited.size > 0 && <p className="rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">Los niveles incluyen permisos heredados del rol. Esos permisos no se pueden revocar desde esta asignación individual.</p>}
            <details className="rounded-xl border bg-white p-3"><summary className="cursor-pointer text-sm font-medium">Plantillas por rol</summary><p className="my-3 text-xs text-slate-500">Se cargan del backend y reemplazan la selección de todos los grupos. No cambian el rol. Super Admin completo requiere ese rol en la cuenta.</p><div className="flex flex-wrap gap-2">{Object.entries(profiles).map(([key, preset]) => <button key={key} disabled={key === 'super_admin' && user?.role !== 'super_admin'} onClick={() => applyPreset(key)} className="rounded-lg border px-3 py-2 text-left text-xs hover:bg-gray-50">{preset.label}</button>)}</div></details>
            <div className="grid gap-4 md:grid-cols-[170px_minmax(0,1fr)]">
              <nav aria-label="Grupos de la navbar" className="space-y-2 self-start rounded-xl border bg-white p-3"><h3 className="px-2 py-1 text-xs font-semibold uppercase tracking-wide text-slate-400">Grupos del menú</h3>{areas.map(item => <button key={item.id} aria-pressed={item.id === area.id} onClick={() => { setAreaId(item.id); setViewSearch(''); }} className={`w-full rounded-lg px-3 py-3 text-left text-sm ${item.id === area.id ? 'bg-emerald-50 font-semibold text-emerald-800' : 'hover:bg-gray-50'}`}><span className="block">{item.title}</span><span className="mt-1 block text-xs font-normal text-slate-500">{item.cards.length} vistas</span></button>)}</nav>
              <section className="min-w-0 space-y-4">
                <div className="rounded-xl border bg-white p-4"><h3 className="text-lg font-semibold">{area.title}</h3><p className="mt-1 text-sm text-slate-500">{area.description}</p><div className="my-4 flex flex-wrap gap-2"><button onClick={() => applyArea(area, 'view')} className="rounded-lg border px-3 py-2 text-xs hover:bg-gray-50">Solo lectura del grupo</button><button onClick={() => applyArea(area, 'full')} className="rounded-lg border px-3 py-2 text-xs hover:bg-gray-50">Todos los accesos del grupo</button><button onClick={() => applyArea(area, 'none')} className="rounded-lg border px-3 py-2 text-xs hover:bg-gray-50">Quitar accesos del grupo</button></div><input aria-label="Buscar vista" placeholder="Buscar una vista de este grupo…" value={viewSearch} onChange={event => setViewSearch(event.target.value)} className="w-full rounded-lg border p-2 text-sm" /><p className="mt-3 text-xs leading-relaxed text-slate-500">Los atajos afectan todo el grupo, aunque filtres. Acceso completo incluye las acciones administrativas de esa vista. Editar aparece únicamente cuando se puede separar de esas acciones.</p></div>
                <div className="grid gap-4 xl:grid-cols-2">
                  {area.cards.filter(card => normalize(`${card.title} ${card.description}`).includes(normalize(viewSearch))).map(card => {
                    const level = currentLevel(card, effective, permissions);
                    const restricted = card.roles && !card.roles.includes(user?.role ?? '');
                    const linked = sharedViews(card, areas);
                    const open = expanded.has(card.id);
                    const description = level === 'none' ? 'No tiene el permiso de entrada a esta ruta.' : level === 'access' ? 'Puede entrar a esta ruta con sus permisos actuales. Cada acción requiere su permiso específico; no se añaden permisos automáticamente.' : card.levels.find(item => item.key === level)?.description;
                    return <article key={card.id} className={`min-w-0 self-start rounded-xl border bg-white ${level !== 'none' ? 'border-emerald-200' : 'border-gray-200'}`}>
                      <div className="p-4"><div className="flex items-start justify-between gap-2"><h4 className="font-semibold text-slate-900">{card.title}</h4>{level === 'access' && <span className="rounded-full bg-emerald-50 px-2 py-1 text-[10px] text-emerald-800">Con acceso</span>}</div><p className="mt-1 min-h-8 text-xs leading-relaxed text-slate-500">{card.description}</p>
                        <div role="group" aria-label={`Acceso a ${card.title}`} className="mt-4 flex flex-wrap gap-1.5">{(['none', ...card.levels.map(item => item.key)] as LevelKey[]).map(key => {
                          const Icon = key === 'none' ? LockKeyhole : key === 'view' ? Eye : key === 'edit' ? Pencil : KeyRound;
                          return <button key={key} aria-pressed={level === key} disabled={Boolean(restricted)} onClick={() => setLevel(card, key)} className={`flex items-center gap-1 rounded-lg border px-2.5 py-2 text-xs transition disabled:opacity-40 ${level === key ? 'border-emerald-600 bg-emerald-600 font-semibold text-white' : 'text-slate-600 hover:bg-gray-50'}`}><Icon className="h-3 w-3" />{LEVEL_LABELS[key]}</button>;
                        })}</div>
                        <p className="mt-3 text-xs leading-relaxed text-slate-600">{description}</p>
                        {restricted && <p className="mt-3 rounded-lg bg-amber-50 p-2 text-xs text-amber-900">Para abrir esta vista necesita uno de estos roles: {card.roles?.join(', ')}. El nivel de permisos por sí solo no habilita el acceso.</p>}
                        {!card.levels.length && <p className="mt-2 text-xs text-slate-500">No hay niveles configurables con los permisos disponibles.</p>}
                        {linked.length > 0 && <p className="mt-3 border-t pt-2 text-[11px] leading-relaxed text-slate-500">Comparte accesos con: {linked.join(', ')}. Sus tarjetas se actualizan juntas cuando corresponde.</p>}
                      </div>
                      <button aria-expanded={open} onClick={() => setExpanded(previous => { const next = new Set(previous); if (next.has(card.id)) next.delete(card.id); else next.add(card.id); return next; })} className="flex w-full items-center justify-between border-t px-4 py-2 text-xs text-slate-500">Detalle de permisos<ChevronDown className={`h-3.5 w-3.5 ${open ? 'rotate-180' : ''}`} /></button>
                      {open && <div className="space-y-2 border-t bg-gray-50 p-3"><p className="text-xs text-slate-500">Los periodos mínimos se habilitan automáticamente al tener una función de Presupuesto. Los permisos compartidos pueden seguir activos al quitar una vista.</p>{permissions.filter(permission => expandNames(card.names).includes(permission.name)).map(permissionCheckbox)}</div>}
                    </article>;
                  })}
                </div>
                {!area.cards.some(card => normalize(`${card.title} ${card.description}`).includes(normalize(viewSearch))) && <p className="rounded-xl border bg-white p-5 text-sm text-slate-500">No hay vistas para esta búsqueda.</p>}
              </section>
            </div>
            <details className="rounded-xl border border-dashed bg-white p-4"><summary className="cursor-pointer text-sm font-medium">Permisos adicionales y detalle técnico</summary><p className="my-3 text-xs text-slate-500">Permisos sin vista propia: {unassigned.length}. Aquí se conserva el acceso a todos los permisos existentes; cambiar un requisito puede afectar varias tarjetas.</p><div className="grid gap-2 sm:grid-cols-2">{permissions.map(permissionCheckbox)}</div></details>
          </fieldset>
        </main>
      </div>
    </div>
  </div>;
}
