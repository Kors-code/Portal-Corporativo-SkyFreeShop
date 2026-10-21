import { useMemo } from "react";
import { getCurrentUser, hasAnyPermission } from "../../auth/auth";
import { PORTAL_AREAS } from "./portalModules";
import type { PortalArea, PortalModule } from "./portalModules";

/** Ruta (dentro de /panel) del inicio del portal. */
export const PORTAL_HOME = "/inicio";
export const isPanelPage = () => window.location.pathname === "/panel" || window.location.pathname.startsWith("/panel/");
export const EASE = [0.22, 1, 0.36, 1] as const;

/** Áreas con solo los módulos que el usuario puede abrir. `withNavOnly` incluye las subpáginas de la barra. */
export function useVisibleAreas(withNavOnly = false): PortalArea[] {
  return useMemo(() => {
    const role = getCurrentUser()?.role;
    const isDevPreview = import.meta.env.DEV && !document.querySelector('meta[name="laravel-user"]');
    const allowed = (module: PortalModule) =>
      (withNavOnly || !module.navOnly) &&
      hasAnyPermission(module.permissions) &&
      (!module.roles || isDevPreview || module.roles.includes(role));

    return PORTAL_AREAS.map((area) => ({ ...area, modules: area.modules.filter(allowed) })).filter(
      (area) => area.modules.length > 0,
    );
  }, [withNavOnly]);
}

export const routeOf = (module: PortalModule) => (module.href.startsWith("/panel/") ? module.href.slice("/panel".length) : module.href);

/** Módulo y área de la ruta actual: coincidencia exacta o la ruta más larga que la contenga. */
export function findCurrent(pathname: string) {
  let best: { module: PortalModule; area: PortalArea; length: number } | null = null;
  for (const area of PORTAL_AREAS) {
    for (const module of area.modules) {
      // Solo las rutas de React (/panel/...) pueden ser la página actual.
      if (!module.href.startsWith("/panel/")) continue;
      for (const route of [routeOf(module), ...(module.aliases ?? [])]) {
        const matches = pathname === route || pathname.startsWith(`${route}/`);
        if (matches && (!best || route.length > best.length)) best = { module, area, length: route.length };
      }
    }
  }
  return best;
}
