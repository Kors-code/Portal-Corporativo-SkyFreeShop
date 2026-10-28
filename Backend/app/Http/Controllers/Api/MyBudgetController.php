<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MyBudgetController extends Controller
{
    private function sellerId(Request $request): int
    {
        $code = trim((string) ($request->user()?->seller_code ?? ''));
        abort_if($code === '', 422, 'Tu usuario no tiene un código de vendedor asignado.');
        $id = DB::connection('budget')->table('users')->where('codigo_vendedor', $code)->value('id');
        abort_unless($id, 404, 'No existe una persona de comisiones asociada a tu usuario.');
        return (int) $id;
    }

    public function specialistSales(Request $request, AdvisorController $advisors)
    {
        $data = $request->validate(['budget_id' => ['required', 'integer', 'min:1']]);
        $id = $this->sellerId($request);
        $assignment = DB::connection('budget')->table('advisor_specialists')
            ->where('user_id', $id)->where('budget_id', $data['budget_id'])->orderByDesc('id')->first();
        abort_unless($assignment, 403, 'No tienes una asignación de especialista en este presupuesto.');

        // Ignore any client-supplied user_id or business line. Identity and
        // assignment always come from the authenticated account and database.
        $query = ['budget_id' => $data['budget_id'], 'user_id' => $id];
        if (in_array($assignment->business_line ?? null, ['montblanc', 'parbel'], true)) {
            $query['business_line'] = $assignment->business_line;
        }
        $ownRequest = $request->duplicate($query);
        return $advisors->activeSpecialistsSales($ownRequest);
    }

    public function sellerDetail(Request $request, CommissionReportController $commissions)
    {
        return $commissions->bySellerDetail($request, $this->sellerId($request));
    }
}
