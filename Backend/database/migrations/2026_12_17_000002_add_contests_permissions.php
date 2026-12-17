<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * contests.view   -> ver concursos, avances y rankings (asesores y supervisores).
 * contests.manage -> crear y editar concursos.
 *
 * Se asigna view a los roles de vendedor y a quien ya ve desempeno de asesores;
 * manage a quien ya administra comisiones. Super Admin ya tiene todo.
 */
return new class extends Migration
{
    private const VIEW = 'contests.view';
    private const MANAGE = 'contests.manage';

    public function up(): void
    {
        $viewId = $this->permissionId(self::VIEW);
        $manageId = $this->permissionId(self::MANAGE);

        $sellerRoles = DB::table('roles')->whereIn(DB::raw('LOWER(name)'), ['seller', 'vendedor'])->pluck('id');
        $viewerRoles = $this->rolesWith(['budget.commissions.view', 'budget.commissions.manage']);
        $managerRoles = $this->rolesWith(['budget.commissions.manage']);

        foreach ($sellerRoles->merge($viewerRoles)->merge($managerRoles)->unique() as $roleId) {
            $this->grantRole($roleId, $viewId);
        }
        foreach ($managerRoles as $roleId) {
            $this->grantRole($roleId, $manageId);
        }

        $sellerUsers = DB::table('users')->whereRaw('LOWER(role) = ?', ['seller'])->pluck('id');
        foreach ($sellerUsers as $userId) {
            $this->grantUser($userId, $viewId);
        }
    }

    public function down(): void
    {
        foreach ([self::VIEW, self::MANAGE] as $name) {
            $id = DB::table('permissions')->where('name', $name)->value('id');
            if (! $id) {
                continue;
            }
            DB::table('role_permissions')->where('permission_id', $id)->delete();
            DB::table('user_permissions')->where('permission_id', $id)->delete();
            DB::table('permissions')->where('id', $id)->delete();
        }
    }

    private function permissionId(string $name): int
    {
        $id = DB::table('permissions')->where('name', $name)->value('id');

        return (int) ($id ?: DB::table('permissions')->insertGetId([
            'name' => $name,
            'created_at' => now(),
            'updated_at' => now(),
        ]));
    }

    private function rolesWith(array $names)
    {
        return DB::table('role_permissions')
            ->join('permissions', 'permissions.id', '=', 'role_permissions.permission_id')
            ->whereIn('permissions.name', $names)
            ->distinct()
            ->pluck('role_permissions.role_id');
    }

    private function grantRole(int $roleId, int $permissionId): void
    {
        $exists = DB::table('role_permissions')->where('role_id', $roleId)->where('permission_id', $permissionId)->exists();
        if (! $exists) {
            DB::table('role_permissions')->insert(['role_id' => $roleId, 'permission_id' => $permissionId]);
        }
    }

    private function grantUser(int $userId, int $permissionId): void
    {
        $exists = DB::table('user_permissions')->where('user_id', $userId)->where('permission_id', $permissionId)->exists();
        if (! $exists) {
            DB::table('user_permissions')->insert(['user_id' => $userId, 'permission_id' => $permissionId]);
        }
    }
};
