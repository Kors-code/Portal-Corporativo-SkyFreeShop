import { useMemo, useState } from "react";
import { useNavigate, useSearchParams } from "react-router-dom";
import { AnimatePresence, LayoutGroup, MotionConfig, motion } from "framer-motion";
import { ArrowRight, Search, SearchX, X } from "lucide-react";
import { getCurrentUser } from "../../../auth/auth";
import type { PortalModule } from "../portalModules";
import { EASE, isPanelPage, useVisibleAreas } from "../portalShared";
import { ModuleLink } from "../portalUi";
import PortalNavbar from "../components/PortalNavbar";
import heroImage from "../../../assets/portal/sky-puerto-de-manga.jpg";

const AREA_KEY = "portal-inicio:area";

const normalize = (value: string) => value.normalize("NFD").replace(/[̀-ͯ]/g, "").toLowerCase();

function greeting() {
  const hour = new Date().getHours();
  if (hour < 12) return "Buenos días";
  if (hour < 19) return "Buenas tardes";
  return "Buenas noches";
}

function readArea() {
  try {
    return localStorage.getItem(AREA_KEY) ?? "";
  } catch {
    return "";
  }
}

function saveArea(id: string) {
  try {
    localStorage.setItem(AREA_KEY, id);
  } catch {
    // Sin almacenamiento disponible: solo se pierde la preferencia.
  }
}

function ModuleCard({ module, area }: { module: PortalModule; area?: string }) {
  const Icon = module.icon;

  return (
    <ModuleLink
      module={module}
      className="group flex h-full items-center gap-4 rounded-2xl border border-slate-200 bg-white p-4 transition duration-200 hover:-translate-y-0.5 hover:border-[#840028]/40 hover:shadow-[0_10px_24px_-12px_rgba(132,0,40,0.35)] focus-visible:border-[#840028] focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-[#840028]/15"
    >
      <span className="grid h-11 w-11 flex-none place-items-center rounded-xl bg-[#840028]/[0.07] text-[#840028] transition duration-200 group-hover:bg-[#840028] group-hover:text-white">
        <Icon className="h-5 w-5" strokeWidth={1.8} />
      </span>
      <span className="min-w-0 flex-1">
        {area && <span className="block text-[11px] font-semibold uppercase tracking-wider text-slate-400">{area}</span>}
        <span className="block font-semibold text-slate-900">{module.title}</span>
        <span className="block text-[13px] leading-snug text-slate-500">{module.description}</span>
      </span>
      <ArrowRight className="h-4 w-4 flex-none text-[#840028] opacity-0 transition duration-200 group-hover:translate-x-0.5 group-hover:opacity-100" />
    </ModuleLink>
  );
}

export default function PortalHomePage() {
  const navigate = useNavigate();
  const [searchParams, setSearchParams] = useSearchParams();
  const areas = useVisibleAreas();
  const user = getCurrentUser();
  const firstName = String(user?.name ?? "").trim().split(/\s+/)[0] ?? "";
  const displayName = firstName ? firstName.charAt(0).toUpperCase() + firstName.slice(1).toLowerCase() : "";

  const [query, setQuery] = useState("");
  const selectedId = searchParams.get("area") ?? readArea();
  const selected = areas.find((area) => area.id === selectedId);
  const searching = query.trim().length > 0;

  // El área elegida pasa a ser la primera; las demás siguen en su orden.
  const orderedAreas = selected ? [selected, ...areas.filter((area) => area.id !== selected.id)] : areas;

  const results = useMemo(() => {
    const q = normalize(query.trim());
    if (!q) return [];
    return areas.flatMap((area) =>
      area.modules
        .filter((module) => normalize(`${module.title} ${module.description} ${module.keywords ?? ""} ${area.title}`).includes(q))
        .map((module) => ({ module, area })),
    );
  }, [areas, query]);

  const selectArea = (id: string) => {
    const next = id === selected?.id ? "" : id;
    saveArea(next);
    const params = new URLSearchParams(searchParams);
    if (next) params.set("area", next);
    else params.delete("area");
    setSearchParams(params, { replace: true });
    setQuery("");
  };

  const onSearchKey = (event: React.KeyboardEvent<HTMLInputElement>) => {
    if (event.key === "Escape") setQuery("");
    if (event.key === "Enter" && results[0]) {
      const { href } = results[0].module;
      if (href.startsWith("/panel/") && isPanelPage()) navigate(href.slice("/panel".length));
      else window.location.href = href;
    }
  };

  return (
    <MotionConfig reducedMotion="user">
      <div className="flex min-h-screen flex-col bg-[#faf9fb] text-slate-700 antialiased">
        <PortalNavbar />

        {/* Saludo y buscador */}
        <section className="relative overflow-hidden bg-[#3a0a1a] text-white">
          <motion.img
            src={heroImage}
            alt=""
            aria-hidden
            className="absolute inset-0 h-full w-full object-cover object-[center_62%]"
            initial={{ scale: 1.06 }}
            animate={{ scale: 1 }}
            transition={{ duration: 1.4, ease: EASE }}
          />
          <div className="absolute inset-0 bg-[linear-gradient(100deg,rgba(28,6,14,.94)_0%,rgba(110,1,34,.84)_50%,rgba(133,1,41,.5)_100%)]" />

          <motion.div
            className="relative mx-auto max-w-6xl px-4 pb-20 pt-10 sm:px-6"
            initial={{ opacity: 0, y: 12 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ duration: 0.6, ease: EASE }}
          >
            <h1 className="text-3xl font-bold tracking-tight sm:text-4xl">
              {greeting()}
              {displayName && `, ${displayName}`}
            </h1>
            <p className="mt-1 text-white/80">Toca un módulo para entrar.</p>

            <label className="mt-5 flex max-w-xl items-center gap-3 rounded-full bg-white px-5 text-[#840028] shadow-[0_12px_32px_rgba(0,0,0,.22)] ring-white/40 transition focus-within:ring-4">
              <Search className="h-5 w-5 flex-none" />
              <span className="sr-only">Buscar módulo</span>
              <input
                type="search"
                value={query}
                onChange={(event) => setQuery(event.target.value)}
                onKeyDown={onSearchKey}
                placeholder="Buscar módulo…"
                autoComplete="off"
                className="min-w-0 flex-1 bg-transparent py-3.5 text-[15px] text-slate-900 placeholder:text-slate-400 focus:outline-none [&::-webkit-search-cancel-button]:hidden"
              />
              {searching && (
                <button type="button" onClick={() => setQuery("")} className="rounded-full p-1 text-slate-400 transition hover:bg-slate-100" aria-label="Limpiar búsqueda">
                  <X className="h-4 w-4" />
                </button>
              )}
            </label>
          </motion.div>
        </section>

        <main className="relative mx-auto -mt-12 w-full max-w-6xl flex-1 px-4 pb-16 sm:px-6">
          {/* Áreas: al tocar una, sube de primera */}
          {!searching && areas.length > 1 && (
            <motion.nav
              aria-label="Áreas"
              className="grid grid-cols-4 gap-2 rounded-3xl border border-slate-200/70 bg-white p-2 shadow-[0_16px_40px_-20px_rgba(15,23,42,0.35)] sm:gap-3 sm:p-3 lg:grid-cols-7"
              initial={{ opacity: 0, y: 16 }}
              animate={{ opacity: 1, y: 0 }}
              transition={{ duration: 0.5, ease: EASE, delay: 0.1 }}
            >
              {areas.map((area) => {
                const Icon = area.icon;
                const active = selected?.id === area.id;
                return (
                  <button
                    key={area.id}
                    type="button"
                    onClick={() => selectArea(area.id)}
                    aria-pressed={active}
                    className={`relative flex flex-col items-center gap-1.5 rounded-2xl px-1 py-3 text-center transition-colors sm:py-4 ${active ? "text-white" : "text-slate-600 hover:bg-slate-50 hover:text-[#840028]"}`}
                  >
                    {active && (
                      <motion.span
                        layoutId="area-active"
                        className="absolute inset-0 rounded-2xl bg-gradient-to-br from-[#840028] to-[#a3123f] shadow-lg shadow-[#840028]/30"
                        transition={{ type: "spring", stiffness: 400, damping: 32 }}
                      />
                    )}
                    <Icon className="relative h-6 w-6" strokeWidth={1.8} />
                    <span className="relative text-[11px] font-semibold leading-tight sm:text-[13px]">{area.title}</span>
                  </button>
                );
              })}
            </motion.nav>
          )}

          <AnimatePresence mode="wait" initial={false}>
            {searching ? (
              <motion.div key="search" initial={{ opacity: 0 }} animate={{ opacity: 1 }} exit={{ opacity: 0 }} transition={{ duration: 0.15 }} className="pt-20" aria-live="polite">
                {results.length > 0 ? (
                  <>
                    <p className="mb-3 text-sm text-slate-500">
                      {results.length} {results.length === 1 ? "resultado" : "resultados"}
                    </p>
                    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                      {results.map(({ module, area }) => (
                        <ModuleCard key={module.id} module={module} area={area.title} />
                      ))}
                    </div>
                  </>
                ) : (
                  <div className="flex flex-col items-center py-12 text-center">
                    <SearchX className="h-8 w-8 text-[#840028]/60" />
                    <p className="mt-3 font-semibold text-slate-900">No encontramos «{query.trim()}»</p>
                    <button type="button" onClick={() => setQuery("")} className="mt-4 rounded-full border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-[#840028] transition hover:border-[#840028]">
                      Ver todos los módulos
                    </button>
                  </div>
                )}
              </motion.div>
            ) : areas.length === 0 ? (
              <p key="empty" className="py-20 text-center text-slate-500">Aún no tienes módulos asignados. Contacta al administrador.</p>
            ) : (
              /* Todos los módulos, agrupados por área */
              <motion.div key="all" initial={{ opacity: 0 }} animate={{ opacity: 1 }} exit={{ opacity: 0 }} transition={{ duration: 0.15 }}>
                <LayoutGroup>
                  {orderedAreas.map((area) => {
                    const Icon = area.icon;
                    const active = selected?.id === area.id;
                    return (
                      <motion.section
                        key={area.id}
                        layout
                        transition={{ layout: { duration: 0.45, ease: EASE } }}
                        aria-labelledby={`${area.id}-t`}
                        className={`mt-6 rounded-3xl transition-colors duration-300 ${active ? "bg-[#840028]/[0.04] p-4 ring-1 ring-[#840028]/15 sm:p-5" : ""}`}
                      >
                        <motion.h2 layout="position" id={`${area.id}-t`} className="mb-3 flex items-center gap-2.5">
                          <span className={`grid h-8 w-8 place-items-center rounded-lg transition-colors ${active ? "bg-[#840028] text-white" : "bg-white text-[#840028] shadow-sm"}`}>
                            <Icon className="h-4 w-4" />
                          </span>
                          <span className="text-lg font-bold text-slate-900">{area.title}</span>
                          <span className="hidden text-sm text-slate-400 sm:inline">{area.description}</span>
                        </motion.h2>
                        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                          {area.modules.map((module) => (
                            <ModuleCard key={module.id} module={module} />
                          ))}
                        </div>
                      </motion.section>
                    );
                  })}
                </LayoutGroup>
              </motion.div>
            )}
          </AnimatePresence>
        </main>

        <footer className="border-t border-slate-200/70 bg-white py-5">
          <div className="mx-auto max-w-6xl px-4 text-[13px] text-slate-500 sm:px-6">© {new Date().getFullYear()} Sky Free Shop · Portal corporativo</div>
        </footer>
      </div>
    </MotionConfig>
  );
}
