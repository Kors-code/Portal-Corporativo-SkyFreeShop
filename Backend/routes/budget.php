<?php

use App\Http\Controllers\Api\BudgetContextController;
use App\Http\Controllers\Api\BudgetController;
use App\Http\Controllers\Api\CommissionProfileController;
use App\Http\Controllers\Api\CommissionReportController;
use App\Http\Controllers\Api\MyBudgetController;
use App\Http\Controllers\Api\CommissionLideres;
use App\Http\Controllers\Api\ReportController;
use Illuminate\Support\Facades\Route;

// Included inside api/v1 with the relevant authentication middleware already
// applied. Web and mobile use the same capabilities and controllers.
Route::prefix('budget')->group(function () {
    Route::middleware('budget.module')->prefix('context')->group(function () {
        Route::get('budgets', [BudgetContextController::class, 'index']);
        Route::get('active', [BudgetContextController::class, 'active']);
        Route::get('targets', [BudgetContextController::class, 'targets'])
            ->middleware('permission:budget.admin.view,budget.commissions.view,budget.commissions.manage,budget.advisors.view,budget.advisors.manage,budget.leader.view,budget.leader.manage');
    });

    Route::prefix('me')->group(function () {
        Route::get('commissions', [CommissionReportController::class, 'myCommissions'])->middleware('permission:commissions.user.view');
        Route::get('commissions/export', [CommissionReportController::class, 'myExport'])->middleware('permission:commissions.user.view');
        Route::get('profiles', [CommissionProfileController::class, 'myCommissions'])->middleware('permission:commission_profiles.my.view');
        Route::get('specialist-sales', [MyBudgetController::class, 'specialistSales'])->middleware('permission:commissions.asesorSpecialist.view');
        Route::get('specialist-detail', [MyBudgetController::class, 'sellerDetail'])->middleware('permission:commissions.asesorSpecialist.view');
    });

    Route::prefix('supervision')->group(function () {
        Route::middleware('permission:budget.commissions.view')->group(function () {
            Route::get('advisors', [CommissionReportController::class, 'bySeller']);
            Route::get('advisors/{userId}', [CommissionReportController::class, 'bySellerDetail']);
            Route::get('advisors/{userId}/export', [CommissionReportController::class, 'exportSellerDetail']);
        });
        Route::middleware('permission:budget.cashier.view')->group(function () {
            Route::get('cashiers', [ReportController::class, 'cashierAwards']);
            Route::get('cashiers/export', [ReportController::class, 'cashierAwardsExport']);
            Route::get('cashiers/{userId}/categories', [ReportController::class, 'cashierCategories']);
        });
        Route::middleware('permission:budget.leader.view')->group(function () {
            Route::get('leaders', [CommissionLideres::class, 'index']);
            Route::get('leaders/config', [CommissionLideres::class, 'getConfig']);
            Route::get('leaders/summary', [CommissionLideres::class, 'summary']);
            Route::get('leaders/{budgetId}/store-split', [CommissionLideres::class, 'getStoreSplit']);
            Route::get('leaders/{id}/absences', [CommissionLideres::class, 'listAbsences']);
        });
    });

    Route::prefix('administration')->group(function () {
        Route::get('budgets', [BudgetController::class, 'index'])->middleware('permission:budget.admin.view');
        Route::get('active', [BudgetController::class, 'active'])->middleware('permission:budget.admin.view');
        Route::post('budgets', [BudgetController::class, 'store'])->middleware('permission:budget.edit');
        Route::put('budgets/{id}', [BudgetController::class, 'update'])->middleware('permission:budget.edit');
        Route::delete('budgets/{id}', [BudgetController::class, 'destroy'])->middleware('permission:budget.delete');
        Route::post('budgets/{id}/close', [BudgetController::class, 'close'])->middleware('permission:budget.close');
    });
});
