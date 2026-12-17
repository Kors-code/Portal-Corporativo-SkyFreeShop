<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Concursos\Contest;
use App\Models\Concursos\ContestFilter;
use App\Models\Concursos\ContestTrack;
use App\Services\Concursos\ContestProgressService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ContestController extends Controller
{
    public function __construct(private readonly ContestProgressService $progress)
    {
    }

    /**
     * Concursos visibles para asesores: activos y que no terminaron hace mas de 45 dias.
     */
    public function index(Request $request): JsonResponse
    {
        $since = CarbonImmutable::now('America/Bogota')->subDays(45)->toDateString();
        $viewer = $this->viewerSellerId($request);

        $contests = Contest::query()
            ->where('is_active', true)
            ->where('ends_on', '>=', $since)
            ->orderBy('sort_order')->orderBy('ends_on')
            ->get()
            ->map(fn (Contest $c) => $this->progress->build($c, $viewer))
            ->values();

        return response()->json([
            'data' => $contests,
            'cutoff' => $this->progress->cutoffDate(),
            'me_seller_id' => $viewer,
        ]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $contest = Contest::query()->findOrFail($id);
        abort_unless($contest->is_active || $request->user()?->hasPermission('contests.manage'), 404);

        return response()->json(['data' => $this->progress->build($contest, $this->viewerSellerId($request))]);
    }

    // ---------- Administracion ----------

    public function adminIndex(): JsonResponse
    {
        $contests = Contest::query()->with(['tracks', 'filters', 'pushRates'])
            ->orderByDesc('is_active')->orderBy('sort_order')->orderByDesc('ends_on')->get();

        return response()->json(['data' => $contests]);
    }

    public function options(): JsonResponse
    {
        $pdvs = DB::connection('budget')->table('sales')->whereNotNull('pdv')
            ->distinct()->orderBy('pdv')->pluck('pdv')->values();

        $sellers = DB::connection('budget')->table('users')
            ->whereNotNull('codigo_vendedor')->orderBy('name')
            ->get(['id', 'name', 'codigo_vendedor'])
            ->map(fn ($u) => ['id' => (int) $u->id, 'name' => $u->name, 'code' => $u->codigo_vendedor]);

        return response()->json([
            'pdvs' => $pdvs,
            'pdv_labels' => ['COLS1' => 'Departures', 'COLS2' => 'Arrivals'],
            'sellers' => $sellers,
            'metrics' => ContestTrack::METRICS,
            'modes' => ContestTrack::MODES,
            'periods' => ContestTrack::PERIODS,
            'filter_types' => ContestFilter::TYPES,
        ]);
    }

    public function previewProducts(Request $request): JsonResponse
    {
        $data = $request->validate([
            'filters' => ['array', 'max:100'],
            'filters.*.type' => ['required', Rule::in(ContestFilter::TYPES)],
            'filters.*.value' => ['nullable', 'string', 'max:160'],
        ]);

        return response()->json($this->progress->matchingProducts($data['filters'] ?? []));
    }

    public function preview(int $id): JsonResponse
    {
        $contest = Contest::query()->findOrFail($id);

        return response()->json(['data' => $this->progress->build($contest, null, true)]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        $contest = DB::connection('budget')->transaction(function () use ($data, $request) {
            $contest = Contest::query()->create($this->contestAttributes($data) + [
                'created_by' => $request->user()?->id,
                'updated_by' => $request->user()?->id,
            ]);
            $this->syncChildren($contest, $data);

            return $contest;
        });

        return response()->json(['data' => $contest->fresh(['tracks', 'filters', 'pushRates'])], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $contest = Contest::query()->findOrFail($id);
        $data = $this->validated($request);

        DB::connection('budget')->transaction(function () use ($contest, $data, $request) {
            $contest->fill($this->contestAttributes($data) + ['updated_by' => $request->user()?->id]);
            // Cambiar pistas o filtros tambien invalida la cache del avance.
            $contest->updated_at = now();
            $contest->save();
            $this->syncChildren($contest, $data);
        });

        return response()->json(['data' => $contest->fresh(['tracks', 'filters', 'pushRates'])]);
    }

    public function setStatus(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['is_active' => ['required', 'boolean']]);
        $contest = Contest::query()->findOrFail($id);
        $contest->forceFill(['is_active' => $data['is_active'], 'updated_by' => $request->user()?->id])->save();

        return response()->json(['data' => $contest]);
    }

    public function destroy(int $id): JsonResponse
    {
        Contest::query()->findOrFail($id)->delete();

        return response()->json(['ok' => true]);
    }

    // ---------- Helpers ----------

    private function viewerSellerId(Request $request): ?int
    {
        $code = trim((string) ($request->user()?->seller_code ?? ''));
        if ($code === '') {
            return null;
        }
        $id = DB::connection('budget')->table('users')->where('codigo_vendedor', $code)->value('id');

        return $id ? (int) $id : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'sponsor' => ['nullable', 'string', 'max:160'],
            'section_title' => ['nullable', 'string', 'max:120'],
            'headline' => ['nullable', 'string', 'max:160'],
            'tagline' => ['nullable', 'string', 'max:160'],
            'rules' => ['nullable', 'string', 'max:5000'],
            'prize' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:3000'],
            'warning' => ['nullable', 'string', 'max:2000'],
            'push_title' => ['nullable', 'string', 'max:160'],
            'push_subtitle' => ['nullable', 'string', 'max:255'],
            'push_notes' => ['nullable', 'string', 'max:2000'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'is_active' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'excluded_seller_ids' => ['nullable', 'array', 'max:200'],
            'excluded_seller_ids.*' => ['integer', 'min:1'],
            'excluded_label' => ['nullable', 'string', 'max:60'],

            'tracks' => ['required', 'array', 'min:1', 'max:10'],
            'tracks.*.name' => ['required', 'string', 'max:120'],
            'tracks.*.pdvs' => ['nullable', 'array', 'max:20'],
            'tracks.*.pdvs.*' => ['string', 'max:40'],
            'tracks.*.metric' => ['required', Rule::in(ContestTrack::METRICS)],
            'tracks.*.target_metric' => ['nullable', Rule::in(ContestTrack::METRICS)],
            'tracks.*.mode' => ['required', Rule::in(ContestTrack::MODES)],
            'tracks.*.winner_count' => ['nullable', 'integer', 'min:1', 'max:100'],
            'tracks.*.advisor_target' => ['nullable', 'numeric', 'min:0', 'required_if:tracks.*.mode,race'],
            'tracks.*.store_target' => ['nullable', 'numeric', 'min:0'],
            'tracks.*.period' => ['required', Rule::in(ContestTrack::PERIODS)],
            'tracks.*.monthly_targets' => ['nullable', 'array'],
            'tracks.*.monthly_targets.*' => ['nullable', 'numeric', 'min:0'],
            'tracks.*.show_breakdown' => ['boolean'],

            'filters' => ['required', 'array', 'min:1', 'max:100'],
            'filters.*.type' => ['required', Rule::in(ContestFilter::TYPES)],
            'filters.*.value' => ['required', 'string', 'max:160'],
            'filters.*.label' => ['nullable', 'string', 'max:160'],
            'filters.*.target' => ['nullable', 'numeric', 'min:0'],

            'push_rates' => ['nullable', 'array', 'max:50'],
            'push_rates.*.label' => ['required', 'string', 'max:255'],
            'push_rates.*.value' => ['required', 'string', 'max:120'],
        ], [
            'filters.required' => 'Agrega al menos un producto, marca o proveedor que cuente para el concurso.',
            'tracks.required' => 'Agrega al menos una forma de medir el concurso.',
            'tracks.*.advisor_target.required_if' => 'La carrera necesita la meta individual del asesor.',
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function contestAttributes(array $data): array
    {
        $attrs = collect($data)->only([
            'name', 'sponsor', 'section_title', 'headline', 'tagline', 'rules', 'prize', 'notes', 'warning',
            'push_title', 'push_subtitle', 'push_notes', 'starts_on', 'ends_on', 'excluded_label',
        ])->all();
        $attrs['is_active'] = (bool) ($data['is_active'] ?? true);
        $attrs['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $attrs['excluded_seller_ids'] = array_values(array_unique(array_map('intval', $data['excluded_seller_ids'] ?? [])));

        return $attrs;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function syncChildren(Contest $contest, array $data): void
    {
        $contest->tracks()->delete();
        foreach (array_values($data['tracks']) as $i => $t) {
            $monthly = collect($t['monthly_targets'] ?? [])
                ->filter(fn ($v, $k) => preg_match('/^\d{4}-\d{2}$/', (string) $k) && $v !== null && $v !== '')
                ->map(fn ($v) => (float) $v)->all();

            $contest->tracks()->create([
                'name' => $t['name'],
                'pdvs' => array_values(array_filter($t['pdvs'] ?? [])) ?: null,
                'metric' => $t['metric'],
                'target_metric' => $t['target_metric'] ?? $t['metric'],
                'mode' => $t['mode'],
                'winner_count' => $t['mode'] === 'target' ? null : ($t['winner_count'] ?? null),
                'advisor_target' => $t['mode'] === 'race' ? ($t['advisor_target'] ?? null) : null,
                'store_target' => $t['store_target'] ?? null,
                'period' => $t['period'],
                'monthly_targets' => $t['period'] === 'monthly' && $monthly ? $monthly : null,
                'show_breakdown' => (bool) ($t['show_breakdown'] ?? false),
                'sort_order' => $i,
            ]);
        }

        $contest->filters()->delete();
        foreach (array_values($data['filters']) as $i => $f) {
            $contest->filters()->create([
                'type' => $f['type'],
                'value' => trim($f['value']),
                'label' => $f['label'] ?? null,
                'target' => $f['target'] ?? null,
                'sort_order' => $i,
            ]);
        }

        $contest->pushRates()->delete();
        foreach (array_values($data['push_rates'] ?? []) as $i => $r) {
            $contest->pushRates()->create(['label' => $r['label'], 'value' => $r['value'], 'sort_order' => $i]);
        }
    }
}
