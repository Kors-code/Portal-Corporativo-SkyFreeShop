import React, { useEffect, useRef, useState } from 'react';
import api from '../../../api/axios';
import { hasPermission } from '../../../auth/auth';
import { X, UserPlus, Users } from 'lucide-react';
import { isAxiosError } from 'axios';

type ManagedUser = {
  id: number;
  name: string;
  email: string;
  username: string;
  seller_code?: string | null;
  role: string;
};
type ManagedUserInput = Partial<Omit<ManagedUser, 'id'>> & { id?: number | string; roles?: string[] | string };

export default function UsersManager() {
  const [loading, setLoading] = useState(true);
  const canManage = hasPermission('users.manage');
  const dialogRef = useRef<HTMLFormElement>(null);
  const [roleOptions, setRoleOptions] = useState<Array<{ name: string; label: string; description: string }>>([]);
  const roleLabels = Object.fromEntries(roleOptions.map(option => [option.name, option.label]));
  const [users, setUsers] = useState<ManagedUser[]>([]);
  const [search, setSearch] = useState('');
  const [page, setPage] = useState(1);
  const [perPage] = useState(50);

  // modal state
  const [showModal, setShowModal] = useState(false);
  const [editingUser, setEditingUser] = useState<ManagedUser | null>(null);
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const [submitting, setSubmitting] = useState(false);
  const [message, setMessage] = useState<string | null>(null);

  useEffect(() => {
    if (!showModal) return;
    const previous = document.activeElement as HTMLElement | null;
    const overflow = document.body.style.overflow;
    document.body.style.overflow = 'hidden';
    dialogRef.current?.querySelector<HTMLInputElement>('input')?.focus();
    const onKey = (event: KeyboardEvent) => {
      if (event.key === 'Escape' && !submitting) setShowModal(false);
      if (event.key !== 'Tab') return;
      const elements = dialogRef.current?.querySelectorAll<HTMLElement>('input:not(:disabled), button:not(:disabled)');
      if (!elements?.length) return;
      const first = elements[0], last = elements[elements.length - 1];
      if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
      else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
    };
    document.addEventListener('keydown', onKey);
    return () => { document.body.style.overflow = overflow; document.removeEventListener('keydown', onKey); previous?.focus(); };
  }, [showModal, submitting]);

  const [form, setForm] = useState({
    name: '',
    email: '',
    username: '',
    password: '',
    seller_code: '',
    role: 'seller',
  });

  useEffect(() => {
    loadUsers();
    // eslint-disable-next-line
  }, [page]);

  function normalizeUser(u: ManagedUserInput): ManagedUser {
    return {
      id: Number(u.id),
      name: u.name ?? '',
      email: u.email ?? '',
      username: u.username ?? '',
      seller_code: u.seller_code ?? null,
      role: u.role ?? (u.roles ? (Array.isArray(u.roles) ? u.roles[0] : u.roles) : ''),
    };
  }

  async function loadUsers() {
    setLoading(true);
    try {
      const res = await api.get('/manage/users', {
        params: { search, page, per_page: perPage }
      });
      const resData = res.data;

      // lista robusta: soporta { data: [...] } (paginado) o array simple
      const list = resData?.data ?? (Array.isArray(resData) ? resData : []);
      // console.log('raw users list', list);

      const normalized = (list as ManagedUserInput[]).map(u => normalizeUser(u));
      setUsers(normalized);
      setRoleOptions(resData.role_options ?? []);
    } catch (e) {
      console.error('Error loading users', e);
      setUsers([]);
    } finally {
      setLoading(false);
    }
  }

  function openCreate() {
    setEditingUser(null);
    setForm({ name:'', email:'', username:'', password:'', seller_code:'', role: 'seller' });
    setErrors({});
    setMessage(null);
    setShowModal(true);
  }

  function openEdit(u: ManagedUser) {
    setEditingUser(u);
    setForm({
      name: u.name || '',
      email: u.email || '',
      username: u.username || '',
      password: '',
      seller_code: u.seller_code || '',
      role: u.role || 'seller',
    });
    setErrors({});
    setMessage(null);
    setShowModal(true);
  }

  function setField<K extends keyof typeof form>(key: K, value: (typeof form)[K]) {
    setForm(prev => ({ ...prev, [key]: value }));
  }

  async function submitForm(e: React.FormEvent) {
    e.preventDefault();
    if (!canManage || submitting) return;
    setErrors({});
    setSubmitting(true);
    setMessage(null);

    try {
      if (editingUser) {
        // update
        const payload: Partial<typeof form> = {
          name: form.name,
          email: form.email,
          username: form.username,
          seller_code: form.seller_code,
          role: form.role,
        };
        if (form.password) payload.password = form.password;

        const res = await api.put(`/manage/users/${editingUser.id}`, payload);
        const rawUpdated = res.data?.user ?? res.data ?? payload;
        const updated = normalizeUser(rawUpdated);

        setUsers(prev => prev.map(u => u.id === editingUser.id ? updated : u));
        setMessage('Usuario actualizado correctamente.');
      } else {
        // create
        const payload = {
          name: form.name,
          email: form.email,
          username: form.username,
          password: form.password,
          seller_code: form.seller_code,
          role: form.role
        };
        const res = await api.post('/manage/users', payload);
        const rawNew = res.data?.user ?? res.data ?? null;
        if (rawNew) {
          const newUser = normalizeUser(rawNew);
          setUsers(prev => [newUser, ...prev]);
        }
        setMessage('Usuario creado correctamente.');
      }

      setShowModal(false);
    } catch (err: unknown) {
      console.error(err);
      const resp = isAxiosError<{ errors?: Record<string, string[]>; message?: string }>(err) ? err.response?.data : undefined;
      if (resp && resp.errors) {
        setErrors(resp.errors);
      } else if (resp && resp.message) {
        setErrors({ general: [String(resp.message)] });
      } else {
        setErrors({ general: ['Error inesperado. Revisa la consola.'] });
      }
    } finally {
      setSubmitting(false);
    }
  }

  async function deleteUser(id: number) {
    const confirmDelete = window.confirm('¿Seguro que deseas eliminar este usuario?');
    if (!confirmDelete) return;

    try {
      await api.delete(`/manage/users/${id}`);
      setUsers(prev => prev.filter(u => u.id !== id));
      setMessage('Usuario eliminado correctamente.');
    } catch (err) {
      console.error(err);
      alert('Error eliminando usuario');
    }
  }

  return (
    <div className="p-4 max-w-5xl mx-auto">
      <div className="flex items-center justify-between mb-4">
        <div><h2 className="flex items-center gap-2 text-2xl font-semibold"><Users className="h-6 w-6 text-[#840028]" />Usuarios de presupuesto</h2><p className="mt-2 max-w-xl text-sm text-slate-500">Cuentas para consultar ventas y trabajar en el portal. Los accesos adicionales se asignan desde Roles y permisos.</p></div>
        <div className="flex gap-2">
          {canManage && <button onClick={openCreate} disabled={!roleOptions.length} className="flex items-center gap-2 whitespace-nowrap rounded-xl bg-[#840028] px-4 py-2.5 text-sm font-semibold text-white shadow disabled:opacity-50"><UserPlus className="h-4 w-4" />Nuevo usuario</button>}
        </div>
      </div>

      {message && (
        <div className="mb-4 px-4 py-2 bg-green-100 text-green-800 rounded">{message}</div>
      )}

      <div className="mb-3 flex gap-2">
        <input
          placeholder="Buscar por nombre, email o seller code"
          value={search}
          onChange={(e)=>setSearch(e.target.value)}
          className="border px-3 py-2 rounded flex-1"
        />
        <button onClick={() => { setPage(1); loadUsers(); }} className="px-4 py-2 bg-gray-200 rounded">Buscar</button>
      </div>

      <div className="bg-white rounded shadow overflow-x-auto">
        <table className="w-full text-sm">
          <thead className="bg-gray-100">
            <tr>
              <th className="p-3 text-left">Nombre</th>
              <th className="p-3 text-left">Email</th>
              <th className="p-3 text-left">Username</th>
              <th className="p-3 text-left">Seller code</th>
              <th className="p-3 text-left">Rol</th>
              <th className="p-3 text-right">Acciones</th>
            </tr>
          </thead>
          <tbody>
            {loading ? (
              <tr><td colSpan={6} className="p-4 text-center text-gray-500">Cargando…</td></tr>
            ) : users.length === 0 ? (
              <tr><td colSpan={6} className="p-4 text-center text-gray-500">No hay usuarios</td></tr>
            ) : users.map((u) => (
              <tr key={u.id} className="border-t hover:bg-slate-50">
                <td className="p-3">{u.name}</td>
                <td className="p-3">{u.email}</td>
                <td className="p-3">{u.username || '—'}</td>
                <td className="p-3">{u.seller_code || '—'}</td>
                <td className="p-3">
                  <span className={
                    `px-2 py-1 rounded text-xs font-semibold ${
                      u.role === 'seller' ? 'bg-blue-100 text-blue-800' :
                      u.role === 'lider' ? 'bg-yellow-100 text-yellow-800' :
                      'bg-gray-100 text-gray-700'
                    }`
                  }>{roleLabels[u.role] ?? `${u.role} · anterior`}</span>
                </td>
                <td className="p-3 text-right space-x-2">
                  {canManage && <><button
                    onClick={()=>openEdit(u)}
                    className="px-3 py-1 bg-blue-600 text-white rounded hover:bg-blue-700"
                  >
                    Editar
                  </button>

                  <button
                    onClick={()=>deleteUser(u.id)}
                    className="px-3 py-1 bg-red-600 text-white rounded hover:bg-red-700"
                  >
                    Eliminar
                  </button>
                  </>}
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>

      {/* Modal */}
      {showModal && (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4">
          <div className="absolute inset-0 bg-slate-900/45 backdrop-blur-sm" onClick={()=>{ if (!submitting) setShowModal(false); }} />

          <form ref={dialogRef} role="dialog" aria-modal="true" aria-labelledby="user-dialog-title" aria-describedby="user-dialog-description" onSubmit={submitForm} className="relative z-10 max-h-[90dvh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl sm:p-8">
            <div className="flex items-start justify-between gap-4"><div><p className="mb-1 text-[10px] font-bold uppercase tracking-widest text-[#840028]">Usuarios de presupuesto</p><h3 id="user-dialog-title" className="text-xl font-bold">{editingUser ? 'Editar usuario' : 'Crear usuario'}</h3></div><button type="button" aria-label="Cerrar formulario" disabled={submitting} onClick={() => setShowModal(false)} className="rounded-lg p-2 text-slate-400 hover:bg-slate-100"><X className="h-5 w-5" /></button></div>
            <p id="user-dialog-description" className="mb-5 mt-2 text-sm text-slate-500">Elige su rol base. Los permisos de cada módulo se asignan por separado.</p>

            {errors.general && <div className="text-red-700 mb-2">{errors.general.join(' ')}</div>}

            <div className="grid gap-4 sm:grid-cols-2"><label className="block text-sm">
              Nombre
              <input
                className="w-full border px-3 py-2 mt-1 rounded"
                value={form.name}
                required
                onChange={(e)=>setField('name', e.target.value)}
                />
              {errors.name && <div className="text-xs text-red-600 mt-1">{errors.name[0]}</div>}
            </label>

            <label className="block text-sm">
              Email
              <input
                className="w-full border px-3 py-2 mt-1 rounded"
                value={form.email}
                type="email"
                required
                onChange={(e)=>setField('email', e.target.value)}
                />
              {errors.email && <div className="text-xs text-red-600 mt-1">{errors.email[0]}</div>}
            </label>

            <label className="block text-sm">
              Usuario (username)
              <input
                className="w-full border px-3 py-2 mt-1 rounded"
                value={form.username}
                required
                onChange={(e)=>setField('username', e.target.value)}
              />
              {errors.username && <div className="text-xs text-red-600 mt-1">{errors.username[0]}</div>}
            </label>

            <label className="block text-sm">
              Seller code (opcional)
              <input
                className="w-full border px-3 py-2 mt-1 rounded"
                value={form.seller_code}
                onChange={(e)=>setField('seller_code', e.target.value)}
              />
            </label>

            <label className="block text-sm">
              Contraseña {editingUser && <span className="text-xs text-gray-500">(dejar vacío para no cambiar)</span>}
              <input
                type="password"
                required={!editingUser}
                minLength={8}
                autoComplete="new-password"
                className="w-full border px-3 py-2 mt-1 rounded"
                value={form.password}
                onChange={(e)=>setField('password', e.target.value)}
              />
              {errors.password && <div className="text-xs text-red-600 mt-1">{errors.password[0]}</div>}
            </label>

            </div>
            <fieldset className="mt-6">
              <legend className="mb-3 text-sm font-semibold text-slate-800">Rol base</legend>
              {editingUser && !roleOptions.some(option => option.name === editingUser.role) && <label className="mb-3 flex items-center gap-2 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm"><input type="radio" name="role" value={editingUser.role} checked={form.role === editingUser.role} onChange={() => setField('role', editingUser.role)} className="accent-[#840028]" />Conservar rol anterior: {editingUser.role}</label>}
              <div className="grid min-w-0 gap-3 sm:grid-cols-3">
                {roleOptions.map(({ name: r, label, description }) => (
                  <label key={r} className={`min-w-0 cursor-pointer rounded-xl border p-3 transition ${form.role === r ? 'border-[#840028] bg-[#840028]/[0.04] ring-1 ring-[#840028]' : 'border-slate-200 bg-white hover:border-slate-300'}`}>
                    <input
                      type="radio"
                      name="role"
                      value={r}
                      checked={form.role === r}
                      onChange={() => setField('role', r)}
                      className="mr-2 accent-[#840028]"
                    />
                    <span className="text-sm font-semibold text-slate-800">{label}</span>
                    <span className="mt-2 block text-xs leading-relaxed text-slate-500">{description}</span>
                  </label>
                ))}
              </div>
              {errors.role && <div className="text-xs text-red-600 mt-1">{errors.role[0]}</div>}
              {editingUser && form.role !== editingUser.role && <p className="mt-3 rounded-lg bg-amber-50 p-3 text-xs text-amber-800">Cambiar el rol reemplaza los permisos directos por los de su nueva base. Revisa después los accesos adicionales.</p>}
            </fieldset>

            <div className="mt-5 flex justify-end gap-2">
              <button type="button" disabled={submitting} onClick={()=>setShowModal(false)} className="px-4 py-2 rounded-lg bg-gray-100">Cancelar</button>
              <button type="submit" disabled={submitting} className="px-4 py-2 rounded-lg bg-[#840028] text-white disabled:opacity-50">
                {submitting ? (editingUser ? 'Guardando…' : 'Creando…') : (editingUser ? 'Guardar' : 'Crear')}
              </button>
            </div>
          </form>
        </div>
      )}
    </div>
  );
}
