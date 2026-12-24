<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.12.0 (owner 24.12 «На кухню добавь реальную историю заказов»).
 * The dough page history = what the pizzeria really ordered at Peetri Pizza, per day. Source: dough-site-days-<id>.json
 * (auth/os-v1941.php keeps every answer of todays-orders, 120 days; the site itself only answers for today).
 * A day the site was not read on is filled from our own orders that Peetri Pizza accepted (site_status sent).
 * Read only: nothing is written and nothing is requested here.
 */
require_once __DIR__.'/os-v1941.php';
require_once __DIR__.'/os-v19180.php';

/** Site product id → our key in api/dough.php ('' = not in our catalog). */
function pp201200_key(string $p): string {
    $p=mb_strtolower(trim($p),'UTF-8');
    foreach(['/^jahut/'=>'chilled','/^k[uüy]lmut/u'=>'frozen','/^t[aä]istera\D*20/u'=>'whole20','/^t[aä]istera\D*28/u'=>'whole28','/^puistejahu/'=>'flour','/^go\b/'=>'go','/^gluteeniva/'=>'glutenfree','/^focaccia/'=>'focaccia'] as $re=>$k)if(preg_match($re,$p))return $k;
    return '';
}

/** Newest first: [['day'=>'2026-12-23','orders'=>1,'time'=>'13:46','items'=>[['key','name','packages']]]] */
function pp201200_history(int $id,array $rows,array $catalog,DateTimeImmutable $now): array {
    $days=[];
    foreach(pp1941_days($id,$now->modify('-120 days')->format('Y-m-d'),$now->modify('+1 day')->format('Y-m-d')) as $d=>$v){
        $sum=[];
        foreach((array)($v['i']??[]) as $p=>$q){
            if((int)$q<1)continue;
            $k=pp201200_key((string)$p);$plain=pp19370_name((string)$p);
            $n=$k!==''?(string)($catalog[$k]['name']??$plain):mb_strtoupper(mb_substr($plain,0,1,'UTF-8'),'UTF-8').mb_substr($plain,1,null,'UTF-8');
            $sum[$n]=['key'=>$k,'name'=>$n,'packages'=>($sum[$n]['packages']??0)+(int)$q];
        }
        if($sum)$days[$d]=['day'=>(string)$d,'orders'=>max(1,(int)($v['n']??1)),'time'=>(string)($v['t']??''),'items'=>$sum];
    }
    $seen=$days;
    foreach($rows as $r){
        if(!is_array($r)||($r['site_status']??'')!=='sent')continue;
        try{$at=(new DateTimeImmutable((string)($r['site_sent_at']??'')))->setTimezone($now->getTimezone());}catch(Throwable $e){continue;}
        $d=$at->format('Y-m-d');if(isset($seen[$d]))continue;
        $days[$d]??=['day'=>$d,'orders'=>0,'time'=>'','items'=>[]];
        $days[$d]['orders']++;$days[$d]['time']=max($days[$d]['time'],$at->format('H:i'));
        foreach((array)($r['items']??[]) as $it){
            if(!is_array($it)||(int)($it['packages']??0)<1)continue;
            $n=(string)($it['name']??'');
            $days[$d]['items'][$n]=['key'=>(string)($it['key']??''),'name'=>$n,'packages'=>($days[$d]['items'][$n]['packages']??0)+(int)$it['packages']];
        }
    }
    krsort($days);
    return array_values(array_map(static function(array $x): array {$x['items']=array_values($x['items']);return $x;},$days));
}
