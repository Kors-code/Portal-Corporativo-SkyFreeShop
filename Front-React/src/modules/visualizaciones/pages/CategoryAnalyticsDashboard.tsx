import { useEffect, useState } from "react";
import { ArrowLeft, BarChart3, RefreshCw } from "lucide-react";
import { Link } from "react-router-dom";
import CategoryProjectionTable from "../components/CategoryProjectionTable";
import { getCategoryAnalytics, type CategoryAnalyticsResponse } from "../services/visualizacionesService";

export default function CategoryAnalyticsDashboard() {
  const [data, setData] = useState<CategoryAnalyticsResponse | null>(null);
  const [budgetId, setBudgetId] = useState("");
  const [store, setStore] = useState("");
  const [asOf, setAsOf] = useState("");
  const [refresh, setRefresh] = useState(0);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState("");

  useEffect(() => {
    const controller = new AbortController();
    setLoading(true);
    setError("");
    getCategoryAnalytics({ budget_id: budgetId ? Number(budgetId) : undefined, as_of: asOf || undefined, pdvs: store ? [store] : [] }, controller.signal)
      .then(setData)
      .catch(() => {
        if (!controller.signal.aborted) setError("No se pudo cargar la analítica por categorías. Intenta actualizar.");
      })
      .finally(() => { if (!controller.signal.aborted) setLoading(false); });
    return () => controller.abort();
  }, [budgetId, store, asOf, refresh]);

  const budget = data?.budgets.find((row) => row.id === (Number(budgetId) || data.filters.budget_id));
  return <div className="space-y-5 text-slate-950">
    <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
      <Link to="/visualizaciones" className="inline-flex items-center gap-1 text-xs font-bold text-primary"><ArrowLeft size={14} />Visualizaciones</Link>
      <div className="mt-3 flex flex-wrap items-center justify-between gap-4">
        <div>
          <p className="flex items-center gap-2 text-xs font-bold uppercase tracking-wide text-primary"><BarChart3 size={15} />Analítica</p>
          <h1 className="mt-1 text-2xl font-black">Analítica por categorías</h1>
          <p className="mt-2 text-sm font-medium text-slate-500">Consulta cuánto se proyecta cumplir en cada categoría al cierre del presupuesto, separado por tienda.</p>
        </div>
        <button onClick={() => setRefresh((value) => value + 1)} disabled={loading} className="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-bold text-white disabled:opacity-50"><RefreshCw size={16} />Actualizar</button>
      </div>
      <div className="mt-5 grid gap-4 md:grid-cols-3">
        <label className="text-xs font-bold text-slate-600">Presupuesto
          <select value={budgetId || data?.filters.budget_id || ""} disabled={!data} onChange={(event) => { setBudgetId(event.target.value); setAsOf(""); }} className="mt-2 h-11 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm font-semibold">
            {!data && <option value="">Cargando…</option>}
            {data?.budgets.map((row) => <option key={row.id} value={row.id}>{row.name}</option>)}
          </select>
        </label>
        <label className="text-xs font-bold text-slate-600">Tienda
          <select value={store} onChange={(event) => setStore(event.target.value)} className="mt-2 h-11 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm font-semibold">
            <option value="">Ambas tiendas</option><option value="COLS1">Salidas · COLS1</option><option value="COLS2">Llegadas · COLS2</option>
          </select>
        </label>
        <label className="text-xs font-bold text-slate-600">Fecha de corte
          <input type="date" value={asOf || data?.projection.as_of || ""} min={budget?.start_date} max={budget?.end_date} disabled={!data} onChange={(event) => setAsOf(event.target.value)} className="mt-2 h-11 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm font-semibold" />
        </label>
      </div>
    </section>
    {error ? <div role="alert" className="rounded-xl border border-red-200 bg-red-50 p-4 text-sm font-bold text-red-700">{error}</div> : <CategoryProjectionTable projection={data?.projection} loading={loading} />}
  </div>;
}
