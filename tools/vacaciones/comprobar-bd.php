<?php
// Solo SELECT 1. No imprime nombres fisicos, usuarios, contrasenas ni excepciones.
// Uso: sudo -u www-data php comprobar-bd.php /var/www/skyfree
$base = $argv[1] ?? '';
if (!$base || !is_file($base . '/artisan') || !is_file($base . '/vendor/autoload.php')) {
    fwrite(STDERR, "Uso: php comprobar-bd.php /ruta/que/contiene/artisan\n");
    exit(2);
}
try {
    require $base . '/vendor/autoload.php';
    $app = require $base . '/bootstrap/app.php';
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
} catch (Throwable $e) {
    fwrite(STDERR, "FAIL: Laravel no pudo iniciar. Revisar rutas, dependencias y permisos.\n");
    exit(1);
}
$failed = false;
foreach (['mysql', 'budget', 'mysql_personal'] as $name) {
    try {
        $app->make('db')->connection($name)->select('SELECT 1');
        echo "$name: OK\n";
    } catch (Throwable $e) {
        echo "$name: FAIL (revisar configuracion y logs con el responsable)\n";
        $failed = true;
    }
}
exit($failed ? 1 : 0);
