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
if($post&&($_POST['action']??'')==='owner-logout'&&$csrfOk){unset($_SESSION['pp_owner_at']);header('Location: omanik.php',true,303);exit;}
if($post&&($_POST['action']??'')==='owner-login'){
    if(!$csrfOk){$msg='Vigane päring. Proovi uuesti.';$bad=true;}
    elseif(!pp_limit_attempts()){http_response_code(429);$msg='Liiga palju katseid. Proovi 15 minuti pärast.';$bad=true;}
    elseif(pp1847_owner_login((string)($_POST['password']??''))){header('Location: omanik.php',true,303);exit;}
    else{$msg='Vale parool.';$bad=true;}
}
$owner=pp1847_owner_ok();
$hasPassword=pp1847_owner_hash()!==null;
$view=(string)($_GET['v']??'punktid');if(!in_array($view,['punktid','kodulehel','aruanne','pitseeriad'],true))$view='punktid';

// Pizzerias tab: add / hide / show / rename
const PP1847_OK=['add'=>'Lisatud sisselogimise nimekirja algusesse.','hide'=>'Peidetud sisselogimise nimekirjast.','show'=>'Jälle nähtav.','renamed'=>'Nimi muudetud.','restored'=>'Algne nimi taastatud.'];
if($owner&&$post&&$csrfOk&&in_array($_POST['action']??'',['add','hide','show','rename'],true)){
    $o=pp1847_overrides();$id=(int)($_POST['id']??0);$a=(string)$_POST['action'];
    if($id>0){
        if($a==='add'){$o['hidden']=array_values(array_diff($o['hidden'],[$id]));if(!in_array($id,$o['added'],true))$o['added'][]=$id;$msg='Lisatud sisselogimise nimekirja algusesse.';}
        if($a==='hide'){$o['added']=array_values(array_diff($o['added'],[$id]));if(!in_array($id,$o['hidden'],true))$o['hidden'][]=$id;$msg='Peidetud sisselogimise nimekirjast.';}
        if($a==='show'){$o['hidden']=array_values(array_diff($o['hidden'],[$id]));$msg='Jälle nähtav.';}
        if($a==='rename'){$n=trim(preg_replace('/\s+/u',' ',(string)($_POST['name']??''))??'');if($n===''){unset($o['names'][$id]);$msg='Algne nimi taastatud.';}else{$o['names'][$id]=mb_substr($n,0,60,'UTF-8');$msg='Nimi muudetud.';}}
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
?><!doctype html>
<html lang="et"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow"><title>Omaniku keskus · Peetri Pizza</title>
<?php if($owner&&$view==='punktid'): ?><meta http-equiv="refresh" content="60"><?php endif; ?>
<link rel="stylesheet" href="assets/owner-v1847.css?v=18.46.0">
<link rel="stylesheet" href="assets/admin-v18470.css?v=18.47.0">
</head><body>
<header class="top"><div class="in">
 <a class="back" href="./"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>Tellimused</a>
 <strong>Omaniku keskus</strong>
 <?php if($owner): ?><form method="post"><input type="hidden" name="csrf" value="<?= $e(pp_csrf()) ?>"><input type="hidden" name="action" value="owner-logout"><button class="ghost" type="submit">Lukusta</button></form><?php else: ?><span></span><?php endif; ?>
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
?>
 <h1>Omaniku keskus</h1>
 <nav class="tabs"><?php foreach(['punktid'=>'Punktid','kodulehel'=>'Kodulehel otsas','aruanne'=>'Aruanne','pitseeriad'=>'Pitseeriad'] as $k=>$v): ?><a href="?v=<?= $k ?>"<?= $k===$view?' aria-current="page"':'' ?>><?= $v ?></a><?php endforeach; ?></nav>
 <?php if($msg): ?><div class="msg<?= $bad?' bad':'' ?>" role="status"><?= $e($msg) ?></div><?php endif; ?>

 <?php if($view==='punktid'): ?>
  <p class="lead">Uueneb iga minut. Roheline = kõik korras, kollane = vaata üle, punane = köök ilmselt ei näe tellimusi.</p>
  <?php if(!$ids): ?><div class="msg">Ühtegi pitseeriat pole veel. Lisa need vahekaardil „Pitseeriad”.</div><?php endif; ?>
  <div class="points">
  <?php foreach($ids as $id): $p=pp1847_point($id);$r=$rows[(string)$id]??null;
   $liveAgo=$p['live_at']?$now-$p['live_at']:null;$seenAgo=$p['last_seen']?$now-$p['last_seen']:null;
   $hours=$r?pp1847_today_hours($r['hours']):null;
   $state=$p['devices_online']===0?'bad':(($liveAgo===null||$liveAgo>300)?'warn':'ok');
   if($p['devices']===0)$state='idle';
   $why=$state==='bad'?'Ükski tahvel pole ühenduses':($state==='warn'?'LIVE andmed pole värsked':($state==='idle'?'Tahvlit pole veel olnud':'Korras'));
  ?>
   <article class="point <?= $state ?>">
    <header><h2><?= $e($names[$id]??('Pitseeria '.$id)) ?></h2><span class="badge"><?= $e($why) ?></span></header>
    <dl>
     <div><dt>Tahvlid</dt><dd><?= $p['devices_online'] ?> / <?= $p['devices'] ?> ühenduses<small>viimati <?= $e($ago($seenAgo)) ?></small></dd></div>
     <div><dt>LIVE tellimused</dt><dd><?= $e($ago($liveAgo)) ?></dd></div>
     <div><dt>Köögi printer (arvuti)</dt><dd><?= $p['station_ago']===null?'pole seadistatud':($p['station_ago']<=60?'ühenduses':'ei vasta, '.$e($ago($p['station_ago']))) ?><?= $p['print_waiting']?'<small>ootel '.$p['print_waiting'].' tšekki</small>':'' ?></dd></div>
     <div><dt>Täna</dt><dd><?= $p['today_orders'] ?> tellimust<small><?= $e($eur($p['today_cents'])) ?></small></dd></div>
     <div><dt>Ooteaeg</dt><dd><?= $p['wait']?$p['wait'].' min':'—' ?><small>kodulehel <?= $r&&$r['wait']!==null?(int)$r['wait'].' min':'—' ?></small></dd></div>
     <div><dt>Kodulehel</dt><dd><?= $r?($r['closed']?'<b class="red">ajutiselt suletud</b>':'avatud'):'—' ?><small><?= $hours?'täna '.$e($hours):'' ?></small></dd></div>
    </dl>
    <?php if($p['versions']): ?><footer>Versioon tahvlites: <?= $e(implode(', ',$p['versions'])) ?></footer><?php endif; ?>
   </article>
  <?php endforeach; ?>
  </div>
  <?php if(!empty($site['stale'])): ?><p class="note">peetripizza.ee ei vastanud, kodulehe andmed on viimased teadaolevad.</p><?php endif; ?>

 <?php elseif($view==='kodulehel'):
  $cat=pp1847_json(pp1847_dir().'/site-catalog-v1842.json')??[];$tn=(array)($cat['toppings']??[]);$pn=(array)($cat['products']??[]);
  $nm=static function(array $list,array $map):array{$o=[];$unknown=0;foreach($list as $i){$n=$map[(string)$i]??'';if($n==='')$unknown++;else $o[]=$n;}sort($o);return [$o,$unknown];};
 ?>
  <p class="lead">Mis on Peetri Pizza kodulehel praegu välja lülitatud. Ainult vaatamiseks: muuta saab Peetri Pizza ametlikus paneelis.</p>
  <div class="points">
  <?php $any=false; foreach($ids as $id): $r=$rows[(string)$id]??null;if(!$r)continue;$any=true;
   [$tops,$tu]=$nm($r['toppings'],$tn);[$prods,$pu]=$nm($r['products'],$pn);$cnt=count($r['toppings'])+count($r['products']); ?>
   <article class="point <?= $cnt?'warn':'ok' ?>">
    <header><h2><?= $e($names[$id]??('Pitseeria '.$id)) ?></h2><span class="badge"><?= $cnt?$cnt.' välja lülitatud':'Kõik saadaval' ?></span></header>
    <?php if($cnt): ?>
     <?php if($tops||$tu): ?><h3>Lisandid</h3><p class="chips"><?php foreach($tops as $t): ?><span><?= $e($t) ?></span><?php endforeach; ?><?= $tu?'<span class="muted">+'.$tu.' ilma nimeta</span>':'' ?></p><?php endif; ?>
     <?php if($prods||$pu): ?><h3>Joogid ja muu</h3><p class="chips"><?php foreach($prods as $t): ?><span><?= $e($t) ?></span><?php endforeach; ?><?= $pu?'<span class="muted">+'.$pu.' ilma nimeta</span>':'' ?></p><?php endif; ?>
    <?php endif; ?>
   </article>
  <?php endforeach; ?>
  </div>
  <?php if(!$any): ?><div class="msg">Kodulehe andmeid pole praegu (peetripizza.ee ei vastanud).</div><?php endif; ?>
  <?php if(!$tn&&!$pn): ?><p class="note">Nimed tulevad siis, kui mõni köögi tahvel on vähemalt korra LIVE-is avanud. Seni näed ainult arvu.</p><?php endif; ?>

 <?php elseif($view==='aruanne'):
  $sum=['orders'=>0,'cents'=>0,'pizzas'=>0,'late'=>0];
 ?>
  <?php /* v18.47 owner pack item 1: day summary for the owner, the same numbers the kitchen prints with "Prindi päeva kokkuvõte". */
   $tzT=new DateTimeZone('Europe/Tallinn');$d0=(new DateTimeImmutable('now',$tzT))->setTime(0,0);$wd=['P','E','T','K','N','R','L'];
   $pts=[];foreach($ids as $id)$pts[$id]=pp1847_point($id); ?>
  <h2 class="h2 pp18470-first">Päeva kokkuvõte</h2>
  <p class="lead">Iga päev eraldi: tellimused, käive, keskmine valmistamine ja hilinenud. Köök saab sama kokkuvõtte printida (Statistika → Prindi päeva kokkuvõte).</p>
  <div class="tablewrap"><table class="report">
   <thead><tr><th>Päev</th><?php if(count($ids)>1): ?><th>Pitseeria</th><?php endif; ?><th>Tellimusi</th><th>Käive</th><th>Keskmine tšekk</th><th>Pitsasid</th><th>Valmistamine</th><th>Hilinenud</th></tr></thead><tbody>
   <?php for($i=0;$i<7;$i++): $day=$d0->modify('-'.$i.' days');$key=$day->format('Y-m-d');
     $label=$i===0?'Täna':($i===1?'Eile':$wd[(int)$day->format('w')].' '.$day->format('d.m'));
     foreach($ids as $id): $x=$pts[$id]['days'][$key]??null;$x=is_array($x)?$x:[];
      $n=(int)($x['n']??0);$m=(int)($x['m']??0);$mn=(int)($x['mn']??0);$pn=(int)($x['pn']??0);$dl=(int)($x['dl']??0); ?>
    <tr<?= $n===0?' class="empty"':'' ?>><th><?= $e($label) ?></th><?php if(count($ids)>1): ?><td><?= $e($names[$id]??('Pitseeria '.$id)) ?></td><?php endif; ?>
     <td><?= $n ?></td><td><?= $e($eur($n?$m:null)) ?></td><td><?= $e($eur($mn?(int)round($m/$mn):null)) ?></td><td><?= (int)($x['p']??0) ?></td>
     <td><?= $pn?$e((string)round((float)($x['ps']??0)/$pn,1)).' min':'—' ?></td><td><?= $dl?(int)($x['late']??0).' / '.$dl:'—' ?></td></tr>
   <?php endforeach; endfor; ?>
   </tbody></table></div>

  <h2 class="h2">Nädal</h2>
  <p class="lead">Viimased 7 päeva (täna kaasa arvatud) võrreldes eelmise 7 päevaga. Ainult meie köögirakenduse andmed.</p>
  <div class="tablewrap"><table class="report">
   <thead><tr><th>Pitseeria</th><th>Tellimusi</th><th>Käive</th><th>Keskmine tšekk</th><th>Pitsasid</th><th>Valmistamine</th><th>Hilinenud</th></tr></thead><tbody>
   <?php foreach($ids as $id): $p=$pts[$id];$w=pp1847_week($p['days'],0);$pw=pp1847_week($p['days'],7);
    foreach(['orders','cents','pizzas','late'] as $k)$sum[$k]+=$w[$k];
    $delta=static function(int $a,int $b):string{if($b===0)return '';$d=(int)round(($a-$b)*100/$b);return '<small class="'.($d>=0?'up':'down').'">'.($d>=0?'+':'').$d.'%</small>';}; ?>
    <tr><th><?= $e($names[$id]??('Pitseeria '.$id)) ?></th>
     <td><?= $w['orders'] ?> <?= $delta($w['orders'],$pw['orders']) ?></td>
     <td><?= $e($eur($w['cents'])) ?> <?= $delta($w['cents'],$pw['cents']) ?></td>
     <td><?= $e($eur($w['avg_cents'])) ?></td>
     <td><?= $w['pizzas'] ?></td>
     <td><?= $w['prep']!==null?$e($w['prep']).' min':'—' ?></td>
     <td><?= $w['with_deadline']?$w['late'].' / '.$w['with_deadline']:'—' ?></td></tr>
   <?php endforeach; ?>
   </tbody><tfoot><tr><th>Kokku</th><td><?= $sum['orders'] ?></td><td><?= $e($eur($sum['cents'])) ?></td><td></td><td><?= $sum['pizzas'] ?></td><td></td><td><?= $sum['late'] ?></td></tr></tfoot>
  </table></div>
  <p class="note">Valmistamine = „Alusta valmistamist” kuni „Valmis”. Hilinenud = valmis hiljem kui lubatud aeg (tellimustest, millel aeg oli).</p>

 <?php else:
  $o=pp1847_overrides();$conf=[];foreach(pp_locations() as $l)$conf[(int)$l['id']]=$l;
  $hidden=array_flip($o['hidden']);
  $site_names=[];foreach(pp1815_upstream_list() as $u)if(is_array($u))$site_names[(int)$u['id']]=(string)$u['name'];
 ?>
  <p class="lead">Kes on sisselogimise nimekirja alguses, keda peita ja mis nimega näidata. Peidetud pitseeria ei saa sisse logida. Parooli kontrollib alati Peetri Pizza ise.</p>
  <h2 class="h2">Meie pitseeriad</h2>
  <div class="list">
  <?php foreach($conf as $id=>$l): ?>
   <div class="row"><div><strong><?= $e($l['name']) ?></strong><small>id <?= $id ?><?= isset($site_names[$id])&&$site_names[$id]!==$l['name']?' · kodulehel „'.$e($site_names[$id]).'”':'' ?></small></div>
    <form method="post" class="inline"><input type="hidden" name="csrf" value="<?= $e(pp_csrf()) ?>"><input type="hidden" name="action" value="rename"><input type="hidden" name="id" value="<?= $id ?>"><input name="name" placeholder="Uus nimi" maxlength="60"><button type="submit">Muuda nime</button></form>
    <form method="post" class="inline"><input type="hidden" name="csrf" value="<?= $e(pp_csrf()) ?>"><input type="hidden" name="action" value="hide"><input type="hidden" name="id" value="<?= $id ?>"><button type="submit" class="danger">Peida</button></form>
   </div>
  <?php endforeach; ?>
  </div>
  <h2 class="h2">Lisa pitseeria</h2>
  <form method="post" class="addform"><input type="hidden" name="csrf" value="<?= $e(pp_csrf()) ?>"><input type="hidden" name="action" value="add">
   <select name="id" required><option value="">Vali Peetri Pizza nimekirjast…</option>
   <?php foreach($site_names as $id=>$n): if(isset($conf[$id]))continue; ?><option value="<?= $id ?>"><?= $e($n) ?><?= isset($hidden[$id])?' (peidetud)':'' ?></option><?php endforeach; ?>
   </select><button type="submit" class="primary">Lisa</button></form>
  <p class="note">Uus pitseeria logib sisse oma Peetri Pizza parooliga. Tema andmed on teistest eraldi.</p>
  <?php if($o['hidden']): ?>
   <h2 class="h2">Peidetud</h2><div class="list">
   <?php foreach($o['hidden'] as $id): ?>
    <div class="row"><div><strong><?= $e($site_names[$id]??('Pitseeria '.$id)) ?></strong><small>id <?= $id ?></small></div>
     <form method="post" class="inline"><input type="hidden" name="csrf" value="<?= $e(pp_csrf()) ?>"><input type="hidden" name="action" value="show"><input type="hidden" name="id" value="<?= $id ?>"><button type="submit">Näita jälle</button></form></div>
   <?php endforeach; ?></div>
  <?php endif; ?>
 <?php endif; ?>
<?php endif; ?>
</main>
</body></html>
