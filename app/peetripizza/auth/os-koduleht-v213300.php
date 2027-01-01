<?php
declare(strict_types=1);
/* Peetri Pizza v21.0.33 — Robinsoni OS: «Koduleht» in the menu and a «Kõik lehed» button with words
   (owner 29.12, photo of the till: «Это надо сделать заметнее кнопку или добавить раздел ! И с админки управление сайтом , что мы делали»).
   1 the header has two buttons with words on the computer: Kõik lehed, Seaded; on the phone «Kõik lehed» stands under every page;
   2 ?v=koduleht (owner only) = everything OS can change on the site for many pizzerias (pp209600_many(), moved here from Pitseeriad),
     how many pizzerias have the switch on, whether it was ever tried (Lülitite kontroll), and in words what OS can not change.
   One pizzeria is still run from its row in Pitseeriad. Every write stays behind the same switches as before. */

/** «Kõik lehed» for the header; the caption shows from 721 px. */
function pp213300_all(string $view): string {
    return '<a class="h58-ico all213" href="?v=veel" aria-label="Kõik lehed" title="Kõik lehed"'.($view==='veel'?' aria-current="page"':'').'><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="4" width="6.500" height="6.500" rx="1.500"/><rect x="13.500" y="4" width="6.500" height="6.500" rx="1.500"/><rect x="4" y="13.500" width="6.500" height="6.500" rx="1.500"/><rect x="13.500" y="13.500" width="6.500" height="6.500" rx="1.500"/></svg><span>Kõik lehed</span></a>';
}
/** The same way on the phone, where the header has no room: the last line of a page. */
function pp213300_foot(string $view): string {
    return in_array($view,['veel','ekraan','pitseeriad'],true)?'':'<p class="ft213"><a href="?v=veel">'.pp206000_ico('koik').'Kõik lehed</a></p>';
}
/** «3 / 23 pitseerias sees» + «proovimata» of one thing. $keys = the switches it needs. */
function pp213300_state(array $ids,array $keys): string {
    $n=count(array_filter($ids,static function($id)use($keys){$s=pp1843_switches((int)$id);foreach($keys as $k)if(empty($s[$k]))return false;return true;}));
    $seen=pp203200_k_all();$new=(bool)array_filter($keys,static fn($k)=>!isset($seen[$k]));
    return ($n?'<em class="on213">Sees '.$n.' / '.count($ids).'</em>':'<em class="off213">Väljas</em>').($new?'<em class="new213">Proovimata</em>':'');
}
/** The right column: where the rest is, and what can not be changed from here. */
function pp213300_rest(): string {
    $R=[['?v=kohad','kohad','Üks pitseeria','Ava pitseeria rida: kinni, ooteaeg, oma lahtiolekuaeg'],
        ['?v=hinnad','hinnad','Hinnad kodulehel','Ainult vaatamiseks'],
        ['?v=pitseeriad&amp;sec=lulitid#lulitid74','pitseeriad#lulitid','Lülitid','Mis pitseerias OS tohib kodulehte muuta'],
        ['?v=kontroll','kontroll','Lülitite kontroll','Mis on päriselt läbi proovitud']];
    $o='<section class="panel wide rest213"><header><h2>Veel kodulehest</h2></header><ul>';
    foreach($R as [$h,$i,$t,$s])$o.='<li><a href="'.$h.'">'.pp207000_ico($i,'').'<span><b>'.$t.'</b><small>'.$s.'</small></span><i class="go213" aria-hidden="true"></i></a></li>';
    return $o.'</ul><p class="no213"><b>OS-ist ei saa muuta:</b> hindu, menüüd, kampaaniaid ja kodulehe lahtiolekuaegu. Neid muudab Peetri oma paneelis.</p></section>';
}
/** What became of the last buttons: the same ✓ / ✗ as in the rows of Pitseeriad, with the reason in words. $c + 'at' = age of the public list. */
function pp213300_sent(array $c): string {
    $e=static fn(string $s):string=>htmlspecialchars($s,ENT_QUOTES,'UTF-8');$o='';
    foreach($c['ids'] as $id){$id=(int)$id;$rm=pp1970_get($id);
        $K=pp19860_checks($id,$rm,$c['rows'][(string)$id]??null,(int)($c['at']??0),time());if(!$K)continue;
        $b='';$why=[];foreach($K as $k=>$x){$b.=pp19860_badge($x,pp19860_label((string)$k,(array)($rm['chk'][$k]??[]),pp19580_names($id)));if($x['s']==='bad'&&$x['why']!=='')$why[$x['why']]=1;}
        $o.='<li><p>'.$c['brandChip']($id).'<b>'.$e($c['nameOf']($id)).'</b></p><div class="ck86">'.$b.'</div>'.($why?'<small>'.$e(implode('. ',array_keys($why))).'</small>':'').'</li>';}
    return $o===''?'':'<section class="panel wide sent213"><header><h2>Viimased muudatused</h2><a href="?v=koduleht">Värskenda</a></header><ul>'.$o.'</ul></section>';
}
/** The page. $c as in pp209600_many(). */
function pp213300_page(array $c): string {
    return pp209600_msg((array)$c['get']).'<div class="kl213">'.pp209600_many($c).pp213300_rest().'</div>'.pp213300_sent($c);
}
