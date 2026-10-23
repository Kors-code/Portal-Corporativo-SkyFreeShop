<?php
require '/var/www/skyfree/vendor/autoload.php';
$app = require '/var/www/skyfree/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (!in_array('--live', $argv, true)) {
    require __DIR__.'/CategorySalesProjectionService.php';
    require __DIR__.'/VisualizationController.php';
}
function check($condition, $message) { if (!$condition) throw new RuntimeException($message); }
$service = new App\Services\CategorySalesProjectionService;
check($service->project(1000, 2000, 10, 30)['projected_compliance_pct'] === 150.0, 'Forecast pace');
check($service->project(0, 2000, 10, 30)['projected_compliance_pct'] === 0.0, 'Zero sales');
check($service->project(1000, 0, 10, 30)['projected_compliance_pct'] === null, 'Zero target');
check($service->project(1000, null, 10, 30)['projected_compliance_pct'] === null, 'Missing target');
check($service->project(1000, 2000, 0, 30)['projected_sales_usd'] === null, 'No elapsed days');
check($service->project(1000, 2000, 30, 30)['projected_sales_usd'] === 1000.0, 'Closed period');
$db = Illuminate\Support\Facades\DB::connection('budget');
$budget = $db->table('budgets')->orderByDesc('start_date')->first();
$controller = new App\Http\Controllers\Api\VisualizationController;
$t0 = microtime(true);
$result = $controller->cashRegisterClosure(Illuminate\Http\Request::create('/', 'GET', ['budget_id' => $budget->id]))->getData(true);
$projection = $result['category_projection'];
check($projection['period_days'] === 31, 'October period');
check($projection['elapsed_days'] > 0 && $projection['elapsed_days'] <= 31, 'Elapsed days');
check(count($projection['rows']) >= 20, 'Category rows');
foreach (['COLS1', 'COLS2'] as $store) {
    $rows = array_values(array_filter($projection['rows'], fn ($r) => $r['pdv'] === $store));
    $actual = $db->table('sales as s')->leftJoin('products as p', 'p.id', '=', 's.product_id')
        ->where('s.pdv', $store)->whereBetween('s.sale_date', [$projection['start_date'], $projection['as_of']])
        ->whereRaw("COALESCE(TRIM(p.classification), '') NOT IN ('98', '098')")->sum('s.value_usd');
    check(abs(array_sum(array_column($rows, 'sales_usd')) - $actual) < 0.1, 'Sales reconciliation '.$store);
    foreach ($rows as $row) {
        $expected = $row['sales_usd'] / $projection['elapsed_days'] * $projection['period_days'];
        check(abs($expected - $row['projected_sales_usd']) < 0.1, 'Projection math');
    }
}
$single = $service->build($budget, $projection['as_of'], ['COLS1']);
check(count(array_unique(array_column($single['rows'], 'pdv'))) === 1, 'Store filter');
$past = $db->table('budgets')->where('end_date', '<', $budget->start_date)->orderByDesc('end_date')->first();
if ($past) {
    $closed = $service->build($past, $past->end_date, ['COLS1']);
    check($closed['elapsed_days'] === $closed['period_days'], 'Historical period');
}
check($service->build(null, '2026-10-22', [])['rows'] === [], 'Missing budget');
$early = $service->build($budget, '2026-09-30', ['COLS1']);
check($early['elapsed_days'] === 0 && $early['as_of'] === null, 'Before period');
echo json_encode(['status'=>'DATA_VERIFY_OK','duration_seconds'=>round(microtime(true)-$t0,2),
    'as_of'=>$projection['as_of'],'elapsed_days'=>$projection['elapsed_days'],'rows'=>count($projection['rows']),
    'sample'=>array_slice($projection['rows'],0,3)], JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE),PHP_EOL;
