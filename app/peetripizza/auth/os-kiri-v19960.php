<?php
declare(strict_types=1);
/*
 * Peetri Pizza v19.96 (4) — owner 24.12 «Го все»: a letter to the owner every Monday with last week's numbers.
 * Goes out through the Gmail connected in Kaebused (auth/os-kaebused-v19530.php), only with the switch ON (OFF by default) and only to the
 * one address the owner typed. Sent on Monday from 8:00 (Tuesday at the latest) by the first kitchen tablet or OS page that calls in;
 * once per week, also with many tablets. No answer from Gmail = not sent again (it may have arrived). No customer data in the letter.
 * Data: private_data/os-kiri-v19960.json {'on':bool,'to':address,'week':'2026-W52','st':'ok|err|unknown','n':tries,'at':time}.
 */
const PP19964_FILE='os-kiri-v19960.json';
const PP19964_OK=['saved'=>'Salvestatud.','mail'=>'Kontrolli e-posti aadressi.','sent'=>'Proovikiri saadetud. Vaata postkasti.','gmail'=>'Gmail pole ühendatud. Ühenda see Kaebused → Seaded all.','bad'=>'Kiri ei läinud. Gmail ei võtnud seda vastu.','unknown'=>'Gmail ei vastanud. Vaata postkasti, kiri võis tulla.','fail'=>'Ei saanud salvestada (private_data).'];

function pp19964_conf(): array {
    $j=pp1881m_read(PP19964_FILE);$to=(string)($j['to']??'');
    return ['on'=>($j['on']??false)===true,'to'=>filter_var($to,FILTER_VALIDATE_EMAIL)?$to:'','week'=>(string)($j['week']??''),'st'=>(string)($j['st']??''),'n'=>(int)($j['n']??0),'at'=>(int)($j['at']??0)];
}
/** Is a letter due at this moment? Cheap: every tablet asks twice a minute. */
function pp19964_due(DateTimeImmutable $now): bool {
    $d=(int)$now->format('N');if($d>2||($d===1&&(int)$now->format('G')<8))return false;
    $c=pp19964_conf();if(!$c['on']||$c['to']==='')return false;
    if($c['week']!==$now->format('o-\WW'))return true;
    return $c['st']==='err'&&$c['n']<3&&$now->getTimestamp()-$c['at']>=3600;
}
/** @return array{0:string,1:string} subject, text */
function pp19964_letter(DateTimeImmutable $now): array {
    $mon=$now->setTime(12,0)->modify('monday this week');$a=$mon->modify('-7 days');$b=$mon->modify('-14 days');$f='Y-m-d';
    $T=pp1861_empty();$P=pp1861_empty();$R=[];$names=[];$hid=array_map('intval',pp1847_overrides()['hidden']);$st=[];$low=0;
    foreach(pp_locations() as $l){$id=(int)$l['id'];if(in_array($id,$hid,true))continue;$names[$id]=(string)$l['name'];
        $days=pp1847_point($id)['days'];$x=pp1861_sum($days,$a->format($f),$mon->format($f));$y=pp1861_sum($days,$b->format($f),$a->format($f));
        $T=pp1861_merge($T,$x);$P=pp1861_merge($P,$y);if($x['n']||$y['n'])$R[$id]=[$x,$y];
        $q=pp1861_ratings($id);$st=array_merge($st,array_values($q));$low+=count(pp1869_low_ratings([$id=>$q],$a->format($f),$mon->format($f)));}
    $pc=static function(float $n,float $p):string{if($p<=0)return '';$v=(int)round(($n-$p)*100/$p);return ' ('.($v>0?'+':($v<0?'−':'')).abs($v).'%)';};
    $eur=static fn($c):string=>str_replace("\u{a0}",' ',pp1861_eur($c));
    $rng=$a->format('j.m').'–'.$mon->modify('-1 day')->format('j.m.Y');
    $L=['Nädal '.$rng,'','Käive '.$eur($T['m']).$pc($T['m'],$P['m']),'Tellimusi '.(int)$T['n'].$pc($T['n'],$P['n']),'Pitsasid '.(int)$T['p'].$pc($T['p'],$P['p'])];
    $ph=pp212700_period($a->format($f),$mon->format($f),$b->format($f),$a->format($f));if($ph!=='')$L[]=$ph; // v21.0.27
    $s=pp1861_stars($st,$a->format($f),$mon->format($f));if($s)$L[]='Klientide hinne '.number_format((float)$s['avg'],1,',','').' ('.(int)$s['n'].' hinnet'.($low?', alla 4 tärni '.$low:'').')';
    if($R){uasort($R,static fn($x,$y)=>$y[0]['m']<=>$x[0]['m']);$L[]='';$L[]='Pitseeriad';
        foreach($R as $id=>[$x,$y])$L[]='• '.$names[$id].': '.$eur($x['m']).$pc($x['m'],$y['m']).', '.(int)$x['n'].' tellimust';}
    else{$L[]='';$L[]='Selle nädala kohta pole müügiandmeid.';}
    $today=$now->format($f);$k=[];foreach(pp19950_all() as $r)if(pp19950_state($r,$today)==='kaib')$k[]=$r['t'].' ('.pp19950_range($r['from'],$r['to']).')';
    if($k){$L[]='';$L[]='Käivad kampaaniad: '.implode(', ',$k);}
    $kb=pp19530_open_count(true,[]);if($kb)$L[]=($k?'':"\n").'Vastamata kaebusi: '.$kb;
    $L[]='';$L[]='Sulgudes on muutus võrreldes nädala varasemaga. Numbrid on köögirakendusest, mitte kassast.';
    return ['Robinsoni OS: nädal '.$rng.', käive '.$eur($T['m']),implode("\n",$L)];
}
/** '' = Gmail took it, 'gmail' = not connected, 'bad' = refused, 'unknown' = no answer (may have gone). */
function pp19964_send(string $to,string $subj,string $text): string {
    $a=pp19530_auth();if(!pp19530_gmail_ready($a)||$a['email']==='')return 'gmail';
    if(!filter_var($to,FILTER_VALIDATE_EMAIL))return 'bad';
    $s=pp19530_state();$tok=pp19530_token($s);pp19530_state_save($s);if($tok==='')return 'bad';
    $hdr=static fn(string $v):string=>implode("\r\n ",array_map(static fn($c)=>'=?UTF-8?B?'.base64_encode($c).'?=',pp19530_chunks($v)));
    $mime='From: '.$hdr('Robinsoni OS').' <'.$a['email'].">\r\nTo: <".$to.">\r\nSubject: ".$hdr($subj)."\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
        .chunk_split(base64_encode(str_replace("\n","\r\n",$text)));
    [$c]=pp19530_http('POST',pp19530_url('gmail').'/gmail/v1/users/me/messages/send',['Authorization: Bearer '.$tok,'Content-Type: application/json'],
        (string)json_encode(['raw'=>rtrim(strtr(base64_encode($mime),'+/','-_'),'=')]),20);
    return $c===200?'':($c===0?'unknown':'bad');
}
/** Send this week's letter if it is due. The week is written down BEFORE sending, so two tablets never send two. */
function pp19964_tick(DateTimeImmutable $now): void {
    if(!pp19964_due($now))return;$mine=false;
    pp19950_update(PP19964_FILE,static function(array $j)use($now,&$mine):?array{
        if(!pp19964_due($now))return null; // another tablet was faster (read again under the lock)
        $w=$now->format('o-\WW');$j['n']=($j['week']??'')===$w?(int)($j['n']??0)+1:1;$j['week']=$w;$j['st']='unknown';$j['at']=$now->getTimestamp();$mine=true;return $j;});
    if(!$mine)return;
    [$s,$t]=pp19964_letter($now);$r=pp19964_send(pp19964_conf()['to'],$s,$t);
    pp19950_update(PP19964_FILE,static function(array $j)use($r):array{$j['st']=$r===''?'ok':($r==='unknown'?'unknown':'err');return $j;});
}
/** For a kitchen endpoint: after the tablet already has its answer. Never throws. */
function pp19964_after_response(): void {
    try{$now=new DateTimeImmutable('now',new DateTimeZone('Europe/Tallinn'));if(!pp19964_due($now))return;}catch(Throwable $e){return;}
    register_shutdown_function(static function()use($now):void{
        ignore_user_abort(true);if(function_exists('fastcgi_finish_request'))@fastcgi_finish_request();
        try{foreach(['owner-v1847','owner-v1861','owner-v1869','security-v19710','os-kampaania-v19950','os-kaebused-v19530','os-otsus-v201000','os-pyhad-v212700'] as $f)require_once __DIR__.'/'.$f.'.php';pp19964_tick($now);}
        catch(Throwable $e){error_log('[Robinsoni OS kiri v19.96] '.get_class($e));}
    });
}
/** Owner's buttons, returns the code for ?ok96= */
function pp19964_post(array $p,DateTimeImmutable $now): string {
    $to=trim((string)($p['to']??''));$on=!empty($p['on']);
    if(($to!==''||$on)&&(!filter_var($to,FILTER_VALIDATE_EMAIL)||strlen($to)>120))return 'mail';
    if($on&&!pp19530_gmail_ready())return 'gmail';
    if(!pp19950_update(PP19964_FILE,static function(array $j)use($to,$on):array{$j['to']=$to;$j['on']=$on;return $j;}))return 'fail';
    if(($p['what']??'')!=='test')return 'saved';
    if($to==='')return 'mail';
    [$s,$t]=pp19964_letter($now);$r=pp19964_send($to,$s,$t);return $r===''?'sent':($r==='gmail'||$r==='unknown'?$r:'bad');
}
function pp19964_html(string $csrf,DateTimeImmutable $now,string $ok): string {
    $e='pp19950_e';$c=pp19964_conf();$g=pp19530_gmail_ready();[$s,$t]=pp19964_letter($now);
    $o=isset(PP19964_OK[$ok])?'<p class="msg96'.(in_array($ok,['saved','sent'],true)?' ok':'').'" role="status">'.$e(PP19964_OK[$ok]).'</p>':'';
    if(!$g)$o.='<p class="say96">Kiri läheb sinu Gmaili kaudu, aga see pole veel ühendatud. <a href="?v=kaebused&amp;seaded=1#gmail">Ühenda Gmail</a></p>';
    $o.='<form method="post" class="f95 k95"><input type="hidden" name="csrf" value="'.$e($csrf).'"><input type="hidden" name="action" value="m96"><label class="w95">Kellele<input type="email" name="to" maxlength="120" value="'.$e($c['to']).'" placeholder="sinu e-post"></label>'
        .'<label class="chk95 w95"><input type="checkbox" name="on" value="1"'.($c['on']?' checked':'').($g||$c['on']?'':' disabled').'> Saada igal esmaspäeval kell 8</label>'
        .'<div class="w95 act95"><button type="submit" class="primary" name="what" value="save">Salvesta</button>'.($g?'<button type="submit" name="what" value="test">Saada proovikiri</button>':'').'</div></form>';
    if($c['week']!=='')$o.='<p class="hint95">Viimane kiri: '.(new DateTimeImmutable('@'.$c['at']))->setTimezone($now->getTimezone())->format('j.n H:i').', '.(['ok'=>'saadetud','err'=>'ei läinud','unknown'=>'Gmail ei vastanud, vaata postkasti'][$c['st']]??'').'.</p>';
    return $o.'<details class="pv208"><summary>Vaata, milline kiri tuleb</summary><div class="ml96"><b>'.$e($s).'</b><pre>'.$e($t).'</pre></div></details>';
}
