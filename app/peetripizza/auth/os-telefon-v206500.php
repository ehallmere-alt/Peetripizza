<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.65 (265–270) — Robinsoni OS on the phone.
 *  265 the save button of a long form stays on the screen; 266 a table that does not fit turns into cards;
 *  267 a half-filled form is still there after the phone was locked; 268 back to the same place of a list
 *      (all four in assets/os-telefon-v206500.js, kept only in the browser);
 *  269 every button says «Salvestatud» with the time, or that nothing was saved: pp206500_mark() / pp206500_note();
 *  270 three text sizes, a cookie of this phone.
 * Nothing is stored on the server.
 */
const PP206500_COOKIE='pp_os_tekst';
const PP206500_NOTE='pp_os_teade';
const PP206500_SIZES=['Tavaline','Suurem','Kõige suurem'];
/** Codes of PP1847_OK that are not a success. */
const PP206500_BAD=['many0','smsbad','smspart','smstestbad','smsnum','taskbad','notebad','contactsbad','schedtime','schedbad','r75bad','r75none','memobad','memomany','memofail','goalbad'];
/** Actions that say something only when it worked: no code in the address = nothing was changed. */
const PP206500_LOUD=['r70','r75','add-many','pappa-guess','copy-switches','sell-save','switch','notice-set','task-del','rating-task','rate43-task','dough-remind','holiday-remind','add','hide','show','rename','brand'];

/* ---------------- 269 ---------------- */
/** For an action whose page has no message of its own. */
function pp206500_say(bool $ok,string $text=''): void {$GLOBALS['pp206500_say']=['k'=>$ok?'ok':'bad','x'=>$text];}
/** What a redirect after a POST means: ['k'=>'ok'|'bad'|'' ('' = the page has its own message),'x'=>text]. */
function pp206500_kind(string $action,string $location): array {
    if(isset($GLOBALS['pp206500_say']))return $GLOBALS['pp206500_say'];
    parse_str((string)parse_url(str_replace('./','/',$location),PHP_URL_QUERY),$q);
    foreach($q as $k=>$v)if(preg_match('/^(ok\d*|err|foto)$/D',(string)$k)&&$v!=='')return ['k'=>$k==='err'?'bad':'','x'=>''];
    if($action==='yl54')return ['k'=>'ok','x'=>'']; // a tick on the list, a failure has its code
    if(str_starts_with($action,'kb-demo-'))return ['k'=>'ok','x'=>$action==='kb-demo-add'?'Näidised lisatud.':'Näidised eemaldatud.'];
    return in_array($action,PP206500_LOUD,true)?['k'=>'bad','x'=>'Midagi ei muutunud. Kontrolli ja proovi uuesti.']:['k'=>'','x'=>''];
}
function pp206500_cookie(string $name,string $value,int $until): void {
    setcookie($name,$value,['expires'=>$until,'path'=>'/','secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off','httponly'=>true,'samesite'=>'Lax']);
}
/** Called when the headers of an answer to a POST go out (the session is already closed then): the next page tells how it went. */
function pp206500_mark(): void {
    $a=is_string($_POST['action']??null)?$_POST['action']:'';if($a===''||str_starts_with($a,'owner-'))return;
    foreach(headers_list() as $h)if(stripos($h,'Location:')===0){$n=pp206500_kind($a,trim(substr($h,9)));
        pp206500_cookie(PP206500_NOTE,time().'.'.$n['k'].'.'.rtrim(strtr(base64_encode($n['x']),'+/','-_'),'='),time()+60);return;}
}
/** Reads the note once; must run before any output. */
function pp206500_take(): void {
    $c=$_COOKIE[PP206500_NOTE]??'';if(!is_string($c)||$c==='')return;pp206500_cookie(PP206500_NOTE,'',1);
    if(preg_match('/^(\d{10})\.(ok|bad|)\.([A-Za-z0-9_-]{0,200})$/D',$c,$m)&&abs(time()-(int)$m[1])<=60)
        $GLOBALS['pp206500_note']=['t'=>(int)$m[1],'k'=>$m[2],'x'=>mb_scrub((string)base64_decode(strtr($m[3],'-_','+/')),'UTF-8')];
}
/** Hidden line for the script, once after a POST. */
function pp206500_note(DateTimeImmutable $now): string {
    $n=$GLOBALS['pp206500_note']??null;if(!is_array($n))return '';
    $e=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    return '<i id="n65" hidden data-k="'.$e($n['k']).'" data-x="'.$e($n['x']).'" data-t="'.$now->setTimestamp($n['t'])->format('H:i').'"></i>';
}

/* ---------------- 270 ---------------- */
/** 0–2; ?tekst=N on «Kõik lehed» keeps it for this phone. */
function pp206500_size(bool $set): int {
    static $s=null;if($s!==null)return $s;$v=$set?($_GET['tekst']??null):null;
    if(is_string($v)&&preg_match('/^[0-2]$/D',$v)){$s=(int)$v;
        if(!headers_sent())pp206500_cookie(PP206500_COOKIE,$v,time()+31536000);return $s;}
    $c=$_COOKIE[PP206500_COOKIE]??'';return $s=is_string($c)&&preg_match('/^[0-2]$/D',$c)?(int)$c:0;
}
function pp206500_pick(): string {
    $n=pp206500_size(true);$o='<section class="panel tx65" id="tekst"><h2>Teksti suurus</h2><p>Kehtib ainult selles seadmes.</p><nav aria-label="Teksti suurus">';
    foreach(PP206500_SIZES as $k=>$t)$o.='<a class="s'.$k.'" href="?v=veel&amp;tekst='.$k.'#tekst"'.($k===$n?' aria-current="true"':'').'><b aria-hidden="true">Aa</b><span>'.$t.'</span></a>';
    return $o.'</nav></section>';
}
