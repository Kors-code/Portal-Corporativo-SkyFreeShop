import { useEffect, useMemo, useRef, useState } from "react";
import { Link, useLocation, useNavigate } from "react-router-dom";
import { AnimatePresence, motion } from "framer-motion";
import { ChevronDown, Menu, X } from "lucide-react";
import logo from "../../../assets/portal/logo5.png";
import type { PortalArea } from "../portalModules";
import { EASE, PORTAL_HOME, findCurrent, isPanelPage, routeOf, useVisibleAreas } from "../portalShared";
import { AccountActions, ModuleLink } from "../portalUi";
import { activeItem, resolveContext } from "../moduleNav";
import { hasAnyPermission } from "../../../auth/auth";

// Áreas de trabajo en el centro de la barra; el resto (Administración, Mi espacio) va a la derecha.
const MAIN_AREAS = ["comercial", "inventario", "analitica", "talento"];

/**
 * Barra de los módulos.
 * Fila 1: logo, un menú por área (al pasar el mouse muestra sus módulos; al hacer clic entra al primero) y la cuenta.
 * Fila 2: el menú propio del módulo (ver moduleNav.ts), con la opción actual resaltada.
 * Solo aparecen las áreas y módulos que el usuario tiene permitidos.
 */
export default function PortalNavbar() {
  const { pathname } = useLocation();
  const navigate = useNavigate();
  const areas = useVisibleAreas(true).filter((item) => item.id !== "finanzas");
  const current = useMemo(() => findCurrent(pathname), [pathname]);
  const area = current ? areas.find((item) => item.id === current.area.id) : undefined;
  const module = current?.module;
  // Segunda fila: el menú del módulo, solo con lo que el usuario tiene permitido.
  const context = useMemo(() => resolveContext(pathname), [pathname]);
  const moduleItems = context.items.filter((item) => hasAnyPermission(item.permissions));
  const currentItem = activeItem(moduleItems, pathname);
  const showModuleNav = pathname !== PORTAL_HOME && !context.fallback && moduleItems.length > 0;
  const ContextIcon = context.Icon;
  const mainAreas = areas.filter((item) => MAIN_AREAS.includes(item.id));
  const sideAreas = areas.filter((item) => !MAIN_AREAS.includes(item.id));

  // Los menús guardan la ruta en que se abrieron: al cambiar de página se cierran solos.
  const [areaMenu, setAreaMenu] = useState<{ id: string; path: string } | null>(null);
  const [mobileMenuPath, setMobileMenuPath] = useState<string | null>(null);
  const openArea = areaMenu?.path === pathname ? areaMenu.id : null;
  const mobileOpen = mobileMenuPath === pathname;
  const setOpenArea = (id: string | null) => setAreaMenu(id ? { id, path: pathname } : null);
  const setMobileOpen = (open: boolean) => setMobileMenuPath(open ? pathname : null);
  const closeTimer = useRef<number | undefined>(undefined);

  useEffect(() => () => window.clearTimeout(closeTimer.current), []);

  useEffect(() => {
    document.querySelector(`[data-nav-item="${currentItem?.to}"]`)?.scrollIntoView({ block: "nearest", inline: "center" });
  }, [currentItem?.to]);

  useEffect(() => {
    const onKey = (event: KeyboardEvent) => {
      if (event.key === "Escape") {
        setAreaMenu(null);
        setMobileMenuPath(null);
      }
    };
    window.addEventListener("keydown", onKey);
    return () => window.removeEventListener("keydown", onKey);
  }, []);

  const openMenu = (id: string) => {
    window.clearTimeout(closeTimer.current);
    setOpenArea(id);
  };
  const closeMenu = () => {
    window.clearTimeout(closeTimer.current);
    closeTimer.current = window.setTimeout(() => setOpenArea(null), 120);
  };

  const goToArea = (target: PortalArea) => {
    const first = target.modules[0];
    setOpenArea(null);
    if (first.href.startsWith("/panel/") && isPanelPage()) navigate(routeOf(first));
    else window.location.assign(first.href);
  };

  // Menú de un área: al pasar el mouse muestra sus módulos; al hacer clic entra al primero.
  const renderAreaMenu = (item: PortalArea, alignRight = false) => {
    const Icon = item.icon;
    const active = item.id === area?.id;
    const open = openArea === item.id;
    return (
      <div key={item.id} className="relative" onMouseEnter={() => openMenu(item.id)} onMouseLeave={closeMenu} onBlur={(event) => {
        if (!event.currentTarget.contains(event.relatedTarget)) closeMenu();
      }}>
        <button
          type="button"
          onClick={() => goToArea(item)}
          onFocus={() => openMenu(item.id)}
          aria-expanded={open}
          className={`relative flex items-center gap-1.5 whitespace-nowrap rounded-full px-3 py-2 text-sm font-semibold transition-colors ${active ? "text-[#840028]" : "text-slate-600 hover:text-[#840028]"} ${open ? "bg-[#840028]/[0.06]" : ""}`}
        >
          <Icon className="h-4 w-4" />
          {item.title}
          <ChevronDown className={`h-3.5 w-3.5 opacity-50 transition-transform duration-200 ${open ? "rotate-180" : ""}`} />
          {active && <motion.span layoutId="area-underline" className="absolute inset-x-3 -bottom-[14px] h-[3px] rounded-full bg-[#840028]" />}
        </button>

        <AnimatePresence>
          {open && (
            <motion.div
              className={`absolute top-full z-50 w-80 pt-3 ${alignRight ? "right-0" : "left-0"}`}
              initial={{ opacity: 0, y: -6 }}
              animate={{ opacity: 1, y: 0 }}
              exit={{ opacity: 0, y: -6 }}
              transition={{ duration: 0.16, ease: EASE }}
            >
              <div className="max-h-[calc(100dvh-6rem)] overflow-y-auto rounded-2xl border border-slate-200 bg-white p-2 shadow-[0_20px_40px_-16px_rgba(15,23,42,0.35)]">
                {item.modules.map((entry) => {
                  const EntryIcon = entry.icon;
                  const here = entry.id === module?.id;
                  return (
                    <ModuleLink
                      key={entry.id}
                      module={entry}
                      onClick={() => setOpenArea(null)}
                      className={`group flex items-center gap-3 rounded-xl px-3 py-2.5 transition ${here ? "bg-[#840028]/[0.07]" : "hover:bg-slate-50"}`}
                    >
                      <span className={`grid h-9 w-9 flex-none place-items-center rounded-lg transition ${here ? "bg-[#840028] text-white" : "bg-[#840028]/[0.07] text-[#840028] group-hover:bg-[#840028] group-hover:text-white"}`}>
                        <EntryIcon className="h-4 w-4" />
                      </span>
                      <span className="min-w-0">
                        <span className="block text-sm font-semibold text-slate-900">{entry.title}</span>
                        <span className="block truncate text-xs text-slate-500">{entry.description}</span>
                      </span>
                    </ModuleLink>
                  );
                })}
              </div>
            </motion.div>
          )}
        </AnimatePresence>
      </div>
    );
  };

  return (
    <header className="sticky top-0 z-40 border-b border-slate-200/80 bg-white/95 backdrop-blur-md">
      {/* Fila 1: áreas */}
      <div className="mx-auto flex h-16 max-w-7xl items-center gap-4 px-4 sm:px-6 lg:px-8">
        <a href="/welcome" aria-label="Ir al inicio" className="flex-none">
          <img src={logo} alt="Sky Free Shop" className="h-10 w-auto" />
        </a>

        <nav aria-label="Áreas" className="hidden flex-1 items-center gap-0.5 xl:flex">
          {mainAreas.map((item) => renderAreaMenu(item))}
        </nav>

        {/* Celular: nombre del módulo actual */}
        <span className="min-w-0 flex-1 truncate text-sm font-bold text-slate-900 xl:hidden">{module?.title}</span>

        {/* Lo personal y la administración, a la derecha */}
        {sideAreas.length > 0 && <div className="hidden items-center gap-0.5 xl:flex">{sideAreas.map((item) => renderAreaMenu(item, true))}</div>}

        <AccountActions />

        <button
          type="button"
          onClick={() => setMobileOpen(!mobileOpen)}
          aria-expanded={mobileOpen}
          aria-label={mobileOpen ? "Cerrar menú" : "Abrir menú"}
          className="grid h-10 w-10 flex-none place-items-center rounded-full text-slate-700 transition hover:bg-slate-100 xl:hidden"
        >
          {mobileOpen ? <X className="h-5 w-5" /> : <Menu className="h-5 w-5" />}
        </button>
      </div>

      {/* Fila 2: el menú propio del módulo (mismos grupos que tenía cada módulo) */}
      {showModuleNav && (
        <div className="border-t border-slate-100 bg-slate-50/70">
          <div className="mx-auto flex max-w-7xl items-center gap-3 px-4 sm:px-6 lg:px-8">
            <span className="hidden flex-none items-center gap-2 border-r border-slate-200 py-1 pr-3 sm:flex">
              <span className="grid h-7 w-7 place-items-center rounded-lg bg-[#840028] text-white">
                <ContextIcon className="h-3.5 w-3.5" />
              </span>
              <span className="leading-tight">
                <span className="block text-[10px] font-bold uppercase tracking-wider text-slate-400">{context.eyebrow}</span>
                <span className="block text-sm font-bold text-slate-900">{context.name}</span>
              </span>
            </span>
            <nav aria-label={`Menú de ${context.name}`} className="flex gap-1 overflow-x-auto py-2 [scrollbar-width:none]">
              {moduleItems.map((item) => {
                const active = item.to === currentItem?.to;
                return (
                  <Link
                    key={item.to}
                    to={item.to}
                    data-nav-item={item.to}
                    aria-current={active ? "page" : undefined}
                    className={`relative flex flex-none items-center whitespace-nowrap rounded-full px-3.5 py-1.5 text-[13px] font-semibold transition-colors ${active ? "text-white" : "text-slate-600 hover:bg-white hover:text-[#840028] hover:shadow-sm"}`}
                  >
                    {active && (
                      <motion.span layoutId="module-tab" className="absolute inset-0 rounded-full bg-[#840028] shadow-sm shadow-[#840028]/30" transition={{ type: "spring", stiffness: 420, damping: 34 }} />
                    )}
                    <span className="relative">{item.label}</span>
                  </Link>
                );
              })}
            </nav>
          </div>
        </div>
      )}

      {/* Celular: todas las áreas con sus módulos */}
      <AnimatePresence>
        {mobileOpen && (
          <motion.div
            className="absolute inset-x-0 top-16 z-50 max-h-[calc(100vh-4rem)] overflow-y-auto border-b border-slate-200 bg-white shadow-2xl xl:hidden"
            initial={{ opacity: 0, y: -8 }}
            animate={{ opacity: 1, y: 0 }}
            exit={{ opacity: 0, y: -8 }}
            transition={{ duration: 0.2, ease: EASE }}
          >
            <a href="/welcome" className="block border-b border-slate-100 px-5 py-3 text-sm font-semibold text-[#840028]">
              ← Volver al inicio
            </a>
            {areas.map((item) => {
              const Icon = item.icon;
              return (
                <div key={item.id} className="border-b border-slate-100 px-3 py-3">
                  <p className="mb-1 flex items-center gap-2 px-2 text-xs font-bold uppercase tracking-wider text-slate-400">
                    <Icon className="h-3.5 w-3.5" />
                    {item.title}
                  </p>
                  <div className="grid grid-cols-2 gap-1">
                    {item.modules.map((entry) => (
                      <ModuleLink
                        key={entry.id}
                        module={entry}
                        className={`rounded-lg px-2 py-2 text-sm font-medium ${entry.id === module?.id ? "bg-[#840028] text-white" : "text-slate-700 active:bg-slate-100"}`}
                      >
                        {entry.title}
                      </ModuleLink>
                    ))}
                  </div>
                </div>
              );
            })}
          </motion.div>
        )}
      </AnimatePresence>
    </header>
  );
}
