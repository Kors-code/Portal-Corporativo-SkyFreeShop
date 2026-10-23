<?php
require '/var/www/skyfree/vendor/autoload.php';
$app = require '/var/www/skyfree/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$route = app('router')->getRoutes()->match(Illuminate\Http\Request::create('/api/v1/visualizaciones/daily-whatsapp/send-to-recipients', 'POST'));
if (!in_array('ensure.role:super_admin', $route->gatherMiddleware(), true)) {
    throw new RuntimeException('Send route is missing role protection');
}
$middleware = new App\Http\Middleware\EnsureRole;
foreach (['super_admin' => 200, 'lider' => 403, 'admin' => 403, 'asesor' => 403] as $role => $expected) {
    $user = new App\Models\User;
    $user->setRawAttributes(['id' => 0, 'role' => $role]);
    $app['auth']->guard()->setUser($user);
    try {
        $response = $middleware->handle(Illuminate\Http\Request::create('/'), fn () => response('authorized'), 'super_admin');
        $status = $response->getStatusCode();
    } catch (Symfony\Component\HttpKernel\Exception\HttpException $e) {
        $status = $e->getStatusCode();
    }
    if ($status !== $expected) throw new RuntimeException("Unexpected status for $role: $status");
    echo "ROLE_CHECK $role=$status\n";
}
echo "VERIFY_OK no messages sent; no user records changed\n";
