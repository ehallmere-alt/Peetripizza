<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.73 (262, 263) — Robinsoni OS: fewer pages in front of the eyes (owner 26.12 «страниц много, ничего не найти»).
 *  262 «Kõik lehed»: OS counts how often a page of the menu is opened. After 30 days the ones nobody opened stand on top; one tap hides a page
 *      from the list, the sub-tabs and the tiles of Frantsiis. The address keeps working and «Too tagasi» brings it back.
 *  263 Aruanne → Veel aruandeid: every login keeps the reports it reads, the rest lie in one line «Näita kõiki». A new report is shown until it is taken away.
 * private_data/os-lehed-v206400.json {from:day, d:{page:{day:openings}}}: only numbers, no login, name or IP, 31 days.
 * private_data/os-minu-v206400.json {login:{h:[hidden pages], r:[put away reports]}}.
 */
const PP206400_COUNT='os-lehed-v206400.json';
const PP206400_MINE='os-minu-v206400.json';
const PP206400_DAYS=30;

function pp206400_e(mixed $v): string {return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}

/* ---------------- 262 ---------------- */
/** Pages of the menu that can be counted and hidden: address => [name, the owner only]. The first page of a tab and the sections of Seaded stay. */
function pp206400_pages(): array {
    static $o=null;if($o!==null)return $o;$o=[];
    foreach(pp206000_map() as $g=>[,$S])if($g!=='pitseeriad'){$first=true;
        foreach($S as [,,$P])foreach($P as $p){if(!$first)$o[$p[0]]=[$p[1],!empty($p[2])];$first=false;}}
    return $o;
}
/** The page of the menu this request opens, '' = not one of them. */
function pp206400_key(array $get,string $view): string {
    $P=pp206400_pages();
    foreach(['osa','s'] as $k)if(is_string($get[$k]??null)&&isset($P[$view.'&'.$k.'='.$get[$k]]))return $view.'&'.$k.'='.$get[$k];
    return isset($P[$view])?$view:'';
}
function pp206400_count(string $key,DateTimeImmutable $now): void {
    if($key==='')return;$day=$now->format('Y-m-d');$old=$now->modify('-'.PP206400_DAYS.' days')->format('Y-m-d');
    pp19950_update(PP206400_COUNT,static function(array $j)use($key,$day,$old):array{
        $j['from']=is_string($j['from']??null)?$j['from']:$day;$D=(array)($j['d']??[]);
        $D[$key]=(array)($D[$key]??[]);$D[$key][$day]=(int)($D[$key][$day]??0)+1;
        foreach($D as $k=>$x){$x=array_filter((array)$x,static fn($d)=>(string)$d>=$old,ARRAY_FILTER_USE_KEY);if($x)$D[$k]=$x;else unset($D[$k]);}
        $j['d']=$D;return $j;});
}
/** ['left' => days until there is an answer, 'none' => pages nobody opened in 30 days]. */
function pp206400_unused(DateTimeImmutable $now,bool $mgr): array {
    $j=pp1881m_read(PP206400_COUNT);$from=is_string($j['from']??null)&&preg_match('/^\d{4}-\d\d-\d\d$/D',$j['from'])?$j['from']:$now->format('Y-m-d');
    $left=PP206400_DAYS-(int)(new DateTimeImmutable($from))->diff(new DateTimeImmutable($now->format('Y-m-d')))->format('%r%a');
    if($left>0)return ['left'=>$left,'none'=>[]];
    $old=$now->modify('-'.PP206400_DAYS.' days')->format('Y-m-d');$none=[];
    foreach(pp206400_pages() as $k=>[$n,$own])if(!($mgr&&$own)&&!array_filter((array)($j['d'][$k]??[]),static fn($d)=>(string)$d>=$old,ARRAY_FILTER_USE_KEY))$none[]=$k;
    return ['left'=>0,'none'=>$none];
}

/* ---------------- what this login has put away ---------------- */
function pp206400_mine(string $what): array {
    global $mgr;$s=pp1881m_read(PP206400_MINE)[pp204200_login(is_array($mgr??null)?$mgr:null)][$what]??[];
    return is_array($s)?array_values(array_filter($s,'is_string')):[];
}
function pp206400_hidden(): array {static $h=null;return $h??=array_values(array_intersect(pp206400_mine('h'),array_keys(pp206400_pages())));}
function pp206400_save(string $login,string $what,callable $fn): bool {
    return pp19950_update(PP206400_MINE,static function(array $j)use($login,$what,$fn):array{
        $me=(array)($j[$login]??[]);$me[$what]=array_values(array_unique($fn(array_values(array_filter((array)($me[$what]??[]),'is_string')))));$j[$login]=$me;return $j;});
}
/** POST lehed64 (hide a page or bring it back) and aruanded64 (which reports are read). */
function pp206400_post(array $p,string $login): string {
    if(($p['action']??'')==='lehed64'){
        $k=is_string($p['k']??null)?$p['k']:'';if(!isset(pp206400_pages()[$k]))return 'v=veel';
        $back=!empty($p['tagasi']);
        $ok=pp206400_save($login,'h',static fn(array $h):array=>$back?array_diff($h,[$k]):[...$h,$k]);
        return 'v=veel'.($ok?'':'&ok64=viga').($back?'#peidetud64':'');
    }
    $id=static fn($x):array=>array_values(array_filter(is_array($x)?$x:[],static fn($k)=>is_string($k)&&preg_match('/^[a-z0-9-]{1,60}$/D',$k)===1));
    $all=array_slice($id($p['koik']??[]),0,60);$on=$id($p['on']??[]);
    $ok=pp206400_save($login,'r',static fn(array $r):array=>[...array_diff($r,$all),...array_diff($all,$on)]); // reports that were not on the page keep their place
    return 'v=aruanne&p='.pp205700_ok(is_string($p['p']??null)?$p['p']:'7').($ok?'':'&ok64=viga').'#veel570';
}

/* ---------------- the page «Kõik lehed» ---------------- */
function pp206400_btn(string $k,string $csrf,bool $back): string {
    $n=pp206400_e(pp206400_pages()[$k][0]);
    return '<form method="post"><input type="hidden" name="csrf" value="'.pp206400_e($csrf).'"><input type="hidden" name="action" value="lehed64"><input type="hidden" name="k" value="'.pp206400_e($k).'">'
        .($back?'<input type="hidden" name="tagasi" value="1"><button type="submit" aria-label="Too tagasi: '.$n.'">Too tagasi</button>':'<button type="submit" aria-label="Peida: '.$n.'">Peida</button>').'</form>';
}
/** Above the list: what nobody opens, or when the answer comes. */
function pp206400_top(bool $mgr,DateTimeImmutable $now,string $csrf): string {
    $o=($_GET['ok64']??'')==='viga'?'<div class="msg bad" role="alert">Ei salvestunud. Proovi uuesti.</div>':'';
    $u=pp206400_unused($now,$mgr);
    if($u['left']>0)return $mgr?$o:$o.'<p class="nt64">OS loeb, milliseid lehti avatakse. '.$now->modify('+'.$u['left'].' days')->format('j.n').' näed siin, mida keegi ei ava.</p>';
    $L=array_diff($u['none'],pp206400_hidden());if(!$L)return $o;
    $o.='<section class="panel k60 un64" id="avamata64"><h2>Keegi pole avanud</h2><p>Viimased 30 päeva. Peidetud leht kaob ainult sinu menüüst.</p><ul>';
    foreach($L as $k)$o.='<li><a href="?v='.pp206400_e($k).'">'.pp206400_e(pp206400_pages()[$k][0]).'</a>'.pp206400_btn($k,$csrf,false).'</li>';
    return $o.'</ul></section>';
}
/** v21.0.61: the six pages opened most in the last 30 days; '' until at least three are known. */
function pp206400_often(bool $mgr,array $off): string {
    $P=pp206400_pages();$n=[];$sec=[];foreach(pp206000_map() as [,$S])foreach($S as $k=>[,,$L])foreach($L as $p)$sec[$p[0]]=(string)$k;
    foreach((array)(pp1881m_read(PP206400_COUNT)['d']??[]) as $k=>$d)if(isset($P[$k])&&!($mgr&&$P[$k][1])&&!in_array($k,$off,true)&&($s=array_sum(array_map('intval',(array)$d)))>1)$n[$k]=$s;
    if(count($n)<3)return '';arsort($n);$o='<section class="panel of61"><h2>Avad kõige rohkem</h2><ul>';
    foreach(array_keys(array_slice($n,0,6,true)) as $k)$o.='<li><a href="?v='.pp206400_e($k).'">'.pp207000_ico($k,$sec[$k]??'').'<span>'.pp206400_e($P[$k][0]).'</span></a></li>';
    return $o.'</ul></section>';
}
function pp206400_bottom(bool $mgr,string $csrf): string {
    $H=array_filter(pp206400_hidden(),static fn($k)=>!($mgr&&pp206400_pages()[$k][1]));if(!$H)return '';
    $o='<section class="panel k60 un64" id="peidetud64"><h2>Peidetud</h2><ul>';
    foreach($H as $k)$o.='<li><a href="?v='.pp206400_e($k).'">'.pp206400_e(pp206400_pages()[$k][0]).'</a>'.pp206400_btn($k,$csrf,true).'</li>';
    return $o.'</ul></section>';
}

/* ---------------- 263 ---------------- */
/** Key of a report: its id, or its heading in plain letters. */
function pp206400_report_key(string $id,string $title): string {
    if($id!=='')return strtolower((string)preg_replace('/[^A-Za-z0-9-]/','',$id));
    $t=strtr(mb_strtolower(trim(html_entity_decode(strip_tags($title),ENT_QUOTES,'UTF-8')),'UTF-8'),['õ'=>'o','ä'=>'a','ö'=>'o','ü'=>'u','š'=>'s','ž'=>'z']);
    return substr(trim((string)preg_replace('/[^a-z0-9]+/','-',$t),'-'),0,60);
}
/** $rows: key => [title html, row html] in the order of the page. The ones put away go into one closed line, then the choice itself. */
function pp206400_reports(array $rows,string $csrf,string $pk): string {
    if(!$rows)return '';
    $off=array_intersect(array_keys($rows),pp206400_mine('r'));$o='';
    if($off){$o.='<details class="nk64" id="koik64"><summary><span>Näita kõiki</span><b>veel '.count($off).'</b><i class="chev81" aria-hidden="true"></i></summary><div>';foreach($off as $k)$o.=$rows[$k][1];$o.='</div></details>';}
    $o.='<details class="vr64"><summary>Vali, mida loed</summary><form method="post"><input type="hidden" name="csrf" value="'.pp206400_e($csrf).'"><input type="hidden" name="action" value="aruanded64"><input type="hidden" name="p" value="'.pp206400_e($pk).'"><ul>';
    foreach($rows as $k=>[$t])$o.='<li><input type="hidden" name="koik[]" value="'.$k.'"><label><input type="checkbox" name="on[]" value="'.$k.'"'.(in_array($k,$off,true)?'':' checked').'><span>'.pp206400_e(trim(html_entity_decode(strip_tags($t),ENT_QUOTES,'UTF-8'))).'</span></label></li>';
    return $o.'</ul><p class="hint">Ülejäänud jäävad reale „Näita kõiki”. Valik on ainult sinu oma.</p><button type="submit" class="primary">Salvesta</button></form></details>';
}
