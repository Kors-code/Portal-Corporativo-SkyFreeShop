<?php
require '/var/www/skyfree/vendor/autoload.php';
$app=require '/var/www/skyfree/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
Illuminate\Support\Facades\Log::swap(new Psr\Log\NullLogger);
$live=in_array('--live',$argv,true);
if (!$live) require __DIR__.'/CandidateService.php';
require __DIR__.'/CandidateController.php';
require __DIR__.'/BaselineController.php';
require '/root/skyfree-commissions-generator-audit-20261023/CommissionAuditService.php';
$db=Illuminate\Support\Facades\DB::connection('budget');
$db->statement('SET SESSION TRANSACTION READ ONLY');
function check($condition,$message){if(!$condition)throw new RuntimeException($message);}
function clean($data){unset($data['budget']['calculation_mode']);return $data;}
$user=new App\Models\User;
$user->setRawAttributes(['id'=>0,'role'=>'super_admin']);
function req($params){global $user;$r=Illuminate\Http\Request::create('/','GET',$params);$r->setUserResolver(fn()=>$user);return $r;}
$old=new App\Http\Controllers\Api\CommissionMonthlyTargetBaselineController;
$new=$live ? new App\Http\Controllers\Api\CommissionReportController : new App\Http\Controllers\Api\CommissionMonthlyTargetCandidateController;
$service=app(App\Services\CommissionService::class);
$audit=new App\Services\CommissionAuditService;
$budgets=$db->table('budgets')->orderByDesc('start_date')->limit(2)->get();
$summary=[];
foreach($budgets as $b){
 $params=['budget_id'=>$b->id];
 $before=$old->bySeller(req($params))->getData(true);
 $after=$new->bySeller(req($params))->getData(true);
 check(clean($before)==clean($after),'Monthly report changed: '.$b->id);
 $cutoff=min(Carbon\Carbon::parse($b->start_date)->addDays(18)->toDateString(),$b->end_date);
 $filteredParams=$params+['date_from'=>$b->start_date,'date_to'=>$cutoff];
 $filtered=$new->bySeller(req($filteredParams))->getData(true);
 check($filtered['budget']['target_amount']==$after['budget']['target_amount'],'Monthly target changed');
 check($filtered['budget']['total_turns']==$after['budget']['total_turns'],'Total turns changed');
 check($filtered['budget']['target_is_prorated']===false,'Proration flag');
 $seller=(int)($b->id==23 ? 22 : ($filtered['sellers'][0]['user_id']??0));
 if(!$seller)continue;
 $snapshot=fn()=>serialize([$db->table('budget_user_totals')->where('budget_id',$b->id)->where('user_id',$seller)->get(),$db->table('budget_user_category_totals')->where('budget_id',$b->id)->where('user_id',$seller)->orderBy('category_group')->get()]);
 $storedBefore=$snapshot();
 $preview=$service->previewForBudgetRange((int)$b->id,$b->start_date,$cutoff,[$seller]);
 $cutoffBudget=clone $b;$cutoffBudget->end_date=$cutoff;
 $expected=$audit->audit($cutoffBudget,$seller);
 $expectedCop=round($expected['totals'][$seller]['total_commission_cop']??0,2);
 $row=collect($filtered['sellers'])->firstWhere('user_id',$seller);
 check(abs($expectedCop-($row['total_commission_cop']??0))<0.01,'Report differs from original generator');
 check(abs($expectedCop-($preview['users'][$seller]['total_commission_cop']??0))<0.01,'Preview differs from original generator');
 $normalDetail=$new->bySellerDetail(req($params),$seller)->getData(true);
 $oldDetail=$old->bySellerDetail(req($params),$seller)->getData(true);
 check(clean($normalDetail)==clean($oldDetail),'Monthly detail changed');
 $detail=$new->bySellerDetail(req($filteredParams),$seller)->getData(true);
 check(abs($expectedCop-$detail['totals']['total_commission_cop'])<0.01,'List/detail commission differs');
 check(abs($row['target_usd']-$detail['user_budget_usd'])<0.01,'List/detail target differs');
 foreach($detail['categories'] as $category){
  $key=$category['classification_key'];
  check(abs(($expected['categories'][$key]['commission_cop']??0)-$category['commission_sum_cop'])<0.01,'Category differs from generator '.$key);
 }
 check($storedBefore===$snapshot(),'Stored commissions changed');
 if($b->id==23){check($expectedCop===2636782.31,'Diego audited commission');check($filtered['budget']['target_amount']==1000000,'Diego budget');check(abs($row['target_usd']-41787.31)<0.01,'Diego target');}
 $summary[]=['budget_id'=>$b->id,'user_id'=>$seller,'cutoff'=>$cutoff,'monthly_target'=>$filtered['budget']['target_amount'],'user_target'=>$row['target_usd'],'commission_cop'=>$expectedCop];
}
check(count($summary)>0,'No budgets verified');
echo json_encode(['status'=>'MONTHLY_TARGET_VERIFY_OK','live'=>$live,'monthly_flow_unchanged'=>true,'generator_parity'=>true,'stored_records_unchanged'=>true,'results'=>$summary],JSON_PRETTY_PRINT),PHP_EOL;
