import { useState, type ReactNode } from "react";
import type { ContestProgress, Metric, RankingRow, TrackProgress } from "../services/contestsService";
import { fdate, norm } from "../format";

// Tablero para el piso de ventas: que se gana, cuanto falta y quien va adelante.

function num(n: number, digits = 0) {
  return Number(n || 0).toLocaleString("es-CO", { minimumFractionDigits: digits, maximumFractionDigits: digits });
}

function fmt(metric: Metric, n: number, digits?: number) {
  if (metric === "units") return `${num(n, digits ?? (Math.abs(n) < 10 && n % 1 !== 0 ? 1 : 0))} bot.`;
  return `USD ${num(n, digits ?? 0)}`;
}

function pct(a: number, b: number | null) {
  return b ? Math.min(100, Math.max(0, (a / b) * 100)) : 0;
}

/** Soporta **negrita** en las reglas escritas desde el administrador. */
function Rich({ text }: { text: string }) {
  const parts = text.split(/(\*\*[^*]+\*\*)/g);
  return (
    <>
      {parts.map((p, i) => (p.startsWith("**") && p.endsWith("**") ? <b key={i}>{p.slice(2, -2)}</b> : <span key={i}>{p}</span>))}
    </>
  );
}

function Card({ children }: { children: ReactNode }) {
  return <div className="mb-3 rounded-2xl border border-[#DDD9CF] bg-white p-4">{children}</div>;
}

function Group({ children }: { children: ReactNode }) {
  return <h2 className="mb-2.5 mt-6 font-semibold uppercase tracking-[0.07em] text-[13px] text-[#5C6760]">{children}</h2>;
}

function Note({ children, warn }: { children: ReactNode; warn?: boolean }) {
  return (
    <div className={`mt-2.5 rounded-lg px-2.5 py-2 text-sm ${warn ? "bg-[#FBEFD3] text-[#6B4300]" : "bg-[#E3EFEC] text-[#1B2420]"}`}>{children}</div>
  );
}

function Progress({ track }: { track: TrackProgress }) {
  const m = track.target_metric;
  const p = pct(track.total, track.target);
  return (
    <div className="mt-3">
      <div className="flex items-baseline justify-between gap-2.5">
        <b className="text-[22px] font-bold tabular-nums">{fmt(m, track.total)}</b>
        {track.target !== null && (
          <span className="text-right text-sm text-[#5C6760]">
            de {fmt(m, track.target)} · {num(p, 1)} %
          </span>
        )}
      </div>
      {track.target !== null && (
        <div
          className="mt-2 h-3 overflow-hidden rounded-lg bg-[#E7E3D8]"
          role="progressbar"
          aria-label={`Avance ${track.name}`}
          aria-valuemin={0}
          aria-valuemax={100}
          aria-valuenow={Math.round(p)}
        >
          <i className="block h-full rounded-lg bg-[#0F5C57]" style={{ width: `${p}%` }} />
        </div>
      )}
      {track.pace &&
        (track.pace.met ? (
          <p className="mt-2 text-sm text-[#17794A]">Meta cumplida.</p>
        ) : (
          <p className="mt-2 text-sm text-[#5C6760]">
            Faltan {fmt(m, track.pace.missing)} en {track.pace.days_left} días: hay que vender {fmt(m, track.pace.needed_per_day, m === "units" ? 1 : 0)} por
            día. Ritmo hasta hoy: {fmt(m, track.pace.current_per_day, m === "units" ? 1 : 0)} por día.
          </p>
        ))}
    </div>
  );
}

function Ranking({ track, query, excludedLabel }: { track: TrackProgress; query: string; excludedLabel: string }) {
  const [open, setOpen] = useState(false);
  const limit = 10;
  let rows = track.ranking;
  if (query) rows = rows.filter((r) => norm(r.name).includes(query));
  if (!rows.length) {
    return <p className="py-5 text-center text-[15px] text-[#5C6760]">{query ? "Nadie con ese nombre en este ranking." : "Sin ventas todavía."}</p>;
  }
  const expanded = open || !!query;
  const shown = expanded ? rows : rows.slice(0, limit);
  const top = track.ranking.find((r) => !r.excluded)?.value || 1;
  const barMax = track.mode === "race" && track.advisor_target ? track.advisor_target : top;

  const sub = (r: RankingRow) => {
    if (r.excluded) return "Su único indicador es la meta de la tienda";
    if (track.mode === "race" && r.missing && r.missing > 0) return `Le faltan ${fmt(track.metric, r.missing)}`;
    if (track.metric === "usd" && track.target_metric === "units") return `${num(r.units)} ${r.units === 1 ? "botella" : "botellas"}`;
    return "";
  };

  return (
    <>
      <ol className="mt-2.5">
        {shown.map((r) => {
          const s = sub(r);
          return (
            <li
              key={r.seller_id}
              className={`grid grid-cols-[30px_1fr_auto] items-center gap-x-2.5 gap-y-0.5 border-t py-2.5 ${
                r.in_prize_zone ? "-mx-2 rounded-lg border-transparent bg-[#E4F4EB] px-2" : "border-[#DDD9CF]"
              } ${r.is_me ? "outline outline-2 outline-[#0F5C57]/40 rounded-lg" : ""}`}
            >
              <span className="text-center font-bold tabular-nums text-[#5C6760]">{r.position ?? "–"}</span>
              <span className={`font-medium leading-tight ${query ? "font-semibold text-[#0F5C57]" : ""}`}>
                {r.name}
                {r.is_me && <Tag ok>Tú</Tag>}
                {r.excluded && <Tag>{excludedLabel}</Tag>}
                {track.mode === "race" && r.reached_at && !r.excluded && <Tag ok>Llegó {fdate(r.reached_at)}</Tag>}
                {track.mode === "top" && r.in_prize_zone && <Tag ok>Zona de premio</Tag>}
              </span>
              <span className="whitespace-nowrap text-right text-[15px] font-semibold tabular-nums">{fmt(track.metric, r.value)}</span>
              {s && <span className="col-start-2 col-end-4 text-[13px] text-[#5C6760]">{s}</span>}
              <span className="col-start-2 col-end-4 h-1.5 overflow-hidden rounded bg-[#E7E3D8]">
                <i className="block h-full bg-[#0F5C57] opacity-75" style={{ width: `${pct(r.value, barMax)}%` }} />
              </span>
            </li>
          );
        })}
      </ol>
      {!query && rows.length > limit && (
        <button type="button" className="min-h-[44px] py-2.5 text-[15px] font-semibold text-[#0F5C57]" onClick={() => setOpen(!open)}>
          {open ? "Ver menos" : `Ver todos (${rows.length})`}
        </button>
      )}
    </>
  );
}

function Tag({ children, ok }: { children: ReactNode; ok?: boolean }) {
  return (
    <span
      className={`ml-1.5 inline-block rounded-md px-1.5 py-0.5 align-[1px] text-xs font-semibold ${
        ok ? "bg-[#E4F4EB] text-[#17794A]" : "bg-[#FBEFD3] text-[#6B4300]"
      }`}
    >
      {children}
    </span>
  );
}

function rankingTitle(track: TrackProgress) {
  if (track.mode === "race") return `Carrera a ${fmt(track.metric, track.advisor_target || 0)}`;
  return "Ranking de ventas";
}

function rankingHint(track: TrackProgress) {
  if (track.mode === "race")
    return `Barra = avance hacia ${fmt(track.metric, track.advisor_target || 0)} · ganan los primeros ${track.winner_count ?? ""} en llegar`;
  const n = track.winner_count || 1;
  return n === 1 ? "Gana quien más venda al cierre del concurso" : `Los ${n} primeros van en zona de premio`;
}

function TrackCard({ track, query, excludedLabel }: { track: TrackProgress; query: string; excludedLabel: string }) {
  const title = track.period === "monthly" || track.mode === "target" || track.target === null ? track.name : `${track.name} · meta de la tienda`;
  return (
    <Card>
      <h3 className="text-[19px] font-semibold leading-tight">{title}</h3>
      <div className="mt-1 text-sm text-[#5C6760]">
        {track.period === "monthly" && track.period_label ? `${track.period_label} · ` : ""}
        {track.as_of ? `Del ${fdate(track.from)} al ${fdate(track.as_of)}` : "Todavía no hay ventas en este periodo"}
      </div>
      {track.as_of && <Progress track={track} />}

      {track.breakdown.length > 0 && (
        <div className="mt-2">
          {track.breakdown.map((b) => (
            <div key={b.label} className="flex justify-between gap-3 border-t border-[#DDD9CF] py-2 text-[15px]">
              <span>{b.label}</span>
              <span className="text-right font-semibold tabular-nums">
                {num(b.value)}
                {b.target !== null ? ` de ${num(b.target)}` : ""}
              </span>
            </div>
          ))}
        </div>
      )}

      {track.mode === "target" && track.target !== null && track.as_of && (
        <p className="mt-2 text-sm text-[#5C6760]">
          {track.target_met ? "La meta ya se cumplió: se paga la tarifa “cumple”." : "Mientras no se cumpla, se paga la tarifa “no cumple”."}
        </p>
      )}

      {track.mode !== "target" && track.as_of && (
        <>
          <h3 className="mt-4 text-[17px] font-semibold">{rankingTitle(track)}</h3>
          <div className="mt-1 text-sm text-[#5C6760]">{rankingHint(track)}</div>
          <Ranking track={track} query={query} excludedLabel={excludedLabel} />
          {track.target !== null && !track.target_met && track.ranking.some((r) => r.in_prize_zone) && (
            <Note warn>La zona de premio solo se confirma si el equipo llega a la meta.</Note>
          )}
        </>
      )}
    </Card>
  );
}

export default function ContestView({ contest, query }: { contest: ContestProgress; query: string }) {
  return (
    <div>
      <Group>{contest.section_title || "Concurso"}</Group>
      <Card>
        <h3 className="text-[19px] font-semibold leading-tight">{contest.headline || contest.name}</h3>
        <div className="mt-1 text-sm text-[#5C6760]">
          {fdate(contest.starts_on)} – {fdate(contest.ends_on)}
          {contest.sponsor ? ` · ${contest.sponsor}` : ""}
          {contest.status === "upcoming" && " · aún no empieza"}
          {contest.status === "finished" && " · terminado, en validación"}
        </div>
        {contest.tagline && (
          <div className="mt-2.5 inline-block rounded-lg bg-[#FBEFD3] px-3 py-1.5 text-base font-semibold text-[#6B4300]">{contest.tagline}</div>
        )}
        {contest.rules.length > 0 && (
          <ul className="mt-2.5">
            {contest.rules.map((r, i) => (
              <li key={i} className="border-t border-[#DDD9CF] py-2 text-[15px]">
                <Rich text={r} />
              </li>
            ))}
          </ul>
        )}
        {contest.prize && (
          <div className="mt-2.5 text-[15px]">
            <b>Premio:</b> {contest.prize}
          </div>
        )}
        {contest.notes && <Note>{contest.notes}</Note>}
        {contest.warning && <Note warn>{contest.warning}</Note>}
      </Card>

      {contest.tracks.length > 0 && (
        <>
          <Group>{contest.tracks.some((t) => t.period === "monthly") ? "Cómo va el mes" : "Cómo va el concurso"}</Group>
          {!contest.has_filters ? (
            <Card>
              <p className="py-5 text-center text-[15px] text-[#5C6760]">Este concurso todavía no tiene productos configurados.</p>
            </Card>
          ) : (
            contest.tracks.map((t) => <TrackCard key={t.id} track={t} query={query} excludedLabel={contest.excluded_label} />)
          )}
          {contest.tracks
            .filter((t) => t.previous)
            .map((t) => (
              <Card key={`prev-${t.id}`}>
                <h3 className="text-[19px] font-semibold">{t.previous!.label} cerrado</h3>
                <div className="mt-1 text-sm text-[#5C6760]">
                  {t.previous!.target !== null ? `Meta ${fmt(t.target_metric, t.previous!.target)} · ` : ""}
                  vendidas {fmt(t.target_metric, t.previous!.total)}
                </div>
                {t.previous!.target !== null && (
                  <Note>{t.previous!.target_met ? "Se cumplió la meta: se pagó la tarifa “cumple”." : "No se cumplió la meta: se pagó la tarifa “no cumple”."}</Note>
                )}
              </Card>
            ))}
        </>
      )}

      {contest.push && (
        <>
          <Group>Push money{contest.sponsor ? ` · ${contest.sponsor}` : ""}</Group>
          <Card>
            <h3 className="text-[19px] font-semibold">{contest.push.title || "Pago por venta"}</h3>
            {contest.push.subtitle && <div className="mt-1 text-sm text-[#5C6760]">{contest.push.subtitle}</div>}
            <div className="mt-2">
              {contest.push.rates.map((r, i) => (
                <div key={i} className="flex justify-between gap-3 border-t border-[#DDD9CF] py-2 text-[15px]">
                  <span>{r.label}</span>
                  <span className="text-right font-semibold tabular-nums">{r.value}</span>
                </div>
              ))}
            </div>
            {contest.push.notes && <Note>{contest.push.notes}</Note>}
          </Card>
        </>
      )}
    </div>
  );
}
