<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Reglas de Mauro (18-nov-2026): el degustador (Jose Rivillas) queda fuera de
 * los rankings de todos los concursos. VENTAS MOSTRADOR se excluye en el
 * servicio por nombre. Sus ventas siguen sumando a la meta de la tienda.
 */
return new class extends Migration
{
    private const NAMES = ['JOSE ALEJANDRO RIVILLAS GOMEZ'];

    public function up(): void
    {
        $db = DB::connection('budget');
        if (! Schema::connection('budget')->hasTable('contests')) {
            return;
        }

        $ids = $db->table('users')
            ->whereIn(DB::raw('UPPER(TRIM(name))'), self::NAMES)
            ->pluck('id')->map(fn ($id) => (int) $id)->all();
        if (! $ids) {
            return;
        }

        foreach ($db->table('contests')->get(['id', 'excluded_seller_ids']) as $contest) {
            $current = json_decode((string) $contest->excluded_seller_ids, true) ?: [];
            $merged = array_values(array_unique(array_map('intval', array_merge($current, $ids))));
            $db->table('contests')->where('id', $contest->id)->update([
                'excluded_seller_ids' => json_encode($merged),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Sin reversa: la lista de excluidos se edita desde el administrador.
    }
};
