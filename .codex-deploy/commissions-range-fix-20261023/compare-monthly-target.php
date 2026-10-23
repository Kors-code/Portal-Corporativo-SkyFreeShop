<?php
require '/var/www/skyfree/vendor/autoload.php';
$app=require '/var/www/skyfree/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$c=new App\Http\Controllers\Api\CommissionReportController;
$b=App\Models\Comisiones\Budget::where('start_date','<=','2026-10-19')->where('end_date','>=','2026-10-01')->orderByDesc('start_date')->firstOrFail();
$user=App\Models\Comisiones\User::whereRaw('LOWER(name) LIKE ?', ['%diego%osorio%'])->firstOrFail();
$budgets=collect([$b]);
$method=new ReflectionMethod($c,'adjustedSellerTargetAmount');
$target=$method->invoke($c,$budgets,[$b->id]);
$calculate=new ReflectionMethod($c,'calculateRangeCommissions');
$result=$calculate->invoke($c,[$b->id],'2026-10-01','2026-10-19',$target,(float)$b->total_turns,null,[$user->id]);
echo json_encode(['monthly_target_range'=>$result['sellers'][$user->id]],JSON_PRETTY_PRINT),PHP_EOL;
