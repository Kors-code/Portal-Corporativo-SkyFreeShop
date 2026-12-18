<?php

namespace App\Services\Concursos;

use App\Models\Concursos\Contest;
use App\Models\Concursos\ContestFilter;
use App\Models\Concursos\ContestTrack;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Calcula en vivo el avance de cada concurso sobre la tabla sales (conexion budget).
 *
 * - Las devoluciones se netean solas: se suman value_usd y quantity tal como vienen,
 *   igual que el resto de reportes de comisiones.
 * - Las ventas sin asesor (ventas mostrador) cuentan para la meta del equipo pero no
 *   entran al ranking.
 * - El "corte" es la fecha de venta mas reciente cargada en el portal.
 */
class ContestProgressService
{
    /** Tiendas que nunca cuentan en los concursos (zona franca). */
    private const EXCLUDED_PDVS = ['COLZ1'];

    private const CACHE_SECONDS = 300;

    public function cutoffDate(): ?string
    {
        $max = DB::connection('budget')->table('sales')->max('sale_date');

        return $max ? substr((string) $max, 0, 10) : null;
    }

    /**
     * @return array<string, mixed>
     */
    public function build(Contest $contest, ?int $viewerSellerId = null, bool $fresh = false): array
    {
        $contest->loadMissing(['tracks', 'filters', 'pushRates']);
        $cutoff = $this->cutoffDate();

        $key = sprintf('contests:progress:%d:%s:%s', $contest->id, optional($contest->updated_at)->timestamp ?? 0, $cutoff ?? 'none');
        $compute = fn () => $this->compute($contest, $cutoff);
        $data = $fresh ? $compute() : Cache::remember($key, self::CACHE_SECONDS, $compute);

        // La marca "tu" depende de quien consulta, por eso va fuera de la cache.
        if ($viewerSellerId) {
            foreach ($data['tracks'] as &$track) {
                foreach ($track['ranking'] as &$row) {
                    $row['is_me'] = $row['seller_id'] === $viewerSellerId;
                }
            }
            unset($track, $row);
        }

        return $data;
    }

    /**
     * Productos del catalogo que cumplen los filtros del concurso.
     *
     * @param  Collection<int, ContestFilter>|array<int, array<string, mixed>>  $filters
     * @return array{count: int, items: array<int, array<string, mixed>>}
     */
    public function matchingProducts($filters, int $limit = 60): array
    {
        $filters = collect($filters)->map(fn ($f) => is_array($f) ? (object) $f : $f)
            ->filter(fn ($f) => trim((string) ($f->value ?? '')) !== '')->values();
        if ($filters->isEmpty()) {
            return ['count' => 0, 'items' => []];
        }

        $query = DB::connection('budget')->table('products as p')
            ->where(fn (Builder $w) => $this->applyFilters($w, $filters));

        $count = (clone $query)->count();
        $items = $query->orderBy('p.brand')->orderBy('p.description')->limit($limit)
            ->get(['p.product_code', 'p.description', 'p.brand', 'p.provider_name'])
            ->map(fn ($p) => (array) $p)->all();

        return ['count' => $count, 'items' => $items];
    }

    /**
     * @return array<string, mixed>
     */
    private function compute(Contest $contest, ?string $cutoff): array
    {
        $start = $contest->starts_on->toDateString();
        $end = $contest->ends_on->toDateString();
        $today = CarbonImmutable::now('America/Bogota')->toDateString();

        $status = $today < $start ? 'upcoming' : ($today > $end ? 'finished' : 'active');
        $excluded = collect($contest->excluded_seller_ids ?? [])->map(fn ($id) => (int) $id)->all();

        $tracks = $contest->tracks->map(
            fn (ContestTrack $track) => $this->trackProgress($contest, $track, $cutoff, $excluded)
        )->values()->all();

        return [
            'id' => $contest->id,
            'name' => $contest->name,
            'sponsor' => $contest->sponsor,
            'section_title' => $contest->section_title,
            'headline' => $contest->headline,
            'tagline' => $contest->tagline,
            'rules' => $this->lines($contest->rules),
            'prize' => $contest->prize,
            'notes' => $contest->notes,
            'warning' => $contest->warning,
            'starts_on' => $start,
            'ends_on' => $end,
            'status' => $status,
            'days_left' => $status === 'finished' ? 0 : max(0, $this->days(max($today, $start), $end) + 1),
            'days_to_start' => $status === 'upcoming' ? $this->days($today, $start) : 0,
            'cutoff' => $cutoff,
            'excluded_label' => $contest->excluded_label ?: 'Aparte',
            'has_filters' => $contest->filters->isNotEmpty(),
            'push' => $contest->pushRates->isEmpty() && ! $contest->push_title ? null : [
                'title' => $contest->push_title,
                'subtitle' => $contest->push_subtitle,
                'notes' => $contest->push_notes,
                'rates' => $contest->pushRates->map(fn ($r) => ['label' => $r->label, 'value' => $r->value])->values()->all(),
            ],
            'tracks' => $tracks,
        ];
    }

    /**
     * @param  array<int, int>  $excluded
     * @return array<string, mixed>
     */
    private function trackProgress(Contest $contest, ContestTrack $track, ?string $cutoff, array $excluded): array
    {
        $contestStart = $contest->starts_on->toDateString();
        $contestEnd = $contest->ends_on->toDateString();
        $metric = in_array($track->metric, ContestTrack::METRICS, true) ? $track->metric : 'usd';
        $targetMetric = in_array($track->target_metric, ContestTrack::METRICS, true) ? $track->target_metric : $metric;

        [$from, $to, $target, $periodLabel] = $this->period($track, $contestStart, $contestEnd, $cutoff);

        $asOf = $cutoff && $cutoff >= $from ? min($cutoff, $to) : null;

        $base = [
            'id' => $track->id,
            'name' => $track->name,
            'metric' => $metric,
            'target_metric' => $targetMetric,
            'mode' => $track->mode,
            'pdvs' => $track->pdvs ?: [],
            'winner_count' => $track->winner_count,
            'advisor_target' => $track->advisor_target,
            'period' => $track->period,
            'period_label' => $periodLabel,
            'from' => $from,
            'to' => $to,
            'as_of' => $asOf,
            'target' => $target,
        ];

        if (! $asOf || $contest->filters->isEmpty()) {
            return $base + [
                'total' => 0.0, 'target_met' => false, 'pace' => null,
                'ranking' => [], 'breakdown' => [], 'previous' => null,
            ];
        }

        $total = $this->sum($this->salesQuery($contest->filters, $track, $from, $asOf), $targetMetric);
        $targetMet = $target !== null && $total >= $target;

        return $base + [
            'total' => $total,
            'target_met' => $targetMet,
            'pace' => $target !== null ? $this->pace($total, $target, $from, $to, $asOf) : null,
            'ranking' => $track->mode === 'target' ? [] : $this->ranking($contest, $track, $from, $asOf, $metric, $excluded),
            'breakdown' => $track->show_breakdown ? $this->breakdown($contest, $track, $from, $asOf, $targetMetric) : [],
            'previous' => $track->period === 'monthly' ? $this->previousMonth($contest, $track, $from, $contestStart, $targetMetric) : null,
        ];
    }

    /**
     * @return array{0: string, 1: string, 2: ?float, 3: ?string}
     */
    private function period(ContestTrack $track, string $contestStart, string $contestEnd, ?string $cutoff): array
    {
        if ($track->period !== 'monthly') {
            return [$contestStart, $contestEnd, $track->store_target, null];
        }

        $ref = $cutoff ?: $contestStart;
        $ref = max($contestStart, min($ref, $contestEnd));
        $month = CarbonImmutable::parse($ref);

        return $this->monthWindow($track, $month, $contestStart, $contestEnd);
    }

    /**
     * @return array{0: string, 1: string, 2: ?float, 3: string}
     */
    private function monthWindow(ContestTrack $track, CarbonImmutable $month, string $contestStart, string $contestEnd): array
    {
        $from = max($contestStart, $month->startOfMonth()->toDateString());
        $to = min($contestEnd, $month->endOfMonth()->toDateString());
        $targets = $track->monthly_targets ?? [];
        $key = $month->format('Y-m');
        $target = isset($targets[$key]) && $targets[$key] !== '' ? (float) $targets[$key] : $track->store_target;

        return [$from, $to, $target, $this->monthName($month)];
    }

    private function previousMonth(Contest $contest, ContestTrack $track, string $currentFrom, string $contestStart, string $metric): ?array
    {
        $prev = CarbonImmutable::parse($currentFrom)->subMonthNoOverflow()->startOfMonth();
        if ($prev->endOfMonth()->toDateString() < $contestStart) {
            return null;
        }
        [$from, $to, $target, $label] = $this->monthWindow($track, $prev, $contestStart, $contest->ends_on->toDateString());
        $total = $this->sum($this->salesQuery($contest->filters, $track, $from, $to), $metric);

        return [
            'label' => $label,
            'total' => $total,
            'target' => $target,
            'target_met' => $target !== null && $total >= $target,
        ];
    }

    /**
     * @return array<string, float|int|bool>
     */
    private function pace(float $total, float $target, string $from, string $to, string $asOf): array
    {
        $missing = max(0, $target - $total);
        $daysLeft = max(0, $this->days($asOf, $to));
        $elapsed = $this->days($from, $asOf) + 1;

        return [
            'missing' => round($missing, 2),
            'days_left' => $daysLeft,
            'needed_per_day' => round($daysLeft ? $missing / $daysLeft : $missing, 2),
            'current_per_day' => round($elapsed > 0 ? $total / $elapsed : $total, 2),
            'met' => $missing <= 0,
        ];
    }

    /**
     * @param  array<int, int>  $excluded
     * @return array<int, array<string, mixed>>
     */
    private function ranking(Contest $contest, ContestTrack $track, string $from, string $asOf, string $metric, array $excluded): array
    {
        $rows = $this->salesQuery($contest->filters, $track, $from, $asOf)
            ->leftJoin('users as u', 'u.id', '=', 's.seller_id')
            ->whereNotNull('s.seller_id')
            ->groupBy('s.seller_id', 'u.name')
            ->selectRaw('s.seller_id, u.name as seller_name, SUM(COALESCE(s.value_usd, 0)) as usd, SUM(COALESCE(s.quantity, 0)) as units')
            ->get();

        $reachedAt = [];
        if ($track->mode === 'race' && $track->advisor_target) {
            $reachedAt = $this->reachedDates($contest, $track, $from, $asOf, $metric, (float) $track->advisor_target);
        }

        $list = $rows->map(function ($r) use ($metric, $excluded, $reachedAt) {
            $id = (int) $r->seller_id;
            $usd = round((float) $r->usd, 2);
            $units = round((float) $r->units, 2);

            return [
                'seller_id' => $id,
                'name' => $this->displayName($r->seller_name, $id),
                'raw_name' => (string) $r->seller_name,
                'usd' => $usd,
                'units' => $units,
                'value' => $metric === 'units' ? $units : $usd,
                'excluded' => in_array($id, $excluded, true),
                'reached_at' => $reachedAt[$id] ?? null,
            ];
        })
            ->filter(fn ($r) => abs($r['value']) > 0.0001)
            // Degustadores, B.A. y ventas mostrador quedan fuera del ranking (si suman a la meta de la tienda).
            ->reject(fn ($r) => $r['excluded'] || $this->isCounterSeller($r['raw_name']))
            ->map(function ($r) { unset($r['raw_name']); return $r; })
            ->sortByDesc('value')->values();

        // Ganadores de la carrera: orden de llegada a la meta individual.
        $raceWinners = [];
        if ($track->mode === 'race') {
            $raceWinners = $list->filter(fn ($r) => ! $r['excluded'] && $r['reached_at'])
                ->sortBy([['reached_at', 'asc'], ['value', 'desc']])
                ->take($track->winner_count ?: PHP_INT_MAX)
                ->pluck('seller_id')->all();
        }

        $position = 0;

        return $list->map(function ($r) use (&$position, $track, $raceWinners) {
            $r['position'] = $r['excluded'] ? null : ++$position;
            $r['in_prize_zone'] = match ($track->mode) {
                'race' => in_array($r['seller_id'], $raceWinners, true),
                'top' => $r['position'] !== null && $r['position'] <= max(1, (int) ($track->winner_count ?: 1)),
                default => false,
            };
            $r['missing'] = $track->mode === 'race' && $track->advisor_target && ! $r['excluded']
                ? round(max(0, $track->advisor_target - $r['value']), 2) : null;
            $r['is_me'] = false;

            return $r;
        })->all();
    }

    /**
     * Fecha en que cada asesor alcanzo la meta individual (acumulado diario).
     *
     * @return array<int, string>
     */
    private function reachedDates(Contest $contest, ContestTrack $track, string $from, string $asOf, string $metric, float $goal): array
    {
        $column = $metric === 'units' ? 's.quantity' : 's.value_usd';
        $daily = $this->salesQuery($contest->filters, $track, $from, $asOf)
            ->whereNotNull('s.seller_id')
            ->groupBy('s.seller_id', DB::raw('DATE(s.sale_date)'))
            ->orderBy(DB::raw('DATE(s.sale_date)'))
            ->selectRaw("s.seller_id, DATE(s.sale_date) as day, SUM(COALESCE({$column}, 0)) as amount")
            ->get();

        $running = [];
        $reached = [];
        foreach ($daily as $row) {
            $id = (int) $row->seller_id;
            $running[$id] = ($running[$id] ?? 0) + (float) $row->amount;
            if (! isset($reached[$id]) && $running[$id] >= $goal) {
                $reached[$id] = substr((string) $row->day, 0, 10);
            }
        }

        return $reached;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function breakdown(Contest $contest, ContestTrack $track, string $from, string $asOf, string $metric): array
    {
        return $contest->filters->map(function (ContestFilter $filter) use ($track, $from, $asOf, $metric) {
            return [
                'label' => $filter->label ?: $filter->value,
                'value' => $this->sum($this->salesQuery(collect([$filter]), $track, $from, $asOf), $metric),
                'target' => $filter->target,
            ];
        })->values()->all();
    }

    private function salesQuery(Collection $filters, ContestTrack $track, string $from, string $to): Builder
    {
        $query = DB::connection('budget')->table('sales as s')
            ->join('products as p', 'p.id', '=', 's.product_id')
            ->where('s.sale_date', '>=', $from)
            ->where('s.sale_date', '<=', $to.' 23:59:59')
            // Solo ventas activas y nunca zona franca (COLZ1).
            ->whereRaw("UPPER(TRIM(COALESCE(s.status, ''))) = 'ACTIVO'")
            ->where(fn (Builder $w) => $w->whereNull('s.pdv')->orWhereNotIn('s.pdv', self::EXCLUDED_PDVS))
            ->where(fn (Builder $w) => $this->applyFilters($w, $filters));

        $pdvs = array_values(array_filter(array_map('trim', $track->pdvs ?? [])));
        if ($pdvs) {
            $query->whereIn('s.pdv', $pdvs);
        }

        return $query;
    }

    private function applyFilters(Builder $where, Collection $filters): void
    {
        foreach ($filters as $filter) {
            $value = trim((string) $filter->value);
            if ($value === '') {
                continue;
            }
            $like = '%'.mb_strtoupper($value).'%';
            match ($filter->type) {
                'product_code' => $where->orWhere('p.product_code', $value),
                'brand' => $where->orWhereRaw('UPPER(p.brand) LIKE ?', [$like]),
                'provider' => $where->orWhereRaw('UPPER(p.provider_name) LIKE ?', [$like]),
                default => null,
            };
        }
    }

    private function sum(Builder $query, string $metric): float
    {
        $column = $metric === 'units' ? 's.quantity' : 's.value_usd';

        return round((float) $query->sum(DB::raw("COALESCE({$column}, 0)")), 2);
    }

    private function days(string $a, string $b): int
    {
        return (int) CarbonImmutable::parse($a)->diffInDays(CarbonImmutable::parse($b), false);
    }

    private function monthName(CarbonImmutable $date): string
    {
        $names = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];

        return $names[$date->month - 1].' '.$date->year;
    }

    private function isCounterSeller(string $name): bool
    {
        return str_contains(mb_strtoupper($name), 'MOSTRADOR');
    }

    /**
     * Primer nombre y primer apellido: "JOSE ALEJANDRO RIVILLAS GOMEZ" -> "Jose Rivillas".
     */
    private function displayName(?string $name, int $id): string
    {
        $parts = preg_split('/\s+/u', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if (! $parts) {
            return 'Asesor #'.$id;
        }

        $short = match (true) {
            count($parts) >= 4 => [$parts[0], $parts[count($parts) - 2]],
            count($parts) >= 2 => [$parts[0], $parts[1]],
            default => [$parts[0]],
        };

        return mb_convert_case(mb_strtolower(implode(' ', $short)), MB_CASE_TITLE, 'UTF-8');
    }

    /**
     * @return array<int, string>
     */
    private function lines(?string $text): array
    {
        return collect(preg_split('/\r\n|\r|\n/', (string) $text))
            ->map(fn ($l) => trim($l))->filter()->values()->all();
    }
}
