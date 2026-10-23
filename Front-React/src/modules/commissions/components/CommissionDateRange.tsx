import { useEffect, useId, useRef, useState } from 'react';
import { CalendarDays, ChevronDown, ChevronLeft, ChevronRight, X } from 'lucide-react';

const parseDate = (value: string) => new Date(`${value}T12:00:00`);
const dateKey = (value: Date) => `${value.getFullYear()}-${String(value.getMonth() + 1).padStart(2, '0')}-${String(value.getDate()).padStart(2, '0')}`;
export const formatCommissionDate = (value: string) => value
  ? parseDate(value).toLocaleDateString('es-CO', { day: 'numeric', month: 'short', year: 'numeric' })
  : '';

type Props = {
  from: string;
  to: string;
  min: string;
  max: string;
  onApply: (from: string, to: string) => void;
};

export default function CommissionDateRange({ from, to, min, max, onApply }: Props) {
  const [open, setOpen] = useState(false);
  const menuRef = useRef<HTMLDivElement>(null);
  const triggerRef = useRef<HTMLButtonElement>(null);
  const menuId = useId();
  const [editing, setEditing] = useState<'start' | 'end'>('start');
  const [hoveredDay, setHoveredDay] = useState('');

  useEffect(() => {
    if (!open) return;
    const closeOutside = (event: PointerEvent) => {
      if (event.target instanceof Node && !menuRef.current?.contains(event.target)) setOpen(false);
    };
    document.addEventListener('pointerdown', closeOutside);
    return () => document.removeEventListener('pointerdown', closeOutside);
  }, [open]);
  const [start, setStart] = useState(from);
  const [end, setEnd] = useState(to);
  const [month, setMonth] = useState((from || min).slice(0, 7));

  useEffect(() => {
    setStart(from);
    setEnd(to);
    setMonth((from || min).slice(0, 7));
    setOpen(false);
  }, [from, to, min, max]);

  const filtered = Boolean(from || to);
  const first = month ? parseDate(`${month}-01`) : null;
  const days = first ? new Date(first.getFullYear(), first.getMonth() + 1, 0).getDate() : 0;
  const offset = first ? (first.getDay() + 6) % 7 : 0;
  const shiftMonth = (step: number) => {
    if (!first) return;
    setMonth(dateKey(new Date(first.getFullYear(), first.getMonth() + step, 1)).slice(0, 7));
  };
  const chooseDay = (day: string) => {
    setHoveredDay('');
    if (editing === 'start') {
      setStart(day);
      if (end && day > end) setEnd('');
      setEditing('end');
    } else if (!start || day < start) {
      setStart(day);
      setEnd(start || day);
      setEditing('start');
    } else {
      setEnd(day);
      setEditing('start');
    }
  };
  const previewEnd = !end && editing === 'end' ? hoveredDay : end;
  const rangeLabel = (a: string, b: string) => `${a ? formatCommissionDate(a) : 'Desde…'} → ${b ? formatCommissionDate(b) : 'Hasta…'}`;


  return (
    <section className="relative z-20 mb-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm" aria-label="Periodo de comisiones">
      <div>
        <div className="flex flex-wrap items-center gap-3">
          <h3 className="text-sm font-semibold text-slate-900">Periodo de comisiones</h3>
          {filtered && (
            <button type="button" onClick={() => { onApply('', ''); setOpen(false); }} className="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-semibold text-slate-600 transition hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-indigo-500">
              <X size={13} />Limpiar filtro
            </button>
          )}
        </div>
        <p className="mt-1 text-xs text-slate-500">{filtered ? 'Provisional del rango · meta mensual y turnos asignados' : 'Presupuestos completos · cálculo habitual'}</p>
      </div>
      <div ref={menuRef} className="relative w-full sm:w-auto" onKeyDown={event => {
        if (event.key === 'Escape') { setOpen(false); triggerRef.current?.focus(); }
      }} onBlur={event => {
        if (event.relatedTarget instanceof Node && !event.currentTarget.contains(event.relatedTarget)) setOpen(false);
      }}>
        <button ref={triggerRef} type="button" disabled={!min || !max} aria-haspopup="dialog" aria-controls={menuId} aria-expanded={open} onClick={() => {
          setStart(from); setEnd(to); setEditing(from && !to ? 'end' : 'start'); setHoveredDay(''); setMonth((from || min).slice(0, 7)); setOpen(!open);
        }} className={`flex w-full items-center gap-3 rounded-xl border px-4 py-3 text-left transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-indigo-500 disabled:opacity-50 ${open ? 'border-indigo-400 bg-indigo-50 ring-4 ring-indigo-50' : 'border-slate-200 bg-white hover:border-indigo-300 hover:bg-indigo-50/50'}`}>
          <span className="rounded-lg bg-indigo-50 p-2 text-indigo-600"><CalendarDays size={18} /></span>
          <span className="min-w-0 flex-1">
            <span className="block text-[11px] font-semibold uppercase tracking-wider text-slate-400">{open ? 'Selecciona de este día a este día' : filtered ? 'Rango seleccionado' : 'Periodo completo'}</span>
            <span className="mt-0.5 block text-sm font-semibold text-slate-800">{min && max ? open && (start || end) ? rangeLabel(start, end) : rangeLabel(from || min, to || max) : 'Selecciona un presupuesto'}</span>
          </span>
          <ChevronDown size={17} className={`shrink-0 text-slate-400 transition-transform ${open ? 'rotate-180' : ''}`} />
        </button>
      {open && first && (
        <div id={menuId} role="dialog" aria-label="Seleccionar rango de fechas" className="absolute right-0 top-full z-30 mt-2 w-full overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl shadow-slate-900/15 sm:w-[580px] sm:max-w-[calc(100vw-3rem)]">
          <div className="flex items-center justify-between border-b border-slate-100 bg-slate-50/70 px-4 py-3">
            <span className="text-sm font-semibold text-slate-800">Seleccionar rango</span>
            <button type="button" aria-label="Cerrar selector de fechas" onClick={() => { setOpen(false); triggerRef.current?.focus(); }} className="rounded-lg p-1.5 text-slate-400 hover:bg-slate-200 hover:text-slate-700"><X size={16} /></button>
          </div>
          <div className="max-h-[min(65vh,520px)] overflow-y-auto p-4">
          <div className="flex flex-col items-start gap-5 sm:flex-row">
            <div className="w-full sm:w-[280px] sm:shrink-0">
              <div className="mb-3 flex items-center justify-between">
                <button type="button" aria-label="Mes anterior" disabled={month <= min.slice(0, 7)} onClick={() => shiftMonth(-1)} className="rounded-lg p-2 hover:bg-slate-100 disabled:opacity-25"><ChevronLeft size={18} /></button>
                <span aria-live="polite" className="text-sm font-semibold capitalize">{first.toLocaleDateString('es-CO', { month: 'long', year: 'numeric' })}</span>
                <button type="button" aria-label="Mes siguiente" disabled={month >= max.slice(0, 7)} onClick={() => shiftMonth(1)} className="rounded-lg p-2 hover:bg-slate-100 disabled:opacity-25"><ChevronRight size={18} /></button>
              </div>
              <div className="grid grid-cols-7 gap-1 text-center">
                {['L', 'M', 'X', 'J', 'V', 'S', 'D'].map((day, index) => <span key={index} className="py-1 text-xs text-slate-400" aria-hidden="true">{day}</span>)}
                {Array.from({ length: offset }, (_, index) => <span key={`empty-${index}`} />)}
                {Array.from({ length: days }, (_, index) => {
                  const day = `${month}-${String(index + 1).padStart(2, '0')}`;
                  const edge = day === start || day === end;
                  const inside = Boolean(start && previewEnd && day > (start < previewEnd ? start : previewEnd) && day < (start > previewEnd ? start : previewEnd));
                  return <button key={day} type="button" disabled={day < min || day > max} aria-label={formatCommissionDate(day)} aria-pressed={edge || inside} onMouseEnter={() => setHoveredDay(day)} onMouseLeave={() => setHoveredDay('')} onClick={() => chooseDay(day)} className={`h-9 rounded-lg text-sm transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-indigo-500 disabled:opacity-25 ${edge ? 'bg-indigo-600 font-semibold text-white' : inside ? 'bg-indigo-100 text-indigo-800' : 'text-slate-700 hover:bg-slate-100'}`}>{index + 1}</button>;
                })}
              </div>
            </div>
            <div className="min-w-0 w-full flex-1">
              <p className="text-sm font-semibold text-slate-800">{editing === 'start' ? 'Elige la fecha de inicio' : 'Elige la fecha final'}</p>
              <p className="mt-1 text-xs leading-5 text-slate-500">Marca el inicio y el final. También puedes pulsar Desde o Hasta para cambiar solo esa fecha.</p>
              <div className="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-1">
                {(['start', 'end'] as const).map(field => (
                  <button key={field} type="button" aria-pressed={editing === field} onClick={() => { setEditing(field); setHoveredDay(''); const value = field === 'start' ? start : end; if (value) setMonth(value.slice(0, 7)); }} className={`rounded-xl border p-3 text-left transition ${editing === field ? 'border-indigo-400 bg-indigo-50 ring-2 ring-indigo-50' : 'border-slate-200 hover:border-indigo-200'}`}>
                    <span className="block text-xs text-slate-500">{field === 'start' ? 'Desde' : 'Hasta'}</span>
                    <span className="mt-1 block text-sm font-semibold text-slate-800">{(field === 'start' ? start : end) ? formatCommissionDate(field === 'start' ? start : end) : 'Elige un día'}</span>
                  </button>
                ))}
              </div>
              <p className="mt-3 min-h-5 text-xs text-indigo-700" aria-live="polite">{start && end ? `${Math.round((parseDate(end).getTime() - parseDate(start).getTime()) / 86400000) + 1} días seleccionados · incluye ambas fechas` : 'El reporte se actualizará al aplicar el rango.'}</p>
              <div className="mt-4 flex flex-wrap gap-2">
                <button type="button" disabled={!start || !end} onClick={() => { onApply(start, end); setOpen(false); triggerRef.current?.focus(); }} className="rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-40">Aplicar rango</button>
                <button type="button" onClick={() => { setOpen(false); triggerRef.current?.focus(); }} className="flex items-center gap-1 rounded-xl px-3 py-2 text-sm text-slate-500 hover:bg-slate-100"><X size={14} />Cancelar</button>
              </div>
            </div>
          </div>
          </div>
          <div className="border-t border-slate-100 bg-slate-50/70 px-4 py-3">
            <button type="button" onClick={() => { onApply('', ''); setOpen(false); triggerRef.current?.focus(); }} className="text-xs font-semibold text-indigo-600 hover:text-indigo-800">Limpiar filtro y ver periodo completo</button>
          </div>
        </div>
      )}
      </div>
    </section>
  );
}
