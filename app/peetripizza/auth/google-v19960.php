<?php
declare(strict_types=1);
/*
 * Peetri Pizza v19.96 (6) — owner 24.12 «Го все»: «hinda meid Google'is» QR at the end of the kitchen ticket.
 * Every pizzeria has its own Google link and its own switch (Robinsoni OS → Seaded → Google'i hinnang), OFF by default. The kitchen page
 * gets only the ready dots of the QR (meta pp-google-qr) and assets/print-v169.js draws them. The customer goes straight to Google.
 * Everybody gets the same neutral line: Google forbids gifts for reviews and asking only happy customers.
 * Data: private_data/os-google-v19960.json {'g':{id:{'url':…,'on':bool}}}.
 */
const PP19966_FILE='os-google-v19960.json';
const PP19966_OK=['saved'=>'Salvestatud. Köök näeb seda pärast lehe värskendamist.','bad'=>'Salvestatud, aga punasega märgitud link ei sobi: see peab olema Google’i arvustuse link.','fail'=>'Ei saanud salvestada (private_data).'];

function pp19966_url_ok(string $u): bool {
    return strlen($u)<=160&&(bool)preg_match('~^https://(?:g\.page/r/[\w-]+(?:/review)?/?|maps\.app\.goo\.gl/[\w-]+/?|goo\.gl/maps/[\w-]+/?|share\.google/[\w-]+/?|search\.google\.com/local/writereview\?placeid=[\w-]+|(?:www\.)?google\.com/maps/[\w./?=&%@,:+!-]+)$~D',$u);
}
function pp19966_all(): array {
    $j=json_decode((string)@file_get_contents(dirname(__DIR__).'/private_data/'.PP19966_FILE),true);$o=[];
    foreach((array)(is_array($j)?($j['g']??[]):[]) as $id=>$r)if(is_array($r)&&(int)$id>0)$o[(int)$id]=['url'=>(string)($r['url']??''),'on'=>($r['on']??false)===true];
    return $o;
}
/** The QR of one kitchen as «size|path», '' when it is off. */
function pp19966_meta(int $id): string {
    try{$r=pp19966_all()[$id]??null;if(!$r||!$r['on']||!pp19966_url_ok($r['url']))return '';
        require_once __DIR__.'/qr-v1865.php';
        return preg_match('/viewBox="0 0 (\d+) \d+".*<path fill="#000" d="([Mhvz0-9 -]+)"/s',pp1865_qr_svg($r['url']),$m)?$m[1].'|'.$m[2]:'';
    }catch(Throwable $e){return '';}
}
function pp19966_post(array $p,array $ids): string {
    $u=(array)($p['u']??[]);$on=(array)($p['on']??[]);$bad=[];
    $ok=pp19950_update(PP19966_FILE,static function(array $j)use($u,$on,$ids,&$bad):array{
        $j['g']=(array)($j['g']??[]);
        foreach($ids as $id){if(!is_string($u[$id]??null))continue;$v=trim($u[$id]);
            if($v===''){unset($j['g'][$id]);continue;}
            if(!pp19966_url_ok($v)){$bad[]=$id;continue;}
            $j['g'][$id]=['url'=>$v,'on'=>!empty($on[$id])];}
        $j['g']=(object)$j['g'];return $j;});
    return !$ok?'fail':($bad?'bad&b96='.implode('.',$bad):'saved');
}
function pp19966_html(string $csrf,array $ids,callable $nameOf,string $ok,string $bad): string {
    $e='pp19950_e';$G=pp19966_all();$B=array_map('intval',explode('.',$bad));
    $o=isset(PP19966_OK[$ok])?'<p class="msg96'.($ok==='saved'?' ok':'').'" role="status">'.$e(PP19966_OK[$ok]).'</p>':'';
    $no=array_values(array_filter($ids,static fn($id)=>($G[$id]['url']??'')===''&&!($ok==='bad'&&in_array((int)$id,$B,true))));$has=array_values(array_diff($ids,$no)); // v21.0.75: with a link on top, the rest in a fold
    $o.='<details class="hw208"><summary>Kust link leida</summary><p class="hint95">Link on Google’i ettevõtteprofiilis: Loe arvustusi → Hangi rohkem arvustusi → kopeeri link. Google keelab arvustuse eest kingitusi lubada.</p></details>'
        .'<form method="post" class="k95 go96"><input type="hidden" name="csrf" value="'.$e($csrf).'"><input type="hidden" name="action" value="g96"><ul>';
    foreach([...$has,...$no] as $i=>$id){$r=$G[$id]??['url'=>'','on'=>false];
        if($has&&$no&&$i===count($has))$o.='</ul><details class="fo78"><summary>Lingita <small>'.count($no).'</small></summary><ul>';
        $o.='<li'.($ok==='bad'&&in_array($id,$B,true)?' class="bad"':'').'><label class="t96"><b>'.$e($nameOf($id)).'</b><input type="url" name="u['.$id.']" maxlength="160" value="'.$e($r['url']).'" placeholder="https://g.page/r/…/review"></label><label class="chk96"><input type="checkbox" name="on['.$id.']" value="1"'.($r['on']?' checked':'').'> Tšekil</label></li>';}
    return $o.'</ul>'.($has&&$no?'</details>':'').'<div class="act95"><button type="submit" class="primary">Salvesta</button></div></form>';
}
