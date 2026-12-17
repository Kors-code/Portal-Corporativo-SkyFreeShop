import { useMemo, useState, type ReactNode } from "react";
import { AlertTriangle, CalendarDays, CheckCircle2, Coins, Flag, Gift, Info, ListChecks, Medal, Search, Target, TrendingUp, Trophy, X } from "lucide-react";
import type { ContestProgress, RankingRow, TrackProgress } from "../services/contestsService";
import { daysLabel, fdate, fmt, initials, norm, num, pct } from "../format";

/* ------------------------------------------------------------------ */
/* Piezas base con el lenguaje del portal (granate #840028, slate)     */
/* ------------------------------------------------------------------ */

export function Panel({ title, icon: Icon, action, children, className = "" }: { title?: string; icon?: typeof Trophy; action?: ReactNode; children: ReactNode; className?: string }) {
  return (
    <section className={`rounded-2xl border border-slate-200 bg-white p-5 shadow-[0_1px_2px_rgba(15,23,42,0.04)] sm:p-6 ${className}`}>
      {(title || action) && (
        <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
          {title && (
            <h3 className="flex items-center gap-2.5 text-base font-bold text-slate-900">
              {Icon && (
                <span className="grid h-8 w-8 place-items-center rounded-lg bg-[#840028]/[0.07] text-[#840028]">
                  <Icon className="h-4 w-4" />
                </span>
              )}
              {title}
            </h3>
          )}
          {action}
        </div>
      )}
      {children}
    </section>
  );
}

function Callout({ tone, children }: { tone: "info" | "warn"; children: ReactNode }) {
  const Icon = tone === "warn" ? AlertTriangle : Info;
  return (
    <div className={`flex gap-2.5 rounded-xl px-3.5 py-3 text-sm leading-relaxed ${tone === "warn" ? "bg-amber-50 text-amber-900 ring-1 ring-amber-200/70" : "bg-slate-50 text-slate-600 ring-1 ring-slate-200/70"}`}>
      <Icon className={`mt-0.5 h-4 w-4 flex-none ${tone === "warn" ? "text-amber-600" : "text-slate-400"}`} />
      <p>{children}</p>
    </div>
  );
}

/** Soporta **negrita** en las reglas escritas desde el administrador. */
function Rich({ text }: { text: string }) {
  return (
    <>
      {text.split(/(\*\*[^*]+\*\*)/g).map((p, i) =>
        p.startsWith("**") && p.endsWith("**") ? (
          <b key={i} className="font-semibold text-slate-900">
            {p.slice(2, -2)}
          </b>
        ) : (
          <span key={i}>{p}</span>
        ),
      )}
    </>
  );
}

function Stat({ label, value, hint, accent }: { label: string; value: string; hint?: string; accent?: boolean }) {
  return (
    <div className="rounded-xl bg-slate-50 px-4 py-3 ring-1 ring-slate-200/60">
      <p className="text-[11px] font-bold uppercase tracking-wider text-slate-500">{label}</p>
      <p className={`mt-1 whitespace-nowrap text-lg font-black tabular-nums ${accent ? "text-[#840028]" : "text-slate-950"}`}>{value}</p>
      {hint && <p className="mt-0.5 text-xs text-slate-500">{hint}</p>}
    </div>
  );
}

function Bar({ value, max, tone = "primary", size = "md" }: { value: number; max: number | null; tone?: "primary" | "ok" | "muted"; size?: "md" | "sm" }) {
  const color = tone === "ok" ? "bg-emerald-500" : tone === "muted" ? "bg-slate-300" : "bg-gradient-to-r from-[#840028] to-[#b0204e]";
  return (
    <div className={`overflow-hidden rounded-full bg-slate-100 ${size === "sm" ? "h-1.5" : "h-2.5"}`}>
      <div className={`h-full rounded-full transition-[width] duration-500 ${color}`} style={{ width: `${pct(value, max)}%` }} />
    </div>
  );
}

/* ------------------------------------------------------------------ */
/* Encabezado del concurso                                             */
/* ------------------------------------------------------------------ */

type MyStanding = { track: TrackProgress; row: RankingRow } | null;

function findMe(contest: ContestProgress): MyStanding {
  for (const track of contest.tracks) {
    const row = track.ranking.find((r) => r.is_me);
    if (row) return { track, row };
  }
  return null;
}

function Hero({ contest, me }: { contest: ContestProgress; me: MyStanding }) {
  return (
    <section className="relative isolate overflow-hidden rounded-[28px] bg-[#650023] text-white shadow-[0_16px_45px_-24px_rgba(101,0,35,0.6)]">
      <div aria-hidden="true" className="absolute inset-0 -z-10 bg-gradient-to-r from-[#50001c] via-[#840028] to-[#a53254]" />
      <div aria-hidden="true" className="absolute -right-16 -top-36 -z-10 h-96 w-96 rounded-full border-[45px] border-white/[0.04] sm:right-10" />
      <div aria-hidden="true" className="absolute -bottom-44 right-44 -z-10 h-80 w-80 rounded-full border border-white/10" />

      <div className="flex flex-col gap-6 p-6 sm:p-9 lg:flex-row lg:items-center">
        <div className="min-w-0 flex-1">
          <p className="text-xs font-medium tracking-wide text-white/65">
            {contest.section_title || "Concurso"}
            {contest.sponsor ? ` · ${contest.sponsor}` : ""}
          </p>
          <h2 className="mt-2 text-2xl font-bold tracking-tight sm:text-3xl">{contest.headline || contest.name}</h2>
          <div className="mt-4 flex flex-wrap gap-2">
            <span className="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-xs font-medium">
              <CalendarDays className="h-4 w-4" /> {fdate(contest.starts_on)} – {fdate(contest.ends_on)}
            </span>
            <span className="inline-flex items-center gap-2 rounded-full bg-white px-3 py-1.5 text-xs font-semibold text-[#840028]">
              <Flag className="h-4 w-4" /> {daysLabel(contest.status, contest.days_left, contest.days_to_start)}
            </span>
            {contest.tagline && <span className="inline-flex items-center rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-xs font-semibold">{contest.tagline}</span>}
          </div>
          {contest.prize && (
            <p className="mt-5 flex max-w-2xl items-start gap-2.5 text-sm text-white/85">
              <Gift className="mt-0.5 h-4 w-4 flex-none text-white/70" />
              <span>
                <b className="font-semibold text-white">Premio:</b> {contest.prize}
              </span>
            </p>
          )}
        </div>

        {me && (
          <div className="border-t border-white/15 pt-5 lg:w-72 lg:border-l lg:border-t-0 lg:pl-8 lg:pt-0">
            <p className="text-xs text-white/60">Tu avance{contest.tracks.length > 1 ? ` · ${me.track.name}` : ""}</p>
            <div className="mt-2 flex items-baseline gap-3">
              <span className="text-4xl font-black tabular-nums">{me.row.position ? `#${me.row.position}` : "—"}</span>
              <span className="text-lg font-semibold tabular-nums">{fmt(me.track.metric, me.row.value)}</span>
            </div>
            <p className="mt-2 text-sm text-white/80">
              {me.row.in_prize_zone
                ? "Vas en zona de premio. ¡Sostenlo!"
                : me.row.missing
                  ? `Te faltan ${fmt(me.track.metric, me.row.missing)} para la meta individual.`
                  : "Sigue sumando para subir en el ranking."}
            </p>
          </div>
        )}
      </div>
    </section>
  );
}

/* ------------------------------------------------------------------ */
/* Avance de una medicion (Departures, Arrivals, mes...)               */
/* ------------------------------------------------------------------ */

function TrackProgressBlock({ track }: { track: TrackProgress }) {
  const m = track.target_metric;
  const met = track.target_met;
  const pace = track.pace;
  const digits = m === "units" ? 1 : 0;

  if (!track.as_of) {
    return <p className="rounded-xl bg-slate-50 py-10 text-center text-sm text-slate-500">Todavía no hay ventas cargadas en este periodo.</p>;
  }

  return (
    <div>
      <div className="flex flex-wrap items-end justify-between gap-3">
        <div>
          <p className="text-[11px] font-bold uppercase tracking-wider text-slate-500">
            {track.mode === "target" ? "Meta del equipo" : "Meta de la tienda"}
            {track.period_label ? ` · ${track.period_label}` : ""}
          </p>
          <p className="mt-1 text-3xl font-black tabular-nums text-slate-950">
            {fmt(m, track.total)}
            {track.target !== null && <span className="ml-2 text-base font-semibold text-slate-400">de {fmt(m, track.target)}</span>}
          </p>
        </div>
        {track.target !== null && (
          <span className={`inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-sm font-bold ${met ? "bg-emerald-50 text-emerald-700" : "bg-[#840028]/[0.07] text-[#840028]"}`}>
            {met && <CheckCircle2 className="h-4 w-4" />} {num(pct(track.total, track.target), 1)} %
          </span>
        )}
      </div>
      {track.target !== null && (
        <div className="mt-3">
          <Bar value={track.total} max={track.target} tone={met ? "ok" : "primary"} />
        </div>
      )}
      <p className="mt-2 text-xs text-slate-500">
        Ventas del {fdate(track.from)} al {fdate(track.as_of)}
      </p>

      {pace && (
        <div className="mt-4 grid grid-cols-2 gap-3 xl:grid-cols-4">
          <Stat label="Faltan" value={pace.met ? "¡Cumplida!" : fmt(m, pace.missing)} accent={!pace.met} />
          <Stat label="Días restantes" value={num(pace.days_left)} />
          <Stat label="Necesario por día" value={pace.met || !pace.days_left ? "—" : fmt(m, pace.needed_per_day, digits)} />
          <Stat label="Ritmo actual" value={fmt(m, pace.current_per_day, digits)} hint={!pace.met && pace.current_per_day >= pace.needed_per_day ? "Vamos al ritmo" : undefined} />
        </div>
      )}

      {track.breakdown.length > 0 && (
        <div className="mt-5 space-y-3">
          <p className="text-[11px] font-bold uppercase tracking-wider text-slate-500">Por producto</p>
          {track.breakdown.map((b) => (
            <div key={b.label}>
              <div className="flex justify-between gap-3 text-sm">
                <span className="font-medium text-slate-700">{b.label}</span>
                <span className="font-semibold tabular-nums text-slate-900">
                  {num(b.value)}
                  {b.target !== null && <span className="font-normal text-slate-400"> / {num(b.target)}</span>}
                </span>
              </div>
              <div className="mt-1.5">
                <Bar value={b.value} max={b.target ?? Math.max(...track.breakdown.map((x) => x.value), 1)} size="sm" tone="muted" />
              </div>
            </div>
          ))}
          <p className="text-xs text-slate-500">La meta se mide con el total, no por producto.</p>
        </div>
      )}

      {track.mode === "target" && track.target !== null && (
        <div className="mt-4">
          <Callout tone="info">{met ? "La meta del mes ya se cumplió: se paga la tarifa alta." : "Mientras no se cumpla la meta del mes, se paga la tarifa baja."}</Callout>
        </div>
      )}

      {track.previous && (
        <div className="mt-4 flex items-center justify-between gap-3 rounded-xl border border-dashed border-slate-200 px-4 py-3 text-sm">
          <span className="text-slate-600">
            <b className="font-semibold text-slate-900">{track.previous.label}</b> cerrado · {fmt(m, track.previous.total)}
            {track.previous.target !== null ? ` de ${fmt(m, track.previous.target)}` : ""}
          </span>
          {track.previous.target !== null && (
            <span className={`rounded-full px-2.5 py-0.5 text-xs font-bold ${track.previous.target_met ? "bg-emerald-50 text-emerald-700" : "bg-slate-100 text-slate-500"}`}>
              {track.previous.target_met ? "Cumplió" : "No cumplió"}
            </span>
          )}
        </div>
      )}
    </div>
  );
}

/* ------------------------------------------------------------------ */
/* Ranking de asesores                                                 */
/* ------------------------------------------------------------------ */

const MEDAL = ["bg-amber-400 text-white", "bg-slate-400 text-white", "bg-orange-400 text-white"];

function RankingList({ track, excludedLabel }: { track: TrackProgress; excludedLabel: string }) {
  const [search, setSearch] = useState("");
  const [open, setOpen] = useState(false);
  const q = norm(search.trim());
  const limit = 10;

  const rows = useMemo(() => (q ? track.ranking.filter((r) => norm(r.name).includes(q)) : track.ranking), [track.ranking, q]);
  const shown = open || q ? rows : rows.slice(0, limit);
  const top = track.ranking.find((r) => !r.excluded)?.value || 1;
  const barMax = track.mode === "race" && track.advisor_target ? track.advisor_target : top;
  const winners = track.winner_count || 1;

  const hint =
    track.mode === "race"
      ? `Ganan los primeros ${winners} en llegar a ${fmt(track.metric, track.advisor_target || 0)}. La barra muestra el avance hacia esa meta.`
      : winners === 1
        ? "Gana quien más venda al cierre del concurso."
        : `Los ${winners} primeros al cierre ganan.`;

  return (
    <Panel
      title={track.mode === "race" ? `Carrera a ${fmt(track.metric, track.advisor_target || 0)}` : "Ranking de asesores"}
      icon={Medal}
      action={
        <label className="flex w-full items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 sm:w-64">
          <Search className="h-4 w-4 flex-none text-slate-400" />
          <span className="sr-only">Buscar asesor</span>
          <input
            type="search"
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            placeholder="Buscar mi nombre"
            className="min-w-0 flex-1 bg-transparent py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none [&::-webkit-search-cancel-button]:hidden"
          />
          {search && (
            <button type="button" onClick={() => setSearch("")} className="rounded-full p-0.5 text-slate-400 hover:bg-slate-200" aria-label="Limpiar búsqueda">
              <X className="h-3.5 w-3.5" />
            </button>
          )}
        </label>
      }
    >
      <p className="-mt-1 mb-3 text-sm text-slate-500">{hint}</p>

      {!rows.length ? (
        <p className="py-10 text-center text-sm text-slate-500">{q ? "Nadie con ese nombre en este ranking." : "Sin ventas todavía."}</p>
      ) : (
        <ol className="divide-y divide-slate-100">
          {shown.map((r) => {
            const pos = r.position;
            return (
              <li
                key={r.seller_id}
                className={`relative flex items-center gap-3 py-3 ${r.in_prize_zone ? "-mx-3 rounded-xl bg-[#840028]/[0.04] px-3" : ""} ${r.is_me ? "-mx-3 rounded-xl px-3 ring-2 ring-inset ring-[#840028]/30" : ""}`}
              >
                <span
                  className={`grid h-8 w-8 flex-none place-items-center rounded-full text-sm font-bold tabular-nums ${
                    pos && pos <= 3 && !r.excluded ? MEDAL[pos - 1] : "bg-slate-100 text-slate-500"
                  }`}
                >
                  {pos ?? "–"}
                </span>
                <span className="hidden h-9 w-9 flex-none place-items-center rounded-xl bg-[#840028]/[0.07] text-xs font-bold text-[#840028] sm:grid">{initials(r.name)}</span>
                <div className="min-w-0 flex-1">
                  <div className="flex flex-wrap items-center gap-1.5">
                    <span className="truncate font-semibold text-slate-900">{r.name}</span>
                    {r.is_me && <span className="rounded-full bg-[#840028] px-2 py-0.5 text-[11px] font-bold text-white">Tú</span>}
                    {r.excluded && <span className="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-500">{excludedLabel}</span>}
                    {r.in_prize_zone && (
                      <span className="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-bold text-emerald-700">
                        <Trophy className="h-3 w-3" />
                        {track.mode === "race" && r.reached_at ? `Llegó ${fdate(r.reached_at)}` : "Zona de premio"}
                      </span>
                    )}
                  </div>
                  <div className="mt-1.5 flex items-center gap-3">
                    <div className="flex-1">
                      <Bar value={r.value} max={barMax} size="sm" tone={r.excluded ? "muted" : r.in_prize_zone ? "ok" : "primary"} />
                    </div>
                    <span className="hidden whitespace-nowrap text-xs text-slate-500 sm:inline">
                      {r.excluded
                        ? "Solo suma a la meta de la tienda"
                        : track.mode === "race" && r.missing
                          ? `Faltan ${fmt(track.metric, r.missing)}`
                          : track.metric === "usd" && track.target_metric === "units"
                            ? `${num(r.units)} bot.`
                            : ""}
                    </span>
                  </div>
                </div>
                <span className="whitespace-nowrap text-right text-sm font-bold tabular-nums text-slate-900">{fmt(track.metric, r.value)}</span>
              </li>
            );
          })}
        </ol>
      )}

      {!q && rows.length > limit && (
        <button type="button" onClick={() => setOpen(!open)} className="mt-3 w-full rounded-xl border border-slate-200 py-2.5 text-sm font-semibold text-[#840028] transition hover:border-[#840028]/40 hover:bg-[#840028]/[0.03]">
          {open ? "Ver menos" : `Ver los ${rows.length} asesores`}
        </button>
      )}

      {track.target !== null && !track.target_met && track.ranking.some((r) => r.in_prize_zone) && (
        <div className="mt-4">
          <Callout tone="warn">La zona de premio se confirma solo si la tienda llega a su meta.</Callout>
        </div>
      )}
    </Panel>
  );
}

/* ------------------------------------------------------------------ */
/* Vista completa                                                      */
/* ------------------------------------------------------------------ */

export default function ContestView({ contest }: { contest: ContestProgress }) {
  const [trackIdx, setTrackIdx] = useState(0);
  const track = contest.tracks[Math.min(trackIdx, contest.tracks.length - 1)];
  const me = findMe(contest);

  return (
    <div className="space-y-5">
      <Hero contest={contest} me={me} />

      <div className="grid gap-5 lg:grid-cols-3">
        <div className="min-w-0 space-y-5 lg:col-span-2">
          {track && (
            <Panel
              title="Cómo va"
              icon={TrendingUp}
              action={
                contest.tracks.length > 1 && (
                  <div className="inline-flex rounded-xl border border-slate-200 bg-slate-50 p-1" role="tablist">
                    {contest.tracks.map((t, i) => (
                      <button
                        key={t.id}
                        type="button"
                        role="tab"
                        aria-selected={i === trackIdx}
                        onClick={() => setTrackIdx(i)}
                        className={`rounded-lg px-3.5 py-1.5 text-sm font-semibold transition ${i === trackIdx ? "bg-[#840028] text-white shadow-sm" : "text-slate-600 hover:text-[#840028]"}`}
                      >
                        {t.name}
                      </button>
                    ))}
                  </div>
                )
              }
            >
              {!contest.has_filters ? (
                <p className="rounded-xl bg-slate-50 py-10 text-center text-sm text-slate-500">Este concurso todavía no tiene productos configurados.</p>
              ) : (
                <TrackProgressBlock track={track} />
              )}
            </Panel>
          )}

          {track && track.mode !== "target" && track.as_of && contest.has_filters && <RankingList key={track.id} track={track} excludedLabel={contest.excluded_label} />}
        </div>

        <div className="min-w-0 space-y-5">
          {contest.rules.length > 0 && (
            <Panel title="Reglas" icon={ListChecks}>
              <ol className="space-y-3">
                {contest.rules.map((r, i) => (
                  <li key={i} className="flex gap-3 text-sm leading-relaxed text-slate-600">
                    <span className="grid h-6 w-6 flex-none place-items-center rounded-full bg-[#840028]/[0.07] text-xs font-bold text-[#840028]">{i + 1}</span>
                    <span>
                      <Rich text={r} />
                    </span>
                  </li>
                ))}
              </ol>
              {(contest.notes || contest.warning) && (
                <div className="mt-4 space-y-2.5">
                  {contest.notes && <Callout tone="info">{contest.notes}</Callout>}
                  {contest.warning && <Callout tone="warn">{contest.warning}</Callout>}
                </div>
              )}
            </Panel>
          )}

          {contest.push && (
            <Panel title={contest.push.title || "Push money"} icon={Coins}>
              {contest.push.subtitle && <p className="-mt-2 mb-3 text-sm text-slate-500">{contest.push.subtitle}</p>}
              <ul className="divide-y divide-slate-100">
                {contest.push.rates.map((r, i) => (
                  <li key={i} className="flex items-start justify-between gap-3 py-2.5 text-sm">
                    <span className="text-slate-600">{r.label}</span>
                    <span className="whitespace-nowrap rounded-lg bg-[#840028]/[0.06] px-2 py-0.5 font-bold tabular-nums text-[#840028]">{r.value}</span>
                  </li>
                ))}
              </ul>
              {contest.push.notes && (
                <div className="mt-3">
                  <Callout tone="info">{contest.push.notes}</Callout>
                </div>
              )}
            </Panel>
          )}

          {!contest.rules.length && !contest.push && (
            <Panel title="Meta" icon={Target}>
              <p className="text-sm text-slate-500">Sin reglas adicionales.</p>
            </Panel>
          )}
        </div>
      </div>
    </div>
  );
}
