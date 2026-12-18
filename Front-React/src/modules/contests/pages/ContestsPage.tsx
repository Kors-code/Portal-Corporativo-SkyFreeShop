import { useEffect, useMemo, useState } from "react";
import { ArrowLeft, CalendarClock, Loader2, RefreshCcw, Settings2, Trophy } from "lucide-react";
import { Link } from "react-router-dom";
import { hasPermission } from "../../../auth/auth";
import ContestView from "../components/ContestView";
import { daysLabel, fdate, num, pct } from "../format";
import { apiErrorMessage, getContests, type ContestProgress } from "../services/contestsService";

function headlineProgress(c: ContestProgress) {
  const t = c.tracks.find((x) => x.target !== null && x.as_of);
  return t ? pct(t.total, t.target) : null;
}

export default function ContestsPage() {
  const [contests, setContests] = useState<ContestProgress[]>([]);
  const [cutoff, setCutoff] = useState<string | null>(null);
  const [selected, setSelected] = useState<number | null>(null);
  const [state, setState] = useState<"loading" | "ready" | "error">("loading");
  const [error, setError] = useState("");
  const canManage = hasPermission("contests.manage");

  function apply(data: Awaited<ReturnType<typeof getContests>>) {
    setContests(data.data);
    setCutoff(data.cutoff);
    setSelected((current) => (current && data.data.some((c) => c.id === current) ? current : (data.data[0]?.id ?? null)));
    setError("");
    setState("ready");
  }

  function fail(err: unknown) {
    setError(apiErrorMessage(err, "No se pudieron cargar los concursos."));
    setState("error");
  }

  function reload() {
    setState("loading");
    getContests().then(apply).catch(fail);
  }

  useEffect(() => {
    getContests().then(apply).catch(fail);
  }, []);

  const current = useMemo(() => contests.find((c) => c.id === selected) ?? null, [contests, selected]);

  return (
    <main className="min-h-[calc(100vh-80px)] bg-[#f7f7f9] pb-12 text-slate-900">
      <div className="mx-auto max-w-6xl px-4 pt-7 sm:px-6 sm:pt-9 lg:px-8">
        <Link
          to="/inicio"
          className="inline-flex items-center gap-2 rounded-lg text-sm font-medium text-slate-500 transition hover:text-[#840028] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#840028] focus-visible:ring-offset-4"
        >
          <ArrowLeft className="h-4 w-4" /> Volver al inicio
        </Link>

        <div className="mb-7 mt-7 flex flex-wrap items-end justify-between gap-4">
          <div>
            <p className="mb-2 text-[11px] font-bold uppercase tracking-[0.2em] text-[#840028]">Mi espacio</p>
            <h1 className="text-3xl font-bold tracking-tight sm:text-4xl">Concursos y push money</h1>
            <p className="mt-2 text-sm text-slate-500">Qué se gana, cuánto falta y quién va adelante.</p>
          </div>
          <div className="flex flex-wrap items-center gap-2">
            {cutoff && (
              <span className="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-4 py-2 text-xs font-medium text-slate-500">
                <CalendarClock className="h-4 w-4 text-[#840028]" /> Ventas al {fdate(cutoff)}
              </span>
            )}
            <button
              type="button"
              onClick={reload}
              className="grid h-9 w-9 place-items-center rounded-full border border-slate-200 bg-white text-slate-500 transition hover:border-[#840028]/40 hover:text-[#840028]"
              aria-label="Actualizar"
              title="Actualizar"
            >
              <RefreshCcw className="h-4 w-4" />
            </button>
            {canManage && (
              <Link
                to="/concursos/admin"
                className="inline-flex items-center gap-2 rounded-full bg-[#840028] px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-[#6e0021]"
              >
                <Settings2 className="h-4 w-4" /> Administrar
              </Link>
            )}
          </div>
        </div>

        {state === "loading" && (
          <div className="flex items-center justify-center gap-2 py-24 text-slate-500">
            <Loader2 className="h-5 w-5 animate-spin text-[#840028]" /> Cargando concursos…
          </div>
        )}

        {state === "error" && <div className="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{error}</div>}

        {state === "ready" && contests.length === 0 && (
          <div className="flex flex-col items-center rounded-3xl border border-dashed border-slate-200 bg-white py-20 text-center">
            <Trophy className="h-9 w-9 text-[#840028]/50" />
            <p className="mt-3 font-semibold text-slate-900">No hay concursos activos en este momento</p>
            <p className="mt-1 text-sm text-slate-500">Cuando un proveedor lance uno, lo verás aquí.</p>
          </div>
        )}

        {state === "ready" && contests.length > 0 && (
          <>
            <div className="mb-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-3" role="tablist" aria-label="Concursos">
              {contests.map((c) => {
                const active = c.id === selected;
                const progress = headlineProgress(c);
                return (
                  <button
                    key={c.id}
                    type="button"
                    role="tab"
                    aria-selected={active}
                    onClick={() => setSelected(c.id)}
                    className={`group flex min-w-0 items-center gap-3.5 rounded-2xl border p-4 text-left transition duration-200 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-[#840028]/15 ${
                      active
                        ? "border-[#840028] bg-white shadow-[0_10px_24px_-12px_rgba(132,0,40,0.35)]"
                        : "border-slate-200 bg-white hover:-translate-y-0.5 hover:border-[#840028]/40"
                    }`}
                  >
                    <span
                      className={`grid h-11 w-11 flex-none place-items-center rounded-xl transition ${
                        active ? "bg-gradient-to-br from-[#840028] to-[#a3123f] text-white" : "bg-[#840028]/[0.07] text-[#840028]"
                      }`}
                    >
                      <Trophy className="h-5 w-5" strokeWidth={1.8} />
                    </span>
                    <span className="min-w-0 flex-1">
                      <span className="block text-[11px] font-semibold uppercase tracking-wider text-slate-400">{c.section_title || "Concurso"}</span>
                      <span className="block truncate font-semibold text-slate-900">{c.name}</span>
                      <span className="block truncate text-[13px] text-slate-500">
                        {c.headline} · {daysLabel(c.status, c.days_left, c.days_to_start)}
                      </span>
                      {progress !== null && (
                        <span className="mt-2 flex items-center gap-2">
                          <span className="h-1.5 flex-1 overflow-hidden rounded-full bg-slate-100">
                            <span className="block h-full rounded-full bg-[#840028]" style={{ width: `${progress}%` }} />
                          </span>
                          <span className="text-[11px] font-semibold tabular-nums text-slate-500">{num(progress)} %</span>
                        </span>
                      )}
                    </span>
                  </button>
                );
              })}
            </div>

            {current && <ContestView key={current.id} contest={current} />}

            <p className="mt-8 text-center text-xs text-slate-400">
              Avances calculados con las ventas activas cargadas en el portal (sin zona franca). Degustadores y ventas mostrador no entran a los rankings, pero sí suman a la meta de la tienda. Las reglas son las informadas por cada proveedor y el resultado final lo valida el proveedor al cierre.
            </p>
          </>
        )}
      </div>
    </main>
  );
}
