<?php
declare(strict_types=1);
/*
 * Peetri Pizza v19.28 — Robinsoni OS «Frantsiis» (owner 17.12: «всё для франшиз-партнёров: брендбук, обучение работников,
 * предложения от партнёров, договоры на франшизу (до какого числа), партнёры Nõo, Pepsi, Balbino» — «Da» to all six):
 *  1 one tab «Frantsiis» with tiles: Bränd, Retseptid (v19.25) + the four sections below;
 *  2 Koolitus: lessons (text, photo, video link); a Juhataja writes which worker passed a lesson;
 *  3 Lepingud: contract per pizzeria — start, «kehtib kuni», fee, note, PDF; warning 60 days before the end;
 *  4 Partnerid: suppliers (Nõo, Pepsi, Balbino, …) — what, contact, terms, price list PDF;
 *  5 Pakkumised: partners' offers with «kehtib kuni»; a Juhataja sees only valid ones;
 *  6 the Juhataja lands on «Frantsiis» and sees «Sinu ülesanded» first.
 * Only the owner writes sections. A Juhataja reads (contracts only of own pizzerias) and adds/removes lesson passes
 * for own pizzerias. Data: private_data/frantsiis-v19280.json (+ koolitus done list), files in private_data/frantsiis-v19280/.
 * Worker names only (no phone, no e-mail). Nothing is sent to peetripizza.ee, the kitchen is untouched.
 */

const PP19280_SOON=60; // days: «Lõpeb varsti»
const PP19280_MAX=300; // records per section
const PP19280_TAB_ICON='<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 21h18M5 21V9l7-5 7 5v12"/><path d="M9 21v-6h6v6"/></svg>';
/** field: [key, type, label, max length, required] — types: text area url email date pizzeria partner photo pdf */
const PP19280_SECTIONS=[
 'koolitus'=>['t'=>'Koolitus','one'=>'õppetund','new'=>'Uus õppetund','sub'=>'Õppetunnid töötajatele. Juhataja märgib, kes on läbinud.','fields'=>[
   ['title','text','Pealkiri',80,true],['text','area','Sisu',4000,false],['video','url','Video link',300,false],['photo','photo','Foto',0,false]]],
 'lepingud'=>['t'=>'Lepingud','one'=>'leping','new'=>'Uus leping','sub'=>'Frantsiisilepingud: kehtib kuni, tasu ja fail.','fields'=>[
   ['pid','pizzeria','Pitseeria',0,true],['start','date','Algus',0,false],['end','date','Kehtib kuni',0,false],['pay','text','Tasu',80,false],['note','area','Märkus',2000,false],['file','pdf','Leping (PDF)',0,false]]],
 'partnerid'=>['t'=>'Tarnijad','one'=>'tarnija','new'=>'Uus tarnija','sub'=>'Kellelt ostame: kontaktid ja tingimused.','fields'=>[
   ['title','text','Nimi',60,true],['what','text','Mida tarnib',120,false],['kw','text','Müügi märksõnad',200,false],['contact','text','Kontaktisik',60,false],['phone','text','Telefon',40,false],
   ['email','email','E-post',80,false],['web','url','Koduleht',200,false],['photo','photo','Tarnija logo (PNG, JPG või WebP)',0,false],['terms','area','Tingimused',4000,false],['file','pdf','Hinnakiri või leping (PDF)',0,false]]],
 'pakkumised'=>['t'=>'Tarnijate pakkumised','one'=>'pakkumine','new'=>'Uus pakkumine','sub'=>'Tarnijate pakkumised. Pärast kuupäeva kaovad ise.','fields'=>[
   ['title','text','Pealkiri',80,true],['partner','partner','Tarnija',0,false],['until','date','Kehtib kuni',0,true],['text','area','Sisu',2000,false],['photo','photo','Foto',0,false]]],
];
const PP19280_SEED=[['Nõo','Lihatooted'],['Pepsi','Joogid'],['Balbiino','Jäätis']];
const PP19280_ICONS=[
 'brand'=>'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l2.6 5.6 6 .7-4.5 4.1 1.2 6L12 16.4 6.7 19.4l1.2-6L3.4 9.3l6-.7z"/></svg>',
 'retseptid'=>'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h10l3 3v15H6z"/><path d="M9 9h7M9 13h7M9 17h4"/></svg>',
 'koolitus'=>'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 9l10-5 10 5-10 5z"/><path d="M6 11v5c3 2 9 2 12 0v-5"/></svg>',
 'lepingud'=>'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3h7l4 4v14H7z"/><path d="M14 3v4h4M10 13h5M10 17h3"/></svg>',
 'arved'=>'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6"/></svg>', // v20.76
 'partnerid'=>'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12l4-4 4 3 3-3 7 6-4 4-3-2-3 2z"/></svg>',
 'pakkumised'=>'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 12l-8 8-9-9V3h8z"/><circle cx="7.5" cy="7.5" r="1.5"/></svg>',
 'teekond'=>'<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="5" cy="18" r="2"/><circle cx="19" cy="6" r="2"/><path d="M7 18h8a3 3 0 0 0 0-6H9a3 3 0 0 1 0-6h8"/></svg>',
 'kaart'=>'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21c-4-5-6-8-6-11a6 6 0 0 1 12 0c0 3-2 6-6 11z"/><circle cx="12" cy="10" r="2"/></svg>',
 'eksam'=>'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h14v16H5z"/><path d="M8 9l1.5 1.5L12 8M8 15l1.5 1.5L12 14M14.5 9.5H16M14.5 15.5H16"/></svg>',
 'yleandmine'=>'<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="8" cy="8" r="4"/><path d="M11 11l9 9M17 17l2-2M14 14l2-2"/></svg>',
 'votjad'=>'<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="4"/><path d="M2 21c0-4 3-7 7-7s7 3 7 7M16 4.5a4 4 0 0 1 0 7M18 14.5c2.5.8 4 3.3 4 6.5"/></svg>',
 'raamat'=>'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 6c-2-1.5-5-2-8-2v14c3 0 6 .5 8 2 2-1.5 5-2 8-2V4c-3 0-6 .5-8 2zM12 6v14"/></svg>'];

function pp19280_file(): string {return pp1847_dir().'/frantsiis-v19280.json';}
function pp19280_done_file(): string {return pp1847_dir().'/frantsiis-koolitus-v19280.json';}
function pp19280_dir(): string {return pp1847_dir().'/frantsiis-v19280';}
function pp19280_path(string $sec,string $id,string $kind): string {return pp19280_dir().'/'.$sec.'-'.$id.($kind==='pdf'?'.pdf':'.jpg');}
function pp19280_id_ok(string $id): bool {return (bool)preg_match('/^[a-f0-9]{8}$/',$id);}
function pp19280_e($v): string {return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function pp19280_clean(string $s,int $max,bool $lines=false): string {
    if($lines){$s=str_replace(["\r\n","\r"],"\n",$s);$s=preg_replace('/[\x00-\x09\x0B-\x1F\x7F]+/u',' ',$s)??'';$s=preg_replace("/\n{3,}/","\n\n",$s)??'';}
    else{$s=preg_replace('/[\x00-\x1F\x7F]+/u',' ',$s)??'';$s=preg_replace('/\s+/u',' ',$s)??'';}
    return mb_substr(trim($s),0,$max,'UTF-8');
}
function pp19280_date_ok(string $d): bool {return (bool)preg_match('/^(\d{4})-(\d{2})-(\d{2})$/',$d,$m)&&checkdate((int)$m[2],(int)$m[3],(int)$m[1]);}
function pp19280_date(string $d): string {return pp19280_date_ok($d)?(int)substr($d,8,2).'.'.substr($d,5,2).'.'.substr($d,0,4):'';}
function pp19280_today(): string {return (new DateTimeImmutable('now',new DateTimeZone('Europe/Tallinn')))->format('Y-m-d');}
/** Days from today to $d (negative = past), or null. */
function pp19280_days(string $d,string $today): ?int {
    if(!pp19280_date_ok($d))return null;
    return (int)((new DateTimeImmutable($today))->diff(new DateTimeImmutable($d))->format('%r%a'));
}

/** All records of one section, cleaned to its fields, in display order. */
function pp19280_all(string $sec): array {
    if(!isset(PP19280_SECTIONS[$sec]))return [];
    static $j=null;if($j===null||!empty($GLOBALS['pp19280_reload'])){$j=pp1847_json(pp19280_file())??[];$GLOBALS['pp19280_reload']=false;}
    $out=[];
    foreach((array)($j[$sec]??[]) as $id=>$r){
        $id=(string)$id;if(!is_array($r)||!pp19280_id_ok($id))continue;
        $x=['at'=>(int)($r['at']??0)];if(!empty($r['demo']))$x['demo']=1; // v19.29: example record (Näidis)
        foreach(PP19280_SECTIONS[$sec]['fields'] as [$k,$t])$x[$k]=$t==='pizzeria'?(int)($r[$k]??0):(string)($r[$k]??'');
        $out[$id]=$x;
    }
    $by=['koolitus'=>static fn($a,$b)=>$a['at']<=>$b['at'],
        'lepingud'=>static fn($a,$b)=>[$a['end']===''?'9999':$a['end'],$a['pid']]<=>[$b['end']===''?'9999':$b['end'],$b['pid']],
        'partnerid'=>static fn($a,$b)=>strcasecmp($a['title'],$b['title']),
        'pakkumised'=>static fn($a,$b)=>[$a['until'],$a['title']]<=>[$b['until'],$b['title']]][$sec];
    uasort($out,$by);
    return $out;
}
function pp19280_write(callable $fn): bool {
    $f=pp19280_file();$d=dirname($f);if(!is_dir($d)&&!@mkdir($d,0700,true))return false;
    require_once __DIR__.'/kirjuta-v214200.php';if(!pp214700_aside($f))return false; // v21.0.53: a damaged file is put aside, not written over
    $h=@fopen($f,'c+');if(!$h)return false;$ok=false;
    if(flock($h,LOCK_EX)){
        $raw=(string)stream_get_contents($h);$j=json_decode($raw,true);$j=is_array($j)?$j:[];
        $j=$fn($j);
        if(is_array($j))$ok=pp_rewrite($h,json_encode($j,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT),$raw);
        flock($h,LOCK_UN);
    }
    fclose($h);@chmod($f,0600);$GLOBALS['pp19280_reload']=true;
    return $ok;
}

/** What a visitor may see: contracts only of own pizzerias; for a Juhataja only offers still valid. */
function pp19280_visible(string $sec,array $list,bool $boss,array $ids,string $today): array {
    if($sec==='lepingud')return array_filter($list,static fn($r)=>in_array($r['pid'],array_map('intval',$ids),true));
    if($sec==='pakkumised'&&!$boss)return array_filter($list,static fn($r)=>$r['until']>=$today);
    return $list;
}

/**
 * Save the form of one record (owner). $id '' = new. $pids = pizzerias that may be chosen.
 * @return array{0:string,1:string} [id, error code or '']
 */
function pp19280_save(string $sec,string $id,array $p,array $files,array $pids): array {
    if(!isset(PP19280_SECTIONS[$sec]))return ['','frbad'];
    $all=pp19280_all($sec);
    if($id!==''&&(!pp19280_id_ok($id)||!isset($all[$id])))return ['','frbad'];
    if($id===''&&count($all)>=PP19280_MAX)return ['','frbad'];
    $old=$id!==''?$all[$id]:[];$new=$id==='';if($new)$id=bin2hex(random_bytes(4));
    $partners=pp19280_all('partnerid');
    $r=['at'=>time()];$err='';$fileOps=[];
    foreach(PP19280_SECTIONS[$sec]['fields'] as [$k,$t,$label,$max,$req]){
        $v=$p[$k]??'';$v=is_string($v)?$v:'';
        switch($t){
            case 'text':$v=pp19280_clean($v,$max);break;
            case 'area':$v=pp19280_clean($v,$max,true);break;
            case 'url':$v=pp19280_clean($v,$max);if($v!==''&&!preg_match('~^https?://[^\s<>"]+$~i',$v)){if(preg_match('~^[a-z0-9.-]+\.[a-z]{2,}(/\S*)?$~i',$v))$v='https://'.$v;else{$v=(string)($old[$k]??'');$err=$err?:'frval';}}break; // v21.0.53: said, and the old one stays
            case 'email':$v=pp19280_clean($v,$max);if($v!==''&&!filter_var($v,FILTER_VALIDATE_EMAIL)){$v=(string)($old[$k]??'');$err=$err?:'frval';}break;
            case 'date':$v=trim($v);if(!pp19280_date_ok($v))$v='';break;
            case 'pizzeria':$v=(int)$v;if(!in_array($v,array_map('intval',$pids),true))$v=0;break;
            case 'partner':$v=trim($v);if(!isset($partners[$v]))$v='';break;
            case 'photo':case 'pdf':
                $v=(string)($old[$k]??'');
                if(!empty($p[$k.'_del'])){$fileOps[]=['del',$t];$v='';}
                $f=$files[$k]??null;
                if(is_array($f)&&(int)($f['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE){
                    $h=pp19280_store($sec,$id,$t,$f);
                    if($h===''||$h==='big')$err=$h===''?'frfile':'frbig';else $v=$h;
                }
                break;
        }
        if($req&&($v===''||$v===0)){if($new)return ['','frreq'];$v=$old[$k]??$v;$err=$err?:'frreq';}
        $r[$k]=$v;
    }
    if($sec==='lepingud'&&$r['start']!==''&&$r['end']!==''&&$r['end']<$r['start']){if($new)return ['','frorder'];$r['start']=$old['start'];$r['end']=$old['end'];$err='frorder';} // v21.0.53
    foreach($fileOps as [$op,$t])if($op==='del'&&($r[$t==='pdf'?'file':'photo']??'')==='')@unlink(pp19280_path($sec,$id,$t));
    $ok=pp19280_write(static function(array $j)use($sec,$id,$r){$j[$sec]=is_array($j[$sec]??null)?$j[$sec]:[];$j[$sec][$id]=$r;return $j;});
    return $ok?[$id,$err]:['','frbad'];
}

/** Keep an uploaded file. Photo: re-encoded JPEG ≤1400 px. PDF: must start with %PDF-. Returns a short hash, '' (bad) or 'big'. */
function pp19280_store(string $sec,string $id,string $kind,array $file): string {
    $e=(int)($file['error']??1);
    if($e===UPLOAD_ERR_INI_SIZE||$e===UPLOAD_ERR_FORM_SIZE)return 'big';
    if($e!==UPLOAD_ERR_OK)return '';
    $tmp=(string)($file['tmp_name']??'');if($tmp===''||!is_uploaded_file($tmp))return '';
    $size=(int)@filesize($tmp);if($size<=0)return '';if($size>20*1024*1024)return 'big';
    $d=pp19280_dir();if(!is_dir($d)&&!@mkdir($d,0700,true))return '';
    $out=pp19280_path($sec,$id,$kind);
    if($kind==='pdf'){
        $head=(string)@file_get_contents($tmp,false,null,0,5);if($head!=='%PDF-')return '';
        if(!@move_uploaded_file($tmp,$out.'.tmp')||!@rename($out.'.tmp',$out))return '';
    }else{
        if(!function_exists('imagecreatefromstring'))return '';
        $info=@getimagesize($tmp);if(!$info||!in_array((int)$info[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP],true))return '';
        if((int)$info[0]*(int)$info[1]>40000000)return '';
        $src=@imagecreatefromstring((string)file_get_contents($tmp));if(!$src)return '';
        $w=imagesx($src);$h=imagesy($src);$k=min(1,1400/max($w,$h));$nw=max(1,(int)round($w*$k));$nh=max(1,(int)round($h*$k));
        $dst=imagecreatetruecolor($nw,$nh);imagefill($dst,0,0,imagecolorallocate($dst,255,255,255));
        imagecopyresampled($dst,$src,0,0,0,0,$nw,$nh,$w,$h);$ok=imagejpeg($dst,$out.'.tmp',82);imagedestroy($src);imagedestroy($dst);
        if(!$ok||!@rename($out.'.tmp',$out))return '';
    }
    @chmod($out,0600);
    return substr((string)hash_file('sha256',$out),0,10);
}

function pp19280_delete(string $sec,string $id): bool {
    if(!isset(PP19280_SECTIONS[$sec])||!pp19280_id_ok($id)||!isset(pp19280_all($sec)[$id]))return false;
    $ok=pp19280_write(static function(array $j)use($sec,$id){unset($j[$sec][$id]);return $j;});
    if($ok){@unlink(pp19280_path($sec,$id,'pdf'));@unlink(pp19280_path($sec,$id,'photo'));} // v21.0.53: the files go after the record
    if($ok&&$sec==='koolitus')pp19280_done_write(static function(array $d)use($id){unset($d[$id]);return $d;});
    if($ok&&$sec==='partnerid'){ // offers of a removed partner stay, without the partner
        pp19280_write(static function(array $j)use($id){foreach((array)($j['pakkumised']??[]) as $k=>$r)if(is_array($r)&&($r['partner']??'')===$id)$j['pakkumised'][$k]['partner']='';return $j;});}
    return $ok;
}

/** One-tap start for Partnerid: Nõo, Pepsi, Balbiino (only names and what they supply). */
function pp19280_seed(): void {
    if(pp19280_all('partnerid'))return;
    pp19280_write(static function(array $j){$j['partnerid']=is_array($j['partnerid']??null)?$j['partnerid']:[];
        foreach(PP19280_SEED as $i=>[$n,$w])$j['partnerid'][bin2hex(random_bytes(4))]=['title'=>$n,'what'=>$w,'contact'=>'','phone'=>'','email'=>'','web'=>'','terms'=>'','file'=>'','at'=>time()+$i];
        return $j;});
}

/** Send a stored file. The caller has checked the login and the scope. */
function pp19280_send(string $sec,string $id,string $kind): void {
    $f=pp19280_path($sec,$id,$kind);
    if(!isset(PP19280_SECTIONS[$sec])||!pp19280_id_ok($id)||!is_file($f)){http_response_code(404);exit;}
    header('Content-Type: '.($kind==='pdf'?'application/pdf':'image/jpeg'));
    if($kind==='pdf')header('Content-Disposition: inline; filename="'.$sec.'-'.$id.'.pdf"');
    header('Cache-Control: private, max-age=3600');header('X-Content-Type-Options: nosniff');header('Content-Length: '.(string)filesize($f));
    while(ob_get_level()>0)ob_end_clean();readfile($f);exit;
}

/* ---------- Koolitus: who passed a lesson (per pizzeria, names only) ---------- */
/** @return array<string,array<int,array{p:int,n:string,at:int}>> lesson id => list */
function pp19280_done(): array {
    $j=pp1847_json(pp19280_done_file())??[];$out=[];
    foreach($j as $lid=>$rows){if(!pp19280_id_ok((string)$lid)||!is_array($rows))continue;
        foreach($rows as $r)if(is_array($r))$out[(string)$lid][]=['p'=>(int)($r['p']??0),'n'=>(string)($r['n']??''),'at'=>(int)($r['at']??0)];}
    return $out;
}
function pp19280_done_write(callable $fn): bool {
    $f=pp19280_done_file();$d=dirname($f);if(!is_dir($d)&&!@mkdir($d,0700,true))return false;
    require_once __DIR__.'/kirjuta-v214200.php';if(!pp214700_aside($f))return false; // v21.0.53
    $h=@fopen($f,'c+');if(!$h)return false;$ok=false;
    if(flock($h,LOCK_EX)){$raw=(string)stream_get_contents($h);$j=json_decode($raw,true);$j=is_array($j)?$j:[];$j=$fn($j);
        $ok=pp_rewrite($h,json_encode($j,JSON_UNESCAPED_UNICODE),$raw);flock($h,LOCK_UN);}
    fclose($h);@chmod($f,0600);return $ok;
}
/** Add a worker who passed lesson $lid at pizzeria $pid ($pids = pizzerias this visitor may write for). */
function pp19280_done_add(string $lid,int $pid,string $name,array $pids): bool {
    $name=pp19280_clean($name,40);
    if($name===''||!in_array($pid,array_map('intval',$pids),true)||!isset(pp19280_all('koolitus')[$lid]))return false;
    return pp19280_done_write(static function(array $j)use($lid,$pid,$name){
        $rows=is_array($j[$lid]??null)?$j[$lid]:[];
        foreach($rows as $r)if((int)($r['p']??0)===$pid&&mb_strtolower((string)($r['n']??''),'UTF-8')===mb_strtolower($name,'UTF-8'))return $j;
        if(count($rows)>=500)return $j;
        $rows[]=['p'=>$pid,'n'=>$name,'at'=>time()];$j[$lid]=$rows;return $j;});
}
/** v21.0.53: the row is found by pizzeria, name and time. The place in the list moves when somebody else adds or removes one, and another person was deleted. */
function pp19280_done_del(string $lid,int $pid,string $name,int $at,array $pids): bool {
    if(!pp19280_id_ok($lid)||!in_array($pid,array_map('intval',$pids),true))return false;$hit=false;
    $ok=pp19280_done_write(static function(array $j)use($lid,$pid,$name,$at,&$hit){
        foreach((array)($j[$lid]??[]) as $i=>$r)if(is_array($r)&&(int)($r['p']??0)===$pid&&(string)($r['n']??'')===$name&&(int)($r['at']??0)===$at){array_splice($j[$lid],(int)$i,1);$hit=true;break;}
        return $j;});
    return $ok&&$hit;
}

/* ---------- confirmations (v19.25 file) ---------- */
/** How many of $ids have a confirmation of the current version of $doc. */
function pp19280_confirmed(string $doc,array $ids): int {
    $v=pp19250_version($doc);$rows=pp19250_rows($doc);$mgrs=pp1894_managers();$n=0;
    foreach($ids as $id){$id=(int)$id;
        foreach($mgrs as $k=>$m){if(!in_array($id,$m['ids'],true))continue;if(($rows[$k]['v']??'')===$v){$n++;break;}}}
    return $n;
}
function pp19280_mine_ok(string $doc,array $mgr): bool {return (pp19250_rows($doc)[(string)($mgr['key']??'')]['v']??'')===pp19250_version($doc);}

/* ---------- views ---------- */
/** $c: boss, mgr, ids, nameOf, chip, csrf, today, rc (visible recipes) */
function pp19280_tasks(array $c): array {
    $m=$c['mgr'];$t=[];
    if(!pp19280_mine_ok('brand',$m))$t[]=['?v=brand#kinnitus','Kinnita brand book'];
    if(pp215500_real((array)$c['rc'])&&!pp19280_mine_ok('retseptid',$m))$t[]=['?v=retseptid#kinnitus','Kinnita retseptid'];
    $done=pp19280_done();$open=0;
    foreach(pp19280_all('koolitus') as $lid=>$l){if(!empty($l['demo']))continue; /* v19.43 (4): examples are no task */ $has=false;foreach($done[$lid]??[] as $r)if(in_array($r['p'],array_map('intval',$c['ids']),true)){$has=true;break;}if(!$has)$open++;}
    if($open)$t[]=['?v=fr&s=koolitus',$open.' '.($open===1?'õppetund':'õppetundi').' ilma läbinuteta'];
    foreach(pp19280_visible('lepingud',pp19280_all('lepingud'),false,$c['ids'],$c['today']) as $r){if(!empty($r['demo']))continue;
        $d=pp19280_days($r['end'],$c['today']);if($d===null||$d>PP19280_SOON)continue;
        $t[]=['?v=fr&s=lepingud',($c['nameOf'])($r['pid']).': leping '.($d<0?'on lõppenud':($d===0?'lõpeb täna':'lõpeb '.$d.' päeva pärast'))];}
    $of=count(array_filter(pp19280_visible('pakkumised',pp19280_all('pakkumised'),false,$c['ids'],$c['today']),static fn($r)=>empty($r['demo'])));
    if($of)$t[]=['?v=fr&s=pakkumised',$of.' '.($of===1?'kehtiv pakkumine':'kehtivat pakkumist')];
    return $t;
}

/** v21.0.53: «1 leping», «2 lepingut». */
function pp215300_n(int $n,string $one,string $many): string {return $n===0?'Pole veel lisatud':$n.' '.($n===1?$one:$many);}
function pp19280_hub(array $c): string {
    $e='pp19280_e';$boss=$c['boss'];$ids=$c['ids'];$n=count($ids);$today=$c['today'];
    // v19.59 owner 19.12 «франшизы текст огромный»: logo + one line, no eyebrow, no two paragraphs, no three pills
    $o='<section class="fr280"><h2 class="sr">Frantsiis</h2>'; // v21.0.61: the strip said nothing
    if($boss&&function_exists('pp19480_hub_box'))$o.=pp19480_hub_box(); // v19.48: Esitlus partnerile
    if(!$boss&&$c['mgr']){
        $t=pp19280_tasks($c);
        $o.='<div class="fr280-tasks'.($t?'':' ok').'"><b>'.($t?'Sinu ülesanded':'Kõik tehtud').'</b>';
        if($t){$o.='<ul>';foreach($t as [$href,$txt])$o.='<li><a href="'.$e($href).'">'.$e($txt).'<i class="ar52" aria-hidden="true"></i></a></li>';$o.='</ul>';}
        $o.='</div>';
    }
    $rcN=count($c['rc']);$kl=pp19280_all('koolitus');$lp=pp19280_visible('lepingud',pp19280_all('lepingud'),$boss,$ids,$today);
    $pa=pp19280_all('partnerid');$of=pp19280_visible('pakkumised',pp19280_all('pakkumised'),false,$ids,$today);
    $kl=pp215500_real($kl);$lp=pp215500_real($lp);$pa=pp215500_real($pa);$of=pp215500_real($of); // v21.0.74: examples are not counted here either
    $soon=0;$over53=0;$next='';foreach($lp as $r){$d=pp19280_days($r['end'],$today);if($d!==null&&$d<0)$over53++;elseif($d!==null&&$d<=PP19280_SOON)$soon++;if($next===''&&$r['end']!==''&&($d??-1)>=0)$next=$r['end'];}
    [$tk43,$tl43]=$boss?ppfr_path_count($c['pts']??[]):[0,0]; // v20.47 (146)(150): who comes next, where we are
    $tiles=[
     ...($boss?[['votjad','?v=votjad','Partnerid',($n59=count(ppfk_all()))?$n59.' lisatud':'Pitseeriad, leping ja arved koos',false]]:[]), // v20.59 (253)
     ...($boss?[['teekond','?v=teekond','Partneri teekond',$tk43?$tk43.' teel'.($tl43?' · '.$tl43.' möödas':''):'Lisa esimene avaldus',$tl43>0],['kaart','?v=kaart','Kaart','Kus oleme ja kus mitte',false]]:[]),
     ['brand','?v=brand','Bränd',$boss?pp19280_confirmed('brand',$ids).' / '.$n.' kinnitanud':(pp19280_mine_ok('brand',$c['mgr'])?'Kinnitatud':'Kinnita'),false],
     ['retseptid','?v=retseptid','Retseptid',pp215300_n($rcN,'retsept','retsepti').($rcN&&$boss?' · '.pp19280_confirmed('retseptid',$ids).' / '.$n.' kinnitanud':''),false],
     ['koolitus','?v=fr&s=koolitus','Koolitus',pp215300_n(count($kl),'õppetund','õppetundi'),false],
     ['eksam','?v=eksam','Eksam',($x43=ppfr_exam_get())['ok']?(($n43=count(array_filter($x43['r'],static fn($r)=>$r['ok']&&in_array($r['p'],$ids,true))))?$n43.' tehtud':'Keegi pole veel teinud'):($boss?'Kinnita küsimused':'Pole veel avatud'),$boss&&!$x43['ok']], // v20.47 (147)
     ['raamat','?v=raamat','Standardite raamat','Kõik ühes PDF-is',false], // v20.47 (148)
     ['lepingud','?v=fr&s=lepingud','Lepingud',$boss?pp215300_n(count($lp),'leping','lepingut').($soon?' · '.$soon.' lõpeb varsti':'').($over53?' · '.$over53.' on lõppenud':''):($next!==''?'Kehtib kuni '.pp19280_date($next):(count($lp)?pp215300_n(count($lp),'leping','lepingut'):'Lepingut pole')),$soon+$over53>0],
     ...($boss&&defined('PP19965_FILE')?[['arved','?v=arved','Arved','Frantsiisitasu PDF-ina',false]]:[]), // v19.96 (5)
     ...($boss?[['yleandmine','?v=yleandmine','Üleandmine',($n54=ppyl_count())?$n54.' pooleli':'Kui omanik vahetub',false]]:[]), // v20.54 (221)
     ['partnerid','?v=fr&s=partnerid','Tarnijad',pp215300_n(count($pa),'tarnija','tarnijat'),false],
     ['pakkumised','?v=fr&s=pakkumised','Tarnijate pakkumised',pp215300_n(count($of),'kehtiv','kehtivat'),false],
    ];
    $o.=pp206000_tiles($tiles,static fn(array $t):string=>'<li><a href="'.$e($t[1]).'" class="t-'.$t[0].'"><i aria-hidden="true">'.(PP19280_ICONS[$t[0]]??(defined('PP19450_ICON')?PP19450_ICON:'')).'</i><b>'.$e($t[2]).'</b><small'.($t[4]?' class="warn"':'').'>'.$e($t[3]).'</small></a></li>').pp211500_later(); // v20.60, v21.0.15
    if($boss)$o.=pp19280_demo_box($c['csrf']); // v19.29
    return $o.'</section>';
}

function pp19280_crumb(string $sec='',string $of=''): string { // $of v21.0.67: the list itself, no second link
    if($sec!=='')return '<p class="rc251-back fr280-crumb">'.pp19980_back('?v=fr&s='.$sec,PP19280_SECTIONS[$sec]['t']).'</p>'; // v21.0.82: one step back is the list, not two
    return '<p class="rc251-back fr280-crumb">'.(in_array($of,['partnerid','pakkumised'],true)?pp19980_back('?v=tainas','Tainas ja ost'):pp19980_back('?v=frantsiis','Frantsiis')).'</p>';
}

function pp19280_list(string $sec,array $c): string {
    $e='pp19280_e';$S=PP19280_SECTIONS[$sec];$boss=$c['boss'];$today=$c['today'];
    $list=pp19280_visible($sec,pp19280_all($sec),$boss,$c['ids'],$today);
    $o=pp19280_crumb('',$sec).'<section class="fr280"><header class="rc251-head hd15"><div><span class="eyebrow">'.(in_array($sec,['partnerid','pakkumised'],true)?'Tainas ja ost':'Frantsiis').'</span><h2>'.$e($S['t']).'</h2><p>'.$e($S['sub']).'</p></div>'
        .($boss?'<a class="fr280-new" href="?v=fr&amp;s='.$sec.'&amp;id=uus">+ '.$e($S['new']).'</a>':'').'</header>';
    if($sec==='partnerid'&&$boss&&!$list)
        $o.='<form method="post" class="rc251-add fr280-seed"><input type="hidden" name="csrf" value="'.$e($c['csrf']).'"><input type="hidden" name="action" value="fr-seed">'
            .pp209400_three().'<span><b>Siin on veel tühi.</b> Alusta kolmest: Nõo, Pepsi, Balbiino. Kontaktid lisad pärast.</span><button type="submit" class="primary">Lisa need kolm</button></form>';
    if(!$list)return $o.($sec==='partnerid'&&$boss?'':'<div class="rc251-empty"><b>Siin on veel tühi.</b><span>'.($boss?'Vajuta „'.$e($S['new']).'”.':'Omanik pole siia veel midagi lisanud.').'</span></div>').pp20600_stub($sec).'</section>';
    $done=$sec==='koolitus'?pp19280_done():[];$partners=pp19280_all('partnerid');
    $none=$sec==='koolitus'&&pp20400_nobody($list,$done,$c['ids']); // v20.4 (6): said once, not on every line
    if($none)$o.='<p class="no204">Ühtegi õppetundi pole veel läbitud.</p>';
    if($sec==='lepingud')$o.=pp201500_contracts($list,$c); // v20.15 (4)
    $o.='<ul class="fr280-list">';$ex87=array_filter($list,static fn($r)=>!empty($r['demo']));$ex87=count($ex87)<count($list)?$ex87:[];$list=array_diff_key($list,$ex87)+$ex87;$n87=count($list)-count($ex87); // v21.0.87: the examples after the own ones, folded
    // v21.0.94: many contracts = what ends soon first, then by year; one fee for all is said once
    $real94=array_diff_key($list,$ex87);$yr94=$sec==='lepingud'&&count($real94)>5;$pay94='';$cnt94=[];$last94='';
    $key94=static function(array $r)use($today):string{$d=pp19280_days($r['end'],$today);return $d===null||$d<=PP19280_SOON?'!':substr((string)$r['end'],0,4);};
    if($yr94){foreach($real94 as $r)$cnt94[$key94($r)]=($cnt94[$key94($r)]??0)+1;$pays=array_unique(array_column($real94,'pay'));if(count($pays)===1&&(string)reset($pays)!=='')$pay94=(string)reset($pays);
        $o=substr($o,0,-strlen('<ul class="fr280-list">')).'<p class="no204">'.($pay94!==''?'Tasu on kõigil '.$e($pay94).'. ':'').'Kuupäev on lepingu lõpp.</p><ul class="fr280-list">';}
    foreach($list as $id=>$r){if($yr94&&isset($real94[$id])&&($k94=$key94($r))!==$last94){$last94=$k94;$o.='<li class="yr94"><h3>'.($k94==='!'?'Vajab pilku':'Lõpeb '.$k94).' <span>'.$cnt94[$k94].'</span></h3></li>';}
        if($ex87&&$n87--===0)$o.='</ul><details class="fo78 nd87"><summary>Näidised <small>'.count($ex87).'</small></summary><ul class="fr280-list">';
        $title=$sec==='lepingud'?($c['nameOf'])($r['pid']):$r['title'];$sub='';$cls='';
        if($sec==='koolitus'){$k=0;foreach($done[$id]??[] as $x)if(in_array($x['p'],array_map('intval',$c['ids']),true))$k++;$sub=$k?$k.' läbinud':'Keegi pole veel läbinud';if(!$k)$cls='warn';if($none){$sub='';$cls='';}}
        if($sec==='lepingud'){$d=pp19280_days($r['end'],$today);
            $sub=$r['end']===''?'Kuupäev puudub':($d<0?'Lõppenud '.pp19280_date($r['end']):($yr94?'':'Kehtib kuni ').pp19280_date($r['end']).($d<=PP19280_SOON?' · '.($d===0?'lõpeb täna':'veel '.pp215300_n($d,'päev','päeva')):''));
            if($r['pay']!==''&&$r['pay']!==$pay94)$sub.=' · '.$r['pay']; // v20.15 (4)
            if($d!==null&&$d<=PP19280_SOON)$cls=$d<0?'bad':'warn';}
        if($sec==='partnerid')$sub=$r['what'];
        if($sec==='pakkumised'){$pn=$partners[$r['partner']]['title']??'';$d=pp19280_days($r['until'],$today);$desc=trim((string)($r['text']??''));$desc=preg_replace('/\\s+/u',' ',$desc)??$desc;if(mb_strlen($desc,'UTF-8')>105)$desc=(preg_replace('/[\s,.;:(–-]+\S*$/u','',mb_substr($desc,0,105,'UTF-8'))??'').'…'; // v21.0.53: cut at a word, and seen
            $sub=trim(($pn!==''?$pn.' · ':'').($d!==null&&$d<0?'Aegunud '.pp19280_date($r['until']):'Kehtib kuni '.pp19280_date($r['until']).($d!==null&&$d<=7?' · '.($d===0?'viimane päev':'veel '.pp215300_n($d,'päev','päeva')):'')).($desc!==''?' · '.$desc:''));if($d!==null&&$d<0)$cls='old';elseif($d!==null&&$d<=7)$cls='warn';}
        if($sec==='partnerid'){$mark=mb_strtoupper(mb_substr($title,0,2,'UTF-8'),'UTF-8');$chip=($r['photo']??'')!==''?'<img class="fr280-brand-img" src="?v=fr-file&amp;s=partnerid&amp;id='.$e($id).'&amp;k=photo&amp;h='.$e($r['photo']).'" alt="">':(function_exists('pp201000_logo')&&str_contains($l10=pp201000_logo((string)$id,['title'=>$title]),'full10')?$l10:'<i class="fr280-brand-mark" aria-hidden="true">'.$e($mark).'</i>');} // v20.10: real logo
        elseif($sec==='pakkumised'){$chip=($r['photo']??'')!==''?'<img class="fr280-offer-img" src="?v=fr-file&amp;s=pakkumised&amp;id='.$e($id).'&amp;k=photo&amp;h='.$e($r['photo']).'" alt="">':'<i aria-hidden="true">'.PP19280_ICONS[$sec].'</i>';}
        else $chip=$sec==='lepingud'?($c['chip'])($r['pid']):'<i aria-hidden="true">'.PP19280_ICONS[$sec].'</i>';
        $o.='<li class="'.$cls.'"><a href="?v=fr&amp;s='.$sec.'&amp;id='.$e($id).'">'.$chip.'<span><b>'.$e($title).(!empty($r['demo'])?' <em class="demo290">Näidis</em>':'').'</b>'.($sub!==''?'<small>'.$e($sub).'</small>':'').'</span><em aria-hidden="true"><i class="ar52"></i></em></a></li>';
    }
    return $o.'</ul>'.($ex87?'</details>':'').($sec==='koolitus'?pp201500_training($list,$done,$c):'').'</section>'; // v20.15 (5)
}

function pp19280_text(string $s): string {
    $o='';foreach(preg_split("/\n{2,}/",$s)?:[] as $p)if(trim($p)!=='')$o.='<p>'.nl2br(pp19280_e(trim($p)),false).'</p>';return $o;
}

function pp19280_card(string $sec,string $id,array $r,array $c): string {
    $e='pp19280_e';$S=PP19280_SECTIONS[$sec];$boss=$c['boss'];$today=$c['today'];
    $title=$sec==='lepingud'?($c['nameOf'])($r['pid']):$r['title'];
    $o=pp19280_crumb($sec).'<article class="rc251-card fr280-card"><header><div class="t">'.($sec==='lepingud'?($c['chip'])($r['pid']):'').'<h2>'.$e($title).'</h2>'.(!empty($r['demo'])?'<em class="demo290">Näidis</em>':'').'</div>'
        .($boss?'<span class="rc251-acts"><a class="rc251-btn" href="?v=fr&amp;s='.$sec.'&amp;id='.$e($id).'&amp;muuda=1">Muuda</a>'.(in_array($sec,['koolitus','pakkumised'],true)&&function_exists('pp19360_btn')?pp19360_btn('fr-photo',['s'=>$sec,'id'=>$id]):'').'</span>':'').'</header>'; // v19.36 Pildista
    if(($r['photo']??'')!=='')$o.='<figure class="ph fr280-ph"><img src="?v=fr-file&amp;s='.$sec.'&amp;id='.$e($id).'&amp;k=photo&amp;h='.$e($r['photo']).'" alt="">'.($boss&&function_exists('pp19360_hint')?pp19360_hint($r):'').'</figure>';
    $dl='';
    foreach($S['fields'] as [$k,$t,$label]){
        if(in_array($k,['title','pid','photo'],true)||in_array($t,['area','pdf'],true))continue;$v=$r[$k]??'';if($v===''||$v===0)continue;
        if($t==='date'){$d=pp19280_days($v,$today);$vv=$e(pp19280_date($v));
            if(in_array($k,['end','until'],true)&&$d!==null)$vv.=' <small class="'.($d<0?'bad':($d<=PP19280_SOON?'warn':'')).'">'.($d<0?'lõppenud':($d===0?'täna':'veel '.pp215300_n($d,'päev','päeva'))).'</small>';}
        elseif($t==='url')$vv='<a href="'.$e($v).'" target="_blank" rel="noopener noreferrer">'.$e($k==='video'?'Vaata videot':preg_replace('~^https?://~','',$v)).' ↗</a>';
        elseif($t==='email')$vv='<a href="mailto:'.$e($v).'">'.$e($v).'</a>';
        elseif($k==='phone')$vv='<a href="tel:'.$e(preg_replace('/[^\d+]/','',$v)).'">'.$e($v).'</a>';
        elseif($t==='partner'){$p=pp19280_all('partnerid')[$v]??null;if(!$p)continue;$vv='<a href="?v=fr&amp;s=partnerid&amp;id='.$e($v).'">'.$e($p['title']).'</a>';}
        else $vv=$e($v);
        $dl.='<div><dt>'.$e($label).'</dt><dd>'.$vv.'</dd></div>';
    }
    if($dl!=='')$o.='<dl class="fr280-dl">'.$dl.'</dl>';
    if($sec==='lepingud'&&$boss&&(int)$r['pid']>0)$o.='<p><a class="rc251-btn" href="?v=kuu&amp;id='.(int)$r['pid'].'">Pitseeria kuuaruanne<i class="ar52" aria-hidden="true"></i></a></p>'; // v19.32
    foreach($S['fields'] as [$k,$t,$label])if($t==='area'&&($r[$k]??'')!=='')$o.='<div class="fr280-text">'.($k!=='text'?'<h3>'.$e($label).'</h3>':'').pp19280_text($r[$k]).'</div>';
    foreach($S['fields'] as [$k,$t,$label])if($t==='pdf'&&($r[$k]??'')!=='')$o.='<p><a class="rc251-btn" href="?v=fr-file&amp;s='.$sec.'&amp;id='.$e($id).'&amp;k=pdf&amp;h='.$e($r[$k]).'" target="_blank" rel="noopener">'.$e($label).' ↗</a></p>';
    if($sec==='partnerid'){$of=pp19280_visible('pakkumised',pp19280_all('pakkumised'),false,$c['ids'],$today);$of=array_filter($of,static fn($x)=>$x['partner']===$id);
        if($of){$o.='<h3>Kehtivad pakkumised</h3><ul class="fr280-mini">';foreach($of as $oid=>$x)$o.='<li><a href="?v=fr&amp;s=pakkumised&amp;id='.$e($oid).'">'.$e($x['title']).'</a> <small>kuni '.$e(pp19280_date($x['until'])).'</small></li>';$o.='</ul>';}}
    if($sec==='partnerid'&&preg_match('/kulukaubandus/iu',$title))$o.='<p><a class="rc251-btn" href="?v=karbid">Karbid</a></p>'; // v21.0.4
    $o.='</article>';
    if($sec==='koolitus')$o.=pp19280_done_box($id,$c);
    return $o;
}

/** Koolitus: who passed, per pizzeria; a form to add a name (Juhataja for own pizzerias, owner for all). */
function pp19280_done_box(string $lid,array $c): string {
    $e='pp19280_e';$rows=pp19280_done()[$lid]??[];$ids=array_map('intval',$c['ids']);
    $o='<section class="rc251-card fr280-done" id="labinud"><h3>Läbinud</h3>';
    $by=[];foreach($rows as $i=>$r)if(in_array($r['p'],$ids,true))$by[$r['p']][]=$r+['i'=>$i];
    if(!$by)$o.='<p class="fr280-muted">Keegi pole veel märgitud.</p>';
    foreach($ids as $pid){if(empty($by[$pid]))continue;
        $o.='<div class="p"><div class="pn">'.($c['chip'])($pid).'<b>'.$e(($c['nameOf'])($pid)).'</b><span>'.count($by[$pid]).'</span></div><ul>';
        foreach($by[$pid] as $r)$o.='<li><span>'.$e($r['n']).'</span><small>'.$e((new DateTimeImmutable('@'.$r['at']))->setTimezone(new DateTimeZone('Europe/Tallinn'))->format('j.m.Y')).'</small>'
            .'<form method="post"><input type="hidden" name="csrf" value="'.$e($c['csrf']).'"><input type="hidden" name="action" value="kl-del"><input type="hidden" name="l" value="'.$e($lid).'"><input type="hidden" name="p" value="'.$pid.'"><input type="hidden" name="at" value="'.(int)$r['at'].'"><input type="hidden" name="n" value="'.$e($r['n']).'">'
            .'<button type="submit" class="x" aria-label="Eemalda '.$e($r['n']).'">×</button></form></li>';
        $o.='</ul></div>';}
    if($ids){
        $o.='<form method="post" class="fr280-add"><input type="hidden" name="csrf" value="'.$e($c['csrf']).'"><input type="hidden" name="action" value="kl-add"><input type="hidden" name="l" value="'.$e($lid).'">';
        if(count($ids)>1){$o.='<select name="p" aria-label="Pitseeria">';foreach($ids as $pid)$o.='<option value="'.$pid.'">'.$e(($c['nameOf'])($pid)).'</option>';$o.='</select>';}
        else $o.='<input type="hidden" name="p" value="'.$ids[0].'">';
        $o.='<input name="n" maxlength="40" required placeholder="Töötaja nimi" aria-label="Töötaja nimi" autocomplete="off"><button type="submit" class="primary">Läbis</button></form>';
    }
    return $o.'</section>';
}

function pp19280_form(string $sec,string $id,array $r,array $c,string $err): string {
    $e='pp19280_e';$S=PP19280_SECTIONS[$sec];$new=$id==='uus';
    $msg=['frreq'=>'Täida kohustuslikud väljad.','frfile'=>'Fail ei sobi. Foto: JPG, PNG või WebP. Leping: PDF.',
        'frbig'=>'Fail on liiga suur. Server lubab kuni '.preg_replace('/^(\d+)M$/','$1 MB',(string)ini_get('upload_max_filesize')).'.','frval'=>'Salvestatud, aga e-post või veebiaadress oli vigane ja jäi endiseks.','frorder'=>'Lepingu lõpp ei saa olla enne algust. Kuupäevad jäid endiseks.','frbad'=>'Ei salvestunud. Proovi uuesti.'][$err]??'';
    $o=pp19280_crumb($sec).'<form method="post" enctype="multipart/form-data" class="rc251-form fr280-form"><input type="hidden" name="csrf" value="'.$e($c['csrf']).'"><input type="hidden" name="action" value="fr-save"><input type="hidden" name="s" value="'.$sec.'"><input type="hidden" name="id" value="'.($new?'':$e($id)).'">';
    $o.='<h2>'.$e($new?$S['new']:PP19280_SECTIONS[$sec]['t'].': muuda').'</h2>';
    if($msg!=='')$o.='<div class="msg bad" role="alert">'.$e($msg).'</div>';
    foreach($S['fields'] as [$k,$t,$label,$max,$req]){
        $v=$r[$k]??'';$star=$req?' <small>kohustuslik</small>':'';
        switch($t){
            case 'area':$o.='<label>'.$e($label).$star.'<textarea name="'.$k.'" rows="'.($k==='text'||$k==='terms'?8:4).'" maxlength="'.$max.'">'.$e($v).'</textarea></label>';break;
            case 'date':$o.='<label>'.$e($label).$star.'<input type="date" name="'.$k.'" value="'.$e($v).'"'.($req?' required':'').'></label>';break;
            case 'pizzeria':$o.='<label>'.$e($label).$star.'<select name="'.$k.'" required><option value="">Vali…</option>';
                foreach($c['ids'] as $pid)$o.='<option value="'.(int)$pid.'"'.((int)$v===(int)$pid?' selected':'').'>'.$e(($c['nameOf'])((int)$pid)).'</option>';$o.='</select></label>';break;
            case 'partner':$o.='<label>'.$e($label).'<select name="'.$k.'"><option value="">—</option>';
                foreach(pp19280_all('partnerid') as $pid=>$p)$o.='<option value="'.$e($pid).'"'.($v===$pid?' selected':'').'>'.$e($p['title']).'</option>';$o.='</select></label>';break;
            case 'photo':case 'pdf':
                $o.='<fieldset class="ph"><legend>'.$e($label).'</legend>';
                if($v!==''&&!$new)$o.=($t==='photo'?'<img src="?v=fr-file&amp;s='.$sec.'&amp;id='.$e($id).'&amp;k=photo&amp;h='.$e($v).'" alt="">':'<p><a href="?v=fr-file&amp;s='.$sec.'&amp;id='.$e($id).'&amp;k=pdf&amp;h='.$e($v).'" target="_blank" rel="noopener">Praegune fail ↗</a></p>')
                    .'<label class="chk"><input type="checkbox" name="'.$k.'_del" value="1"> Kustuta</label>';
                $o.='<input type="file" name="'.$k.'" accept="'.($t==='photo'?'image/jpeg,image/png,image/webp':'application/pdf').'"'.($t==='photo'?' data-rc251-photo':'').'>'
                    .'<small class="hint">'.($t==='pdf'?'Kuni '.$e((string)preg_replace('/^(\d+)M$/','$1 MB',(string)ini_get('upload_max_filesize'))).'.':'').'</small></fieldset>';break;
            default:
                $type=['url'=>'url','email'=>'email'][$t]??'text';$ph=['pay'=>'nt 5% käibest või 300 € kuus','kw'=>'nt pepsi, 7up, mirinda (Tooted → Tarnijatele)','video'=>'https://youtube.com/…','phone'=>'+372 …'][$k]??'';
                $o.='<label>'.$e($label).$star.'<input type="'.$type.'" name="'.$k.'" value="'.$e($v).'" maxlength="'.$max.'"'.($req?' required':'').($ph!==''?' placeholder="'.$e($ph).'"':'').'></label>';
        }
    }
    $o.='<div class="rc251-acts"><button type="submit" class="primary">Salvesta</button><a class="rc251-btn" href="?v=fr&amp;s='.$sec.($new?'':'&amp;id='.$e($id)).'">Tühista</a></div></form>';
    if(!$new)$o.='<form method="post" class="rc251-del"><input type="hidden" name="csrf" value="'.$e($c['csrf']).'"><input type="hidden" name="action" value="fr-del"><input type="hidden" name="s" value="'.$sec.'"><input type="hidden" name="id" value="'.$e($id).'">'
        .'<label class="chk"><input type="checkbox" name="sure" value="1" required> Jah, kustuta</label><button type="submit" class="rc251-btn danger">Kustuta</button></form>';
    return $o;
}

/** Pizzerias this session may see — the same list omanik.php builds for its pages (used by the POST handlers before the page). */
function pp19280_scope_ids(): array {
    $names=[];foreach(pp1815_locations() as $l)$names[(int)$l['id']]=(string)$l['name'];
    $ids=[];foreach(pp_locations() as $l){$ids[(int)$l['id']]=true;$names[(int)$l['id']]=(string)$l['name'];}
    foreach(glob(pp1847_dir().'/heartbeat-*.json')?:[] as $f)if(preg_match('/heartbeat-(\d+)\.json$/',$f,$m))$ids[(int)$m[1]]=true;
    pp1941_brand_names($names);foreach(array_keys($GLOBALS['pp1941_pappa_auto']??[]) as $g)$ids[$g]=true;
    foreach(pp1847_overrides()['brands'] as $g=>$bv)if($bv==='pappa'&&isset($names[$g]))$ids[$g]=true;
    foreach(pp1847_overrides()['hidden'] as $h)unset($ids[$h]);
    return array_map('intval',pp1894_scope(array_keys($ids)));
}

/* ---------- v19.29: examples («Näidis») for the 6 January demo (owner 17.12: «добавь пока заглушки и текст, чтобы было видно наглядно») ----------
 * One tap fills Frantsiis and Retseptid with clearly marked examples; one tap removes them again. Only records still marked
 * as examples are removed: an example the owner edited becomes his own and stays. */
function pp19280_has_demo(): bool {
    foreach(array_keys(PP19280_SECTIONS) as $s)foreach(pp19280_all($s) as $r)if(!empty($r['demo']))return true;
    foreach(pp19251_all() as $r)if(!empty($r['demo']))return true;
    return false;
}
/** v19.32: copy one example drawing (assets/demo-v19320/<name>.jpg) to where an uploaded photo would be; returns its hash or ''. */
function pp19280_demo_photo(string $name,string $out): string {
    $src=dirname(__DIR__).'/assets/demo-v19320/'.$name.'.jpg';
    if(!preg_match('/^[a-z-]{2,30}$/',$name)||!is_file($src))return '';
    $d=dirname($out);if(!is_dir($d)&&!@mkdir($d,0700,true))return '';
    if(!@copy($src,$out.'.tmp')||!@rename($out.'.tmp',$out)){@unlink($out.'.tmp');return '';}
    @chmod($out,0600);
    return substr((string)hash_file('sha256',$out),0,10);
}
function pp19280_demo_add(array $ids): void {
    if(pp19280_has_demo())return;
    $today=new DateTimeImmutable(pp19280_today());$d=static fn(int $n):string=>$today->modify(($n>=0?'+':'').$n.' days')->format('Y-m-d');
    $i=0;$nid=static function()use(&$i):string{$i++;return bin2hex(random_bytes(4));};$t=time();
    // v19.32 owner 17.12 «Добавь фото в франшизу и побольше текста»: own drawings (assets/demo-v19320, no logos) and fuller texts
    $kool=[
     ['Taina venitamine',"Tainas peab olema toasoe. Võta kast külmikust välja 30–60 minutit enne kasutamist. Külm tainas tõmbub kokku ja rebeneb.\n\nKuidas venitada:\n1. Puista lauale veidi jahu, pane tainapall keskele.\n2. Vajuta sõrmeotstega keskelt servade poole, serva jäta 1,5 cm paksem.\n3. Tõsta tainas kahe käe seljale ja keera ringiga, raskus venitab ise.\n4. Ära kasuta rulli: see surub õhu välja ja serv ei kerki.\n\nMõõdud: väike 30 cm, suur 40 cm, Pere 50 cm. Kontrolli mõõdulauaga, eriti uue töötaja esimesel nädalal.\n\nKui tainas rebeneb: vajuta auk kinni, ära tee uut palli. Kui tainas on liiga elastne, lase tal 10 minutit puhata.",'tainas'],
     ['Hügieen köögis',"Käed pese:\n• enne töö algust;\n• pärast toorest liha, kana ja mune;\n• pärast pausi, telefoni ja prügi.\n\nKindad: toore liha ja kanaga töötades kasuta kindaid, iga kord uued. Kindad ei asenda kätepesu.\n\nTemperatuurid:\n• külmik +2…+6 °C;\n• sügavkülmik −18 °C või külmem.\nKirjuta temperatuur tabelisse kaks korda päevas: avamisel ja sulgemisel.\n\nAvatud pakid: kirjuta peale kuupäev. Kaste ja juust 3 päeva, liha 2 päeva, kui tootja ei ütle teisiti.\n\nKöögis ei sööda ja telefon on taskus.",'hugieen'],
     ['Tellimus tahvlis',"Tahvel näitab kõiki kodulehe tellimusi.\n\n1. Uus tellimus tuleb vasakule. Vajuta „Alusta valmistamist” ja vali aeg. Tšekk prinditakse ise.\n2. Tellimus liigub paremale. Nüüd tee pitsa.\n3. Kui pitsa on ahjust väljas ja karbis, vajuta „Valmis”.\n4. Kui klient või kuller võttis tellimuse, vajuta „Üle antud”.\n\nOoteaeg: kui köögis on palju tööd, muuda ülevalt ribalt ooteaega. Klient näeb seda kodulehel kohe.\n\nKui tšekk ei tulnud: vajuta tellimusel „Prindi uuesti”. Kui printer ei tööta, ütle juhatajale.",'tahvel'],
     ['Ahju puhastus õhtul',"Iga õhtu pärast sulgemist, umbes 15 minutit.\n\n1. Lülita ahi välja ja lase 20 minutit jahtuda.\n2. Pühi kivi traatharjaga. Kõrbenud jahu ja juust maha.\n3. Tühjenda tuhk ja puru kühvliga prügikasti.\n4. Pühi ukse klaas niiske lapiga.\n\nKord nädalas (pühapäeval):\n• pese uks ja käepide;\n• kontrolli ukse tihendit, katki tihend = ütle juhatajale;\n• pühi ahju ümbrus ja põrand.\n\nKivi ei tohi pesta veega: see praguneb.",'ahi'],
     ['Pakkimine ja kuller',"Pitsa läheb karpi kohe pärast ahju, et ta ei jahtuks.\n\n1. Lõika 8 tükiks (Pere 10 tükiks), nuga ühe liigutusega.\n2. Kastmed ja joogid kotti eraldi, mitte karbi peale.\n3. Kleebi karbile tellimuse number. Kontrolli tšekilt, kas kõik on olemas.\n4. Vajuta tahvlis „Valmis”.\n\nKuller: anna tellimus üle ainult numbri järgi. Kui kuller ootab kauem kui 5 minutit, ütle juhatajale.\n\nKliendi telefon ja aadress on ainult tahvlis. Ära kirjuta neid paberile.",'pakkimine'],
     ['Klient ja kaebus',"Klient on alati viisakalt teenindatud, ka siis, kui ta on pahane.\n\nKui klient kaebab:\n1. Kuula lõpuni, ära vaidle.\n2. Vabanda ja küsi tellimuse numbrit.\n3. Kui pitsa on vale või külm: paku uus pitsa või allahindlus järgmisel korral. Otsustab juhataja.\n4. Kirjuta juhtum juhatajale samal päeval.\n\nHea hinne kodulehel aitab kõiki pitseeriaid. Halb hinne näeb kogu võrk.\n\nÄra kirjuta kliendile oma telefonist.",'klient']];
    $part=[['Nõo Lihatööstus','Lihatooted: pepperoni, sink, kebabiliha',"Tellimine: esmaspäeval ja neljapäeval kella 12-ni.\nTarne: järgmisel tööpäeval hommikul.\nMinimaalne tellimus: 200 €.\n\nKvaliteet: kui pakend on katki või temperatuur vale, ära võta vastu. Tee pilt ja kirjuta juhatajale.\n\nHinnad kehtivad kõigile Peetri ja Pappa pitseeriatele ühtemoodi. Hinnakiri lisa siia PDF-ina."],
        ['Pepsi','Joogid: Pepsi, 7UP, Lipton',"Tellimine: kord nädalas.\nKülmik ja reklaam: tasuta, kui müük on üle 20 kasti kuus.\n\nKülmikus on ainult lepingu joogid. Hoia esiküljel 0,5 l pudelid, need müüvad kõige paremini.\n\nMüük on näha: Tooted → Tarnijatele."],
        ['Balbiino','Jäätis ja magustoidud',"Tarne: kaks korda kuus.\nJäätisekülmik: tasuta lepingu ajaks.\n\nKülmik −18 °C. Kui külmik ei külmuta, helista kohe tarnijale, jäätis ei tohi üles sulada.\n\nSuvel (juuni–august) tellige rohkem: jäätise müük kahekordistub."]];
    $have=[];foreach(pp19280_all('partnerid') as $pid=>$p)$have[str_replace('balbino','balbiino',mb_strtolower($p['title'],'UTF-8'))]=(string)$pid; // v19.77: an id of digits only («12345678») is an int key in PHP — keep it a string in «partner»
    pp19280_write(static function(array $j)use($kool,$part,$have,$ids,$d,$t,$nid){
        foreach(array_keys(PP19280_SECTIONS) as $s)$j[$s]=is_array($j[$s]??null)?$j[$s]:[];
        foreach($kool as $k=>[$ti,$tx,$im]){$id=$nid();$j['koolitus'][$id]=['title'=>$ti,'text'=>$tx,'video'=>'','photo'=>pp19280_demo_photo($im,pp19280_path('koolitus',$id,'photo')),'at'=>$t+$k,'demo'=>1];}
        $pIds=[];
        foreach($part as $k=>[$ti,$wh,$te]){
            $first=mb_strtolower(explode(' ',$ti)[0],'UTF-8');$ex=$have[mb_strtolower($ti,'UTF-8')]??$have[$first]??null;
            if($ex!==null){$pIds[$k]=$ex;continue;}
            $id=$nid();$pIds[$k]=$id;
            $j['partnerid'][$id]=['title'=>$ti,'what'=>$wh,'contact'=>'','phone'=>'','email'=>'','web'=>'','terms'=>$te,'file'=>'','at'=>$t+$k,'demo'=>1];
        }
        $off=[['Pepperoni −10% jaanuaris',0,45,"Pepperoni hind −10% kogu jaanuari.\n\nTingimus: tellimus vähemalt 10 kg korraga.\nHind kehtib kõigile Peetri ja Pappa pitseeriatele.\n\nTelli tavalise tellimusega esmaspäeval või neljapäeval, märgi juurde „jaanuari pakkumine”.",'liha'],
            ['Pepsi 0,5 l: 2 kasti + 1 tasuta',1,40,"Iga 2 kasti 0,5 l pudelite peale saad 1 kasti tasuta.\n\nTingimus: korraga vähemalt 6 kasti (siis 3 kasti tasuta).\nKehtib kõikidele maitsetele.\n\nSobib hästi kampaaniaga „pitsa + jook”.",'joogid'],
            ['Balbiino talvehinnad',2,70,"Kõik jäätised −15% kuni veebruari lõpuni.\n\nTalvel müüb jäätis vähem, seega telli väiksemalt, aga tihedamini.\nUued maitsed tulevad märtsis.",'jaatis']];
        foreach($off as $k=>[$ti,$pi,$days,$tx,$im]){$id=$nid();$j['pakkumised'][$id]=['title'=>$ti,'partner'=>$pIds[$pi]??'','until'=>$d($days),'text'=>$tx,'photo'=>pp19280_demo_photo($im,pp19280_path('pakkumised',$id,'photo')),'at'=>$t+$k,'demo'=>1];}
        $ends=[45,400,700];
        foreach(array_slice(array_values($ids),0,3) as $k=>$pid)
            $j['lepingud'][$nid()]=['pid'=>(int)$pid,'start'=>$d(-300),'end'=>$d($ends[$k]),'pay'=>'5% käibest','note'=>"Näidis. Lisa siia päris leping PDF-ina.\n\nTasu: 5% kuu käibest, arve 5. kuupäevaks. Summa on näha Aruanne → Frantsiisitasu.\nBränd: Peetri brändiraamat ja retseptid on kohustuslikud.\nKoolitus: iga uus töötaja läbib Koolituse esimesel nädalal.\nPikendamine: räägime läbi 2 kuud enne lõppu.",'file'=>'','at'=>$t+$k,'demo'=>1];
        return $j;});
    $rc=pp19251_all();$haveR=[];foreach($rc as $r)$haveR[mb_strtolower($r['name'],'UTF-8')]=true;
    $g=static fn(array $a):array=>array_pad(array_map('strval',$a),count(PP19251_SIZES),'');
    $demo=[ // v19.32: photo = own drawing
     ['Margherita',[['Tomatikaste',[80,120,80,120]],['Mozzarella',[130,180,140,190]],['Basiilik',['3 lehte','5 lehte','3 lehte','5 lehte']]],'300 °C · 4 min',
      ['Venita tainas: väike 30 cm, suur 40 cm. Serv jääb 1,5 cm paksem.','Kaste kulbiga keskelt ringiga välja, serv 1,5 cm vabaks.','Mozzarella ühtlaselt kuni kaste lõpeb, keskele mitte hunnikusse.','Ahju 4 minutiks, poole peal keera 180°, et küpseks ühtlaselt.','Serv peab olema kuldpruun, juust mullitab.','Basiilik peale kohe pärast ahju, lõika 8 tükiks.'],'margherita'],
     ['Pepperoni',[['Tomatikaste',[80,120,80,120]],['Mozzarella',[120,170,130,180]],['Pepperoni',[40,60,40,60]],['Pune',['0,5','1','0,5','1']]],'300 °C · 4 min',
      ['Venita tainas nagu Margherital.','Kaste ja juust nagu Margherital.','Pepperoni ringidena ühe kihina, servast 2 cm. Väike 16 tk, suur 24 tk.','Ahju 4 minutiks. Pepperoni servad peavad kergelt krõbedaks minema.','Pune peale pärast ahju, lõika 8 tükiks.'],'pepperoni-pitsa'],
     ['Kana Pesto',[['Pestokaste',[60,90,60,90]],['Mozzarella',[120,170,130,180]],['Kana',[70,100,70,100]],['Kirsstomat',[40,60,40,60]]],'300 °C · 5 min',
      ['Venita tainas.','Pesto õhukese kihina lusika seljaga, serv vabaks.','Juust, siis kana ühtlaselt. Kana on küpsetatud ja jahutatud.','Kirsstomatid pooleks, lõikepind üles, et mahl ei jookseks.','Ahju 5 minutiks: kana peab olema seest kuum.','Lõika 8 tükiks, pesto täpid peale soovi korral.'],'kana-pesto']];
    foreach($demo as $k=>[$n,$rows,$bake,$steps,$im]){
        if(isset($haveR[mb_strtolower($n,'UTF-8')])||count($rc)>=PP19251_MAX)continue;
        $rid=bin2hex(random_bytes(4));if(!is_dir(pp19251_img_dir()))@mkdir(pp19251_img_dir(),0700,true);
        $rc[$rid]=['name'=>$n,'brand'=>'koik','rows'=>array_map(static fn($x)=>['i'=>$x[0],'g'=>$g($x[1])],$rows),'bake'=>$bake,'steps'=>$steps,'photo'=>pp19280_demo_photo($im,pp19251_img($rid)),'at'=>$t+$k,'demo'=>1];
    }
    pp19251_save_all($rc);
}
function pp19280_demo_remove(): void {
    $gone=[];
    pp19280_write(static function(array $j)use(&$gone){
        foreach(array_keys(PP19280_SECTIONS) as $s)foreach((array)($j[$s]??[]) as $id=>$r)if(is_array($r)&&!empty($r['demo'])){unset($j[$s][$id]);$gone[]=[$s,(string)$id];}
        foreach((array)($j['pakkumised']??[]) as $id=>$r)if(is_array($r)){foreach($gone as [$s,$gid])if($s==='partnerid'&&($r['partner']??'')===$gid)$j['pakkumised'][$id]['partner']='';}
        return $j;});
    foreach($gone as [$s,$id]){@unlink(pp19280_path($s,$id,'pdf'));@unlink(pp19280_path($s,$id,'photo'));}
    $kl=array_column(array_filter($gone,static fn($g)=>$g[0]==='koolitus'),1);
    if($kl)pp19280_done_write(static function(array $d)use($kl){foreach($kl as $id)unset($d[$id]);return $d;});
    $rc=pp19251_all();$n=0;foreach($rc as $id=>$r)if(!empty($r['demo'])){$n++;$site=pp20500_undemo($r);if($site)$rc[$id]=$site;else unset($rc[$id]);@unlink(pp19251_img((string)$id));} // v20.5: a pizza of the website stays
    if($n)pp19251_save_all($rc);
}
/** Owner: the panel under the tiles. */
function pp19280_demo_box(string $csrf): string {
    $e='pp19280_e';$has=pp19280_has_demo();
    return '<form method="post" class="fr280-demo'.($has?' on':'').'"><input type="hidden" name="csrf" value="'.$e($csrf).'"><input type="hidden" name="action" value="'.($has?'fr-demo-del':'fr-demo-add').'">'
        .'<div><b>Näidised</b><span>'.($has?'Näidised on sees ja märgitud „Näidis”. Muudetud näidis jääb alles.':'Täida Frantsiis ja Retseptid näidistega, et oleks kohe näha, kuidas see välja näeb.').'</span></div>'
        .($has?'<label class="chk"><input type="checkbox" name="sure" value="1" required> Jah</label><button type="submit" class="rc251-btn">Eemalda näidised</button>':'<button type="submit" class="primary">Lisa näidised</button>')
        .'</form>';
}
