<?php

namespace App\Services;

use App\Http\Controllers\Api\CommissionReportController;
use Illuminate\Support\Facades\DB;

class CategorySalesProjectionService
{
    public function build(?object $budget, string $rangeEnd, array $pdvs): array
    {
        $empty = ['start_date' => null, 'as_of' => null, 'end_date' => null, 'elapsed_days' => 0,
            'period_days' => 0, 'uses_default_split' => false, 'rows' => []];
        if (!$budget) return $empty;

        $db = DB::connection('budget');
        $stores = $pdvs ?: ['COLS1', 'COLS2'];
        $latest = $db->table('sales')->whereIn('pdv', $stores)->max('sale_date');
        $start = substr((string) $budget->start_date, 0, 10);
        $end = substr((string) $budget->end_date, 0, 10);
        $cutoff = min($rangeEnd, $end, now('America/Bogota')->toDateString(), $latest ?: $start);
        $periodDays = (new \DateTimeImmutable($start))->diff(new \DateTimeImmutable($end))->days + 1;
        $elapsed = $latest && $cutoff >= $start
            ? (new \DateTimeImmutable($start))->diff(new \DateTimeImmutable($cutoff))->days + 1 : 0;

        $config = $db->table('category_commissions as cc')
            ->join('categories as c', 'c.id', '=', 'cc.category_id')
            ->where('cc.budget_id', $budget->id)->where('cc.role_id', 1)
            ->get(['c.classification_code', 'c.name', 'cc.participation_value', 'cc.participation_pct']);
        $reserved = (float) $config->where('classification_code', '25')->sum('participation_value');
        $baseTarget = max(0, (float) $budget->target_amount - $reserved);
        $targets = [];
        foreach ($config as $row) {
            $key = $this->categoryKey($row->classification_code);
            // 25 reserves the specialist budget; it is not a merchandise category.
            if (in_array($key, ['25', '98', 'sin_categoria'], true)) continue;
            $value = (float) $row->participation_value;
            $target = $value > 0 ? $value : $baseTarget * (float) $row->participation_pct / 100;
            $targets[$key] = ['name' => $row->name, 'target' => ($targets[$key]['target'] ?? 0) + $target];
        }

        $split = $db->table('budget_store_split')->where('budget_id', $budget->id)->first();
        // Same default allocation used by the store commission report.
        $shares = ['COLS1' => (float) ($split->departures_pct ?? 40) / 100,
            'COLS2' => (float) ($split->arrivals_pct ?? 60) / 100];
        $sales = [];
        if ($elapsed > 0) {
            $groups = $db->table('sales as s')
                ->leftJoin('products as p', 'p.id', '=', 's.product_id')
                ->whereIn('s.pdv', $stores)->whereBetween('s.sale_date', [$start, $cutoff])
                ->selectRaw('s.pdv, p.classification, p.classification_desc, p.product_code, p.upc, p.sku_mia, p.upc2, p.upc3, SUM(COALESCE(s.value_usd, 0)) as sales_usd')
                ->groupBy('s.pdv', 'p.classification', 'p.classification_desc', 'p.product_code', 'p.upc', 'p.sku_mia', 'p.upc2', 'p.upc3')
                ->get();
            foreach ($groups as $row) {
                $key = $this->categoryKey($row->classification);
                foreach (['product_code', 'upc', 'sku_mia', 'upc2', 'upc3'] as $field) {
                    $code = trim((string) ($row->{$field} ?? ''));
                    if (isset(CommissionReportController::PRODUCT_CATEGORY_OVERRIDES[$code])) {
                        $key = CommissionReportController::PRODUCT_CATEGORY_OVERRIDES[$code];
                        break;
                    }
                }
                if ($key === '98') continue;
                $sales[$row->pdv][$key] = ($sales[$row->pdv][$key] ?? 0) + (float) $row->sales_usd;
                if (!isset($targets[$key])) $targets[$key] = ['name' => $row->classification_desc ?: 'Sin categoría', 'target' => 0];
            }
        }

        $rows = [];
        foreach ($stores as $store) {
            foreach ($targets as $key => $target) {
                $storeTarget = isset($shares[$store]) && $target['target'] > 0 ? $target['target'] * $shares[$store] : null;
                $actual = $sales[$store][$key] ?? 0;
                $rows[] = array_merge([
                    'pdv' => $store, 'store' => ['COLS1' => 'Salidas', 'COLS2' => 'Llegadas'][$store] ?? $store,
                    'category_code' => (string) $key, 'category' => $target['name'],
                    'sales_usd' => round($actual, 2), 'target_usd' => $storeTarget !== null ? round($storeTarget, 2) : null,
                ], $this->project($actual, $storeTarget, $elapsed, $periodDays));
            }
        }
        return ['start_date' => $start, 'as_of' => $elapsed > 0 ? $cutoff : null, 'end_date' => $end,
            'elapsed_days' => $elapsed, 'period_days' => $periodDays, 'uses_default_split' => !$split, 'rows' => $rows];
    }

    public function project(float $sales, ?float $target, int $elapsedDays, int $periodDays): array
    {
        $projected = $elapsedDays > 0 ? $sales / $elapsedDays * $periodDays : null;
        return ['projected_sales_usd' => $projected !== null ? round($projected, 2) : null,
            'projected_compliance_pct' => $projected !== null && $target > 0 ? round($projected / $target * 100, 1) : null];
    }

    private function categoryKey($raw): string
    {
        $raw = mb_strtolower(trim((string) $raw));
        if ($raw === '') return 'sin_categoria';
        if (preg_match('/\b(\d{1,5})\b/', $raw, $match)) {
            $code = (int) $match[1];
            return in_array($code, CommissionReportController::FRAG_CODES, true) ? 'fragancias' : (string) $code;
        }
        return str_contains($raw, 'frag') || str_contains($raw, 'perfum') ? 'fragancias' : $raw;
    }
}
