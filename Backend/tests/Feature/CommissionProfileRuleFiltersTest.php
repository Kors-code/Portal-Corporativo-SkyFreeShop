<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\CommissionProfileController;
use App\Exports\CommissionProfileEarnersExport;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class CommissionProfileRuleFiltersTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Config::set('database.connections.budget', [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
            'foreign_key_constraints' => true,
        ]);
        DB::purge('budget');

        Schema::connection('budget')->create('budgets', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->date('start_date');
            $table->date('end_date');
            $table->boolean('is_closed')->default(false);
        });
        Schema::connection('budget')->create('commission_profiles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('budget_id');
            $table->unsignedBigInteger('family_id')->nullable();
            $table->string('name');
            $table->string('profile_type');
            $table->text('note')->nullable();
            $table->boolean('is_active')->default(true);
        });
        Schema::connection('budget')->create('budget_user_turns', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('budget_id');
            $table->unsignedBigInteger('user_id');
            $table->decimal('assigned_turns');
        });
        Schema::connection('budget')->create('commission_profile_rules', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('commission_profile_id');
            $table->string('rule_type');
            $table->string('provider_name')->nullable();
            $table->string('brand')->nullable();
            $table->string('category_code')->nullable();
            $table->string('product_code')->nullable();
            $table->decimal('participation_pct')->default(0);
            $table->decimal('target_amount_usd')->default(1000);
            $table->decimal('target_turns')->nullable();
            $table->decimal('commission_percentage')->default(0);
            $table->decimal('commission_percentage100')->default(0);
            $table->decimal('commission_percentage120')->default(0);
        });
        Schema::connection('budget')->create('commission_profile_users', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('commission_profile_id');
            $table->unsignedBigInteger('user_id');
        });
        Schema::connection('budget')->create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('codigo_vendedor');
        });
        Schema::connection('budget')->create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('classification_code');
            $table->string('name');
        });
        Schema::connection('budget')->create('products', function (Blueprint $table) {
            $table->id();
            $table->string('product_code')->nullable();
            $table->string('sku_mia')->nullable();
            $table->string('upc')->nullable();
            $table->string('upc2')->nullable();
            $table->string('upc3')->nullable();
            $table->string('provider_name')->nullable();
            $table->string('brand')->nullable();
            $table->string('classification')->nullable();
        });
        Schema::connection('budget')->create('sales', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('budget_id');
            $table->unsignedBigInteger('seller_id');
            $table->unsignedBigInteger('product_id');
            $table->string('folio');
            $table->decimal('quantity');
            $table->decimal('value_usd');
            $table->decimal('amount_cop');
        });

        $db = DB::connection('budget');
        $db->table('budgets')->insert([
            ['id' => 22, 'name' => 'Septiembre', 'start_date' => '2026-09-01', 'end_date' => '2026-09-30'],
            ['id' => 23, 'name' => 'Octubre', 'start_date' => '2026-10-01', 'end_date' => '2026-10-31'],
        ]);
        $db->table('users')->insert([
            ['id' => 11, 'name' => 'Astrid', 'codigo_vendedor' => '7707'],
            ['id' => 22, 'name' => 'Otra', 'codigo_vendedor' => '9999'],
        ]);
        $products = [
            ['id' => 1, 'product_code' => '180928', 'sku_mia' => '180928-MDS', 'upc' => 'UPC-A', 'provider_name' => '1000D SPIRITS', 'brand' => 'MIL DEMONIOS', 'classification' => '18'],
            ['id' => 2, 'product_code' => '180927', 'provider_name' => '1000D SPIRITS', 'brand' => 'MIL DEMONIOS', 'classification' => '18'],
            ['id' => 3, 'product_code' => '180346', 'provider_name' => 'OTRO', 'brand' => 'OTRA', 'classification' => '18'],
            ['id' => 4, 'product_code' => '190001', 'provider_name' => '1000D SPIRITS', 'brand' => 'MIL DEMONIOS', 'classification' => '19'],
            ['id' => 5, 'product_code' => '180929', 'provider_name' => 'OTRO', 'brand' => 'MIL DEMONIOS', 'classification' => '18'],
            ['id' => 6, 'product_code' => '100001', 'provider_name' => 'OTRO', 'brand' => 'OTRA', 'classification' => '10'],
            ['id' => 7, 'product_code' => '110001', 'provider_name' => 'OTRO', 'brand' => 'OTRA', 'classification' => '11'],
            ['id' => 8, 'product_code' => '120001', 'provider_name' => 'OTRO', 'brand' => 'OTRA', 'classification' => '12'],
            ['id' => 9, 'product_code' => '130001', 'provider_name' => 'OTRO', 'brand' => 'OTRA', 'classification' => '13'],
        ];
        foreach ($products as $product) {
            $db->table('products')->insert($product);
        }
        $sales = [
            [23, 11, 1, 'F1', 1, 17],
            [23, 11, 2, 'F1', 3, 78],
            [23, 11, 3, 'F2', 1, 20],
            [23, 11, 4, 'F3', 1, 30],
            [23, 11, 5, 'F4', 1, 40],
            [23, 11, 6, 'F5', 1, 50],
            [23, 11, 7, 'F6', 1, 60],
            [23, 11, 8, 'F7', 1, 70],
            [23, 11, 9, 'F8', 1, 80],
            [23, 22, 1, 'F9', 1, 999],
            [22, 11, 1, 'F10', 1, 777],
        ];
        foreach ($sales as [$budgetId, $sellerId, $productId, $folio, $units, $usd]) {
            $db->table('sales')->insert([
                'budget_id' => $budgetId, 'seller_id' => $sellerId,
                'product_id' => $productId, 'folio' => $folio,
                'quantity' => $units, 'value_usd' => $usd,
                'amount_cop' => $usd * 4000,
            ]);
        }
    }

    private function earnersForRules(array $rules, string $profileType = 'degustadora'): array
    {
        $db = DB::connection('budget');
        $profileId = $db->table('commission_profiles')->insertGetId([
            'budget_id' => 23, 'name' => 'Prueba', 'note' => 'Promocion especial',
            'profile_type' => $profileType, 'is_active' => true,
        ]);
        $db->table('commission_profile_users')->insert([
            'commission_profile_id' => $profileId, 'user_id' => 11,
        ]);
        foreach ($rules as $rule) {
            $db->table('commission_profile_rules')->insert($rule + [
                'commission_profile_id' => $profileId,
                'rule_type' => 'custom',
            ]);
        }

        return app(CommissionProfileController::class)
            ->earners(Request::create('/api/v1/commission-profiles/earners', 'GET', [
                'budget_id' => 23, 'profile_id' => $profileId,
            ]))->getData(true)['rows'][0];
    }

    public function test_category_brand_sku_provider_and_intersection_filter_independently(): void
    {
        $cases = [
            [['category_code' => '18'], 155, 3, 6],
            [['brand' => 'mil demonios'], 165, 2, 6],
            [['product_code' => '180928'], 17, 1, 1],
            [['provider_name' => '1000d spirits'], 125, 1, 5],
            [['provider_name' => '1000D SPIRITS', 'category_code' => '18'], 95, 1, 4],
        ];

        foreach ($cases as [$rule, $usd, $tickets, $units]) {
            $row = $this->earnersForRules([$rule]);
            $this->assertEquals($usd, $row['sales_usd']);
            $this->assertSame($tickets, $row['sales_count']);
            $this->assertEquals($units, $row['units']);
        }
    }

    public function test_sku_aliases_and_fragrance_category_group(): void
    {
        foreach (['180928-MDS', 'UPC-A'] as $code) {
            $row = $this->earnersForRules([['product_code' => $code]]);
            $this->assertEquals(17, $row['sales_usd']);
            $this->assertSame(1, $row['sales_count']);
        }

        $fragrances = $this->earnersForRules([['category_code' => 'fragancias']]);
        $this->assertEquals(180, $fragrances['sales_usd']);
        $this->assertSame(3, $fragrances['sales_count']);
    }

    public function test_overlapping_rules_sum_sales_but_count_shared_ticket_once(): void
    {
        $row = $this->earnersForRules([
            ['provider_name' => '1000D SPIRITS', 'category_code' => '18'],
            ['product_code' => '180928'],
        ]);

        $this->assertEquals(95, $row['rules'][0]['sales_usd']);
        $this->assertEquals(17, $row['rules'][1]['sales_usd']);
        $this->assertEquals(112, $row['sales_usd']);
        $this->assertSame(1, $row['sales_count']);
        $this->assertEquals(5, $row['units']);
    }

    public function test_gifts_do_not_count_as_tickets_for_tasters_but_mixed_folios_still_count_once(): void
    {
        DB::connection('budget')->table('sales')->insert([
            'budget_id' => 23, 'seller_id' => 11, 'product_id' => 4,
            'folio' => 'F1', 'quantity' => 1, 'value_usd' => 5, 'amount_cop' => 20000,
        ]);

        $taster = $this->earnersForRules([['provider_name' => '1000D SPIRITS']]);
        $this->assertSame(1, $taster['sales_count']);
        $this->assertSame(1, $taster['rules'][0]['sales_count']);
        $this->assertEquals(130, $taster['sales_usd']);

        $giftsOnly = $this->earnersForRules([['category_code' => '19']]);
        $this->assertSame(0, $giftsOnly['sales_count']);
        $this->assertSame(0, $giftsOnly['rules'][0]['sales_count']);
        $this->assertEquals(35, $giftsOnly['sales_usd']);

        $specialist = $this->earnersForRules([['provider_name' => '1000D SPIRITS']], 'asesor_especializado');
        $this->assertSame(2, $specialist['sales_count']);
    }

    public function test_configured_target_is_not_scaled_by_external_assigned_turns(): void
    {
        DB::connection('budget')->table('budget_user_turns')->insert([
            'budget_id' => 23, 'user_id' => 11, 'assigned_turns' => 24,
        ]);

        $row = $this->earnersForRules([[
            'product_code' => '180928', 'target_amount_usd' => 25000,
            'target_turns' => 25, 'commission_percentage' => 1,
        ]]);

        $this->assertEquals(25000, $row['target_usd']);
        $this->assertEquals(25000, $row['rules'][0]['target_usd']);
        $this->assertEquals(25, $row['rules'][0]['target_turns']);
        $this->assertEquals(0.07, $row['rules'][0]['fulfillment_pct']);
        $this->assertEquals(0, $row['rules'][0]['commission_usd']);
        $this->assertSame('Promocion especial', $row['profile_note']);
    }

    public function test_excel_exports_one_row_per_rule_with_individual_metrics(): void
    {
        $person = $this->earnersForRules([
            ['product_code' => '180928', 'target_amount_usd' => 100, 'target_turns' => 2],
            ['product_code' => '180927', 'target_amount_usd' => 200, 'target_turns' => 4],
        ]);

        Excel::fake();
        app(CommissionProfileController::class)->exportEarners(Request::create(
            '/api/v1/commission-profiles/earners/export', 'GET',
            ['budget_id' => 23, 'profile_id' => $person['profile_id']]
        ));

        Excel::assertDownloaded('perfiles-comisionables.xlsx', function (CommissionProfileEarnersExport $export) {
            $rows = $export->array();
            $this->assertCount(2, $rows);
            $this->assertCount(count($export->headings()), $rows[0]);
            $this->assertSame('Octubre', $rows[0][0]);
            $this->assertSame('180928', $rows[0][10]);
            $this->assertEquals(100, $rows[0][11]);
            $this->assertEquals(50, $rows[0][13]);
            $this->assertSame('180927', $rows[1][10]);
            $this->assertEquals(200, $rows[1][11]);
            $this->assertSame('Promocion especial', $rows[1][23]);
            return true;
        });
    }
}
