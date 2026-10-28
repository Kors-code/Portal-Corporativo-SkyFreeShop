<?php

namespace App\Console\Commands;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\RolePermissionPresetService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ResetRoleAccess extends Command
{
    protected $signature = 'access:reset-role-bases {--apply : Apply the reviewed reset} {--legacy=preserve : preserve or administrativo} {--budget-admins : Retain full Budget access for former adminpresupuesto accounts} {--assignment-map= : Reviewed JSON mapping of seller accounts to their specialist or taster role}';
    protected $description = 'Reset direct and inherited permissions to the configured role bases';

    public function handle(RolePermissionPresetService $presets): int
    {
        $legacyMode = $this->option('legacy');
        if (!in_array($legacyMode, ['preserve', 'administrativo'], true)) {
            $this->error('Use --legacy=preserve or --legacy=administrativo.');
            return self::FAILURE;
        }
        $profiles = $presets->profiles();
        $users = User::query()->orderBy('id')->get();
        $map = [];
        if ($file = $this->option('assignment-map')) {
            try { $map = json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR); }
            catch (\Throwable $error) { $this->error('Invalid assignment map.'); return self::FAILURE; }
            if (!is_array($map)) { $this->error('Invalid assignment map.'); return self::FAILURE; }
            foreach ($map as $id => $target) {
                $account = $users->firstWhere('id', $id);
                if (!in_array($target, ['especializado', 'degustador'], true) || !$account || !in_array($account->role, ['seller', $target], true)) {
                    $this->error('Assignment map contains an ineligible account.'); return self::FAILURE;
                }
            }
            $this->table(['Account ID', 'Assigned personal view'], collect($map)->map(fn ($role, $id) => [$id, $role])->values()->all());
        }
        $unknown = $users->filter(fn ($user) => !isset($profiles[$user->role]));
        $budgetAdminNames = $this->option('budget-admins') ? config('access.budget_administration_permissions', []) : [];
        $budgetAdminIds = Permission::whereIn('name', $budgetAdminNames)->pluck('id')->all();
        if (count($budgetAdminIds) !== count(array_unique($budgetAdminNames))) {
            $this->error('Missing Budget permissions; run migrations first.');
            return self::FAILURE;
        }
        $this->table(['Current role', 'Accounts', 'Target'], $users->groupBy('role')->map(fn ($group, $role) => [
            $role, $group->count(), isset($profiles[$role]) ? $role : ($legacyMode === 'administrativo' ? 'administrativo' : 'preserve'),
        ])->values()->all());
        if ($budgetAdminNames) $this->info('Former adminpresupuesto accounts receive the full Budget module as individual permissions.');
        if (!$this->option('apply')) { $this->info('Preview only; no data changed.'); return self::SUCCESS; }
        foreach ($profiles as $role => $profile) {
            $expected = $profile['match'] === ['*'] ? Permission::count() : count(array_unique($profile['match']));
            if (count($presets->permissionIdsForRole($role)) !== $expected) {
                $this->error('Missing permission definitions for '.$role.'. Run the required migrations first.');
                return self::FAILURE;
            }
        }
        DB::transaction(function () use ($users, $unknown, $profiles, $presets, $legacyMode, $budgetAdminIds, $map) {
            // Preserve effective access for legacy accounts before changing a
            // shared role relation. No unknown role is silently guessed.
            if ($legacyMode === 'preserve') foreach ($unknown as $user) {
                $user->permissions()->sync($user->getAllPermissions()->pluck('id')->all());
                if ($user->roleModel && isset($profiles[$user->roleModel->name])) {
                    $user->role_id = null;
                    $user->save();
                }
            }
            $roles = [];
            foreach ($profiles as $name => $profile) {
                $role = Role::firstOrCreate(['name' => $name]);
                $role->permissions()->sync($presets->permissionIdsForRole($name));
                $roles[$name] = $role->id;
            }
            foreach ($users as $user) {
                $wasBudgetAdmin = $user->role === 'adminpresupuesto';
                if (isset($map[$user->id])) $user->role = $map[$user->id];
                if (!isset($profiles[$user->role])) {
                    if ($legacyMode === 'preserve') continue;
                    $user->role = 'administrativo';
                }
                $user->role_id = $roles[$user->role];
                $user->save();
                $presets->syncUserToRolePreset($user);
                if ($wasBudgetAdmin && $budgetAdminIds) $user->permissions()->syncWithoutDetaching($budgetAdminIds);
            }
        });
        $this->info('Role bases and individual permissions updated.');
        return self::SUCCESS;
    }
}
