<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Comisiones\Budget;
use App\Models\Comisiones\Sale;
use App\Models\Comisiones\User;
use App\Models\Comisiones\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
// Use Para Excel
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\CommissionReportExport;
use App\Exports\CommissionSellerDetailExport;
use App\Imports\AssignTurnsByMonthImport;

class CommissionMonthlyTargetBaselineController extends Controller
{
    // fallback total turns
    protected int $TOTAL_TURNS = 315;

    // fragancias handling
    const FRAG_KEY = 'fragancias';
    const FRAG_CODES = [10, 11, 12];
    const PRODUCT_CATEGORY_OVERRIDES = [
        '195583' => '19',
    ];
    const HIDDEN_CLASSIFICATION_CODES = ['98', 'sin_categoria'];
    const REPORT_CLASSIFICATION_CODES = [
        '13',
        '14',
        '15',
        '16',
        '17',
        '18',
        '19',
        '21',
        '22',
        self::FRAG_KEY,
    ];
    protected int $MIN_PCT_TO_QUALIFY = 80;

    // -------------------------
    // Helpers / Normalization
    // -------------------------
    private function authenticatedBudgetUserId(Request $request): ?int
    {
        $user = $request->user();

        if (!$user || empty($user->seller_code)) {
            return null;
        }

        $budgetUserId = DB::connection('budget')
            ->table('users')
            ->where('codigo_vendedor', $user->seller_code)
            ->value('id');

        return $budgetUserId ? (int) $budgetUserId : null;
    }

    private function canViewSellerDetail(Request $request, int $targetUserId): bool
    {
        $user = $request->user();

        if (!$user) {
            return false;
        }

        if ($this->authenticatedBudgetUserId($request) === $targetUserId) {
            return true;
        }

        $role = strtolower((string) ($user->role ?? ''));
        if (in_array($role, ['super_admin', 'admin', 'adminpresupuesto'], true)) {
            return true;
        }

        return $user->hasPermission('budget.commissions.view')
            || $user->hasPermission('budget.commissions.manage');
    }

    private function applySellerRoleForSaleDate($query, string $userColumn, string $saleDateColumn)
    {
        return $query
            ->whereExists(function ($q) use ($userColumn, $saleDateColumn) {
                $q->selectRaw('1')
                    ->from('user_roles as ur')
                    ->join('roles as r', 'r.id', '=', 'ur.role_id')
                    ->whereColumn('ur.user_id', $userColumn)
                    ->whereRaw('LOWER(r.name) = ?', ['vendedor'])
                    ->whereColumn('ur.start_date', '<=', $saleDateColumn)
                    ->where(function ($dateQ) use ($saleDateColumn) {
                        $dateQ->whereNull('ur.end_date')
                            ->orWhereColumn('ur.end_date', '>=', $saleDateColumn);
                    });
            })
            ->whereNotExists(function ($q) use ($userColumn, $saleDateColumn) {
                $q->selectRaw('1')
                    ->from('user_roles as ur')
                    ->join('roles as r', 'r.id', '=', 'ur.role_id')
                    ->whereColumn('ur.user_id', $userColumn)
                    ->whereRaw('LOWER(r.name) = ?', ['cajero'])
                    ->whereColumn('ur.start_date', '<=', $saleDateColumn)
                    ->where(function ($dateQ) use ($saleDateColumn) {
                        $dateQ->whereNull('ur.end_date')
                            ->orWhereColumn('ur.end_date', '>=', $saleDateColumn);
                    });
            });
    }

    private function ensureBudgetOpen(Budget $budget)
    {
        if ($budget->is_closed === 1) {
            abort(423, 'El presupuesto está cerrado.');
        }
    }

    private function normalizeClassification($raw): string
    {
        $raw = (string) ($raw ?? '');
        $raw = trim($raw);
        if ($raw === '') return 'sin_categoria';

        $normalized = iconv('UTF-8', 'ASCII//TRANSLIT', $raw);
        if ($normalized === false) {
            $normalized = $raw;
        }
        $normalized = mb_strtolower(trim($normalized));

        if (preg_match('/\b(\d{1,5})\b/', $normalized, $m)) {
            $num = (int) $m[1];
            if (in_array($num, self::FRAG_CODES, true)) {
                return self::FRAG_KEY;
            }

            return (string) $num;
        }

        $clean = preg_replace('/\s+/', ' ', $normalized);
        $acceptedFragNames = [
            'fragancias',
            'fragancia',
            'fragancias perfumeria',
            'perfumeria',
            'perfumeria fragancias',
            'fragancias/perfumeria',
            'fragancias y perfumeria',
        ];

        if (in_array($clean, $acceptedFragNames, true)) {
            return self::FRAG_KEY;
        }

        $clean = preg_replace('/[^a-z0-9\-_ ]+/', '', $clean);
        $clean = preg_replace('/\s+/', ' ', $clean);

        return trim($clean);
    }

    private function resolveSaleCategoryCode($sale): string
    {
        foreach (['product_code', 'upc', 'sku_mia', 'upc2', 'upc3'] as $field) {
            $value = trim((string) ($sale->{$field} ?? ''));
            if ($value !== '' && isset(self::PRODUCT_CATEGORY_OVERRIDES[$value])) {
                return self::PRODUCT_CATEGORY_OVERRIDES[$value];
            }
        }

        return (string) ($sale->category_code ?? '');
    }

    private function isHiddenClassification(string $code): bool
    {
        return in_array($this->normalizeClassification($code), self::HIDDEN_CLASSIFICATION_CODES, true);
    }

    private function isReportClassification(string $code): bool
    {
        return in_array($this->normalizeClassification($code), self::REPORT_CLASSIFICATION_CODES, true);
    }

    private function categoryName(string $code): string
    {
        return match ($code) {
            '19' => 'Gifts',
            '15' => 'Joyeria',
            '16' => 'Gafas',
            '22' => 'Chocolates',
            '18' => 'Licores',
            self::FRAG_KEY => 'Fragancias',
            '13' => 'Skin care',
            '17' => 'Tabaco',
            '14' => 'Relojes',
            '21' => 'Electrónicos',
            default => ucwords(str_replace('_', ' ', $code)),
        };
    }

    private function categoryOrder(string $code): int
    {
        return match ($code) {
            '13' => 1,
            '14' => 2,
            '15' => 3,
            '16' => 4,
            '18' => 5,
            self::FRAG_KEY => 6,
            '19' => 7,
            '17' => 8,
            '22' => 9,
            '21' => 10,
            default => 999,
        };
    }

    /**
     * Devuelve la suma consistente de target_amount para un conjunto de budgets.
     * Usa target_amount si existe; si no, usa amount.
     */
    private function aggregateTargetAmount($budgets): float
    {
        $sum = 0.0;
        foreach ($budgets as $b) {
            $sum += (float)($b->target_amount ?? $b->amount ?? 0);
        }
        return $sum;
    }

    private function adjustedSellerTargetAmount($budgets, array $budgetIds): float
    {
        $targetAmount = $this->aggregateTargetAmount($budgets);

        if (empty($budgetIds) || !Schema::connection('budget')->hasColumn('category_commissions', 'participation_value')) {
            return $targetAmount;
        }

        $discountAmount = (float) DB::connection('budget')
            ->table('category_commissions as cc')
            ->join('categories as c', 'c.id', '=', 'cc.category_id')
            ->whereIn('cc.budget_id', $budgetIds)
            ->where('cc.role_id', 1)
            ->where('c.classification_code', '25')
            ->sum('cc.participation_value');

        return max(0.0, $targetAmount - $discountAmount);
    }

    private function resolveReportDateRange(Request $request, $budgets): array
    {
        $budgetStart = Carbon::parse($budgets->min('start_date'))->toDateString();
        $budgetEnd = Carbon::parse($budgets->max('end_date'))->toDateString();

        $dateFromInput = $request->query('date_from', $request->query('fecha_inicio'));
        $dateToInput = $request->query('date_to', $request->query('fecha_fin'));

        $startDate = $budgetStart;
        $endDate = $budgetEnd;

        try {
            if (!empty($dateFromInput)) {
                $startDate = Carbon::parse($dateFromInput)->toDateString();
            }

            if (!empty($dateToInput)) {
                $endDate = Carbon::parse($dateToInput)->toDateString();
            }
        } catch (\Throwable $e) {
            abort(422, 'El filtro de fechas no es valido.');
        }

        if ($startDate < $budgetStart) {
            $startDate = $budgetStart;
        }

        if ($endDate > $budgetEnd) {
            $endDate = $budgetEnd;
        }

        if ($endDate < $startDate) {
            abort(422, 'La fecha final debe ser mayor o igual a la fecha inicial.');
        }

        return [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'budget_start_date' => $budgetStart,
            'budget_end_date' => $budgetEnd,
            'has_date_filter' => !empty($dateFromInput) || !empty($dateToInput),
        ];
    }

    /**
     * Construye map [normalized_key => participation_pct] a partir de category_commissions
     *
     * - Suma participation_pct por classification_code sobre todos los budgets seleccionados.
     * - Normaliza las participaciones para que sumen 100% (si hay datos).
     * - Si no hay datos retorna mapa vacío.
     */
private function buildParticipationMap(array $budgetIds, ?int $roleId = null): array
{
    $participationColumn = collect([
        'particiaption_pct_sellers',
        'particiaption_value_budget_Asesors',
        'participation_pct',
    ])->first(fn ($column) => Schema::connection('budget')->hasColumn('category_commissions', $column));

    if (!$participationColumn) {
        return [];
    }

    $q = DB::connection('budget')
        ->table('category_commissions as cc')
        ->join('categories as c', 'c.id', '=', 'cc.category_id')
        ->whereIn('cc.budget_id', $budgetIds);

    if (!empty($roleId)) {
        $q->where('cc.role_id', $roleId);
    } else {
        // FORZAR rol vendedor
        $q->where('cc.role_id', 1); 
    }

    $rows = $q->select(
        'c.classification_code',
        DB::raw("SUM(cc.`{$participationColumn}`) as participation")
    )
    ->groupBy('c.classification_code')
    ->get();

    $map = [];

    foreach ($rows as $r) {
        $key = $this->normalizeClassification($r->classification_code);
        $map[$key] = ($map[$key] ?? 0) + (float)$r->participation;
    }

    return $map;
}

private function buildCommissionTierMap(array $budgetIds, ?int $roleId = null): array
{
    $q = DB::connection('budget')
        ->table('category_commissions as cc')
        ->join('categories as c', 'c.id', '=', 'cc.category_id')
        ->whereIn('cc.budget_id', $budgetIds);

    if (!empty($roleId)) {
        $q->where('cc.role_id', $roleId);
    } else {
        $q->where('cc.role_id', 1);
    }

    $rows = $q->select(
        'c.classification_code',
        'cc.commission_percentage',
        'cc.commission_percentage100',
        'cc.commission_percentage120'
    )->get();

    $map = [];

    foreach ($rows as $r) {
        $key = $this->normalizeClassification($r->classification_code);
        $current = $map[$key] ?? ['base' => 0.0, 'pct100' => 0.0, 'pct120' => 0.0];

        $map[$key] = [
            'base' => max($current['base'], (float) ($r->commission_percentage ?? 0)),
            'pct100' => max($current['pct100'], (float) ($r->commission_percentage100 ?? 0)),
            'pct120' => max($current['pct120'], (float) ($r->commission_percentage120 ?? 0)),
        ];
    }

    return $map;
}

    /**
     * Build category totals aggregated from budget_user_category_totals
     * Returns map normalized_key => [sales_usd, sales_cop, commission_cop, classification_raws...]
     */
    private function buildCategoryTotals(array $budgetIds): array
    {
        $rows = DB::connection('budget')
            ->table('budget_user_category_totals')
            ->selectRaw("category_group as classification, SUM(sales_usd) as sales_usd, SUM(sales_cop) as sales_cop, SUM(commission_cop) as commission_cop")
            ->whereIn('budget_id', $budgetIds)
            ->groupBy('category_group')
            ->get();

        $out = [];
        foreach ($rows as $r) {
            $norm = $this->normalizeClassification($r->classification);
            if (!isset($out[$norm])) {
                $out[$norm] = [
                    'classification_raws' => [],
                    'sales_usd' => 0.0,
                    'sales_cop' => 0.0,
                    'commission_cop' => 0.0,
                ];
            }
            $out[$norm]['classification_raws'][] = (string)$r->classification;
            $out[$norm]['sales_usd'] += (float)$r->sales_usd;
            $out[$norm]['sales_cop'] += (float)$r->sales_cop;
            $out[$norm]['commission_cop'] += (float)$r->commission_cop;
        }

        return $out;
    }

    /**
     * Meta prorrateada a un rango de fechas: cada presupuesto aporta su meta
     * multiplicada por la fraccion de sus dias que cae dentro del rango.
     */
    private function rangeTargets($budgets, string $startDate, string $endDate): array
    {
        $rangeStart = Carbon::parse($startDate)->startOfDay();
        $rangeEnd = Carbon::parse($endDate)->startOfDay();
        $targetAmount = 0.0;
        $sellerTargetAmount = 0.0;

        foreach ($budgets as $b) {
            $budgetStart = Carbon::parse($b->start_date)->startOfDay();
            $budgetEnd = Carbon::parse($b->end_date)->startOfDay();
            $overlapStart = $budgetStart->gt($rangeStart) ? $budgetStart : $rangeStart;
            $overlapEnd = $budgetEnd->lt($rangeEnd) ? $budgetEnd : $rangeEnd;

            if ($overlapEnd->lt($overlapStart)) {
                continue;
            }

            $budgetDays = (int) round($budgetStart->diffInDays($budgetEnd, true)) + 1;
            $overlapDays = (int) round($overlapStart->diffInDays($overlapEnd, true)) + 1;
            $factor = $overlapDays / $budgetDays;

            $targetAmount += $this->aggregateTargetAmount([$b]) * $factor;
            $sellerTargetAmount += $this->adjustedSellerTargetAmount([$b], [(int) $b->id]) * $factor;
        }

        return [
            'target_amount' => round($targetAmount, 2),
            'seller_target_amount' => round($sellerTargetAmount, 2),
        ];
    }

    /**
     * Calcula comisiones solo con las ventas del rango, contra la meta del rango
     * ($sellerTargetAmount ya debe venir prorrateada con rangeTargets).
     *
     * Retorna:
     *  - sellers[user_id] => target_usd, total_commission_cop, total_commission_usd,
     *    categories[norm] => sales_usd, sales_cop, category_budget_usd_for_user, pct_user, applied_pct, commission_cop, commission_usd
     *  - categories[norm] => classification_raws, sales_usd, sales_cop, commission_cop
     */
    private function calculateRangeCommissions(
        array $budgetIds,
        string $startDate,
        string $endDate,
        float $sellerTargetAmount,
        float $totalTurns,
        ?int $roleId = null,
        ?array $onlyUserIds = null
    ): array {
        $participationByCode = $this->buildParticipationMap($budgetIds, $roleId);
        $tierByCode = $this->buildCommissionTierMap($budgetIds, $roleId);

        $salesQuery = Sale::query()
            ->leftJoin('products', 'sales.product_id', '=', 'products.id')
            ->select(
                'sales.seller_id',
                'sales.amount_cop',
                'sales.value_usd',
                'products.classification as category_code',
                'products.product_code',
                'products.upc',
                'products.sku_mia',
                'products.upc2',
                'products.upc3'
            )
            ->whereBetween('sales.sale_date', [$startDate, $endDate])
            ->whereIn('sales.pdv', ['COLS1', 'COLS2']);

        if (Schema::connection('budget')->hasColumn('sales', 'budget_id')) {
            $salesQuery->whereIn('sales.budget_id', $budgetIds);
        }

        if ($onlyUserIds !== null) {
            $salesQuery->whereIn('sales.seller_id', $onlyUserIds);
        }

        $this->applySellerRoleForSaleDate($salesQuery, 'sales.seller_id', 'sales.sale_date');

        $salesBySellerCategory = [];
        $categoryTotals = [];

        foreach ($salesQuery->get() as $saleRow) {
            $category = $this->normalizeClassification($this->resolveSaleCategoryCode($saleRow));
            if ($this->isHiddenClassification($category) || !$this->isReportClassification($category)) {
                continue;
            }

            $sellerId = (int) $saleRow->seller_id;
            $salesBySellerCategory[$sellerId][$category] ??= ['sales_usd' => 0.0, 'sales_cop' => 0.0];
            $categoryTotals[$category] ??= [
                'classification_raws' => [$category],
                'sales_usd' => 0.0,
                'sales_cop' => 0.0,
                'commission_cop' => 0.0,
            ];

            $salesUsd = (float) ($saleRow->value_usd ?? 0);
            $salesCop = (float) ($saleRow->amount_cop ?? 0);

            $salesBySellerCategory[$sellerId][$category]['sales_usd'] += $salesUsd;
            $salesBySellerCategory[$sellerId][$category]['sales_cop'] += $salesCop;
            $categoryTotals[$category]['sales_usd'] += $salesUsd;
            $categoryTotals[$category]['sales_cop'] += $salesCop;
        }

        $turnsByUser = empty($salesBySellerCategory)
            ? []
            : DB::connection('budget')->table('budget_user_turns')
                ->selectRaw('user_id, COALESCE(SUM(assigned_turns),0) as assigned_turns')
                ->whereIn('budget_id', $budgetIds)
                ->whereIn('user_id', array_keys($salesBySellerCategory))
                ->groupBy('user_id')
                ->pluck('assigned_turns', 'user_id')
                ->all();

        $sellers = [];
        foreach ($salesBySellerCategory as $sellerId => $categories) {
            $assignedTurns = (float) ($turnsByUser[$sellerId] ?? 0);
            $sellerTargetUsd = ($totalTurns > 0 && $assignedTurns > 0)
                ? round($sellerTargetAmount * ($assignedTurns / $totalTurns), 2)
                : 0.0;

            $sellerCommissionCop = 0.0;
            $sellerCommissionUsd = 0.0;
            $categoryDetails = [];

            foreach ($categories as $category => $totals) {
                $participation = (float) ($participationByCode[$category] ?? 0);
                $categoryBudgetForUser = round($sellerTargetUsd * ($participation / 100), 2);
                $pctUser = $categoryBudgetForUser > 0
                    ? round(((float) $totals['sales_usd'] / $categoryBudgetForUser) * 100, 2)
                    : null;

                $rates = $tierByCode[$category] ?? ['base' => 0.0, 'pct100' => 0.0, 'pct120' => 0.0];
                $appliedPct = 0.0;
                if ($pctUser !== null && $pctUser >= $this->MIN_PCT_TO_QUALIFY) {
                    if ($pctUser >= 120) {
                        $appliedPct = $rates['pct120'] ?: ($rates['pct100'] ?: $rates['base']);
                    } elseif ($pctUser >= 100) {
                        $appliedPct = $rates['pct100'] ?: $rates['base'];
                    } else {
                        $appliedPct = $rates['base'];
                    }
                }

                $commissionCop = round(((float) $totals['sales_cop']) * ((float) $appliedPct / 100), 2);
                $commissionUsd = 0.0;
                if ($commissionCop > 0 && (float) $totals['sales_usd'] > 0 && (float) $totals['sales_cop'] > 0) {
                    $categoryTrm = (float) $totals['sales_cop'] / (float) $totals['sales_usd'];
                    $commissionUsd = round($commissionCop / $categoryTrm, 2);
                }

                $sellerCommissionCop += $commissionCop;
                $sellerCommissionUsd += $commissionUsd;
                $categoryTotals[$category]['commission_cop'] += $commissionCop;

                $categoryDetails[$category] = [
                    'sales_usd' => round((float) $totals['sales_usd'], 2),
                    'sales_cop' => round((float) $totals['sales_cop'], 2),
                    'category_budget_usd_for_user' => $categoryBudgetForUser,
                    'pct_user' => $pctUser,
                    'applied_pct' => (float) $appliedPct,
                    'commission_cop' => $commissionCop,
                    'commission_usd' => $commissionUsd,
                ];
            }

            $sellers[$sellerId] = [
                'target_usd' => $sellerTargetUsd,
                'total_commission_cop' => round($sellerCommissionCop, 2),
                'total_commission_usd' => round($sellerCommissionUsd, 2),
                'categories' => $categoryDetails,
            ];
        }

        return [
            'sellers' => $sellers,
            'categories' => $categoryTotals,
        ];
    }

    private function excludedCommissionSellerNames(): array
    {
        return [
            'LEIDY VANESA ARIAS SANCHEZ',
            'LEIDY VANESA ARIAS SANCHES',
            'JEISON DAVID TEJADA GOMEZ',
        ];
    }

    private function normalizedPersonName($name): string
    {
        $name = trim((string) ($name ?? ''));
        $normalized = iconv('UTF-8', 'ASCII//TRANSLIT', $name);
        if ($normalized === false) {
            $normalized = $name;
        }

        return preg_replace('/\s+/', ' ', mb_strtoupper($normalized));
    }

    // -------------------------
    // Endpoints
    // -------------------------

    public function myCommissions(Request $request)
    {
        $mainUser = auth()->user();

        if (!$mainUser) return response()->json(['message' => 'No autenticado'], 401);
        if (!$mainUser->seller_code) return response()->json(['message' => 'Tu usuario no tiene seller_code asignado'], 422);

        $budgetUser = DB::connection('budget')->table('users')->where('codigo_vendedor', $mainUser->seller_code)->first();

        if (!$budgetUser) return response()->json(['message' => 'No existe vendedor en sistema de comisiones con ese código'], 404);

        return $this->bySellerDetail($request, $budgetUser->id);
    }

    public function myExport(Request $request)
    {
        $mainUser = auth()->user();
        if (!$mainUser) return response()->json(['message' => 'No autenticado'], 401);
        if (!$mainUser->seller_code) return response()->json(['message' => 'Tu usuario no tiene seller_code asignado'], 422);

        $budgetUser = DB::connection('budget')->table('users')->where('codigo_vendedor', $mainUser->seller_code)->first();
        if (!$budgetUser) return response()->json(['message' => 'No existe vendedor en sistema de comisiones con ese código'], 404);

        return $this->exportSellerDetail($request, $budgetUser->id);
    }

    /**
     * Fast report using aggregated tables
     */
    public function bySeller(Request $request)
{
    // Accept either budget_ids[] (array) or budget_id (single)
    $budgetIds = $request->query('budget_ids');
    if (!$budgetIds) {
        $single = $request->query('budget_id');
        $budgetIds = $single ? [$single] : [];
    }

    $budgetIds = array_values(array_filter(array_map('intval', (array) $budgetIds)));
    if (empty($budgetIds)) abort(422, 'Debe seleccionar al menos un presupuesto');

    $budgets = Budget::whereIn('id', $budgetIds)->orderBy('start_date')->get();
    abort_if($budgets->isEmpty(), 404, 'Presupuestos no encontrados');

    $isSingleBudget = count($budgetIds) === 1;
    $singleBudget = $isSingleBudget ? $budgets->first() : null;

    $totalTurns = $isSingleBudget
        ? ($singleBudget->total_turns ?? $this->TOTAL_TURNS)
        : ($budgets->sum('total_turns') ?: $this->TOTAL_TURNS);

    $dateRange = $this->resolveReportDateRange($request, $budgets);
    $startDate = $dateRange['start_date'];
    $endDate   = $dateRange['end_date'];
    $hasDateFilter = $dateRange['has_date_filter'];

    $roleName = $request->query('role_name');
    $roleId = $request->query('role_id') ? (int) $request->query('role_id') : null;

    // canonical target amount (uses fallback)
    $targetAmount = $this->aggregateTargetAmount($budgets);
    $sellerTargetAmount = $this->adjustedSellerTargetAmount($budgets, $budgetIds);
    $budgetTargetAmount = $targetAmount;

    // con filtro de fechas la meta se prorratea a los dias del rango
    if ($hasDateFilter) {
        $rangeTargets = $this->rangeTargets($budgets, $startDate, $endDate);
        $targetAmount = $rangeTargets['target_amount'];
        $sellerTargetAmount = $rangeTargets['seller_target_amount'];
    }

    // participation map and category totals (normalized)
    $participationByCode = $this->buildParticipationMap($budgetIds, $roleId);
    $categoryTotalsRaw = $hasDateFilter
        ? []
        : $this->buildCategoryTotals($budgetIds);

    // aggregated subqueries for sellers
    $salesTotalsSub = DB::connection('budget')->table('sales as s')
        ->selectRaw('
            s.seller_id as user_id,
            COALESCE(SUM(COALESCE(s.amount_cop,0)),0) as total_sales_cop,
            COALESCE(SUM(COALESCE(s.value_usd,0)),0) as total_sales_usd
        ')
        ->whereBetween('s.sale_date', [$startDate, $endDate])
        ->whereIn('s.pdv', ['COLS1', 'COLS2']);

    if (Schema::connection('budget')->hasColumn('sales', 'budget_id')) {
        $salesTotalsSub->whereIn('s.budget_id', $budgetIds);
    }

    $this->applySellerRoleForSaleDate($salesTotalsSub, 's.seller_id', 's.sale_date');

    $salesTotalsSub->groupBy('s.seller_id');

    if ($hasDateFilter) {
        $commissionTotalsSub = DB::connection('budget')->table('users')
            ->selectRaw('id as user_id, 0 as total_commission_cop')
            ->whereRaw('1 = 0');
    } else {
        $commissionTotalsSub = DB::connection('budget')->table('budget_user_totals')
            ->selectRaw('
                user_id,
                COALESCE(SUM(total_commission_cop),0) as total_commission_cop
            ')
            ->whereIn('budget_id', $budgetIds)
            ->groupBy('user_id');
    }

    $butTurnsSub  = DB::connection('budget')->table('budget_user_turns')
        ->selectRaw('user_id, COALESCE(SUM(assigned_turns),0) as assignedTurns')
        ->whereIn('budget_id', $budgetIds)
        ->groupBy('user_id');

    $query = User::query()
        ->selectRaw("users.id AS user_id,
                     users.name AS seller,
                     users.codigo_vendedor AS seller_code,
                     COALESCE(but.assignedTurns,0) AS assignedTurns,
                     COALESCE(butSales.total_sales_cop,0) AS total_sales_cop,
                     COALESCE(butSales.total_sales_usd,0) AS total_sales_usd,
                     COALESCE(butComm.total_commission_cop,0) AS total_commission_cop")
        ->leftJoinSub($salesTotalsSub, 'butSales', function ($join) {
            $join->on('butSales.user_id', '=', 'users.id');
        })
        ->leftJoinSub($butTurnsSub, 'but', function ($join) {
            $join->on('but.user_id', '=', 'users.id');
        })
        ->leftJoinSub($commissionTotalsSub, 'butComm', function ($join) {
            $join->on('butComm.user_id', '=', 'users.id');
        })
        ->orderByDesc('butSales.total_sales_cop');

    // Only users who had role "Vendedor" during period
    $query->whereExists(function ($q) use ($startDate, $endDate) {
        $q->select(DB::raw(1))
            ->from('user_roles as ur')
            ->join('roles as r', 'r.id', '=', 'ur.role_id')
            ->whereColumn('ur.user_id', 'users.id')
            ->where('r.name', 'Vendedor')
            ->where('ur.start_date', '<=', $endDate)
            ->where(function ($q2) use ($startDate) {
                $q2->whereNull('ur.end_date')->orWhere('ur.end_date', '>=', $startDate);
            });
    });

    // sellers with sales
    $query->where(function ($q) {
        $q->where('butSales.total_sales_cop', '>', 0)
          ->orWhere('butSales.total_sales_usd', '>', 0);
    });

    if ($roleName) {
        $userIdsWithRole = DB::connection('budget')->table('user_roles')
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('roles.name', $roleName)
            ->where('user_roles.start_date', '<=', $endDate)
            ->where(function ($q) use ($startDate) {
                $q->whereNull('user_roles.end_date')->orWhere('user_roles.end_date', '>=', $startDate);
            })
            ->pluck('user_roles.user_id')
            ->toArray();

        $query->whereIn('users.id', $userIdsWithRole);
    }

    // tickets (only for ticket-level metrics)
    $folioRaw = "COALESCE(sales.folio, CONCAT('folio_null_', DATE(sales.sale_date), '_', COALESCE(sales.pdv, '')))";
    $ticketRowsQuery = Sale::selectRaw("sales.seller_id, {$folioRaw} as folio_key, SUM(COALESCE(sales.amount_cop,0)) AS ticket_cop, SUM(COALESCE(sales.value_usd,0)) AS ticket_usd, SUM(COALESCE(sales.quantity,1)) AS units_count")
        ->whereBetween('sales.sale_date', [$startDate, $endDate])
        ->whereIn('sales.pdv', ['COLS1', 'COLS2']);

    $this->applySellerRoleForSaleDate($ticketRowsQuery, 'sales.seller_id', 'sales.sale_date');

    if (Schema::connection('budget')->hasColumn('sales', 'budget_id')) {
        $ticketRowsQuery->whereIn('sales.budget_id', $budgetIds);
    }

    $ticketRows = $ticketRowsQuery->groupBy('sales.seller_id', 'folio_key')->get();

    // global ticket grouping for summary
    $globalTicketRowsQuery = Sale::selectRaw("{$folioRaw} AS folio_key, SUM(COALESCE(sales.amount_cop,0)) AS ticket_cop, SUM(COALESCE(sales.value_usd,0)) AS ticket_usd, SUM(COALESCE(sales.quantity,1)) AS units_count")
        ->whereIn('sales.pdv', ['COLS1', 'COLS2'])
        ->whereBetween('sales.sale_date', [$startDate, $endDate]);

    $this->applySellerRoleForSaleDate($globalTicketRowsQuery, 'sales.seller_id', 'sales.sale_date');

    if (Schema::connection('budget')->hasColumn('sales', 'budget_id')) {
        $globalTicketRowsQuery->whereIn('sales.budget_id', $budgetIds);
    }

    $globalTicketRows = $globalTicketRowsQuery->groupBy('folio_key')->get();

    // aggregate tickets by seller
    $ticketsBySeller = [];
    foreach ($ticketRows as $t) {
        $sid = (int) $t->seller_id;
        if (!isset($ticketsBySeller[$sid])) {
            $ticketsBySeller[$sid] = [
                'tickets_count' => 0,
                'units_total' => 0,
                'sum_ticket_usd' => 0.0,
                'sum_ticket_cop' => 0.0,
                'max_ticket_usd' => null,
                'max_ticket_cop' => null,
                'min_ticket_usd' => null,
                'min_ticket_cop' => null,
            ];
        }

        $entry = &$ticketsBySeller[$sid];
        $entry['tickets_count'] += 1;
        $entry['sum_ticket_usd'] += (float) $t->ticket_usd;
        $entry['sum_ticket_cop'] += (float) $t->ticket_cop;
        $entry['units_total'] += (int) $t->units_count;

        $usd = (float) $t->ticket_usd;
        $cop = (float) $t->ticket_cop;

        if (is_null($entry['max_ticket_usd']) || $usd > $entry['max_ticket_usd']) $entry['max_ticket_usd'] = $usd;
        if (is_null($entry['min_ticket_usd']) || $usd < $entry['min_ticket_usd']) $entry['min_ticket_usd'] = $usd;
        if (is_null($entry['max_ticket_cop']) || $cop > $entry['max_ticket_cop']) $entry['max_ticket_cop'] = $cop;
        if (is_null($entry['min_ticket_cop']) || $cop < $entry['min_ticket_cop']) $entry['min_ticket_cop'] = $cop;
        unset($entry);
    }

    foreach ($ticketsBySeller as $sid => $t) {
        $tickets = $t['tickets_count'] ?: 1;
        $ticketsBySeller[$sid]['avg_ticket_usd'] = round($t['sum_ticket_usd'] / $tickets, 2);
        $ticketsBySeller[$sid]['avg_ticket_cop'] = round($t['sum_ticket_cop'] / $tickets, 2);
        $ticketsBySeller[$sid]['avg_units_per_ticket'] = $t['tickets_count'] > 0 ? round($t['units_total'] / $t['tickets_count'], 2) : null;
        unset($ticketsBySeller[$sid]['sum_ticket_usd'], $ticketsBySeller[$sid]['sum_ticket_cop'], $ticketsBySeller[$sid]['units_total']);
    }

    // global tickets summary
    $globalTicketsSummary = [
        'tickets_count' => 0,
        'avg_ticket_usd' => null,
        'avg_ticket_cop' => null,
        'max_ticket_usd' => null,
        'max_ticket_cop' => null,
        'min_ticket_usd' => null,
        'min_ticket_cop' => null,
        'avg_units_per_ticket' => null,
        'best_seller_by_avg_ticket' => null,
    ];

    $totalTicketsGlobal = $globalTicketRows->count();
    $totalUnitsGlobal = $globalTicketRows->sum(fn($r) => (int) $r->units_count);
    $totalUsdGlobal = $globalTicketRows->sum(fn($r) => (float) $r->ticket_usd);
    $totalCopGlobal = $globalTicketRows->sum(fn($r) => (float) $r->ticket_cop);

    if ($totalTicketsGlobal > 0) {
        $globalTicketsSummary['tickets_count'] = $totalTicketsGlobal;
        $globalTicketsSummary['avg_ticket_usd'] = round($totalUsdGlobal / $totalTicketsGlobal, 2);
        $globalTicketsSummary['avg_ticket_cop'] = round($totalCopGlobal / $totalTicketsGlobal, 2);
        $globalTicketsSummary['max_ticket_usd'] = $globalTicketRows->max('ticket_usd');
        $globalTicketsSummary['max_ticket_cop'] = $globalTicketRows->max('ticket_cop');
        $globalTicketsSummary['min_ticket_usd'] = $globalTicketRows->min('ticket_usd');
        $globalTicketsSummary['min_ticket_cop'] = $globalTicketRows->min('ticket_cop');
        $globalTicketsSummary['avg_units_per_ticket'] = $totalTicketsGlobal > 0 ? round($totalUnitsGlobal / $totalTicketsGlobal, 2) : null;

        $bestSid = null;
        $bestAvg = null;
        foreach ($ticketsBySeller as $sid => $m) {
            if (isset($m['avg_ticket_usd'])) {
                if (is_null($bestAvg) || $m['avg_ticket_usd'] > $bestAvg) {
                    $bestAvg = $m['avg_ticket_usd'];
                    $bestSid = $sid;
                }
            }
        }

        if ($bestSid !== null) {
            $bestUser = User::select('id', 'name')->find($bestSid);
            $globalTicketsSummary['best_seller_by_avg_ticket'] = $bestUser ? ['user_id' => $bestUser->id, 'seller' => $bestUser->name, 'avg_ticket_usd' => $bestAvg] : null;
        }
    }

    // --- SELLERS: use sales totals + users table (fast) ---
    $rows = $query->get();

    $excludedNames = collect($this->excludedCommissionSellerNames())
        ->map(fn ($name) => $this->normalizedPersonName($name))
        ->all();

    $rows = $rows
        ->reject(fn ($row) => in_array($this->normalizedPersonName($row->seller ?? ''), $excludedNames, true))
        ->values();

    // Attach ticket metrics
    $rows = $rows->map(function ($r) use ($ticketsBySeller) {
        $sid = (int) $r->user_id;
        $ticketMetrics = $ticketsBySeller[$sid] ?? [
            'tickets_count' => 0,
            'avg_ticket_usd' => null,
            'avg_ticket_cop' => null,
            'avg_units_per_ticket' => null,
            'max_ticket_usd' => null,
            'min_ticket_usd' => null,
        ];
        $r->tickets = $ticketMetrics;
        return $r;
    });

    $rows = $rows->map(function ($r) use ($sellerTargetAmount, $totalTurns) {
        $assignedTurns = (float) ($r->assignedTurns ?? 0);
        $salesUsd = (float) ($r->total_sales_usd ?? 0);
        $sellerTargetUsd = ($totalTurns > 0 && $assignedTurns > 0)
            ? round($sellerTargetAmount * ($assignedTurns / $totalTurns), 2)
            : 0.0;
        $pct = $sellerTargetUsd > 0
            ? round(($salesUsd / $sellerTargetUsd) * 100, 2)
            : 0.0;

        $r->target_usd = $sellerTargetUsd;
        $r->pct_cumplimiento = $pct;
        $r->cumplimiento = $pct;

        return $r;
    });

    if ($hasDateFilter) {
        $rangeCommissions = $this->calculateRangeCommissions(
            $budgetIds,
            $startDate,
            $endDate,
            $sellerTargetAmount,
            (float) $totalTurns,
            $roleId
        );
        $categoryTotalsRaw = $rangeCommissions['categories'];

        $rows = $rows->map(function ($r) use ($rangeCommissions) {
            $seller = $rangeCommissions['sellers'][(int) $r->user_id] ?? null;
            $r->total_commission_cop = $seller['total_commission_cop'] ?? 0.0;
            $r->total_commission_usd = $seller['total_commission_usd'] ?? 0.0;
            return $r;
        });
    }

    // avg_trm per user using trms table (calculate only for users returned)
    if ($rows->isNotEmpty()) {
        $userIds = $rows->pluck('user_id')->unique()->values()->all();

        $saleDatesPerUserQuery = Sale::query()
            ->whereIn('seller_id', $userIds)
            ->whereIn('sales.pdv', ['COLS1', 'COLS2'])
            ->whereBetween('sale_date', [$startDate, $endDate]);

        if (Schema::connection('budget')->hasColumn('sales', 'budget_id') && !empty($budgetIds)) {
            $saleDatesPerUserQuery->whereIn('sales.budget_id', $budgetIds);
        }

        $saleDatesPerUser = $saleDatesPerUserQuery
            ->select('seller_id', 'sale_date')
            ->distinct()
            ->get()
            ->groupBy('seller_id')
            ->map(function ($g) {
                return $g->pluck('sale_date')->unique()->values()->all();
            });

        $allDates = [];
        foreach ($saleDatesPerUser as $dates) {
            foreach ($dates as $d) {
                $allDates[$d] = true;
            }
        }
        $allDates = array_keys($allDates);

        $trmByDate = [];
        if (!empty($allDates)) {
            $trmRows = DB::connection('budget')->table('trms')
                ->select('date', DB::raw('AVG(value) as avg_value'))
                ->whereIn('date', $allDates)
                ->groupBy('date')
                ->get();

            foreach ($trmRows as $t) {
                $trmByDate[$t->date] = (float) $t->avg_value;
            }
        }

        $rows = $rows->map(function ($r) use ($saleDatesPerUser, $trmByDate) {
            $userId = $r->user_id;
            $dates = $saleDatesPerUser[$userId] ?? [];
            $vals = [];
            foreach ($dates as $d) {
                if (isset($trmByDate[$d])) $vals[] = $trmByDate[$d];
            }
            if (!empty($vals)) {
                $avg = array_sum($vals) / count($vals);
                $r->avg_trm = round($avg, 2);
            } else {
                $r->avg_trm = null;
            }
            return $r;
        });

        $rows = $rows->map(function ($r) {
            $commissionUsd = null;

            if (
                !isset($r->total_commission_usd) &&
                isset($r->total_commission_cop) &&
                $r->total_commission_cop > 0 &&
                isset($r->avg_trm) &&
                $r->avg_trm > 0
            ) {
                $commissionUsd = round($r->total_commission_cop / $r->avg_trm, 2);
            }

            if (!isset($r->total_commission_usd)) {
                $r->total_commission_usd = $commissionUsd;
            }
            return $r;
        });
    }

    // global progress based on Sale totals (USD)
    $totalUsdQuery = Sale::query()
        ->whereBetween('sale_date', [$startDate, $endDate])
        ->whereIn('sales.pdv', ['COLS1', 'COLS2']);

    if (Schema::connection('budget')->hasColumn('sales', 'budget_id') && !empty($budgetIds)) {
        $totalUsdQuery->whereIn('sales.budget_id', $budgetIds);
    }

    $totalUsd = (float) $totalUsdQuery->sum(DB::raw('COALESCE(value_usd,0)'));

    // For global pct computations use aggregated target amount (multi) or single budget target
    $pct = ($targetAmount > 0) ? round(($totalUsd / $targetAmount) * 100, 2) : 0;
    $isProvisionalGlobal = $pct < $this->MIN_PCT_TO_QUALIFY;

    $requiredUsd = round($targetAmount * ($this->MIN_PCT_TO_QUALIFY / 100), 2);
    $missingUsd = max(0, round($requiredUsd - $totalUsd, 2));

    // total assigned across budgets
    $totalAssigned = (int) DB::connection('budget')->table('budget_user_turns')
        ->whereIn('budget_id', $budgetIds)
        ->sum('assigned_turns');

    $remainingTurns = max(0, $totalTurns - $totalAssigned);

    // totals from aggregated table, or recalculated from filtered rows when date range is partial
    $totalCommissionCop = $hasDateFilter
        ? (float) $rows->sum(fn ($r) => (float) ($r->total_commission_cop ?? 0))
        : (float) DB::connection('budget')->table('budget_user_totals')
            ->whereIn('budget_id', $budgetIds)
            ->sum('total_commission_cop');

    // compute totalCopGlobal and totalUsdGlobal from categoryTotalsRaw (used for TRM fallback)
    $totalCopFromCategoryTotals = 0.0;
    $totalUsdFromCategoryTotals = 0.0;
    foreach ($categoryTotalsRaw as $v) {
        $totalCopFromCategoryTotals += $v['sales_cop'];
        $totalUsdFromCategoryTotals += $v['sales_usd'];
    }

    // Prefer commission USD derived from category-level commission_usd if present
    $totalCommissionUsd = null;
    $sumFromCategories = 0.0;
    foreach ($categoryTotalsRaw as $k => $v) {
        $salesUsd = $v['sales_usd'];
        $salesCop = $v['sales_cop'];
        $commCop = $v['commission_cop'];
        $commissionUsd = null;
        if ($salesUsd > 0 && $salesCop > 0) {
            $trm = $salesCop / $salesUsd;
            if ($trm > 0) $commissionUsd = round($commCop / $trm, 2);
        }
        $sumFromCategories += ($commissionUsd ?? 0);
    }

    if ($sumFromCategories > 0) {
        $totalCommissionUsd = round($sumFromCategories, 2);
    } elseif ($totalCommissionCop > 0 && $totalUsd > 0) {
        // derive global TRM from totals of sales_cop and sales_usd (category totals preferred)
        $trmGlobal = ($totalUsdFromCategoryTotals > 0) ? ($totalCopFromCategoryTotals / $totalUsdFromCategoryTotals) : null;
        if (empty($trmGlobal) && $totalUsd > 0 && $totalUsdFromCategoryTotals == 0) {
            $totalCopGlobalFromSales = (float) DB::connection('budget')->table('budget_user_totals')
                ->whereIn('budget_id', $budgetIds)
                ->sum('total_sales_cop');

            $totalUsdGlobalFromSales = (float) DB::connection('budget')->table('budget_user_totals')
                ->whereIn('budget_id', $budgetIds)
                ->sum('total_sales_usd');

            $trmGlobal = ($totalUsdGlobalFromSales > 0) ? ($totalCopGlobalFromSales / $totalUsdGlobalFromSales) : null;
        }

        if ($trmGlobal && $trmGlobal > 0) $totalCommissionUsd = round($totalCommissionCop / $trmGlobal, 2);
    }

    // Build categories_summary for response (using participationByCode + categoryTotalsRaw)
    $categoriesSummary = [];

    foreach ($categoryTotalsRaw as $norm => $data) {
        $participation = $participationByCode[$norm] ?? 0.0;
        $categoryBudgetUsd = round($sellerTargetAmount * ($participation / 100), 2);
        $salesUsd = round($data['sales_usd'], 2);
        $salesCop = round($data['sales_cop'], 2);
        $pctOfCategory = $categoryBudgetUsd > 0 ? round(($salesUsd / $categoryBudgetUsd) * 100, 2) : null;
        $qualifies = ($pctOfCategory !== null) && ($pctOfCategory >= $this->MIN_PCT_TO_QUALIFY);
        $commissionCop = round($data['commission_cop'], 2);
        $commissionUsd = null;
        if ($salesUsd > 0 && $salesCop > 0) {
            $trm = $salesCop / $salesUsd;
            if ($trm > 0) $commissionUsd = round($commissionCop / $trm, 2);
        }

        $categoriesSummary[$norm] = [
            'classification' => $norm,
            'participation_pct' => $participation,
            'category_budget_usd' => $categoryBudgetUsd,
            'sales_usd' => $salesUsd,
            'sales_cop' => $salesCop,
            'pct_of_category' => $pctOfCategory,
            'qualifies' => $qualifies,
            'commission_cop' => $commissionCop,
            'commission_usd' => $commissionUsd,
            'category_name' => $this->categoryName($norm),
        ];
    }

    uasort($categoriesSummary, function ($a, $b) {
        return $this->categoryOrder($a['classification']) <=> $this->categoryOrder($b['classification']);
    });

    return response()->json([
        'active' => true,
        'currency' => 'COP',
        'budget' => [
            'ids' => $budgetIds,
            'name' => count($budgetIds) === 1 ? $budgets->first()->name : 'Múltiples presupuestos',
            'start_date' => $startDate,
            'end_date' => $endDate,
            'budget_start_date' => $dateRange['budget_start_date'],
            'budget_end_date' => $dateRange['budget_end_date'],
            'has_date_filter' => $hasDateFilter,
            'target_amount' => $targetAmount,
            'budget_target_amount' => $budgetTargetAmount,
            'target_is_prorated' => $hasDateFilter,
            'min_pct_to_qualify' => $this->MIN_PCT_TO_QUALIFY,
            'total_turns' => $totalTurns
        ],
        'progress' => [
            'pct' => $pct,
            'min_pct' => $this->MIN_PCT_TO_QUALIFY,
            'missing_usd' => $missingUsd,
            'is_provisional_global' => $isProvisionalGlobal,
            'total_usd' => round($totalUsd, 2),
            'required_usd' => $requiredUsd,
            'total_commission_cop' => round($totalCommissionCop, 2),
            'total_commission_usd' => $totalCommissionUsd,
        ],
        'categories_summary' => array_values($categoriesSummary),
        'tickets_summary' => $globalTicketsSummary,
        'turns' => [
            'total' => $totalTurns,
            'assigned_total' => $totalAssigned,
            'remaining' => $remainingTurns,
        ],
        'sellers' => $rows
    ]);
}
    /**
     * Detail per seller using aggregated tables where possible and fallback to sales for ticket-level rows.
     *
     * IMPORTANT: this endpoint exposes both:
     *  - category_budget_usd (GLOBAL per-category budget = adjusted target_amount * participation)
     *  - category_budget_usd_for_user (USER's share based on assigned_turns)
     *
     * That keeps la vista general (dashboard) y la vista por usuario consistentes.
     */
    public function bySellerDetail(Request $request, $userId)
    {
        $userId = (int) $userId;
        abort_unless($this->canViewSellerDetail($request, $userId), 403, 'No tienes permiso para ver este reporte');

        // Accept either budget_ids[] (array) or budget_id (single)
        $budgetIds = $request->query('budget_ids');
        if (!$budgetIds) {
            $single = $request->query('budget_id');
            $budgetIds = $single ? [$single] : [];
        }
        $budgetIds = array_values(array_filter(array_map('intval', (array)$budgetIds)));
        if (empty($budgetIds)) abort(422, 'Debe seleccionar al menos un presupuesto');

        $budgets = Budget::whereIn('id', $budgetIds)->orderBy('start_date')->get();
        abort_if($budgets->isEmpty(), 404, 'Presupuestos no encontrados');

        $dateRange = $this->resolveReportDateRange($request, $budgets);
        $startDate = $dateRange['start_date'];
        $endDate   = $dateRange['end_date'];
        $hasDateFilter = $dateRange['has_date_filter'];

        // 🔹 Fechas donde el usuario fue VENDEDOR (no usado directamente but useful)
        $sellerRoleRanges = DB::connection('budget')
            ->table('user_roles')
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('user_roles.user_id', $userId)
            ->where('roles.name', 'Vendedor')
            ->where('user_roles.start_date', '<=', $endDate)
            ->where(function ($q) use ($startDate) {
                $q->whereNull('user_roles.end_date')->orWhere('user_roles.end_date', '>=', $startDate);
            })
            ->select('user_roles.start_date', 'user_roles.end_date')
            ->get();

        // Sales rows for the user (detail)
        $salesQuery = Sale::select(
                'sales.id as sale_id',
                'sales.sale_date',
                'sales.hora',
                'sales.folio',
                'sales.pdv',
                'products.description as product',
                'products.classification as category_code',
                'products.classification_desc as category_desc',
                'products.brand as brand',
                'products.provider_name as provider',
                'products.product_code',
                'products.upc',
                'products.sku_mia',
                'products.upc2',
                'products.upc3',
                'sales.amount_cop',
                'sales.value_usd',
                'sales.exchange_rate',
                'sales.quantity'
            )
            ->leftJoin('products', 'sales.product_id', '=', 'products.id')
            ->where('sales.seller_id', $userId)
            ->whereIn('sales.pdv', ['COLS1', 'COLS2'])
            ->whereBetween('sales.sale_date', [$startDate, $endDate]);

        if (Schema::connection('budget')->hasColumn('sales','budget_id')) {
            $salesQuery->whereIn('sales.budget_id', $budgetIds);
        }

        $this->applySellerRoleForSaleDate($salesQuery, 'sales.seller_id', 'sales.sale_date');

        $sales = $salesQuery->orderBy('sales.sale_date')->get();
        $sales->each(function ($sale) {
            $sale->category_code = $this->resolveSaleCategoryCode($sale);
        });
        $saleDates = $sales->pluck('sale_date')->unique()->values()->all();

        // user tickets (group by folio) from the already-loaded sales rows.
        $userTicketsList = $sales
            ->groupBy(function ($s) {
                return $s->folio ?: ('folio_null_' . $s->sale_date . '_' . ($s->pdv ?? ''));
            })
            ->map(function ($rows, $folioKey) {
                return (object) [
                    'folio_key' => $folioKey,
                    'ticket_cop' => $rows->sum(fn ($r) => (float) ($r->amount_cop ?? 0)),
                    'ticket_usd' => $rows->sum(fn ($r) => (float) ($r->value_usd ?? 0)),
                    'lines_count' => $rows->count(),
                    'units_count' => $rows->sum(fn ($r) => (float) ($r->quantity ?? 1)),
                    'sale_date' => $rows->min('sale_date'),
                ];
            })
            ->sortByDesc('ticket_usd')
            ->values()
            ->map(function ($t) {
            return [
                'folio' => (string)$t->folio_key,
                'ticket_usd' => round((float)$t->ticket_usd, 2),
                'ticket_cop' => round((float)$t->ticket_cop, 2),
                'lines_count' => (int)$t->lines_count,
                'units_count' => (int)$t->units_count,
                'sale_date' => $t->sale_date,
            ];
        })->values();

        $userTicketsSummary = [
            'tickets_count' => $userTicketsList->count(),
            'avg_ticket_usd' => $userTicketsList->count() ? round($userTicketsList->avg('ticket_usd'), 2) : null,
            'avg_ticket_cop' => $userTicketsList->count() ? round($userTicketsList->avg('ticket_cop'), 2) : null,
            'avg_units_per_ticket' => $userTicketsList->count() ? round($userTicketsList->avg('units_count'), 2) : null,
            'max_ticket_usd' => $userTicketsList->count() ? $userTicketsList->max('ticket_usd') : null,
            'max_ticket_cop' => $userTicketsList->count() ? $userTicketsList->max('ticket_cop') : null,
            'min_ticket_usd' => $userTicketsList->count() ? $userTicketsList->min('ticket_usd') : null,
            'min_ticket_cop' => $userTicketsList->count() ? $userTicketsList->min('ticket_cop') : null,
        ];

        // avg trm for user from trms table
        $avgTrmForUser = null;
        if (!empty($saleDates)) {
            $trmRows = DB::connection('budget')->table('trms')->select('date', DB::raw('AVG(value) as avg_value'))->whereIn('date', $saleDates)->groupBy('date')->get();
            $trmValues = [];
            foreach ($trmRows as $t) $trmValues[] = (float)$t->avg_value;
            if (!empty($trmValues)) $avgTrmForUser = round(array_sum($trmValues) / count($trmValues), 2);
        }

        if (empty($avgTrmForUser)) {
            $dailyValues = $sales
                ->filter(fn ($s) => !empty($s->exchange_rate) && (float) $s->exchange_rate > 0)
                ->groupBy('sale_date')
                ->map(fn ($rows) => $rows->avg(fn ($s) => (float) $s->exchange_rate))
                ->map(fn ($v) => (float) $v)
                ->filter(fn ($v) => $v > 0)
                ->values();

            if ($dailyValues->isNotEmpty()) {
                $avgExchangeRate = (float) $dailyValues->avg();
                $avgTrmForUser = round($avgExchangeRate < 100 ? $avgExchangeRate * 1000 : $avgExchangeRate, 2);
            }
        }

        $roleId = $request->query('role_id') ? (int)$request->query('role_id') : null;
        $tierByCode = $this->buildCommissionTierMap($budgetIds, $roleId);

        $commissionRows = $hasDateFilter
            ? collect()
            : DB::connection('budget')
                ->table('budget_user_category_totals')
                ->selectRaw('category_group, SUM(commission_cop) AS commission_cop, MAX(applied_pct) AS applied_pct')
                ->whereIn('budget_id', $budgetIds)
                ->where('user_id', $userId)
                ->groupBy('category_group')
                ->get();

        $commissionByNorm = [];
        foreach ($commissionRows as $r) {
            $classificationNorm = $this->normalizeClassification($r->category_group);
            if (!isset($commissionByNorm[$classificationNorm])) {
                $commissionByNorm[$classificationNorm] = [
                    'commission_cop' => 0.0,
                    'applied_pct' => null,
                ];
            }

            $commissionByNorm[$classificationNorm]['commission_cop'] += (float) $r->commission_cop;
            if (isset($r->applied_pct) && $r->applied_pct !== null) {
                $commissionByNorm[$classificationNorm]['applied_pct'] = max(
                    $commissionByNorm[$classificationNorm]['applied_pct'] ?? 0,
                    (float) $r->applied_pct
                );
            }
        }

        $userCategoryRows = $sales
            ->reject(fn ($s) => $this->isHiddenClassification((string) ($s->category_code ?? '')))
            ->groupBy(fn ($s) => $s->category_code)
            ->map(function ($rows, $categoryGroup) {
                return (object) [
                    'category_group' => $categoryGroup,
                    'sales_usd' => $rows->sum(fn ($r) => (float) ($r->value_usd ?? 0)),
                    'sales_cop' => $rows->sum(fn ($r) => (float) ($r->amount_cop ?? 0)),
                    'commission_cop' => 0,
                    'applied_pct' => null,
                ];
            })
            ->values();

        // aggregate participation map for budgets (global participation)
        $participationMap = $this->buildParticipationMap($budgetIds, $roleId);

        // total participation (sum) to avoid division by zero if needed
        $totalParticipation = array_sum($participationMap) ?: 100.0;

        // assigned turns and user budget (keep turns logic)
        $assignedToUser = (int) DB::connection('budget')->table('budget_user_turns')
            ->whereIn('budget_id', $budgetIds)
            ->where('user_id', $userId)
            ->sum('assigned_turns');

        $totalTurns = $budgets->sum('total_turns') ?: $this->TOTAL_TURNS;
        $totalTarget = $this->aggregateTargetAmount($budgets);
        $adjustedTarget = $this->adjustedSellerTargetAmount($budgets, $budgetIds);
        $budgetTargetAmount = $totalTarget;

        // con filtro de fechas la meta se prorratea a los dias del rango
        if ($hasDateFilter) {
            $rangeTargets = $this->rangeTargets($budgets, $startDate, $endDate);
            $totalTarget = $rangeTargets['target_amount'];
            $adjustedTarget = $rangeTargets['seller_target_amount'];
        }

        $userBudgetUsd = $totalTurns > 0
            ? round($adjustedTarget * ($assignedToUser / $totalTurns), 2)
            : 0.0;

        if ($hasDateFilter) {
            $rangeCommissions = $this->calculateRangeCommissions(
                $budgetIds,
                $startDate,
                $endDate,
                $adjustedTarget,
                (float) $totalTurns,
                $roleId,
                [$userId]
            );

            foreach (($rangeCommissions['sellers'][$userId]['categories'] ?? []) as $classificationNorm => $rangeCategory) {
                $commissionByNorm[$classificationNorm] = [
                    'commission_cop' => $rangeCategory['commission_cop'],
                    'applied_pct' => $rangeCategory['applied_pct'],
                ];
            }
        }

        // Build categories summary using both GLOBAL category budget and USER category budget
        // aggregate userCategoryRows by normalized classification to avoid duplicates
        $aggByNorm = [];
        $normalizedGroup = function ($v) {
            return $this->normalizeClassification($v);
        };

        foreach ($userCategoryRows as $r) {
            $rawGroup = (string) $r->category_group;
            $classificationNorm = $normalizedGroup($rawGroup);

            if (!isset($aggByNorm[$classificationNorm])) {
                $aggByNorm[$classificationNorm] = [
                    'classification_codes' => [],
                    'sales_usd' => 0.0,
                    'sales_cop' => 0.0,
                    'commission_cop' => 0.0,
                    'applied_pct' => null,
                ];
            }

            $aggByNorm[$classificationNorm]['classification_codes'][] = $rawGroup;
            $aggByNorm[$classificationNorm]['sales_usd'] += (float)$r->sales_usd;
            $aggByNorm[$classificationNorm]['sales_cop'] += (float)$r->sales_cop;
            $aggByNorm[$classificationNorm]['commission_cop'] += (float)$r->commission_cop;
            if (isset($r->applied_pct) && $r->applied_pct !== null) {
                // prefer max applied_pct if multiple lines
                $aggByNorm[$classificationNorm]['applied_pct'] = max($aggByNorm[$classificationNorm]['applied_pct'] ?? 0, (float)$r->applied_pct);
            }
        }

        foreach ($commissionByNorm as $classificationNorm => $commissionData) {
            if ($this->isHiddenClassification($classificationNorm) || !$this->isReportClassification($classificationNorm)) {
                continue;
            }

            if (!isset($aggByNorm[$classificationNorm])) {
                $aggByNorm[$classificationNorm] = [
                    'classification_codes' => [$classificationNorm],
                    'sales_usd' => 0.0,
                    'sales_cop' => 0.0,
                    'commission_cop' => 0.0,
                    'applied_pct' => null,
                ];
            }

            $aggByNorm[$classificationNorm]['commission_cop'] = (float) ($commissionData['commission_cop'] ?? 0);
            $aggByNorm[$classificationNorm]['applied_pct'] = $commissionData['applied_pct'];
        }

        $categoriesSummary = [];
        foreach ($aggByNorm as $classificationNorm => $data) {
            if ($this->isHiddenClassification($classificationNorm) || !$this->isReportClassification($classificationNorm)) {
                continue;
            }

            $salesUsd = $data['sales_usd'];
            $salesCop = $data['sales_cop'];
            $commissionCop = $data['commission_cop'];

            // GLOBAL participation for this normalized classification
            $participationPct = $participationMap[$classificationNorm] ?? 0.0;

            // GLOBAL category budget (same adjusted base used for sellers)
            $categoryBudgetUsdGlobal = round($adjustedTarget * ($participationPct / 100), 2);

            // USER category budget (based on assigned turns)
            $categoryBudgetUsdForUser = round($userBudgetUsd * ($participationPct / 100), 2);

            // pct of category (user vs user-category-budget)
            $pctOfCategoryUser = $categoryBudgetUsdForUser > 0 ? round(($salesUsd / $categoryBudgetUsdForUser) * 100, 2) : null;
            $pctOfCategoryGlobal = $categoryBudgetUsdGlobal > 0 ? round(($salesUsd / $categoryBudgetUsdGlobal) * 100, 2) : null;

            $qualifiesUser = $pctOfCategoryUser !== null && $pctOfCategoryUser >= $this->MIN_PCT_TO_QUALIFY;

            $appliedPct = isset($data['applied_pct']) && $data['applied_pct'] !== null
                ? (float) $data['applied_pct']
                : 0.0;

            // con filtro de fechas applied_pct y commission_cop ya vienen de calculateRangeCommissions
            if (!$hasDateFilter && $appliedPct <= 0 && $pctOfCategoryUser !== null && $pctOfCategoryUser >= $this->MIN_PCT_TO_QUALIFY) {
                $rates = $tierByCode[$classificationNorm] ?? ['base' => 0.0, 'pct100' => 0.0, 'pct120' => 0.0];
                if ($pctOfCategoryUser >= 120) {
                    $appliedPct = $rates['pct120'] ?: ($rates['pct100'] ?: $rates['base']);
                } elseif ($pctOfCategoryUser >= 100) {
                    $appliedPct = $rates['pct100'] ?: $rates['base'];
                } else {
                    $appliedPct = $rates['base'];
                }
            }

            $commissionUsd = 0.0;
            $calculatedCommissionCop = (!$hasDateFilter && (float) $commissionCop <= 0 && (float) $appliedPct > 0)
                ? round($salesCop * ((float) $appliedPct / 100), 2)
                : round($commissionCop, 2);
            $trmUsed = null;
            if ($salesUsd > 0 && $salesCop > 0) {
                $trmUsed = $salesCop / $salesUsd;
            } elseif (!empty($avgTrmForUser)) {
                $trmUsed = $avgTrmForUser;
            }
            if ($calculatedCommissionCop > 0 && !empty($trmUsed) && $trmUsed > 0) {
                $commissionUsd = round($calculatedCommissionCop / $trmUsed, 2);
            }

            // representative classification_code: first raw code (for exports)
            $repCode = $data['classification_codes'][0] ?? $classificationNorm;

            $categoriesSummary[$classificationNorm] = [
                'classification_code' => $repCode,
                'classification_raw'  => $repCode,
                'classification_key'  => $classificationNorm,
                'category'            => $this->categoryName($classificationNorm),

                'sales_sum_usd' => round($salesUsd, 2),
                'sales_sum_cop' => round($salesCop, 2),

                // both budgets included:
                'category_budget_usd' => $categoryBudgetUsdGlobal,
                'category_budget_usd_for_user' => $categoryBudgetUsdForUser,

                'pct_user_of_category_budget'  => $pctOfCategoryUser,
                'pct_global_of_category_budget' => $pctOfCategoryGlobal,

                'applied_commission_pct' => $appliedPct,
                'commission_sum_usd'     => $commissionUsd,
                'commission_sum_cop'     => $calculatedCommissionCop,

                'qualifies' => $qualifiesUser,
            ];
        }

        // ensure categories are ordered consistently (here we have classification_code keys)
        uasort($categoriesSummary, function ($a, $b) {
            return $this->categoryOrder($a['classification_code']) <=> $this->categoryOrder($b['classification_code']);
        });

        if ($hasDateFilter) {
            $userTotals = (object) [
                'total_sales_usd' => (float) $sales->sum(fn ($s) => (float) ($s->value_usd ?? 0)),
                'total_sales_cop' => (float) $sales->sum(fn ($s) => (float) ($s->amount_cop ?? 0)),
                'total_commission_cop' => 0.0,
            ];
        } else {
            $userTotals = DB::connection('budget')
                ->table('budget_user_totals')
                ->selectRaw('
                    COALESCE(SUM(total_sales_usd),0) AS total_sales_usd,
                    COALESCE(SUM(total_sales_cop),0) AS total_sales_cop
                ')
                ->whereIn('budget_id', $budgetIds)
                ->where('user_id', $userId)
                ->first();
            $userTotals->total_commission_cop = (float) DB::connection('budget')
                ->table('budget_user_category_totals')
                ->whereIn('budget_id', $budgetIds)
                ->where('user_id', $userId)
                ->sum('commission_cop');
        }

        if (empty($avgTrmForUser) && $userTotals->total_sales_usd > 0 && $userTotals->total_sales_cop > 0) {
            $avgTrmForUser = round($userTotals->total_sales_cop / $userTotals->total_sales_usd, 2);
        }

        // Totals: ensure total_commission_usd computed from category-level commissions when possible
        $totalCommissionUsdFromCats = 0.0;
        $totalCommissionCopFromCats = 0.0;
        foreach ($categoriesSummary as $c) {
            $totalCommissionUsdFromCats += ($c['commission_sum_usd'] ?? 0);
            $totalCommissionCopFromCats += ($c['commission_sum_cop'] ?? 0);
        }
        $totalCommissionUsdFromCats = round($totalCommissionUsdFromCats, 2);
        $totalCommissionCopFromCats = round($totalCommissionCopFromCats, 2);
        if ($hasDateFilter) {
            $userTotals->total_commission_cop = $totalCommissionCopFromCats;
        }

        $storedTotalCommissionCop = round((float) ($userTotals->total_commission_cop ?? 0), 2);
        $displayTotalCommissionCop = max($storedTotalCommissionCop, $totalCommissionCopFromCats);

        $totals = [
            'total_commission_cop' => round($displayTotalCommissionCop, 2),
            'total_sales_cop' => $userTotals->total_sales_cop ?? 0,
            'total_sales_usd' => $userTotals->total_sales_usd ?? 0,
            'avg_trm' => $avgTrmForUser,
            'total_commission_usd' => $totalCommissionUsdFromCats
        ];

        // --- days worked (group sales by shift date using hora if present)
        $shiftStartHour = 9;
        $nightShiftEvidenceHour = 20;
        $nightShiftDatesBySeller = [];

        foreach ($sales as $sale) {
            $sellerId = (string) ($sale->seller_id ?? '');
            $timeString = trim((string) ($sale->hora ?? ''));

            if ($sellerId === '' || $timeString === '') {
                continue;
            }

            try {
                $saleTime = Carbon::parse(trim((string) $sale->sale_date . ' ' . $timeString));
            } catch (\Throwable $e) {
                continue;
            }

            if ((int) $saleTime->format('H') >= $nightShiftEvidenceHour) {
                $nightShiftDatesBySeller[$sellerId][$saleTime->toDateString()] = true;
            }
        }

        $getShiftDate = function ($dateString, $timeString = null, $sellerId = null) use ($shiftStartHour, $nightShiftDatesBySeller) {
            $dateString = (string) ($dateString ?? '');
            $timeString = (string) ($timeString ?? '');
            $hasTime = trim($timeString) !== '';

            if ($hasTime) {
                $datetimeStr = trim($dateString . ' ' . $timeString);
            } else {
                $datetimeStr = trim($dateString);
            }

            try {
                $dt = Carbon::parse($datetimeStr);
            } catch (\Throwable $e) {
                try {
                    $dt = Carbon::parse($dateString);
                } catch (\Throwable $e2) {
                    return null;
                }
            }

            if ($hasTime && (int)$dt->format('H') < $shiftStartHour) {
                $previousDate = $dt->copy()->subDay()->toDateString();
                $sellerKey = (string) ($sellerId ?? '');
                $hasPreviousNightSales = $sellerKey !== ''
                    && !empty($nightShiftDatesBySeller[$sellerKey][$previousDate]);

                if ($hasPreviousNightSales) {
                    $dt = $dt->subDay();
                }
            }

            return $dt->toDateString();
        };

        $daysWorked = [];
        if ($sales->isNotEmpty()) {
            $grouped = $sales->groupBy(function ($s) use ($getShiftDate) {
                return $getShiftDate($s->sale_date, $s->hora ?? null, $s->seller_id ?? null);
            });

            foreach ($grouped as $date => $rows) {
                $sumUsd = (float) $rows->sum(fn($r) => $r->value_usd ?? 0);
                $sumCop = (float) $rows->sum(fn($r) => $r->amount_cop ?? 0);

                $ticketKeys = $rows->map(function($r) use ($getShiftDate) {
                    $shiftDate = $getShiftDate($r->sale_date, $r->hora ?? null, $r->seller_id ?? null);
                    return $r->folio ?? ('folio_null_' . $shiftDate . '_' . ($r->pdv ?? ''));
                })->unique();

                $ticketsCount = $ticketKeys->count();

                $daysWorked[] = [
                    'date' => $date,
                    'tickets_count' => $ticketsCount,
                    'sales_usd' => round($sumUsd, 2),
                    'sales_cop' => round($sumCop, 2),
                    'lines_count' => $rows->count(),
                ];
            }

            usort($daysWorked, function($a, $b) {
                return strcmp($b['date'], $a['date']);
            });
        }
        $daysWorkedCount = count($daysWorked);

        $user = User::select('id','name')->find($userId);
        $periodLatestSaleDate = null;
        $periodLatestSaleDateTime = null;
        $lastImportPublishedAt = null;

        $periodLatestSaleQuery = DB::connection('budget')
            ->table('sales')
            ->whereIn('sales.pdv', ['COLS1', 'COLS2'])
            ->whereBetween('sales.sale_date', [$startDate, $endDate]);

        if (Schema::connection('budget')->hasColumn('sales','budget_id')) {
            $periodLatestSaleQuery->whereIn('sales.budget_id', $budgetIds);
        }

        $periodLatestSaleDate = $periodLatestSaleQuery->max('sales.sale_date');
        $latestSaleColumns = ['sales.sale_date', 'sales.hora'];
        $hasSaleDateTimeColumn = Schema::connection('budget')->hasColumn('sales', 'sale_datetime');
        if ($hasSaleDateTimeColumn) {
            $latestSaleColumns[] = 'sales.sale_datetime';
        }

        $latestSaleQuery = DB::connection('budget')
            ->table('sales')
            ->select($latestSaleColumns)
            ->whereIn('sales.pdv', ['COLS1', 'COLS2'])
            ->whereBetween('sales.sale_date', [$startDate, $endDate]);

        if (Schema::connection('budget')->hasColumn('sales','budget_id')) {
            $latestSaleQuery->whereIn('sales.budget_id', $budgetIds);
        }

        if ($hasSaleDateTimeColumn) {
            $latestSaleQuery->orderByDesc('sales.sale_datetime');
        }

        $latestSale = $latestSaleQuery
            ->orderByDesc('sales.sale_date')
            ->orderByDesc('sales.hora')
            ->first();

        if ($latestSale) {
            if ($hasSaleDateTimeColumn && !empty($latestSale->sale_datetime)) {
                $periodLatestSaleDateTime = Carbon::parse($latestSale->sale_datetime)->format('Y-m-d H:i:s');
            } elseif (!empty($latestSale->sale_date) && !empty($latestSale->hora)) {
                $periodLatestSaleDateTime = Carbon::parse($latestSale->sale_date . ' ' . $latestSale->hora)->format('Y-m-d H:i:s');
            } elseif (!empty($latestSale->sale_date)) {
                $periodLatestSaleDateTime = Carbon::parse($latestSale->sale_date)->toDateString();
            }
        }

        if (
            Schema::connection('budget')->hasTable('import_batches')
            && Schema::connection('budget')->hasColumn('sales', 'import_batch_id')
        ) {
            $importDateColumns = [];
            foreach (['sales_data_updated_at', 'published_at', 'import_date', 'created_at'] as $column) {
                if (Schema::connection('budget')->hasColumn('import_batches', $column)) {
                    $importDateColumns[] = "import_batches.$column";
                }
            }

            if (!empty($importDateColumns)) {
                $lastImportQuery = DB::connection('budget')
                    ->table('sales')
                    ->join('import_batches', 'import_batches.id', '=', 'sales.import_batch_id')
                    ->whereIn('sales.pdv', ['COLS1', 'COLS2'])
                    ->whereBetween('sales.sale_date', [$startDate, $endDate])
                    ->whereNotNull('sales.import_batch_id');

                if (Schema::connection('budget')->hasColumn('sales','budget_id')) {
                    $lastImportQuery->whereIn('sales.budget_id', $budgetIds);
                }

                $lastImportPublishedAt = $lastImportQuery
                    ->selectRaw('MAX(COALESCE(' . implode(', ', $importDateColumns) . ')) as last_imported_at')
                    ->value('last_imported_at');
            }
        }

        return response()->json([
            'active' => true,
            'currency' => 'COP',
            'user' => $user,
            'sales' => $sales,
            'categories' => array_values($categoriesSummary),
            'totals' => $totals,
            'user_budget_usd' => $userBudgetUsd,
            'assigned_turns_for_user' => $assignedToUser,
            'days_worked' => $daysWorked,
            'days_count' => $daysWorkedCount,

            'budget' => [
                'ids' => $budgetIds,
                'name' => count($budgetIds) === 1 ? $budgets->first()->name : 'Múltiples presupuestos',
                'start_date' => $startDate,
                'end_date' => $endDate,
                'budget_start_date' => $dateRange['budget_start_date'],
                'budget_end_date' => $dateRange['budget_end_date'],
                'has_date_filter' => $hasDateFilter,
                'target_amount' => $totalTarget,
                'budget_target_amount' => $budgetTargetAmount,
                'target_is_prorated' => $hasDateFilter,
                'total_turns' => $totalTurns
            ],
            'data_freshness' => [
                'sales_updated_through' => $periodLatestSaleDate,
                'sales_updated_through_datetime' => $periodLatestSaleDateTime,
                'user_last_sale_date' => $sales->max('sale_date'),
                'last_import_published_at' => $lastImportPublishedAt,
            ],
            'tickets' => $userTicketsList,
            'tickets_summary' => $userTicketsSummary,
        ]);
    }

    /**
     * assignTurns: update budget_user_turns and refresh the aggregated user totals from category totals (fast).
     * Note: this endpoint works per single budgetId.
     */
    public function assignTurns(Request $request, $userId, $budgetId)
    {
        $budget = $this->resolveBudget($request, (int)$budgetId);

        $this->ensureBudgetOpen($budget);

        $totalTurns = $budget->total_turns ?? $this->TOTAL_TURNS;

        $data = $request->validate([
            'assigned_turns' => ['required', 'integer', 'min:0']
        ]);

        $newValue = (int) $data['assigned_turns'];

        $totalAssignedExcept = DB::connection('budget')->table('budget_user_turns')
            ->where('budget_id', $budget->id)
            ->where('user_id', '!=', $userId)
            ->sum('assigned_turns');
        DB::connection('budget')->table('budget_user_turns')->updateOrInsert(
            [
                'budget_id' => $budget->id,
                'user_id' => $userId
            ],
            [
                'assigned_turns' => $newValue,
                'updated_at' => now()
            ]
        );

        $totalAssigned = DB::connection('budget')->table('budget_user_turns')
            ->where('budget_id', $budget->id)
            ->sum('assigned_turns');

        // REFRESH user totals from category aggregates (fast)
        $agg = DB::connection('budget')->table('budget_user_category_totals')
            ->where('budget_id', $budget->id)
            ->where('user_id', $userId)
            ->selectRaw('COALESCE(SUM(sales_usd),0) AS total_sales_usd, COALESCE(SUM(sales_cop),0) AS total_sales_cop, COALESCE(SUM(commission_cop),0) AS total_commission_cop')
            ->first();

        DB::connection('budget')->table('budget_user_totals')->updateOrInsert(
            ['budget_id' => $budget->id, 'user_id' => $userId],
            [
                'total_sales_usd' => $agg->total_sales_usd ?? 0,
                'total_sales_cop' => $agg->total_sales_cop ?? 0,
                'total_commission_cop' => $agg->total_commission_cop ?? 0,
                'updated_at' => now(),
            ]
        );

        return response()->json([
            'message' => 'Turnos asignados',
            'assigned_for_user' => $newValue,
            'turns' => [
                'total' => $totalTurns,
                'assigned_total' => $totalAssigned,
                'remaining' => max(0, $totalTurns - $totalAssigned)
            ]
        ]);
    }

    public function exportExcel(Request $request)
    {
        $response = $this->bySeller($request);
        $content = $response->getContent();
        $data = json_decode($content, true);

        if (!$data || !isset($data['active']) || !$data['active']) {
            return response()->json(['message' => 'No hay datos para exportar'], 422);
        }

        $sellers = [];
        foreach ($data['sellers'] as $s) {
            $sellers[] = [
                $s['seller_code'] ?? $s['seller_id']  ?? $s['codigo_vendedor'] ?? 'N/A',
                $s['seller'] ?? null,
                $s['assignedTurns'] ?? 0,
                $s['total_sales_cop'] ?? 0,
                $s['total_sales_usd'] ?? 0,
                $s['total_commission_cop'] ?? 0,
                $s['avg_trm'] ?? null,
                $s['tickets']['tickets_count'] ?? null,
                $s['tickets']['avg_ticket_usd'] ?? null,
                $s['tickets']['avg_ticket_cop'] ?? null,
            ];
        }

        $categories = [];
        foreach ($data['categories_summary'] as $c) {
            $categories[] = [
                $c['classification'] ?? null,
                $c['participation_pct'] ?? null,
                $c['category_budget_usd'] ?? null,
                $c['sales_usd'] ?? null,
                $c['sales_cop'] ?? null,
                $c['pct_of_category'] ?? null,
                ($c['qualifies'] ?? false) ? 'Sí' : 'No',
                $c['applied_commission_pct'] ?? null,
                $c['projected_commission_usd'] ?? $c['commission_usd'] ?? null,
                $c['commission_cop'] ?? null,
            ];
        }

        $budgetIdsForFilename = $data['budget']['ids'] ?? [];
        $budgetIdStr = is_array($budgetIdsForFilename) ? implode('_', $budgetIdsForFilename) : (string)$budgetIdsForFilename;
        $budgetIdStr = $budgetIdStr ?: 'unknown';

        $filename = "commissions_budget_{$budgetIdStr}_" . date('Ymd_His') . ".xlsx";

        return Excel::download(new CommissionReportExport($sellers, $categories, [
            'budget' => $data['budget'] ?? null,
            'progress' => $data['progress'] ?? null
        ]), $filename);
    }

    public function exportSellerDetail(Request $request, $userId)
    {
        $response = $this->bySellerDetail($request, $userId);
        $data = json_decode($response->getContent(), true);

        if (!$data || empty($data['sales'])) {
            return response()->json(['message' => 'No hay datos para exportar'], 422);
        }

        $avgTrm = $data['totals']['avg_trm'] ?? 1;
        $sellerCode = $data['user']['code'] ?? $data['user']['id'] ?? '';

        $categories = [];
        foreach ($data['categories'] as $c) {
            $categories[] = [
                $c['category'],
                $c['sales_sum_usd'],
                $c['sales_sum_cop'],
                $c['category_budget_usd_for_user'],
                $c['pct_user_of_category_budget'],
                $c['applied_commission_pct'],
                $c['commission_sum_usd'],
                $c['commission_sum_cop'],
            ];
        }

        $sales = [];
        foreach ($data['sales'] as $s) {
            // tolerant category lookup - try to find by classification_code OR classification_key
            $cat = collect($data['categories'])->first(function($c) use ($s) {
                $saleCat = (string) ($s['category_code'] ?? '');
                if (isset($c['classification_code']) && (string)$c['classification_code'] === $saleCat) return true;
                $normSale = $this->normalizeClassification($saleCat);
                if (isset($c['classification_key']) && $c['classification_key'] === $normSale) return true;
                return false;
            });

            $pct = $cat['applied_commission_pct'] ?? 0;

            $commissionCop =
                (($s['amount_cop'] ?? 0) > 0)
                    ? ($s['amount_cop'] * ($pct / 100))
                    : ((($s['value_usd'] ?? 0) * $avgTrm) * ($pct / 100));

            $sales[] = [
                $s['sale_date'] ?? null,
                $sellerCode,
                $s['folio'] ?? null,
                $s['product'] ?? null,
                $cat['category'] ?? 'Sin categoría',
                $s['value_usd'] ?? 0,
                $s['amount_cop'] ?? 0,
                round($commissionCop),
            ];
        }

        $filename = 'commission_detail_user_' . $userId . '_' . date('Ymd_His') . '.xlsx';

        return Excel::download(
            new CommissionSellerDetailExport(
                $categories,
                $sales,
                ['user' => $data['user'], 'budget' => $data['budget']]
            ),
            $filename
        );
    }

    public function importTurnsByMonth(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,csv'
        ]);

        $import = new AssignTurnsByMonthImport();
        Excel::import($import, $request->file('file'));

        return response()->json([
            'message' => 'Importación finalizada',
            'errors' => $import->errors
        ]);
    }

    public function downloadTurnsTemplateV2()
    {
        return Excel::download(new class implements \Maatwebsite\Excel\Concerns\FromArray {
            public function array(): array
            {
                return [
                    ['mes', 'codigo_vendedor', 'assigned_turns'],
                    ['2026-01', 'VEND001', 10],
                    ['2026-01', 'VEND002', 15],
                ];
            }
        }, 'plantilla_turnos_por_mes.xlsx');
    }

    /**
     * advisorsSplit: corrected and more robust
     */
    public function advisorsSplit(Request $request)
    {
        $request->validate([
            'budget_id' => ['required','integer','exists:budget.budgets,id'],
            'user_id' => ['required','integer','exists:budget.users,id'],
            'role_id' => ['nullable','integer','exists:budget.roles,id']
        ]);

        $budgetId = (int)$request->query('budget_id');
        $userId = (int)$request->query('user_id');
        $roleId = $request->query('role_id') ? (int)$request->query('role_id') : null;

        // leer presupuesto
        $budget = DB::connection('budget')->table('budgets')->where('id', $budgetId)->first();
        $budgetTotal = (float)($budget->target_amount ?? $budget->amount ?? 0);

        // participation for advisor category (id 19) if present
        $commissionRow = DB::connection('budget')
            ->table('category_commissions')
            ->where('category_id', 19)
            ->where('budget_id', $budgetId)
            ->when($roleId, fn($q) => $q->where('role_id', $roleId))
            ->first();

        $advisorPct = $commissionRow ? (float)($commissionRow->participation_pct ?? 0) : 0.0;
        $advisorPoolUsd = round($budgetTotal * ($advisorPct / 100), 2);

        // Montblanc categories
        $montNames = ['gifts','watches','jewerly','sunglasses','electronics'];
        $montClassification = DB::connection('budget')->table('categories')
            ->whereIn(DB::raw('LOWER(name)'), $montNames)
            ->pluck('classification_code')
            ->map(fn($v) => (string)$v)
            ->unique()
            ->values()
            ->all();

        if (empty($montClassification)) {
            $montClassification = DB::connection('budget')->table('categories')
                ->where(function($q){
                    $q->where('name','LIKE','%gifts%')
                      ->orWhere('name','LIKE','%watch%')
                      ->orWhere('name','LIKE','%jewel%')
                      ->orWhere('name','LIKE','%sunglass%')
                      ->orWhere('name','LIKE','%electro%');
                })
                ->pluck('classification_code')
                ->map(fn($v) => (string)$v)
                ->unique()
                ->values()
                ->all();
        }

        // Skin + frag
        $fragCodes = [10,11,12];
        $skinClassifications = DB::connection('budget')->table('categories')
            ->where(function($q){
                $q->whereRaw('LOWER(name) LIKE ?', ['%skin%'])
                  ->orWhereRaw('LOWER(name) LIKE ?', ['%skin care%'])
                  ->orWhereRaw('LOWER(name) LIKE ?', ['%skin-care%']);
            })
            ->pluck('classification_code')
            ->map(fn($v) => (string)$v)
            ->unique()
            ->values()
            ->all();

        $fragClassifications = DB::connection('budget')->table('categories')
            ->whereIn(DB::raw('CAST(classification_code AS SIGNED)'), $fragCodes)
            ->pluck('classification_code')
            ->map(fn($v) => (string)$v)
            ->unique()
            ->values()
            ->all();

        $skinClassAll = array_merge($skinClassifications, $fragClassifications);

        $montPartSum = 0.0;
        if (!empty($montClassification)) {
            $montPartSum = DB::connection('budget')
                ->table('category_commissions')
                ->join('categories', 'categories.id', '=', 'category_commissions.category_id')
                ->whereIn(DB::raw('CAST(categories.classification_code AS CHAR)'), $montClassification)
                ->where('category_commissions.budget_id', $budgetId)
                ->when($roleId, fn($q) => $q->where('category_commissions.role_id', $roleId))
                ->sum(DB::raw('COALESCE(category_commissions.participation_pct,0)'));
        }

        $skinPartSum = 0.0;
        if (!empty($skinClassAll)) {
            $skinPartSum = DB::connection('budget')
                ->table('category_commissions')
                ->join('categories', 'categories.id', '=', 'category_commissions.category_id')
                ->whereIn(DB::raw('CAST(categories.classification_code AS CHAR)'), $skinClassAll)
                ->where('category_commissions.budget_id', $budgetId)
                ->when($roleId, fn($q) => $q->where('category_commissions.role_id', $roleId))
                ->sum(DB::raw('COALESCE(category_commissions.participation_pct,0)'));
        }

        $partsTotal = max(0.0, $montPartSum + $skinPartSum);

        if ($partsTotal > 0) {
            $montAssignedUsd = round($advisorPoolUsd * ($montPartSum / $partsTotal), 2);
            $skinAssignedUsd = round($advisorPoolUsd * ($skinPartSum / $partsTotal), 2);
        } else {
            $montAssignedUsd = round($advisorPoolUsd / 2, 2);
            $skinAssignedUsd = round($advisorPoolUsd / 2, 2);
        }

        // ventas reales Montblanc por budget_user_category_totals
        $montSalesUsd = 0.0;
        if (!empty($montClassification)) {
            $montSalesUsd = (float) DB::connection('budget')
                ->table('budget_user_category_totals')
                ->whereIn('category_group', $montClassification)
                ->where('budget_id', $budgetId)
                ->where('user_id', $userId)
                ->sum('sales_usd');
        }

        // ventas Skin Pabel (provider filter)
        $skinSalesUsd = 0.0;
        if (!empty($skinClassAll)) {
            $skinSalesUsd = (float) DB::connection('budget')
                ->table('sales')
                ->join('products', 'sales.product_id', '=', 'products.id')
                ->where('sales.seller_id', $userId)
                ->whereIn('sales.pdv', ['COLS1', 'COLS2'])
                ->where('products.provider_name', 'PARBEL')
                ->whereIn(DB::raw('CAST(products.classification AS CHAR)'), $skinClassAll)
                ->when(Schema::connection('budget')->hasColumn('sales','budget_id'), fn($q) => $q->where('sales.budget_id', $budgetId))
                ->sum(DB::raw('COALESCE(sales.value_usd,0)'));
        }

        $montPct = $montAssignedUsd > 0 ? round(($montSalesUsd / $montAssignedUsd) * 100, 2) : null;
        $skinPct = $skinAssignedUsd > 0 ? round(($skinSalesUsd / $skinAssignedUsd) * 100, 2) : null;

        return response()->json([
            'budget' => [
                'id' => $budgetId,
                'target_amount' => $budgetTotal,
            ],
            'advisor_category_id' => 15,
            'advisor_participation_pct' => $advisorPct,
            'advisor_pool_usd' => $advisorPoolUsd,
            'parts' => [
                'montblanc' => [
                    'categories_classification' => $montClassification,
                    'participation_sum' => round($montPartSum, 2),
                    'assigned_usd' => $montAssignedUsd,
                    'sales_usd' => round($montSalesUsd, 2),
                    'fulfillment_pct' => $montPct
                ],
                'skin_pabel' => [
                    'categories_classification' => $skinClassAll,
                    'participation_sum' => round($skinPartSum, 2),
                    'assigned_usd' => $skinAssignedUsd,
                    'sales_usd' => round($skinSalesUsd, 2),
                    'fulfillment_pct' => $skinPct,
                    'provider_filter' => 'PARBEL'
                ]
            ],
        ]);
    }

    // resolveBudget helper used by assignTurns and others
    protected function resolveBudget(Request $request, ?int $routeBudgetId = null): Budget
    {
        $budgetId = $routeBudgetId ?? $request->query('budget_id');

        if (!$budgetId) {
            abort(422, "budget_id es obligatorio para esta operación.");
        }

        $budget = Budget::find($budgetId);

        abort_if(!$budget, 404, "Presupuesto {$budgetId} no encontrado");

        return $budget;
    }
}
