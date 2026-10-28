import { ArrowLeft, ArrowUpRight, BadgeCheck, CalendarDays, Camera, CircleUserRound, Fingerprint, Mail, ShieldCheck, Sparkles, UserRound } from 'lucide-react';
import { useRef, useState } from 'react';
import type { LucideIcon } from 'lucide-react';
import { Link } from 'react-router-dom';
import { getCurrentUser } from '../../../auth/auth';
import { useVisibleAreas } from '../portalShared';
import { ModuleLink } from '../portalUi';

const ROLE_LABELS: Record<string, string> = {
  seller: 'Asesor comercial', adminseller: 'Supervisor comercial', admin: 'Administrador',
  super_admin: 'Super administrador', especializado: 'Asesor especialista', cashier: 'Cajero',
  adminpresupuesto: 'Administrador de presupuesto', administrativo: 'Administrativo',
  lider: 'Líder', contabilidad: 'Contabilidad', user: 'Usuario', user_portal: 'Usuario del portal',
  degustador: 'Degustador',
  user_disciplina: 'Usuario de minutas',
};

function Detail({ icon: Icon, label, value }: { icon: LucideIcon; label: string; value?: string | null }) {
  return (
    <div className="flex min-w-0 items-start gap-3 py-5">
      <span className="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-slate-50 text-slate-500"><Icon className="h-[18px] w-[18px]" /></span>
      <div className="min-w-0">
        <dt className="text-xs font-medium text-slate-500">{label}</dt>
        <dd className={`mt-1 break-words text-sm font-semibold ${value ? 'text-slate-800' : 'text-slate-400'}`}>{value || 'Sin registrar'}</dd>
      </div>
    </div>
  );
}

export default function MyProfilePage() {
  const user = getCurrentUser();
  const [photoUrl, setPhotoUrl] = useState<string | null>(user?.profile_photo_path ? `/perfil/foto?v=${encodeURIComponent(user.updated_at || '')}` : null);
  const [uploading, setUploading] = useState(false);
  const [photoMessage, setPhotoMessage] = useState('');
  const fileInput = useRef<HTMLInputElement>(null);

  async function uploadPhoto(file?: File) {
    if (!file || uploading) return;
    setPhotoMessage('');
    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 3 * 1024 * 1024) {
      setPhotoMessage('Elige una imagen JPG, PNG o WebP de máximo 3 MB.');
      if (fileInput.current) fileInput.current.value = '';
      return;
    }
    setUploading(true);
    const data = new FormData();
    data.append('photo', file);
    try {
      const response = await fetch('/perfil/foto', { method: 'POST', credentials: 'same-origin', headers: {
        Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
      }, body: data });
      if (!response.ok) {
        if (response.status === 419 || response.status === 401) throw new Error('Tu sesión expiró. Recarga la página e inicia sesión de nuevo.');
        if (response.status === 422) throw new Error('La imagen no es válida. Usa JPG, PNG o WebP de máximo 3 MB y 6000 × 6000 píxeles.');
        throw new Error('No se pudo subir la foto. Inténtalo de nuevo.');
      }
      const result = await response.json();
      setPhotoUrl(result.photo_url);
      setPhotoMessage('Tu foto de perfil se actualizó.');
    } catch (error) {
      setPhotoMessage(error instanceof Error ? error.message : 'No se pudo subir la foto. Inténtalo de nuevo.');
    } finally {
      setUploading(false);
      if (fileInput.current) fileInput.current.value = '';
    }
  }
  const areas = useVisibleAreas();
  const name = String(user?.name || 'Mi cuenta').trim();
  const initials = name.split(/\s+/).slice(0, 2).map((part) => part[0]).join('').toUpperCase();
  const role = ROLE_LABELS[user?.role] || String(user?.role || 'Usuario').replace(/_/g, ' ');
  const verified = Boolean(user?.email_verified_at) || user?.auth_correo === true || Number(user?.auth_correo) === 1;
  const joined = user?.created_at ? new Date(user.created_at) : null;
  const joinedLabel = joined && !Number.isNaN(joined.getTime())
    ? joined.toLocaleDateString('es-CO', { month: 'long', year: 'numeric' }) : null;
  const modules = areas.flatMap((area) => area.modules.map((module) => ({ module, area: area.title }))).slice(0, 4);

  return (
    <main className="min-h-[calc(100vh-80px)] bg-[#f7f7f9] pb-12 text-slate-900">
      <div className="mx-auto max-w-6xl px-4 pt-7 sm:px-6 sm:pt-9 lg:px-8">
        <Link to="/inicio" className="inline-flex items-center gap-2 rounded-lg text-sm font-medium text-slate-500 transition hover:text-[#840028] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#840028] focus-visible:ring-offset-4">
          <ArrowLeft className="h-4 w-4" /> Volver al inicio
        </Link>

        <div className="mb-7 mt-7 flex items-end justify-between gap-4">
          <div>
            <p className="mb-2 text-[11px] font-bold uppercase tracking-[0.2em] text-[#840028]">Mi espacio</p>
            <h1 className="text-3xl font-bold tracking-tight sm:text-4xl">Mi perfil</h1>
            <p className="mt-2 text-sm text-slate-500">Tu información y tu lugar en Sky Free Shop.</p>
          </div>
          <span className="hidden items-center gap-2 rounded-full border border-slate-200 bg-white px-4 py-2 text-xs font-medium text-slate-500 sm:inline-flex"><ShieldCheck className="h-4 w-4 text-[#840028]" /> Cuenta corporativa</span>
        </div>

        <section aria-label="Identidad" className="relative isolate overflow-hidden rounded-[28px] bg-[#650023] text-white shadow-[0_16px_45px_-24px_rgba(101,0,35,0.6)]">
          <div aria-hidden="true" className="absolute inset-0 -z-10 bg-gradient-to-r from-[#50001c] via-[#840028] to-[#a53254]" />
          <div aria-hidden="true" className="absolute -right-16 -top-36 -z-10 h-96 w-96 rounded-full border-[45px] border-white/[0.04] sm:right-10" />
          <div aria-hidden="true" className="absolute -bottom-44 right-44 -z-10 h-80 w-80 rounded-full border border-white/10" />
          <div className="flex flex-col gap-6 p-7 sm:flex-row sm:items-center sm:p-10">
            <div className="relative shrink-0 self-start">
              <div className="grid h-24 w-24 place-items-center overflow-hidden rounded-3xl border border-white/25 bg-white/10 text-3xl font-semibold shadow-inner backdrop-blur-sm sm:h-28 sm:w-28 sm:text-4xl">{photoUrl ? <img src={photoUrl} alt={`Foto de ${name}`} onError={() => setPhotoUrl(null)} className="h-full w-full object-cover" /> : initials}</div>
              <span className="absolute -bottom-2 -right-2 grid h-9 w-9 place-items-center rounded-xl border-4 border-[#790027] bg-white text-[#840028]"><UserRound className="h-4 w-4" /></span>
            </div>
            <div className="min-w-0 flex-1">
              <p className="mb-2 text-xs font-medium tracking-wide text-white/65">SKY FREE SHOP · PORTAL CORPORATIVO</p>
              <h2 className="break-words text-2xl font-bold tracking-tight sm:text-3xl">{name}</h2>
              <p className="mt-2 break-all text-sm text-white/75">{user?.email || 'Correo sin registrar'}</p>
              <span className="mt-4 inline-flex max-w-full items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-xs font-medium"><BadgeCheck className="h-4 w-4 shrink-0" />{role}</span>
              <div className="mt-4"><input ref={fileInput} type="file" accept="image/jpeg,image/png,image/webp" aria-label="Elegir foto de perfil" className="sr-only" disabled={uploading} onChange={event => void uploadPhoto(event.target.files?.[0])} /><button type="button" disabled={uploading} onClick={() => fileInput.current?.click()} className="inline-flex items-center gap-2 rounded-xl border border-white/25 bg-white/10 px-3 py-2 text-xs font-semibold transition hover:bg-white/20 disabled:opacity-50"><Camera className="h-4 w-4" />{uploading ? 'Subiendo foto…' : photoUrl ? 'Cambiar foto' : 'Subir foto'}</button><p className="mt-2 text-[11px] text-white/65">JPG, PNG o WebP · Máximo 3 MB</p><p role="status" aria-live="polite" className="mt-2 text-xs text-white">{photoMessage}</p></div>
            </div>
            <div className="border-t border-white/15 pt-5 sm:border-l sm:border-t-0 sm:pl-7 sm:pt-0">
              <p className="text-xs text-white/60">Tu espacio de trabajo</p>
              <p className="mt-2 text-lg font-semibold">Todo empieza contigo.</p>
              <p className="mt-1 text-xs leading-relaxed text-white/65">Un equipo. Muchas posibilidades.</p>
            </div>
          </div>
        </section>

        <div className="mt-6 grid items-start gap-6 lg:grid-cols-[1fr_340px]">
          <section aria-labelledby="account-details" className="rounded-3xl border border-slate-200/80 bg-white p-6 sm:p-8">
            <div className="flex items-center gap-3">
              <CircleUserRound className="h-5 w-5 text-[#840028]" />
              <h2 id="account-details" className="text-lg font-bold tracking-tight">Información de tu cuenta</h2>
            </div>
            <p className="mt-2 text-sm text-slate-500">Los datos con los que formas parte del portal.</p>
            <dl className="mt-4 grid divide-y divide-slate-100 sm:grid-cols-2 sm:gap-x-7 sm:divide-y-0">
              <Detail icon={UserRound} label="Nombre completo" value={user?.name} />
              <Detail icon={Fingerprint} label="Nombre de usuario" value={user?.username} />
              <Detail icon={Mail} label="Correo electrónico" value={user?.email} />
              <Detail icon={ShieldCheck} label="Rol en el portal" value={role} />
              {user?.seller_code && <Detail icon={BadgeCheck} label="Código de vendedor" value={String(user.seller_code)} />}
              <Detail icon={CalendarDays} label="Miembro desde" value={joinedLabel} />
            </dl>
            <div className="mt-5 flex items-start gap-3 rounded-2xl bg-slate-50 p-4">
              <ShieldCheck className="mt-0.5 h-4 w-4 shrink-0 text-slate-400" />
              <p className="text-xs leading-relaxed text-slate-500">Si necesitas actualizar tus datos o tu rol, comunícate con el administrador del portal.</p>
            </div>
          </section>

          <aside className="space-y-6">
            <section aria-labelledby="email-status" className="rounded-3xl border border-slate-200/80 bg-white p-6">
              <div className="flex items-center justify-between gap-3">
                <span className={`grid h-10 w-10 place-items-center rounded-xl ${verified ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'}`}><Mail className="h-5 w-5" /></span>
                <span className={`rounded-full px-3 py-1 text-[11px] font-semibold ${verified ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'}`}>{verified ? 'Verificado' : 'Sin verificar'}</span>
              </div>
              <h2 id="email-status" className="mt-4 font-bold">Correo de tu cuenta</h2>
              <p className="mt-2 text-sm leading-relaxed text-slate-500">{verified ? 'Tu correo está verificado y vinculado a tu identidad en el portal.' : 'Tu cuenta no registra una verificación de correo. Consulta al administrador si necesitas actualizar este estado.'}</p>
            </section>
            <section aria-labelledby="profile-shortcuts" className="rounded-3xl border border-slate-200/80 bg-white p-6">
              <div className="flex items-center gap-2"><Sparkles className="h-4 w-4 text-[#840028]" /><h2 id="profile-shortcuts" className="font-bold">A un clic de tu día</h2></div>
              <p className="mt-2 text-xs leading-relaxed text-slate-500">Accesos a tus espacios disponibles.</p>
              <div className="mt-4 space-y-2">
                {modules.map(({ module, area }) => {
                  const Icon = module.icon;
                  return <ModuleLink key={module.id} module={module} className="group flex items-center gap-3 rounded-xl p-2.5 transition hover:bg-[#840028]/[0.04] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#840028]">
                    <span className="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-[#840028]/[0.06] text-[#840028]"><Icon className="h-4 w-4" /></span>
                    <span className="min-w-0 flex-1"><span className="block text-[10px] text-slate-400">{area}</span><span className="block text-sm font-semibold text-slate-700">{module.title}</span></span>
                    <ArrowUpRight className="h-4 w-4 shrink-0 text-slate-300 transition group-hover:text-[#840028]" />
                  </ModuleLink>;
                })}
                {modules.length === 0 && <p className="py-2 text-sm text-slate-500">Tus módulos aparecerán aquí cuando tengas acceso asignado.</p>}
              </div>
            </section>
          </aside>
        </div>
        <p className="mt-8 text-center text-[11px] tracking-wide text-slate-400">Sky Free Shop · Nuestro equipo, conectado.</p>
      </div>
    </main>
  );
}
