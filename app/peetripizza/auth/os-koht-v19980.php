<?php
declare(strict_types=1);
/**
 * v19.98 Robinsoni OS (owner 24.12, iPhone photos of ?v=koht: «Кнопку назад сделай красивее везде», «На плитке добавь
 * график», «На второй фото надо как-то компактнее»): one back button for every page, money of the last 7 days on the
 * green pizzeria tile. Reads only our own analytics. Nothing goes to peetripizza.ee. No customer data.
 */

/** The back button: a white pill with a round arrow. $attr = extra attributes, already safe HTML. $href is escaped here. */
function pp19980_back(string $href,string $label,string $class='',string $attr=''): string {
    return '<a class="bk98'.($class!==''?' '.$class:'').'" href="'.pp1861_e($href).'"'.($attr!==''?' '.$attr:'').'><i aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M14.5 6l-6 6 6 6"/></svg></i><span>'.pp1861_e($label).'</span></a>';
}

/**
 * Seven columns, one per day, whole euros on top. Text is HTML (same size on every screen); a column is an empty svg
 * whose height attribute is the value, because the page CSP does not allow style="". $list = Y-m-d, oldest first, last = today.
 */
function pp19980_week(array $days,array $list,int $seen=0): string { // v21.0.56: $seen = when the orders were read last: a day read to its end without orders is «0», not «–»
    $m=[];foreach($list as $d)$m[$d]=max(0,(int)($days[$d]['m']??0));
    $max=$m?max($m):0;if($max<=0)return '';
    $tz=new DateTimeZone('Europe/Tallinn');$last=$list[count($list)-1];$o='';
    foreach($m as $d=>$v){$dt=new DateTimeImmutable($d.' 12:00',$tz);$wd=PP1861_WD[(int)$dt->format('N')];$now=$d===$last;
        $o.='<li'.($now?' class="now98"':'').'><b>'.($v>0?number_format(round($v/100),0,',',' '):($seen>=($now?$dt->setTime(0,0):$dt->setTime(23,0))->getTimestamp()?'0':'–')).'</b><svg width="100%" height="'.($v>0?max(3,(int)round(56*$v/$max)):2).'" aria-hidden="true"></svg><small>'.pp1861_e($now?'Täna':$wd.' '.$dt->format('j')).'</small></li>';}
    return '<figure class="wk98"><figcaption>Käive päevade kaupa, €</figcaption><ul>'.$o.'</ul></figure>';
}
