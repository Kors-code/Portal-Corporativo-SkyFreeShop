<?php
require '/var/www/skyfree/vendor/autoload.php';
$app = require '/var/www/skyfree/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
$b = DB::connection('budget');
$data = [
 'budgets' => $b->table('budgets')->orderByDesc('start_date')->limit(3)->get(['id','name','start_date','end_date','is_closed']),
 'specialist_assignments' => $b->table('advisor_specialists')->select('budget_id','user_id','business_line')->orderByDesc('budget_id')->limit(30)->get(),
 'profile_assignments' => $b->table('commission_profile_users as a')->join('commission_profiles as p','p.id','=','a.commission_profile_id')->get(['a.user_id','a.valid_from','a.valid_to','p.name']),
 'accounts' => DB::table('users')->whereIn('role',['seller','especializado','degustador'])->get(['id','role','seller_code']),
 'budget_users' => $b->table('users')->whereIn('id', $b->table('advisor_specialists')->pluck('user_id')->merge($b->table('commission_profile_users')->pluck('user_id'))->unique())->get(['id','codigo_vendedor']),
];
$data['accounts'] = DB::table('users')->get(['id','role','seller_code']);
file_put_contents('/root/skyfree-perfiles-fotos-20261028/assignments.json', json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
chmod('/root/skyfree-perfiles-fotos-20261028/assignments.json', 0600);
$byCode = collect($data['budget_users'])->keyBy('codigo_vendedor');
$period = $data['budgets']->first();
$specialistIds = collect($data['specialist_assignments'])->where('budget_id', $period->id)->pluck('user_id');
$tasterIds = collect($data['profile_assignments'])->filter(fn ($row) => stripos($row->name, 'degustad') !== false && (!$row->valid_to || $row->valid_to >= date('Y-m-d')) && (!$row->valid_from || $row->valid_from <= date('Y-m-d')))->pluck('user_id');
$map = []; $report = [];
foreach ($data['accounts'] as $account) {
    $person = $byCode->get($account->seller_code);
    if (!$person) continue;
    $specialist = $specialistIds->contains($person->id);
    $taster = $tasterIds->contains($person->id);
    if (!$specialist && !$taster) continue;
    $target = $specialist && $taster ? 'conflict' : ($specialist ? 'especializado' : 'degustador');
    $report[] = ['account_id' => $account->id, 'current_role' => $account->role, 'target' => $target];
    if ($account->role === 'seller' && $target !== 'conflict') $map[$account->id] = $target;
}
file_put_contents('/root/skyfree-perfiles-fotos-20261028/role-map.json', json_encode($map, JSON_PRETTY_PRINT));
chmod('/root/skyfree-perfiles-fotos-20261028/role-map.json', 0600);
echo json_encode(['period' => $period->id, 'matches' => $report, 'map' => $map],JSON_PRETTY_PRINT)."\n";
