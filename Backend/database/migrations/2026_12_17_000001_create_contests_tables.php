<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Concursos y push money de proveedores.
 *
 * Un concurso define reglas (texto para el asesor), los productos que cuentan
 * (filtros por codigo, marca o proveedor) y una o varias "pistas" de medicion
 * (por ejemplo Departures y Arrivals). El avance y los rankings se calculan en
 * vivo sobre la tabla sales; aqui solo se guarda la configuracion.
 */
return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection('budget');

        if (! $schema->hasTable('contests')) {
            $schema->create('contests', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120);
                $table->string('sponsor', 160)->nullable();
                $table->string('section_title', 120)->nullable();
                $table->string('headline', 160)->nullable();
                $table->string('tagline', 160)->nullable();
                $table->text('rules')->nullable();
                $table->text('prize')->nullable();
                $table->text('notes')->nullable();
                $table->text('warning')->nullable();
                $table->string('push_title', 160)->nullable();
                $table->string('push_subtitle', 255)->nullable();
                $table->text('push_notes')->nullable();
                $table->date('starts_on');
                $table->date('ends_on');
                $table->boolean('is_active')->default(true)->index();
                $table->unsignedInteger('sort_order')->default(0);
                $table->json('excluded_seller_ids')->nullable();
                $table->string('excluded_label', 60)->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
            });
        }

        if (! $schema->hasTable('contest_tracks')) {
            $schema->create('contest_tracks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('contest_id')->constrained('contests')->cascadeOnDelete();
                $table->string('name', 120);
                // null = todas las tiendas. Ej: ["COLS1"] Departures, ["COLS2"] Arrivals.
                $table->json('pdvs')->nullable();
                // Metrica del ranking de asesores: usd | units.
                $table->string('metric', 10)->default('usd');
                // Metrica de la meta del equipo (puede diferir: Coloma rankea USD y mide botellas).
                $table->string('target_metric', 10)->default('usd');
                // race: los primeros N en llegar a advisor_target.
                // top: los N con mas ventas al cierre.
                // target: solo meta del equipo (push money mensual).
                $table->string('mode', 10)->default('top');
                $table->unsignedInteger('winner_count')->nullable();
                $table->decimal('advisor_target', 15, 2)->nullable();
                $table->decimal('store_target', 15, 2)->nullable();
                $table->string('period', 10)->default('contest'); // contest | monthly
                // {"2026-11": 960, "2026-12": 970} cuando period = monthly.
                $table->json('monthly_targets')->nullable();
                $table->boolean('show_breakdown')->default(false);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (! $schema->hasTable('contest_filters')) {
            $schema->create('contest_filters', function (Blueprint $table) {
                $table->id();
                $table->foreignId('contest_id')->constrained('contests')->cascadeOnDelete();
                $table->string('type', 20); // product_code | brand | provider
                $table->string('value', 160);
                $table->string('label', 160)->nullable();
                $table->decimal('target', 15, 2)->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
                $table->index(['contest_id', 'type']);
            });
        }

        if (! $schema->hasTable('contest_push_rates')) {
            $schema->create('contest_push_rates', function (Blueprint $table) {
                $table->id();
                $table->foreignId('contest_id')->constrained('contests')->cascadeOnDelete();
                $table->string('label', 255);
                $table->string('value', 120);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        $schema = Schema::connection('budget');
        $schema->dropIfExists('contest_push_rates');
        $schema->dropIfExists('contest_filters');
        $schema->dropIfExists('contest_tracks');
        $schema->dropIfExists('contests');
    }
};
