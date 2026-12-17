<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * Precarga los concursos vigentes informados por los proveedores (dic 2026):
 * La Hechicera, Coloma y Parce. Solo inserta si no existe un concurso con el
 * mismo nombre, para no pisar ediciones hechas desde el portal.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach ($this->contests() as $order => $def) {
            $db = DB::connection('budget');
            if ($db->table('contests')->where('name', $def['contest']['name'])->exists()) {
                continue;
            }

            $now = now();
            $contest = $def['contest'] + [
                'is_active' => true,
                'sort_order' => $order,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            $id = $db->table('contests')->insertGetId($contest);

            foreach ($def['tracks'] as $i => $t) {
                $db->table('contest_tracks')->insert($t + [
                    'contest_id' => $id, 'sort_order' => $i, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
            foreach ($def['filters'] as $i => $f) {
                $db->table('contest_filters')->insert($f + [
                    'contest_id' => $id, 'sort_order' => $i, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
            foreach ($def['push_rates'] as $i => [$label, $value]) {
                $db->table('contest_push_rates')->insert([
                    'contest_id' => $id, 'label' => $label, 'value' => $value, 'sort_order' => $i,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::connection('budget')->table('contests')
            ->whereIn('name', array_map(fn ($d) => $d['contest']['name'], $this->contests()))
            ->delete();
    }

    private function track(array $values): array
    {
        return array_merge([
            'pdvs' => null,
            'metric' => 'usd',
            'target_metric' => 'usd',
            'mode' => 'top',
            'winner_count' => null,
            'advisor_target' => null,
            'store_target' => null,
            'period' => 'contest',
            'monthly_targets' => null,
            'show_breakdown' => false,
        ], $values);
    }

    private function filter(string $type, string $value, ?string $label = null, ?float $target = null): array
    {
        return ['type' => $type, 'value' => $value, 'label' => $label, 'target' => $target];
    }

    private function contests(): array
    {
        return [
            [
                'contest' => [
                    'name' => 'La Hechicera',
                    'sponsor' => 'La Hechicera',
                    'section_title' => 'Concurso de asesores',
                    'headline' => 'Viaje a Barranquilla',
                    'tagline' => null,
                    'rules' => implode("\n", [
                        '**Departures:** la tienda debe llegar a USD 150.000 y ganan los **primeros 7 asesores en llegar a USD 7.000** en ventas de La Hechicera (cuenta el orden de llegada).',
                        '**Arrivals:** la tienda debe llegar a USD 12.000 y gana el **asesor que más venda** al cierre del concurso.',
                    ]),
                    'prize' => 'Viaje a Barranquilla (1 persona por ganador) y un kit.',
                    'notes' => 'Para tener premio se necesitan las dos cosas: que la tienda cumpla su meta y que el asesor cumpla la suya. Si la tienda no llega a la meta, no hay premio. El resultado final se valida después del 31 de diciembre, con devoluciones y anulaciones. Las ventas de LDC y Cartagena no cuentan.',
                    'warning' => 'Estamos confirmando con La Hechicera: si las ventas de Departures y Arrivals se suman para el asesor que vende en las dos, y cómo se cuentan las devoluciones.',
                    'push_title' => 'Pago por venta',
                    'push_subtitle' => 'Lo paga La Hechicera directo al asesor · vigente del 17 nov 2026 al 31 ene 2027',
                    'push_notes' => 'Los minis no tienen push money.',
                    'starts_on' => '2026-10-01',
                    'ends_on' => '2026-12-31',
                    'excluded_seller_ids' => json_encode([]),
                    'excluded_label' => 'B.A. · aparte',
                ],
                'tracks' => [
                    $this->track([
                        'name' => 'Departures', 'pdvs' => json_encode(['COLS1']), 'mode' => 'race',
                        'winner_count' => 7, 'advisor_target' => 7000, 'store_target' => 150000,
                    ]),
                    $this->track([
                        'name' => 'Arrivals', 'pdvs' => json_encode(['COLS2']), 'mode' => 'top',
                        'winner_count' => 1, 'store_target' => 12000,
                    ]),
                ],
                'filters' => [
                    $this->filter('brand', 'HECHICERA', 'Todas las referencias La Hechicera'),
                    $this->filter('provider', 'HECHICERA', 'Proveedor La Hechicera'),
                ],
                'push_rates' => [
                    ['Reserva Familiar 700 ml (180887) · por botella', 'USD 1,50'],
                    ['Serie Experimental 700 ml (180889, 180890) · por botella', 'USD 2,00'],
                    ['Pack Familia (3 botellas por USD 150) · por pack', 'USD 5,50'],
                    ['Mix and Match Serie Experimental (3 por USD 166) · por pack', 'USD 6,00'],
                    ['Luxury Duo (181065) · por duo', 'USD 4,00'],
                    ['VAP Serie Experimental 2 (181124) · por VAP', 'USD 2,00'],
                ],
            ],
            [
                'contest' => [
                    'name' => 'Coloma',
                    'sponsor' => 'Ron Coloma',
                    'section_title' => 'Concurso de ron',
                    'headline' => 'Glamping para dos',
                    'tagline' => 'Vende Ron Coloma y gana',
                    'rules' => implode("\n", [
                        '**Referencias:** Coloma Rum 8 años 700 ml (181076), Coloma Rum 15 años 700 ml (181077) y Coloma Single Cask 700 ml (180994).',
                        '**Meta del equipo:** 250 botellas en todo el periodo. La meta activa los premios.',
                        '**Ganadores:** los 2 asesores con más ventas de ron en USD.',
                    ]),
                    'prize' => 'Una noche de glamping para dos personas, para cada uno de los 2 ganadores.',
                    'notes' => 'Solo cuentan las ventas registradas con tu código de asesor. Las que quedan como “ventas mostrador” no suman.',
                    'warning' => null,
                    'push_title' => 'Push money · Cartagena y LDC',
                    'push_subtitle' => 'Octubre 2026 – enero 2027 · Cartagena, LDC Medellín y LDC Cali · pago por botella vendida',
                    'push_notes' => 'Se paga cada dos meses, directo del proveedor al asesor. Acuérdate de registrar siempre tu código de asesor en cada venta.',
                    'starts_on' => '2026-11-01',
                    'ends_on' => '2027-01-31',
                    'excluded_seller_ids' => json_encode([]),
                    'excluded_label' => null,
                ],
                'tracks' => [
                    $this->track([
                        'name' => 'Departures y Arrivals', 'pdvs' => json_encode(['COLS1', 'COLS2']),
                        'metric' => 'usd', 'target_metric' => 'units', 'mode' => 'top',
                        'winner_count' => 2, 'store_target' => 250,
                    ]),
                ],
                'filters' => [
                    $this->filter('product_code', '181076', 'Coloma Rum 8 años 700 ml'),
                    $this->filter('product_code', '181077', 'Coloma Rum 15 años 700 ml'),
                    $this->filter('product_code', '180994', 'Coloma Single Cask 700 ml'),
                ],
                'push_rates' => [
                    ['Coloma y Júbilo', 'COP 5.000'],
                    ['Convier', 'COP 2.000'],
                ],
            ],
            [
                'contest' => [
                    'name' => 'Parce',
                    'sponsor' => 'Good One Global (Parce)',
                    'section_title' => 'Push money mensual',
                    'headline' => 'Pago por botella según la meta del mes',
                    'tagline' => null,
                    'rules' => implode("\n", [
                        'Cada mes hay una meta de botellas para los 3 productos juntos. Si el mes **cumple** la meta se paga la tarifa alta; si **no cumple**, la tarifa baja.',
                        'Cuentan las ventas de todas las tiendas de Colombia, menos zona franca.',
                        'La meta se mide con el total de los 3 productos, no por producto.',
                    ]),
                    'prize' => null,
                    'notes' => 'Lo paga Good One Global (Parce) directo al asesor. El avance del portal incluye solo las ventas cargadas en el portal.',
                    'warning' => null,
                    'push_title' => 'Tarifas por botella (USD)',
                    'push_subtitle' => 'No cumple · Cumple',
                    'push_notes' => null,
                    'starts_on' => '2026-01-01',
                    'ends_on' => '2026-12-31',
                    'excluded_seller_ids' => json_encode([]),
                    'excluded_label' => null,
                ],
                'tracks' => [
                    $this->track([
                        'name' => 'Meta del mes · 3 productos juntos',
                        'metric' => 'units', 'target_metric' => 'units', 'mode' => 'target',
                        'period' => 'monthly', 'store_target' => 970,
                        'monthly_targets' => json_encode(['2026-11' => 960, '2026-12' => 970]),
                        'show_breakdown' => true,
                    ]),
                ],
                'filters' => [
                    $this->filter('product_code', '180913', 'Parce Brothers Blend 75 cl', 200),
                    $this->filter('product_code', '180406', 'Parce Rum 8 años 75 cl', 350),
                    $this->filter('product_code', '180407', 'Parce Rum 12 años 75 cl', 420),
                ],
                'push_rates' => [
                    ['Parce Brothers Blend 75 cl (180913)', '0,40 · 0,60'],
                    ['Parce Rum 8 años 75 cl (180406)', '0,60 · 0,80'],
                    ['Parce Rum 12 años 75 cl (180407)', '0,80 · 1,00'],
                ],
            ],
        ];
    }
};
