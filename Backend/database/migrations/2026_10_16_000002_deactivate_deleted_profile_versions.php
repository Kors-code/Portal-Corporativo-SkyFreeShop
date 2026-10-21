<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $budget = DB::connection('budget');
        $reviewCutoff = now('America/Bogota')->subDays(4)->toDateString();

        $budget->table('commission_profiles')
            ->whereIn('family_id', $budget->table('commission_profile_families')
                ->where('status', 'deleted')->select('id'))
            ->whereIn('budget_id', $budget->table('budgets')
                ->where(function ($query) {
                    $query->whereNull('is_closed')->orWhere('is_closed', false);
                })
                ->whereDate('end_date', '>', $reviewCutoff)
                ->select('id'))
            ->update(['is_active' => false]);
    }

    public function down(): void
    {
        // Reactivating deleted profiles during rollback would change commission results.
    }
};
