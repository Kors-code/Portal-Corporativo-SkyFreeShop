<?php
require '/var/www/skyfree/vendor/autoload.php';
$app = require '/var/www/skyfree/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
echo json_encode([
    'roles' => DB::table('users')->selectRaw('role, COUNT(*) as count')->groupBy('role')->orderBy('role')->get(),
    'role_catalog' => DB::table('roles')->select('id', 'name')->get(),
    'role_permission_counts' => DB::table('role_permissions')->selectRaw('role_id, COUNT(*) as count')->groupBy('role_id')->get(),
    'permissions' => DB::table('permissions')->orderBy('name')->pluck('name'),
    'columns' => Schema::getColumnListing('users'),
    'migrations' => DB::table('migrations')->where('migration', 'like', '2026_10_28%')->pluck('migration'),
    'connections' => collect(['mysql', 'budget', 'mysql_personal'])->mapWithKeys(function ($name) {
        try { DB::connection($name)->select('SELECT 1'); return [$name => 'ok']; } catch (Throwable $e) { return [$name => 'failed']; }
    }),
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)."\n";
