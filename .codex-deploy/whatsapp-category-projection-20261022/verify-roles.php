<?php
require '/var/www/skyfree/vendor/autoload.php';
$app = require '/var/www/skyfree/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$paths = [
    'ventas-tiendas/whatsapp/send', 'ventas-tiendas/whatsapp/queue',
    'ventas-asesores/whatsapp/send', 'ventas-asesores/whatsapp/queue',
    'daily-whatsapp/send', 'daily-whatsapp/queue', 'daily-whatsapp/send-to-recipients',
];
foreach ($paths as $path) {
    $route = app('router')->getRoutes()->match(Illuminate\Http\Request::create('/api/v1/visualizaciones/'.$path, 'POST'));
    if (!in_array('ensure.role:super_admin', $route->gatherMiddleware(), true)) throw new RuntimeException('Unprotected route '.$path);
}
$gate = new App\Http\Middleware\EnsureRole;
foreach (['super_admin'=>200, 'lider'=>403, 'admin'=>403, 'asesor'=>403] as $role=>$expected) {
    $user = new App\Models\User;
    $user->setRawAttributes(['id'=>0,'role'=>$role]);
    $app['auth']->guard()->setUser($user);
    try {
        $status = $gate->handle(Illuminate\Http\Request::create('/'), fn () => response('allowed'), 'super_admin')->getStatusCode();
    } catch (Symfony\Component\HttpKernel\Exception\HttpException $e) { $status = $e->getStatusCode(); }
    if ($status !== $expected) throw new RuntimeException('Unexpected role result '.$role);
}
echo "ROLES_VERIFY_OK 7 manual send/queue routes protected; super_admin allowed; lider/admin/asesor denied; no messages sent\n";
