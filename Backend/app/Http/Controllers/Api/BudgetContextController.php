<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Comisiones\Budget;

class BudgetContextController extends Controller
{
    // This catalogue is deliberately minimal and shared by Budget modules.
    // It reveals period labels, never goals, prizes, sales or other users.
    public function index()
    {
        return response()->json(Budget::query()
            ->select(['id', 'name', 'start_date', 'end_date', 'is_closed'])
            ->orderByDesc('start_date')->get());
    }

    public function active()
    {
        $today = now()->toDateString();
        $budget = Budget::query()->select(['id', 'name', 'start_date', 'end_date', 'is_closed'])
            ->where('start_date', '<=', $today)->where('end_date', '>=', $today)
            ->orderByDesc('start_date')->first();

        return response()->json(['active' => $budget !== null, 'budget' => $budget]);
    }

    public function targets()
    {
        // Supervision/configuration screens need targets, but not the full
        // administrative model (cashier prizes, closure metadata, etc.).
        return response()->json(Budget::query()
            ->select(['id', 'name', 'start_date', 'end_date', 'is_closed', 'target_amount'])
            ->orderByDesc('start_date')->get());
    }
}
