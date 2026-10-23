<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DailyWhatsappReportImageService;
use App\Services\AdvisorSalesWhatsappImageService;
use App\Services\StoreSalesWhatsappImageService;
use App\Services\WhatsappReportJobService;
use App\Services\WhatsappNumberReportSender;
use App\Services\WhatsappReportSender;
use App\Services\Inventario\InventoryReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VisualizationController extends Controller
{
    private const WHATSAPP_DAILY_PDVS = ['COLS1', 'COLS2'];

    protected function budgetDB()
    {
        return DB::connection('budget');
    }

    public function cashRegisterClosure(Request $request)
    {
        $pdvsFilter = $this->normalizePdvs($request);
        $budgetId = $request->query('budget_id');
        $date = $request->query('date');
        $rangeStartInput = $request->query('start_date');
        $rangeEndInput = $request->query('end_date');
        $availableRange = $this->availableDateRange();

        $budget = null;
        if ($budgetId) {
            $budget = $this->budgetDB()->table('budgets')->where('id', $budgetId)->first();
        }

        if (!$budget) {
            $date = $date ?: $this->defaultVisualizationDate();
            $dateObj = new \DateTimeImmutable($date);
            $monthStart = $dateObj->modify('first day of this month')->format('Y-m-d');
            $monthEnd = $dateObj->modify('last day of this month')->format('Y-m-d');

            $budget = $this->budgetDB()->table('budgets')
                ->where('start_date', '<=', $date)
                ->where('end_date', '>=', $date)
                ->orderByDesc('start_date')
                ->first();

            if (!$budget) {
                $budget = $this->budgetDB()->table('budgets')
                    ->where('start_date', '<=', $monthEnd)
                    ->where('end_date', '>=', $monthStart)
                    ->orderByDesc('start_date')
                    ->first();
            }
        }

        if ($budget && !$rangeStartInput && !$rangeEndInput) {
            $rangeStart = (new \DateTimeImmutable((string) $budget->start_date))->format('Y-m-d');
            $rangeEnd = (new \DateTimeImmutable((string) $budget->end_date))->format('Y-m-d');
        } else {
            $date = $date ?: $this->defaultVisualizationDate();
            $dateObj = new \DateTimeImmutable($date);
            $rangeStart = $rangeStartInput ?: $dateObj->modify('first day of this month')->format('Y-m-d');
            $rangeEnd = $rangeEndInput ?: $dateObj->modify('last day of this month')->format('Y-m-d');
        }

        if ($rangeStart < $availableRange['start']) {
            $rangeStart = $availableRange['start'];
        }
        if ($rangeEnd > $availableRange['end']) {
            $rangeEnd = $availableRange['end'];
        }

        if ($rangeStart > $rangeEnd) {
            [$rangeStart, $rangeEnd] = [$rangeEnd, $rangeStart];
        }

        $rangeStartObj = new \DateTimeImmutable($rangeStart);
        $rangeEndObj = new \DateTimeImmutable($rangeEnd);
        $daysInRange = $rangeStartObj->diff($rangeEndObj)->days + 1;

        $budgetByDate = $this->budgetDailyByDate($rangeStart, $rangeEnd);
        $rangeBudget = round(array_sum($budgetByDate), 2);
        $budgetDaily = $daysInRange > 0 ? round($rangeBudget / $daysInRange, 2) : 0;
        $monthlyBudget = $budget ? (float) $budget->target_amount : $rangeBudget;
        $date = $rangeEnd;

        $dayBase = $this->budgetDB()->table('sales as s')
            ->whereDate('s.sale_date', $date)
            ->when(!empty($pdvsFilter), fn ($q) => $q->whereIn('s.pdv', $pdvsFilter));


        $periodBase = $this->budgetDB()->table('sales as s')
            ->whereBetween('s.sale_date', [$rangeStart, $rangeEnd])
            ->when(!empty($pdvsFilter), fn ($q) => $q->whereIn('s.pdv', $pdvsFilter));


        $summary = (clone $dayBase)
            ->selectRaw("
                COALESCE(SUM(s.amount_cop), 0) as total_cop,
                COALESCE(SUM(s.value_usd), 0) as total_usd,
                COALESCE(SUM(s.quantity), 0) as units,
                COUNT(*) as rows_count,
                COUNT(DISTINCT COALESCE(NULLIF(s.folio, ''), CONCAT('row-', s.id))) as tickets,
                COUNT(DISTINCT NULLIF(TRIM(s.cashier), '')) as cashiers_count,
                AVG(NULLIF(s.exchange_rate, 0)) as avg_exchange_rate
            ")
            ->first();

        $totalUsd = (float) ($summary->total_usd ?? 0);
        $tickets = (int) ($summary->tickets ?? 0);
        $periodSalesUsd = (float) (clone $periodBase)->sum(DB::raw('COALESCE(s.value_usd, 0)'));

        $hourly = (clone $dayBase)
            ->selectRaw("
                LPAD(HOUR(COALESCE(s.sale_datetime, CONCAT(s.sale_date, ' ', COALESCE(s.hora, '00:00:00')))), 2, '0') as hour,
                COALESCE(SUM(s.amount_cop), 0) as sales_cop,
                COALESCE(SUM(s.value_usd), 0) as sales_usd,
                COUNT(DISTINCT COALESCE(NULLIF(s.folio, ''), CONCAT('row-', s.id))) as tickets
            ")
            ->groupBy('hour')
            ->orderBy('hour')
            ->get()
            ->map(fn ($row) => [
                'hour' => $row->hour . ':00',
                'sales_cop' => (int) $row->sales_cop,
                'sales_usd' => round((float) $row->sales_usd, 2),
                'tickets' => (int) $row->tickets,
            ]);

        $byPdv = (clone $dayBase)
            ->selectRaw("
                COALESCE(NULLIF(TRIM(s.pdv), ''), 'No POS') as pdv,
                COALESCE(SUM(s.amount_cop), 0) as sales_cop,
                COALESCE(SUM(s.value_usd), 0) as sales_usd,
                COUNT(DISTINCT COALESCE(NULLIF(s.folio, ''), CONCAT('row-', s.id))) as tickets
            ")
            ->groupBy('pdv')
            ->orderByDesc('sales_usd')
            ->get()
            ->map(fn ($row) => [
                'pdv' => $row->pdv,
                'sales_cop' => (int) $row->sales_cop,
                'sales_usd' => round((float) $row->sales_usd, 2),
                'tickets' => (int) $row->tickets,
                'pct' => $totalUsd > 0 ? round(((float) $row->sales_usd / $totalUsd) * 100, 2) : 0,
            ]);

        $cashiers = (clone $dayBase)
            ->selectRaw("
                COALESCE(NULLIF(TRIM(s.cashier), ''), 'No cashier') as cashier,
                COALESCE(SUM(s.amount_cop), 0) as sales_cop,
                COALESCE(SUM(s.value_usd), 0) as sales_usd,
                COUNT(DISTINCT COALESCE(NULLIF(s.folio, ''), CONCAT('row-', s.id))) as tickets
            ")
            ->groupBy('cashier')
            ->orderByDesc('sales_usd')
            ->limit(12)
            ->get()
            ->map(fn ($row) => [
                'cashier' => $row->cashier,
                'sales_cop' => (int) $row->sales_cop,
                'sales_usd' => round((float) $row->sales_usd, 2),
                'tickets' => (int) $row->tickets,
                'avg_ticket_usd' => (int) $row->tickets > 0 ? round((float) $row->sales_usd / (int) $row->tickets, 2) : 0,
            ]);

        $categories = (clone $periodBase)
            ->leftJoin('products as p', 'p.id', '=', 's.product_id')
            ->selectRaw("
                COALESCE(NULLIF(TRIM(p.classification_desc), ''), NULLIF(TRIM(p.classification), ''), 'No category') as category,
                COALESCE(SUM(s.value_usd), 0) as sales_usd
            ")
            ->groupBy('category')
            ->orderByDesc('sales_usd')
            ->limit(8)
            ->get()
            ->map(fn ($row) => [
                'category' => $row->category,
                'sales_usd' => round((float) $row->sales_usd, 2),
                'pct' => $periodSalesUsd > 0 ? round(((float) $row->sales_usd / $periodSalesUsd) * 100, 2) : 0,
            ]);

        $transactions = (clone $dayBase)
            ->leftJoin('products as p', 'p.id', '=', 's.product_id')
            ->select([
                's.id',
                's.sale_date',
                's.hora',
                's.folio',
                's.pdv',
                's.cashier',
                's.amount_cop',
                's.value_usd',
                's.quantity',
                'p.description as product',
            ])
            ->orderByDesc(DB::raw("COALESCE(s.sale_datetime, CONCAT(s.sale_date, ' ', COALESCE(s.hora, '00:00:00')))"))
            ->limit(10)
            ->get()
            ->map(fn ($row) => [
                'id' => $row->id,
                'time' => $row->hora,
                'folio' => $row->folio,
                'pdv' => $row->pdv,
                'cashier' => $row->cashier ?: 'No cashier',
                'product' => $row->product ?: 'Producto sin descripcion',
                'quantity' => (float) $row->quantity,
                'amount_cop' => (int) $row->amount_cop,
                'value_usd' => round((float) $row->value_usd, 2),
            ]);

        $dailyRaw = (clone $periodBase)
            ->selectRaw("
                DATE(s.sale_date) as day_date,
                COALESCE(SUM(s.amount_cop), 0) as sales_cop,
                COALESCE(SUM(s.value_usd), 0) as sales_usd,
                COALESCE(SUM(s.quantity), 0) as units,
                COUNT(DISTINCT COALESCE(NULLIF(s.folio, ''), CONCAT('row-', s.id))) as tickets,
                COUNT(*) as rows_count,
                AVG(NULLIF(s.exchange_rate, 0)) as avg_exchange_rate
            ")
            ->groupBy('day_date')
            ->get()
            ->keyBy('day_date');

        $dailyPerformance = [];
        $cursor = $rangeStartObj;
        for ($day = 1; $day <= $daysInRange; $day++) {
            $dayDate = $cursor->format('Y-m-d');
            $row = $dailyRaw->get($dayDate);
            $salesUsd = (float) ($row->sales_usd ?? 0);
            $salesCop = (int) ($row->sales_cop ?? 0);
            $dayTickets = (int) ($row->tickets ?? 0);
            $dayBudgetDaily = round((float) ($budgetByDate[$dayDate] ?? 0), 2);

            $dailyPerformance[] = [
                'date' => $dayDate,
                'year' => (int) $cursor->format('Y'),
                'month' => $cursor->format('F'),
                'day' => (int) $cursor->format('j'),
                'weekday' => $cursor->format('D'),
                'sales_usd' => round($salesUsd, 2),
                'sales_cop' => $salesCop,
                'budget_daily_usd' => $dayBudgetDaily,
                'diff_usd' => round($salesUsd - $dayBudgetDaily, 2),
                'compliance_pct' => $dayBudgetDaily > 0 ? round(($salesUsd / $dayBudgetDaily) * 100, 1) : 0,
                'units' => (float) ($row->units ?? 0),
                'trx' => $dayTickets,
                'tkt_usd' => $dayTickets > 0 ? round($salesUsd / $dayTickets, 2) : 0,
                'avg_exchange_rate' => round((float) ($row->avg_exchange_rate ?? 0), 2),
                'is_selected' => $dayDate === $date,
            ];

            $cursor = $cursor->modify('+1 day');
        }

        $pdvs = $this->budgetDB()->table('sales')
            ->whereNotNull('pdv')
            ->whereRaw("TRIM(pdv) <> ''")
            ->distinct()
            ->orderBy('pdv')
            ->pluck('pdv')
            ->values();

        $budgets = $this->budgetDB()->table('budgets')
            ->select('id', 'name', 'target_amount', 'start_date', 'end_date')
            ->orderByDesc('start_date')
            ->get()
            ->map(fn ($row) => [
                'id' => (int) $row->id,
                'name' => $row->name,
                'target_amount' => round((float) $row->target_amount, 2),
                'start_date' => $row->start_date,
                'end_date' => $row->end_date,
            ])
            ->values();

        return response()->json([
            'date' => $date,
            'filters' => ['pdvs' => $pdvsFilter, 'budget_id' => $budget->id ?? null],
            'pdvs' => $pdvs,
            'budgets' => $budgets,
            'available_period' => $availableRange,
            'budget' => [
                'id' => $budget->id ?? null,
                'name' => $budget->name ?? null,
                'monthly_usd' => round($monthlyBudget, 2),
                'days_in_month' => $daysInRange,
                'days_in_range' => $daysInRange,
                'budget_daily_usd' => $budgetDaily,
                'month_sales_usd' => round($periodSalesUsd, 2),
                'month_diff_usd' => round($periodSalesUsd - $rangeBudget, 2),
                'month_compliance_pct' => $rangeBudget > 0 ? round(($periodSalesUsd / $rangeBudget) * 100, 1) : 0,
                'range_budget_usd' => $rangeBudget,
                'period' => ['start' => $rangeStart, 'end' => $rangeEnd],
                'range' => ['start' => $rangeStart, 'end' => $rangeEnd],
            ],
            'summary' => [
                'total_cop' => (int) ($summary->total_cop ?? 0),
                'total_usd' => round($totalUsd, 2),
                'tickets' => $tickets,
                'rows_count' => (int) ($summary->rows_count ?? 0),
                'units' => (float) ($summary->units ?? 0),
                'cashiers_count' => (int) ($summary->cashiers_count ?? 0),
                'avg_exchange_rate' => round((float) ($summary->avg_exchange_rate ?? 0), 2),
                'avg_ticket_usd' => $tickets > 0 ? round($totalUsd / $tickets, 2) : 0,
            ],
            'hourly' => $hourly,
            'by_pdv' => $byPdv,
            'cashiers' => $cashiers,
            'categories' => $categories,
            'daily_performance' => $dailyPerformance,
            'transactions' => $transactions,
        ]);
    }

    public function categoryAnalytics(Request $request)
    {
        $data = $request->validate([
            'budget_id' => ['nullable', 'integer', 'exists:budget.budgets,id'],
            'as_of' => ['nullable', 'date_format:Y-m-d'],
            'pdvs' => ['nullable', 'array'],
            'pdvs.*' => ['string', 'in:COLS1,COLS2'],
        ]);
        $budgets = $this->budgetDB()->table('budgets')
            ->select('id', 'name', 'target_amount', 'start_date', 'end_date')->orderByDesc('start_date')->get();
        $latestDate = $this->defaultVisualizationDate();
        $budget = !empty($data['budget_id'])
            ? $budgets->firstWhere('id', (int) $data['budget_id'])
            : ($budgets->first(fn ($row) => $row->start_date <= $latestDate && $row->end_date >= $latestDate) ?? $budgets->first());
        $pdvs = array_values(array_unique($data['pdvs'] ?? []));
        return response()->json([
            'budgets' => $budgets,
            'filters' => ['budget_id' => $budget->id ?? null, 'pdvs' => $pdvs],
            'projection' => app(\App\Services\CategorySalesProjectionService::class)
                ->build($budget, $data['as_of'] ?? ($budget->end_date ?? $latestDate), $pdvs),
        ]);
    }

    public function whatsappDailyReportPreview(Request $request, DailyWhatsappReportImageService $imageService)
    {
        $report = $this->dailyWhatsappReportData($request);

        return response($imageService->make($report), 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => 'inline; filename="daily-whatsapp-report.png"',
        ]);
    }

    public function sendWhatsappDailyReport(
        Request $request,
        DailyWhatsappReportImageService $imageService,
        WhatsappReportSender $sender
    ) {
        $report = $this->dailyWhatsappReportData($request);
        $images = $imageService->makeImages($report);
        $caption = sprintf(
            'Daily Sales %s - %s',
            $report['budget']['period']['end'] ?? $report['date'] ?? now('America/Bogota')->toDateString(),
            $report['budget']['name'] ?? 'Active budget'
        );

        if (count($images) === 1) {
            $result = [$sender->sendDailyTemplateImage(
                (string) $images[0]['bytes'],
                'Reporte de ventas',
                $this->whatsappDailyTemplateUpdatedAt($report)
            )];
        } else {
            $result = $sender->sendDailyTemplateImages(
                $images,
                'Reporte de ventas',
                $this->whatsappDailyTemplateUpdatedAt($report)
            );
        }

        return response()->json([
            'ok' => true,
            'message' => 'Reporte enviado a WhatsApp.',
            'images_count' => count($images),
            'whatsapp' => $result,
        ]);
    }

    public function sendWhatsappDailyNumberReport(
        Request $request,
        DailyWhatsappReportImageService $imageService,
        WhatsappNumberReportSender $sender
    ) {
        $report = $this->dailyWhatsappReportData($request);
        $images = $imageService->makeImages($report);
        $result = $sender->sendDailyTemplateImages(
            $images,
            'Reporte de ventas',
            $this->whatsappDailyTemplateUpdatedAt($report)
        );

        return response()->json([
            'ok' => true,
            'message' => 'Daily report sent to WhatsApp numbers.',
            'images_count' => count($images),
            'whatsapp' => $result,
        ]);
    }

    public function queueWhatsappDailyReport(Request $request, WhatsappReportJobService $jobs)
    {
        $date = $request->query('date', $request->input('date', now('America/Bogota')->toDateString()));
        $date = (new \DateTimeImmutable((string) $date))->format('Y-m-d');

        $job = $jobs->enqueue('daily', $date, [
            'pdvs' => $this->normalizePdvs($request) ?: self::WHATSAPP_DAILY_PDVS,
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Daily report queued for WhatsApp.',
            'job' => [
                'id' => $job->id,
                'type' => $job->type,
                'status' => $job->status,
                'report_date' => optional($job->report_date)->toDateString(),
            ],
        ]);
    }

    private function whatsappDailyTemplateUpdatedAt(array $report): string
    {
        $updatedAt = $report['sales_data_updated_at'] ?? null;

        if (is_array($updatedAt) && !empty($updatedAt['label'])) {
            return preg_replace('/^Actualizado:\s*/i', '', (string) $updatedAt['label']) ?: (string) $updatedAt['label'];
        }

        return (string) ($report['budget']['period']['end'] ?? $report['date'] ?? now('America/Bogota')->toDateString());
    }

    public function storeSalesSummary(Request $request)
    {
        return response()->json($this->storeSalesReportData($request));
    }

    public function storeSalesWhatsappPreview(Request $request, StoreSalesWhatsappImageService $imageService)
    {
        $report = $this->storeSalesReportData($request);

        return response($imageService->make($report), 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => 'inline; filename="ventas-tiendas-whatsapp.png"',
        ]);
    }

    public function sendStoreSalesWhatsappReport(
        Request $request,
        StoreSalesWhatsappImageService $imageService,
        WhatsappNumberReportSender $sender
    ) {
        $report = $this->storeSalesReportData($request);
        $caption = sprintf('Daily Sales - %s', $report['date_label'] ?? $report['date']);
        $result = $sender->sendImage($imageService->make($report), $caption);

        return response()->json([
            'ok' => true,
            'message' => 'Daily Sales report sent to WhatsApp.',
            'whatsapp' => $result,
        ]);
    }

    public function queueStoreSalesWhatsappReport(Request $request, WhatsappReportJobService $jobs)
    {
        $date = $request->query('date', $request->input('date', $this->defaultVisualizationDate()));
        $date = (new \DateTimeImmutable((string) $date))->format('Y-m-d');
        $job = $jobs->enqueue('store_sales', $date);

        return response()->json([
            'ok' => true,
            'message' => 'Daily Sales report queued for WhatsApp.',
            'job' => [
                'id' => $job->id,
                'type' => $job->type,
                'status' => $job->status,
                'report_date' => optional($job->report_date)->toDateString(),
            ],
        ]);
    }

    public function advisorSalesSummary(Request $request)
    {
        return response()->json($this->advisorSalesReportData($request));
    }

    public function advisorAnalytics(Request $request)
    {
        $budgetIds = $this->normalizeIds($request->query('budget_ids', $request->input('budget_ids', [])));

        $budgetsQuery = $this->budgetDB()->table('budgets')
            ->select('id', 'name', 'target_amount', 'start_date', 'end_date')
            ->orderByDesc('start_date');

        $allBudgets = (clone $budgetsQuery)
            ->get()
            ->map(fn ($row) => [
                'id' => (int) $row->id,
                'name' => $row->name,
                'target_amount' => round((float) $row->target_amount, 2),
                'start_date' => (new \DateTimeImmutable((string) $row->start_date))->format('Y-m-d'),
                'end_date' => (new \DateTimeImmutable((string) $row->end_date))->format('Y-m-d'),
            ])
            ->values();

        if (empty($budgetIds)) {
            $budgetIds = $allBudgets->take(3)->pluck('id')->all();
        }

        $selectedBudgets = $allBudgets
            ->filter(fn ($budget) => in_array((int) $budget['id'], $budgetIds, true))
            ->sortBy('start_date')
            ->values();

        if ($selectedBudgets->isEmpty()) {
            return response()->json([
                'budgets' => $allBudgets,
                'filters' => ['budget_ids' => [], 'user_id' => null],
                'advisors' => [],
                'selected_advisor' => null,
                'totals' => $this->emptyAdvisorAnalyticsTotals(),
                'monthly' => [],
                'daily' => [],
                'categories' => [],
                'kpi_mix' => [],
            ]);
        }

        $ranges = $selectedBudgets
            ->map(fn ($budget) => ['start' => $budget['start_date'], 'end' => $budget['end_date']])
            ->all();

        $advisorsBase = $this->budgetDB()->table('sales as s')
            ->leftJoin('users as u', 'u.id', '=', 's.seller_id')
            ->whereNotNull('s.seller_id')
            ->whereRaw("UPPER(TRIM(COALESCE(u.name, ''))) NOT IN ('VENTAS MOSTRADOR', 'USUARIO PREDETERMINADO')");
        $this->applyDateRanges($advisorsBase, $ranges);


        $advisors = (clone $advisorsBase)
            ->selectRaw("
                s.seller_id as user_id,
                COALESCE(NULLIF(TRIM(u.name), ''), CONCAT('Advisor ', s.seller_id)) as advisor,
                u.codigo_vendedor as seller_code,
                COALESCE(SUM(s.value_usd), 0) as total_usd,
                COALESCE(SUM(s.quantity), 0) as units,
                COUNT(DISTINCT COALESCE(NULLIF(s.folio, ''), CONCAT('row-', s.id))) as trx
            ")
            ->groupBy('s.seller_id', 'u.name', 'u.codigo_vendedor')
            ->havingRaw('COALESCE(SUM(s.value_usd), 0) <> 0')
            ->orderByDesc('total_usd')
            ->get()
            ->map(function ($row) {
                $sales = (float) ($row->total_usd ?? 0);
                $trx = (int) ($row->trx ?? 0);
                $units = (float) ($row->units ?? 0);

                return [
                    'user_id' => (int) $row->user_id,
                    'advisor' => $row->advisor,
                    'seller_code' => $row->seller_code,
                    'total_usd' => round($sales, 2),
                    'trx' => $trx,
                    'tkt_usd' => $trx > 0 ? round($sales / $trx, 2) : 0,
                    'units' => round($units, 2),
                    'units_per_ticket' => $trx > 0 ? round($units / $trx, 2) : 0,
                ];
            })
            ->values();

        $requestedUserId = (int) $request->query('user_id', $request->input('user_id', 0));
        $selectedAdvisor = $advisors->firstWhere('user_id', $requestedUserId) ?: $advisors->first();
        $userId = (int) ($selectedAdvisor['user_id'] ?? 0);

        if (!$userId) {
            return response()->json([
                'budgets' => $allBudgets,
                'filters' => ['budget_ids' => $selectedBudgets->pluck('id')->all(), 'user_id' => null],
                'advisors' => $advisors,
                'selected_advisor' => null,
                'totals' => $this->emptyAdvisorAnalyticsTotals(),
                'monthly' => [],
                'daily' => [],
                'categories' => [],
                'kpi_mix' => [],
            ]);
        }

        $rangeStart = $selectedBudgets->min('start_date');
        $rangeEnd = $selectedBudgets->max('end_date');
        $budgetByDate = $this->budgetDailyByDate($rangeStart, $rangeEnd);
        $activeByDay = (clone $advisorsBase)
            ->selectRaw("DATE(s.sale_date) as day_date, COUNT(DISTINCT s.seller_id) as advisors_count")
            ->groupBy('day_date')
            ->pluck('advisors_count', 'day_date')
            ->all();

        $selectedBase = $this->budgetDB()->table('sales as s')
            ->leftJoin('users as u', 'u.id', '=', 's.seller_id')
            ->where('s.seller_id', $userId);
        $this->applyDateRanges($selectedBase, $ranges);


        $dailyRaw = (clone $selectedBase)
            ->selectRaw("
                DATE(s.sale_date) as day_date,
                COALESCE(SUM(s.value_usd), 0) as sales_usd,
                COALESCE(SUM(s.quantity), 0) as units,
                COUNT(DISTINCT COALESCE(NULLIF(s.folio, ''), CONCAT('row-', s.id))) as trx
            ")
            ->groupBy('day_date')
            ->get()
            ->keyBy('day_date');

        $rawDaily = [];
        $targetPoolByMonth = [];
        foreach ($selectedBudgets as $budget) {
            $cursor = new \DateTimeImmutable($budget['start_date']);
            $end = new \DateTimeImmutable($budget['end_date']);

            while ($cursor <= $end) {
                $dayDate = $cursor->format('Y-m-d');
                $row = $dailyRaw->get($dayDate);
                $sales = (float) ($row->sales_usd ?? 0);
                $trx = (int) ($row->trx ?? 0);
                $units = (float) ($row->units ?? 0);
                $activeCount = (int) ($activeByDay[$dayDate] ?? $advisors->count());
                $activeAdvisors = max(1, $activeCount);
                $estimatedTarget = round(((float) ($budgetByDate[$dayDate] ?? 0)) / $activeAdvisors, 2);
                $monthKey = $cursor->format('Y-m');
                $targetPoolByMonth[$monthKey] = ($targetPoolByMonth[$monthKey] ?? 0) + $estimatedTarget;

                if ($sales > 0) {
                    $rawDaily[] = [
                        'date' => $dayDate,
                        'day' => (int) $cursor->format('j'),
                        'month_key' => $monthKey,
                        'label' => $cursor->format('d/m'),
                        'sales_usd' => round($sales, 2),
                        'target_usd' => 0,
                        'compliance_pct' => 0,
                        'trx' => $trx,
                        'tkt_usd' => 0,
                        'units' => round($units, 2),
                        'units_per_ticket' => 0,
                        'rolled_days' => 1,
                    ];
                }

                $cursor = $cursor->modify('+1 day');
            }
        }

        $nonZeroSales = array_values(array_filter(array_column($rawDaily, 'sales_usd'), fn ($value) => (float) $value > 0));
        sort($nonZeroSales);
        $middle = (int) floor(count($nonZeroSales) / 2);
        $medianSales = count($nonZeroSales) === 0
            ? 0
            : (count($nonZeroSales) % 2 === 0
                ? (((float) $nonZeroSales[$middle - 1] + (float) $nonZeroSales[$middle]) / 2)
                : (float) $nonZeroSales[$middle]);
        $minimumWorkedSales = max(100, $medianSales * 0.2);

        $daily = [];
        foreach ($rawDaily as $row) {
            $isTinyDay = $medianSales > 0 && $row['sales_usd'] < $minimumWorkedSales;
            $lastIndex = count($daily) - 1;

            if ($isTinyDay && $lastIndex >= 0) {
                $daily[$lastIndex]['sales_usd'] = round($daily[$lastIndex]['sales_usd'] + $row['sales_usd'], 2);
                $daily[$lastIndex]['trx'] += $row['trx'];
                $daily[$lastIndex]['units'] = round($daily[$lastIndex]['units'] + $row['units'], 2);
                $daily[$lastIndex]['rolled_days'] = ($daily[$lastIndex]['rolled_days'] ?? 1) + 1;
                continue;
            }

            $daily[] = $row;
        }

        $workedDaysByMonth = [];
        foreach ($daily as $row) {
            $workedDaysByMonth[$row['month_key']] = ($workedDaysByMonth[$row['month_key']] ?? 0) + 1;
        }

        foreach ($daily as $index => $row) {
            $workedDays = max(1, (int) ($workedDaysByMonth[$row['month_key']] ?? 1));
            $target = round(((float) ($targetPoolByMonth[$row['month_key']] ?? 0)) / $workedDays, 2);
            $sales = (float) $row['sales_usd'];
            $trx = (int) $row['trx'];
            $units = (float) $row['units'];

            $daily[$index]['target_usd'] = $target;
            $daily[$index]['compliance_pct'] = $target > 0 ? round(($sales / $target) * 100, 1) : 0;
            $daily[$index]['tkt_usd'] = $trx > 0 ? round($sales / $trx, 2) : 0;
            $daily[$index]['units_per_ticket'] = $trx > 0 ? round($units / $trx, 2) : 0;
        }

        $monthly = $selectedBudgets->map(function ($budget) use ($daily) {
            $monthRows = array_values(array_filter($daily, fn ($row) => $row['date'] >= $budget['start_date'] && $row['date'] <= $budget['end_date']));
            $sales = array_sum(array_column($monthRows, 'sales_usd'));
            $target = array_sum(array_column($monthRows, 'target_usd'));
            $trx = array_sum(array_column($monthRows, 'trx'));
            $units = array_sum(array_column($monthRows, 'units'));

            return [
                'budget_id' => (int) $budget['id'],
                'month' => substr($budget['start_date'], 0, 7),
                'name' => $budget['name'],
                'sales_usd' => round($sales, 2),
                'target_usd' => round($target, 2),
                'compliance_pct' => $target > 0 ? round(($sales / $target) * 100, 1) : 0,
                'trx' => (int) $trx,
                'tkt_usd' => $trx > 0 ? round($sales / $trx, 2) : 0,
                'units' => round($units, 2),
                'units_per_ticket' => $trx > 0 ? round($units / $trx, 2) : 0,
            ];
        })->values();

        $totalSales = array_sum(array_column($daily, 'sales_usd'));
        $totalTarget = array_sum(array_column($daily, 'target_usd'));
        $totalTrx = array_sum(array_column($daily, 'trx'));
        $totalUnits = array_sum(array_column($daily, 'units'));

        $categories = (clone $selectedBase)
            ->leftJoin('products as p', 'p.id', '=', 's.product_id')
            ->selectRaw("
                COALESCE(NULLIF(TRIM(p.classification_desc), ''), NULLIF(TRIM(p.classification), ''), 'Sin categoria') as category,
                COALESCE(SUM(s.value_usd), 0) as sales_usd,
                COALESCE(SUM(s.quantity), 0) as units,
                COUNT(DISTINCT COALESCE(NULLIF(s.folio, ''), CONCAT('row-', s.id))) as trx
            ")
            ->groupBy('category')
            ->orderByDesc('sales_usd')
            ->limit(12)
            ->get()
            ->map(function ($row) use ($totalSales, $totalTrx) {
                $sales = (float) ($row->sales_usd ?? 0);
                $trx = (int) ($row->trx ?? 0);
                $units = (float) ($row->units ?? 0);

                return [
                    'category' => $row->category,
                    'sales_usd' => round($sales, 2),
                    'pct' => $totalSales > 0 ? round(($sales / $totalSales) * 100, 1) : 0,
                    'trx' => $trx,
                    'trx_pct' => $totalTrx > 0 ? round(($trx / $totalTrx) * 100, 1) : 0,
                    'tkt_usd' => $trx > 0 ? round($sales / $trx, 2) : 0,
                    'units' => round($units, 2),
                    'units_per_ticket' => $trx > 0 ? round($units / $trx, 2) : 0,
                ];
            })
            ->values();

        return response()->json([
            'budgets' => $allBudgets,
            'filters' => ['budget_ids' => $selectedBudgets->pluck('id')->all(), 'user_id' => $userId],
            'advisors' => $advisors,
            'selected_advisor' => $selectedAdvisor,
            'totals' => [
                'sales_usd' => round($totalSales, 2),
                'target_usd' => round($totalTarget, 2),
                'compliance_pct' => $totalTarget > 0 ? round(($totalSales / $totalTarget) * 100, 1) : 0,
                'trx' => (int) $totalTrx,
                'tkt_usd' => $totalTrx > 0 ? round($totalSales / $totalTrx, 2) : 0,
                'units' => round($totalUnits, 2),
                'units_per_ticket' => $totalTrx > 0 ? round($totalUnits / $totalTrx, 2) : 0,
                'days_with_sales' => count(array_filter($daily, fn ($row) => $row['sales_usd'] > 0)),
            ],
            'monthly' => $monthly,
            'daily' => $daily,
            'categories' => $categories,
            'kpi_mix' => [
                ['label' => 'Venta', 'value' => round($totalSales, 2), 'pct' => 100],
                ['label' => 'Meta estimada', 'value' => round($totalTarget, 2), 'pct' => $totalSales > 0 ? round(($totalTarget / $totalSales) * 100, 1) : 0],
                ['label' => 'Tickets', 'value' => (int) $totalTrx, 'pct' => 0],
                ['label' => 'Ticket promedio', 'value' => $totalTrx > 0 ? round($totalSales / $totalTrx, 2) : 0, 'pct' => 0],
            ],
        ]);
    }

    public function inventoryMonitoring(Request $request, InventoryReportService $service)
    {
        $search = $request->get('search');
        $storeIds = $request->input('store_ids', []);
        if (!is_array($storeIds)) {
            $storeIds = [$storeIds];
        }
        $storeIds = collect($storeIds)
            ->filter(fn ($value) => $value !== null && $value !== '')
            ->map(fn ($value) => (int) $value)
            ->unique()
            ->values()
            ->all();
        $asOfDate = $request->input('as_of_date');
        $maxMonths = filter_var($request->input('max_months', InventoryReportService::DEFAULT_MAX_MONTHS), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);

        return response()->json([
            'generated_at' => now()->toISOString(),
            'rows' => $service->getReport($search, $storeIds, $asOfDate, min($maxMonths ?: InventoryReportService::DEFAULT_MAX_MONTHS, InventoryReportService::MAX_ALLOWED_MONTHS)),
        ]);
    }

    public function inventoryMonitoringStores(InventoryReportService $service)
    {
        return response()->json($service->getStores());
    }

    public function advisorSalesWhatsappPreview(Request $request, AdvisorSalesWhatsappImageService $imageService)
    {
        $report = $this->advisorSalesReportData($request);

        return response($imageService->make($report), 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => 'inline; filename="ventas-asesores-whatsapp.png"',
        ]);
    }

    public function sendAdvisorSalesWhatsappReport(
        Request $request,
        AdvisorSalesWhatsappImageService $imageService,
        WhatsappNumberReportSender $sender
    ) {
        $report = $this->advisorSalesReportData($request);
        $caption = sprintf('Advisor Sales - %s', $report['date']);
        $result = $sender->sendImage($imageService->make($report), $caption);

        return response()->json([
            'ok' => true,
            'message' => 'Reporte de ventas por asesor enviado a WhatsApp.',
            'whatsapp' => $result,
        ]);
    }

    public function queueAdvisorSalesWhatsappReport(Request $request, WhatsappReportJobService $jobs)
    {
        $date = $request->query('date', $request->input('date', $this->defaultVisualizationDate()));
        $date = (new \DateTimeImmutable((string) $date))->format('Y-m-d');
        $job = $jobs->enqueue('advisor_sales', $date);

        return response()->json([
            'ok' => true,
            'message' => 'Reporte de ventas por asesor encolado para WhatsApp.',
            'job' => [
                'id' => $job->id,
                'type' => $job->type,
                'status' => $job->status,
                'report_date' => optional($job->report_date)->toDateString(),
            ],
        ]);
    }

    public function dailyWhatsappReportData(Request $request): array
    {
        $today = now('America/Bogota')->toDateString();
        $date = $request->query('date', $request->input('date', $today));
        $requestedStartDate = $request->query('start_date', $request->input('start_date'));
        $requestedEndDate = $request->query('end_date', $request->input('end_date'));

        if ($requestedEndDate !== null && $requestedEndDate !== '') {
            $date = $requestedEndDate;
        }

        $date = (new \DateTimeImmutable((string) $date))->format('Y-m-d');

        $budget = $this->budgetDB()->table('budgets')
            ->where('start_date', '<=', $date)
            ->where('end_date', '>=', $date)
            ->orderByDesc('start_date')
            ->first();

        if (!$budget) {
            abort(422, 'No hay presupuesto activo para la fecha seleccionada.');
        }

        $pdvs = $this->normalizePdvs($request) ?: self::WHATSAPP_DAILY_PDVS;
        $rangeStart = $requestedStartDate !== null && $requestedStartDate !== ''
            ? (new \DateTimeImmutable((string) $requestedStartDate))->format('Y-m-d')
            : (new \DateTimeImmutable((string) $budget->start_date))->format('Y-m-d');

        if ($rangeStart > $date) {
            [$rangeStart, $date] = [$date, $rangeStart];
        }

        $dailyRequest = Request::create($request->path(), 'GET', [
            'budget_id' => $budget->id,
            'start_date' => $rangeStart,
            'end_date' => $date,
            'pdvs' => $pdvs,
        ]);

        $report = $this->cashRegisterClosure($dailyRequest)->getData(true);
        $report['sales_data_updated_at'] = $this->salesDataUpdatedAtForDate($date, $pdvs);

        return $report;
    }

    public function storeSalesReportData(Request $request): array
    {
        $date = $request->query('date', $request->input('date', $this->defaultVisualizationDate()));
        $startDate = $request->query('start_date', $request->input('start_date'));
        $endDate = $request->query('end_date', $request->input('end_date'));

        if ($startDate !== null && $startDate !== '' && $endDate !== null && $endDate !== '') {
            $startDate = (new \DateTimeImmutable((string) $startDate))->format('Y-m-d');
            $endDate = (new \DateTimeImmutable((string) $endDate))->format('Y-m-d');

            if ($startDate > $endDate) {
                [$startDate, $endDate] = [$endDate, $startDate];
            }
        } else {
            $date = (new \DateTimeImmutable((string) $date))->format('Y-m-d');
            $startDate = $date;
            $endDate = $date;
        }

        $importBatchId = $request->query('import_batch_id', $request->input('import_batch_id'));
        $storeMap = [
            'COLS2' => 'MDE DE ARRIVALS',
            'COLS1' => 'MDE DE DEPARTURES',
        ];

        $base = $this->budgetDB()->table('sales as s')
            ->whereBetween('s.sale_date', [$startDate, $endDate])
            ->whereIn('s.pdv', array_keys($storeMap));

        if ($importBatchId !== null && $importBatchId !== '') {
            $base->where('s.import_batch_id', (int) $importBatchId);
        }

        
        $rows = (clone $base)
            ->selectRaw("
                s.pdv,
                COALESCE(SUM(s.value_usd), 0) as total_usd,
                COALESCE(SUM(s.quantity), 0) as units,
                COUNT(DISTINCT COALESCE(NULLIF(s.folio, ''), CONCAT('row-', s.id))) as trx
            ")
            ->groupBy('s.pdv')
            ->get()
            ->keyBy('pdv');

        $stores = [];
        foreach ($storeMap as $code => $label) {
            $row = $rows->get($code);
            $sales = (float) ($row->total_usd ?? 0);
            $trx = (int) ($row->trx ?? 0);
            $units = (float) ($row->units ?? 0);

            $stores[] = [
                'code' => $code,
                'label' => $label,
                'total_usd' => round($sales, 2),
                'trx' => $trx,
                'tkt_usd' => $trx > 0 ? round($sales / $trx, 2) : 0,
                'units' => round($units, 2),
                'units_per_ticket' => $trx > 0 ? round($units / $trx, 2) : 0,
            ];
        }

        $totalSales = array_sum(array_column($stores, 'total_usd'));
        $totalTrx = array_sum(array_column($stores, 'trx'));
        $totalUnits = array_sum(array_column($stores, 'units'));
        $meta = round((float) array_sum($this->budgetDailyByDate($startDate, $endDate)), 2);
        $monthStart = (new \DateTimeImmutable($endDate))->modify('first day of this month')->format('Y-m-d');
        $monthSales = (float) $this->budgetDB()->table('sales as s')
            ->whereBetween('s.sale_date', [$monthStart, $endDate])
            ->whereIn('s.pdv', array_keys($storeMap))
            ->sum(DB::raw('COALESCE(s.value_usd, 0)'));
        $dateLabel = $startDate === $endDate
            ? $this->dateLabel($endDate)
            : $this->dateLabel($startDate) . ' hasta ' . $this->dateLabel($endDate);

        return [
            'date' => $endDate,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'date_label' => $dateLabel,
            'stores' => $stores,
            'totals' => [
                'label' => 'Global',
                'total_usd' => round($totalSales, 2),
                'trx' => $totalTrx,
                'tkt_usd' => $totalTrx > 0 ? round($totalSales / $totalTrx, 2) : 0,
                'units' => round($totalUnits, 2),
                'units_per_ticket' => $totalTrx > 0 ? round($totalUnits / $totalTrx, 2) : 0,
            ],
            'meta_usd' => $meta,
            'month_sales_usd' => round($monthSales, 2),
            'compliance_pct' => $meta > 0 ? round(($totalSales / $meta) * 100, 2) : 0,
            'sales_data_updated_at' => $this->salesDataUpdatedAtFromQuery($base),
            'import_batch_id' => $importBatchId !== null && $importBatchId !== '' ? (int) $importBatchId : null,
        ];
    }

    public function advisorSalesReportData(Request $request): array
    {
        $date = $request->query('date', $request->input('date', $this->defaultVisualizationDate()));
        $startDate = $request->query('start_date', $request->input('start_date'));
        $endDate = $request->query('end_date', $request->input('end_date'));

        $base = $this->budgetDB()->table('sales as s')
            ->leftJoin('users as u', 'u.id', '=', 's.seller_id')
            ->whereNotNull('s.seller_id')
            ->whereRaw("UPPER(TRIM(COALESCE(u.name, ''))) NOT IN ('VENTAS MOSTRADOR', 'USUARIO PREDETERMINADO')");

        if ($startDate !== null && $startDate !== '' && $endDate !== null && $endDate !== '') {
            $startDate = (new \DateTimeImmutable((string) $startDate))->format('Y-m-d');
            $endDate = (new \DateTimeImmutable((string) $endDate))->format('Y-m-d');

            if ($startDate > $endDate) {
                [$startDate, $endDate] = [$endDate, $startDate];
            }

            $base->whereBetween('s.sale_date', [$startDate, $endDate]);
            $date = $endDate;
        } else {
            $date = (new \DateTimeImmutable((string) $date))->format('Y-m-d');
            $startDate = $date;
            $endDate = $date;

            $base->whereDate('s.sale_date', $date);
        }

        $advisors = (clone $base)
            ->selectRaw("
                s.seller_id as user_id,
                COALESCE(NULLIF(TRIM(u.name), ''), CONCAT('Advisor ', s.seller_id)) as advisor,
                u.codigo_vendedor as seller_code,
                COALESCE(SUM(s.value_usd), 0) as total_usd,
                COALESCE(SUM(s.quantity), 0) as units,
                COUNT(DISTINCT COALESCE(NULLIF(s.folio, ''), CONCAT('row-', s.id))) as trx
            ")
            ->groupBy('s.seller_id', 'u.name', 'u.codigo_vendedor')
            ->havingRaw('COALESCE(SUM(s.value_usd), 0) <> 0')
            ->orderByDesc('total_usd')
            ->get()
            ->map(function ($row) {
                $sales = (float) ($row->total_usd ?? 0);
                $trx = (int) ($row->trx ?? 0);
                $units = (float) ($row->units ?? 0);

                return [
                    'user_id' => (int) $row->user_id,
                    'advisor' => $row->advisor,
                    'seller_code' => $row->seller_code,
                    'total_usd' => round($sales, 2),
                    'trx' => $trx,
                    'tkt_usd' => $trx > 0 ? round($sales / $trx, 2) : 0,
                    'units' => round($units, 2),
                    'units_per_ticket' => $trx > 0 ? round($units / $trx, 2) : 0,
                ];
            })
            ->values()
            ->all();

        $totalSales = array_sum(array_column($advisors, 'total_usd'));
        $totalTrx = array_sum(array_column($advisors, 'trx'));
        $totalUnits = array_sum(array_column($advisors, 'units'));

        return [
            'date' => $date,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'date_label' => $startDate === $endDate
                ? $this->dateLabel($endDate)
                : $this->dateLabel($startDate) . ' hasta ' . $this->dateLabel($endDate),
            'advisors' => $advisors,
            'totals' => [
                'label' => 'Total advisors',
                'total_usd' => round($totalSales, 2),
                'trx' => $totalTrx,
                'tkt_usd' => $totalTrx > 0 ? round($totalSales / $totalTrx, 2) : 0,
                'units' => round($totalUnits, 2),
                'units_per_ticket' => $totalTrx > 0 ? round($totalUnits / $totalTrx, 2) : 0,
                'advisors_count' => count($advisors),
            ],
            'sales_data_updated_at' => $this->salesDataUpdatedAtFromQuery($base),
        ];
    }

    protected function salesDataUpdatedAtForDate(string $date, array $pdvs = []): ?array
    {
        $query = $this->budgetDB()->table('sales as s')
            ->whereDate('s.sale_date', $date)
            ->when(!empty($pdvs), fn ($q) => $q->whereIn('s.pdv', $pdvs));



        return $this->salesDataUpdatedAtFromQuery($query);
    }

    protected function salesDataUpdatedAtFromQuery($query): ?array
    {
        $value = (clone $query)->max(DB::raw("COALESCE(s.sale_datetime, CONCAT(s.sale_date, ' ', COALESCE(s.hora, '00:00:00')))"));

        if (!$value) {
            return null;
        }

        $value = (new \DateTimeImmutable((string) $value))->format('Y-m-d H:i:s');

        return [
            'value' => $value,
            'label' => $this->salesDataUpdatedAtLabel($value),
        ];
    }

    protected function salesDataUpdatedAtLabel(string $value): string
    {
        try {
            $date = new \DateTimeImmutable($value);
        } catch (\Throwable) {
            return 'Actualizado: ' . $value;
        }

        $meridiem = $date->format('A') === 'AM' ? 'a. m.' : 'p. m.';

        return sprintf(
            'Actualizado: %s %s:%s %s',
            $date->format('d/m/Y'),
            $date->format('g'),
            $date->format('i'),
            $meridiem
        );
    }

    protected function dateLabel(string $value): string
    {
        try {
            return (new \DateTimeImmutable($value))->format('d/m/Y');
        } catch (\Throwable) {
            return $value;
        }
    }

    protected function normalizePdvs(Request $request): array
    {
        $raw = $request->query('pdvs', $request->query('pdv', []));

        if (is_string($raw)) {
            $raw = explode(',', $raw);
        }

        if (!is_array($raw)) {
            return [];
        }

        return collect($raw)
            ->map(fn ($item) => trim((string) $item))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    protected function normalizeIds($raw): array
    {
        if (is_string($raw)) {
            $raw = explode(',', $raw);
        }

        if (!is_array($raw)) {
            return [];
        }

        return collect($raw)
            ->map(fn ($item) => (int) $item)
            ->filter(fn ($item) => $item > 0)
            ->unique()
            ->values()
            ->all();
    }

    protected function applyDateRanges($query, array $ranges): void
    {
        $query->where(function ($q) use ($ranges) {
            foreach ($ranges as $range) {
                $q->orWhereBetween('s.sale_date', [$range['start'], $range['end']]);
            }
        });
    }

    protected function emptyAdvisorAnalyticsTotals(): array
    {
        return [
            'sales_usd' => 0,
            'target_usd' => 0,
            'compliance_pct' => 0,
            'trx' => 0,
            'tkt_usd' => 0,
            'units' => 0,
            'units_per_ticket' => 0,
            'days_with_sales' => 0,
        ];
    }

    protected function excludeGpwCategory($query): void
    {
        $query->whereNotExists(function ($q) {
            $q->selectRaw('1')
                ->from('products as px')
                ->whereColumn('px.id', 's.product_id')
                ->where(function ($qq) {
                    $qq->whereRaw("UPPER(TRIM(COALESCE(px.classification, ''))) = '98'")
                        ->orWhereRaw("UPPER(TRIM(COALESCE(px.classification_desc, ''))) = 'GPW'");
                });
        });
    }

    protected function availableDateRange(): array
    {
        $budgetStart = $this->budgetDB()->table('budgets')->min('start_date');
        $budgetEnd = $this->budgetDB()->table('budgets')->max('end_date');
        $salesStart = $this->budgetDB()->table('sales')->min('sale_date');
        $salesEnd = $this->budgetDB()->table('sales')->max('sale_date');

        $startCandidates = array_filter([$budgetStart, $salesStart]);
        $endCandidates = array_filter([$budgetEnd, $salesEnd]);

        return [
            'start' => $startCandidates ? (new \DateTimeImmutable((string) min($startCandidates)))->format('Y-m-d') : now('America/Bogota')->toDateString(),
            'end' => $endCandidates ? (new \DateTimeImmutable((string) max($endCandidates)))->format('Y-m-d') : now('America/Bogota')->toDateString(),
        ];
    }

    protected function budgetDailyByDate(string $rangeStart, string $rangeEnd): array
    {
        $rows = $this->budgetDB()->table('budgets')
            ->where('start_date', '<=', $rangeEnd)
            ->where('end_date', '>=', $rangeStart)
            ->select('target_amount', 'start_date', 'end_date')
            ->get();

        $budgetByDate = [];

        foreach ($rows as $row) {
            $budgetStart = new \DateTimeImmutable((string) $row->start_date);
            $budgetEnd = new \DateTimeImmutable((string) $row->end_date);
            $days = $budgetStart->diff($budgetEnd)->days + 1;
            $daily = $days > 0 ? ((float) $row->target_amount / $days) : 0;

            $overlapStart = max($budgetStart->format('Y-m-d'), $rangeStart);
            $overlapEnd = min($budgetEnd->format('Y-m-d'), $rangeEnd);
            $cursor = new \DateTimeImmutable($overlapStart);
            $end = new \DateTimeImmutable($overlapEnd);

            while ($cursor <= $end) {
                $budgetByDate[$cursor->format('Y-m-d')] = ($budgetByDate[$cursor->format('Y-m-d')] ?? 0) + $daily;
                $cursor = $cursor->modify('+1 day');
            }
        }

        return $budgetByDate;
    }

    protected function defaultVisualizationDate(): string
    {
        $latestSaleDate = $this->budgetDB()->table('sales as s')
            ->whereExists(function ($q) {
                $q->selectRaw('1')
                    ->from('budgets as b')
                    ->whereColumn('b.start_date', '<=', 's.sale_date')
                    ->whereColumn('b.end_date', '>=', 's.sale_date');
            })
            ->max('s.sale_date');

        if ($latestSaleDate) {
            return (new \DateTimeImmutable((string) $latestSaleDate))->format('Y-m-d');
        }

        $latestBudgetEnd = $this->budgetDB()->table('budgets')->max('end_date');

        if ($latestBudgetEnd) {
            return (new \DateTimeImmutable((string) $latestBudgetEnd))->format('Y-m-d');
        }

        return now('America/Bogota')->toDateString();
    }
}
