<?php
declare(strict_types=1);
/** Fixture untuk screenshot offline, bukan data demo aplikasi. CLI only. */
if (PHP_SAPI !== 'cli') {http_response_code(404);exit;}
require dirname(__DIR__).'/app/bootstrap.php';
$role = ($argv[1] ?? 'staff') === 'admin' ? 'admin' : 'staff';
$scenario = $argv[2] ?? 'data';
$group=$role;$page=$role;$title='Dashboard '.ucfirst($role);
$user=['id'=>91,'name'=>$role==='admin'?'Admin QA':'Staff QA','email'=>$role.'@example.test','role'=>$role,'is_active'=>1];
$_GET['r']=$role.'-dashboard';
$_SESSION=[];
$dashboardError=$scenario==='error';
$dashboard=[
  'today'=>'2026-12-06','generatedAt'=>'06/12/2026 10:00 WIB',
  'startToday'=>$scenario==='empty'?0:2,
  'waitingCancel'=>$scenario==='empty'?0:1,
  'booked30'=>$scenario==='empty'?0:8,
  'paid30'=>$scenario==='empty'?0:425000,
  'recent'=>[], 'pending'=>[], 'inventoryToday'=>[], 'bookings7'=>[], 'cancellations7'=>[],
];
if($scenario==='data'){
  $dashboard['recent']=[
    ['booking_code'=>'NGG-QA-0001','product_name'=>'TEST - Tenda Camping','quantity'=>1,'start_date'=>'2026-12-09','end_date'=>'2026-12-16','status'=>'confirmed','payment_status'=>'paid'],
    ['booking_code'=>'NGG-QA-0002','product_name'=>'TEST - Paket Camping','quantity'=>1,'start_date'=>'2026-12-10','end_date'=>'2026-12-12','status'=>'pending','payment_status'=>'unpaid']
  ];
  $dashboard['pending']=[['booking_code'=>'NGG-QA-0003','product_name'=>'TEST - Tenda Camping','requested_at'=>'2026-12-06']];
  $dashboard['inventoryToday']=[['product_name'=>'TEST - Tenda Camping','total_units'=>10,'allocated_today'=>2,'maintenance_units'=>1]];
}
foreach(range(0,6) as $i){
  $value=$scenario==='data'?[$i===4?2:0,$i===1?1:0]:[0,0];
  $dashboard['bookings7'][]=['date'=>sprintf('2026-12-%02d',$i+1),'label'=>($i+1).'/12','total'=>$value[0]];
  $dashboard['cancellations7'][]=['date'=>sprintf('2026-12-%02d',$i+1),'label'=>($i+1).'/12','total'=>$value[1]];
}
if($dashboardError)$dashboard=null;
$template=dirname(__DIR__).'/resources/views/'.$group.'/'.$page.'.php';
require dirname(__DIR__).'/resources/views/layouts/public.php';
