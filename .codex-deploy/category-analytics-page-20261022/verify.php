<?php
require '/var/www/skyfree/vendor/autoload.php';
$app = require '/var/www/skyfree/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (!in_array('--live', $argv, true)) require __DIR__.'/VisualizationController.php';
function check($condition, $message) { if (!$condition) throw new RuntimeException($message); }
$controller = new App\Http\Controllers\Api\VisualizationController;
$result = $controller->categoryAnalytics(Illuminate\Http\Request::create('/'))->getData(true);
check(count($result['budgets']) > 0, 'Budget options');
check(count($result['projection']['rows']) >= 20, 'Both store categories');
check($result['projection']['elapsed_days'] > 0, 'Projection date');
$id = $result['filters']['budget_id'];
$single = $controller->categoryAnalytics(Illuminate\Http\Request::create('/', 'GET', ['budget_id'=>$id,'pdvs'=>['COLS1'],'as_of'=>'2026-10-10']))->getData(true);
check($single['projection']['as_of'] === '2026-10-10', 'Cutoff filter');
check(array_unique(array_column($single['projection']['rows'],'pdv')) === ['COLS1'], 'Store filter');
foreach (['pdvs'=>['INVALID'], 'as_of'=>'invalid', 'budget_id'=>99999999] as $field=>$value) {
    try { $controller->categoryAnalytics(Illuminate\Http\Request::create('/', 'GET', [$field=>$value])); }
    catch (Illuminate\Validation\ValidationException $e) { continue; }
    throw new RuntimeException('Invalid input accepted: '.$field);
}
$closure = $controller->cashRegisterClosure(Illuminate\Http\Request::create('/', 'GET', ['budget_id'=>$id]))->getData(true);
check(!array_key_exists('category_projection', $closure), 'Projection removed from cash closure');
if (in_array('--live', $argv, true)) {
    foreach (['/api/v1/visualizaciones/categorias-analytics','/panel/visualizaciones/categorias-analytics'] as $path) {
        $route = app('router')->getRoutes()->match(Illuminate\Http\Request::create($path));
        check(in_array('permission:visualizations.view', $route->gatherMiddleware(), true), 'Protected route '.$path);
    }
    $user = new class extends App\Models\User {
        public function hasPermission($permission) { return $permission === 'visualizations.view'; }
        public function getAllPermissions() { return collect([(object)['name'=>'visualizations.view']]); }
    };
    $user->setRawAttributes(['id'=>0,'name'=>'Deployment verification','role'=>'super_admin']);
    config(['session.driver'=>'array']);
    $app['auth']->guard()->setUser($user);
    $request = Illuminate\Http\Request::create('https://skyfreeshopdutyfree.com/panel/visualizaciones/categorias-analytics');
    $response = $app->make(Illuminate\Contracts\Http\Kernel::class)->handle($request);
    check($response->getStatusCode() === 200, 'Authenticated analytics page');
    $manifest = json_decode(file_get_contents('/var/www/skyfree/public/react/.vite/manifest.json'), true);
    check(str_contains($response->getContent(), $manifest['index.html']['file']), 'Page serves new frontend');
}
echo json_encode(['status'=>'ANALYTICS_VERIFY_OK','rows'=>count($result['projection']['rows']),
    'as_of'=>$result['projection']['as_of'],'budget_id'=>$id,'cash_closure_projection_removed'=>true], JSON_PRETTY_PRINT),PHP_EOL;
