<?php
require '/var/www/skyfree/vendor/autoload.php';
$app=require '/var/www/skyfree/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$c=new App\Http\Controllers\Api\CommissionReportController;
$b=App\Models\Comisiones\Budget::where('start_date','<=','2026-10-19')->where('end_date','>=','2026-10-01')->orderByDesc('start_date')->firstOrFail();
$user=App\Models\Comisiones\User::whereRaw('LOWER(name) LIKE ?', ['%diego%osorio%'])->firstOrFail();
foreach ([['budget_id'=>$b->id], ['budget_id'=>$b->id,'date_from'=>'2026-10-01','date_to'=>'2026-10-19']] as $params) {
$r=Illuminate\Http\Request::create('/','GET',$params);
$data=$c->bySeller($r)->getData(true);
$seller=collect($data['sellers'])->firstWhere('user_id',$user->id);
echo json_encode(['params'=>$params,'budget'=>$data['budget'],'seller'=>$seller,'progress'=>$data['progress']],JSON_PRETTY_PRINT),PHP_EOL;
}
