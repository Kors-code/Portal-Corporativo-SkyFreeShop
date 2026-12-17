import type { Metric } from "./services/contestsService";

const MONTHS = ["ene", "feb", "mar", "abr", "may", "jun", "jul", "ago", "sep", "oct", "nov", "dic"];

export function fdate(iso?: string | null) {
  if (!iso) return "";
  const [y, m, d] = iso.slice(0, 10).split("-");
  return `${Number(d)} ${MONTHS[Number(m) - 1]} ${y}`;
}

export function norm(value: string) {
  return value.toLowerCase().normalize("NFD").replace(/[̀-ͯ]/g, "");
}

export function num(n: number, digits = 0) {
  return Number(n || 0).toLocaleString("es-CO", { minimumFractionDigits: digits, maximumFractionDigits: digits });
}

/** USD 12.345 o 123 bot. */
export function fmt(metric: Metric, n: number, digits?: number) {
  if (metric === "units") return `${num(n, digits ?? (Math.abs(n) < 10 && n % 1 !== 0 ? 1 : 0))} bot.`;
  return `USD ${num(n, digits ?? 0)}`;
}

export function pct(a: number, b: number | null | undefined) {
  return b ? Math.min(100, Math.max(0, (a / b) * 100)) : 0;
}

export function initials(name: string) {
  return name
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((p) => p[0]?.toUpperCase())
    .join("");
}

export function daysLabel(status: string, daysLeft: number, daysToStart: number) {
  if (status === "upcoming") return daysToStart === 1 ? "Empieza mañana" : `Empieza en ${daysToStart} días`;
  if (status === "finished") return "Terminado · en validación";
  if (daysLeft <= 1) return "Último día";
  return `Quedan ${daysLeft} días`;
}
