<?php
require '/var/www/skyfree/vendor/autoload.php';
$app = require '/var/www/skyfree/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\User;
use App\Services\RolePermissionPresetService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
$before = collect(json_decode(file_get_contents('/root/skyfree-perfiles-fotos-20261028-r2/access-before.json'), true)['users'])->keyBy('id');
$map = json_decode(file_get_contents('/root/skyfree-perfiles-fotos-20261028-r2/role-map.json'), true);
$presets = app(RolePermissionPresetService::class);
$failures = [];
foreach (User::all() as $user) {
    $old = $before[$user->id]['role'];
    $target = $map[$user->id] ?? (isset(config('access.profiles')[$old]) ? $old : 'administrativo');
    $expected = $presets->permissionIdsForRole($target);
    if ($old === 'adminpresupuesto') $expected = array_unique([...$expected, ...DB::table('permissions')->whereIn('name', config('access.budget_administration_permissions'))->pluck('id')->all()]);
    sort($expected);
    $actual = $user->getAllPermissions()->pluck('id')->all(); sort($actual);
    if ($user->role !== $target || $actual !== $expected) $failures[] = $user->id;
}
if ($failures) throw new RuntimeException('Unexpected role/permission assignments: '.implode(',', $failures));
if (!Schema::hasColumn('users','profile_photo_path')) throw new RuntimeException('Photo migration missing.');
foreach (['mysql','budget','mysql_personal'] as $connection) DB::connection($connection)->select('SELECT 1');
echo json_encode(['accounts_verified' => User::count(), 'roles' => DB::table('users')->selectRaw('role, COUNT(*) as count')->groupBy('role')->get(), 'budget_admin_exceptions' => $before->where('role','adminpresupuesto')->count(), 'photo_column' => true], JSON_PRETTY_PRINT)."\n";
