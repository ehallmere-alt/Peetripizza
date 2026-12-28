<?php
declare(strict_types=1);
/*
 * Robinsoni OS 21.0.24: the login ended in the middle of the work.
 * After the login the person comes back to the page they were on, and is told that the last change was not saved.
 * Only the address inside the OS travels (never what was typed: the drafts of os-telefon stay in the browser).
 */
/** Files and pictures: nothing to open after a login. */
const PP212400_FILES=['excel','rc-img','fr-file','kb-img','ft-img','ek-fail'];
const PP212400_LOST='Ei salvestunud: sisselogimine oli aegunud. Kontrolli ja salvesta uuesti.';

/** The query of an OS page, rebuilt from its parts; '' = the first page. The result is only ever used after './?'. */
function pp212400_back(string $query): string {
    if($query===''||strlen($query)>400)return '';
    parse_str($query,$q);$o=[];
    foreach($q as $k=>$v){
        $k=(string)$k;if(!is_string($v)||!preg_match('/^[a-z][a-z0-9_]{0,15}$/D',$k)||!mb_check_encoding($v,'UTF-8')||preg_match('/[\x00-\x1f]/',$v))continue;
        if(preg_match('/^(ok\d*|err|foto|tekst|gmail|code|state|pdf|fail)$/D',$k))continue; // messages, downloads and Google's answer happen once
        $o[$k]=$v;
    }
    $view=$o['v']??'';
    return $view===''||in_array($view,PP212400_FILES,true)?'':http_build_query($o);
}
/** For the login page: ['back'=>query,'lost'=>was a change sent without a login]. */
function pp212400_state(bool $post,array $form,string $query): array {
    $a=is_string($form['action']??null)?$form['action']:'';
    if($post&&$a==='owner-login')return ['back'=>pp212400_back(is_string($form['tagasi']??null)?$form['tagasi']:''),'lost'=>($form['kadus']??'')==='1'];
    return ['back'=>pp212400_back($query),'lost'=>$post&&$a!==''&&$a!=='owner-logout'];
}
/** After the right password: the address to open; the page there says that the change was not saved. */
function pp212400_go(array $form): string {
    $s=pp212400_state(true,['action'=>'owner-login']+$form,'');
    if($s['lost'])pp206500_cookie(PP206500_NOTE,time().'.bad.'.rtrim(strtr(base64_encode(PP212400_LOST),'+/','-_'),'='),time()+60);
    return './'.($s['back']!==''?'?'.$s['back']:'');
}
