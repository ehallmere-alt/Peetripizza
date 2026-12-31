<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.58 (owner 26.12, items 223, 226, 227) — what a guest sees right now: how long a pizza takes, open until when.
 * m.php (menu behind the QR on a table) and tv.php (screens). Read only, public: no order numbers, no counts, no customer data.
 * The minutes are the Ooteaeg the kitchen has set; they are shown only while pp202900_state() says the pizzeria is really open.
 * Hours: the special day of Trükised → Lahtiolekuajad (Pühade ajad) wins over the week of the site.
 */
foreach(['official-v1843','schedule-v1898','stop-v19320','os-kaebused-v19530','os-kohad-v19390','os-remote-v1970','os-otsus-v201000','os-lahti-v202900'] as $pp205800_f)require_once __DIR__.'/'.$pp205800_f.'.php';
unset($pp205800_f);
const PP205800_T=['et'=>['w'=>'Praegu umbes %d min','o'=>'Lahti kuni %s','c'=>'Täna kinni','n'=>'Kinni, avame %s','t'=>'homme kell %s','d'=>'kell %s','w7'=>['E','T','K','N','R','L','P'],'k'=>'%s kell %s','ph'=>'Täna on püha, kellaajad võivad erineda.','s'=>'Saada menüü sõbrale','ok'=>'Link on kopeeritud','x'=>'Vaata menüüd'],
    'ru'=>['w'=>'Сейчас около %d мин','o'=>'Открыто до %s','c'=>'Сегодня закрыто','n'=>'Закрыто, откроемся %s','t'=>'завтра в %s','d'=>'в %s','w7'=>['в пн','во вт','в ср','в чт','в пт','в сб','в вс'],'k'=>'%s в %s','ph'=>'Сегодня праздник, часы могут отличаться.','s'=>'Отправить меню другу','ok'=>'Ссылка скопирована','x'=>'Посмотри меню'],
    'en'=>['w'=>'About %d min right now','o'=>'Open until %s','c'=>'Closed today','n'=>'Closed, we open %s','t'=>'tomorrow at %s','d'=>'at %s','w7'=>['on Mon','on Tue','on Wed','on Thu','on Fri','on Sat','on Sun'],'k'=>'%s at %s','ph'=>'Today is a holiday, hours may differ.','s'=>'Send the menu to a friend','ok'=>'Link copied','x'=>'Look at the menu']];

/** Hours of one date: null = unknown, [] = closed, ['f'=>min,'t'=>min], t may be over 1440. */
function pp205800_day(int $id,array $site,DateTimeImmutable $d): ?array {
    $x=(string)(pp203900_special($id)[$d->format('Y-m-d')]??'');
    if($x==='kinni')return [];
    if(preg_match('/^(\d\d):(\d\d)–(\d\d):(\d\d)$/uD',$x,$m)){$f=(int)$m[1]*60+(int)$m[2];$t=(int)$m[3]*60+(int)$m[4];return ['f'=>$f,'t'=>$t<=$f?$t+1440:$t];}
    return pp19390_day($site,pp1898_point($id),!empty(pp1843_switches($id)['pause']),0,(int)$d->format('N'));
}
/** ['open'=>bool,'at'=>'HH:MM'|'','day'=>0 today|1 tomorrow|2–7 days ahead,'wd'=>1–7 its weekday,'wait'=>int|null,'hol'=>bool] or null when the hours are unknown. */
function pp205800_now(int $id,DateTimeImmutable $now): ?array {
    $s=pp1847_site_rows();$row=((array)($s['rows']??[]))[(string)$id]??null;$site=(array)($row['hours']??[])?:pp19320_hours($id);
    if(!empty($row['closed'])&&$now->getTimestamp()-(int)($s['at']??0)<=PP202900_FRESH)return null; // KINNI on the site: we do not know if the room is open, so we say nothing
    $m=(int)$now->format('G')*60+(int)$now->format('i');$hm=static fn(int $x):string=>sprintf('%02d:%02d',intdiv($x%1440,60),$x%60);
    $y=pp205800_day($id,$site,$now->modify('-1 day'));$d=pp205800_day($id,$site,$now);if($d===null)return null;
    $key=$now->format('Y-m-d');$o=['open'=>false,'at'=>'','day'=>0,'wait'=>null,'hol'=>isset(pp201000_holidays((int)$now->format('Y'))[$key])&&!isset(pp203900_special($id)[$key])];
    if($y&&$m+1440<$y['t']){$o['open']=true;$o['at']=$hm($y['t']);}
    elseif($d&&$m>=$d['f']&&$m<$d['t']){$o['open']=true;$o['at']=$hm($d['t']);}
    elseif($d&&$m<$d['f'])$o['at']=$hm($d['f']);
    else for($i=1;$i<=7;$i++){ // v21.0.54: the next day it opens, not only tomorrow: on the evening before a day off the menu said «Täna kinni» after a day that was open
        $n=pp205800_day($id,$site,$now->modify('+'.$i.' day'));if($n===null)break;
        if($n){$o['at']=$hm($n['f']);$o['day']=$i;$o['wd']=(int)$now->modify('+'.$i.' day')->format('N');break;}}
    if(!$o['open']&&$o['at']===''&&$d)return null; // it was open today and we do not know when it opens again
    if($o['open'])$o['wait']=pp205800_wait($id,$row,(int)($s['at']??0),$now);
    return $o;
}
/** Minutes set by the kitchen (else those of the site), null when the pizzeria shows no sign of life or takes no orders. */
function pp205800_wait(int $id,?array $row,int $at,DateTimeImmutable $now): ?int {
    $p=pp1847_point($id);if(pp202900_state($id,$row,$at,$p,$now)['k']!=='o')return null;
    $w=(int)($p['wait']??0)?:(int)($row['wait']??0);return $w>=5&&$w<=180?$w:null;
}
/** For a screen: minutes or null. */
function pp205800_screen(int $id,DateTimeImmutable $now): ?int {try{return pp205800_now($id,$now)['wait']??null;}catch(Throwable $x){error_log('[Peetri praegu] '.get_class($x));return null;}}
/** The strip on top of the menu. */
function pp205800_strip(?array $n,string $l): string {
    if(!$n)return '';$T=PP205800_T[$l];$e=static fn(string $x):string=>htmlspecialchars($x,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    $h=$n['open']?sprintf($T['o'],$n['at']):($n['at']===''?$T['c']:sprintf($T['n'],$n['day']>1?sprintf($T['k'],$T['w7'][$n['wd']-1],$n['at']):sprintf($T[$n['day']?'t':'d'],$n['at'])));
    return '<div class="pr58'.($n['open']?'':' ki58').'">'.($n['wait']!==null?'<b>'.$e(sprintf($T['w'],$n['wait'])).'</b>':'').'<span>'.$e($h).'</span>'.($n['hol']?'<small>'.$e($T['ph']).'</small>':'').'</div>';
}
/** Special days of the next two weeks for the list of hours: [['31.12','10:00–18:00'|'kinni'],…]. */
function pp205800_special(int $id,DateTimeImmutable $now): array {
    $a=$now->format('Y-m-d');$b=$now->modify('+14 days')->format('Y-m-d');$S=array_filter(pp203900_special($id),static fn($k)=>$k>=$a&&$k<=$b,ARRAY_FILTER_USE_KEY);ksort($S);
    $o=[];foreach($S as $d=>$x)$o[]=[(new DateTimeImmutable($d))->format('j.m'),(string)$x];return $o;
}
/** «Send the menu to a friend»: the link carries a language, so it is not counted as an opening of the code on the table. */
function pp205800_share(string $c,string $l,string $name): string {
    $T=PP205800_T[$l];$e=static fn(string $x):string=>htmlspecialchars($x,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    return '<p class="sa58"><button type="button" id="saada" hidden data-u="'.$e('m.php?c='.rawurlencode($c).'&l='.$l).'" data-t="'.$e($T['x'].': '.$name).'" data-ok="'.$e($T['ok']).'">'.$e($T['s']).'</button><span id="saadetud" role="status"></span></p>';
}
