<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.74 — Robinsoni OS (owner 26.12, items 261, 289, 290 of «36 идей, пункты 259–294»).
 *  261 Reklaam starts with a question «Mida sa vajad?»: campaign, post, poster or a picture for the screen. Only links, every page stays.
 *  289 «Aasta pilt» (?v=aastapilt): the year as one picture for partners and Facebook. No money on it. Drawn by the browser, nothing is sent.
 *  290 «Kalender A3» in Trükised: the year on the kitchen wall: holidays, days to order dough, first days of campaigns.
 * Reads only our own files. Nothing is stored, nothing goes to the sites.
 */

/* ---------- 261 Mida sa vajad? ---------- */
function pp207400_start(array $c,array $K,string $today): string {
    $e='pp19950_e';$boss=(bool)$c['boss'];
    $row=static fn(string $ico,string $n,string $s):string=>pp202800_sub_ico($ico).'<span class="n95"><b>'.$n.'</b><small>'.$s.'</small></span><strong aria-hidden="true">›</strong>';
    $link=static fn(string $u,string $ico,string $n,string $s):string=>'<li><a href="?'.$u.'">'.$row($ico,$n,$s).'</a></li>';
    $fold=static function(string $ico,string $n,string $s,array $L)use($row,$e):string{$o='';foreach($L as [$u,$t,$d])$o.='<a href="?'.$e($u).'"><b>'.$e($t).'</b><small>'.$e($d).'</small></a>';
        return '<li><details><summary>'.$row($ico,$n,$s).'</summary><div>'.$o.'</div></details></li>';};
    $P=[['v=kampaaniad&osa=reklaam&tab=a3#r37','Plakat pitsaga','Vali pitsa, hind ja tekst']];$n=0;$K=array_reverse($K,true); // the nearest first
    foreach(['kaib','tulemas'] as $s)foreach($K as $k=>$x)if($n<3&&pp19950_state($x,$today)===$s){$n++;$P[]=['v=plakat&k='.$k,'Plakat: '.$x['t'],pp203000_range($x)];}
    array_push($P,['v=trykised&osa=menuu#valik64','Menüü A4','Kogu menüü või ainult pitsad'],['v=trykised&osa=suur#valik64','Suur menüü A3','Saali seinale, suur kiri'],['v=trykised&osa=laud#valik64','Menüü lauale','QR-kood, menüü kolmes keeles'],['v=trykised','Kõik trükised','Uksesildid, kleebised, kalender']);
    return '<section class="panel wide k95 vj74"><header><h2>Mida sa vajad?</h2></header><ul class="ls95 av95">'
        .($boss?$link('v=kampaaniad&amp;uus=1','kampaaniad','Uus kampaania','Hind, kuupäevad ja pitseeriad'):'')
        .$link('v=kampaaniad&amp;osa=reklaam','postitused','Facebook, Instagram, TikTok','Pilt, video ja valmis tekst')
        .$fold('trykised','Plakat või menüü','Prindi ise või saada trükikotta',$P)
        .(in_array('ekraanid',pp211500_empty(),true)?'':$fold('ekraanid','Pilt ekraanile','Pitseeria saali teler',[['v=kampaaniad&osa=reklaam&tab=ekraan#r37','Pilt pitsaga','Tee uus pilt ja salvesta'],['v=kampaaniad&osa=reklaam&tab=film#r37','Video pitsaga','13 sekundit, telefonile või ekraanile'],['v=ekraanid','Mida ekraan näitab','Pildid, menüü ja kampaaniad ekraanil']])) // v21.0.16: a Juhataja without a screen
        .'</ul></section>';
}

/* ---------- 289 Aasta pilt ---------- */
/** What the picture says. $S = pizzerias, [first day => , rounded number …]; null when there were no pizzas and no own number. */
function pp207400_year_data(array $pts,array $S,int $y): ?array {
    $T=pp1861_empty();$on=0;foreach($S as $i){$x=pp1861_sum((array)($pts[$i]['days']??[]),$y.'-01-01',($y+1).'-01-01');if($x['n']<=0)continue;$on++;$T=pp1861_merge($T,$x);}
    $D=array_filter((array)$T['days'],static fn($d)=>(int)($d['n']??0)>0);if(!$D)return null;ksort($D);
    $best='';foreach($D as $d=>$x)if($best===''||(int)$x['n']>(int)$D[$best]['n'])$best=(string)$d;
    $Z=pp1922_pizzas((array)$T['z'],1);$top=(string)(array_key_first($Z)??'');
    return ['p'=>(int)$T['p'],'on'=>$on,'first'=>(string)array_key_first($D),'days'=>count($D),'best'=>$best,'top'=>$top];
}
function pp207400_picture(array $c): string {
    $e='pp204200_e';$now=$c['now'];$g=$c['get'];$ids=array_map('intval',$c['ids']);$boss=(bool)$c['boss'];$Y=pp201100_years($c['pts']);
    $o='<p class="st19-backlink">'.pp19980_back('?v=aruanne','Aruanne').'</p><section class="panel wide pp42 ap74"><header><h2>Aasta pilt</h2></header>';
    if(!$Y||!$ids)return $o.'<p class="empty">Siin pole veel midagi näidata. See täitub, kui köök saab tellimusi.</p></section>';
    $y=is_string($g['y']??null)&&in_array((int)$g['y'],$Y,true)?(int)$g['y']:$Y[0];
    $B=[];foreach($ids as $i)$B[pp1848_brand($i)==='pappa'?'pappa':'peetri'][]=$i;ksort($B);$B=array_reverse($B,true); // Peetri first
    $W=[];if($boss){foreach($B as $b=>$L)if(count($L)>1)$W[$b]=$b==='pappa'?'Pappa Pizza, kõik kokku':'Peetri Pizza, kõik kokku';if(count($B)>1)$W['koik']='Robinsoni Restoranid, kõik kokku';} // a part of a brand is not «the brand»: only the owner sees all
    foreach($ids as $i)$W[(string)$i]=($c['nameOf'])($i);
    $id=is_string($g['id']??null)&&isset($W[$g['id']])?$g['id']:(string)array_key_first($W);$S=isset($B[$id])?$B[$id]:($id==='koik'?$ids:[(int)$id]);
    $own=(string)preg_replace('/\D/','',is_string($g['arv']??null)?$g['arv']:'');$own=strlen($own)<9?(int)$own:0;
    $o.='<form method="get"><input type="hidden" name="v" value="aastapilt">';
    if(count($Y)>1){$o.='<label>Aasta<select name="y">';foreach($Y as $a)$o.='<option'.($a===$y?' selected':'').'>'.$a.'</option>';$o.='</select></label>';}
    if(count($W)>1){$o.='<label>Kelle kohta<select name="id">';foreach($W as $k=>$n)$o.='<option value="'.$k.'"'.((string)$k===$id?' selected':'').'>'.$e($n).'</option>';$o.='</select></label>';}
    $o.='<label>Oma arv, kui tead täpset<input name="arv" inputmode="numeric" maxlength="11" value="'.($own?:'').'" placeholder="Pitsasid aastas"></label><button type="submit">Näita</button></form>';
    $d=pp207400_year_data($c['pts'],$S,$y);if(!$d||($d['p']<1&&!$own))return $o.'<p class="empty">Selle aasta kohta andmeid pole.</p></section>';
    $brand=$id==='koik'?'':(isset($B[$id])?$id:(pp1848_brand((int)$id)==='pappa'?'pappa':'peetri'));$pic='';
    if($d['top']!=='')foreach($brand!==''?[$brand]:['peetri','pappa'] as $b)foreach(pp203700_pizzas($b) as $n=>$p)if($pic===''&&pp203000_key((string)$n)===pp203000_key($d['top']))$pic='../assets/reklaam-v203700/'.$p[2].'.webp';
    $f=new DateTimeImmutable($d['first'].' 12:00');$b=new DateTimeImmutable($d['best'].' 12:00');$cap=static fn(string $s):string=>mb_strtoupper(mb_substr($s,0,1,'UTF-8'),'UTF-8').mb_substr($s,1,null,'UTF-8');
    $since=$f->format('m-d')>'01-07'?$f->format('j').'. '.PP204900_KUU[(int)$f->format('n')].'st '.$y:''; // OS does not know the days before
    $num=$own?:$d['p'];$over=!$own&&$num>=1000;$num=$over?intdiv($num-1,100)*100:$num;
    $J=['y'=>(string)$y,'name'=>isset($B[$id])?($id==='pappa'?'Pappa Pizza':'Peetri Pizza'):($id==='koik'?'Robinsoni Restoranid':($c['nameOf'])((int)$id)),'num'=>pp202800_n($num),'sub'=>($over?'üle ':'').'','unit'=>$num===1?'pitsa':'pitsat',
        'top'=>$d['top'],'pic'=>$pic,'day'=>$cap(PP1861_WD_LONG[(int)$b->format('N')]),'date'=>$b->format('j').'. '.$c['months'][(int)$b->format('n')],'on'=>isset($B[$id])||$id==='koik'?$d['on']:0,
        'note'=>$since===''?'':($own?'Lemmik ja päev: andmed alates '.$since:'Andmed alates '.$since),'pappa'=>$brand==='pappa'?1:0,'tile'=>$brand==='peetri'?1:0,'logo'=>$brand!==''?PP203700_BR[$brand][2]:'../assets/os-icon-192-v1894.png',
        'site'=>$brand!==''?PP203700_BR[$brand][1]:'','fonts'=>pp203700_fonts(),'file'=>'aasta-'.$y];
    $J['over']=$over?1:0;unset($J['sub']);
    return $o.'<div class="pv42" data-p74="'.$e((string)json_encode($J,JSON_UNESCAPED_UNICODE)).'"><canvas width="1080" height="1350" role="img" aria-label="'.$e($y.': '.($over?'üle ':'').$J['num'].' '.$J['unit'].', lemmik '.$d['top'].', kõige kiirem päev '.$J['date']).'"></canvas>'
        .'<div><div class="fm74" role="group" aria-label="Kuju"><button type="button" data-f74="post" aria-pressed="true">'.pp208900_svg('post').'Facebook ja Instagram</button><button type="button" data-f74="lai" aria-pressed="false">'.pp208900_svg('lai').'Lai, partneritele</button></div>'
        .'<button type="button" class="primary" data-s74>'.pp208900_svg('salvesta').'Salvesta pilt</button><button type="button" data-j74 hidden>'.pp208900_svg('jaga').'Jaga</button>'
        .'<p role="status" class="nt42">Raha pildil pole. OS ei saada ise midagi, pilt jääb sinu seadmesse.</p>'.($since!==''?'<p class="nt42">OS loeb pitsasid alates '.$e($since).'. Kui tead kogu aasta arvu, kirjuta see lahtrisse „Oma arv”.</p>':'').'</div></div></section>';
}

/* ---------- 290 Kalender A3 ---------- */
/** The year of the sheet: this one or the next; from September the next one is offered first. */
function pp207400_cal_year(array $g,DateTimeImmutable $now): int {
    $t=(int)$now->format('Y');$y=is_string($g['aasta']??null)?(int)$g['aasta']:0;
    return in_array($y,[$t,$t+1],true)?$y:((int)$now->format('n')>=9?$t+1:$t);
}
function pp207400_calendar(int $id,string $br,string $name,int $y,DateTimeImmutable $now): string {
    $e='pp203400_e';$H=pp201000_holidays($y);$K=[];
    foreach(pp19950_visible([$id]) as $x)if(substr($x['from'],0,4)===(string)$y)$K[$x['from']][]=$x['t']; // drafts are left out
    $o='<article class="sh34 ka74 '.$br.'34"><div class="kw74"><header>'.pp204500_logo($br).'<div><h2>'.$y.'</h2><p>'.$e($name).'</p></div></header><div class="km74">';
    foreach(PP207400_KUUD as $m=>$mn){
        $o.='<section><h3>'.$mn.'</h3><ol class="wd74">';foreach(['E','T','K','N','R','L','P'] as $w)$o.='<li>'.$w.'</li>';$o.='</ol><ol class="dd74">';$L=[];
        $f=new DateTimeImmutable(sprintf('%d-%02d-01 12:00',$y,$m));
        for($i=1,$n=(int)$f->format('t');$i<=$n;$i++){$k=sprintf('%d-%02d-%02d',$y,$m,$i);$wd=(int)$f->modify('+'.($i-1).' days')->format('N');
            $cl=($i===1?' s'.$wd:'').(pp204200_dough($k)?' t':'').(isset($H[$k])?($H[$k][1]?' p':' q'):'').(isset($K[$k])?' k':'').($wd>5?' v':'');
            $o.='<li'.($cl!==''?' class="'.trim($cl).'"':'').'><b>'.$i.'</b></li>';
            if(isset($H[$k]))$L[]=[$i,$H[$k][0],''];foreach($K[$k]??[] as $t)$L[]=[$i,$t,'c'];}
        $o.='</ol><ul>';$room=$n+(int)$f->format('N')-1>35?4:5;$left=count($L);
        foreach($L as [$i,$t,$k]){$need=(int)ceil((mb_strlen($t,'UTF-8')+4)/36);if($room-$need<($left>1?1:0)){$o.='<li>ja veel '.$left.'</li>';break;}$room-=$need;$left--;$o.='<li'.($k?' class="kn"':'').'><b>'.$i.'.</b> '.$e($t).'</li>';}
        $o.='</ul></section>';}
    return $o.'</div><footer><p><i class="t"></i>Telli tainas: E, K, R<small>jahutatud tainas kuni 15.05</small></p><p><i class="p"></i>Püha<small>kontrolli tellimise päeva OS-ist</small></p><p><i class="k"></i>Kampaania algab<small>seis '.$now->format('j.n.Y').', uued kirjuta juurde</small></p></footer></div></article>';
}
const PP207400_KUUD=[1=>'Jaanuar','Veebruar','Märts','Aprill','Mai','Juuni','Juuli','August','September','Oktoober','November','Detsember'];
