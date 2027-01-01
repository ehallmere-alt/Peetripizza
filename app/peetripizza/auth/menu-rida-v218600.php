<?php
declare(strict_types=1);
/*
 * Peetri Pizza v21.0.86 (owner 01.01.2027, items 295–300) — the rows of the menu behind the QR (m.php).
 * Favourites of this pizzeria first, one word for «spicy» and «no meat», big and small of the same thing in one row, the button «Telli».
 * Only what we know: no sales = no favourites, an unknown topping = no word. Read only, no cookie, nothing about the visitor.
 */
const PP218600_T=['et'=>['Lemmik','Vürtsikas','Lihata','väike','suur','Telli','Internetti pole. See on varem avatud menüü, hinnad võivad olla muutunud.'],
 'ru'=>['Любимая','Острая','Без мяса','маленький','большой','Заказать','Нет интернета. Это меню, открытое раньше, цены могли измениться.'],
 'en'=>['Favourite','Spicy','No meat','small','large','Order','No internet. This is the menu you opened before, prices may have changed.']];
const PP218600_MIN=5; // sold less often in 30 days = not a favourite yet

/** Names of up to three pizzas this pizzeria sold most in 30 days. */
function pp218600_top(int $id,array $pizzas,DateTimeImmutable $now): array {
    $by=[];foreach($pizzas as $p)if($p['c']!==null&&pp205000_toppings($p)!==null)$by[pp203000_key((string)$p['n'])]=$p;
    $o=[];foreach(pp203800_sold($id,$by,$now) as $k=>$q)if($q>=PP218600_MIN&&count($o)<3)$o[]=(string)$by[$k]['n'];
    return $o;
}
/** [name => [[class, word],…]] */
function pp218600_tags(array $pizzas,array $top,string $l): array {
    $T=PP218600_T[$l];$o=[];
    foreach($pizzas as $p){$n=(string)$p['n'];$t=pp205000_toppings($p);if($t===null)continue;$a=[];
        if(in_array($n,$top,true))$a[]=['le86',$T[0]];
        if(pp205000_hot($p,$t))$a[]=['te86',$T[1]];
        if(pp205000_kind($t)===3)$a[]=['li86',$T[2]];
        if($a)$o[$n]=$a;}
    return $o;
}
/** Rows of the first section with the favourites on top, the rest stays in the order of the site. */
function pp218600_sort(array $rows,array $top): array {
    $a=[];foreach($top as $n)foreach($rows as $r)if($r[0]===$n){$a[]=$r;break;}
    foreach($rows as $r)if(!in_array($r[0],$top,true))$a[]=$r;
    return $a;
}
/** «X suur» + «X väike» with the same toppings → one row «X» with two prices: $r[2] = [[word, price],[word, price]]. */
function pp218600_pair(array $rows,string $l): array {
    $set=static function(string $s):array{$x=array_filter(array_map(static fn($y)=>mb_strtolower(trim($y),'UTF-8'),explode(',',$s)),static fn($y)=>$y!=='');sort($x);return $x;};
    $key=static fn(array $r):?array=>preg_match('/^(.+?)\s+(suur|väike)$/iuD',(string)$r[0],$m)?[$m[1],mb_strtolower($m[2],'UTF-8')]:null;
    $by=[];foreach($rows as $i=>$r)if(($k=$key($r))&&$r[2]!==null)$by[mb_strtolower($k[0],'UTF-8')][$k[1]][]=$i;
    $o=[];$skip=[];
    foreach($rows as $i=>$r){
        if(isset($skip[$i]))continue;$k=$key($r);$g=$k?($by[mb_strtolower($k[0],'UTF-8')]??[]):[];
        if(count($g['suur']??[])===1&&count($g['väike']??[])===1){$b=$rows[$g['suur'][0]];$s=$rows[$g['väike'][0]];
            if($set((string)$b[1])===$set((string)$s[1])&&$b[4]==$s[4]){$skip[$g['suur'][0]]=$skip[$g['väike'][0]]=true;$T=PP218600_T[$l];
                $o[]=[$k[0],$b[1],[[$T[3],$s[2]],[$T[4],$b[2]]],$b[3]!==''?$b[3]:$s[3],$b[4]];continue;}}
        $o[]=$r;
    }
    return $o;
}
