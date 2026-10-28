<?php
require '/var/www/skyfree/vendor/autoload.php';
$app = require '/var/www/skyfree/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
$path = '/root/skyfree-perfiles-fotos-20261028-r2/access-before.json';
if (file_exists($path)) throw new RuntimeException('Backup already exists; refusing overwrite.');
$data = ['users' => DB::table('users')->get(['id','role','role_id']), 'roles' => DB::table('roles')->get(), 'role_permissions' => DB::table('role_permissions')->get(), 'user_permissions' => DB::table('user_permissions')->get()];
file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
chmod($path, 0600);
echo 'ACCESS_BACKUP_OK users='.count($data['users'])."\n";
