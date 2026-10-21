import type { LucideIcon } from "lucide-react";
import { Banknote, BarChart3, Boxes, ClipboardList, FileSpreadsheet, ShieldCheck, Users } from "lucide-react";

// Menú propio de cada módulo (la segunda fila de la barra).
// Mismos grupos, rutas y permisos que tenía components/Navbar.tsx.

export type NavItem = {
  label: string;
  to: string;
  permissions?: string[];
};

export type NavContext = {
  name: string;
  eyebrow: string;
  Icon: LucideIcon;
  items: NavItem[];
  /** true cuando la ruta no pertenece a ningún módulo conocido. */
  fallback?: boolean;
};

const budgetNav: NavItem[] = [
  { label: "Presupuestos", to: "/budget", permissions: ["budget.admin.view"] },
  { label: "Ventas asesores", to: "/CommissionCardsPage", permissions: ["budget.commissions.view"] },
  { label: "Cajeros", to: "/CashierAwards", permissions: ["budget.cashier.view"] },
  { label: "Categorías", to: "/commissions/categories", permissions: ["budget.commissions.manage"] },
  { label: "Configurar perfiles", to: "/commissions/profiles", permissions: ["budget.commissions.manage", "commission_profiles.manage"] },
  { label: "Comisionables", to: "/commissions/profile-earners", permissions: ["budget.commissions.view", "commission_profiles.view"] },
  { label: "Especializados", to: "/commissions/DualCommissionAdmin", permissions: ["budget.commissions.manage"] },
  { label: "Importar turnos y ventas", to: "/ImportsManagerPage", permissions: ["imports.create"] },
];

const inventoryNav: NavItem[] = [
  { label: "Cobertura", to: "/inventarios/cobertura", permissions: ["inventarios.cobertura"] },
  { label: "Alertas", to: "/inventarios/alertas", permissions: ["inventarios.alertas"] },
  { label: "Importar inventario", to: "/InventoryImportsManagerPage", permissions: ["inventarios.importes"] },
  { label: "Catálogo", to: "/CatalogImportCard", permissions: ["inventarios.importes"] },
];

const entregaNav: NavItem[] = [
  { label: "Panel entregas", to: "/entregas", permissions: ["entregas.view"] },
  { label: "Nueva acta", to: "/entregas/nuevo", permissions: ["entregas.manage"] },
  { label: "Recibir", to: "/entregas/recibir", permissions: ["entregas.view"] },
  { label: "Activas", to: "/entregas/activas", permissions: ["entregas.view"] },
  { label: "Listado", to: "/entregas/listado", permissions: ["entregas.view"] },
];

const accountingNav: NavItem[] = [
  { label: "Bancos", to: "/BankImportsManagerPage", permissions: ["accounting.bank-imports.view", "imports.create"] },
  { label: "Movimientos", to: "/BankMovementsPage", permissions: ["accounting.bank-imports.view", "imports.create"] },
  { label: "Davibank", to: "/davibank-converter", permissions: ["accounting.bank-imports.create", "imports.create"] },
];

const peopleNav: NavItem[] = [
  { label: "Personal", to: "/users", permissions: ["users.view"] },
  { label: "Permisos", to: "/AdminPermissionsPanel", permissions: ["permissions.view"] },
  { label: "Wish List", to: "/CatalogMatchPage", permissions: ["wishlist.view"] },
  { label: "Admin Wish List", to: "/AdminWishList", permissions: ["wishlist.manage"] },
];

const analyticsNav: NavItem[] = [
  { label: "Hub", to: "/visualizaciones", permissions: ["visualizations.view"] },
  { label: "Cierre caja", to: "/visualizaciones/cierre-caja", permissions: ["visualizations.view"] },
  { label: "Ventas tiendas", to: "/visualizaciones/ventas-tiendas", permissions: ["visualizations.view"] },
  { label: "Ventas asesores", to: "/visualizaciones/ventas-asesores", permissions: ["visualizations.view"] },
  { label: "Inventario", to: "/visualizaciones/inventario", permissions: ["visualizations.view"] },
];

export function resolveContext(pathname: string): NavContext {
  if (pathname.startsWith("/inventarios") || pathname.startsWith("/Inventory") || pathname === "/CatalogImportCard") {
    return { name: "Inventario", eyebrow: "Operaciones", Icon: Boxes, items: inventoryNav };
  }

  if (pathname.startsWith("/entregas") || pathname.includes("Entrega")) {
    return { name: "Minutas de entrega", eyebrow: "Turnos", Icon: ClipboardList, items: entregaNav };
  }

  if (pathname.startsWith("/Bank") || pathname === "/davibank-converter") {
    return { name: "Contabilidad", eyebrow: "Bancos", Icon: Banknote, items: accountingNav };
  }

  if (pathname.startsWith("/users") || pathname === "/AdminPermissionsPanel" || pathname.includes("WishList") || pathname.includes("CatalogMatch")) {
    return { name: "Personal", eyebrow: "Equipo", Icon: Users, items: peopleNav };
  }

  if (pathname.startsWith("/visualizaciones")) {
    return { name: "Analítica", eyebrow: "Tableros", Icon: BarChart3, items: analyticsNav };
  }

  if (
    pathname.startsWith("/commissions") ||
    pathname.startsWith("/Commission") ||
    pathname.startsWith("/Cashier") ||
    pathname === "/budget" ||
    pathname === "/ImportsManagerPage" ||
    pathname === "/importCatalog"
  ) {
    return { name: "Presupuesto", eyebrow: "Comercial", Icon: FileSpreadsheet, items: budgetNav };
  }

  return {
    name: "Portal",
    eyebrow: "Sky Free Shop",
    Icon: ShieldCheck,
    fallback: true,
    items: [
      { label: "Presupuesto", to: "/budget", permissions: ["budget.admin.view"] },
      { label: "Inventario", to: "/inventarios/cobertura", permissions: ["inventarios.cobertura"] },
      { label: "Entregas", to: "/entregas", permissions: ["entregas.view"] },
      { label: "Bancos", to: "/BankImportsManagerPage", permissions: ["accounting.bank-imports.view", "imports.create"] },
      { label: "Personal", to: "/users", permissions: ["users.view"] },
    ],
  };
}

/** Ítem activo: la ruta exacta o, si no, el que más se parezca (p. ej. /entregas/15 → Panel entregas). */
export function activeItem(items: NavItem[], pathname: string): NavItem | undefined {
  return items
    .filter((item) => pathname === item.to || pathname.startsWith(`${item.to}/`))
    .sort((a, b) => b.to.length - a.to.length)[0];
}
