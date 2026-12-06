<?php
declare(strict_types=1);
/*
 * Peetri Pizza v18.46 — Omaniku keskus (owner 05.12, picked 1, 2, 5, 6):
 *  Punktid   — every pizzeria on one page: tablets online, last LIVE data, kitchen printer PC, orders today, wait time (ours and site).
 *  Kodulehel — what is switched off on peetripizza.ee for each pizzeria (public list, read-only).
 *  Aruanne   — last 7 days per pizzeria vs the 7 days before.
 *  Pitseeriad— add / hide / rename pizzerias on the login screen (private_data/owner-locations-v1847.json), no SSH.
 * Own owner password (tools/omanik-seadista.php). Reads only files the kitchen tablets already write; no customer data.
 * Nothing is sent to peetripizza.ee.
 * v18.48 (owner 06.12, «делаем все»): problems first + one summary line, no empty fields, version only when a tablet is behind,
 *  «Kodulehel otsas» inside the point card (3 tabs), short Aruanne (Täna/Nädal + one row per day, pizzerias on tap),
 *  Peida in two taps, rename behind a button, phone layout, brand per pizzeria (Peetri Pizza / Pappa Pizza).
 */
require_once __DIR__.'/auth/bootstrap.php';
require_once __DIR__.'/auth/pizzeria-list-v1815.php';
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('X-Frame-Options: DENY');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; object-src 'none'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");
pp_start();
$e=static fn($v):string=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$post=($_SERVER['REQUEST_METHOD']??'GET')==='POST';
$csrfOk=$post&&pp_csrf_valid((string)($_POST['csrf']??''));
$msg='';$bad=false;
if($post&&($_POST['action']??'')==='owner-logout'&&$csrfOk){unset($_SESSION['pp_owner_at']);pp18490_owner_device_forget();header('Location: omanik.php',true,303);exit;}
if($post&&($_POST['action']??'')==='owner-login'){
    if(!$csrfOk){$msg='Vigane päring. Proovi uuesti.';$bad=true;}
    elseif(!pp_limit_attempts()){http_response_code(429);$msg='Liiga palju katseid. Proovi 15 minuti pärast.';$bad=true;}
    elseif(pp1847_owner_login((string)($_POST['password']??''),!empty($_POST['remember']))){header('Location: omanik.php',true,303);exit;}
    else{$msg='Vale parool.';$bad=true;}
}
$owner=pp1847_owner_ok();
$hasPassword=pp1847_owner_hash()!==null;
// v18.48: «Kodulehel otsas» lives inside the Punktid cards now; an old ?v=kodulehel link just opens Punktid.
$view=(string)($_GET['v']??'punktid');if(!in_array($view,['punktid','aruanne','pitseeriad'],true))$view='punktid';

// Pizzerias tab: add / hide / show / rename
const PP1847_OK=['add'=>'Lisatud sisselogimise nimekirja algusesse.','hide'=>'Peidetud sisselogimise nimekirjast.','show'=>'Jälle nähtav.','renamed'=>'Nimi muudetud.','restored'=>'Algne nimi taastatud.','brand'=>'Bränd muudetud. Köögi tahvel näeb seda pärast lehe värskendamist.'];
if($owner&&$post&&$csrfOk&&in_array($_POST['action']??'',['add','hide','show','rename','brand'],true)){
    $o=pp1847_overrides();$id=(int)($_POST['id']??0);$a=(string)$_POST['action'];
    if($id>0){
        if($a==='add'){$o['hidden']=array_values(array_diff($o['hidden'],[$id]));if(!in_array($id,$o['added'],true))$o['added'][]=$id;$msg='Lisatud sisselogimise nimekirja algusesse.';}
        if($a==='hide'){$o['added']=array_values(array_diff($o['added'],[$id]));if(!in_array($id,$o['hidden'],true))$o['hidden'][]=$id;$msg='Peidetud sisselogimise nimekirjast.';}
        if($a==='show'){$o['hidden']=array_values(array_diff($o['hidden'],[$id]));$msg='Jälle nähtav.';}
        if($a==='rename'){$n=trim(preg_replace('/\s+/u',' ',(string)($_POST['name']??''))??'');if($n===''){unset($o['names'][$id]);$msg='Algne nimi taastatud.';}else{$o['names'][$id]=mb_substr($n,0,60,'UTF-8');$msg='Nimi muudetud.';}}
        if($a==='brand'){$b=(string)($_POST['brand']??'');if(isset(PP1848_BRANDS[$b])){if($b==='peetri')unset($o['brands'][$id]);else $o['brands'][$id]=$b;$msg=PP1847_OK['brand'];}}
        if(!pp1847_save_overrides($o)){$msg='Ei saanud salvestada (private_data).';$bad=true;}
    }
    // v18.47: only a fixed code goes in the address (no free text from the URL is shown on the page)
    $code=$bad?'':array_search($msg,PP1847_OK,true);
    header('Location: omanik.php?v=pitseeriad'.(is_string($code)?'&ok='.$code:''),true,303);exit;
}
if(isset($_GET['ok'])&&is_string($_GET['ok'])&&isset(PP1847_OK[$_GET['ok']]))$msg=PP1847_OK[$_GET['ok']];

$now=time();
$ago=static function(?int $s):string{if($s===null)return '—';if($s<90)return 'just nüüd';if($s<3600)return round($s/60).' min tagasi';if($s<172800)return round($s/3600).' h tagasi';return round($s/86400).' p tagasi';};
$eur=static fn(?int $c):string=>$c===null?'—':number_format($c/100,2,',',' ').' €';
$brandChip=static fn(int $id):string=>pp1848_brand($id)==='pappa'?'<span class="brand pappa">Pappa Pizza</span>':'';
$release='';$dsrc=@file_get_contents(__DIR__.'/dashboard.php');if(is_string($dsrc)&&preg_match('/name="peetri-release" content="([^"]+)"/',$dsrc,$m))$release=$m[1];
?><!doctype html>
<html lang="et"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow"><title>Omaniku keskus · Peetri Pizza</title>
<link rel="manifest" href="assets/owner-manifest-v18490.json"><link rel="apple-touch-icon" href="assets/owner-apple-icon-v18490.png"><link rel="icon" type="image/png" sizes="192x192" href="assets/owner-icon-192-v18490.png">
<meta name="theme-color" content="#18704a"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-title" content="Omanik">
<?php if($owner&&$view==='punktid'): ?><script src="assets/owner-v18490.js?v=18.49.0" defer></script><noscript><meta http-equiv="refresh" content="60"></noscript><?php endif; ?>
<link rel="stylesheet" href="assets/owner-v1847.css?v=18.46.0">
<link rel="stylesheet" href="assets/admin-v18470.css?v=18.47.0">
<link rel="stylesheet" href="assets/owner-v1848.css?v=18.48.0">
<link rel="stylesheet" href="assets/owner-v18490.css?v=18.49.0">
</head><body class="pp1848-owner">
<header class="top"><div class="in">
 <a class="back" href="./"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>Tellimused</a>
 <?php if($owner): ?><span></span><form method="post"><input type="hidden" name="csrf" value="<?= $e(pp_csrf()) ?>"><input type="hidden" name="action" value="owner-logout"><button class="ghost" type="submit">Lukusta</button></form><?php else: ?><strong>Omaniku keskus</strong><span></span><?php endif; ?>
</div></header>
<main class="in">
<?php if(!$owner): ?>
 <section class="login">
  <h1>Omaniku keskus</h1>
  <p>Kõik pitseeriad ühel lehel. Ainult omanikule.</p>
  <?php if(!$hasPassword): ?>
   <div class="msg warn"><b>Parool on veel määramata.</b> Käivita serveris SSH-is üks kord:<br><code>cd peetripizza && php tools/omanik-seadista.php</code></div>
  <?php else: ?>
   <?php if($msg): ?><div class="msg<?= $bad?' bad':'' ?>" role="alert"><?= $e($msg) ?></div><?php endif; ?>
   <form method="post" class="loginform"><input type="hidden" name="csrf" value="<?= $e(pp_csrf()) ?>"><input type="hidden" name="action" value="owner-login">
    <label for="opw">Omaniku parool</label><input id="opw" name="password" type="password" autocomplete="current-password" required maxlength="256">
    <label class="remember"><input type="checkbox" name="remember" value="1" checked> Jäta see seade meelde 30 päevaks<small>Ainult oma telefonis. „Lukusta” unustab seadme.</small></label>
    <button type="submit" class="primary">Ava</button></form>
  <?php endif; ?>
 </section>
<?php else:
 $all=pp1815_locations();$names=[];foreach($all as $l)$names[(int)$l['id']]=(string)$l['name'];
 $ids=[];foreach(pp_locations() as $l)$ids[(int)$l['id']]=true;
 foreach(glob(pp1847_dir().'/heartbeat-*.json')?:[] as $f)if(preg_match('/heartbeat-(\d+)\.json$/',$f,$m))$ids[(int)$m[1]]=true;
 foreach(pp1847_overrides()['hidden'] as $h)unset($ids[$h]);
 $ids=array_keys($ids);
 usort($ids,static fn($a,$b)=>strcasecmp($names[$a]??'',$names[$b]??''));
 $site=pp1847_site_rows();$rows=$site['rows'];
 $nameOf=static fn(int $id):string=>$names[$id]??('Pitseeria '.$id);
?>
 <h1>Omaniku keskus</h1>
 <nav class="tabs"><?php foreach(['punktid'=>'Punktid','aruanne'=>'Aruanne','pitseeriad'=>'Pitseeriad'] as $k=>$v): ?><a href="?v=<?= $k ?>"<?= $k===$view?' aria-current="page"':'' ?>><?= $v ?></a><?php endforeach; ?></nav>
 <?php if($msg): ?><div class="msg<?= $bad?' bad':'' ?>" role="status"><?= $e($msg) ?></div><?php endif; ?>

 <?php if($view==='punktid'):
  $cat=pp1847_json(pp1847_dir().'/site-catalog-v1842.json')??[];$tn=(array)($cat['toppings']??[]);$pn=(array)($cat['products']??[]);
  $nm=static function(array $list,array $map):array{$o=[];$unknown=0;foreach($list as $i){$n=$map[(string)$i]??'';if($n==='')$unknown++;else $o[]=$n;}sort($o);return [$o,$unknown];};
  // v18.48 item 1: worst first (red, yellow, green, never used), one line on top says what is wrong
  $order=['bad'=>0,'warn'=>1,'ok'=>2,'idle'=>3];$cards=[];
  foreach($ids as $id){$p=pp1847_point($id);
   $liveAgo=$p['live_at']?$now-$p['live_at']:null;
   $state=$p['devices_online']===0?'bad':(($liveAgo===null||$liveAgo>300)?'warn':'ok');
   if($p['devices']===0)$state='idle';
   $why=$state==='bad'?'Ükski tahvel pole ühenduses':($state==='warn'?'LIVE andmed pole värsked':($state==='idle'?'Tahvlit pole veel olnud':'Korras'));
   $cards[]=['id'=>$id,'p'=>$p,'state'=>$state,'why'=>$why,'liveAgo'=>$liveAgo];}
  usort($cards,static fn($a,$b)=>[$order[$a['state']],mb_strtolower($nameOf($a['id']),'UTF-8')]<=>[$order[$b['state']],mb_strtolower($nameOf($b['id']),'UTF-8')]);
  $problems=array_values(array_filter($cards,static fn($c)=>$c['state']==='bad'||$c['state']==='warn'));
  $worst=$problems&&$problems[0]['state']==='bad'?'bad':'warn';
  // v18.49 item 4: pizzerias that never had a tablet are one line at the bottom, not a full card
  $idle=array_values(array_filter($cards,static fn($c)=>$c['state']==='idle'));$cards=array_values(array_filter($cards,static fn($c)=>$c['state']!=='idle'));
 ?>
  <div id="pp18490-live">
  <?php if(!$ids): ?><div class="msg">Ühtegi pitseeriat pole veel. Lisa need vahekaardil „Pitseeriad”.</div>
  <?php elseif(!$problems&&$cards): ?><div class="sumline ok"><b>Kõik korras.</b> <?= count($cards)===1?'Pitseeria töötab.':count($cards).' pitseeriat töötavad.' ?></div>
  <?php elseif($problems): ?><div class="sumline <?= $worst ?>"><?php foreach($problems as $c): ?><div><b><?= $e($nameOf($c['id'])) ?>:</b> <?= $e(mb_strtolower($c['why'],'UTF-8')) ?></div><?php endforeach; ?></div><?php endif; ?>
  <div class="points">
  <?php foreach($cards as $c): $id=$c['id'];$p=$c['p'];$r=$rows[(string)$id]??null;
   $seenAgo=$p['last_seen']?$now-$p['last_seen']:null;$hours=$r?pp1847_today_hours($r['hours']):null;
   $siteWait=$r&&$r['wait']!==null?(int)$r['wait']:null;$ourWait=$p['wait']?:null;
   $old=[];if($release!=='')foreach($p['versions'] as $v)if(version_compare($v,$release,'<'))$old[]=$v;
   [$tops,$tu]=$r?$nm($r['toppings'],$tn):[[],0];[$prods,$pu]=$r?$nm($r['products'],$pn):[[],0];$off=array_merge($tops,$prods);$offUnknown=$tu+$pu;
  ?>
   <article class="point <?= $c['state'] ?>">
    <header><h2><?= $e($nameOf($id)) ?><?= $brandChip($id) ?></h2><span class="badge"><?= $e($c['why']) ?></span></header>
    <dl>
     <div><dt>Tahvlid</dt><dd><?= $p['devices_online'] ?> / <?= $p['devices'] ?> ühenduses<?php if($p['devices_online']<$p['devices']||$c['state']==='bad'): ?><small>viimati <?= $e($ago($seenAgo)) ?></small><?php endif; ?></dd></div>
     <div><dt>LIVE</dt><dd><?= $e($ago($c['liveAgo'])) ?></dd></div>
     <div><dt>Täna</dt><dd><?= $p['today_orders'] ?> tellimust<small><?= $e($eur($p['today_cents'])) ?></small></dd></div>
     <?php if($ourWait!==null||$siteWait!==null): ?><div><dt>Ooteaeg</dt><dd><?= $ourWait??$siteWait ?> min<?php if($ourWait!==null&&$siteWait!==null&&$ourWait!==$siteWait): ?><small>kodulehel <?= $siteWait ?> min</small><?php elseif($ourWait===null): ?><small>kodulehel</small><?php endif; ?></dd></div><?php endif; ?>
     <?php if($r): ?><div><dt>Kodulehel</dt><dd><?= $r['closed']?'<b class="red">ajutiselt suletud</b>':'avatud' ?><?php if($hours): ?><small>täna <?= $e($hours) ?></small><?php endif; ?></dd></div><?php endif; ?>
     <?php if($p['station_ago']!==null||$p['print_waiting']): ?><div><dt>Köögi printer</dt><dd><?= $p['station_ago']!==null&&$p['station_ago']<=60?'ühenduses':'<b class="red">ei vasta</b>' ?><?= $p['print_waiting']?'<small>ootel '.$p['print_waiting'].' tšekki</small>':'' ?></dd></div><?php endif; ?>
    </dl>
    <?php if($off||$offUnknown): ?><div class="off"><span class="lbl">Kodulehel otsas</span><p class="chips"><?php foreach($off as $t): ?><span><?= $e($t) ?></span><?php endforeach; ?><?= $offUnknown?'<span class="muted">+'.$offUnknown.' ilma nimeta</span>':'' ?></p></div><?php endif; ?>
    <?php if($old): ?><footer class="old">Vana versioon tahvlis: <?= $e(implode(', ',$old)) ?>. Värskenda tahvlis lehte.</footer><?php endif; ?>
   </article>
  <?php endforeach; ?>
  </div>
  <?php if($idle): ?><p class="idle"><b>Tahvlit pole veel olnud:</b> <?= $e(implode(', ',array_map(static fn($c)=>$nameOf($c['id']),$idle))) ?></p><?php endif; ?>
  </div>
  <p class="note">Uueneb iga minut ise.<?= !empty($site['stale'])?' peetripizza.ee ei vastanud, kodulehe andmed on viimased teadaolevad.':'' ?></p>

 <?php elseif($view==='aruanne'):
  // v18.48 item 4: two numbers on top, one row per day for all pizzerias, the split per pizzeria opens on tap
  $tzT=new DateTimeZone('Europe/Tallinn');$d0=(new DateTimeImmutable('now',$tzT))->setTime(0,0);$wd=['P','E','T','K','N','R','L'];
  $pts=[];foreach($ids as $id)$pts[$id]=pp1847_point($id);
  $many=count($ids)>1;
  $add=static function(array $a,array $x):array{foreach(['n','m','mn','p','late','dl'] as $k)$a[$k]=($a[$k]??0)+(float)($x[$k]??0);return $a;};
  $W=['orders'=>0,'cents'=>0,'mn'=>0];$PW=['orders'=>0,'cents'=>0];
  foreach($pts as $id=>$p){$w=pp1847_week($p['days'],0);$pw=pp1847_week($p['days'],7);$W['orders']+=$w['orders'];$W['cents']+=$w['cents'];$PW['orders']+=$pw['orders'];$PW['cents']+=$pw['cents'];}
  $T=[];foreach($pts as $p)$T=$add($T,is_array($p['days'][$d0->format('Y-m-d')]??null)?$p['days'][$d0->format('Y-m-d')]:[]);
  $delta=static function(int $a,int $b):string{if($b===0)return '';$d=(int)round(($a-$b)*100/$b);return '<small class="'.($d>=0?'up':'down').'">'.($d>=0?'+':'').$d.'% eelmise nädalaga</small>';};
  $cells=static function(array $x)use($e,$eur):string{$n=(int)($x['n']??0);$m=(int)($x['m']??0);$mn=(int)($x['mn']??0);$dl=(int)($x['dl']??0);
   return '<span data-l="Tellimusi">'.$n.'</span><span data-l="Käive">'.$e($eur($n?$m:null)).'</span><span data-l="Keskmine">'.$e($eur($mn?(int)round($m/$mn):null)).'</span><span data-l="Hilinenud">'.($dl?(int)($x['late']??0).' / '.$dl:'—').'</span>';};
 ?>
  <?php // v18.49 item 5: when both brands are there, Peetri and Pappa side by side under the totals
   $byBrand=[];foreach($pts as $id=>$p){$b=pp1848_brand($id);$w=pp1847_week($p['days'],0);$x=$p['days'][$d0->format('Y-m-d')]??[];$x=is_array($x)?$x:[];
    $byBrand[$b]=['tn'=>($byBrand[$b]['tn']??0)+(int)($x['n']??0),'tm'=>($byBrand[$b]['tm']??0)+(int)($x['m']??0),'wn'=>($byBrand[$b]['wn']??0)+$w['orders'],'wm'=>($byBrand[$b]['wm']??0)+$w['cents']];}
  ?>
  <div class="tiles">
   <div class="tile"><span class="lbl">Täna</span><b><?= (int)($T['n']??0) ?> tellimust</b><span><?= $e($eur((int)($T['m']??0))) ?></span></div>
   <div class="tile"><span class="lbl">Viimased 7 päeva</span><b><?= $W['orders'] ?> tellimust</b><span><?= $e($eur($W['cents'])) ?></span><?= $delta($W['cents'],$PW['cents']) ?></div>
  </div>
  <?php if(count($byBrand)>1): ?><div class="tiles brands">
   <?php foreach(PP1848_BRANDS as $bk=>$bn): if(!isset($byBrand[$bk]))continue;$B=$byBrand[$bk]; ?>
   <div class="tile <?= $bk ?>"><span class="lbl"><?= $e($bn) ?></span><span>Täna <b><?= $B['tn'] ?></b> · <?= $e($eur($B['tm'])) ?></span><span>7 päeva <b><?= $B['wn'] ?></b> · <?= $e($eur($B['wm'])) ?></span></div>
   <?php endforeach; ?>
  </div><?php endif; ?>
  <h2 class="h2">Päevad</h2>
  <div class="days">
   <div class="dayrow head"><span class="d">Päev</span><span>Tellimusi</span><span>Käive</span><span>Keskmine</span><span>Hilinenud</span></div>
   <?php for($i=0;$i<7;$i++): $day=$d0->modify('-'.$i.' days');$key=$day->format('Y-m-d');
     $label=$i===0?'Täna':($i===1?'Eile':$wd[(int)$day->format('w')].' '.$day->format('d.m'));
     $sum=[];$per=[];foreach($ids as $id){$x=$pts[$id]['days'][$key]??null;$x=is_array($x)?$x:[];$sum=$add($sum,$x);$per[$id]=$x;} ?>
    <?php if($many): ?><details class="day<?= (int)($sum['n']??0)===0?' empty':'' ?>"><summary class="dayrow"><span class="d"><?= $e($label) ?></span><?= $cells($sum) ?></summary>
      <?php foreach($per as $id=>$x): ?><div class="dayrow sub"><span class="d"><?= $e($nameOf($id)) ?></span><?= $cells($x) ?></div><?php endforeach; ?>
     </details>
    <?php else: ?><div class="dayrow day<?= (int)($sum['n']??0)===0?' empty':'' ?>"><span class="d"><?= $e($label) ?></span><?= $cells($sum) ?></div><?php endif; ?>
   <?php endfor; ?>
  </div>
  <?php if($many): ?><p class="note">Vajuta päevale, et näha pitseeriaid eraldi.</p><?php endif; ?>

  <?php if($many): ?>
  <h2 class="h2">Pitseeriad, 7 päeva</h2>
  <div class="tablewrap"><table class="report">
   <thead><tr><th>Pitseeria</th><th>Tellimusi</th><th>Käive</th><th>Keskmine tšekk</th><th>Valmistamine</th><th>Hilinenud</th></tr></thead><tbody>
   <?php foreach($ids as $id): $w=pp1847_week($pts[$id]['days'],0);$pw=pp1847_week($pts[$id]['days'],7);
    $dl=static function(int $a,int $b):string{if($b===0)return '';$d=(int)round(($a-$b)*100/$b);return ' <small class="'.($d>=0?'up':'down').'">'.($d>=0?'+':'').$d.'%</small>';}; ?>
    <tr><th><?= $e($nameOf($id)) ?><?= $brandChip($id) ?></th>
     <td data-l="Tellimusi"><?= $w['orders'] ?><?= $dl($w['orders'],$pw['orders']) ?></td>
     <td data-l="Käive"><?= $e($eur($w['cents'])) ?><?= $dl($w['cents'],$pw['cents']) ?></td>
     <td data-l="Keskmine tšekk"><?= $e($eur($w['avg_cents'])) ?></td>
     <td data-l="Valmistamine"><?= $w['prep']!==null?$e($w['prep']).' min':'—' ?></td>
     <td data-l="Hilinenud"><?= $w['with_deadline']?$w['late'].' / '.$w['with_deadline']:'—' ?></td></tr>
   <?php endforeach; ?>
   </tbody></table></div>
  <?php endif; ?>
  <p class="note">Ainult meie köögirakenduse andmed. Valmistamine = „Alusta valmistamist” kuni „Valmis”. Hilinenud = valmis hiljem kui lubatud aeg. Köök prindib sama päeva kokkuvõtte: Statistika → Prindi päeva kokkuvõte.</p>

 <?php else:
  $o=pp1847_overrides();$conf=[];foreach(pp_locations() as $l)$conf[(int)$l['id']]=$l;
  $hidden=array_flip($o['hidden']);
  $site_names=[];foreach(pp1815_upstream_list() as $u)if(is_array($u))$site_names[(int)$u['id']]=(string)$u['name'];
  $hid=static fn(string $a,int $id):string=>'<input type="hidden" name="csrf" value="'.$e(pp_csrf()).'"><input type="hidden" name="action" value="'.$a.'"><input type="hidden" name="id" value="'.$id.'">';
 ?>
  <p class="lead">Kes on sisselogimise nimekirjas, mis nimega ja mis brändiga. Parooli kontrollib alati Peetri Pizza ise.</p>
  <div class="list">
  <?php foreach($conf as $id=>$l): $br=pp1848_brand($id); ?>
   <div class="row">
    <div class="who"><strong><?= $e($l['name']) ?><?= $brandChip($id) ?></strong><?php if(isset($site_names[$id])&&$site_names[$id]!==$l['name']): ?><small>kodulehel „<?= $e($site_names[$id]) ?>”</small><?php endif; ?></div>
    <form method="post" class="seg" aria-label="Bränd"><?= $hid('brand',$id) ?><?php foreach(PP1848_BRANDS as $k=>$v): ?><button type="submit" name="brand" value="<?= $k ?>" class="<?= $k ?>"<?= $k===$br?' aria-pressed="true"':'' ?>><?= $e($v) ?></button><?php endforeach; ?></form>
    <details class="act"><summary>Muuda nime</summary><form method="post" class="inline"><?= $hid('rename',$id) ?><input name="name" placeholder="<?= $e($l['name']) ?>" maxlength="60" aria-label="Uus nimi"><button type="submit" class="primary">Salvesta</button></form><small>Tühi = algne nimi.</small></details>
    <details class="act danger"><summary>Peida</summary><p>Peidetud pitseeria ei saa sisse logida.</p><form method="post"><?= $hid('hide',$id) ?><button type="submit" class="danger">Jah, peida</button></form></details>
   </div>
  <?php endforeach; ?>
  </div>
  <h2 class="h2">Lisa pitseeria</h2>
  <form method="post" class="addform"><input type="hidden" name="csrf" value="<?= $e(pp_csrf()) ?>"><input type="hidden" name="action" value="add">
   <select name="id" required aria-label="Pitseeria"><option value="">Vali Peetri Pizza nimekirjast…</option>
   <?php foreach($site_names as $id=>$n): if(isset($conf[$id]))continue; ?><option value="<?= $id ?>"><?= $e($n) ?><?= isset($hidden[$id])?' (peidetud)':'' ?></option><?php endforeach; ?>
   </select><button type="submit" class="primary">Lisa</button></form>
  <p class="note">Uus pitseeria logib sisse oma Peetri Pizza parooliga. Tema andmed on teistest eraldi. Pappa Pizza punkti puhul vali pärast lisamist bränd.</p>
  <?php if($o['hidden']): ?>
   <h2 class="h2">Peidetud</h2><div class="list">
   <?php foreach($o['hidden'] as $id): ?>
    <div class="row"><div class="who"><strong><?= $e($site_names[$id]??('Pitseeria '.$id)) ?></strong></div>
     <form method="post"><?= $hid('show',$id) ?><button type="submit">Näita jälle</button></form></div>
   <?php endforeach; ?></div>
  <?php endif; ?>
 <?php endif; ?>
<?php endif; ?>
</main>
</body></html>
