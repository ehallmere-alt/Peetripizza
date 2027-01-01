<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/auth/site-ids-v19900.php'; // v19.91
/** Read-only Peetri Pizza kitchen DTO. No credentials or raw records. v17.7: customer phone is passed to the signed-in kitchen only (customerPhone), never logged. */
function pp150_text(mixed $v,int $max=150): string {
    if (!is_scalar($v)) return '';
    $text=trim(preg_replace('/[\x{0000}-\x{001F}\x{007F}]/u',' ',(string)$v)??'');
    return function_exists('mb_substr') ? mb_substr($text,0,$max,'UTF-8') : substr($text,0,$max);
}
function pp150_label(mixed $v): string {
    if(is_array($v)){
        foreach(['name','title','label','value','et'] as $k) if(isset($v[$k])&&is_scalar($v[$k]))return pp150_text($v[$k]);
        return '';
    }
    return pp150_text($v);
}
/** v18.46.1 owner: «Половину начинок на эстонском половина на англ» — the site sends removed toppings in English
 *  (Pineapple, Sweet pepper) and added ones in Estonian (Rukola). One language on the card: the pizzeria's own
 *  topping list (id → Estonian name, cached by api/site-status.php) first, then a fixed English → Estonian list. */
function pp1846_et_name(mixed $t): string {
    static $cats=[]; // v19.91: by site
    $v=pp150_label($t);
    if(is_array($t)){
        $f=pp19910_catalog_file(pp19910_order_id());
        if(!isset($cats[$f])){$j=is_file($f)?json_decode((string)@file_get_contents($f),true):null;$cats[$f]=is_array($j)&&is_array($j['toppings']??null)?$j['toppings']:[];}
        $cat=$cats[$f];
        foreach(['topping_id','toppingId','id'] as $k){if(isset($t[$k])&&is_scalar($t[$k])&&isset($cat[(string)$t[$k]])&&is_string($cat[(string)$t[$k]])&&$cat[(string)$t[$k]]!==''){$v=pp150_text($cat[(string)$t[$k]]);break;}}
    }
    static $EN=['pineapple'=>'Ananass','sweet pepper'=>'Paprika','bell pepper'=>'Paprika','pepper'=>'Paprika','paprika'=>'Paprika','red pepper'=>'Punane paprika',
      'onion'=>'Sibul','onions'=>'Sibul','red onion'=>'Punane sibul','fried onion'=>'Praetud sibul','spring onion'=>'Roheline sibul','green onion'=>'Roheline sibul',
      'mushroom'=>'Šampinjonid','mushrooms'=>'Šampinjonid','champignons'=>'Šampinjonid','olives'=>'Oliivid','olive'=>'Oliivid','black olives'=>'Mustad oliivid','green olives'=>'Rohelised oliivid',
      'ham'=>'Sink','bacon'=>'Peekon','salami'=>'Salaami','chicken'=>'Kana','grilled chicken'=>'Grillkana','beef'=>'Veiseliha','minced meat'=>'Hakkliha','ground beef'=>'Hakkliha','sausage'=>'Vorst','kebab'=>'Kebab',
      'tomato'=>'Tomat','tomatoes'=>'Tomat','cherry tomatoes'=>'Kirsstomatid','sun-dried tomatoes'=>'Päikesekuivatatud tomatid','sundried tomatoes'=>'Päikesekuivatatud tomatid',
      'garlic'=>'Küüslauk','cheese'=>'Juust','blue cheese'=>'Sinihallitusjuust','feta'=>'Fetajuust','feta cheese'=>'Fetajuust','parmesan'=>'Parmesan','cheddar'=>'Cheddar',
      'arugula'=>'Rukola','rucola'=>'Rukola','rocket'=>'Rukola','spinach'=>'Spinat','basil'=>'Basiilik','oregano'=>'Pune','corn'=>'Mais','sweetcorn'=>'Mais',
      'tuna'=>'Tuunikala','shrimp'=>'Krevetid','shrimps'=>'Krevetid','prawns'=>'Krevetid','seafood'=>'Mereannid','salmon'=>'Lõhe','anchovies'=>'Anšoovised',
      'cucumber'=>'Kurk','pickles'=>'Hapukurk','pickled cucumber'=>'Hapukurk','jalapeno'=>'Jalapeño','jalapeño'=>'Jalapeño','chili'=>'Tšilli','chilli'=>'Tšilli','chili pepper'=>'Tšillipipar',
      'egg'=>'Muna','capers'=>'Kappar','artichoke'=>'Artišokk','zucchini'=>'Suvikõrvits','broccoli'=>'Brokoli','eggplant'=>'Baklažaan','pear'=>'Pirn','honey'=>'Mesi','avocado'=>'Avokaado',
      // v19.0.1 owner 14.12: «видел soft mozzarella, переведи все начинки» — cheese swaps and a few more toppings in Estonian.
      'soft mozzarella'=>'Pehme mozzarella','fresh mozzarella'=>'Pehme mozzarella','mozzarella'=>'Mozzarella','grated mozzarella'=>'Riivitud mozzarella','shredded mozzarella'=>'Riivitud mozzarella',
      'vegan'=>'Vegan juust','vegan cheese'=>'Vegan juust','vegan mozzarella'=>'Vegan juust','extra cheese'=>'Lisajuust','double cheese'=>'Lisajuust',
      'goat cheese'=>'Kitsejuust','cream cheese'=>'Toorjuust','gorgonzola'=>'Gorgonzola','pepperoni'=>'Pepperoni','chorizo'=>'Chorizo','prosciutto'=>'Prosciutto','meatballs'=>'Lihapallid',
      'pulled pork'=>'Sealiha','pork'=>'Sealiha','turkey'=>'Kalkun','hot dog'=>'Viiner','wiener'=>'Viiner','sausages'=>'Vorst','ham and cheese'=>'Sink ja juust',
      'red onions'=>'Punane sibul','caramelized onion'=>'Karamelliseeritud sibul','leek'=>'Porrulauk','peppers'=>'Paprika','hot peppers'=>'Tšillipipar','peperoncini'=>'Peperoncini',
      'banana'=>'Banaan','peach'=>'Virsik','fig'=>'Viigimari','walnuts'=>'Kreeka pähklid','nuts'=>'Pähklid','dill'=>'Till','parsley'=>'Petersell','herbs'=>'Ürdid','lettuce'=>'Salat',
      'hollandaise'=>'Hollandaise kaste','bbq'=>'BBQ kaste','barbecue sauce'=>'BBQ kaste','sweet chili sauce'=>'Magus tšillikaste','sweet chili'=>'Magus tšillikaste','curry sauce'=>'Karrikaste','sour cream'=>'Hapukoor','white sauce'=>'Valge kaste','mayo'=>'Majonees','mayonnaise'=>'Majonees',
      'tomato sauce'=>'Tomatikaste','cream sauce'=>'Koorekaste','garlic sauce'=>'Küüslaugukaste','bbq sauce'=>'BBQ kaste','pesto'=>'Pesto','sauce'=>'Kaste'];
    $k=strtolower(trim($v));
    return $EN[$k]??$v;
}
// v18.35: the base sauce / cheese every pizza has anyway (upstream codes guessed: "sauce", "regular", "tomato", plain "cheese"…).
function pp150_is_default(string $v,string $label): bool {
    $x=strtolower(trim(preg_replace('/[\s_-]+/',' ',$v)??''));
    $common=['regular','default','standard','normal','tavaline','classic','basic','yes','true','1','base'];
    if(in_array($x,$common,true))return true;
    if($label==='Kaste')return in_array($x,['sauce','tomato','tomato sauce','tomatoes','tomatokaste','tomatikaste','pizza sauce','pizzakaste','red','red sauce','marinara'],true);
    if($label==='Juust')return in_array($x,['cheese','juust','tavaline juust','regular cheese'],true); // owner: the usual is plain "juust"; any mozzarella / vegan is a swap;
    return false;
}
function pp150_epoch(mixed $value): ?int {
    if($value===null||$value==='')return null;
    if(is_numeric($value)){
        $num=(float)$value;
        if($num<=0)return null;
        // Upstream may use seconds or milliseconds. Reject unreasonable dates.
        $ms=$num>=1e11?(int)$num:(int)round($num*1000);
        return $ms>=946684800000&&$ms<=4102444800000?$ms:null;
    }
    if(!is_string($value)||strlen($value)>80)return null;
    $timestamp=strtotime($value);
    return $timestamp!==false&&$timestamp>=946684800&&$timestamp<=4102444800?$timestamp*1000:null;
}
function pp150_products(array $order):array {
    $products=[];
    foreach(['pizzas','simpleProducts'] as $field){
        if(isset($order[$field])&&is_array($order[$field])) foreach($order[$field] as $entry)if(is_array($entry))$products[]=$entry;
    }
    if($products)return $products;
    foreach(['items','products','order_items'] as $field){
        if(isset($order[$field])&&is_array($order[$field]))return array_values($order[$field]);
    }
    return [];
}
function pp150_items(array $order):array {
    $result=[];
    foreach(array_slice(pp150_products($order),0,60) as $item){
        if(!is_array($item))continue;
        $name='';
        foreach(['product_name','name','pizzaName','productName','title','product','pizza'] as $key){
            $name=pp150_label($item[$key]??null); if($name!=='')break;
        }
        if($name==='')$name='Toode (nimi puudub)';
        $size=pp150_label($item['size']??$item['pizzaSize']??null);
        if($size!=='')$name.=' ('.$size.')';
        $spec=[];
        foreach(['base'=>'Põhi','dough'=>'Põhi','doughType'=>'Põhi','rim'=>'Äär','cheese'=>'Juust','sauce'=>'Kaste','sauceType'=>'Kaste','sauce_type'=>'Kaste','pizzaSauce'=>'Kaste','baseSauce'=>'Kaste','packaging'=>'Pakend'] as $key=>$label){
            // v18.32 owner: "может быть замена соуса" — sauce field names are guessed (read-only); first one wins.
            $v=pp150_label($item[$key]??null);
            if($v==='')continue;
            // v18.35 owner: "Касте можно убрать, ставить если только есть замена или дополнительный соус".
            // The pizza's usual sauce / cheese is not a change, so it is not shown (card and ticket).
            if(($label==='Kaste'||$label==='Juust')&&pp150_is_default($v,$label))continue;
            if($label==='Kaste'||$label==='Juust')$v=pp1846_et_name($v); // v19.0.1: «soft mozzarella» → «Pehme mozzarella»
            if(($label==='Põhi'||$label==='Kaste') && count(array_filter($spec,fn($s)=>str_starts_with($s,$label.':'))))continue;
            $spec[]=$label.': '.$v;
        }
        // v18.35 owner: "2x pepperoni" was missing. Count every added topping with its amount (quantity/amount/count,
        // or the same topping listed twice), so "pepperoni" ×2 shows as "2x pepperoni". A topping of the pizza itself
        // with an amount above 1 (double portion) is shown too. Field names are guessed (read-only).
        $addedN=[];
        // v18.72 owner 12.12: «дип соуса и напитки сделай отдельной строкой, чтобы не путались с начинками».
        // On peetripizza.ee a dip (Dipikaste Küüslauk / Ranch, Chipotle Dip, Wings Dip) is added to the pizza as a topping.
        // It is not put on the pizza, so it leaves the topping list and becomes its own product line after the pizza
        // ("2× Dipikaste Küüslauk"); the card, ÄRA UNUSTA, the ticket and Valmis then show it under KASTMED.
        $dipN=[];
        $isDip=static fn(string $v):bool=>(bool)preg_match('/dip/iu',$v);
        $addTop=static function(mixed $t,int $times=1)use(&$addedN,&$dipN,$isDip):void{
            $v=pp1846_et_name($t);if($v==='')return;
            $q=1;
            if(is_array($t))foreach(['quantity','qty','amount','count','times','multiplier','portions'] as $qk){if(isset($t[$qk])&&is_numeric($t[$qk])){$q=max(1,min(9,(int)$t[$qk]));break;}}
            if($isDip($v)){$dipN[$v]=($dipN[$v]??0)+$q*$times;return;}
            $addedN[$v]=($addedN[$v]??0)+$q*$times;
        };
        $addedKeys=['addedToppings','additionalToppings','extraToppings','extras','additions','added_toppings','additional_toppings','extra_toppings','toppingsAdded','addons','addOns'];
        foreach($addedKeys as $key){
            if(!isset($item[$key])||!is_array($item[$key]))continue;
            foreach(array_slice($item[$key],0,40) as $t)$addTop($t);
        }
        // v18.35 real shape (order-shape.php, 30.11): pizzas[].toppings[] = {topping_id, name, isSauce, isOriginal}, no amount.
        // isOriginal=false → the customer added it (the same one twice → "2x"); added on top of the pizza's own → "topelt".
        // A sauce (isSauce) that is not the pizza's own → "Kaste: name" (swap or extra sauce); the pizza's own sauce is not shown.
        $orig=[];$origN=[];$sauces=[];
        if(isset($item['toppings'])&&is_array($item['toppings'])){
            foreach(array_slice($item['toppings'],0,50) as $t){
                if(!is_array($t))continue;
                $v=pp1846_et_name($t);if($v==='')continue;
                $isOrig=array_key_exists('isOriginal',$t)?in_array($t['isOriginal'],[true,1,'1','true'],true):null;
                $isSauce=in_array($t['isSauce']??false,[true,1,'1','true'],true);
                $flag=$t['isExtra']??$t['is_extra']??$t['added']??$t['additional']??false;
                $isAdded=in_array($flag,[true,1,'1','true'],true)||$isOrig===false;
                if($isOrig!==true&&$isDip($v)){$dipN[$v]=($dipN[$v]??0)+1;continue;} // v18.72: a dip is its own line
                if($isOrig===true){$orig[$v]=true;$origN[$v]=($origN[$v]??0)+1;}
                if($isAdded&&$isSauce){$sauces[$v]=($sauces[$v]??0)+1;continue;}
                $q=null;foreach(['quantity','qty','amount','count','times','multiplier','portions'] as $qk){if(isset($t[$qk])&&is_numeric($t[$qk])){$q=(int)$t[$qk];break;}}
                if($isAdded)$addTop($t);
                elseif($q!==null&&$q>1)$addTop($t); // a pizza's own topping, double portion
            }
        }
        // v18.38 owner: "пепперони так и не появилась" — the pizza's own topping listed twice (both isOriginal) is a double
        // portion too: show it as "x2 pepperoni" like the panel does.
        foreach($origN as $v=>$n){if($n>1&&!isset($addedN[$v]))$addedN[$v]=$n-1;}
        foreach($sauces as $v=>$n)$spec[]='Kaste: '.($n>1?$n.'x ':'').str_replace(';',',',$v);
        $added=[];
        foreach(array_slice($addedN,0,30,true) as $v=>$n){
            // extra on top of the pizza's own topping counts the own one too: own + 1 added = "x2 pepperoni"
            // v18.36 owner: "Не topelt а x2" → "x2 pepperoni" (count in total, like the panel)
            // v18.38 owner: "Если два раза добавка то 2x, если просто одна ещё тогда просто +" → count the additions only.
            $added[]=($n>1?$n.'x ':'').$v;
        }
        // v17.54: toppings the customer does NOT want -> "Ilma: x" (red "−" chip on the card). Field names guessed, read-only.
        $removed=[];
        foreach(['removedToppings','removed_toppings','excludedToppings','excluded_toppings','withoutToppings','without_toppings','removed','excluded','without'] as $key){
            if(!isset($item[$key])||!is_array($item[$key]))continue;
            foreach(array_slice($item[$key],0,25) as $t){$v=pp1846_et_name($t);if($v!=='')$removed[]=$v;}
        }
        if(isset($item['toppings'])&&is_array($item['toppings'])){
            foreach(array_slice($item['toppings'],0,50) as $t){
                if(!is_array($t))continue;
                $flag=$t['isRemoved']??$t['is_removed']??$t['removed']??$t['excluded']??$t['is_excluded']??false;
                // v18.35: a topping of the pizza with amount 0 is left out too (guessed shape).
                $zero=false;foreach(['quantity','qty','amount','count'] as $qk){if(isset($t[$qk])&&is_numeric($t[$qk])){$zero=(int)$t[$qk]===0;break;}}
                if(!in_array($flag,[true,1,'1','true'],true)&&!$zero)continue;
                $v=pp1846_et_name($t);if($v!=='')$removed[]=$v;
            }
        }
        // v19.21 owner 17.12: «что за half and half pizza?» — a «Half and half» pizza is two halves with different pizzas.
        // The site sends `pizzas[].halves` (seen in order-shape 30.11), but what one half looks like is not confirmed yet,
        // so several shapes are read: a list of halves or {left,right}/{first,second}; a half is a name or
        // {name|pizzaName|pizza:{name}…, toppings[] {name,isOriginal,isRemoved…}, addedToppings[], removedToppings[]}.
        // Each half becomes «½: Margherita + jalapeno − sibul» (card chip «½ …», own «½» line on the ticket).
        foreach(pp19210_halves($item['halves']??$item['half']??$item['pizzaHalves']??$item['halfPizzas']??null) as $h)$spec[]='½: '.str_replace(';',',',$h);
        foreach(array_slice(array_unique($removed),0,25) as $v)$spec[]='Ilma: '.str_replace(';',',',$v);
        if($added)$spec[]='Lisandid: '.implode(', ',$added);
        if($spec)$name.=' — '.implode('; ',$spec);
        $quantity=$item['quantity']??$item['qty']??1;
        $quantity=is_numeric($quantity)?(int)$quantity:1;
        $result[]=[pp150_text($name,1000),max(1,min(99,$quantity))];
        foreach(array_slice($dipN,0,10,true) as $v=>$n)$result[]=[pp150_text($v,400),max(1,min(99,$n*max(1,$quantity)))];
    }
    return $result;
}
/** v19.21: halves of a «Half and half» pizza → ['Margherita + jalapeno − sibul', 'Pepperoni']. Shape guessed (read-only). */
function pp19210_halves(mixed $raw): array {
    if(!is_array($raw)||!$raw)return [];
    $list=array_is_list($raw)?$raw:[];
    if(!$list){
        foreach([['left','right'],['first','second'],['firstHalf','secondHalf'],['first_half','second_half'],['leftHalf','rightHalf'],['left_half','right_half'],['1','2']] as [$a,$b]){
            if(array_key_exists($a,$raw)||array_key_exists($b,$raw)){$list=[$raw[$a]??null,$raw[$b]??null];break;}
        }
        if(!$list)$list=array_values($raw);
    }
    $out=[];
    foreach(array_slice($list,0,4) as $h){
        if(is_scalar($h)){$t=pp150_text($h,60);if($t!==''&&!is_numeric($t))$out[]=$t;continue;}
        if(!is_array($h))continue;
        $name='';
        foreach(['name','pizzaName','pizza_name','productName','product_name','title','pizza','product'] as $k){$name=pp150_label($h[$k]??null);if($name!=='')break;}
        $plus=[];$minus=[];
        foreach(['addedToppings','additionalToppings','extraToppings','extras','added_toppings','additional_toppings','extra_toppings'] as $k){
            if(isset($h[$k])&&is_array($h[$k]))foreach(array_slice($h[$k],0,15) as $t){$v=pp1846_et_name($t);if($v!=='')$plus[]=$v;}
        }
        foreach(['removedToppings','removed_toppings','excludedToppings','withoutToppings','without_toppings','removed','without'] as $k){
            if(isset($h[$k])&&is_array($h[$k]))foreach(array_slice($h[$k],0,15) as $t){$v=pp1846_et_name($t);if($v!=='')$minus[]=$v;}
        }
        if(isset($h['toppings'])&&is_array($h['toppings']))foreach(array_slice($h['toppings'],0,30) as $t){
            if(!is_array($t))continue;
            $v=pp1846_et_name($t);if($v==='')continue;
            $yes=static fn($x)=>in_array($x,[true,1,'1','true'],true);
            if($yes($t['isRemoved']??$t['is_removed']??$t['removed']??$t['excluded']??false)){$minus[]=$v;continue;}
            if(array_key_exists('isOriginal',$t)&&!$yes($t['isOriginal'])&&!preg_match('/dip/iu',$v))$plus[]=$v;
        }
        if($name===''&&!$plus&&!$minus)continue;
        $plusN=array_count_values($plus);$parts=[$name!==''?$name:'Pool'];
        foreach(array_slice($plusN,0,10,true) as $v=>$n)$parts[]='+ '.($n>1?$n.'x ':'').$v;
        foreach(array_slice(array_unique($minus),0,10) as $v)$parts[]='− '.$v;
        $out[]=pp150_text(implode(' ',$parts),320);
    }
    return $out;
}
function pp150_clean_order(array $order): array {
    $states=['new'=>'new','pending'=>'new','received'=>'new','sent'=>'new','waiting'=>'new',
        'confirmed'=>'active','accepted'=>'active','preparing'=>'active','in_progress'=>'active','processing'=>'active',
        'ready'=>'done','completed'=>'done','picked_up'=>'done','delivered'=>'done',
        'cancelled'=>'cancelled','canceled'=>'cancelled','declined'=>'cancelled'];
    $rawStatus=strtolower(trim((string)($order['status']??$order['state']??'')));
    $status=$states[$rawStatus]??'active'; // Conservative fallback, never mark unknown state as new.
    $native=pp150_text($order['id']??$order['orderId']??$order['order_id']??'',100);
    $public=pp150_text($order['order_number']??$order['number']??'',40);
    $dateSource=$order['time_sent']??$order['created_at']??$order['created']??null;
    $stable=$native!==''?'id:'.$native:($public!==''?'number:'.$public.'|'.(string)$dateSource:'fingerprint:'.json_encode([
        $dateSource, pp150_products($order),$order['total_amount']??$order['amount']??null
    ],JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE));
    $id='live-'.substr(hash('sha256',$stable),0,24);
    $number=preg_replace('/[^0-9A-Za-z._-]/','',$public!==''?$public:$native);
    if($number==='')$number='teadmata';
    $created=pp150_epoch($order['time_confirmed']??null)
        ??pp150_epoch($order['time_sent']??null)
        ??pp150_epoch($order['created_at']??$order['created']??null)
        ??time()*1000;
    $expected=pp150_epoch($order['time_expected']??$order['expected_at']??null);
    // v18.56.2: for kuller orders time_expected is when the CUSTOMER gets the pizza (cooking + estimated_delivery_minutes).
    // The official panel shows the kitchen "ready by" = time_expected minus estimated_delivery_minutes
    // (07.12 order 261207-4: accepted 19:44 with 20 min, time_expected 20:19, panel ready 20:04). Use the same for the kitchen.
    $pp18562_deliv=$order['estimated_delivery_minutes']??null;
    if($expected!==null&&str_contains(strtolower(pp150_text($order['serving']??'',60)),'deliver')&&is_numeric($pp18562_deliv)&&(int)$pp18562_deliv>0&&(int)$pp18562_deliv<=240){
        $expected-= (int)$pp18562_deliv*60000;
    }
    $estimated=max(1,min(240,(int)($order['estimated_minutes']??20)));
    $minutes=$expected!==null?max(1,min(1440,(int)round(($expected-$created)/60000))):$estimated;
    $due=$expected??($created+$minutes*60000);
    $completed=pp150_epoch($order['time_completed']??$order['time_ready']??null);
    // v18.55: pre-order (peetripizza.ee "timing":"preorder"). time_expected = when the customer comes;
    // the official panel shows "start - ready" = time_expected minus estimated_minutes (e.g. 18:55 - 19:15).
    $preorder=strtolower(trim((string)($order['timing']??'')))==='preorder'&&$expected!==null;
    $startAt=$preorder?$expected-$estimated*60000:null;
    // v17.7: same number as the Peetri Pizza panel: YYMMDD-<daily number>, e.g. 261111-2.
    if(preg_match('/^\d{1,5}$/',$public)){$d=(new DateTimeImmutable('@'.intdiv((int)$created,1000)))->setTimezone(new DateTimeZone('Europe/Tallinn'));$number=$d->format('ymd').'-'.$public;}
    $comments='';
    foreach(['customer_comment','customerComment','kitchen_comment','order_comment','note','notes'] as $key){
        $comments=pp150_text($order[$key]??null,1000);if($comments!=='')break;
    }
    return ['id'=>$id,'number'=>substr($number,0,24),'status'=>$status,
        'items'=>pp150_items($order),'amount'=>max(0,(float)($order['total_amount']??$order['amount']??0)),
        'created'=>$created,'minutes'=>$minutes,'deadline'=>$due,'deadlineSource'=>$expected!==null?'official':'estimated','preorder'=>$preorder,'startAt'=>$startAt,
        'serving'=>str_contains(strtolower(pp150_text($order['serving']??'',60)),'deliver')?'delivery':'takeAway',
        // v17.7: eaten in the pizzeria -> no box needed.
        'dineIn'=>(bool)preg_match('/dine|eat.?in|here|kohapeal|restaurant|table|in.?house|on.?site/i',pp150_text($order['serving']??$order['delivery_type']??'',60)),
        'payment'=>pp150_text($order['payment_type']??'—',24),
        // v18.76 owner 12.12: orders handed over in the official Peetri panel (site status completed / picked_up / delivered)
        // count as handed over here too, so they don't wait in «Valmis · ootab üleandmist».
        'siteHanded'=>in_array($rawStatus,['completed','picked_up','delivered'],true),
        'completed'=>$completed??0,'customerName'=>pp_kitchen_customer_name($order),'customerPhone'=>pp_kitchen_customer_phone($order),
        // v18.35: delivery address for the kitchen card (delivery orders only, kitchen session only, never logged).
        'customerAddress'=>str_contains(strtolower(pp150_text($order['serving']??'',60)),'deliver')&&function_exists('pp_kitchen_customer_address')?pp_kitchen_customer_address($order):'',
        // v21.0.61: flat, staircase, door code: the site keeps them apart from the address (delivery_notes). Delivery only, never logged.
        'addressNote'=>str_contains(strtolower(pp150_text($order['serving']??'',60)),'deliver')?pp150_text($order['delivery_notes']??null,200):'',
        // v18.59: customer's stars from peetripizza.ee (feedback {taste,service,process}, 1-5). Numbers only, no text.
        'rating'=>pp1859_rating($order['feedback']??null),
        // v18.61 (owner «добавь отзывы и оценки в статистику»): the customer's own review words, if the site sends any. Max 400 chars.
        'ratingText'=>pp1861_feedback_text($order),
        // v18.74 (owner: «видеть как далеко курьер»): Wolt Drive times from the order's woltShipmentPromise, exactly what the
        // official panel shows (pickup HH:mm, dropOff.scheduledTime HH:mm). Times only: no promise id, no courier data.
        'wolt'=>pp1874_wolt($order),
        'note'=>$comments,'preview'=>true];
}
function pp1874_wolt(array $order): ?array {
    $w=$order['woltShipmentPromise']??null;if(!is_array($w))return null;
    $drop=is_array($w['dropOff']??null)?$w['dropOff']:[];
    $pickup=pp150_epoch($w['pickup']??null);
    $at=pp150_epoch($drop['scheduledTime']??null);
    $eta=$drop['etaMinutes']??null;
    if($pickup===null&&$at===null)return null;
    return ['pickup'=>$pickup,'drop'=>$at,'eta'=>is_numeric($eta)&&(int)$eta>0&&(int)$eta<=600?(int)$eta:null];
}
function pp1861_feedback_text(array $order): string {
    $f=$order['feedback']??null;$cands=[];
    if(is_array($f))foreach(['comment','text','message','review','feedback','note','description'] as $k)$cands[]=$f[$k]??null;
    foreach(['feedback_comment','feedbackComment','review_comment','review'] as $k)$cands[]=$order[$k]??null;
    foreach($cands as $c)if(is_string($c)){$t=pp150_text($c,400);if($t!=='')return $t;}
    // v18.95: the site's own key for the words is not known yet; take any text in feedback that is not a number
    if(is_array($f))foreach($f as $k=>$v)if(is_string($v)&&!is_numeric($v)&&!preg_match('/^(\d{4}-\d\d-\d\d|[a-f0-9]{24})/',$v)&&!in_array($k,['id','order_id','created_at','updated_at','type'],true)){$t=pp150_text($v,400);if(mb_strlen($t,'UTF-8')>=2)return $t;}
    return '';
}
function pp1859_rating(mixed $f): ?array {
    if(!is_array($f))return null;
    $out=[];
    foreach(['taste','service','process'] as $k){$v=$f[$k]??null;if(is_array($v))$v=$v['value']??$v['rating']??$v['score']??null;
        if(is_numeric($v)&&(float)$v>=1&&(float)$v<=5)$out[$k]=round((float)$v,1);}
    return $out?$out:null;
}
