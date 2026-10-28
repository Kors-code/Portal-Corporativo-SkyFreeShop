<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class BudgetModuleAccess
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        abort_unless($user, 401, 'No autenticado');
        if ($user->role === 'super_admin') return $next($request);
        $granted = $user->getAllPermissions()->pluck('name')->all();
        abort_unless(array_intersect(config('access.budget_modules', []), $granted), 403,
            'Necesitas acceso a una función de Presupuesto.');
        return $next($request);
    }
}
