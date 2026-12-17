import { useEffect, useMemo, useState } from "react";
import { Loader2, RefreshCcw, Settings } from "lucide-react";
import { Link } from "react-router-dom";
import { hasPermission } from "../../../auth/auth";
import ContestView from "../components/ContestView";
import { fdate, norm } from "../format";
import { apiErrorMessage, getContests, type ContestProgress } from "../services/contestsService";

export default function ContestsPage() {
  const [contests, setContests] = useState<ContestProgress[]>([]);
  const [cutoff, setCutoff] = useState<string | null>(null);
  const [staleDays, setStaleDays] = useState(0);
  const [tab, setTab] = useState<number | null>(null);
  const [search, setSearch] = useState("");
  const [state, setState] = useState<"loading" | "ready" | "error">("loading");
  const [error, setError] = useState("");
  const canManage = hasPermission("contests.manage");

  function apply(data: Awaited<ReturnType<typeof getContests>>) {
    setContests(data.data);
    setCutoff(data.cutoff);
    setStaleDays(data.cutoff ? Math.round((Date.now() - new Date(`${data.cutoff}T12:00:00`).getTime()) / 86400000) : 0);
    setTab((current) => (current && data.data.some((c) => c.id === current) ? current : data.data[0]?.id ?? null));
    setError("");
    setState("ready");
  }

  function fail(err: unknown) {
    setError(apiErrorMessage(err, "No se pudieron cargar los concursos."));
    setState("error");
  }

  function load() {
    setState("loading");
    getContests().then(apply).catch(fail);
  }

  useEffect(() => {
    getContests().then(apply).catch(fail);
  }, []);

  const query = norm(search.trim());
  const current = useMemo(() => contests.find((c) => c.id === tab) ?? null, [contests, tab]);

  return (
    <div className="min-h-screen bg-[#F6F4EF] px-4 pb-14 text-[#1B2420]">
      <div className="mx-auto max-w-[720px]">
        <header className="pb-1.5 pt-5">
          <div className="flex items-start justify-between gap-3">
            <div>
              <h1 className="text-[28px] font-semibold tracking-tight">Concursos y push money</h1>
              <p className="mt-1 text-[15px] text-[#5C6760]">Qué se gana, cuánto falta y quién va adelante.</p>
            </div>
            <div className="flex shrink-0 gap-2 pt-1">
              <button
                type="button"
                onClick={load}
                className="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-[#DDD9CF] bg-white text-[#0F5C57]"
                aria-label="Actualizar"
                title="Actualizar"
              >
                <RefreshCcw className="h-4 w-4" />
              </button>
              {canManage && (
                <Link
                  to="/concursos/admin"
                  className="inline-flex h-10 items-center gap-1.5 rounded-lg border border-[#DDD9CF] bg-white px-3 text-sm font-semibold text-[#0F5C57]"
                >
                  <Settings className="h-4 w-4" /> Administrar
                </Link>
              )}
            </div>
          </div>
          {state === "ready" && staleDays > 3 && (
            <div className="mt-3 rounded-lg bg-[#FBEFD3] px-3 py-2.5 text-sm text-[#6B4300]">
              Las ventas cargadas llegan hasta el {fdate(cutoff)}. Los avances se actualizan con cada carga de ventas.
            </div>
          )}
        </header>

        {state === "loading" && (
          <div className="flex items-center justify-center gap-2 py-16 text-[#5C6760]">
            <Loader2 className="h-5 w-5 animate-spin" /> Cargando concursos…
          </div>
        )}

        {state === "error" && <div className="mt-4 rounded-lg bg-[#FBEFD3] px-3 py-2.5 text-sm text-[#6B4300]">{error}</div>}

        {state === "ready" && contests.length === 0 && (
          <p className="py-16 text-center text-[15px] text-[#5C6760]">No hay concursos activos en este momento.</p>
        )}

        {state === "ready" && contests.length > 0 && (
          <>
            <div className="sticky top-0 z-[5] mt-2.5 border-b border-[#DDD9CF] bg-[#F6F4EF] pb-2 pt-2.5">
              <div className="grid gap-2" style={{ gridTemplateColumns: `repeat(${Math.min(contests.length, 4)}, minmax(0, 1fr))` }}>
                {contests.map((c) => (
                  <button
                    key={c.id}
                    type="button"
                    aria-pressed={tab === c.id}
                    onClick={() => {
                      setTab(c.id);
                      window.scrollTo(0, 0);
                    }}
                    className={`min-h-[46px] rounded-lg border-[1.5px] px-1.5 py-2.5 text-base font-semibold ${
                      tab === c.id ? "border-[#0F5C57] bg-[#0F5C57] text-white" : "border-[#DDD9CF] bg-white text-[#1B2420]"
                    }`}
                  >
                    {c.name}
                  </button>
                ))}
              </div>
              <input
                type="search"
                value={search}
                onChange={(e) => setSearch(e.target.value)}
                placeholder="Buscar mi nombre en los rankings"
                aria-label="Buscar mi nombre"
                className="mt-2 min-h-[46px] w-full rounded-lg border border-[#DDD9CF] bg-white px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-[#0F5C57]"
              />
            </div>

            <main>{current && <ContestView key={current.id} contest={current} query={query} />}</main>

            <div className="mt-6 border-t border-[#DDD9CF] pt-3 text-[13px] text-[#5C6760]">
              {cutoff
                ? `Avances calculados con las ventas cargadas en el portal, corte del ${fdate(cutoff)}. Las reglas son las informadas por cada proveedor; el resultado final lo valida cada proveedor al cierre.`
                : "Las reglas son las informadas por cada proveedor."}
            </div>
          </>
        )}
      </div>
    </div>
  );
}
