<?php
require '/var/www/skyfree/vendor/autoload.php';
$app = require '/var/www/skyfree/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
config(['session.driver'=>'array','cache.default'=>'array']);
$checks = [
 ['super_admin','/panel/perfil',200],
 ['administrativo','/panel/perfil',200],
 ['cashier','/panel/CatalogMatchPage',200],
 ['cashier','/panel/budget',403],
 ['lider','/DisciplinaPositiva',200],
 ['lider','/Disciplinas',403],
 ['lider','/DisciplinasUsers',200],
 ['especializado','/api/v1/budget/me/specialist-sales?budget_id=23',200],
 ['degustador','/api/v1/budget/me/profiles',200],
];
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
foreach ($checks as [$role,$path,$expected]) {
    $user = User::where('role',$role)->firstOrFail();
    $app['session']->driver()->flush();
    Auth::guard('web')->setUser($user);
    $request = Request::create('https://skyfreeshopdutyfree.com'.$path,'GET');
    $request->headers->set('Accept', str_starts_with($path,'/api/') ? 'application/json' : 'text/html');
    $response = $kernel->handle($request);
    echo $role.' '.$path.' '.$response->getStatusCode().($response->isRedirect() ? ' '.$response->headers->get('Location') : '')."\n";
    if ($response->getStatusCode() !== $expected) throw new RuntimeException('Unexpected route response');
    $kernel->terminate($request,$response);
}
echo "ROLE_ROUTE_CHECKS_OK\n";
