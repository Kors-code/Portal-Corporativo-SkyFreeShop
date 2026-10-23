<?php
require '/var/www/skyfree/vendor/autoload.php';
$app = require '/var/www/skyfree/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$request = Illuminate\Http\Request::create('https://skyfreeshopdutyfree.com/welcome');
$request->setLaravelSession($app['session']->driver());
$app->instance('request', $request);
Illuminate\Support\Facades\Facade::clearResolvedInstance('request');
$user = new class extends App\Models\User {
    public function getAllPermissions()
    {
        return collect([(object) ['name' => 'portal.view'], (object) ['name' => 'commissions.user.view']]);
    }
};
$user->setRawAttributes(['name' => 'Verificación de despliegue', 'role' => 'asesor']);
$app['auth']->guard()->setUser($user);
$html = (new App\Http\Controllers\ShowInicioController())->showWelcome()->render();
foreach (['id="root"', 'name="viewport"', 'commissions.user.view', 'index-DkfO2Uas.js', 'index-CoV_7ltY.css'] as $expected) {
    if (!str_contains($html, $expected)) {
        throw new RuntimeException('Missing expected presentation output: '.$expected);
    }
}
echo "WELCOME_RENDER_OK authenticated in-memory fixture; no user records changed\n";
