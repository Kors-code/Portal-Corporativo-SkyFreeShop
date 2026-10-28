<?php
require '/var/www/skyfree/vendor/autoload.php';
$app = require '/var/www/skyfree/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
$data = json_decode(file_get_contents('/root/skyfree-perfiles-fotos-20261028-r2/access-before.json'), true, 512, JSON_THROW_ON_ERROR);
DB::transaction(function () use ($data) {
    foreach ($data['roles'] as $role) DB::table('roles')->updateOrInsert(['id' => $role['id']], $role);
    foreach ($data['users'] as $user) DB::table('users')->where('id', $user['id'])->update(['role' => $user['role'], 'role_id' => $user['role_id']]);
    DB::table('role_permissions')->delete();
    DB::table('user_permissions')->delete();
    foreach (['role_permissions','user_permissions'] as $table) foreach (array_chunk($data[$table], 500) as $chunk) DB::table($table)->insert($chunk);
});
echo "ACCESS_RESTORED\n";
