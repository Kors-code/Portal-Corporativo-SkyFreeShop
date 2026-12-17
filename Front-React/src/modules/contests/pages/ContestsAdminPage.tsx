import { useEffect, useMemo, useState, type ReactNode } from "react";
import { ArrowLeft, Eye, Loader2, Pencil, Plus, Trash2, X } from "lucide-react";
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

const MODE_LABEL: Record<ContestTrackInput["mode"], string> = {
  race: "Carrera: ganan los primeros N en llegar a la meta individual",
  top: "Ranking: ganan los N que más vendan al cierre",
  target: "Solo meta del equipo (sin ranking)",
};
const FILTER_LABEL: Record<ContestFilterInput["type"], string> = {
  product_code: "Código de producto",
  brand: "Marca (contiene)",
  provider: "Proveedor (contiene)",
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

const emptyContest = (): ContestInput => {
  const today = new Date().toISOString().slice(0, 10);
  return {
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
  };
};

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
const input = "w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-sm focus:border-[#0F5C57] focus:outline-none focus:ring-1 focus:ring-[#0F5C57]";

function Field({ label, hint, children }: { label: string; hint?: string; children: ReactNode }) {
  return (
    <label className="block text-sm">
      <span className="mb-1 block font-medium text-slate-700">{label}</span>
      {children}
      {hint && <span className="mt-1 block text-xs text-slate-500">{hint}</span>}
    </label>
  );
}

function Section({ title, action, children }: { title: string; action?: ReactNode; children: ReactNode }) {
  return (
    <section className="rounded-xl border border-slate-200 bg-white p-4">
      <div className="mb-3 flex items-center justify-between gap-2">
        <h3 className="font-semibold text-slate-900">{title}</h3>
        {action}
      </div>
      <div className="space-y-3">{children}</div>
    </section>
  );
}

function AddButton({ onClick, children }: { onClick: () => void; children: ReactNode }) {
  return (
    <button type="button" onClick={onClick} className="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-sm font-semibold text-[#0F5C57] hover:bg-[#E3EFEC]">
      <Plus className="h-4 w-4" /> {children}
    </button>
  );
}

function RemoveButton({ onClick, label }: { onClick: () => void; label: string }) {
  return (
    <button type="button" onClick={onClick} aria-label={label} title={label} className="rounded-lg p-2 text-slate-500 hover:bg-red-50 hover:text-red-600">
      <Trash2 className="h-4 w-4" />
    </button>
  );
}

/** Meses entre dos fechas, formato YYYY-MM. */
function monthsBetween(from: string, to: string) {
  const out: string[] = [];
  if (!from || !to || from > to) return out;
  let [y, m] = from.slice(0, 7).split("-").map(Number);
  const [ey, em] = to.slice(0, 7).split("-").map(Number);
  while (y < ey || (y === ey && m <= em)) {
    out.push(`${y}-${String(m).padStart(2, "0")}`);
    m += 1;
    if (m > 12) {
      m = 1;
      y += 1;
    }
    if (out.length > 36) break;
  }
  return out;
}

function Editor({
  initial,
  id,
  options,
  onClose,
  onSaved,
}: {
  initial: ContestInput;
  id?: number;
  options: ContestOptions | null;
  onClose: () => void;
  onSaved: () => void;
}) {
  const [form, setForm] = useState<ContestInput>(initial);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState("");
  const [products, setProducts] = useState<Awaited<ReturnType<typeof previewContestProducts>> | null>(null);
  const [productsLoading, setProductsLoading] = useState(false);
  const [sellerSearch, setSellerSearch] = useState("");

  const set = <K extends keyof ContestInput>(key: K, value: ContestInput[K]) => setForm((f) => ({ ...f, [key]: value }));
  const setTrack = (i: number, patch: Partial<ContestTrackInput>) =>
    setForm((f) => ({ ...f, tracks: f.tracks.map((t, j) => (j === i ? { ...t, ...patch } : t)) }));
  const setFilter = (i: number, patch: Partial<ContestFilterInput>) =>
    setForm((f) => ({ ...f, filters: f.filters.map((t, j) => (j === i ? { ...t, ...patch } : t)) }));

  const pdvs = useMemo(() => Array.from(new Set([...(options?.pdvs ?? []), "COLS1", "COLS2"])).sort(), [options]);
  const pdvLabel = (p: string) => (options?.pdv_labels?.[p] ? `${options.pdv_labels[p]} (${p})` : p);
  const months = monthsBetween(form.starts_on, form.ends_on);
  const sellersById = useMemo(() => new Map((options?.sellers ?? []).map((s) => [s.id, s])), [options]);
  const sellerMatches = useMemo(() => {
    const q = norm(sellerSearch.trim());
    if (!q) return [];
    return (options?.sellers ?? []).filter((s) => !form.excluded_seller_ids.includes(s.id) && (norm(s.name ?? "").includes(q) || norm(s.code ?? "").includes(q))).slice(0, 8);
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
    <div className="space-y-4">
      <div className="flex items-center justify-between">
        <h2 className="text-xl font-semibold text-slate-900">{id ? `Editar: ${initial.name}` : "Nuevo concurso"}</h2>
        <button type="button" onClick={onClose} className="rounded-lg p-2 text-slate-500 hover:bg-slate-100" aria-label="Cerrar">
          <X className="h-5 w-5" />
        </button>
      </div>

      <Section title="Lo que ve el asesor">
        <div className="grid gap-3 sm:grid-cols-2">
          <Field label="Nombre de la pestaña *">
            <input className={input} value={form.name} onChange={(e) => set("name", e.target.value)} placeholder="La Hechicera" />
          </Field>
          <Field label="Proveedor / patrocinador">
            <input className={input} value={form.sponsor ?? ""} onChange={(e) => set("sponsor", e.target.value)} />
          </Field>
          <Field label="Tipo (encabezado de sección)">
            <input className={input} value={form.section_title ?? ""} onChange={(e) => set("section_title", e.target.value)} placeholder="Concurso de asesores" />
          </Field>
          <Field label="Título del premio">
            <input className={input} value={form.headline ?? ""} onChange={(e) => set("headline", e.target.value)} placeholder="Viaje a Barranquilla" />
          </Field>
          <Field label="Inicio *">
            <input type="date" className={input} value={form.starts_on} onChange={(e) => set("starts_on", e.target.value)} />
          </Field>
          <Field label="Fin *">
            <input type="date" className={input} value={form.ends_on} onChange={(e) => set("ends_on", e.target.value)} />
          </Field>
        </div>
        <Field label="Frase destacada" hint="Opcional. Ej: Vende Ron Coloma y gana">
          <input className={input} value={form.tagline ?? ""} onChange={(e) => set("tagline", e.target.value)} />
        </Field>
        <Field label="Reglas" hint="Una regla por línea. Usa **texto** para resaltar en negrita.">
          <textarea className={input} rows={4} value={form.rules ?? ""} onChange={(e) => set("rules", e.target.value)} />
        </Field>
        <Field label="Premio">
          <textarea className={input} rows={2} value={form.prize ?? ""} onChange={(e) => set("prize", e.target.value)} />
        </Field>
        <div className="grid gap-3 sm:grid-cols-2">
          <Field label="Nota (verde)">
            <textarea className={input} rows={3} value={form.notes ?? ""} onChange={(e) => set("notes", e.target.value)} />
          </Field>
          <Field label="Aviso (amarillo)" hint="Para condiciones que aún se están confirmando.">
            <textarea className={input} rows={3} value={form.warning ?? ""} onChange={(e) => set("warning", e.target.value)} />
          </Field>
        </div>
      </Section>

      <Section
        title="Productos que cuentan *"
        action={<AddButton onClick={() => set("filters", [...form.filters, { type: "product_code", value: "", label: "", target: null }])}>Agregar</AddButton>}
      >
        <p className="text-xs text-slate-500">Cuenta toda venta que cumpla cualquiera de estas filas. La meta por producto es opcional y solo se muestra como referencia.</p>
        {form.filters.map((f, i) => (
          <div key={i} className="grid gap-2 sm:grid-cols-[170px_1fr_1fr_110px_auto]">
            <select className={input} value={f.type} onChange={(e) => setFilter(i, { type: e.target.value as ContestFilterInput["type"] })} aria-label="Tipo de filtro">
              {Object.entries(FILTER_LABEL).map(([k, v]) => (
                <option key={k} value={k}>
                  {v}
                </option>
              ))}
            </select>
            <input className={input} value={f.value} onChange={(e) => setFilter(i, { value: e.target.value })} placeholder={f.type === "product_code" ? "181076" : "HECHICERA"} aria-label="Valor" />
            <input className={input} value={f.label ?? ""} onChange={(e) => setFilter(i, { label: e.target.value })} placeholder="Nombre para mostrar" aria-label="Nombre para mostrar" />
            <input className={input} inputMode="decimal" value={f.target ?? ""} onChange={(e) => setFilter(i, { target: numOrNull(e.target.value) })} placeholder="Meta" aria-label="Meta del producto" />
            <RemoveButton label="Quitar producto" onClick={() => set("filters", form.filters.filter((_, j) => j !== i))} />
          </div>
        ))}
        <div>
          <button type="button" onClick={checkProducts} className="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-medium hover:bg-slate-50">
            {productsLoading ? <Loader2 className="h-4 w-4 animate-spin" /> : <Eye className="h-4 w-4" />} Ver productos que cuentan
          </button>
          {products && (
            <div className="mt-2 rounded-lg bg-slate-50 p-3 text-sm">
              <p className="font-medium">{products.count === 0 ? "Ningún producto del catálogo coincide. Revisa los filtros." : `${products.count} productos coinciden.`}</p>
              {products.items.length > 0 && (
                <ul className="mt-2 max-h-56 overflow-auto text-xs text-slate-600">
                  {products.items.map((p) => (
                    <li key={p.product_code + p.description} className="border-t border-slate-200 py-1">
                      <b>{p.product_code}</b> · {p.description} · {p.brand}
                    </li>
                  ))}
                </ul>
              )}
            </div>
          )}
        </div>
      </Section>

      <Section title="Cómo se mide *" action={<AddButton onClick={() => set("tracks", [...form.tracks, emptyTrack()])}>Agregar medición</AddButton>}>
        {form.tracks.map((t, i) => (
          <div key={i} className="rounded-lg border border-slate-200 p-3">
            <div className="grid gap-3 sm:grid-cols-[1fr_auto]">
              <Field label="Nombre">
                <input className={input} value={t.name} onChange={(e) => setTrack(i, { name: e.target.value })} placeholder="Departures" />
              </Field>
              <div className="flex items-end">
                {form.tracks.length > 1 && <RemoveButton label="Quitar medición" onClick={() => set("tracks", form.tracks.filter((_, j) => j !== i))} />}
              </div>
            </div>
            <div className="mt-3">
              <span className="mb-1 block text-sm font-medium text-slate-700">Tiendas</span>
              <div className="flex flex-wrap gap-2">
                {pdvs.map((p) => (
                  <label key={p} className="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-2 py-1 text-sm">
                    <input
                      type="checkbox"
                      checked={t.pdvs.includes(p)}
                      onChange={(e) => setTrack(i, { pdvs: e.target.checked ? [...t.pdvs, p] : t.pdvs.filter((x) => x !== p) })}
                    />
                    {pdvLabel(p)}
                  </label>
                ))}
              </div>
              <span className="mt-1 block text-xs text-slate-500">Sin marcar = todas las tiendas cargadas en el portal.</span>
            </div>
            <div className="mt-3 grid gap-3 sm:grid-cols-2">
              <Field label="Cómo se gana">
                <select className={input} value={t.mode} onChange={(e) => setTrack(i, { mode: e.target.value as ContestTrackInput["mode"] })}>
                  {Object.entries(MODE_LABEL).map(([k, v]) => (
                    <option key={k} value={k}>
                      {v}
                    </option>
                  ))}
                </select>
              </Field>
              {t.mode !== "target" && (
                <Field label="Número de ganadores">
                  <input className={input} inputMode="numeric" value={t.winner_count ?? ""} onChange={(e) => setTrack(i, { winner_count: numOrNull(e.target.value) })} />
                </Field>
              )}
              {t.mode !== "target" && (
                <Field label="El ranking se mide en">
                  <select className={input} value={t.metric} onChange={(e) => setTrack(i, { metric: e.target.value as ContestTrackInput["metric"] })}>
                    <option value="usd">USD vendidos</option>
                    <option value="units">Unidades / botellas</option>
                  </select>
                </Field>
              )}
              {t.mode === "race" && (
                <Field label={`Meta individual (${t.metric === "usd" ? "USD" : "unidades"}) *`}>
                  <input className={input} inputMode="decimal" value={t.advisor_target ?? ""} onChange={(e) => setTrack(i, { advisor_target: numOrNull(e.target.value) })} />
                </Field>
              )}
              <Field label="La meta del equipo se mide en">
                <select className={input} value={t.target_metric} onChange={(e) => setTrack(i, { target_metric: e.target.value as ContestTrackInput["metric"], ...(t.mode === "target" ? { metric: e.target.value as ContestTrackInput["metric"] } : {}) })}>
                  <option value="usd">USD vendidos</option>
                  <option value="units">Unidades / botellas</option>
                </select>
              </Field>
              <Field label="Periodo de la meta">
                <select className={input} value={t.period} onChange={(e) => setTrack(i, { period: e.target.value as ContestTrackInput["period"] })}>
                  <option value="contest">Todo el concurso</option>
                  <option value="monthly">Cada mes (meta mensual)</option>
                </select>
              </Field>
              <Field label={t.period === "monthly" ? "Meta del equipo por defecto" : "Meta del equipo"} hint="Vacío = sin meta del equipo.">
                <input className={input} inputMode="decimal" value={t.store_target ?? ""} onChange={(e) => setTrack(i, { store_target: numOrNull(e.target.value) })} />
              </Field>
              <label className="flex items-center gap-2 self-end text-sm">
                <input type="checkbox" checked={t.show_breakdown} onChange={(e) => setTrack(i, { show_breakdown: e.target.checked })} />
                Mostrar avance por producto
              </label>
            </div>
            {t.period === "monthly" && months.length > 0 && (
              <div className="mt-3">
                <span className="mb-1 block text-sm font-medium text-slate-700">Meta por mes</span>
                <div className="grid grid-cols-2 gap-2 sm:grid-cols-4">
                  {months.map((m) => (
                    <label key={m} className="text-xs text-slate-600">
                      {m}
                      <input
                        className={input}
                        inputMode="decimal"
                        value={t.monthly_targets[m] ?? ""}
                        onChange={(e) => setTrack(i, { monthly_targets: { ...t.monthly_targets, [m]: numOrNull(e.target.value) } })}
                      />
                    </label>
                  ))}
                </div>
              </div>
            )}
          </div>
        ))}
      </Section>

      <Section title="Asesores que no compiten">
        <p className="text-xs text-slate-500">Aparecen en el ranking sin posición ni premio (por ejemplo, brand ambassadors). Sus ventas sí suman a la meta del equipo.</p>
        <Field label="Etiqueta">
          <input className={input} value={form.excluded_label ?? ""} onChange={(e) => set("excluded_label", e.target.value)} placeholder="B.A. · aparte" />
        </Field>
        <div className="flex flex-wrap gap-2">
          {form.excluded_seller_ids.map((sid) => (
            <span key={sid} className="inline-flex items-center gap-1 rounded-full bg-[#FBEFD3] px-2.5 py-1 text-sm text-[#6B4300]">
              {sellersById.get(sid)?.name ?? `#${sid}`}
              <button type="button" aria-label="Quitar" onClick={() => set("excluded_seller_ids", form.excluded_seller_ids.filter((x) => x !== sid))}>
                <X className="h-3.5 w-3.5" />
              </button>
            </span>
          ))}
        </div>
        <div className="relative">
          <input className={input} value={sellerSearch} onChange={(e) => setSellerSearch(e.target.value)} placeholder="Buscar asesor por nombre o código" />
          {sellerMatches.length > 0 && (
            <ul className="absolute z-10 mt-1 w-full rounded-lg border border-slate-200 bg-white shadow">
              {sellerMatches.map((s) => (
                <li key={s.id}>
                  <button
                    type="button"
                    className="w-full px-3 py-2 text-left text-sm hover:bg-slate-50"
                    onClick={() => {
                      set("excluded_seller_ids", [...form.excluded_seller_ids, s.id]);
                      setSellerSearch("");
                    }}
                  >
                    {s.name} <span className="text-slate-400">· {s.code}</span>
                  </button>
                </li>
              ))}
            </ul>
          )}
        </div>
      </Section>

      <Section title="Push money (opcional)" action={<AddButton onClick={() => set("push_rates", [...form.push_rates, { label: "", value: "" }])}>Agregar tarifa</AddButton>}>
        <div className="grid gap-3 sm:grid-cols-2">
          <Field label="Título">
            <input className={input} value={form.push_title ?? ""} onChange={(e) => set("push_title", e.target.value)} placeholder="Pago por venta" />
          </Field>
          <Field label="Subtítulo">
            <input className={input} value={form.push_subtitle ?? ""} onChange={(e) => set("push_subtitle", e.target.value)} placeholder="Lo paga el proveedor directo al asesor" />
          </Field>
        </div>
        {form.push_rates.map((r, i) => (
          <div key={i} className="grid gap-2 sm:grid-cols-[1fr_160px_auto]">
            <input className={input} value={r.label} onChange={(e) => set("push_rates", form.push_rates.map((x, j) => (j === i ? { ...x, label: e.target.value } : x)))} placeholder="Producto · por botella" aria-label="Producto" />
            <input className={input} value={r.value} onChange={(e) => set("push_rates", form.push_rates.map((x, j) => (j === i ? { ...x, value: e.target.value } : x)))} placeholder="USD 1,50" aria-label="Valor" />
            <RemoveButton label="Quitar tarifa" onClick={() => set("push_rates", form.push_rates.filter((_, j) => j !== i))} />
          </div>
        ))}
        <Field label="Nota del push money">
          <textarea className={input} rows={2} value={form.push_notes ?? ""} onChange={(e) => set("push_notes", e.target.value)} />
        </Field>
      </Section>

      <div className="flex flex-wrap items-center gap-3">
        <label className="flex items-center gap-2 text-sm">
          <input type="checkbox" checked={form.is_active} onChange={(e) => set("is_active", e.target.checked)} /> Visible para los asesores
        </label>
        <label className="flex items-center gap-2 text-sm">
          Orden
          <input className={`${input} w-20`} inputMode="numeric" value={form.sort_order} onChange={(e) => set("sort_order", Number(e.target.value) || 0)} />
        </label>
      </div>

      {error && <div className="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{error}</div>}

      <div className="flex gap-2">
        <button
          type="button"
          disabled={saving}
          onClick={submit}
          className="inline-flex items-center gap-2 rounded-lg bg-[#0F5C57] px-4 py-2 font-semibold text-white disabled:opacity-60"
        >
          {saving && <Loader2 className="h-4 w-4 animate-spin" />} Guardar
        </button>
        <button type="button" onClick={onClose} className="rounded-lg border border-slate-300 px-4 py-2 font-medium">
          Cancelar
        </button>
      </div>
    </div>
  );
}

export default function ContestsAdminPage() {
  const [contests, setContests] = useState<ContestRecord[]>([]);
  const [options, setOptions] = useState<ContestOptions | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState("");
  const [editing, setEditing] = useState<{ id?: number; input: ContestInput } | null>(null);
  const [preview, setPreview] = useState<ContestProgress | null>(null);
  const [previewLoading, setPreviewLoading] = useState<number | null>(null);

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
    <div className="min-h-screen bg-slate-50 p-4 sm:p-6">
      <div className="mx-auto max-w-5xl">
        <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
          <div>
            <Link to="/concursos" className="inline-flex items-center gap-1 text-sm text-[#0F5C57]">
              <ArrowLeft className="h-4 w-4" /> Ver como asesor
            </Link>
            <h1 className="text-2xl font-semibold text-slate-900">Administrar concursos</h1>
            <p className="text-sm text-slate-500">Configura reglas, productos y metas. Los avances y rankings se calculan solos con las ventas cargadas.</p>
          </div>
          {!editing && (
            <button
              type="button"
              onClick={() => setEditing({ input: emptyContest() })}
              className="inline-flex items-center gap-1.5 rounded-lg bg-[#0F5C57] px-4 py-2 font-semibold text-white"
            >
              <Plus className="h-4 w-4" /> Nuevo concurso
            </button>
          )}
        </div>

        {error && <div className="mb-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{error}</div>}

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
          <div className="flex items-center gap-2 py-10 text-slate-500">
            <Loader2 className="h-5 w-5 animate-spin" /> Cargando…
          </div>
        ) : contests.length === 0 ? (
          <p className="py-10 text-center text-slate-500">Todavía no hay concursos.</p>
        ) : (
          <div className="overflow-hidden rounded-xl border border-slate-200 bg-white">
            {contests.map((c) => (
              <div key={c.id} className="flex flex-wrap items-center gap-3 border-t border-slate-100 px-4 py-3 first:border-t-0">
                <div className="min-w-[200px] flex-1">
                  <div className="font-semibold text-slate-900">
                    {c.name}
                    {!c.is_active && <span className="ml-2 rounded bg-slate-100 px-1.5 py-0.5 text-xs font-medium text-slate-500">Oculto</span>}
                  </div>
                  <div className="text-sm text-slate-500">
                    {c.headline || c.section_title} · {fdate(String(c.starts_on))} – {fdate(String(c.ends_on))} · {c.tracks.length} medición(es) · {c.filters.length} filtro(s)
                  </div>
                </div>
                <div className="flex items-center gap-1">
                  <button type="button" onClick={() => openPreview(c)} className="rounded-lg p-2 text-slate-600 hover:bg-slate-100" title="Vista previa" aria-label="Vista previa">
                    {previewLoading === c.id ? <Loader2 className="h-4 w-4 animate-spin" /> : <Eye className="h-4 w-4" />}
                  </button>
                  <button type="button" onClick={() => setEditing({ id: c.id, input: toInput(c) })} className="rounded-lg p-2 text-slate-600 hover:bg-slate-100" title="Editar" aria-label="Editar">
                    <Pencil className="h-4 w-4" />
                  </button>
                  <button type="button" onClick={() => toggle(c)} className="rounded-lg px-2 py-1 text-sm font-medium text-[#0F5C57] hover:bg-[#E3EFEC]">
                    {c.is_active ? "Ocultar" : "Publicar"}
                  </button>
                  <RemoveButton label="Eliminar concurso" onClick={() => remove(c)} />
                </div>
              </div>
            ))}
          </div>
        )}

        {preview && (
          <div className="fixed inset-0 z-50 flex justify-center overflow-auto bg-black/40 p-4" onClick={() => setPreview(null)}>
            <div className="h-fit w-full max-w-[720px] rounded-2xl bg-[#F6F4EF] px-4 pb-6 text-[#1B2420]" onClick={(e) => e.stopPropagation()}>
              <div className="sticky top-0 flex items-center justify-between bg-[#F6F4EF] py-3">
                <b>Vista previa · {preview.name}</b>
                <button type="button" onClick={() => setPreview(null)} className="rounded-lg p-2 hover:bg-black/5" aria-label="Cerrar vista previa">
                  <X className="h-5 w-5" />
                </button>
              </div>
              <ContestView contest={preview} query="" />
            </div>
          </div>
        )}
      </div>
    </div>
  );
}
