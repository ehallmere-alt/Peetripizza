<?php
declare(strict_types=1);
/*
 * Peetri Pizza v19.48 — Robinsoni OS → Täna: «Meelespea», the owner's own short reminders (owner 18.12
 * «Добавим пока в админку чтобы я не забыл»: Apple Pay / Google Pay on peetripizza.ee).
 * Only the owner sees it (not a Juhataja, not the kitchen). Add a line, tap «Tehtud» to remove it.
 * The first reminder is there until the file exists. File: private_data/owner-memo-v19480.json.
 * Nothing is sent to peetripizza.ee. No customer data.
 */

const PP19500_FILE='owner-memo-v19480.json';
const PP19500_MAX=30;
const PP19500_FIRST=['applepay'=>['t'=>'Apple Pay ja Google Pay kodulehele: küsi kodulehe arendajatelt, milline makseteenus on kasutusel (kiri on valmis).','at'=>0]];

function pp19500_list(): array {
    $f=pp1881m_file(PP19500_FILE);
    if(!is_file($f))return PP19500_FIRST;
    $j=pp1881m_read(PP19500_FILE);$o=[];
    foreach((array)($j['m']??[]) as $k=>$x)if(is_array($x)&&is_string($x['t']??null)&&$x['t']!=='')$o[(string)$k]=['t'=>$x['t'],'at'=>(int)($x['at']??0)];
    return $o;
}
function pp19500_save(array $m): bool {return pp1881m_write(PP19500_FILE,['m'=>$m]);}
function pp19500_add(string $text): string {
    $t=pp1881m_text($text,160);if($t==='')return 'memobad';
    $m=pp19500_list();if(count($m)>=PP19500_MAX)return 'memomany';
    $m[bin2hex(random_bytes(5))]=['t'=>$t,'at'=>time()];
    return pp19500_save($m)?'memo':'memofail';
}
function pp19500_del(string $id): string {
    $m=pp19500_list();if(!isset($m[$id]))return 'memo0';
    unset($m[$id]);return pp19500_save($m)?'memo0':'memofail';
}
function pp19500_panel(string $csrf): string {
    $e=static fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');$m=pp19500_list();
    $o='<details class="panel wide daystable fold81 memo480" id="meelespea"'.($m?' open':'').'><summary><h2>Meelespea</h2><span>'.($m?count($m).' meeldetuletus'.(count($m)===1?'':'t'):'Tühi').'</span></summary>';
    if($m){$o.='<ul class="memo480-list">';
        foreach($m as $k=>$x)$o.='<li><span>'.$e($x['t']).'</span><form method="post"><input type="hidden" name="csrf" value="'.$e($csrf).'"><input type="hidden" name="action" value="memo-del"><input type="hidden" name="mid" value="'.$e($k).'"><button type="submit" class="ghost81">Tehtud</button></form></li>';
        $o.='</ul>';}
    $o.='<form method="post" class="memo480-add"><input type="hidden" name="csrf" value="'.$e($csrf).'"><input type="hidden" name="action" value="memo-add"><label for="memo480t" class="sr480">Uus meeldetuletus</label><input id="memo480t" name="text" maxlength="160" required placeholder="Nt: helista Woltile"><button type="submit" class="primary">Lisa</button></form>';
    return $o.'</details>';
}
