<?php

namespace Tests\Feature;

use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DeletedProfileVersionsMigrationTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_deleted_profiles_stop_calculating_in_mutable_months_only(): void
    {
        Carbon::setTestNow('2026-10-16 12:00:00');
        Config::set('database.connections.budget', [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
            'foreign_key_constraints' => true,
        ]);
        DB::purge('budget');

        Schema::connection('budget')->create('budgets', function (Blueprint $table) {
            $table->id();
            $table->date('end_date');
            $table->boolean('is_closed')->nullable();
        });
        Schema::connection('budget')->create('commission_profile_families', function (Blueprint $table) {
            $table->id();
            $table->string('status');
        });
        Schema::connection('budget')->create('commission_profiles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('budget_id')->nullable();
            $table->unsignedBigInteger('family_id');
            $table->boolean('is_active');
        });

        $db = DB::connection('budget');
        $db->table('budgets')->insert([
            ['id' => 22, 'end_date' => '2026-09-30', 'is_closed' => null],
            ['id' => 23, 'end_date' => '2026-10-31', 'is_closed' => null],
            ['id' => 24, 'end_date' => '2026-11-30', 'is_closed' => null],
            ['id' => 25, 'end_date' => '2026-08-31', 'is_closed' => true],
            ['id' => 26, 'end_date' => '2026-10-12', 'is_closed' => null],
        ]);
        $db->table('commission_profile_families')->insert([
            ['id' => 1, 'status' => 'deleted'],
            ['id' => 2, 'status' => 'active'],
        ]);
        $db->table('commission_profiles')->insert([
            ['id' => 1, 'budget_id' => 22, 'family_id' => 1, 'is_active' => true],
            ['id' => 2, 'budget_id' => 23, 'family_id' => 1, 'is_active' => true],
            ['id' => 3, 'budget_id' => 24, 'family_id' => 1, 'is_active' => true],
            ['id' => 4, 'budget_id' => 23, 'family_id' => 2, 'is_active' => true],
            ['id' => 5, 'budget_id' => 25, 'family_id' => 1, 'is_active' => true],
            ['id' => 6, 'budget_id' => 26, 'family_id' => 1, 'is_active' => true],
        ]);

        $migration = require database_path('migrations/2026_10_16_000002_deactivate_deleted_profile_versions.php');
        $migration->up();

        $this->assertSame([1, 0, 0, 1, 1, 1], $db->table('commission_profiles')
            ->orderBy('id')->pluck('is_active')->map(fn ($value) => (int) $value)->all());
    }
}
