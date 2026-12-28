<?php
declare(strict_types=1);
/*
 * Peetri Pizza v21.0.20 — Robinsoni OS, pack 42: the missing pizzeria passwords in one place («6 vajab parooli» opened only the first one).
 * Pitseeriad → #paroolid: one row and one field for each pizzeria whose orders OS cannot read. The same store as «OS loeb ise»
 * (auth/os-pass-v19750.php): encrypted, owner only, read only, one login for each password. OS never looks for or guesses a password:
 * a person types it, and the page says that the owner of the pizzeria has to allow it.
 */
/** Ids whose orders OS cannot read now and a password would cure it. A tablet that is on, or a login that works, is enough. */
function pp212000_need(array $ids,array $pts): array {
    $conf=[];foreach(pp_locations() as $l)$conf[(int)$l['id']]=true;$o=[];
    foreach($ids as $id){$id=(int)$id;if(isset($conf[$id])&&(int)($pts[$id]['devices_online']??0)===0){$u=pp209600_unseen($id);if(!empty($u['fix']))$o[$id]=$u['t'];}}
    return $o;
}
/** $need = pp212000_need(). $open = came from the link. */
function pp212000_panel(array $need,callable $nameOf,callable $chip,string $csrf,bool $open): string {
    if(!$need)return '';
    $e=static fn(string $s):string=>htmlspecialchars($s,ENT_QUOTES,'UTF-8');$n=count($need);
    $o='<details class="panel pr212" id="paroolid"'.($open?' open':'').'><summary><h2>'.$n.' '.($n===1?'pitseeria':'pitseeriat').' vajab parooli</h2><span class="chev81" aria-hidden="true"></span></summary>'
        .'<p>Parooliga loeb OS nende tellimusi ka siis, kui tahvel on väljas. Parooli kirjutab pitseeria omanik ise või see, kellele ta on loa andnud. Tühi väli jääb vahele.</p>';
    if(!pp19750_ready())return $o.'<p class="warn">Võti puudub serveris: parooli ei saa praegu salvestada.</p></details>';
    $o.='<form method="post" autocomplete="off"><input type="hidden" name="csrf" value="'.$e($csrf).'"><input type="hidden" name="action" value="r75"><input type="hidden" name="what" value="many"><ul>';
    // new-password: the browser must not fill its own saved password into every field
    foreach($need as $id=>$why)$o.='<li><label for="pr212-'.$id.'">'.$chip($id).'<span><b>'.$e($nameOf($id)).'</b><small>'.$e(ucfirst((string)preg_replace('/^Tahvel väljas, /u','',$why))).'</small></span></label>'
        .'<input type="password" id="pr212-'.$id.'" name="pw['.$id.']" maxlength="256" autocomplete="new-password" placeholder="Parool"></li>';
    return $o.'</ul><button type="submit" class="primary">Salvesta</button></form></details>';
}
/** POST: saves the filled fields. Returns the message code. */
function pp212000_post(array $post,array $conf): string {
    $ok=0;$bad=0;
    foreach(array_slice((array)($post['pw']??[]),0,200,true) as $id=>$p){
        if(!is_string($p)||trim($p)==='')continue;
        if(in_array((int)$id,$conf,true)&&pp19750_set((int)$id,$p)){$ok++;pp19100_log((int)$id,'pass_set');}else $bad++;
    }
    return $bad?'r75bad':($ok?'r75many':'r75none');
}
