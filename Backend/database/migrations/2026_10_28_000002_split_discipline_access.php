<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            foreach (['disciplines.create', 'disciplines.lookup'] as $name) {
                if (!DB::table('permissions')->where('name', $name)->exists()) {
                    DB::table('permissions')->insert(['name' => $name, 'created_at' => now(), 'updated_at' => now()]);
                }
            }
            // The previous view permission also authorized generation and lookup.
            // Preserve those actions; no account or role is renamed or reassigned.
            $oldId = DB::table('permissions')->where('name', 'disciplines.view')->value('id');
            if (!$oldId) return;
            $ids = DB::table('permissions')->whereIn('name', ['disciplines.create', 'disciplines.lookup'])->pluck('id');
            foreach (['user_permissions' => 'user_id', 'role_permissions' => 'role_id'] as $table => $owner) {
                DB::table($table)->where('permission_id', $oldId)->orderBy($owner)->chunk(500, function ($rows) use ($table, $owner, $ids) {
                    foreach ($rows as $row) foreach ($ids as $id) {
                        $values = [$owner => $row->{$owner}, 'permission_id' => $id];
                        if (!DB::table($table)->where($values)->exists()) DB::table($table)->insert($values);
                    }
                });
            }
        });
    }

    public function down(): void
    {
        DB::transaction(function () {
            $ids = DB::table('permissions')->whereIn('name', ['disciplines.create', 'disciplines.lookup'])->pluck('id');
            DB::table('user_permissions')->whereIn('permission_id', $ids)->delete();
            DB::table('role_permissions')->whereIn('permission_id', $ids)->delete();
            DB::table('permissions')->whereIn('id', $ids)->delete();
        });
    }
};
