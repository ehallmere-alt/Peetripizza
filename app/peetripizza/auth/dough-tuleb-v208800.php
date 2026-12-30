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
 *  'state'=>'ok' | 'unknown' (no order seen yesterday or today), 'read'=>'HH:MM' the site was last read yesterday, '' = it was not,
 *  'usual'=>yesterday was a usual order day (Mon, Wed, Fri, not a holiday): only then the card stands out]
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
    // 27.12: 15 tubs ordered on a Saturday were not in our data, so a missing order is never shown as «nothing comes».
    $f=pp1941_dir().'/dough-site-'.$id.'.json';$j=is_file($f)?json_decode((string)@file_get_contents($f),true):null;
    return ['list'=>[],'state'=>'unknown','usual'=>in_array((int)$yest->format('N'),[1,3,5],true)&&!(function_exists('pp213700_name')&&pp213700_name($yest->format('Y-m-d'))!==''),'read'=>(string)(pp208800_seen($j,'')[$yest->format('Y-m-d')]??'')];
}
