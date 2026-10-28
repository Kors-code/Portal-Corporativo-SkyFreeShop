<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\PermissionController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PermissionEditorAccessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        foreach (['permissions', 'roles'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->string('name');
            });
        }
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('role')->nullable();
            $table->unsignedBigInteger('role_id')->nullable();
        });
        foreach (['user_permissions' => 'user_id', 'role_permissions' => 'role_id'] as $name => $owner) {
            Schema::create($name, function (Blueprint $table) use ($owner) {
                $table->unsignedBigInteger($owner);
                $table->unsignedBigInteger('permission_id');
            });
        }
        DB::table('permissions')->insert([
            ['id' => 1, 'name' => 'budget.view'],
            ['id' => 2, 'name' => 'budget.manage'],
        ]);
        DB::table('roles')->insert(['id' => 1, 'name' => 'lider']);
        DB::table('users')->insert([
            ['id' => 1, 'name' => 'Role user', 'email' => 'role@example.test', 'role' => 'lider', 'role_id' => 1],
            ['id' => 2, 'name' => 'Direct user', 'email' => 'direct@example.test', 'role' => 'seller', 'role_id' => null],
        ]);
        DB::table('user_permissions')->insert([
            ['user_id' => 1, 'permission_id' => 1],
            ['user_id' => 2, 'permission_id' => 1],
        ]);
        DB::table('role_permissions')->insert([
            ['role_id' => 1, 'permission_id' => 1],
            ['role_id' => 1, 'permission_id' => 2],
        ]);
    }

    public function test_editor_distinguishes_direct_and_inherited_permissions_without_duplicates(): void
    {
        $data = app(PermissionController::class)->userPermissions(1)->getData(true);
        $this->assertSame([1], array_column($data['user_permissions'], 'id'));
        $this->assertSame([1, 2], array_column($data['role_permissions'], 'id'));
        $this->assertSame([1, 2], array_column($data['effective_permissions'], 'id'));
        $this->assertSame('lider', $data['role']['name']);
    }

    public function test_user_list_supports_the_string_role_and_users_without_role_relation(): void
    {
        $data = app(PermissionController::class)->usersWithPermissions(Request::create('/'))->getData(true);
        $this->assertSame('lider', $data[0]['role']);
        $this->assertCount(2, $data[0]['effective_permissions']);
        $this->assertSame('seller', $data[1]['role']);
        $this->assertCount(1, $data[1]['effective_permissions']);
        $individual = app(PermissionController::class)->userPermissions(2)->getData(true);
        $this->assertSame([], $individual['role_permissions']);
        $this->assertSame(null, $individual['role']);
    }
}
