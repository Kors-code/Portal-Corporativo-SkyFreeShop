<?php

namespace Tests\Feature;

use App\Services\CommissionService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CommissionRangePreviewTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.connections.budget' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        DB::purge('budget');
        DB::connection('budget')->getPdo()->sqliteCreateFunction('regexp', fn ($pattern, $value) => preg_match('~'.$pattern.'~', (string) $value), 2);
        $tables = [
            'budgets' => ['start_date', 'end_date', 'target_amount', 'total_turns', 'is_closed'],
            'users' => ['name'],
            'roles' => ['name'],
            'user_roles' => ['user_id', 'role_id', 'start_date', 'end_date'],
            'budget_user_turns' => ['budget_id', 'user_id', 'assigned_turns'],
            'categories' => ['classification_code'],
            'category_commissions' => ['category_id', 'budget_id', 'role_id', 'particiaption_pct_sellers', 'participation_value', 'commission_percentage', 'commission_percentage100', 'commission_percentage120'],
            'products' => ['classification', 'product_code', 'upc', 'sku_mia', 'upc2', 'upc3'],
            'sales' => ['budget_id', 'seller_id', 'product_id', 'sale_date', 'pdv', 'value_usd', 'amount_cop'],
            'budget_user_category_totals' => ['budget_id', 'user_id', 'category_group', 'sales_usd', 'sales_cop', 'commission_cop', 'applied_pct', 'updated_at'],
            'budget_user_totals' => ['budget_id', 'user_id', 'total_sales_usd', 'total_sales_cop', 'total_commission_cop', 'updated_at'],
        ];
        foreach ($tables as $name => $columns) {
            Schema::connection('budget')->create($name, function (Blueprint $table) use ($columns) {
                $table->id();
                foreach ($columns as $column) $table->string($column)->nullable();
            });
        }
        $db = DB::connection('budget');
        $db->table('budgets')->insert(['id' => 1, 'start_date' => '2026-10-01', 'end_date' => '2026-10-31', 'target_amount' => 10000, 'total_turns' => 100, 'is_closed' => 0]);
        $db->table('users')->insert(['id' => 1, 'name' => 'Asesor']);
        $db->table('roles')->insert(['id' => 1, 'name' => 'Vendedor']);
        $db->table('user_roles')->insert(['user_id' => 1, 'role_id' => 1, 'start_date' => '2026-01-01']);
        $db->table('budget_user_turns')->insert(['budget_id' => 1, 'user_id' => 1, 'assigned_turns' => 10]);
        $db->table('categories')->insert(['id' => 1, 'classification_code' => '18']);
        $db->table('category_commissions')->insert(['category_id' => 1, 'budget_id' => 1, 'role_id' => 1, 'particiaption_pct_sellers' => 100, 'participation_value' => 10000, 'commission_percentage' => 1, 'commission_percentage100' => 2, 'commission_percentage120' => 3]);
        $db->table('products')->insert(['id' => 1, 'classification' => '18', 'product_code' => 'LIQUOR']);
        foreach ([['2026-10-19', 900, 3600000], ['2026-10-20', 400, 1600000]] as [$day, $usd, $cop]) {
            $db->table('sales')->insert(['budget_id' => 1, 'seller_id' => 1, 'product_id' => 1, 'sale_date' => $day, 'pdv' => 'COLS1', 'value_usd' => $usd, 'amount_cop' => $cop]);
        }
    }

    public function test_cutoff_keeps_monthly_target_and_turns_without_writing(): void
    {
        $preview = app(CommissionService::class)->previewForBudgetRange(1, '2026-10-01', '2026-10-19', [1]);
        $seller = $preview['users'][1];
        $this->assertSame(1000.0, $seller['target_usd']);
        $this->assertSame(900.0, $seller['total_sales_usd']);
        $this->assertSame(36000.0, $seller['total_commission_cop']);
        $this->assertSame(1.0, $seller['categories'][18]['applied_pct']);
        $this->assertSame(90.0, $seller['categories'][18]['pct_user']);
        $db = DB::connection('budget');
        $this->assertSame(0, $db->table('budget_user_totals')->count());
        $this->assertSame(0, $db->table('budget_user_category_totals')->count());
        $this->assertEquals(10000, $db->table('budgets')->value('target_amount'));
        $this->assertEquals(10, $db->table('budget_user_turns')->value('assigned_turns'));
    }

    public function test_preview_matches_generation_with_same_sales_cutoff(): void
    {
        $preview = app(CommissionService::class)->previewForBudgetRange(1, '2026-10-01', '2026-10-19', [1]);
        $service = new class extends CommissionService {
            public function generateAtCutoff(): array {
                $budget = $this->budgetDB()->table('budgets')->find(1);
                $budget->end_date = '2026-10-19';
                return $this->processBudgetForUsers($budget, [1]);
            }
        };
        $this->assertSame('ok', $service->generateAtCutoff()['status']);
        $stored = DB::connection('budget')->table('budget_user_totals')->first();
        $this->assertEquals($preview['users'][1]['total_commission_cop'], $stored->total_commission_cop);
        $this->assertEquals($preview['users'][1]['total_sales_usd'], $stored->total_sales_usd);
    }

    public function test_normal_generation_still_uses_whole_month_and_preview_does_not_overwrite_it(): void
    {
        $service = app(CommissionService::class);
        $result = $service->generateForBudget(1);
        $this->assertSame('ok', $result['status']);
        $this->assertArrayNotHasKey('users', $result);
        $db = DB::connection('budget');
        $before = $db->table('budget_user_totals')->first();
        $this->assertEquals(156000, $before->total_commission_cop);
        $service->previewForBudgetRange(1, '2026-10-01', '2026-10-19', [1]);
        $this->assertEquals($before, $db->table('budget_user_totals')->first());
    }

    public function test_explicit_zero_tier_and_empty_range_follow_generator_rules(): void
    {
        DB::connection('budget')->table('category_commissions')->update(['commission_percentage120' => 0]);
        $service = app(CommissionService::class);
        $preview = $service->previewForBudgetRange(1, '2026-10-01', '2026-10-31', [1]);
        $this->assertSame(0.0, $preview['users'][1]['total_commission_cop']);
        $service->generateForBudget(1);
        $this->assertEquals(0, DB::connection('budget')->table('budget_user_totals')->value('total_commission_cop'));
        $this->assertSame([], $service->previewForBudgetRange(1, '2026-11-01', '2026-11-02')['users']);
        $this->assertSame([], $service->previewForBudgetRange(1, '2026-10-01', '2026-10-19', [])['users']);
    }
}
