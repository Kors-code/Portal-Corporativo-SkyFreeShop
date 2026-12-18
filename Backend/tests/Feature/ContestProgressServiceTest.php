<?php

namespace Tests\Feature;

use App\Models\Concursos\Contest;
use App\Services\Concursos\ContestProgressService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ContestProgressServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Config::set('database.connections.budget', [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
            'foreign_key_constraints' => true,
        ]);
        DB::purge('budget');
        Config::set('cache.default', 'array');

        $schema = Schema::connection('budget');
        $schema->create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name')->nullable();
            $t->string('codigo_vendedor')->nullable();
        });
        $schema->create('products', function (Blueprint $t) {
            $t->id();
            $t->string('product_code')->nullable();
            $t->string('description')->nullable();
            $t->string('brand')->nullable();
            $t->string('provider_name')->nullable();
        });
        $schema->create('sales', function (Blueprint $t) {
            $t->id();
            $t->date('sale_date');
            $t->string('pdv')->nullable();
            $t->string('status')->nullable();
            $t->unsignedBigInteger('product_id')->nullable();
            $t->unsignedBigInteger('seller_id')->nullable();
            $t->decimal('quantity', 12, 2)->nullable();
            $t->decimal('value_usd', 14, 2)->nullable();
        });

        (require database_path('migrations/2026_12_17_000001_create_contests_tables.php'))->up();
        (require database_path('migrations/2026_12_17_000003_seed_initial_contests.php'))->up();

        DB::connection('budget')->table('users')->insert([
            ['id' => 1, 'name' => 'ANA PEREZ', 'codigo_vendedor' => 'A1'],
            ['id' => 2, 'name' => 'luis gomez', 'codigo_vendedor' => 'L2'],
            ['id' => 3, 'name' => 'Brand Ambassador', 'codigo_vendedor' => 'B3'],
            ['id' => 4, 'name' => 'VENTAS MOSTRADOR', 'codigo_vendedor' => '0'],
            ['id' => 5, 'name' => 'JOSE ALEJANDRO RIVILLAS GOMEZ', 'codigo_vendedor' => '27791'],
        ]);
        DB::connection('budget')->table('products')->insert([
            ['id' => 10, 'product_code' => '180887', 'description' => 'Reserva Familiar', 'brand' => 'LA HECHICERA', 'provider_name' => 'X'],
            ['id' => 11, 'product_code' => '181076', 'description' => 'Coloma 8', 'brand' => 'COLOMA', 'provider_name' => 'Y'],
            ['id' => 12, 'product_code' => '180913', 'description' => 'Parce BB', 'brand' => 'PARCE', 'provider_name' => 'Z'],
            ['id' => 13, 'product_code' => '999999', 'description' => 'Otro', 'brand' => 'OTRA', 'provider_name' => 'W'],
        ]);
    }

    private function sale(string $date, string $pdv, int $product, ?int $seller, float $qty, float $usd, string $status = 'ACTIVO'): void
    {
        DB::connection('budget')->table('sales')->insert([
            'sale_date' => $date, 'pdv' => $pdv, 'product_id' => $product, 'status' => $status,
            'seller_id' => $seller, 'quantity' => $qty, 'value_usd' => $usd,
        ]);
    }

    public function test_exclusion_migration_and_short_names(): void
    {
        $this->sale('2026-11-02', 'COLS1', 10, 5, 1, 300);
        (require database_path('migrations/2026_12_18_000001_exclude_tasters_from_contests.php'))->up();
        $contest = Contest::query()->where('name', 'La Hechicera')->firstOrFail();
        $this->assertContains(5, $contest->excluded_seller_ids);

        $this->sale('2026-11-02', 'COLS1', 10, 1, 1, 300);
        $data = app(ContestProgressService::class)->build($contest->fresh(), null, true);
        $this->assertSame([1], array_column($data['tracks'][0]['ranking'], 'seller_id'));
    }

    public function test_race_orders_winners_by_arrival_and_skips_excluded(): void
    {
        // Luis llega primero a 7.000 aunque al corte Ana vende mas.
        $this->sale('2026-10-05', 'COLS1', 10, 2, 10, 7000);
        $this->sale('2026-11-01', 'COLS1', 10, 1, 10, 6000);
        $this->sale('2026-11-20', 'COLS1', 10, 1, 10, 2000);
        $this->sale('2026-11-21', 'COLS1', 10, 3, 10, 9000);     // excluido (B.A.)
        $this->sale('2026-11-22', 'COLS1', 13, 1, 10, 99999);    // otra marca: no cuenta
        $this->sale('2026-11-22', 'COLS2', 10, 1, 1, 500);       // Arrivals
        $this->sale('2026-11-23', 'COLS1', 10, null, 1, 100);    // venta sin asesor
        $this->sale('2026-11-23', 'COLS1', 10, 4, 1, 50);        // VENTAS MOSTRADOR: suma a la tienda, no al ranking
        $this->sale('2026-11-23', 'COLS1', 10, 2, 1, 5000, 'ANULADO'); // anulada: no cuenta
        $this->sale('2026-11-23', 'COLZ1', 10, 2, 1, 5000);      // zona franca: no cuenta

        $contest = Contest::query()->where('name', 'La Hechicera')->firstOrFail();
        $contest->update(['excluded_seller_ids' => [3]]);

        $data = app(ContestProgressService::class)->build($contest->fresh(), 1, true);
        $dep = $data['tracks'][0];

        $this->assertSame('2026-11-23', $data['cutoff']);
        $this->assertEqualsWithDelta(24150, $dep['total'], 0.01);
        // El excluido (B.A.) y VENTAS MOSTRADOR no aparecen en el ranking.
        $this->assertSame([1, 2], array_column($dep['ranking'], 'seller_id'));
        $this->assertSame(1, $dep['ranking'][0]['position']);
        $this->assertSame('2026-11-20', $dep['ranking'][0]['reached_at']);
        $this->assertSame('2026-10-05', $dep['ranking'][1]['reached_at']);
        $this->assertTrue($dep['ranking'][1]['in_prize_zone']);
        $this->assertTrue($dep['ranking'][0]['is_me']);
        $this->assertSame('Ana Perez', $dep['ranking'][0]['name']);
        $this->assertFalse($dep['target_met']);
        $this->assertGreaterThan(0, $dep['pace']['needed_per_day']);

        $arr = $data['tracks'][1];
        $this->assertEqualsWithDelta(500, $arr['total'], 0.01);
        $this->assertTrue($arr['ranking'][0]['in_prize_zone']);
    }

    public function test_coloma_ranks_by_usd_and_measures_team_target_in_bottles(): void
    {
        $this->sale('2026-11-02', 'COLS1', 11, 1, 3, 120);
        $this->sale('2026-11-03', 'COLS2', 11, 2, 5, 100);
        $this->sale('2026-11-04', 'COLS1', 11, 3, 1, 40);
        $this->sale('2026-11-05', 'COLS1', 11, 1, -1, -40);      // devolucion

        $contest = Contest::query()->where('name', 'Coloma')->firstOrFail();
        $track = app(ContestProgressService::class)->build($contest, null, true)['tracks'][0];

        $this->assertEqualsWithDelta(8, $track['total'], 0.01);
        $this->assertSame([2, 1, 3], array_column($track['ranking'], 'seller_id'));
        $this->assertTrue($track['ranking'][0]['in_prize_zone']);
        $this->assertTrue($track['ranking'][1]['in_prize_zone']);
        $this->assertFalse($track['ranking'][2]['in_prize_zone']);
    }

    public function test_parce_uses_current_month_target_and_reports_previous_month(): void
    {
        $this->sale('2026-11-10', 'COLS1', 12, 1, 961, 1);
        $this->sale('2026-12-05', 'COLS2', 12, 2, 100, 1);

        $contest = Contest::query()->where('name', 'Parce')->firstOrFail();
        $track = app(ContestProgressService::class)->build($contest, null, true)['tracks'][0];

        $this->assertSame('2026-12-01', $track['from']);
        $this->assertEquals(970, $track['target']);
        $this->assertEqualsWithDelta(100, $track['total'], 0.01);
        $this->assertSame([], $track['ranking']);
        $this->assertSame('Parce Brothers Blend 75 cl', $track['breakdown'][0]['label']);
        $this->assertEqualsWithDelta(100, $track['breakdown'][0]['value'], 0.01);
        $this->assertSame('Noviembre 2026', $track['previous']['label']);
        $this->assertTrue($track['previous']['target_met']);
    }

    public function test_product_preview_matches_filters(): void
    {
        $result = app(ContestProgressService::class)->matchingProducts([
            ['type' => 'brand', 'value' => 'hechicera'],
            ['type' => 'product_code', 'value' => '181076'],
        ]);

        $this->assertSame(2, $result['count']);
    }
}
