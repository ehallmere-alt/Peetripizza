<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.29 — Robinsoni OS: is the pizzeria really open (owner 25.12 «Надо чтобы было видно реально открыта ли точка»).
 * Until now the green dot and «27/27 töötab» only said that OS can read the orders. Now they say open or not, by what we know:
 *   the site's public list (KINNI, opening hours; read at most every 5 minutes), our own hours where they act, today's orders, the tablet.
 * v20.96 owner 27.12 «Надо чтобы были или онлайн или оффлайн»: two words only. Online = the site takes orders inside the opening hours AND
 * the pizzeria is seen: its tablet is on, there is an order today, or OS itself read its orders within 15 minutes.
 * Everything else is Offline, always with the reason. The site's hours do not know public holidays: there a read without orders is not enough.
 * Read only. No customer data.
 */
const PP202900_FRESH=900; // a copy of the site's list older than this proves nothing

/**
 * $row = this pizzeria in pp1847_site_rows()['rows'] or null, $at = when the list was read, $p = pp1847_point().
 * k: o online; the rest is offline: c closed by the clock · k KINNI on the site · m OS does not see the pizzeria · q no answer from the site.
 * t = the reason; fix = the owner can cure it by saving the pizzeria's password («OS loeb ise»).
 * @return array{k:string,t:string,fix?:bool}
 */
function pp202900_state(int $id,?array $row,int $at,array $p,DateTimeImmutable $now): array {
    $ts=$now->getTimestamp();$hours=(array)($row['hours']??[]);if(!$hours)$hours=pp19320_hours($id);
    $clk=pp19390_now($hours,pp1898_point($id),!empty(pp1843_switches($id)['pause']),pp19320_stop($id),$now);
    if($clk&&!$clk['open'])return ['k'=>'c','t'=>pp19390_text($clk)];
    $fresh=$row!==null&&$ts-$at<=PP202900_FRESH;
    $until=(int)(pp1970_get($id)['close']['until']??0);
    if($fresh&&!empty($row['closed']))return ['k'=>'k','t'=>'Kodulehel kinni'.($until>$ts?' kuni '.$now->setTimestamp($until)->format('H:i'):'')];
    if(!$fresh)return ['k'=>'q','t'=>$ts-$at<=PP202900_FRESH?'Kodulehe nimekirjas pole':'Koduleht ei vasta'];
    if((int)$p['today_orders']>0||(int)$p['devices_online']>0)return ['k'=>'o','t'=>$clk?pp19390_text($clk):'Lahti'];
    $off=pp201000_holidays((int)$now->format('Y'))[$now->format('Y-m-d')]??null;
    $feed=function_exists('pp1901_state')?(int)pp1901_state($id)['at']:0;
    if($ts-$feed>PP202900_FRESH)return ['k'=>'m']+pp209600_unseen($id);
    return $off?['k'=>'m','t'=>'Püha, tellimusi veel pole']:['k'=>'o','t'=>$clk?pp19390_text($clk):'Lahti'];
}
/** v20.96: why OS does not see a pizzeria whose tablet is off. */
function pp209600_unseen(int $id): array {
    if(!function_exists('pp19750_status')&&is_file(__DIR__.'/os-pass-v19750.php'))require_once __DIR__.'/os-pass-v19750.php';
    $p=function_exists('pp19750_status')?pp19750_status($id)['s']:'none';
    if($p==='bad')return ['t'=>'Tahvel väljas, parool on vale','fix'=>true];
    $f=function_exists('pp1901_state')?pp1901_state($id):['has'=>false,'dead'=>false];
    if($p!=='none'&&$p!=='net'&&(!$f['has']||$f['dead']))return ['t'=>'Tahvel väljas, OS logib sisse']; // 21.0.18: the login is renewed three pizzerias at a time, the site is not to blame
    if($p!=='none'||($f['has']&&!$f['dead']))return ['t'=>'Tahvel väljas, koduleht ei vasta'];
    return ['t'=>$f['dead']?'Tahvel väljas, sisselogimine aegunud':'Tahvel väljas, parool puudub','fix'=>true];
}
function pp209600_word(array $s): string {return $s['k']==='o'?'Online':'Offline';}
/** [id => state] of these pizzerias. $pts = [id => pp1847_point()], read here when not given. */
function pp202900_all(array $ids,?array $pts,DateTimeImmutable $now): array {
    $s=pp1847_site_rows();$rows=(array)($s['rows']??[]);$o=[];
    foreach($ids as $id){$id=(int)$id;$o[$id]=pp202900_state($id,$rows[(string)$id]??null,(int)($s['at']??0),$pts[$id]??pp1847_point($id),$now);}
    return $o;
}
/** @return array{o:int,c:int,k:int,m:int,q:int} */
function pp202900_count(array $states): array {$n=['o'=>0,'c'=>0,'k'=>0,'m'=>0,'q'=>0];foreach($states as $s)$n[$s['k']]++;return $n;}

/** The line under the name on Täna. */
function pp202900_line(array $s,bool $word=true): string {
    return '<span class="op29 o29-'.$s['k'].'"><i aria-hidden="true"></i>'.($word?'<b>'.pp209600_word($s).'</b> ':'').'<span>'.htmlspecialchars($s['t'],ENT_QUOTES,'UTF-8').'</span></span>';
}
/** v20.99.6 (owner 27.12): the head of the group «Online 23» or «Offline 4»; $fix = pizzerias a saved password would bring back, the link opens the first. */
function pp209960_head(bool $on,int $n,array $fix=[]): string {
    return '<h3 class="gh31'.($on?' on':'').'"><i aria-hidden="true"></i>'.($on?'Online':'Offline').' <span>'.$n.'</span>'
        .($fix?'<a href="?v=kohad&amp;open='.(int)$fix[0].'#k'.(int)$fix[0].'">'.count($fix).' vajab parooli</a>':'').'</h3>';
}
/** Ids of the pizzerias whose password is missing, wrong or expired. */
function pp209600_fix(array $states): array {return array_keys(array_filter($states,static fn($s)=>!empty($s['fix'])));}
