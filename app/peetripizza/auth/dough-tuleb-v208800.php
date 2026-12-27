<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.88.0 (owner 27.12 «Надо чтобы было видно сколько должно прийти теста, чтоб другая смена знала»,
 * «Заказали и на след день везут»): dough ordered today comes tomorrow, dough ordered yesterday comes today.
 * Source = the real orders of the history (pp201200_history). Read only: nothing is written or requested here.
 */

/** Packages in the words of the kitchen: [one, many, pieces in one ('' = pieces are not counted)]. */
const PP208800_UNIT=['chilled'=>['vann','vanni','palli'],'frozen'=>['kast','kasti','palli'],'whole20'=>['kast','kasti',''],'whole28'=>['kast','kasti',''],
    'flour'=>['kott','kotti',''],'go'=>['pakk','pakki',''],'glutenfree'=>['kast','kasti',''],'focaccia'=>['kott','kotti','']];

/**
 * ['list'=>[['when'=>'today'|'tomorrow','day','ordered','time','items'=>[['name','n','unit','sub']]]],
 *  'state'=>'ok' | 'none' (surely nothing on its way) | 'unknown' (yesterday was an order day, but it was not read until 15:05) | 'open' (order day, nothing ordered yet)]
 */
function pp208800_coming(int $id,array $real,array $catalog,DateTimeImmutable $now): array {
    $today=$now->format('Y-m-d');$yest=$now->modify('-1 day');$list=[];
    foreach([[$yest->format('Y-m-d'),$today,'today'],[$today,$now->modify('+1 day')->format('Y-m-d'),'tomorrow']] as [$from,$day,$when])
        foreach($real as $r){
            if(($r['day']??'')!==$from)continue;
            $items=[];
            foreach((array)($r['items']??[]) as $i){
                $n=(int)($i['packages']??0);if($n<1)continue;$k=(string)($i['key']??'');$u=PP208800_UNIT[$k]??null;
                $items[]=['name'=>(string)($i['name']??''),'n'=>$n,'unit'=>$u?$u[$n===1?0:1]:'','sub'=>$u&&$u[2]!==''?$n*(int)($catalog[$k]['pack']??0).' '.$u[2]:''];
            }
            if($items)$list[]=['when'=>$when,'day'=>$day,'ordered'=>$from,'time'=>(string)($r['time']??''),'items'=>$items];
        }
    if($list)return ['list'=>$list,'state'=>'ok'];
    $orderDay=static fn(DateTimeImmutable $d): bool=>in_array((int)$d->format('N'),[1,3,5],true);
    if($orderDay($yest)){
        $f=pp1941_dir().'/dough-site-'.$id.'.json';$j=is_file($f)?json_decode((string)@file_get_contents($f),true):null;
        $seen=(string)(pp208800_seen($j,'')[$yest->format('Y-m-d')]??'');
        return ['list'=>[],'state'=>$seen>='15:05'?'none':'unknown'];
    }
    return ['list'=>[],'state'=>$orderDay($now)?'open':'none'];
}
