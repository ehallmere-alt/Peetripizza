<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.46 (owner 26.12, item 137) — «Оценка после еды»: stars and one ready word from the order page behind the SMS link.
 * Kept: private_data/order-rating-<pizzeria>.json {'r':{short hash of the link:{d:day,at,n:1…5,w:word key,o:order number}}}, 400 days, the last 3000.
 * No name, phone, address, IP or free text. Shown in Robinsoni OS → Aruanne. Nothing goes to peetripizza.ee.
 */
const PP204300_WORDS=['maitsev'=>'Maitsev','kuum'=>'Kuum','varske'=>'Värske','lahke'=>'Lahke köök','jahe'=>'Jahe','korbenud'=>'Kõrbenud','puudu'=>'Midagi puudu','vale'=>'Vale tellimus'];

function pp204300_save(int $id,string $hash,int $n,string $w,string $order,int $now): void {
    pp155_locked($id,'order-rating',true,static function(array &$data)use($hash,$n,$w,$order,$now):void{
        $R=is_array($data['r']??null)?$data['r']:[];$k='h'.substr($hash,0,20);
        $day=(new DateTimeImmutable('@'.$now))->setTimezone(new DateTimeZone('Europe/Tallinn'))->format('Y-m-d');
        $R[$k]=['d'=>(string)($R[$k]['d']??$day),'at'=>(int)($R[$k]['at']??$now),'n'=>$n,'w'=>$w,'o'=>preg_match('/^[0-9A-Za-z-]{1,20}$/D',$order)?$order:''];
        $old=$now-400*86400;$R=array_filter($R,static fn($x)=>is_array($x)&&(int)($x['at']??0)>$old);
        $data=['r'=>array_slice($R,-3000,null,true)];
    });
}
/** Stars the customer already gave on this link, 0 = none. */
function pp204300_given(int $id,string $hash): int {
    try{$j=pp155_read_json(pp155_dir().'/order-rating-'.$id.'.json');return max(0,min(5,(int)($j['r']['h'.substr($hash,0,20)]['n']??0)));}catch(Throwable $e){return 0;}
}
/** Answers since $from (Y-m-d): [['id','k','d','at','n','w','o'],…], newest first. */
function pp204300_rows(array $ids,string $from): array {
    if(!function_exists('pp155_read_json'))require_once dirname(__DIR__).'/api/tracking-store.php';
    $o=[];
    foreach($ids as $id){
        try{$j=pp155_read_json(pp155_dir().'/order-rating-'.(int)$id.'.json');}catch(Throwable $e){continue;}
        foreach((array)($j['r']??[]) as $k=>$r)if(is_array($r)&&($n=(int)($r['n']??0))>=1&&$n<=5&&(string)($r['d']??'')>=$from)
            $o[]=['id'=>(int)$id,'k'=>(string)$k,'d'=>(string)$r['d'],'at'=>(int)($r['at']??0),'n'=>$n,'w'=>isset(PP204300_WORDS[$r['w']??''])?(string)$r['w']:'','o'=>(string)($r['o']??'')];
    }
    usort($o,static fn($a,$b)=>$b['at']<=>$a['at']);return $o;
}
/** The kitchen task: order number, day, stars and the word. */
function pp204300_text(array $r): string {
    $d=new DateTimeImmutable($r['d'].' 12:00');
    return 'Halb hinne'.($r['o']!==''?' #'.$r['o']:'').', '.PP1861_WD[(int)$d->format('N')].' '.$d->format('j.n').': '.$r['n'].' ★'.($r['w']!==''?', '.mb_strtolower(PP204300_WORDS[$r['w']]):'').'. Vaadake üle.';
}
/** POST rate43-task: the server finds the answer itself, the browser only names it. Returns the ok code. */
function pp204300_post(array $ids): string {
    $id=(int)($_POST['id']??0);$k=(string)($_POST['k']??'');if(!in_array($id,$ids,true))return '';
    foreach(pp204300_rows([$id],'2000-01-01') as $r)if($r['k']===$k&&$r['n']<=2)return pp201300_task_once(pp204300_text($r),$id)?'r70task':'';
    return '';
}
/** The figure on the closed row in Aruanne. */
function pp204300_hint(array $ids,DateTimeImmutable $now): string {
    $R=pp204300_rows($ids,$now->modify('-29 days')->format('Y-m-d'));
    return $R?'★ '.number_format(array_sum(array_column($R,'n'))/count($R),1,',',''):'';
}
/** Aruanne: a row per pizzeria, then the bad ones of the last 30 days. '' while nobody has answered. */
function pp204300_report(array $ids,array $c): string {
    $R=pp204300_rows($ids,$c['now']->modify('-29 days')->format('Y-m-d'));if(!$R)return '';
    $e=static fn(mixed $v):string=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');$P=[];$W=[];
    foreach($R as $r){$P[$r['id']]??=[0,0,0,0,0];$P[$r['id']][$r['n']-1]++;if($r['w']!=='')$W[$r['id']][$r['w']]=($W[$r['id']][$r['w']]??0)+1;}
    uasort($P,static fn($a,$b)=>array_sum($b)<=>array_sum($a));
    $o='<section class="panel wide noprint" id="hinne43"><header><h2>'.pp1895_ico('star').'Hinne pärast söömist</h2><p>Tellimuse leht SMS-ist, viimased 30 päeva</p></header><div class="ky34"><ul>';
    foreach($P as $id=>$s){$words=$W[$id]??[];arsort($words);$w=[];foreach(array_slice($words,0,3,true) as $k=>$q)$w[]=PP204300_WORDS[$k].' '.$q;
        $o.=pp203400_bar($id,$s,$w?implode(' · ',$w):'',$c['nameOf'],$c['chip']);}
    $o.='</ul></div>';$low=array_slice(array_values(array_filter($R,static fn($r)=>$r['n']<=2)),0,12);
    if($low){$T=pp1881m_tasks();$o.='<ul class="rv13">';
        foreach($low as $r){$d=new DateTimeImmutable($r['d'].' 12:00');
            $o.='<li><b class="sc13 bad">'.$r['n'].'</b><div class="b13"><p class="w13r">'.($c['chip'])($r['id']).'<b>'.$e(($c['nameOf'])($r['id'])).'</b> <small>'.($r['o']!==''?'#'.$e($r['o']).' · ':'').$e(PP1861_WD[(int)$d->format('N')].' '.$d->format('j.n')).'</small></p>'.($r['w']!==''?'<p class="c13">'.$e(PP204300_WORDS[$r['w']]).'</p>':'').'</div><div class="a13">'
                .pp201300_task_html(pp201300_task_state(pp204300_text($r),$r['id'],$T),$c['csrf']===''?'':'<form method="post"><input type="hidden" name="csrf" value="'.$e($c['csrf']).'"><input type="hidden" name="action" value="rate43-task"><input type="hidden" name="p" value="'.$e($c['pk']).'"><input type="hidden" name="id" value="'.$r['id'].'"><input type="hidden" name="k" value="'.$e($r['k']).'"><button type="submit">Saada kööki</button></form>').'</div></li>';}
        $o.='</ul>';}
    return $o.'<p class="hint30">Üks vastus tellimuse kohta, 5 on parim.'.(count($R)<10?' Alla 10 vastuse põhjal järeldusi veel ära tee.':'').'</p></section>';
}
