<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private array $newNames = ['budget.edit', 'budget.delete', 'budget.close', 'wishlist.create', 'wishlist.edit'];

    public function up(): void
    {
        DB::transaction(function () {
            foreach ([...$this->newNames, 'budget.admin.view'] as $name) {
                if (! DB::table('permissions')->where('name', $name)->exists()) {
                    DB::table('permissions')->insert(['name' => $name, 'created_at' => now(), 'updated_at' => now()]);
                }
            }
            // Preserve actions previously held by direct assignments or roles.
            // The legacy records remain for audit and rollback, but new routes
            // no longer use budget.manage or wishlist.view for these mutations.
            $translations = [
                'budget.manage' => ['budget.edit', 'budget.delete', 'budget.close'],
                'wishlist.view' => ['wishlist.create', 'wishlist.edit'],
            ];
            foreach ($translations as $oldName => $names) {
                $oldId = DB::table('permissions')->where('name', $oldName)->value('id');
                if (! $oldId) continue;
                $targetIds = DB::table('permissions')->whereIn('name', $names)->pluck('id');
                foreach (['user_permissions' => 'user_id', 'role_permissions' => 'role_id'] as $table => $owner) {
                    DB::table($table)->where('permission_id', $oldId)->orderBy($owner)
                        ->chunk(500, function ($rows) use ($targetIds, $table, $owner) {
                            foreach ($rows as $row) foreach ($targetIds as $id) {
                                $assignment = [$owner => $row->{$owner}, 'permission_id' => $id];
                                if (! DB::table($table)->where($assignment)->exists()) DB::table($table)->insert($assignment);
                            }
                        });
                }
            }
            // Roles and existing user assignments are left unchanged.
        });
    }

    public function down(): void
    {
        DB::transaction(function () {
            $ids = DB::table('permissions')->whereIn('name', $this->newNames)->pluck('id');
            DB::table('user_permissions')->whereIn('permission_id', $ids)->delete();
            DB::table('role_permissions')->whereIn('permission_id', $ids)->delete();
            DB::table('permissions')->whereIn('id', $ids)->delete();
        });
    }
};
