import { useEffect, useMemo, useState } from 'react';
import api from '../../../api/axios';
import { hasPermission } from '../../../auth/auth';

/* ================= TYPES ================= */
type SaleRow = {
  id?: number | string; // opcional si el backend lo provee
  sale_date: string;
  folio: string;
  product: string;
  amount_cop: number;
  value_usd: number;
  exchange_rate?: number | null;

  // campos adicionales que pueden venir del backend
  provider?: string;
  brand?: string;

  commission_amount?: number | null;

  is_provisional?: boolean;
  category_code?: string;

  // clave única generada en frontend (fallback si no hay id)
  rowKey?: string;
  
};



export default function CommissionDetailModal({
  userId,
  budgetIds,
  dateFrom,
  dateTo,
  summaryTotals,
  onClose
}: {
  userId: number;
  budgetIds: number[]; // ahora recibe un array de presupuestos
  dateFrom?: string;
  dateTo?: string;
  summaryTotals?: {
    total_sales_usd?: number | null;
    total_sales_cop?: number | null;
  };
  onClose: () => void;
}) {
  const [loading, setLoading] = useState(true);
  const [sales, setSales] = useState<SaleRow[]>([]);
  const [categories, setCategories] = useState<any[]>([]);
  const [totals, setTotals] = useState<any>(null);
  const [budgetInfo, setBudgetInfo] = useState<any>(null); // info retornada por el API (puede ser agregado)
  const [userBudgetUsd, setUserBudgetUsd] = useState<number>(0);
  const [userName, setUserName] = useState<string>('Vendedor');

  const [filterCat, setFilterCat] = useState<string>('ALL');
  const [search, setSearch] = useState('');
  const [categoryView, setCategoryView] = useState<'cards' | 'table'>('cards');

  // nuevos filtros
  const [filterProvider, setFilterProvider] = useState<string>('ALL');
  const [filterBrand, setFilterBrand] = useState<string>('ALL');
  const [filterProduct, setFilterProduct] = useState<string>('ALL');
  const [filterFolios, setFilterFolios] = useState<string[]>([]); // multi-select for folios

  // Turnos: mostramos el total agregado, pero permitimos editar por presupuesto individual
  const [assignedTurnsTotal, setAssignedTurnsTotal] = useState<number>(0); // suma de turnos asignados en budgets seleccionados
  const [selectedBudgetForEdit, setSelectedBudgetForEdit] = useState<number | null>(null); // presupuesto a editar
  const [editedTurns, setEditedTurns] = useState<number>(0); // input editable para el presupuesto seleccionado
  const [savingTurns, setSavingTurns] = useState(false);

  // Guardar una representación string de budgetIds en el effect deps para detectar cambios en order/values
  const budgetIdsKey = (budgetIds || []).join(',');
  const dateRangeKey = `${dateFrom ?? ''}|${dateTo ?? ''}`;
// DÍAS LABORADOS
const [daysWorked, setDaysWorked] = useState<{
  date: string;
  tickets_count: number;
  sales_usd: number;
  sales_cop: number;
  lines_count: number;
}[]>([]);

  // Construye query params con budget_ids[]
  const buildBudgetParams = (ids: number[]) => {
    const p = new URLSearchParams();
    ids.forEach(id => p.append('budget_ids[]', String(id)));
    if (dateFrom) p.append('date_from', dateFrom);
    if (dateTo) p.append('date_to', dateTo);
    return p.toString();
  };

  useEffect(() => {
    if (userId && budgetIds && budgetIds.length > 0) {
      // default selected budget to first (usable for editing turns)
      setSelectedBudgetForEdit(budgetIds[0] ?? null);
      load();
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [userId, budgetIdsKey, dateRangeKey]);

  const load = async () => {
    setLoading(true);
    try {
      // Llamada multi-budget: commissions/by-seller/:userId?budget_ids[]=1&budget_ids[]=2...
      const q = buildBudgetParams(budgetIds);
      const res = await api.get(`/budget/supervision/advisors/${userId}?${q}`);
      const d = res.data || {};

      // categories, sales, totals, budget info (el backend ya devuelve agregados para los budgets)
      setCategories(d.categories || []);
      setTotals(d.totals || {});
      setBudgetInfo(d.budget || null);
      setUserBudgetUsd(d.user_budget_usd ?? 0);
      setUserName(d.user?.name ?? d.seller_name ?? 'Vendedor');
      // días trabajados
      setDaysWorked(d.days_worked || []);

      // Las comisiones salen del backend por categoría/totales. Evitamos recalcular
      // por línea aquí para no mostrar valores distintos al reporte oficial.
      const computedSales: SaleRow[] = (d.sales || []).map((s: any, i: number) => {
        // clave única por fila. Usa s.id si el backend la trae (recomendado).
        const rowKey = s.id ? String(s.id) : `${s.folio ?? 'nofolio'}-${s.sale_date ?? 'nodate'}-${String(s.product ?? '').slice(0,30)}-${i}`;

        return {
          ...s,
          id: s.id,
          commission_amount: s.commission_amount ?? null,
          is_provisional: Boolean(s.commission_amount),
          rowKey,
        } as SaleRow;
      });

      setSales(computedSales);


      // assigned_turns_for_user llega como agregado (suma) desde backend
      const assigned = Number(d.assigned_turns_for_user ?? 0);
      setAssignedTurnsTotal(assigned);
      setEditedTurns(assigned); // por defecto mostramos la suma; al editar escogeremos budget individual

      // reset filters when loading fresh data
      setFilterProvider('ALL');
      setFilterBrand('ALL');
      setFilterProduct('ALL');
      setFilterFolios([]);

      // Si el backend devuelve información por presupuesto (opcional), podemos inicializar selectedBudgetWithValue
      // pero por simplicidad usamos selectedBudgetForEdit (ya seteado al primero).
    } catch (err) {
      console.error('Error cargando detalle de comisiones', err);
      // limpiar estados en error
      setCategories([]);
      setSales([]);
      setTotals(null);
      setBudgetInfo(null);
      setAssignedTurnsTotal(0);
      setEditedTurns(0);
    } finally {
      setLoading(false);
    }
  };

  // helper para formatear dinero
  const moneyUSD = (v: number) =>
    new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(v || 0);
  const moneyCOP = (v: number) =>
    new Intl.NumberFormat('es-CO', { style: 'currency', currency: 'COP', maximumFractionDigits: 0 }).format(v || 0);

  /* ================= KPIs ================= */
  const categorySalesUsd = Array.isArray(categories)
    ? categories.reduce((s, c) => s + Number(c.sales_sum_usd || 0), 0)
    : 0;
  const totalSalesUsd = Number(
    summaryTotals?.total_sales_usd ?? totals?.total_sales_usd ?? categorySalesUsd
  );

  const totalCommissionUsd =
    Number(totals?.total_commission_cop || 0) / Number(totals?.avg_trm || 1);

  const advisorCompliancePct = userBudgetUsd > 0
    ? (totalSalesUsd / userBudgetUsd) * 100
    : 0;

  const advisorComplianceDiff = totalSalesUsd - userBudgetUsd;

  /* ================= CATEGORY DATA ================= */
  const categoryCards = categories.map((c: any) => {
    const sales = Number(c.sales_sum_usd || 0);
    const ppto = Number(c.category_budget_usd_for_user || 0);
    const diff = sales - ppto;
    const pct = Number(c.pct_user_of_category_budget || 0);

    return {
      code: c.classification_code,
      name: c.category ?? c.classification_desc ?? 'Sin categoría',
      sales,
      ppto,
      diff,
      pct,
      commissionUsd: Number(c.commission_sum_usd || 0),
      appliedPct: Number(c.applied_commission_pct || 0)
    };
  });

  // derive lists for new filters
  const providers = useMemo(() => Array.from(new Set(sales.map(s => s.provider).filter(Boolean))), [sales]);
  const brands = useMemo(() => Array.from(new Set(sales.map(s => s.brand).filter(Boolean))), [sales]);
  const productsList = useMemo(() => Array.from(new Set(sales.map(s => s.product).filter(Boolean))), [sales]);
  const foliosList = useMemo(() => Array.from(new Set(sales.map(s => s.folio).filter(Boolean))), [sales]);

  /**
   * Guardar turnos para el presupuesto seleccionado (el endpoint espera un budgetId individual)
   * Si el usuario seleccionó varios budgets, debe escoger en el select cuál editar.
   */
  const saveAssignedTurns = async () => {
    if (!hasPermission('budget.commissions.manage')) return;
    if (!selectedBudgetForEdit || !userId) return;

    setSavingTurns(true);
    try {
      await api.post(`/commissions/assign-turns/${userId}/${selectedBudgetForEdit}`, {
        assigned_turns: Number(editedTurns)
      });

      // recargar datos para reflejar cambios
      await load();
      // retroalimentación simple
      // (podrías mostrar toast en lugar de alert)
      // alert('Turnos actualizados');
    } catch (e) {
      console.error(e);
      alert('Error al guardar los turnos');
    } finally {
      setSavingTurns(false);
    }
  };

async function downloadExcel() {
  if (!userId || !budgetIds.length) {
    alert('Selecciona al menos un presupuesto');
    return;
  }

  try {
    const params = new URLSearchParams();
    budgetIds.forEach(id => params.append('budget_ids[]', String(id)));
    if (dateFrom) params.append('date_from', dateFrom);
    if (dateTo) params.append('date_to', dateTo);

    const res = await api.get(
      `/budget/supervision/advisors/${userId}/export?${params.toString()}`,
      { responseType: 'blob' }
    );

    const blob = new Blob(
      [res.data],
      { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' }
    );

    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `detalle_comisiones_${userName.replace(/\s+/g, '_')}.xlsx`;
    document.body.appendChild(a);
    a.click();
    a.remove();
    window.URL.revokeObjectURL(url);

  } catch (e) {
    console.error(e);
    alert('Error descargando el Excel');
  }
}



  

  /* ================= SALES FILTER ================= */
  const filteredSales = useMemo(() => {
    return sales.filter(s => {
      if (filterCat !== 'ALL' && String(s.category_code ?? '') !== String(filterCat)) return false;
      if (filterProvider !== 'ALL' && String(s.provider ?? '') !== String(filterProvider)) return false;
      if (filterBrand !== 'ALL' && String(s.brand ?? '') !== String(filterBrand)) return false;
      if (filterProduct !== 'ALL' && String(filterProduct) !== String(s.product ?? '')) return false;
      if (filterFolios.length > 0 && !filterFolios.includes(String(s.folio ?? ''))) return false;

      if (!search) return true;
      return `${s.product} ${s.folio}`.toLowerCase().includes(search.toLowerCase());
    });
  }, [sales, filterCat, search, filterProvider, filterBrand, filterProduct, filterFolios]);

  // ===== MÉTRICAS DERIVADAS =====

const ticketsCount = useMemo(() => {
  return new Set(sales.map(s => s.folio)).size;
}, [sales]);

const diasLaboradosCount = useMemo(() => {
  return daysWorked.length;
}, [daysWorked]);

const ticketsPorDia = useMemo(() => {
  if (diasLaboradosCount === 0) return '—';
  return (ticketsCount / diasLaboradosCount).toFixed(2);
}, [ticketsCount, diasLaboradosCount]);


  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center">
      <div className="absolute inset-0 bg-black/40" onClick={onClose} />

      <div className="relative bg-gray-50 rounded-2xl shadow-2xl w-11/12 lg:w-5/6 p-6 overflow-auto max-h-[92vh]">
        {/* HEADER */}
        <div className="flex justify-between items-start mb-8">
          <div>
            <div className="text-xs text-gray-500">Detalle de comisiones</div>
            <h2 className="text-2xl font-bold">{userName}</h2>
            {budgetInfo && (
              <div className="text-xs text-gray-400 mt-1">
                {/* si backend devuelve nombre/periodo multi, lo mostramos.
                    budgetInfo puede ser un objeto con ids/name/start_date/end_date */}
                {budgetInfo.name ? `Presupuestos: ${budgetInfo.name}` : `Presupuestos: ${budgetIds.join(', ')}`}
                {budgetInfo.start_date && budgetInfo.end_date ? ` — ${budgetInfo.start_date} → ${budgetInfo.end_date}` : null}
              </div>
            )}
            {budgetInfo?.has_date_filter && (
              <div className="text-xs text-amber-700 mt-1">
                Comisión provisional con las ventas de este rango, la meta mensual y los turnos asignados. Mismo cálculo que Generar comisiones.
              </div>
            )}
            {!budgetInfo && (
              <div className="text-xs text-gray-400 mt-1">Presupuestos: {budgetIds.join(', ')}</div>
            )}
          </div>

          <button onClick={onClose} className="text-gray-400 hover:text-gray-800 text-xl">✕</button>
        </div>

        {/* TURNOS */}
        <div className="bg-white rounded-xl shadow border p-4 mb-8">
          <div className="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            


          {/* DÍAS LABORADOS KPI */}
<div className="bg-white rounded-xl shadow border p-4 mb-8">
  <div className="grid grid-cols-1 sm:grid-cols-4 gap-4 text-center">

    <div>
      <div className="text-xs text-gray-500">📅 Días laborados</div>
      <div className="text-xl font-bold">{diasLaboradosCount}</div>
    </div>

    <div>
      <div className="text-xs text-gray-500">🧾 Tickets</div>
      <div className="text-xl font-bold">{ticketsCount}</div>
    </div>

    <div>
      <div className="text-xs text-gray-500">📊 Tickets por día</div>
      <div className="text-xl font-bold">{ticketsPorDia}</div>
    </div>

    <div>
      <div className="text-xs text-gray-500">🕒 Turnos asignados</div>
      <div className="text-xl font-bold text-indigo-600">
        {assignedTurnsTotal}
      </div>
    </div>

  </div>
</div>

            <div className="flex flex-col sm:flex-row items-center gap-3">
              <div className="text-xs text-gray-500">Editar turnos por presupuesto</div>

              <select
                value={selectedBudgetForEdit ?? ''}
                onChange={e => {
                  const id = e.target.value ? Number(e.target.value) : null;
                  setSelectedBudgetForEdit(id);
                }}
                className="border rounded-lg px-3 py-2 text-sm bg-white"
              >
                {budgetIds.map((bid, idx) => (
                  <option key={`budget-${bid}-${idx}`} value={bid}> {`Budget ${bid}`} </option>
                ))}
              </select>

              <input
                type="number"
                min={0}
                value={editedTurns}
                onChange={e => setEditedTurns(Number(e.target.value))}
                className="w-28 border rounded-lg px-3 py-2 text-sm"
              />

              <button
                onClick={saveAssignedTurns}
                disabled={savingTurns || !selectedBudgetForEdit || !hasPermission('budget.commissions.manage')}
                className={`px-4 py-2 rounded-lg text-sm font-medium ${
                  savingTurns ? 'bg-gray-300 text-gray-600' : 'bg-indigo-600 text-white hover:bg-indigo-700'
                }`}
              >
                {savingTurns ? 'Guardando…' : 'Guardar'}
              </button>
            </div>
          </div>
        </div>

        {loading ? (
          <div className="p-16 text-center text-gray-500">Cargando información…</div>
        ) : (

          <>
            <AdvisorComplianceCard
              pct={advisorCompliancePct}
              salesUsd={totalSalesUsd}
              budgetUsd={userBudgetUsd}
              diffUsd={advisorComplianceDiff}
              moneyUSD={moneyUSD}
            />

            {/* KPI CARDS */}
            <div className="grid grid-cols-1 md:grid-cols-4 gap-5 mb-10">
              <KpiCard label="Ventas USD" value={moneyUSD(totalSalesUsd)} icon="💰" />
              <KpiCard label="PPTO USD (usuario)" value={moneyUSD(userBudgetUsd)} icon="🎯" />
              <KpiCard label="Comisión USD" value={moneyUSD(totalCommissionUsd)} icon="🏆" />
              <KpiCard
                label="Comisión COP"
                value={moneyCOP(totals?.total_commission_cop)}
                sub={`TRM ${Number(totals?.avg_trm || 0).toFixed(2)}`}
                icon="🇨🇴"
              />
            </div>

<div className="flex justify-end mb-6">
  <button
    onClick={downloadExcel}
    className="flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-md hover:shadow-lg transition-all"
  >
    📥 Descargar Excel
  </button>
</div>


            {/* CATEGORY HEADER + TOGGLE */}
            <div className="flex justify-between items-center mb-4">
              <h3 className="text-lg font-semibold">Desempeño por categoría</h3>
              <div className="flex gap-2">
                <button
                  onClick={() => setCategoryView('cards')}
                  className={`px-3 py-1.5 rounded text-sm ${categoryView === 'cards' ? 'bg-indigo-600 text-white' : 'bg-gray-200 text-gray-700'}`}>
                  Cards
                </button>
                <button
                  onClick={() => setCategoryView('table')}
                  className={`px-3 py-1.5 rounded text-sm ${categoryView === 'table' ? 'bg-indigo-600 text-white' : 'bg-gray-200 text-gray-700'}`}>
                  Tabla
                </button>
              </div>
            </div>

            {/* CATEGORY VIEW */}
            {categoryView === 'cards' ? (
              <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5 mb-12">
                {categoryCards.map((c, idx) => {
                  const status = c.pct >= 100 ? 'success' : c.pct >= 90 ? 'warning' : 'danger';
                  return (
                    <div key={`${c.code}-${idx}`} className="bg-white rounded-2xl shadow border p-4 relative">
                      <div className={`absolute top-0 left-0 h-1 w-full rounded-t-2xl ${status === 'success' ? 'bg-green-500' : status === 'warning' ? 'bg-yellow-500' : 'bg-red-500'}`} />
                      <div className="flex justify-between mb-3">
                        <div>
                          <div className="font-semibold">{c.name}</div>
                          <div className="text-xs text-gray-500">% Comisión {c.appliedPct.toFixed(2)}%</div>
                        </div>
                        <div className="text-right font-bold text-green-600">{moneyUSD(c.commissionUsd)}</div>
                      </div>

                      <div className="mb-3">
                        <div className="flex justify-between text-xs mb-1">
                          <span>Cumplimiento</span>
                          <span className="font-semibold">{c.pct.toFixed(1)}%</span>
                        </div>
                        <div className="w-full bg-gray-200 h-2 rounded">
                          <div className={`h-2 rounded ${status === 'success' ? 'bg-green-500' : status === 'warning' ? 'bg-yellow-500' : 'bg-red-500'}`} style={{ width: `${Math.min(100, c.pct)}%` }} />
                        </div>
                      </div>

                      <div className="text-sm grid grid-cols-2 gap-y-1">
                        <span className="text-gray-500">Ventas</span>
                        <span className="text-right">{moneyUSD(c.sales)}</span>
                        <span className="text-gray-500">PPTO</span>
                        <span className="text-right">{moneyUSD(c.ppto)}</span>
                        <span className="text-gray-500">Dif.</span>
                        <span className={`text-right font-medium ${c.diff >= 0 ? 'text-green-600' : 'text-red-600'}`}>{c.diff >= 0 ? '+' : ''}{moneyUSD(c.diff)}</span>
                      </div>
                    </div>
                  );
                })}
              </div>
            ) : (
              <div className="bg-white rounded-2xl shadow overflow-x-auto mb-12">
                <table className="w-full text-sm">
                  <thead className="bg-gray-100">
                    <tr>
                      <th className="p-3 text-left">Categoría</th>
                      <th className="p-3 text-right">PPTO</th>
                      <th className="p-3 text-right">Ventas</th>
                      <th className="p-3 text-right">Dif.</th>
                      <th className="p-3 text-right">% Cumpl.</th>
                      <th className="p-3 text-right">% Comisión</th>
                      <th className="p-3 text-right">Comisión USD</th>
                    </tr>
                  </thead>
                  <tbody>
                    {categoryCards.map((c, idx) => (
                      <tr key={`cat-row-${c.code}-${idx}`} className="border-t">
                        <td className="p-3">{c.name}</td>
                        <td className="p-3 text-right">{moneyUSD(c.ppto)}</td>
                        <td className="p-3 text-right">{moneyUSD(c.sales)}</td>
                        <td className={`p-3 text-right ${c.diff >= 0 ? 'text-green-600' : 'text-red-600'}`}>{c.diff >= 0 ? '+' : ''}{moneyUSD(c.diff)}</td>
                        <td className="p-3 text-right">{c.pct.toFixed(1)}%</td>
                        <td className="p-3 text-right">{c.appliedPct.toFixed(2)}%</td>
                        <td className="p-3 text-right font-semibold text-green-600">{moneyUSD(c.commissionUsd)}</td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            )}

            {/* SALES FILTER */}
            <h3 className="text-lg font-semibold mb-3">Detalle de ventas</h3>

            <div className="flex flex-col md:flex-row gap-2 mb-4">
              <div className="flex gap-2 w-full md:w-auto">
                <select value={filterCat} onChange={e => setFilterCat(e.target.value)} className="border rounded-lg px-3 py-2 text-sm bg-white">
                  <option value="ALL">Todas las categorías</option>
                  {categoryCards.map((c, idx) => (
                    <option key={`cat-opt-${c.code}-${idx}`} value={c.code}>{c.name}</option>
                  ))}
                </select>

                <select value={filterProvider} onChange={e => setFilterProvider(e.target.value)} className="border rounded-lg px-3 py-2 text-sm bg-white">
                  <option value="ALL">Proveedor: Todos</option>
                  {providers.map((p, idx) => (
                    <option key={`prov-${p}-${idx}`} value={p}>{p}</option>
                  ))}
                </select>

                <select value={filterBrand} onChange={e => setFilterBrand(e.target.value)} className="border rounded-lg px-3 py-2 text-sm bg-white">
                  <option value="ALL">Marca: Todas</option>
                  {brands.map((b, idx) => (
                    <option key={`brand-${b}-${idx}`} value={b}>{b}</option>
                  ))}
                </select>

                <select value={filterProduct} onChange={e => setFilterProduct(e.target.value)} className="border rounded-lg px-3 py-2 text-sm bg-white">
                  <option value="ALL">Producto: Todos</option>
                  {productsList.map((p, idx) => (
                    <option key={`prod-${p}-${idx}`} value={p}>{p}</option>
                  ))}
                </select>
              </div>

              <div className="flex gap-2 w-full">
                <input value={search} onChange={e => setSearch(e.target.value)} placeholder="Buscar producto o folio…" className="border rounded-lg px-3 py-2 text-sm flex-1" />

                {/* folios multi-select */}
                <select
                  multiple
                  value={filterFolios}
                  onChange={e => {
                    const opts = Array.from(e.target.selectedOptions).map(o => o.value);
                    setFilterFolios(opts);
                  }}
                  className="border rounded-lg px-3 py-2 text-sm w-44 bg-white"
                  title="Selecciona varios folios con Ctrl/Cmd+click"
                >
                  {foliosList.map((f, idx) => (
                    <option key={`folio-${f}-${idx}`} value={f}>{f}</option>
                  ))}
                </select>
              </div>
            </div>

            {/* SALES TABLE */}
            <div className="bg-white rounded-2xl shadow overflow-x-auto">
              <table className="w-full text-sm">
                <thead className="bg-gray-100">
                  <tr>
                    <th className="p-3 text-left">Fecha</th>
                    <th className="p-3 text-left">Proveedor</th>
                    <th className="p-3 text-left">Marca</th>
                    <th className="p-3 text-left">Producto</th>
                    <th className="p-3 text-right">USD</th>
                    <th className="p-3 text-right">Comisión</th>
                  </tr>
                </thead>
                <tbody>
                  {filteredSales.map((s, idx) => (
                    <tr key={String((s as any).id ?? (s as any).rowKey ?? `${s.folio}-${s.sale_date}-${idx}`)} className="border-t hover:bg-gray-50">
                      <td className="p-3">{s.sale_date}</td>
                      <td className="p-3">{s.provider ?? '—'}</td>
                      <td className="p-3">{s.brand ?? '—'}</td>
                      <td className="p-3">{s.product || s.folio}</td>
                      <td className="p-3 text-right">{moneyUSD(s.value_usd)}</td>
                      <td className="p-3 text-right font-semibold">
                        {s.commission_amount != null
                          ? moneyCOP(Number(s.commission_amount))
                          : 'Calculada por categoría'}
                      </td>

                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </>
        )}
      </div>
    </div>
  );
}

function AdvisorComplianceCard({
  pct,
  salesUsd,
  budgetUsd,
  diffUsd,
  moneyUSD,
}: {
  pct: number;
  salesUsd: number;
  budgetUsd: number;
  diffUsd: number;
  moneyUSD: (value: number) => string;
}) {
  const pctClamped = Math.max(0, Math.min(100, pct));
  const status =
    pct >= 100
      ? { label: 'Meta cumplida', bar: 'bg-emerald-500', text: 'text-emerald-700', bg: 'bg-emerald-50' }
      : pct >= 80
        ? { label: 'En rango de comision', bar: 'bg-amber-500', text: 'text-amber-700', bg: 'bg-amber-50' }
        : { label: 'Por debajo del minimo', bar: 'bg-rose-500', text: 'text-rose-700', bg: 'bg-rose-50' };

  return (
    <div className="bg-white rounded-2xl shadow border p-5 mb-5">
      <div className="flex flex-col lg:flex-row lg:items-center justify-between gap-5">
        <div className="min-w-0 flex-1">
          <div className="flex flex-wrap items-center gap-3 mb-3">
            <div className="text-sm font-semibold text-gray-600">Cumplimiento general del asesor</div>
            <span className={`px-2.5 py-1 rounded-full text-xs font-semibold ${status.bg} ${status.text}`}>
              {status.label}
            </span>
          </div>

          <div className="flex items-end gap-3 mb-3">
            <div className="text-3xl font-bold text-gray-900">{pct.toFixed(1)}%</div>
            <div className={`text-sm font-semibold pb-1 ${diffUsd >= 0 ? 'text-emerald-600' : 'text-rose-600'}`}>
              {diffUsd >= 0 ? '+' : ''}{moneyUSD(diffUsd)}
            </div>
          </div>

          <div className="h-3 w-full overflow-hidden rounded-full bg-gray-200">
            <div
              className={`h-full rounded-full ${status.bar} transition-all`}
              style={{ width: `${pctClamped}%` }}
            />
          </div>
        </div>

        <div className="grid grid-cols-2 gap-3 text-sm lg:min-w-[22rem]">
          <div className="rounded-xl bg-gray-50 p-3">
            <div className="text-xs text-gray-500">Ventas</div>
            <div className="font-bold text-gray-900">{moneyUSD(salesUsd)}</div>
          </div>
          <div className="rounded-xl bg-gray-50 p-3">
            <div className="text-xs text-gray-500">Presupuesto</div>
            <div className="font-bold text-gray-900">{moneyUSD(budgetUsd)}</div>
          </div>
        </div>
      </div>
    </div>
  );
}

/* ================= KPI CARD ================= */
function KpiCard({ label, value, sub, icon }: { label: string; value: string; sub?: string; icon: string }) {
  return (
    <div className="bg-white rounded-2xl shadow border p-4">
      <div className="flex justify-between mb-1">
        <div className="text-xs text-gray-500">{label}</div>
        <div className="text-xl">{icon}</div>
      </div>
      <div className="text-xl font-bold">{value}</div>
      {sub && <div className="text-xs text-gray-400 mt-1">{sub}</div>}
    </div>
  );
}
