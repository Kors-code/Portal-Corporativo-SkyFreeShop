import type { LucideIcon } from "lucide-react";
import {
  BadgePercent,
  BarChart3,
  BookOpen,
  Bell,
  Briefcase,
  Building2,
  ClipboardCheck,
  FileSpreadsheet,
  FileUp,
  Gauge,
  HeartHandshake,
  Inbox,
  Landmark,
  LayoutDashboard,
  ListChecks,
  Package,
  PackageSearch,
  Plane,
  Receipt,
  Scale,
  Settings,
  ShieldCheck,
  Star,
  Store,
  Target,
  TrendingUp,
  UserRound,
  Users,
  Wallet,
  Warehouse,
} from "lucide-react";

export type PortalModule = {
  id: string;
  title: string;
  description: string;
  /** Ruta absoluta del portal. Las que empiezan por /panel/ navegan dentro de React. */
  href: string;
  icon: LucideIcon;
  permissions?: string[];
  roles?: string[];
  keywords?: string;
  /** Solo en la barra de navegación del área, no en el inicio. */
  navOnly?: boolean;
  /** Otras rutas (sin /panel) que pertenecen a este módulo. */
  aliases?: string[];
};

export type PortalArea = {
  id: string;
  title: string;
  description: string;
  icon: LucideIcon;
  modules: PortalModule[];
};

// Nombres y agrupación según cambios-nombres.md del rediseño: cada módulo aparece una sola vez.
const AREAS: PortalArea[] = [
  {
    id: "mi-espacio",
    title: "Mi espacio",
    description: "Tu desempeño y comisiones personales.",
    icon: UserRound,
    modules: [
      { id: "mis-comisiones", title: "Mis comisiones", description: "Cumplimiento, ventas y comisiones del mes.", href: "/panel/CommisionsUser", icon: TrendingUp, permissions: ["commissions.user.view"], keywords: "asesores ventas" },
      { id: "mis-comisiones-especialista", title: "Mis comisiones de especialista", description: "Vista personal para asesores especializados.", href: "/panel/commissions/SpecialistCommissionsPanel", icon: BadgePercent, permissions: ["commissions.asesorSpecialist.view"], keywords: "especializado" },
      { id: "mis-metas", title: "Mis metas", description: "Perfiles asignados, metas y comisiones por presupuesto.", href: "/panel/commissions/my-profiles", icon: Target, permissions: ["commission_profiles.my.view"], keywords: "perfiles" },
      { id: "mis-premios-cajero", title: "Mis premios de cajero", description: "Consulta tus premios y comisiones personales.", href: "/panel/CashierAwardsUsers", icon: Wallet, permissions: ["budget.cashier.view"] },
    ],
  },
  {
    id: "comercial",
    title: "Presupuesto",
    description: "Presupuestos, comisiones y ventas.",
    icon: Target,
    modules: [
      { id: "presupuestos", title: "Presupuestos", description: "Crea, configura y administra presupuestos corporativos.", href: "/panel/budget", icon: Wallet, permissions: ["budget.admin.view"], keywords: "metas" },
      { id: "reglas-comision", title: "Reglas de comisión", description: "Comisiones por proveedor, categoría y personas asignadas.", href: "/panel/commissions/profiles", icon: Scale, permissions: ["budget.commissions.manage", "commission_profiles.manage"], keywords: "perfiles de comision" },
      { id: "desempeno-asesores", title: "Desempeño de asesores", description: "Ventas, KPI y comisiones por asesor.", href: "/panel/CommissionCardsPage", icon: Gauge, permissions: ["budget.commissions.view"], keywords: "kpi asesores" },
      { id: "carga-ventas", title: "Carga de ventas", description: "Importa ventas, consulta lotes y procesos cargados.", href: "/panel/ImportsManagerPage", icon: FileUp, permissions: ["imports.create"], keywords: "importes importar" },
      { id: "info-asesores", title: "Info asesores", description: "Material informativo por proveedor.", href: "/panel/info-asesores", icon: BookOpen, permissions: ["advisor-info.view"], keywords: "documentos proveedores" },
      { id: "lideres", title: "Comisiones de líderes", description: "Seguimiento de ventas y comisiones de líderes.", href: "/panel/commissions/CommissionLeadersPage", icon: Users, permissions: ["budget.leader.view"], navOnly: true },
      { id: "wish-list", title: "Wish List", description: "Solicitudes de clientes, catálogo y coincidencias.", href: "/panel/CatalogMatchPage", icon: Star, permissions: ["wishlist.view"], keywords: "deseos catalogo" },
      { id: "cajeros", title: "Cajeros", description: "Premios y comisiones de cajeros.", href: "/panel/CashierAwards", icon: Wallet, permissions: ["budget.cashier.view"], navOnly: true },
      { id: "categorias-comision", title: "Categorías", description: "Comisiones por categoría.", href: "/panel/commissions/categories", icon: Scale, permissions: ["budget.commissions.manage"], navOnly: true },
      { id: "comisionables", title: "Comisionables", description: "Personas que comisionan por perfil.", href: "/panel/commissions/profile-earners", icon: Users, permissions: ["budget.commissions.view", "commission_profiles.view"], navOnly: true },
      { id: "especializados-admin", title: "Especializados", description: "Comisión dual de especializados.", href: "/panel/commissions/DualCommissionAdmin", icon: BadgePercent, permissions: ["budget.commissions.manage"], navOnly: true },
      { id: "admin-wish-list", title: "Admin Wish List", description: "Administración de la Wish List.", href: "/panel/AdminWishList", icon: Star, permissions: ["wishlist.manage"], navOnly: true },
    ],
  },
  {
    id: "inventario",
    title: "Inventario",
    description: "Stock por tienda y SKU.",
    icon: Package,
    modules: [
      { id: "cobertura", title: "Cobertura", description: "Días disponibles, riesgo y sugeridos por SKU y tienda.", href: "/panel/inventarios/cobertura", icon: PackageSearch, permissions: ["inventarios.cobertura"], keywords: "stock dias" },
      { id: "alertas", title: "Alertas", description: "Seguimiento y notificaciones de productos críticos.", href: "/panel/inventarios/alertas", icon: Bell, permissions: ["inventarios.alertas"], keywords: "criticos" },
      { id: "carga-inventario", title: "Carga de inventario", description: "Historial y carga de movimientos por tienda.", href: "/panel/InventoryImportsManagerPage", icon: Warehouse, permissions: ["inventarios.importes"], keywords: "importar inventario" },
      { id: "tablero-inventario", title: "Tablero de inventario", description: "Stock por proveedor, marca y estado.", href: "/panel/visualizaciones/inventario", icon: LayoutDashboard, permissions: ["visualizations.view"], roles: ["super_admin", "lider"], keywords: "vista monitoreo" },
      { id: "catalogo", title: "Catálogo", description: "Carga del catálogo de productos.", href: "/panel/CatalogImportCard", icon: FileUp, permissions: ["inventarios.importes"], navOnly: true },
    ],
  },
  {
    id: "analitica",
    title: "Analítica",
    description: "Tableros ejecutivos e indicadores.",
    icon: BarChart3,
    modules: [
      { id: "tableros-ejecutivos", title: "Tableros ejecutivos", description: "Ventas, caja e indicadores diarios.", href: "/panel/visualizaciones", icon: BarChart3, roles: ["super_admin", "lider"], keywords: "hub visualizaciones" },
      { id: "ventas-tienda", title: "Ventas por tienda", description: "Desempeño por sede y periodo.", href: "/panel/visualizaciones/ventas-tiendas", icon: Store, permissions: ["visualizations.view"], roles: ["super_admin", "lider"], keywords: "sedes" },
      { id: "pasajeros-mde", title: "Pasajeros MDE", description: "Flujo internacional y composición colombiano/extranjero.", href: "/panel/passenger-intelligence", icon: Plane, permissions: ["passenger-intelligence.view"], keywords: "passenger intelligence aeropuerto" },
      { id: "ventas-asesores", title: "Ventas por asesor", description: "Ventas por asesor y periodo.", href: "/panel/visualizaciones/ventas-asesores", icon: TrendingUp, permissions: ["visualizations.view"], roles: ["super_admin", "lider"], navOnly: true },
    ],
  },
  {
    id: "finanzas",
    title: "Finanzas",
    description: "Caja, bancos y archivos contables.",
    icon: Landmark,
    modules: [
      { id: "cierre-caja", title: "Cierre de caja", description: "Revisión de cierres y movimiento diario.", href: "/panel/visualizaciones/cierre-caja", icon: Receipt, permissions: ["visualizations.view"], roles: ["super_admin", "lider"], keywords: "caja", aliases: ["/visualizaciones/daily-sales"] },
      { id: "convertir-extractos", title: "Convertir extractos", description: "Carga extractos bancarios y conviértelos al formato operativo.", href: "/panel/davibank-converter", icon: FileSpreadsheet, permissions: ["accounting.bank-imports.create", "imports.create"], keywords: "importar bancos davivienda" },
      { id: "historial-bancos", title: "Historial de cargas bancarias", description: "Lotes y archivos bancarios procesados.", href: "/panel/BankImportsManagerPage", icon: Building2, permissions: ["accounting.bank-imports.view", "imports.create"], keywords: "bancos lotes" },
      { id: "movimientos-bancarios", title: "Movimientos bancarios", description: "Movimientos normalizados, filtros y exportes contables.", href: "/panel/BankMovementsPage", icon: ListChecks, permissions: ["accounting.bank-imports.view", "imports.create"], keywords: "contabilidad" },
    ],
  },
  {
    id: "talento",
    title: "Talento humano",
    description: "Personas, selección y entregas.",
    icon: Users,
    modules: [
      { id: "disciplina-positiva", title: "Disciplina positiva", description: "Seguimiento interno y bienestar laboral.", href: "/DisciplinaPositiva", icon: HeartHandshake, permissions: ["disciplines.view"], keywords: "bienestar" },
      { id: "portal-empleo", title: "Portal de empleo", description: "Vacantes, candidatos y procesos de selección.", href: "/inicio", icon: Briefcase, permissions: ["vacancies.view"], keywords: "vacantes candidatos" },
      { id: "minutas-enviadas", title: "Minutas enviadas", description: "Crea minutas de entrega y haz seguimiento.", href: "/panel/EntregasDashboardPage", icon: ClipboardCheck, permissions: ["entregas.view"], keywords: "actas entrega", aliases: ["/entregas", "/CrearEntregaPage", "/DetalleEntregaPage", "/ListadoEntregasPage"] },
      { id: "minutas-recibir", title: "Minutas por recibir", description: "Actas enviadas a líderes para revisión y recepción.", href: "/panel/entregas/recibir", icon: Inbox, permissions: ["entregas.view"], keywords: "actas recibir" },
      { id: "nueva-acta", title: "Nueva acta", description: "Crea una nueva minuta de entrega.", href: "/panel/entregas/nuevo", icon: ClipboardCheck, permissions: ["entregas.manage"], navOnly: true },
      { id: "actas-activas", title: "Actas activas", description: "Actas activas y responsables.", href: "/panel/entregas/activas", icon: ListChecks, permissions: ["entregas.view"], navOnly: true },
      { id: "listado-actas", title: "Listado", description: "Todas las actas.", href: "/panel/entregas/listado", icon: ListChecks, permissions: ["entregas.view"], navOnly: true },
    ],
  },
  {
    id: "admin",
    title: "Administración",
    description: "Usuarios y accesos del portal.",
    icon: Settings,
    modules: [
      { id: "usuarios", title: "Usuarios", description: "Administra los usuarios del sistema.", href: "/panel/users", icon: Users, permissions: ["users.view"], keywords: "gestion" },
      { id: "roles-permisos", title: "Roles y permisos", description: "Roles, permisos y accesos especiales.", href: "/panel/AdminPermissionsPanel", icon: ShieldCheck, permissions: ["permissions.view"], keywords: "accesos" },
    ],
  },
];

// Orden en el inicio y en la barra: primero la gestión, al final lo personal.
const AREA_ORDER = ["comercial", "inventario", "analitica", "finanzas", "talento", "admin", "mi-espacio"];

export const PORTAL_AREAS: PortalArea[] = AREA_ORDER.map((id) => AREAS.find((area) => area.id === id)).filter(
  (area): area is PortalArea => Boolean(area),
);

