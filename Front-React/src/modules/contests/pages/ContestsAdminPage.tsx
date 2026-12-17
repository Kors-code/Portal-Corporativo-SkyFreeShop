import { useEffect, useMemo, useState, type ReactNode } from "react";
import {
  ArrowLeft,
  CalendarDays,
  Coins,
  Eye,
  Flag,
  Loader2,
  Medal,
  Package,
  Pencil,
  Plus,
  Target,
  Trash2,
  Trophy,
  UserX,
  X,
  type LucideIcon,
} from "lucide-react";
import { Link } from "react-router-dom";
import ContestView from "../components/ContestView";
import { fdate, norm } from "../format";
import {
  apiErrorMessage,
  deleteContest,
  getAdminContests,
  getContestOptions,
  previewContest,
  previewContestProducts,
  saveContest,
  setContestStatus,
  type ContestFilterInput,
  type ContestInput,
  type ContestOptions,
  type ContestProgress,
  type ContestRecord,
  type ContestTrackInput,
} from "../services/contestsService";

/* ------------------------------------------------------------------ */
/* Datos del formulario                                                */
/* ------------------------------------------------------------------ */

const MODES: { key: ContestTrackInput["mode"]; title: string; text: string; icon: LucideIcon }[] = [
  { key: "race", title: "Carrera", text: "Ganan los primeros N en llegar a una meta individual.", icon: Flag },
  { key: "top", title: "Ranking", text: "Ganan los N que más vendan al cierre.", icon: Medal },
  { key: "target", title: "Meta del equipo", text: "Sin ranking: solo se mide la meta (push money).", icon: Target },
];

const FILTER_LABEL: Record<ContestFilterInput["type"], string> = {
  product_code: "Código de producto",
  brand: "Marca contiene",
  provider: "Proveedor contiene",
};

const emptyTrack = (): ContestTrackInput => ({
  name: "",
  pdvs: [],
  metric: "usd",
  target_metric: "usd",
  mode: "top",
  winner_count: 1,
  advisor_target: null,
  store_target: null,
  period: "contest",
  monthly_targets: {},
  show_breakdown: false,
});

const emptyContest = (today: string): ContestInput => ({
  name: "",
  sponsor: "",
  section_title: "Concurso de asesores",
  headline: "",
  tagline: "",
  rules: "",
  prize: "",
  notes: "",
  warning: "",
  push_title: "",
  push_subtitle: "",
  push_notes: "",
  starts_on: today,
  ends_on: today,
  is_active: true,
  sort_order: 0,
  excluded_seller_ids: [],
  excluded_label: "B.A. · aparte",
  tracks: [{ ...emptyTrack(), name: "Departures", pdvs: ["COLS1"] }],
  filters: [{ type: "brand", value: "", label: "", target: null }],
  push_rates: [],
});

function toInput(c: ContestRecord): ContestInput {
  return {
    name: c.name,
    sponsor: c.sponsor ?? "",
    section_title: c.section_title ?? "",
    headline: c.headline ?? "",
    tagline: c.tagline ?? "",
    rules: c.rules ?? "",
    prize: c.prize ?? "",
    notes: c.notes ?? "",
    warning: c.warning ?? "",
    push_title: c.push_title ?? "",
    push_subtitle: c.push_subtitle ?? "",
    push_notes: c.push_notes ?? "",
    starts_on: String(c.starts_on).slice(0, 10),
    ends_on: String(c.ends_on).slice(0, 10),
    is_active: c.is_active,
    sort_order: c.sort_order ?? 0,
    excluded_seller_ids: c.excluded_seller_ids ?? [],
    excluded_label: c.excluded_label ?? "",
    tracks: c.tracks.map((t) => ({
      name: t.name,
      pdvs: t.pdvs ?? [],
      metric: t.metric,
      target_metric: t.target_metric ?? t.metric,
      mode: t.mode,
      winner_count: t.winner_count,
      advisor_target: t.advisor_target,
      store_target: t.store_target,
      period: t.period,
      monthly_targets: (t.monthly_targets as Record<string, number | null>) ?? {},
      show_breakdown: !!t.show_breakdown,
    })),
    filters: c.filters.map((f) => ({ type: f.type, value: f.value, label: f.label ?? "", target: f.target })),
    push_rates: c.push_rates.map((r) => ({ label: r.label, value: r.value })),
  };
}

const numOrNull = (v: string) => (v.trim() === "" ? null : Number(v));

/** Meses entre dos fechas, formato YYYY-MM. */
function monthsBetween(from: string, to: string) {
  const out: string[] = [];
  if (!from || !to || from > to) return out;
  let [y, m] = from.slice(0, 7).split("-").map(Number);
  const [ey, em] = to.slice(0, 7).split("-").map(Number);
  while ((y < ey || (y === ey && m <= em)) && out.length < 36) {
    out.push(`${y}-${String(m).padStart(2, "0")}`);
    m += 1;
    if (m > 12) {
      m = 1;
      y += 1;
    }
  }
  return out;
}

/* ------------------------------------------------------------------ */
/* Controles con el estilo del portal                                  */
/* ------------------------------------------------------------------ */

const inputCls =
  "w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 transition focus:border-[#840028] focus:outline-none focus:ring-4 focus:ring-[#840028]/10";

function Field({ label, hint, children, className = "" }: { label: string; hint?: string; children: ReactNode; className?: string }) {
  return (
    <label className={`block ${className}`}>
      <span className="mb-1.5 block text-[11px] font-bold uppercase tracking-wider text-slate-500">{label}</span>
      {children}
      {hint && <span className="mt-1.5 block text-xs text-slate-400">{hint}</span>}
    </label>
  );
}

function FormSection({ id, title, text, icon: Icon, action, children }: { id: string; title: string; text?: string; icon: LucideIcon; action?: ReactNode; children: ReactNode }) {
  return (
    <section id={id} className="scroll-mt-24 rounded-2xl border border-slate-200 bg-white p-5 shadow-[0_1px_2px_rgba(15,23,42,0.04)] sm:p-6">
      <div className="mb-5 flex flex-wrap items-start justify-between gap-3">
        <div className="flex items-start gap-3">
          <span className="grid h-9 w-9 flex-none place-items-center rounded-xl bg-[#840028]/[0.07] text-[#840028]">
            <Icon className="h-[18px] w-[18px]" />
          </span>
          <div>
            <h3 className="font-bold text-slate-900">{title}</h3>
            {text && <p className="mt-0.5 text-sm text-slate-500">{text}</p>}
          </div>
        </div>
        {action}
      </div>
      <div className="space-y-4">{children}</div>
    </section>
  );
}

function AddButton({ onClick, children }: { onClick: () => void; children: ReactNode }) {
  return (
    <button
      type="button"
      onClick={onClick}
      className="inline-flex items-center gap-1.5 rounded-full border border-slate-200 px-3 py-1.5 text-sm font-semibold text-[#840028] transition hover:border-[#840028]/40 hover:bg-[#840028]/[0.03]"
    >
      <Plus className="h-4 w-4" /> {children}
    </button>
  );
}

function IconButton({ onClick, label, icon: Icon, danger }: { onClick: () => void; label: string; icon: LucideIcon; danger?: boolean }) {
  return (
    <button
      type="button"
      onClick={onClick}
      aria-label={label}
      title={label}
      className={`grid h-9 w-9 flex-none place-items-center rounded-xl text-slate-400 transition ${danger ? "hover:bg-red-50 hover:text-red-600" : "hover:bg-slate-100 hover:text-[#840028]"}`}
    >
      <Icon className="h-4 w-4" />
    </button>
  );
}

function Toggle({ checked, onChange, label }: { checked: boolean; onChange: (v: boolean) => void; label: string }) {
  return (
    <label className="inline-flex cursor-pointer items-center gap-2.5 text-sm font-medium text-slate-700">
      <span className={`relative h-6 w-11 rounded-full transition ${checked ? "bg-[#840028]" : "bg-slate-200"}`}>
        <input type="checkbox" className="peer sr-only" checked={checked} onChange={(e) => onChange(e.target.checked)} />
        <span className={`absolute top-0.5 h-5 w-5 rounded-full bg-white shadow transition ${checked ? "left-[22px]" : "left-0.5"}`} />
      </span>
      {label}
    </label>
  );
}

function Segmented<T extends string>({ value, onChange, options }: { value: T; onChange: (v: T) => void; options: { value: T; label: string }[] }) {
  return (
    <div className="inline-flex rounded-xl border border-slate-200 bg-slate-50 p-1">
      {options.map((o) => (
        <button
          key={o.value}
          type="button"
          onClick={() => onChange(o.value)}
          className={`rounded-lg px-3 py-1.5 text-sm font-semibold transition ${value === o.value ? "bg-white text-[#840028] shadow-sm ring-1 ring-slate-200" : "text-slate-500 hover:text-slate-800"}`}
        >
          {o.label}
        </button>
      ))}
    </div>
  );
}

/* ------------------------------------------------------------------ */
/* Editor                                                              */
/* ------------------------------------------------------------------ */

const SECTIONS = [
  { id: "sec-general", label: "General", icon: Trophy },
  { id: "sec-productos", label: "Productos", icon: Package },
  { id: "sec-medicion", label: "Medición", icon: Target },
  { id: "sec-excluidos", label: "No compiten", icon: UserX },
  { id: "sec-push", label: "Push money", icon: Coins },
];

function Editor({ initial, id, options, onClose, onSaved }: { initial: ContestInput; id?: number; options: ContestOptions | null; onClose: () => void; onSaved: () => void }) {
  const [form, setForm] = useState<ContestInput>(initial);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState("");
  const [products, setProducts] = useState<Awaited<ReturnType<typeof previewContestProducts>> | null>(null);
  const [productsLoading, setProductsLoading] = useState(false);
  const [sellerSearch, setSellerSearch] = useState("");

  const set = <K extends keyof ContestInput>(key: K, value: ContestInput[K]) => setForm((f) => ({ ...f, [key]: value }));
  const setTrack = (i: number, patch: Partial<ContestTrackInput>) => setForm((f) => ({ ...f, tracks: f.tracks.map((t, j) => (j === i ? { ...t, ...patch } : t)) }));
  const setFilter = (i: number, patch: Partial<ContestFilterInput>) => setForm((f) => ({ ...f, filters: f.filters.map((t, j) => (j === i ? { ...t, ...patch } : t)) }));

  const pdvs = useMemo(() => Array.from(new Set([...(options?.pdvs ?? []), "COLS1", "COLS2"])).sort(), [options]);
  const pdvLabel = (p: string) => options?.pdv_labels?.[p] ?? p;
  const months = monthsBetween(form.starts_on, form.ends_on);
  const sellersById = useMemo(() => new Map((options?.sellers ?? []).map((s) => [s.id, s])), [options]);
  const sellerMatches = useMemo(() => {
    const q = norm(sellerSearch.trim());
    if (!q) return [];
    return (options?.sellers ?? [])
      .filter((s) => !form.excluded_seller_ids.includes(s.id) && (norm(s.name ?? "").includes(q) || norm(s.code ?? "").includes(q)))
      .slice(0, 8);
  }, [sellerSearch, options, form.excluded_seller_ids]);

  async function checkProducts() {
    setProductsLoading(true);
    try {
      setProducts(await previewContestProducts(form.filters));
    } catch {
      setProducts({ count: 0, items: [] });
    } finally {
      setProductsLoading(false);
    }
  }

  async function submit() {
    setSaving(true);
    setError("");
    try {
      await saveContest(form, id);
      onSaved();
    } catch (err) {
      setError(apiErrorMessage(err, "No se pudo guardar el concurso."));
    } finally {
      setSaving(false);
    }
  }

  return (
    <div className="grid gap-6 lg:grid-cols-[220px_1fr]">
      {/* Navegacion de secciones */}
      <aside className="hidden lg:block">
        <nav className="sticky top-24 space-y-1 rounded-2xl border border-slate-200 bg-white p-2">
          {SECTIONS.map(({ id: sid, label, icon: Icon }) => (
            <a key={sid} href={`#${sid}`} className="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-[#840028]/[0.05] hover:text-[#840028]">
              <Icon className="h-4 w-4" /> {label}
            </a>
          ))}
        </nav>
      </aside>

      <div className="min-w-0 space-y-5">
        <FormSection id="sec-general" title="Lo que ve el asesor" text="Nombre, premio, fechas y reglas del concurso." icon={Trophy}>
          <div className="grid gap-4 sm:grid-cols-2">
            <Field label="Nombre del concurso *">
              <input className={inputCls} value={form.name} onChange={(e) => set("name", e.target.value)} placeholder="La Hechicera" />
            </Field>
            <Field label="Proveedor / patrocinador">
              <input className={inputCls} value={form.sponsor ?? ""} onChange={(e) => set("sponsor", e.target.value)} />
            </Field>
            <Field label="Tipo">
              <input className={inputCls} value={form.section_title ?? ""} onChange={(e) => set("section_title", e.target.value)} placeholder="Concurso de asesores" />
            </Field>
            <Field label="Título del premio">
              <input className={inputCls} value={form.headline ?? ""} onChange={(e) => set("headline", e.target.value)} placeholder="Viaje a Barranquilla" />
            </Field>
            <Field label="Inicio *">
              <input type="date" className={inputCls} value={form.starts_on} onChange={(e) => set("starts_on", e.target.value)} />
            </Field>
            <Field label="Fin *">
              <input type="date" className={inputCls} value={form.ends_on} onChange={(e) => set("ends_on", e.target.value)} />
            </Field>
          </div>
          <Field label="Frase destacada" hint="Opcional. Aparece como etiqueta en el encabezado. Ej: Vende Ron Coloma y gana">
            <input className={inputCls} value={form.tagline ?? ""} onChange={(e) => set("tagline", e.target.value)} />
          </Field>
          <Field label="Premio">
            <textarea className={inputCls} rows={2} value={form.prize ?? ""} onChange={(e) => set("prize", e.target.value)} />
          </Field>
          <Field label="Reglas" hint="Una regla por línea; se numeran solas. Usa **texto** para resaltar.">
            <textarea className={inputCls} rows={4} value={form.rules ?? ""} onChange={(e) => set("rules", e.target.value)} />
          </Field>
          <div className="grid gap-4 sm:grid-cols-2">
            <Field label="Nota informativa">
              <textarea className={inputCls} rows={3} value={form.notes ?? ""} onChange={(e) => set("notes", e.target.value)} />
            </Field>
            <Field label="Aviso" hint="Para condiciones que aún se están confirmando.">
              <textarea className={inputCls} rows={3} value={form.warning ?? ""} onChange={(e) => set("warning", e.target.value)} />
            </Field>
          </div>
        </FormSection>

        <FormSection
          id="sec-productos"
          title="Productos que cuentan *"
          text="Cuenta toda venta que cumpla cualquiera de estas filas."
          icon={Package}
          action={<AddButton onClick={() => set("filters", [...form.filters, { type: "product_code", value: "", label: "", target: null }])}>Agregar</AddButton>}
        >
          <div className="space-y-2.5">
            {form.filters.map((f, i) => (
              <div key={i} className="grid gap-2 rounded-xl bg-slate-50 p-2.5 sm:grid-cols-[170px_1fr_1fr_100px_auto]">
                <select className={inputCls} value={f.type} onChange={(e) => setFilter(i, { type: e.target.value as ContestFilterInput["type"] })} aria-label="Tipo de filtro">
                  {Object.entries(FILTER_LABEL).map(([k, v]) => (
                    <option key={k} value={k}>
                      {v}
                    </option>
                  ))}
                </select>
                <input className={inputCls} value={f.value} onChange={(e) => setFilter(i, { value: e.target.value })} placeholder={f.type === "product_code" ? "181076" : "HECHICERA"} aria-label="Valor" />
                <input className={inputCls} value={f.label ?? ""} onChange={(e) => setFilter(i, { label: e.target.value })} placeholder="Nombre para mostrar" aria-label="Nombre para mostrar" />
                <input className={inputCls} inputMode="decimal" value={f.target ?? ""} onChange={(e) => setFilter(i, { target: numOrNull(e.target.value) })} placeholder="Meta" aria-label="Meta del producto" />
                <IconButton icon={Trash2} danger label="Quitar" onClick={() => set("filters", form.filters.filter((_, j) => j !== i))} />
              </div>
            ))}
          </div>
          <div>
            <button
              type="button"
              onClick={checkProducts}
              className="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition hover:border-[#840028]/40 hover:text-[#840028]"
            >
              {productsLoading ? <Loader2 className="h-4 w-4 animate-spin" /> : <Eye className="h-4 w-4" />} Ver productos que cuentan
            </button>
            {products && (
              <div className="mt-3 rounded-xl border border-slate-200">
                <p className={`border-b border-slate-200 px-4 py-2.5 text-sm font-semibold ${products.count ? "text-slate-900" : "text-red-700"}`}>
                  {products.count === 0 ? "Ningún producto del catálogo coincide. Revisa los filtros." : `${products.count} productos coinciden`}
                </p>
                {products.items.length > 0 && (
                  <ul className="max-h-60 divide-y divide-slate-100 overflow-auto text-sm">
                    {products.items.map((p, i) => (
                      <li key={`${p.product_code}-${i}`} className="flex gap-3 px-4 py-2">
                        <span className="w-16 flex-none font-mono text-xs font-semibold text-[#840028]">{p.product_code}</span>
                        <span className="min-w-0 flex-1 truncate text-slate-700">{p.description}</span>
                        <span className="hidden text-xs text-slate-400 sm:inline">{p.brand}</span>
                      </li>
                    ))}
                  </ul>
                )}
              </div>
            )}
          </div>
        </FormSection>

        <FormSection
          id="sec-medicion"
          title="Cómo se mide *"
          text="Cada medición es una pestaña: por ejemplo Departures y Arrivals."
          icon={Target}
          action={<AddButton onClick={() => set("tracks", [...form.tracks, emptyTrack()])}>Agregar medición</AddButton>}
        >
          {form.tracks.map((t, i) => (
            <div key={i} className="space-y-4 rounded-2xl border border-slate-200 p-4">
              <div className="flex items-end gap-2">
                <Field label="Nombre de la medición" className="flex-1">
                  <input className={inputCls} value={t.name} onChange={(e) => setTrack(i, { name: e.target.value })} placeholder="Departures" />
                </Field>
                {form.tracks.length > 1 && <IconButton icon={Trash2} danger label="Quitar medición" onClick={() => set("tracks", form.tracks.filter((_, j) => j !== i))} />}
              </div>

              <div>
                <span className="mb-1.5 block text-[11px] font-bold uppercase tracking-wider text-slate-500">Tiendas</span>
                <div className="flex flex-wrap gap-2">
                  {pdvs.map((p) => {
                    const on = t.pdvs.includes(p);
                    return (
                      <button
                        key={p}
                        type="button"
                        onClick={() => setTrack(i, { pdvs: on ? t.pdvs.filter((x) => x !== p) : [...t.pdvs, p] })}
                        className={`rounded-full border px-3 py-1.5 text-sm font-medium transition ${on ? "border-[#840028] bg-[#840028] text-white" : "border-slate-200 bg-white text-slate-600 hover:border-[#840028]/40"}`}
                      >
                        {pdvLabel(p)}
                        {pdvLabel(p) !== p && <span className={`ml-1 text-xs ${on ? "text-white/70" : "text-slate-400"}`}>{p}</span>}
                      </button>
                    );
                  })}
                </div>
                <span className="mt-1.5 block text-xs text-slate-400">Sin seleccionar = todas las tiendas cargadas en el portal.</span>
              </div>

              <div>
                <span className="mb-1.5 block text-[11px] font-bold uppercase tracking-wider text-slate-500">Cómo se gana</span>
                <div className="grid gap-2 sm:grid-cols-3">
                  {MODES.map(({ key, title, text, icon: Icon }) => {
                    const on = t.mode === key;
                    return (
                      <button
                        key={key}
                        type="button"
                        onClick={() => setTrack(i, { mode: key, ...(key === "target" ? { metric: t.target_metric } : {}) })}
                        className={`flex gap-3 rounded-xl border p-3 text-left transition ${on ? "border-[#840028] bg-[#840028]/[0.04] ring-1 ring-[#840028]" : "border-slate-200 hover:border-[#840028]/40"}`}
                      >
                        <span className={`grid h-8 w-8 flex-none place-items-center rounded-lg ${on ? "bg-[#840028] text-white" : "bg-slate-100 text-slate-500"}`}>
                          <Icon className="h-4 w-4" />
                        </span>
                        <span>
                          <span className="block text-sm font-semibold text-slate-900">{title}</span>
                          <span className="block text-xs leading-snug text-slate-500">{text}</span>
                        </span>
                      </button>
                    );
                  })}
                </div>
              </div>

              <div className="grid gap-4 sm:grid-cols-2">
                {t.mode !== "target" && (
                  <Field label="El ranking se mide en">
                    <Segmented value={t.metric} onChange={(v) => setTrack(i, { metric: v })} options={[{ value: "usd", label: "USD" }, { value: "units", label: "Unidades" }]} />
                  </Field>
                )}
                <Field label="La meta del equipo se mide en">
                  <Segmented
                    value={t.target_metric}
                    onChange={(v) => setTrack(i, { target_metric: v, ...(t.mode === "target" ? { metric: v } : {}) })}
                    options={[{ value: "usd", label: "USD" }, { value: "units", label: "Unidades" }]}
                  />
                </Field>
                {t.mode !== "target" && (
                  <Field label="Número de ganadores">
                    <input className={inputCls} inputMode="numeric" value={t.winner_count ?? ""} onChange={(e) => setTrack(i, { winner_count: numOrNull(e.target.value) })} />
                  </Field>
                )}
                {t.mode === "race" && (
                  <Field label={`Meta individual (${t.metric === "usd" ? "USD" : "unidades"}) *`}>
                    <input className={inputCls} inputMode="decimal" value={t.advisor_target ?? ""} onChange={(e) => setTrack(i, { advisor_target: numOrNull(e.target.value) })} placeholder="7000" />
                  </Field>
                )}
                <Field label="Periodo de la meta">
                  <Segmented
                    value={t.period}
                    onChange={(v) => setTrack(i, { period: v })}
                    options={[{ value: "contest", label: "Todo el concurso" }, { value: "monthly", label: "Cada mes" }]}
                  />
                </Field>
                <Field label={t.period === "monthly" ? "Meta del equipo por defecto" : "Meta del equipo"} hint="Vacío = sin meta del equipo.">
                  <input className={inputCls} inputMode="decimal" value={t.store_target ?? ""} onChange={(e) => setTrack(i, { store_target: numOrNull(e.target.value) })} placeholder="150000" />
                </Field>
              </div>

              {t.period === "monthly" && months.length > 0 && (
                <div>
                  <span className="mb-1.5 block text-[11px] font-bold uppercase tracking-wider text-slate-500">Meta por mes</span>
                  <div className="grid grid-cols-2 gap-2 sm:grid-cols-4 lg:grid-cols-6">
                    {months.map((m) => (
                      <label key={m} className="rounded-xl bg-slate-50 p-2 text-xs font-semibold text-slate-500">
                        {m}
                        <input
                          className={`${inputCls} mt-1`}
                          inputMode="decimal"
                          value={t.monthly_targets[m] ?? ""}
                          onChange={(e) => setTrack(i, { monthly_targets: { ...t.monthly_targets, [m]: numOrNull(e.target.value) } })}
                          placeholder={t.store_target ? String(t.store_target) : ""}
                        />
                      </label>
                    ))}
                  </div>
                </div>
              )}

              <Toggle checked={t.show_breakdown} onChange={(v) => setTrack(i, { show_breakdown: v })} label="Mostrar avance por producto" />
            </div>
          ))}
        </FormSection>

        <FormSection id="sec-excluidos" title="Asesores que no compiten" text="Aparecen sin posición ni premio (por ejemplo, brand ambassadors). Sus ventas sí suman a la meta." icon={UserX}>
          <Field label="Etiqueta">
            <input className={inputCls} value={form.excluded_label ?? ""} onChange={(e) => set("excluded_label", e.target.value)} placeholder="B.A. · aparte" />
          </Field>
          {form.excluded_seller_ids.length > 0 && (
            <div className="flex flex-wrap gap-2">
              {form.excluded_seller_ids.map((sid) => (
                <span key={sid} className="inline-flex items-center gap-1.5 rounded-full bg-[#840028]/[0.07] py-1 pl-3 pr-1.5 text-sm font-medium text-[#840028]">
                  {sellersById.get(sid)?.name ?? `#${sid}`}
                  <button type="button" aria-label="Quitar" className="rounded-full p-0.5 hover:bg-[#840028]/10" onClick={() => set("excluded_seller_ids", form.excluded_seller_ids.filter((x) => x !== sid))}>
                    <X className="h-3.5 w-3.5" />
                  </button>
                </span>
              ))}
            </div>
          )}
          <div className="relative">
            <input className={inputCls} value={sellerSearch} onChange={(e) => setSellerSearch(e.target.value)} placeholder="Buscar asesor por nombre o código" />
            {sellerMatches.length > 0 && (
              <ul className="absolute z-10 mt-1 w-full overflow-hidden rounded-xl border border-slate-200 bg-white shadow-lg">
                {sellerMatches.map((s) => (
                  <li key={s.id}>
                    <button
                      type="button"
                      className="flex w-full justify-between px-4 py-2.5 text-left text-sm hover:bg-[#840028]/[0.04]"
                      onClick={() => {
                        set("excluded_seller_ids", [...form.excluded_seller_ids, s.id]);
                        setSellerSearch("");
                      }}
                    >
                      <span className="font-medium text-slate-900">{s.name}</span>
                      <span className="text-slate-400">{s.code}</span>
                    </button>
                  </li>
                ))}
              </ul>
            )}
          </div>
        </FormSection>

        <FormSection
          id="sec-push"
          title="Push money"
          text="Opcional. Tarifas que paga el proveedor por unidad vendida."
          icon={Coins}
          action={<AddButton onClick={() => set("push_rates", [...form.push_rates, { label: "", value: "" }])}>Agregar tarifa</AddButton>}
        >
          <div className="grid gap-4 sm:grid-cols-2">
            <Field label="Título">
              <input className={inputCls} value={form.push_title ?? ""} onChange={(e) => set("push_title", e.target.value)} placeholder="Pago por venta" />
            </Field>
            <Field label="Subtítulo">
              <input className={inputCls} value={form.push_subtitle ?? ""} onChange={(e) => set("push_subtitle", e.target.value)} placeholder="Lo paga el proveedor directo al asesor" />
            </Field>
          </div>
          {form.push_rates.length > 0 && (
            <div className="space-y-2.5">
              {form.push_rates.map((r, i) => (
                <div key={i} className="grid gap-2 rounded-xl bg-slate-50 p-2.5 sm:grid-cols-[1fr_160px_auto]">
                  <input className={inputCls} value={r.label} onChange={(e) => set("push_rates", form.push_rates.map((x, j) => (j === i ? { ...x, label: e.target.value } : x)))} placeholder="Producto · por botella" aria-label="Producto" />
                  <input className={inputCls} value={r.value} onChange={(e) => set("push_rates", form.push_rates.map((x, j) => (j === i ? { ...x, value: e.target.value } : x)))} placeholder="USD 1,50" aria-label="Valor" />
                  <IconButton icon={Trash2} danger label="Quitar tarifa" onClick={() => set("push_rates", form.push_rates.filter((_, j) => j !== i))} />
                </div>
              ))}
            </div>
          )}
          <Field label="Nota del push money">
            <textarea className={inputCls} rows={2} value={form.push_notes ?? ""} onChange={(e) => set("push_notes", e.target.value)} />
          </Field>
        </FormSection>

        {/* Barra de acciones */}
        <div className="sticky bottom-4 z-10 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white/95 p-3 shadow-[0_16px_40px_-20px_rgba(15,23,42,0.35)] backdrop-blur">
          <div className="flex flex-wrap items-center gap-4 px-1">
            <Toggle checked={form.is_active} onChange={(v) => set("is_active", v)} label="Visible para asesores" />
            <label className="flex items-center gap-2 text-sm text-slate-500">
              Orden
              <input className="w-16 rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-sm text-slate-900 focus:border-[#840028] focus:outline-none focus:ring-4 focus:ring-[#840028]/10" inputMode="numeric" value={form.sort_order} onChange={(e) => set("sort_order", Number(e.target.value) || 0)} />
            </label>
          </div>
          {error && <p className="w-full rounded-xl bg-red-50 px-3 py-2 text-sm text-red-700 sm:order-last">{error}</p>}
          <div className="flex gap-2">
            <button type="button" onClick={onClose} className="rounded-full border border-slate-200 px-5 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
              Cancelar
            </button>
            <button
              type="button"
              disabled={saving}
              onClick={submit}
              className="inline-flex items-center gap-2 rounded-full bg-[#840028] px-5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-[#6e0021] disabled:opacity-60"
            >
              {saving && <Loader2 className="h-4 w-4 animate-spin" />} Guardar concurso
            </button>
          </div>
        </div>
      </div>
    </div>
  );
}

/* ------------------------------------------------------------------ */
/* Pagina                                                              */
/* ------------------------------------------------------------------ */

function statusOf(c: ContestRecord, today: string) {
  const start = String(c.starts_on).slice(0, 10);
  const end = String(c.ends_on).slice(0, 10);
  if (!c.is_active) return { label: "Oculto", cls: "bg-slate-100 text-slate-500" };
  if (today < start) return { label: "Programado", cls: "bg-sky-50 text-sky-700" };
  if (today > end) return { label: "Terminado", cls: "bg-slate-100 text-slate-600" };
  return { label: "En curso", cls: "bg-emerald-50 text-emerald-700" };
}

export default function ContestsAdminPage() {
  const [contests, setContests] = useState<ContestRecord[]>([]);
  const [options, setOptions] = useState<ContestOptions | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState("");
  const [editing, setEditing] = useState<{ id?: number; input: ContestInput } | null>(null);
  const [preview, setPreview] = useState<ContestProgress | null>(null);
  const [previewLoading, setPreviewLoading] = useState<number | null>(null);
  const [today] = useState(() => new Date().toISOString().slice(0, 10));

  async function load() {
    try {
      const [list, opts] = await Promise.all([getAdminContests(), getContestOptions().catch(() => null)]);
      setContests(list);
      setOptions(opts);
      setError("");
    } catch (err) {
      setError(apiErrorMessage(err, "No se pudieron cargar los concursos."));
    } finally {
      setLoading(false);
    }
  }

  useEffect(() => {
    load();
  }, []);

  async function toggle(c: ContestRecord) {
    await setContestStatus(c.id, !c.is_active);
    load();
  }

  async function remove(c: ContestRecord) {
    if (!window.confirm(`¿Eliminar el concurso "${c.name}"? Se borra su configuración; las ventas no se tocan.`)) return;
    await deleteContest(c.id);
    load();
  }

  async function openPreview(c: ContestRecord) {
    setPreviewLoading(c.id);
    try {
      setPreview(await previewContest(c.id));
    } finally {
      setPreviewLoading(null);
    }
  }

  return (
    <main className="min-h-[calc(100vh-80px)] bg-[#f7f7f9] pb-12 text-slate-900">
      <div className="mx-auto max-w-6xl px-4 pt-7 sm:px-6 sm:pt-9 lg:px-8">
        <Link
          to="/concursos"
          className="inline-flex items-center gap-2 rounded-lg text-sm font-medium text-slate-500 transition hover:text-[#840028] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#840028] focus-visible:ring-offset-4"
        >
          <ArrowLeft className="h-4 w-4" /> Ver como asesor
        </Link>

        <div className="mb-7 mt-7 flex flex-wrap items-end justify-between gap-4">
          <div>
            <p className="mb-2 text-[11px] font-bold uppercase tracking-[0.2em] text-[#840028]">Presupuesto</p>
            <h1 className="text-3xl font-bold tracking-tight sm:text-4xl">{editing ? (editing.id ? `Editar · ${editing.input.name}` : "Nuevo concurso") : "Administrar concursos"}</h1>
            <p className="mt-2 text-sm text-slate-500">Configura reglas, productos y metas. Los avances y rankings se calculan solos con las ventas cargadas.</p>
          </div>
          {!editing && (
            <button
              type="button"
              onClick={() => setEditing({ input: emptyContest(today) })}
              className="inline-flex items-center gap-2 rounded-full bg-[#840028] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#6e0021]"
            >
              <Plus className="h-4 w-4" /> Nuevo concurso
            </button>
          )}
        </div>

        {error && <div className="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{error}</div>}

        {editing ? (
          <Editor
            key={editing.id ?? "new"}
            id={editing.id}
            initial={editing.input}
            options={options}
            onClose={() => setEditing(null)}
            onSaved={() => {
              setEditing(null);
              load();
            }}
          />
        ) : loading ? (
          <div className="flex items-center justify-center gap-2 py-24 text-slate-500">
            <Loader2 className="h-5 w-5 animate-spin text-[#840028]" /> Cargando…
          </div>
        ) : contests.length === 0 ? (
          <div className="flex flex-col items-center rounded-3xl border border-dashed border-slate-200 bg-white py-20 text-center">
            <Trophy className="h-9 w-9 text-[#840028]/50" />
            <p className="mt-3 font-semibold text-slate-900">Todavía no hay concursos</p>
            <p className="mt-1 text-sm text-slate-500">Crea el primero con el botón «Nuevo concurso».</p>
          </div>
        ) : (
          <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
            {contests.map((c) => {
              const st = statusOf(c, today);
              return (
                <article key={c.id} className="flex flex-col rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-[#840028]/30 hover:shadow-[0_10px_24px_-12px_rgba(132,0,40,0.25)]">
                  <div className="flex items-start justify-between gap-3">
                    <span className="grid h-11 w-11 flex-none place-items-center rounded-xl bg-[#840028]/[0.07] text-[#840028]">
                      <Trophy className="h-5 w-5" strokeWidth={1.8} />
                    </span>
                    <span className={`rounded-full px-2.5 py-1 text-xs font-bold ${st.cls}`}>{st.label}</span>
                  </div>
                  <p className="mt-4 text-[11px] font-semibold uppercase tracking-wider text-slate-400">{c.section_title || "Concurso"}</p>
                  <h3 className="text-lg font-bold text-slate-900">{c.name}</h3>
                  <p className="text-sm text-slate-500">{c.headline}</p>
                  <div className="mb-5 mt-3 flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-500">
                    <span className="inline-flex items-center gap-1">
                      <CalendarDays className="h-3.5 w-3.5" /> {fdate(String(c.starts_on))} – {fdate(String(c.ends_on))}
                    </span>
                    <span className="inline-flex items-center gap-1">
                      <Target className="h-3.5 w-3.5" /> {c.tracks.map((t) => t.name).join(" · ")}
                    </span>
                    <span className="inline-flex items-center gap-1">
                      <Package className="h-3.5 w-3.5" /> {c.filters.length} filtro(s)
                    </span>
                  </div>
                  <div className="mt-auto flex items-center gap-1 border-t border-slate-100 pt-3">
                    <button
                      type="button"
                      onClick={() => setEditing({ id: c.id, input: toInput(c) })}
                      className="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full bg-[#840028] px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-[#6e0021]"
                    >
                      <Pencil className="h-3.5 w-3.5" /> Editar
                    </button>
                    <button
                      type="button"
                      onClick={() => openPreview(c)}
                      className="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:border-[#840028]/40 hover:text-[#840028]"
                    >
                      {previewLoading === c.id ? <Loader2 className="h-3.5 w-3.5 animate-spin" /> : <Eye className="h-3.5 w-3.5" />} Vista previa
                    </button>
                    <span className="flex-1" />
                    <button type="button" onClick={() => toggle(c)} className="rounded-full px-2.5 py-1.5 text-xs font-semibold text-slate-500 transition hover:bg-slate-100 hover:text-[#840028]">
                      {c.is_active ? "Ocultar" : "Publicar"}
                    </button>
                    <IconButton icon={Trash2} danger label="Eliminar concurso" onClick={() => remove(c)} />
                  </div>
                </article>
              );
            })}
          </div>
        )}

        {preview && (
          <div className="fixed inset-0 z-50 overflow-auto bg-slate-900/50 p-4 backdrop-blur-sm sm:p-8" onClick={() => setPreview(null)}>
            <div className="mx-auto max-w-6xl rounded-[28px] bg-[#f7f7f9] p-4 shadow-2xl sm:p-6" onClick={(e) => e.stopPropagation()}>
              <div className="mb-4 flex items-center justify-between">
                <p className="text-[11px] font-bold uppercase tracking-[0.2em] text-[#840028]">Vista previa · {preview.name}</p>
                <IconButton icon={X} label="Cerrar vista previa" onClick={() => setPreview(null)} />
              </div>
              <ContestView contest={preview} />
            </div>
          </div>
        )}
      </div>
    </main>
  );
}
