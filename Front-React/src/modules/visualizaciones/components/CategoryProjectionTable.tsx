import { Target } from "lucide-react";
import type { CategoryProjection } from "../services/visualizacionesService";

const usd = new Intl.NumberFormat("es-CO", { style: "currency", currency: "USD", maximumFractionDigits: 0 });
const pct = new Intl.NumberFormat("es-CO", { maximumFractionDigits: 1 });

export default function CategoryProjectionTable({ projection, loading }: {
  projection?: CategoryProjection;
  loading: boolean;
}) {
  const stores = Array.from(new Set(projection?.rows.map((row) => row.pdv) ?? []));
  return (
    <section className="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5" aria-busy={loading}>
      <div className="flex items-start gap-3">
        <div className="rounded-lg bg-primary/10 p-2 text-primary"><Target size={20} /></div>
        <div>
          <h2 className="text-lg font-black text-slate-950">Proyección de cumplimiento por categoría</h2>
          <p className="mt-1 text-sm font-medium text-slate-500">
            Venta acumulada / días calendario transcurridos × días del presupuesto. El porcentaje compara esa proyección con la meta de cada categoría y tienda.
          </p>
          {projection?.as_of && <p className="mt-2 text-xs font-bold text-slate-600">
            Acumulado {projection.start_date} al {projection.as_of} · {projection.elapsed_days} de {projection.period_days} días · Cierre proyectado {projection.end_date}
          </p>}
          {projection?.uses_default_split && <p className="mt-1 text-xs font-medium text-slate-500">
            Metas por categoría: reparto predeterminado de tiendas, Salidas 40% y Llegadas 60%.
          </p>}
        </div>
      </div>
      {loading ? <p className="mt-5 text-sm font-semibold text-slate-500">Actualizando proyección…</p> : stores.length === 0 ? (
        <p className="mt-5 text-sm font-semibold text-slate-500">No hay categorías disponibles para este presupuesto.</p>
      ) : <div className="mt-5 grid gap-5 2xl:grid-cols-2">
        {stores.map((store) => {
          const rows = projection!.rows.filter((row) => row.pdv === store);
          return <div key={store} className="min-w-0 overflow-hidden rounded-xl border border-slate-200">
            <h3 className="bg-slate-50 px-4 py-3 text-sm font-black text-slate-800">{rows[0].store} · {store}</h3>
            <div className="overflow-x-auto">
              <table className="w-full min-w-[570px] text-sm">
                <thead className="border-y border-slate-100 text-[11px] font-black uppercase text-slate-500">
                  <tr><th className="px-4 py-3 text-left">Categoría</th><th className="px-3 py-3 text-right">Venta USD</th><th className="px-3 py-3 text-right">Meta USD</th><th className="px-3 py-3 text-right">Proyección USD</th><th className="px-4 py-3 text-right">Cumplimiento proyectado</th></tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                  {rows.map((row) => {
                    const value = row.projected_compliance_pct;
                    const color = value === null ? "bg-slate-200" : value >= 100 ? "bg-emerald-600" : value >= 80 ? "bg-amber-500" : "bg-red-500";
                    return <tr key={row.category_code} className="hover:bg-slate-50">
                      <td className="px-4 py-3 text-xs font-bold text-slate-800">{row.category}</td>
                      <td className="px-3 py-3 text-right text-xs font-semibold tabular-nums">{usd.format(row.sales_usd)}</td>
                      <td className="px-3 py-3 text-right text-xs font-semibold tabular-nums">{row.target_usd === null ? "Sin meta" : usd.format(row.target_usd)}</td>
                      <td className="px-3 py-3 text-right text-xs font-semibold tabular-nums">{row.projected_sales_usd === null ? "Sin datos" : usd.format(row.projected_sales_usd)}</td>
                      <td className="px-4 py-3 text-right">
                        <span className="text-sm font-black tabular-nums">{value === null ? row.target_usd === null ? "Sin meta" : "Sin datos" : `${pct.format(value)}%`}</span>
                        <div className="mt-1 h-1.5 overflow-hidden rounded-full bg-slate-100"><div className={`h-full rounded-full ${color}`} style={{ width: `${Math.max(0, Math.min(value ?? 0, 100))}%` }} /></div>
                      </td>
                    </tr>;
                  })}
                </tbody>
              </table>
            </div>
          </div>;
        })}
      </div>}
    </section>
  );
}
