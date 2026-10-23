<?php
require '/var/www/skyfree/vendor/autoload.php';
$app = require '/var/www/skyfree/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
require __DIR__.'/CandidateController.php';
require __DIR__.'/BaselineController.php';
function check($condition, $message) { if (!$condition) throw new RuntimeException($message); }
function clean($data) { unset($data['budget']['budget_target_amount'], $data['budget']['target_is_prorated']); return $data; }
$user = new App\Models\User;
$user->setRawAttributes(['id'=>0, 'role'=>'super_admin']);
function requestFor($params) { global $user; $r=Illuminate\Http\Request::create('/', 'GET', $params); $r->setUserResolver(fn()=>$user); return $r; }
$old = new App\Http\Controllers\Api\CommissionRangeBaselineController;
$new = in_array('--live', $argv, true) ? new App\Http\Controllers\Api\CommissionReportController : new App\Http\Controllers\Api\CommissionRangeCandidateController;
$budgets = App\Models\Comisiones\Budget::orderByDesc('start_date')->limit(2)->get();
$tested=0;
foreach ($budgets as $budget) {
  $params=['budget_id'=>$budget->id];
  $before=$old->bySeller(requestFor($params))->getData(true);
  $after=$new->bySeller(requestFor($params))->getData(true);
  check(clean($before)==clean($after), 'Full period report unchanged: '.$budget->id);
  check($after['budget']['target_is_prorated']===false, 'Full period flag');
  $start=Carbon\Carbon::parse($budget->start_date)->toDateString();
  $end=Carbon\Carbon::parse($budget->end_date)->toDateString();
  $range=array_merge($params,['date_from'=>$start,'date_to'=>min($end,Carbon\Carbon::parse($start)->addDays(6)->toDateString())]);
  $filtered=$new->bySeller(requestFor($range))->getData(true);
  check($filtered['budget']['target_is_prorated']===true, 'Range flag');
  check($filtered['budget']['target_amount']<=$after['budget']['target_amount'], 'Prorated target');
  $seller=$filtered['sellers'][0]['user_id'] ?? $after['sellers'][0]['user_id'] ?? null;
  if ($seller) {
    $detailBefore=$old->bySellerDetail(requestFor($params),$seller)->getData(true);
    $detailAfter=$new->bySellerDetail(requestFor($params),$seller)->getData(true);
    check(clean($detailBefore)==clean($detailAfter), 'Full period detail unchanged');
    $detail=$new->bySellerDetail(requestFor($range),$seller)->getData(true);
    check($detail['budget']['target_is_prorated']===true, 'Range detail');
    foreach ($filtered['sellers'] as $row) {
      if ((int)$row['user_id']===(int)$seller) check(abs($detail['totals']['total_commission_cop']-$row['total_commission_cop'])<0.02, 'Range list/detail commission matches');
    }
  }
  $tested++;
}
check($tested>0, 'Budgets exist');
echo json_encode(['status'=>'COMMISSIONS_VERIFY_OK','budgets_tested'=>$tested,'full_period_unchanged'=>true,'range_and_detail'=>true]),PHP_EOL;
