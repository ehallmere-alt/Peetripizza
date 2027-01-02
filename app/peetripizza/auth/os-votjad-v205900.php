<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.59 (253, owner 26.12) — Frantsiis → «Frantsiisivõtjad»: one franchisee on one screen: pizzerias, contracts,
 * invoices, exam and training. («Partnerid» are the suppliers, therefore another name.)
 * Only who the franchisee is and which pizzerias are his is stored here; everything else is read from Lepingud, Arved, Eksam and Koolitus.
 * A pizzeria has one franchisee. Whether an invoice is paid is not known to OS, the page does not say it.
 * Owner only. Nothing is sent. Data: private_data/os-votjad-v205900.json (company, contact person, phone, e-mail, pizzerias).
 */
const PPFK_FILE='os-votjad-v205900.json';
const PPFK_MAX=200;
const PPFK_OK=['saved'=>'Salvestatud.','del'=>'Partner kustutatud. Lepingud ja arved jäid alles.','nimi'=>'Kirjuta nimi ja vali vähemalt üks pitseeria.','dup'=>'See pitseeria on juba teise partneri all.','mail'=>'Salvestatud, aga e-post oli vigane: seda ei muudetud.','fail'=>'Ei saanud salvestada. Proovi uuesti.'];

function ppfk_all(): array {
    $o=[];
    foreach((array)(pp1881m_read(PPFK_FILE)['v']??[]) as $id=>$r){
        if(!is_array($r)||!preg_match('/^[a-f0-9]{8}$/D',(string)$id))continue;
        $x=['pids'=>array_values(array_unique(array_filter(array_map('intval',(array)($r['pids']??[])),static fn($p)=>$p>0))),'at'=>(int)($r['at']??0)];
        foreach(['n','reg','c','ph','e'] as $k)$x[$k]=(string)($r[$k]??'');
        $o[(string)$id]=$x;
    }
    uasort($o,static fn($a,$b)=>strcasecmp($a['n'],$b['n']));
    return $o;
}
/** «12 345 678» and «12345678» are one company. */
function ppfk_reg(string $s): string {return mb_strtolower(preg_replace('/[\s.-]+/u','',$s)??'','UTF-8');}
/** pizzeria => franchisee id */
function ppfk_taken(array $all): array {$o=[];foreach($all as $id=>$r)foreach($r['pids'] as $p)$o[$p]=(string)$id;return $o;}

/** Franchisees our own files already know but nobody has added: buyers on invoices, opened pizzerias of Partneri teekond. key => record */
function ppfk_found(array $all,array $ids): array {
    $t=ppfk_taken($all);$free=array_flip(array_filter(array_map('intval',$ids),static fn($p)=>!isset($t[$p])));$o=[];$of=[];
    foreach(pp19965_data()['b'] as $p=>$b){$p=(int)$p;if(!isset($free[$p])||!is_array($b)||trim((string)($b['name']??''))==='')continue;
        $reg=ppfk_reg((string)($b['reg']??''));$k=substr(hash('sha256',$reg!==''?'r'.$reg:'n'.mb_strtolower((string)$b['name'],'UTF-8')),0,8);
        $o[$k]??=['n'=>(string)$b['name'],'reg'=>(string)($b['reg']??''),'c'=>'','ph'=>'','e'=>'','pids'=>[]];$o[$k]['pids'][]=$p;$of[$p]=$k;}
    $av=pp19951_all();
    foreach(ppfr_path_all() as $id=>$r){$p=(int)($av[$r['av']]['pid']??0);if($r['off']||!isset($free[$p]))continue;
        $k=$of[$p]??null;if($k===null){$k=(string)$id;$o[$k]=['n'=>$r['n'],'reg'=>'','c'=>'','ph'=>'','e'=>'','pids'=>[$p]];$of[$p]=$k;}
        elseif($o[$k]['c']==='')$o[$k]['c']=$r['n'];
        if($o[$k]['ph']==='')$o[$k]['ph']=$r['ph'];if($o[$k]['e']==='')$o[$k]['e']=$r['e'];}
    return $o;
}

/** The contract that counts now: a valid one before an ended one, then the newest. [id, record] or null */
function ppfk_contract(int $pid,string $today): ?array {
    $L=ppyl_contracts($pid);if(!$L)return null;
    uasort($L,static fn($a,$b)=>[$b['end']===''||$b['end']>=$today,$b['start'],$b['end']]<=>[$a['end']===''||$a['end']>=$today,$a['start'],$a['end']]);
    $k=(string)array_key_first($L);return [$k,$L[$k]];
}
/** People of one pizzeria: [passed exam, tried only, lessons passed by somebody, all lessons, name => ['n','x' best exam id,'s','ok','l' lessons]] */
function ppfk_people(int $pid): array {
    $W=[];$row=static function(string $n)use(&$W):string{$k=mb_strtolower(trim($n),'UTF-8');$W[$k]??=['n'=>trim($n),'x'=>'','s'=>0,'ok'=>false,'l'=>0];return $k;};
    foreach(ppfr_exam_get()['r'] as $id=>$x)if($x['p']===$pid){$k=$row($x['n']);if($W[$k]['x']===''||($x['ok']&&!$W[$k]['ok'])||($x['ok']===$W[$k]['ok']&&$x['s']>$W[$k]['s'])){$W[$k]['x']=(string)$id;$W[$k]['s']=$x['s'];$W[$k]['ok']=$x['ok'];}}
    $L=array_filter(pp19280_all('koolitus'),static fn($l)=>empty($l['demo']));$D=pp19280_done();$got=0;
    foreach($L as $lid=>$_){$seen=[];foreach($D[$lid]??[] as $r)if($r['p']===$pid)$seen[$row($r['n'])]=true;foreach($seen as $k=>$_1)$W[$k]['l']++;if($seen)$got++;}
    uasort($W,static fn($a,$b)=>strcasecmp($a['n'],$b['n']));
    return [count(array_filter($W,static fn($w)=>$w['ok'])),count(array_filter($W,static fn($w)=>$w['x']!==''&&!$w['ok'])),$got,count($L),$W];
}
/** Invoices of this company; without a register code on either side the pizzeria decides. Newest first. */
function ppfk_invoices(array $r,array $A): array {
    $reg=ppfk_reg($r['reg']);
    $o=array_filter($A,static function($a)use($r,$reg):bool{if(!is_array($a))return false;$b=ppfk_reg((string)($a['b']['reg']??''));return $reg!==''&&$b!==''?$reg===$b:in_array((int)($a['pid']??0),$r['pids'],true);});
    krsort($o,SORT_NATURAL);return $o;
}
/** What waits for the owner: [text, link]. $x: today, m (last month), fees, A (invoices), ids, nameOf */
function ppfk_todo(array $r,array $x): array {
    $o=[];$exam=ppfr_exam_get()['ok']>0;
    foreach($r['pids'] as $p){if(!in_array($p,$x['ids'],true))continue;$n=($x['nameOf'])($p).': ';
        foreach(ppyl_all() as $y)if($y['pid']===$p&&$y['done']>$r['at']){$o[]=[$n.'uus omanik on '.$y['n'],'#muuda59','uus omanik'];break;}
        $c=ppfk_contract($p,$x['today']);
        if(!$c)$o[]=[$n.'leping puudub','?v=fr&s=lepingud&id=uus','leping'];
        else{$d=pp19280_days($c[1]['end'],$x['today']);if($d!==null&&$d<=PP19280_SOON)$o[]=[$n.'leping '.($d<0?'on lõppenud':($d===0?'lõpeb täna':($d===1?'lõpeb homme':'lõpeb '.$d.' päeva pärast'))),'?v=fr&s=lepingud&id='.$c[0],'leping'];}
        if(((int)($x['fees'][$p]['cents']??0)>0||isset($x['fees'][$p])&&$x['fees'][$p]['cents']===null&&preg_match('/\d/',$x['fees'][$p]['pay']))&&pp19965_live($x['A'],$p,$x['m'])===null)$o[]=[$n.pp19965_month_name($x['m']).' arve tegemata','?v=arved&m='.$x['m'].'&teha='.$p,'arve'];
        [$ok,,$got,$all]=ppfk_people($p);
        if($exam&&!$ok)$o[]=[$n.'keegi pole eksamit teinud','?v=eksam','eksam'];
        if($got<$all)$o[]=[$n.($all-$got).' '.($all-$got===1?'õppetund':'õppetundi').' läbimata','?v=fr&s=koolitus','õppetunnid'];
    }
    return $o;
}
function ppfk_ctx(array $c): array {
    $m=pp19965_months((string)$c['today'])[0];
    return ['today'=>(string)$c['today'],'m'=>$m,'fees'=>pp19965_fees($m,$c['pts']),'A'=>pp19965_data()['a'],'ids'=>array_map('intval',$c['ids']),'nameOf'=>$c['nameOf']];
}

/** Owner's buttons, returns the query of the next page. */
function ppfk_post(array $p,array $ids): string {
    $g=static fn(string $k):string=>is_string($p[$k]??null)?$p[$k]:'';$w=$g('what');$id=$g('f');$all=ppfk_all();$r=$all[$id]??null;$ids=array_map('intval',$ids);$bad=false;
    if($w==='del'){if(!$r||empty($p['sure']))return 'v=votjad';return 'v=votjad&ok59='.(pp19950_update(PPFK_FILE,static function(array $j)use($id):array{unset($j['v'][$id]);return $j;})?'del':'fail');}
    if($w==='take'){$x=ppfk_found($all,$ids)[$g('k')]??null;if(!$x)return 'v=votjad';}
    elseif($w==='new'||($w==='edit'&&$r)){
        $mail=pp19950_text($g('e'),80);$bad=$mail!==''&&!filter_var($mail,FILTER_VALIDATE_EMAIL);
        $pids=array_values(array_intersect($ids,array_map('intval',array_filter((array)($p['pids']??[]),'is_scalar'))));
        if($r&&$w==='edit')$pids=array_merge($pids,array_values(array_diff($r['pids'],$ids))); // a pizzeria hidden in OS stays his
        $x=['n'=>pp19950_text($g('n'),80),'reg'=>pp19950_text($g('reg'),20),'c'=>pp19950_text($g('c'),60),'ph'=>pp19950_text($g('ph'),40),'e'=>$bad?($r&&$w==='edit'?(string)$r['e']:''):$mail,'pids'=>$pids];
    }else return 'v=votjad';
    if($w!=='edit')$id='';
    $back='v=votjad'.($id!==''?'&f='.$id:'');
    if($x['n']===''||!$x['pids'])return $back.'&ok59=nimi';
    $x['at']=time();$code='fail';if($id==='')$id=bin2hex(random_bytes(4));
    $ok=pp19950_update(PPFK_FILE,static function(array $j)use($id,$x,&$code):?array{
        $j['v']=(array)($j['v']??[]);if(!isset($j['v'][$id])&&count($j['v'])>=PPFK_MAX)return null;
        foreach($j['v'] as $k=>$o)if((string)$k!==$id&&array_intersect($x['pids'],array_map('intval',(array)($o['pids']??[])))){$code='dup';return null;}
        $j['v'][$id]=$x;return $j;});
    return $ok?'v=votjad&f='.$id.'&ok59='.($bad?'mail':'saved'):$back.'&ok59='.$code;
}

/** $c: csrf, ids, nameOf, pts, today, get */
function ppfk_page(array $c): string {
    $e='pp19950_e';$g=(array)$c['get'];$all=ppfk_all();$id=is_string($g['f']??null)?$g['f']:'';$r=$all[$id]??null;if(is_string($g['osa']??null)&&isset(PPFA_OSA[$g['osa']]))return ppfa_page($g['osa'],$c); /* v20.69 */ $name=static fn(int $p):string=>(string)($c['nameOf'])($p);$X=ppfk_ctx($c);
    $hid=static fn(string $w,string $f=''):string=>'<input type="hidden" name="csrf" value="'.$e($c['csrf']).'"><input type="hidden" name="action" value="fk59"><input type="hidden" name="what" value="'.$w.'">'.($f!==''?'<input type="hidden" name="f" value="'.$f.'">':'');
    $chip=static function(int $p):string{$b=pp1848_brand($p)==='pappa'?'pappa':'peetri';return '<img class="bl95" src="../assets/brand-'.$b.'-v1895.png" alt="'.($b==='pappa'?'Pappa':'Peetri').' Pizza" width="20" height="20">';};
    $taken=ppfk_taken($all);
    $fields=static function(array $r,string $me)use($e,$X,$taken,$name,$chip):string{
        $P=[];foreach($X['ids'] as $p)if(!isset($taken[$p])||$taken[$p]===$me)$P[$p]=$name($p);
        $mine=$r['pids']??[];uksort($P,static fn($a,$b)=>[!in_array($a,$mine,true),mb_strtolower($P[$a],'UTF-8')]<=>[!in_array($b,$mine,true),mb_strtolower($P[$b],'UTF-8')]);
        $o='<label>Ettevõte või nimi<input name="n" maxlength="80" required value="'.$e($r['n']??'').'"></label><label>Registrikood<input name="reg" maxlength="20" inputmode="numeric" value="'.$e($r['reg']??'').'"></label>'
            .'<label>Kontaktisik<input name="c" maxlength="60" value="'.$e($r['c']??'').'"></label><label>Telefon<input name="ph" type="tel" maxlength="40" value="'.$e($r['ph']??'').'"></label><label class="w95">E-post<input name="e" type="email" maxlength="80" value="'.$e($r['e']??'').'"></label>'
            .'<fieldset class="w95 pp59"><legend>Pitseeriad</legend><div>';
        foreach($P as $p=>$n)$o.='<label><input type="checkbox" name="pids[]" value="'.$p.'"'.(in_array($p,$mine,true)?' checked':'').'>'.$chip((int)$p).'<span>'.$e($n).'</span></label>';
        return $o.($P?'':'<p>Kõik pitseeriad on juba kellegi all.</p>').'</div></fieldset>';};
    $o='<p class="rc251-back fr280-crumb">'.pp19980_back($r?'?v=votjad':'?v=frantsiis',$r?'Partnerid':'Frantsiis').'</p>';
    $m=is_string($g['ok59']??null)?$g['ok59']:'';if(isset(PPFK_OK[$m]))$o.='<p class="msg86'.(in_array($m,['saved','del'],true)?' ok':'').'" role="status">'.$e(PPFK_OK[$m]).'</p>';
    if($r){
        $T=ppfk_todo($r,$X);$pids=array_values(array_filter($r['pids'],static fn($p)=>in_array($p,$X['ids'],true)));$np=count($pids);
        $o.='<section class="panel wide k95 fk59"><header><h2>'.$e($r['n']).'</h2><span class="cn95"><b>'.$np.'</b> '.($np===1?'pitseeria':'pitseeriat').'</span></header>';
        $who=implode(' · ',array_filter([$r['c'],$r['reg']!==''?'reg. '.$r['reg']:'']));if($who!=='')$o.='<p class="off95">'.$e($who).'</p>';
        if($r['ph']!==''||$r['e']!=='')$o.='<p class="ct43">'.($r['ph']!==''?'<a href="tel:'.$e(preg_replace('/[^\d+]/','',$r['ph'])).'">'.$e($r['ph']).'</a>':'').($r['e']!==''?'<a href="mailto:'.$e($r['e']).'">'.$e($r['e']).'</a>':'').'</p>';
        $o.='<div class="act95"><a class="btn95" href="?v=votjad&amp;osa=kirjad">Kirjuta</a>'.($np===1?'<a class="btn95" href="?v=votjad&amp;osa=pakk&amp;id='.$pids[0].'">Uue pitseeria pakk</a>':'').'</div>'; // v20.69
        if($T){$o.='<div class="td59"><h3>Ootab sind</h3><ul>';foreach($T as [$t,$h])$o.='<li><a href="'.$e($h).'"><span>'.$e($t).'</span><i aria-hidden="true">›</i></a></li>';$o.='</ul></div>';}
        $exam=ppfr_exam_get()['ok']>0;$o.='<h3>Pitseeriad</h3><ul class="pz59">';$staff='';
        foreach($pids as $p){
            [$ok,$no,$got,$n,$W]=ppfk_people($p);$k=ppfk_contract($p,$X['today']);$d=$k?pp19280_days($k[1]['end'],$X['today']):null;
            $lp=!$k?'puudub':($k[1]['end']===''?'tähtajatu':($d<0?'lõppes ':'kuni ').pp19280_date($k[1]['end']));
            $o.='<li><a class="nm59" href="?v=koht&amp;id='.$p.'">'.$chip($p).'<b>'.$e($name($p)).'</b></a><dl>'
                .'<div><dt>Leping</dt><dd'.(!$k||($d!==null&&$d<=PP19280_SOON)?' class="wa59"':'').'>'.($k?'<a href="?v=fr&amp;s=lepingud&amp;id='.$k[0].'">'.$e($lp).'</a>':$lp).'</dd></div>'
                .'<div><dt>Tasu</dt><dd>'.($k&&$k[1]['pay']!==''?$e($k[1]['pay']):'kirjas pole').'</dd></div>'
                .'<div><dt>Eksam</dt><dd>'.($ok||$no?$ok.' tehtud'.($no?', '.$no.' läbimata':''):($exam?'keegi pole teinud':'pole veel avatud')).'</dd></div>'
                .'<div><dt>Õppetunnid</dt><dd>'.($n?$got.' / '.$n.' läbitud':'pole lisatud').'</dd></div></dl></li>';
            if($W){$staff.='<h4>'.$e($name($p)).'</h4><ul class="ls95 av95">';
                foreach($W as $w)$staff.='<li>'.($w['x']!==''?'<a href="?v=eksam&amp;r='.$w['x'].'">':'<div>').'<span class="n95"><b>'.$e($w['n']).'</b><small>'.($n?'Õppetunde '.$w['l'].' / '.$n:'').'</small></span><strong>'.($w['x']===''?'eksam tegemata':$w['s'].' / '.PPFR_EXAM_N.($w['ok']?'':', läbimata')).'</strong>'.($w['x']!==''?'</a>':'</div>').'</li>';
                $staff.='</ul>';}
        }
        $o.='</ul>'.($staff!==''?'<details class="act st59"><summary>Töötajad ja koolitus</summary>'.$staff.'</details>':'').'</section>';
        $I=ppfk_invoices($r,$X['A']);$y=substr($X['today'],0,4);$sum=0;$cnt=0;foreach($I as $a)if(($a['st']??'')==='ok'&&str_starts_with((string)($a['date']??''),$y)){$sum+=(int)($a['sum']??0);$cnt++;}
        $o.='<section class="panel wide k95 fk59"><header><h2>Arved</h2>'.($cnt?'<span class="cn95">'.$y.': <b>'.$e(pp1861_eur($sum)).'</b></span>':'').'</header>';
        if($I){$li=static fn($n,$a):string=>'<li><a href="?v=arved&amp;pdf='.$e((string)$n).'"><span class="n95"><b>'.$e(pp19965_month_name((string)$a['m'])).' · '.$e($name((int)$a['pid'])).'</b><small>Arve '.$e((string)$n).($a['st']==='void'?' · tühistatud':' · tähtaeg '.ppfr_day((string)$a['due'])).'</small></span><strong'.($a['st']==='void'?' class="vo59"':'').'>'.$e(pp1861_eur((int)$a['sum'])).'</strong></a></li>';
            $new='';$old='';$i=0;foreach($I as $n=>$a)if($i++<6)$new.=$li($n,$a);else $old.=$li($n,$a);
            $o.='<ul class="ls95 av95">'.$new.'</ul>'.($old!==''?'<details class="act"><summary>Vanemad arved</summary><ul class="ls95 av95">'.$old.'</ul></details>':'');
        }else $o.='<p class="empty">Arveid pole veel tehtud.</p>';
        return $o.'<div class="act95"><a class="btn95" href="?v=arved">Kõik arved</a></div></section>'
            .'<section class="panel wide k95 fk59" id="muuda59"><div class="ft207"><details class="act"'.($m==='nimi'||$m==='dup'||$m==='mail'?' open':'').'><summary>Muuda andmeid</summary><form method="post" class="f95">'.$hid('edit',$id).$fields($r,$id).'<div class="w95 act95"><button type="submit" class="primary">Salvesta</button></div></form></details>'
            .'<details class="act danger"><summary>Kustuta</summary><form method="post">'.$hid('del',$id).'<input type="hidden" name="sure" value="1"><p>Pitseeriad, lepingud ja arved jäävad alles.</p><button type="submit" class="danger">Jah, kustuta</button></form></details></div></section>';
    }
    $F=ppfk_found($all,$X['ids']);$o.='<section class="panel wide k95 fk59"><header><h2>Partnerid</h2></header>';
    $names=static fn(array $P):string=>implode(', ',array_map($name,array_values(array_filter($P,static fn($p)=>in_array($p,$X['ids'],true)))));
    if($all){$o.='<ul class="ls95 av95">';foreach($all as $k=>$x){$T94=ppfk_todo($x,$X);$n=count($T94); // v21.0.94: what is to be done, not a bare number
        $o.='<li><a href="?v=votjad&amp;f='.$k.'"><span class="n95"><b>'.$e($x['n']).'</b><small>'.$e($names($x['pids'])).'</small>'.($T94?'<small class="wa59">Tegemata: '.$e(implode(', ',array_unique(array_column($T94,2)))).'</small>':'').'</span>'.($n?'':'<strong>Korras</strong>').'</a></li>';}$o.='</ul>';}
    else $o.='<p>Kelle pitseeriad need on, kuni millal kehtib leping, mis arved on tehtud ja kes on koolitatud. Kõik ühel lehel.</p>'.($F?'':pp20600_stub('votjad'));
    if($F){$o.='<h3>OS leidis ise</h3><ul class="fd59">';foreach($F as $k=>$x)$o.='<li><span class="n95"><b>'.$e($x['n']).'</b><small>'.$e($names($x['pids'])).'</small></span><form method="post">'.$hid('take').'<input type="hidden" name="k" value="'.$e((string)$k).'"><button type="submit" class="btn95" aria-label="Lisa: '.$e($x['n']).'">Lisa</button></form></li>';$o.='</ul>';}
    $known=$taken;foreach($F as $x)foreach($x['pids'] as $p)$known[$p]=1;$left=[];foreach($X['ids'] as $p)if(!isset($known[$p])&&ppyl_contracts($p))$left[]=$p;
    if($left)$o.=count($left)>4?'<details class="fo78"><summary><span>Partner lisamata <small>'.count($left).' lepingut</small></span></summary><p class="hint30">'.$e($names($left)).'</p></details>':'<p class="hint30">Leping on olemas, aga partner lisamata: '.$e($names($left)).'.</p>'; // v21.0.87
    return $o.'</section><section class="panel wide k95 fk59 ad61" id="lisa59"><details class="act"'.(in_array($m,['nimi','dup','mail'],true)?' open':'').'><summary>+ Lisa partner</summary><form method="post" class="f95">'.$hid('new').$fields([],'').'<div class="w95 act95"><button type="submit" class="primary">Lisa</button></div></form></details></section>'.ppfa_nav(); // v21.0.74: under the list
}
