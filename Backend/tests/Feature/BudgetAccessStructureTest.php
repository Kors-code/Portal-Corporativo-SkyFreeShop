<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\AdvisorController;
use App\Http\Controllers\Api\CommissionReportController;
use App\Models\User;
use App\Services\RolePermissionPresetService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class BudgetAccessStructureTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->app->instance('env', 'testing');
        config(['session.driver' => 'array', 'cache.default' => 'array']);
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:',
            'database.connections.budget' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true]]);
        DB::purge('sqlite');
        DB::purge('budget');
        foreach (['permissions', 'roles'] as $name) Schema::create($name, function (Blueprint $table) {
            $table->id(); $table->string('name')->unique(); $table->timestamps();
        });
        Schema::create('users', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->string('email'); $table->string('username')->nullable();
            $table->string('password')->nullable(); $table->string('role'); $table->unsignedBigInteger('role_id')->nullable();
            $table->string('seller_code')->nullable(); $table->timestamps();
        });
        foreach (['user_permissions' => 'user_id', 'role_permissions' => 'role_id'] as $name => $owner) Schema::create($name, function (Blueprint $table) use ($owner) {
            $table->unsignedBigInteger($owner); $table->unsignedBigInteger('permission_id'); $table->unique([$owner, 'permission_id']);
        });
        Schema::connection('budget')->create('budgets', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->date('start_date'); $table->date('end_date');
            $table->boolean('is_closed')->default(false); $table->decimal('target_amount')->default(999999);
            $table->integer('total_turns')->default(500); $table->integer('cashier_prize')->default(100000);
        });
        Schema::connection('budget')->create('users', function (Blueprint $table) {
            $table->id(); $table->string('codigo_vendedor');
        });
        Schema::connection('budget')->create('advisor_specialists', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('user_id'); $table->unsignedBigInteger('budget_id'); $table->string('business_line');
        });
        DB::connection('budget')->table('budgets')->insert(['id' => 1, 'name' => 'Periodo de prueba', 'start_date' => '2026-10-01', 'end_date' => '2026-10-31']);
        DB::connection('budget')->table('users')->insert([['id' => 17, 'codigo_vendedor' => 'OWN'], ['id' => 99, 'codigo_vendedor' => 'OTHER']]);
        DB::connection('budget')->table('advisor_specialists')->insert(['user_id' => 17, 'budget_id' => 1, 'business_line' => 'montblanc']);
    }

    private function actor(array $names = [], string $role = 'seller'): User
    {
        $user = User::create(['name' => 'Test', 'email' => uniqid().'@example.test', 'role' => $role, 'seller_code' => 'OWN']);
        foreach ($names as $name) {
            $id = DB::table('permissions')->where('name', $name)->value('id')
                ?? DB::table('permissions')->insertGetId(['name' => $name]);
            DB::table('user_permissions')->insert(['user_id' => $user->id, 'permission_id' => $id]);
        }
        return $user;
    }

    public function test_seller_gets_minimal_context_without_general_budget_permission(): void
    {
        $this->actingAs($this->actor(['commissions.user.view']));
        $response = $this->getJson('/api/v1/budget/context/budgets')->assertOk();
        $this->assertEqualsCanonicalizing(['id', 'name', 'start_date', 'end_date', 'is_closed'], array_keys($response->json('0')));
        $response->assertJsonMissingPath('0.target_amount')->assertJsonMissingPath('0.cashier_prize')->assertJsonMissingPath('0.total_turns');
        $this->getJson('/api/v1/budget/administration/budgets')->assertForbidden();
        $this->getJson('/api/v1/budgets')->assertForbidden();
        $this->getJson('/api/v1/budgets/active')->assertForbidden();
        $this->getJson('/api/v1/budget/context/targets')->assertForbidden();
        $this->getJson('/api/v1/budget/supervision/advisors')->assertForbidden();
    }

    public function test_supervision_can_load_targets_without_administrative_prizes(): void
    {
        $this->actingAs($this->actor(['budget.commissions.view'], 'adminseller'));
        $this->getJson('/api/v1/budget/context/targets')->assertOk()
            ->assertJsonPath('0.target_amount', 999999)
            ->assertJsonMissingPath('0.cashier_prize')->assertJsonMissingPath('0.total_turns');
        $this->getJson('/api/v1/budget/administration/budgets')->assertForbidden();
    }

    public function test_leader_consultation_uses_saved_values_and_does_not_allow_management(): void
    {
        $this->actingAs($this->actor(['budget.leader.view'], 'adminseller'));
        $controller = Mockery::mock(\App\Http\Controllers\Api\CommissionLideres::class)->makePartial();
        $controller->shouldReceive('calculateCommissions')->once()->with(Mockery::on(function (Request $request) {
            return $request->all() == ['budget_id' => 1, 'persist' => true];
        }))->andReturn(response()->json(['leaders' => []]));
        $this->app->instance(\App\Http\Controllers\Api\CommissionLideres::class, $controller);
        $this->getJson('/api/v1/budget/supervision/leaders/summary?budget_id=1&arrivals_pct=99&persist=0')->assertOk();
        $this->postJson('/api/v1/commission-leaders/calculate', ['budget_id' => 1])->assertForbidden();
    }

    public function test_no_active_period_returns_a_safe_empty_response(): void
    {
        DB::connection('budget')->table('budgets')->delete();
        $this->actingAs($this->actor(['commissions.user.view']));
        $this->getJson('/api/v1/budget/context/active')->assertOk()->assertExactJson(['active' => false, 'budget' => null]);
        $this->actingAs($this->actor(['budget.admin.view']));
        $this->getJson('/api/v1/budget/administration/active')->assertOk()->assertExactJson(['active' => false, 'budget' => null]);
    }

    public function test_context_does_not_allow_unrelated_permissions_or_a_similar_prefix(): void
    {
        foreach ([['wishlist.view'], ['commissions.user.view.fake'], ['budget.view']] as $names) {
            $this->actingAs($this->actor($names));
            $this->getJson('/api/v1/budget/context/budgets')->assertForbidden();
        }
    }

    public function test_budget_edit_cannot_delete_or_close_in_either_route_family(): void
    {
        $this->actingAs($this->actor(['budget.admin.view', 'budget.edit'], 'admin'));
        $this->getJson('/api/v1/budget/administration/budgets')->assertOk();
        foreach (['/api/v1/budgets/1', '/api/v1/budget/administration/budgets/1'] as $uri) {
            $this->deleteJson($uri)->assertForbidden();
            $this->postJson($uri.'/close')->assertForbidden();
        }
    }

    public function test_specialist_cannot_request_another_person_or_business_line(): void
    {
        $this->actingAs($this->actor(['commissions.asesorSpecialist.view'], 'especializado'));
        $advisors = Mockery::mock(AdvisorController::class)->makePartial();
        $advisors->shouldReceive('activeSpecialistsSales')->once()->with(Mockery::on(fn (Request $request) =>
            $request->integer('user_id') === 17 && $request->query('business_line') === 'montblanc'
        ))->andReturn(response()->json(['own' => true]));
        $this->app->instance(AdvisorController::class, $advisors);
        $this->getJson('/api/v1/budget/me/specialist-sales?budget_id=1&user_id=99&business_line=parbel')->assertOk()->assertJson(['own' => true]);
        $this->getJson('/api/v1/advisors/active-sales?budget_id=1&user_id=99')->assertForbidden();
        $this->getJson('/api/v1/budget/me/specialist-sales?budget_id=2')->assertForbidden();
    }

    public function test_specialist_detail_uses_the_authenticated_seller(): void
    {
        $this->actingAs($this->actor(['commissions.asesorSpecialist.view'], 'especializado'));
        $commissions = Mockery::mock(CommissionReportController::class)->makePartial();
        $commissions->shouldReceive('bySellerDetail')->once()->with(Mockery::type(Request::class), 17)->andReturn(response()->json(['seller' => 17]));
        $this->app->instance(CommissionReportController::class, $commissions);
        $this->getJson('/api/v1/budget/me/specialist-detail?budget_id=1&user_id=99')->assertOk()->assertJson(['seller' => 17]);
    }

    public function test_super_admin_has_complete_access_without_manual_assignments(): void
    {
        $actor = $this->actor([], 'super_admin');
        $this->assertTrue($actor->hasPermission('a.future.permission'));
        $this->actingAs($actor)->getJson('/api/v1/budget/administration/budgets')->assertOk();
        $this->getJson('/api/v1/permissions/profiles')->assertOk()->assertJsonPath('administrativo.match', ['portal.view', 'panel.view'])->assertJsonMissingPath('adminseller');
    }

    public function test_read_only_wishlist_and_sales_imports_do_not_grant_unrelated_mutations(): void
    {
        $this->actingAs($this->actor(['wishlist.view', 'imports.create', 'imports.manage']));
        $this->postJson('/api/v1/wish-items', ['product_text' => 'Test'])->assertForbidden();
        $this->patchJson('/api/v1/wish-items/1', ['status' => 'processed'])->assertForbidden();
        $this->getJson('/api/v1/bank-imports')->assertForbidden();
        $this->deleteJson('/api/v1/bank-imports/1')->assertForbidden();
        $this->postJson('/api/v1/davibank/convert')->assertForbidden();
        $this->postJson('/api/v1/advisor-budgets')->assertForbidden();
    }

    public function test_mobile_requires_the_same_capability_and_returns_minimal_periods(): void
    {
        $this->actingAs($this->actor(['wishlist.view']));
        $this->getJson('/api/v1/mobile/budgets')->assertForbidden();
        $this->getJson('/api/v1/mobile/commissions/my')->assertForbidden();
        $this->actingAs($this->actor(['commissions.user.view']));
        $this->getJson('/api/v1/mobile/budgets')->assertOk()->assertJsonMissingPath('0.target_amount');
    }

    public function test_role_rectification_replaces_direct_and_inherited_access_and_preserves_root(): void
    {
        foreach (config('access.profiles') as $profile) foreach ($profile['match'] as $name) {
            if ($name !== '*' && !DB::table('permissions')->where('name', $name)->exists()) DB::table('permissions')->insert(['name' => $name]);
        }
        $admin = $this->actor(['budget.commissions.manage'], 'administrativo');
        $role = \App\Models\Role::create(['name' => 'administrativo']);
        $role->permissions()->sync($admin->permissions()->pluck('permissions.id'));
        $admin->role_id = $role->id; $admin->save();
        $root = $this->actor([], 'super_admin');
        $legacy = $this->actor(['budget.edit'], 'admin');
        $this->artisan('access:reset-role-bases')->assertSuccessful();
        $this->assertTrue($admin->fresh()->hasPermission('budget.commissions.manage'));
        $this->artisan('access:reset-role-bases', ['--apply' => true, '--legacy' => 'administrativo'])->assertSuccessful();
        $this->assertEqualsCanonicalizing(['portal.view', 'panel.view'], $admin->fresh()->getAllPermissions()->pluck('name')->all());
        $this->assertSame('administrativo', $legacy->fresh()->role);
        $this->assertFalse($legacy->fresh()->hasPermission('budget.edit'));
        $this->assertSame('super_admin', $root->fresh()->role);
        $this->assertTrue($root->fresh()->hasPermission('future.permission'));
    }

    public function test_budget_admin_exception_and_specialist_mapping_do_not_expand_the_administrative_base(): void
    {
        foreach ([...collect(config('access.profiles'))->pluck('match')->flatten()->all(), ...config('access.budget_administration_permissions')] as $name) {
            if ($name !== '*' && !DB::table('permissions')->where('name', $name)->exists()) DB::table('permissions')->insert(['name' => $name]);
        }
        $budgetAdmin = $this->actor(['accounting.bank-imports.manage'], 'adminpresupuesto');
        $admin = $this->actor([], 'administrativo');
        $seller = $this->actor([], 'seller');
        $cashier = $this->actor(['budget.cashier.manage'], 'cashier');
        $map = tempnam(sys_get_temp_dir(), 'role-map-');
        file_put_contents($map, json_encode([$seller->id => 'especializado']));
        try {
            $this->artisan('access:reset-role-bases', ['--apply' => true, '--legacy' => 'administrativo', '--budget-admins' => true, '--assignment-map' => $map])->assertSuccessful();
        } finally { unlink($map); }
        $this->assertSame('administrativo', $budgetAdmin->fresh()->role);
        $this->assertTrue($budgetAdmin->fresh()->hasPermission('budget.delete'));
        $this->assertTrue($budgetAdmin->fresh()->hasPermission('commission_profiles.manage'));
        $this->assertFalse($budgetAdmin->fresh()->hasPermission('accounting.bank-imports.manage'));
        $this->assertFalse($admin->fresh()->hasPermission('budget.delete'));
        $this->assertSame('especializado', $seller->fresh()->role);
        $this->assertTrue($seller->fresh()->hasPermission('commissions.asesorSpecialist.view'));
        $this->assertSame('cashier', $cashier->fresh()->role);
        $this->assertTrue($cashier->fresh()->hasPermission('wishlist.create'));
        $this->assertFalse($cashier->fresh()->hasPermission('budget.cashier.manage'));
    }

    public function test_profiles_use_exact_names_and_do_not_apply_implicitly(): void
    {
        $actor = $this->actor(['commissions.user.view.fake']);
        $this->assertFalse($actor->hasPermission('commissions.user.view'));
        $this->actor(['commissions.user.view', 'budget.admin.view']);
        $presets = app(RolePermissionPresetService::class);
        $selected = $presets->permissionIdsForRole('seller');
        $fake = DB::table('permissions')->where('name', 'commissions.user.view.fake')->value('id');
        $this->assertNotContains($fake, $selected);
        $this->assertNotContains('budget.view', $presets->profiles()['seller']['match']);
        $this->assertSame(['seller', 'lider', 'administrativo', 'cashier', 'especializado', 'degustador', 'super_admin'], array_keys($presets->profiles()));
        $this->assertSame(['portal.view', 'panel.view'], $presets->profiles()['administrativo']['match']);
    }

    public function test_account_managers_cannot_assign_or_modify_administrative_roles(): void
    {
        $manager = $this->actor(['users.manage']);
        $managerRead = $this->actor(['users.view']);
        $target = $this->actor([], 'super_admin');
        $roleOptions = $this->actingAs($managerRead)->getJson('/api/v1/manage/users')->assertOk()->json('role_options');
        $this->assertNotContains('adminseller', array_column($roleOptions, 'name'));
        $this->actingAs($manager)->putJson('/api/v1/manage/users/'.$target->id, ['name' => 'Changed'])->assertNotFound();
        $this->postJson('/api/v1/manage/users', ['name' => 'New', 'email' => 'new@example.test', 'username' => 'new', 'password' => 'safe-password', 'role' => 'adminseller'])->assertUnprocessable();
        $this->postJson('/usuarios', ['role' => 'super_admin'])->assertForbidden();
        $this->postJson('/users', ['role' => 'super_admin'])->assertForbidden();
        $this->putJson('/users/'.$target->id, ['role' => 'seller'])->assertForbidden();
        $this->deleteJson('/users/'.$target->id)->assertForbidden();
        $this->assertSame('Test', $target->fresh()->name);
    }

    public function test_migration_preserves_direct_and_role_actions_without_assigning_new_roles(): void
    {
        $actor = $this->actor(['budget.manage', 'wishlist.view']);
        $role = DB::table('roles')->insertGetId(['name' => 'old-role']);
        $manage = DB::table('permissions')->where('name', 'budget.manage')->value('id');
        DB::table('role_permissions')->insert(['role_id' => $role, 'permission_id' => $manage]);
        $migration = require database_path('migrations/2026_10_28_000001_restructure_budget_access.php');
        $migration->up();
        $count = DB::table('user_permissions')->count();
        $migration->up();
        $this->assertSame($count, DB::table('user_permissions')->count());
        foreach (['budget.edit', 'budget.delete', 'budget.close', 'wishlist.create', 'wishlist.edit'] as $name) $this->assertTrue($actor->hasPermission($name));
        $this->assertSame(0, DB::table('users')->where('role', 'adminseller')->count());
        $this->assertFalse(DB::table('roles')->where('name', 'adminseller')->exists());
        $this->assertSame(4, DB::table('role_permissions')->where('role_id', $role)->count());
        $this->assertFalse($actor->hasPermission('budget.admin.view'));
    }

    public function test_migration_does_not_turn_an_old_wishlist_page_gate_into_write_access(): void
    {
        $actor = $this->actor(['wishlist.manage']);
        $migration = require database_path('migrations/2026_10_28_000001_restructure_budget_access.php');
        $migration->up();
        $this->assertFalse($actor->hasPermission('wishlist.create'));
        $this->assertFalse($actor->hasPermission('wishlist.edit'));
    }

    public function test_administrative_base_only_grants_portal_and_old_roles_cannot_be_created(): void
    {
        config(['hashing.bcrypt.rounds' => 4]);
        $this->actor(['portal.view', 'panel.view', 'entregas.view', 'budget.commissions.view', 'budget.edit', 'permissions.manage']);
        $this->actingAs($this->actor([], 'super_admin'));
        $roleOptions = $this->getJson('/api/v1/manage/users')->assertOk()->json('role_options');
        $this->assertSame(['seller', 'lider', 'administrativo', 'cashier', 'especializado', 'degustador'], array_column($roleOptions, 'name'));
        $this->postJson('/api/v1/manage/users', [
            'name' => 'Supervisor', 'email' => 'supervisor@example.test', 'username' => 'supervisor',
            'password' => 'safe-password', 'role' => 'administrativo',
        ])->assertCreated()->assertJsonPath('user.role', 'administrativo');
        $supervisor = User::where('email', 'supervisor@example.test')->firstOrFail();
        $this->assertEqualsCanonicalizing(['portal.view', 'panel.view'], $supervisor->getAllPermissions()->pluck('name')->all());
        foreach (['admin', 'adminseller', 'super_admin'] as $role) {
            $this->postJson('/api/v1/manage/users', ['name' => 'Other', 'email' => 'other@example.test', 'username' => 'other', 'password' => 'safe-password', 'role' => $role])->assertUnprocessable();
        }
    }

    public function test_old_accounts_remain_visible_and_editable_without_reassigning_roles_or_permissions(): void
    {
        $actor = $this->actor(['accounting.bank-imports.view'], 'admin');
        $this->actingAs($this->actor([], 'super_admin'));
        $this->getJson('/api/v1/manage/users')->assertOk()->assertJsonFragment(['id' => $actor->id, 'role' => 'admin']);
        $this->putJson('/api/v1/manage/users/'.$actor->id, ['name' => 'Same role', 'role' => 'admin'])->assertOk();
        $this->assertTrue($actor->fresh()->hasPermission('accounting.bank-imports.view'));
        $this->assertSame('admin', $actor->fresh()->role);
    }

    public function test_leader_can_generate_and_lookup_but_cannot_list_export_delete_or_edit_categories(): void
    {
        $this->actor(config('access.profiles.lider.match'));
        $leader = $this->actor([], 'lider');
        app(RolePermissionPresetService::class)->syncUserToRolePreset($leader);
        $this->actingAs($leader);
        $this->get('/DisciplinaPositiva')->assertOk();
        $this->get('/DisciplinasUsers')->assertOk();
        foreach (['/Disciplinas', '/empleados', '/disciplinas/export', '/disciplinas/eliminadas'] as $url) $this->getJson($url)->assertForbidden();
        $this->postJson('/disciplinas/delete', ['id' => 1])->assertForbidden();
        $this->postJson('/disciplinas/restore', ['id' => 1])->assertForbidden();
        $this->getJson('/descargar-pdf?path=llamados/llamado_OTHER_20261028_120000.pdf')->assertForbidden();
        $this->assertTrue($leader->hasPermission('budget.commissions.view'));
        $this->assertFalse($leader->hasPermission('budget.commissions.manage'));
        $this->postJson('/api/v1/commissions/assign-turns/1/1', [])->assertForbidden();
        $this->postJson('/api/v1/commissions/generate', [])->assertForbidden();
        $this->postJson('/api/v1/commissions/rectify-sales-roles', [])->assertForbidden();
        $controller = Mockery::mock(\App\Http\Controllers\PersonalController\FormatoController::class)->makePartial();
        $controller->shouldReceive('generarPDF')->once()->andReturn(response()->json(['ok' => true]));
        $this->app->instance(\App\Http\Controllers\PersonalController\FormatoController::class, $controller);
        $this->postJson('/generar-pdf', [])->assertOk();
    }

    public function test_discipline_lookup_only_returns_active_exact_id_matches_and_migration_preserves_existing_grants(): void
    {
        config(['database.connections.mysql_personal' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        DB::purge('mysql_personal');
        Schema::connection('mysql_personal')->create('llamados_atencion', function (Blueprint $table) {
            $table->id(); $table->string('cedula'); $table->string('estado'); $table->timestamps();
        });
        DB::connection('mysql_personal')->table('llamados_atencion')->insert([
            ['cedula' => '123', 'estado' => 'activo'], ['cedula' => '1234', 'estado' => 'activo'], ['cedula' => '123', 'estado' => 'eliminada'],
        ]);
        $this->actingAs($this->actor(['disciplines.lookup'], 'lider'));
        $controller = app(\App\Http\Controllers\PersonalController\ListController::class);
        $this->assertCount(0, $controller->mostrarDisciplinasPositivasUsers(new Request())->getData()['LlamadoAtencion']);
        $rows = $controller->mostrarDisciplinasPositivasUsers(new Request(['query' => '123']))->getData()['LlamadoAtencion'];
        $this->assertCount(1, $rows);
        $this->assertSame('123', $rows->first()->cedula);
        $old = $this->actor(['disciplines.view']);
        $migration = require database_path('migrations/2026_10_28_000002_split_discipline_access.php');
        $migration->up();
        $migration->up();
        $this->assertTrue($old->hasPermission('disciplines.create'));
        $this->assertTrue($old->hasPermission('disciplines.lookup'));
    }
}
