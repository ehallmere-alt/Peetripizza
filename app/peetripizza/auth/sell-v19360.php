<?php
declare(strict_types=1);
require_once __DIR__.'/site-ids-v19900.php'; // v19.91
/* Peetri Pizza v19.38 (built as 19.36) — owner 17.12: «в админке сделаем включатели и выключатели начинок и товаров (в разных точках продают
 * разный товар, и в тех точках где его нет он не нужен!)».
 * Robinsoni OS → Tooted → «Mida pitseeria müüb» → Muuda: per pizzeria «Müüme / Ei müü» for every topping and product of the
 * Peetri catalog (site-catalog-v1842.json, the same file the kitchen fills). «Ei müü» = gone from the kitchen's Tooted for that
 * pizzera (no tablet can switch it back) and, only while the pizzeria's switch `otsas` is ON, also put into the site's missing
 * list by the kitchen tablet (api/site-control-v1884.php action «notsold»). File: private_data/sell-v19360.json, ids only. */

function pp19360_file(): string {return dirname(__DIR__).'/private_data/sell-v19360.json';}
function pp19360_ids(mixed $v): array {
    if(!is_array($v))return [];
    $o=array_values(array_unique(array_filter(array_map('intval',$v),static fn($x)=>$x>0&&$x<100000000)));sort($o);return array_slice($o,0,2000);
}
function pp19360_all(): array {
    $f=pp19360_file();if(!is_file($f))return [];
    $j=json_decode((string)@file_get_contents($f),true);return is_array($j)?$j:[];
}
/** What this pizzeria does not sell: ['toppings'=>[ids],'products'=>[ids]] */
function pp19360_get(int $id): array {
    $r=pp19360_all()[(string)$id]??null;
    return ['toppings'=>pp19360_ids($r['toppings']??null),'products'=>pp19360_ids($r['products']??null)];
}
function pp19360_set(int $id,array $toppings,array $products): bool {
    if($id<1)return false;
    $f=pp19360_file();$dir=dirname($f);
    if(!is_dir($dir)&&!@mkdir($dir,0700,true))return false;
    require_once __DIR__.'/kirjuta-v214200.php';if(!pp214700_aside($f))return false; // v21.0.53: a damaged file is put aside, not written over
    $h=@fopen($f,'c+');if(!$h)return false;
    $ok=false;
    if(flock($h,LOCK_EX)){
        $raw=(string)stream_get_contents($h);$all=json_decode($raw,true);if(!is_array($all))$all=[];
        $t=pp19360_ids($toppings);$p=pp19360_ids($products);
        if(!$t&&!$p)unset($all[(string)$id]);else $all[(string)$id]=['toppings'=>$t,'products'=>$p,'at'=>time()];
        $ok=pp_rewrite($h,json_encode($all,JSON_UNESCAPED_UNICODE),$raw);flock($h,LOCK_UN);
    }
    fclose($h);@chmod($f,0600);return $ok;
}

const PP19360_DRINK='/pepsi|cola|fanta|sprite|7\s*up|mirinda|vesi|water|mahl|juice|jäätee|ice\s*tea|fuze|lipton|red\s*bull|limonaad|neptunas|(?<!\p{L})kali(?!\p{L})|õlu|beer|\d+[.,]?\d*\s*l\b|0[.,]\d+\s*l|jook|drink/iu';

/** The catalog in three groups for the editor: [title => [id => name]] (names sorted). */
function pp19360_catalog(int $id=0): array {
    $f=pp19910_catalog_file($id); // v19.91: of the pizzeria's own site
    $c=is_file($f)?json_decode((string)@file_get_contents($f),true):null;$c=is_array($c)?$c:[];
    $clean=static function(mixed $m):array{$o=[];if(is_array($m))foreach($m as $k=>$v){$k=(int)$k;$v=is_string($v)?trim($v):'';if($k>0&&$v!==''&&preg_match('/\p{L}/u',$v))$o[$k]=$v;}
        uasort($o,static fn($a,$b)=>strcoll(mb_strtolower($a,'UTF-8'),mb_strtolower($b,'UTF-8')));return $o;};
    $t=$clean($c['toppings']??null);$p=$clean($c['products']??null);
    $drinks=[];$other=[];foreach($p as $k=>$v){if(preg_match(PP19360_DRINK,$v))$drinks[$k]=$v;else $other[$k]=$v;}
    return ['toppings'=>['Lisandid'=>$t],'products'=>['Joogid'=>$drinks,'Muud tooted'=>$other]];
}

/** Robinsoni OS → Tooted: one line per pizzeria with how many it does not sell and «Muuda». */
function pp19360_list_html(array $ids,callable $nameOf,callable $brandChip): string {
    $e=static fn(string $s):string=>htmlspecialchars($s,ENT_QUOTES,'UTF-8');
    $all=pp19360_all();
    $h='<section class="panel wide sell36" id="muuk36"><header><h2>Mida pitseeria müüb</h2><p>Mida pitseeria ei müü, seda köök Tootes ei näe ja klient kodulehel tellida ei saa (kui „Otsas kodulehele” on sees).</p></header><ul class="sl36">';
    foreach($ids as $id){$id=(int)$id;$r=$all[(string)$id]??[];$n=count(pp19360_ids($r['toppings']??null))+count(pp19360_ids($r['products']??null));
        $h.='<li><a href="?v=muuk&amp;id='.$id.'"><span class="n">'.$brandChip($id).'<b>'.$e($nameOf($id)).'</b></span><span class="c'.($n?' no':'').'">'.($n?'ei müü '.$n:'müüb kõike').'</span><span class="go">Muuda<i class="ar52" aria-hidden="true"></i></span></a></li>';}
    return $h.'</ul></section>';
}

/** The editor for one pizzeria: checkboxes «Müüme», one Salvesta. Not in the 20-second live views, so a half-done form is never swapped. */
function pp19360_edit_html(int $id,string $name,string $chip,string $csrf,bool $saved,bool $otsasOn,array $siteMissing): string {
    $e=static fn(string $s):string=>htmlspecialchars($s,ENT_QUOTES,'UTF-8');
    $cat=pp19360_catalog($id);$off=pp19360_get($id);
    $h='<p class="back22">'.pp19980_back('?v=kohad#s70'.$id,'Pitseeriad').'</p><section class="panel wide sell36e" id="muuk36e"><header><h2>'.$chip.$e($name).' · mida müüme</h2>';
    $h.='<p>Linnuke = müüme. Ilma linnukeseta toodet köök Tootes ei näe.'.($otsasOn?' Ka kodulehel ei saa klient seda tellida (tahvel saadab selle kodulehele).':' Kodulehte see ei muuda: „Otsas kodulehele” on selle pitseeria Seadetes väljas.').'</p></header>';
    if($saved)$h.='<p class="ok36" role="status">✓ Salvestatud. Tahvel näeb seda 10 minuti jooksul (kohe, kui leht uuesti avatakse).</p>';
    $n=0;foreach($cat as $g)foreach($g as $items)$n+=count($items);
    if(!$n)return $h.'<p class="empty">Toodete nimekirja pole veel. See tuleb, kui mõne pitseeria tahvel on sisse logitud.</p></section>';
    $h.='<form method="post" class="f36"><input type="hidden" name="csrf" value="'.$e($csrf).'"><input type="hidden" name="action" value="sell-save"><input type="hidden" name="id" value="'.$id.'">';
    foreach(['toppings'=>'t','products'=>'p'] as $type=>$field){
        foreach($cat[$type] as $title=>$items){if(!$items)continue;
            $offN=0;foreach($items as $k=>$_)if(in_array($k,$off[$type],true))$offN++;
            $h.='<fieldset class="g36"><legend>'.$e($title).' <small>'.(count($items)-$offN).' / '.count($items).'</small></legend><div class="ch36">';
            foreach($items as $k=>$v){$sold=!in_array($k,$off[$type],true);$miss=in_array($k,$siteMissing[$type]??[],true);
                $h.='<label class="'.($sold?'on':'off').'"><input type="checkbox" name="'.$field.'[]" value="'.$k.'"'.($sold?' checked':'').'><span>'.$e($v).'</span>'.($miss&&$sold?'<em>kodulehel otsas</em>':'').'</label>';}
            $h.='</div></fieldset>';
        }
    }
    // every id the form showed, so an id missing from «sold» means «Ei müü» (ids not shown keep their state)
    foreach(['toppings'=>'st','products'=>'sp'] as $type=>$field)foreach($cat[$type] as $items)foreach($items as $k=>$_)$h.='<input type="hidden" name="'.$field.'[]" value="'.$k.'">';
    return $h.'<button type="submit" class="b36">Salvesta</button></form></section>';
}

/** POST sell-save: shown ids minus ticked ids = not sold; ids the form did not show keep their old state. */
function pp19360_save_post(int $id,array $post): bool {
    $old=pp19360_get($id);$next=[];
    foreach(['toppings'=>['st','t'],'products'=>['sp','p']] as $type=>[$shownF,$soldF]){
        $shown=pp19360_ids($post[$shownF]??null);$sold=pp19360_ids($post[$soldF]??null);
        $keep=array_values(array_diff($old[$type],$shown));
        $next[$type]=array_values(array_unique([...$keep,...array_diff($shown,$sold)]));
    }
    return pp19360_set($id,$next['toppings'],$next['products']);
}

/* What the kitchen tablet put into the site's missing lists because of «Ei müü» (ids that were not missing before),
 * so «Müüme» again takes back only those — never something the pizzeria switched off on the site by itself. */
function pp19360_pushed_file(int $id): string {return dirname(__DIR__).'/private_data/sell-pushed-v19360-'.$id.'.json';}
function pp19360_pushed(int $id): array {
    $f=pp19360_pushed_file($id);$j=is_file($f)?json_decode((string)@file_get_contents($f),true):null;
    return ['toppings'=>pp19360_ids($j['toppings']??null),'products'=>pp19360_ids($j['products']??null)];
}
function pp19360_set_pushed(int $id,array $p): bool {
    $f=pp19360_pushed_file($id);$tmp=$f.'.'.bin2hex(random_bytes(6)).'.tmp';
    if(@file_put_contents($tmp,json_encode(['toppings'=>pp19360_ids($p['toppings']??null),'products'=>pp19360_ids($p['products']??null),'at'=>time()]))===false)return false;
    if(!@rename($tmp,$f)){@unlink($tmp);return false;}@chmod($f,0600);return true;
}
