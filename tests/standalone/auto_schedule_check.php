<?php
require __DIR__.'/../../app/Support/BookingRules.php';
require __DIR__.'/../../app/Support/AutoScheduler.php';
use App\Support\AutoScheduler as A;
$f=0;function t($n,$c){global $f;echo($c?'ok  ':'FAIL')." $n\n";if(!$c)$f++;}
$slots=[['id'=>1,'label'=>'S1','start_time'=>'08:00','end_time'=>'09:40'],['id'=>2,'label'=>'S2','start_time'=>'09:40','end_time'=>'11:20'],['id'=>3,'label'=>'S3','start_time'=>'12:00','end_time'=>'13:40']];
$rooms=[['id'=>1,'name'=>'Kecil','building_id'=>1,'capacity'=>20,'facilities'=>['AC']],['id'=>2,'name'=>'Besar','building_id'=>1,'capacity'=>100,'facilities'=>['AC','Smart TV']]];
$p=A::parse("Rapat | 10 | 1\nSeminar | 80 | 2 | smart tv, AC\nrusak\n | 5 | 1\nX | 0 | 1");
t('parse 2 ok',count($p['activities'])===2);t('parse 3 errors',count($p['errors'])===3);
t('fasilitas',$p['activities'][1]['facilities']===['smart tv','AC']);
$r=A::plan($p['activities'],$rooms,$slots,['2026-11-02'=>[],'2026-11-03'=>[]]);
t('semua terjadwal',count($r['assigned'])===2&&!$r['unscheduled']);
$sem=array_values(array_filter($r['assigned'],fn($a)=>$a['title']==='Seminar'))[0];
t('seminar di Besar S1-S2',$sem['room_name']==='Besar'&&$sem['start_slot_id']===1&&$sem['end_slot_id']===2);
$rap=array_values(array_filter($r['assigned'],fn($a)=>$a['title']==='Rapat'))[0];
t('rapat di ruang terkecil',$rap['room_name']==='Kecil'&&$rap['date']==='2026-11-02');
// bentrok busy: Besar penuh tgl 2 -> seminar pindah tgl 3
$r=A::plan([$p['activities'][1]],$rooms,$slots,['2026-11-02'=>[2=>[['08:00','13:40']]],'2026-11-03'=>[]]);
t('hindari busy -> tgl 3',$r['assigned'][0]['date']==='2026-11-03');
// tidak ada tabrakan antar kegiatan batch
$acts=[];for($i=0;$i<6;$i++)$acts[]=['title'=>"K$i",'participants'=>50,'span'=>1,'facilities'=>[]];
$r=A::plan($acts,$rooms,$slots,['2026-11-02'=>[]]);
t('3 slot tertampung, 3 sisa',count($r['assigned'])===3&&count($r['unscheduled'])===3);
$ok=true;$seen=[];foreach($r['assigned'] as $a){$k=$a['date'].$a['room_id'].$a['start_slot_id'];if(isset($seen[$k]))$ok=false;$seen[$k]=1;}
t('tanpa tabrakan',$ok);
$r=A::plan([['title'=>'Besar','participants'=>500,'span'=>1,'facilities'=>[]]],$rooms,$slots,['2026-11-02'=>[]]);
t('alasan kapasitas',str_contains($r['unscheduled'][0]['reason'],'kapasitas'));
$r=A::plan([['title'=>'Panjang','participants'=>5,'span'=>4,'facilities'=>[]]],$rooms,$slots,['2026-11-02'=>[]]);
t('alasan sesi',str_contains($r['unscheduled'][0]['reason'],'sesi'));
echo $f?"$f GAGAL\n":"semua lolos\n";
