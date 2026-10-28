<?php
require '/var/www/skyfree/vendor/autoload.php';
$app = require '/var/www/skyfree/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
config(['session.driver'=>'array','cache.default'=>'array']);
$user = App\Models\User::where('role','super_admin')->firstOrFail();
Illuminate\Support\Facades\Auth::guard('web')->setUser($user);
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
if (route('perfil', [], false) !== '/panel/perfil') throw new RuntimeException('Canonical route incorrect');
foreach (['/perfil','/users/ver_perfil','/panel/perfil'] as $path) {
    $request=Illuminate\Http\Request::create('https://skyfreeshopdutyfree.com'.$path,'GET');
    $response=$kernel->handle($request);
    if ($path === '/panel/perfil') {
        if ($response->getStatusCode() !== 200) throw new RuntimeException('Profile did not open');
    } elseif ($response->getStatusCode() !== 302 || $response->headers->get('Location') !== 'https://skyfreeshopdutyfree.com/panel/perfil') throw new RuntimeException('Legacy redirect incorrect');
    echo $path.' '.$response->getStatusCode()."\n";
    $kernel->terminate($request,$response);
}
echo "PROFILE_NAVIGATION_VERIFIED\n";
