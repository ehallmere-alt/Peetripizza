<?php
declare(strict_types=1);
/*
 * Peetri Pizza v21.0.92 (owner 01.01.2027, item 301 «Пицца на твоём столе») — a pizza on the guest's own table through the camera of the phone,
 * in its real size, small next to large. No app: iPhone opens a USDZ file in Quick Look, Android a GLB file in Scene Viewer (both are parts of the phone).
 * The files are made here from a round photo (assets/laud-v219200/) and the diameters the owner has written (os-retsept-v203000.php): no diameter =
 * nothing is offered, we never guess a size. Public, read only, no cookie, nothing about the visitor; the camera picture never leaves the phone.
 */
const PP219200_T=['et'=>['Pitsa sinu laual','väike','suur','Mõlemad','Vaata oma laual','Suuna kaamera lauale. Pitsa ilmub sinna päris suuruses, pilt jääb ainult sinu telefoni.','Selles seadmes pitsat lauale panna ei saa. Proovi teise telefoniga.','Tagasi menüüsse','Puuduta pitsa pilti ja vaata seda oma laual päris suuruses.','Väike','Suur','Suur on %s korda suurem'],
 'ru'=>['Пицца на твоём столе','маленькая','большая','Обе','Посмотреть на своём столе','Наведи камеру на стол. Пицца появится там в настоящем размере, картинка остаётся только в твоём телефоне.','На этом устройстве поставить пиццу на стол нельзя. Попробуй с другого телефона.','Назад в меню','Нажми на фото пиццы и посмотри на неё у себя на столе в настоящем размере.','Маленькая','Большая','Большая в %s раза больше'],
 'en'=>['Pizza on your table','small','large','Both','See it on your table','Point the camera at the table. The pizza appears there in its real size, the picture stays in your phone.','This device can not put the pizza on your table. Try another phone.','Back to the menu','Tap the photo of a pizza to see it on your table in its real size.','Small','Large','The large one is %s× the size']];
const PP219200_GAP=0.03; // metres between two pizzas
const PP219200_SEG=72;

/** ['v'=>cm of the small thin pizza, 's'=>cm of the large one]; a size nobody has written is not there. */
function pp219200_cm(): array {
    $d=pp203000_dia();$o=[];if(isset($d[0]))$o['v']=$d[0];if(isset($d[1]))$o['s']=$d[1];
    return isset($o['v'],$o['s'])&&$o['v']>=$o['s']?[]:$o; // mixed up: better nothing than a wrong size
}
/** The round photo of a pizza, '' = none. */
function pp219200_key(string $name,string $brand): string {
    $k=rawurldecode(basename(pp203800_photo($name,$brand),'.webp'));
    return $k!==''&&pp219200_file($k)!==''?$k:'';
}
function pp219200_file(string $k): string {$f=dirname(__DIR__).'/assets/laud-v219200/'.$k.'.jpg';return preg_match('/^(?:peetri|pappa)-[a-z0-9]{6,40}$/D',$k)&&is_file($f)?$f:'';}
/** name => key, for the rows of the menu; [] = the diameters are not written yet */
function pp219200_all(array $pizzas,string $brand): array {
    if(!pp219200_cm())return [];
    $o=[];foreach($pizzas as $p)if(empty($p['hh'])&&($k=pp219200_key((string)$p['n'],$brand))!=='')$o[(string)$p['n']]=$k;
    return $o;
}
/** Radii in metres of what is asked: v | s | m (both). */
function pp219200_radii(string $s,array $cm): array {
    $w=$s==='m'?['v','s']:[$s];$o=[];foreach($w as $x){if(!isset($cm[$x]))return [];$o[]=$cm[$x]/200;}
    return $o;
}

/* ---------- the shape ---------- */
/** One pizza: a low disc with a raised crust. Y is up, metres. ['p'=>[[x,y,z]…],'n'=>…,'t'=>[[u,v]…] (v from the top),'i'=>[int…]] */
function pp219200_mesh(float $r,float $dx): array {
    // [part of the radius, height in metres, part of the photo]; the edge takes its colour from the crust
    $R=[[0.0,.010,0.0],[.45,.0105,.45],[.84,.0105,.84],[.89,.014,.885],[.935,.0175,.925],[.97,.016,.95],[.993,.011,.965],[1.0,.006,.972],[.985,.0,.96]];
    $P=[];$N=[];$T=[];$I=[];$n=PP219200_SEG;$m=count($R);
    foreach($R as $k=>[$q,$h,$u]){
        $a=$R[max(0,$k-1)];$b=$R[min($m-1,$k+1)];$dr=($b[0]-$a[0])*$r;$dh=$b[1]-$a[1];$l=hypot($dr,$dh)?:1.0;$nr=-$dh/$l;$ny=$dr/$l;if($k===0){$nr=0.0;$ny=1.0;}
        for($j=0;$j<=$n;$j++){$f=2*M_PI*$j/$n;$c=cos($f);$s=sin($f);$P[]=[$dx+$r*$q*$c,$h,$r*$q*$s];$N[]=[$nr*$c,$ny,$nr*$s];$T[]=[.5+.5*$u*$c,.5+.5*$u*$s];}
    }
    $w=$n+1;for($k=0;$k<$m-1;$k++)for($j=0;$j<$n;$j++){$a=$k*$w+$j;$b=$a+1;$c=$a+$w;$d=$c+1;if($k>0)array_push($I,$a,$b,$c);array_push($I,$b,$d,$c);}
    return ['p'=>$P,'n'=>$N,'t'=>$T,'i'=>$I];
}
/** The pizzas side by side, the middle of all of them in the middle. */
function pp219200_meshes(array $radii): array {
    $all=array_sum($radii)*2+PP219200_GAP*(count($radii)-1);$x=-$all/2;$o=[];
    foreach($radii as $r){$o[]=pp219200_mesh($r,$x+$r);$x+=2*$r+PP219200_GAP;}
    return $o;
}

/* ---------- Android: GLB (glTF 2.0) ---------- */
function pp219200_glb(array $radii,string $jpg): string {
    $bin='';$V=[];$A=[];$M=[];
    $add=static function(string $b,int $target)use(&$bin,&$V):int{$v=['buffer'=>0,'byteOffset'=>strlen($bin),'byteLength'=>strlen($b)];if($target)$v['target']=$target;$V[]=$v;$bin.=$b.str_repeat("\0",(4-strlen($b)%4)%4);return count($V)-1;};
    foreach(pp219200_meshes($radii) as $g){
        $min=[INF,INF,INF];$max=[-INF,-INF,-INF];$p='';$n='';$t='';
        foreach($g['p'] as $k=>$x){$f=unpack('g3',pack('g3',...$x));for($j=0;$j<3;$j++){$min[$j]=min($min[$j],$f[$j+1]);$max[$j]=max($max[$j],$f[$j+1]);}$p.=pack('g3',...$x);$n.=pack('g3',...$g['n'][$k]);$t.=pack('g2',...$g['t'][$k]);}
        $c=count($g['p']);$a=count($A);
        $A[]=['bufferView'=>$add($p,34962),'componentType'=>5126,'count'=>$c,'type'=>'VEC3','min'=>$min,'max'=>$max];
        $A[]=['bufferView'=>$add($n,34962),'componentType'=>5126,'count'=>$c,'type'=>'VEC3'];
        $A[]=['bufferView'=>$add($t,34962),'componentType'=>5126,'count'=>$c,'type'=>'VEC2'];
        $A[]=['bufferView'=>$add(pack('v*',...$g['i']),34963),'componentType'=>5123,'count'=>count($g['i']),'type'=>'SCALAR'];
        $M[]=['attributes'=>['POSITION'=>$a,'NORMAL'=>$a+1,'TEXCOORD_0'=>$a+2],'indices'=>$a+3,'material'=>0];
    }
    $i=$add($jpg,0);
    $J=json_encode(['asset'=>['version'=>'2.0','generator'=>'Peetri Pizza OS'],'scene'=>0,'scenes'=>[['nodes'=>[0]]],'nodes'=>[['mesh'=>0,'name'=>'Pitsa']],'meshes'=>[['primitives'=>$M]],
        'materials'=>[['pbrMetallicRoughness'=>['baseColorTexture'=>['index'=>0],'metallicFactor'=>0,'roughnessFactor'=>.75],'doubleSided'=>true]],
        'textures'=>[['source'=>0,'sampler'=>0]],'samplers'=>[['magFilter'=>9729,'minFilter'=>9987,'wrapS'=>33071,'wrapT'=>33071]],'images'=>[['bufferView'=>$i,'mimeType'=>'image/jpeg']],
        'accessors'=>$A,'bufferViews'=>$V,'buffers'=>[['byteLength'=>strlen($bin)]]],JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
    $J.=str_repeat(' ',(4-strlen($J)%4)%4);
    return pack('a4VV','glTF',2,28+strlen($J)+strlen($bin)).pack('Va4',strlen($J),'JSON').$J.pack('V',strlen($bin))."BIN\0".$bin;
}

/* ---------- iPhone: USDZ (a zip without packing, every file starts at a multiple of 64 bytes) ---------- */
function pp219200_usda(array $radii): string {
    $f=static fn(float $x):string=>rtrim(rtrim(number_format($x,5,'.',''),'0'),'.')?:'0';$v=static fn(array $L):string=>implode(', ',array_map(static fn($x)=>'('.implode(', ',array_map($f,$x)).')',$L));
    $o="#usda 1.0\n(\n    defaultPrim = \"Pitsa\"\n    metersPerUnit = 1\n    upAxis = \"Y\"\n)\n\ndef Xform \"Pitsa\" (\n    kind = \"component\"\n)\n{\n    token preliminary:anchoring:type = \"plane\"\n    token preliminary:planeAnchoring:alignment = \"horizontal\"\n";
    foreach(pp219200_meshes($radii) as $k=>$g){$n=intdiv(count($g['i']),3);
        $o.="\n    def Xform \"P".$k."\"\n    {\n    def Mesh \"G\" (\n        prepend apiSchemas = [\"MaterialBindingAPI\"]\n    )\n    {\n        uniform bool doubleSided = 1\n        int[] faceVertexCounts = [".implode(', ',array_fill(0,$n,3))."]\n        int[] faceVertexIndices = [".implode(', ',$g['i'])."]\n"
            ."        rel material:binding = </Pitsa/M>\n        normal3f[] normals = [".$v($g['n'])."] (\n            interpolation = \"vertex\"\n        )\n        point3f[] points = [".$v($g['p'])."]\n"
            ."        texCoord2f[] primvars:st = [".$v(array_map(static fn($t)=>[$t[0],1-$t[1]],$g['t']))."] (\n            interpolation = \"vertex\"\n        )\n        uniform token subdivisionScheme = \"none\"\n    }\n    }\n";}
    return $o."\n    def Material \"M\"\n    {\n        token outputs:surface.connect = </Pitsa/M/S.outputs:surface>\n\n        def Shader \"S\"\n        {\n            uniform token info:id = \"UsdPreviewSurface\"\n            color3f inputs:diffuseColor.connect = </Pitsa/M/F.outputs:rgb>\n            float inputs:metallic = 0\n            float inputs:roughness = 0.75\n            token outputs:surface\n        }\n"
        ."\n        def Shader \"U\"\n        {\n            uniform token info:id = \"UsdPrimvarReader_float2\"\n            string inputs:varname = \"st\"\n            float2 outputs:result\n        }\n"
        ."\n        def Shader \"F\"\n        {\n            uniform token info:id = \"UsdUVTexture\"\n            asset inputs:file = @pitsa.jpg@\n            token inputs:sourceColorSpace = \"sRGB\"\n            float2 inputs:st.connect = </Pitsa/M/U.outputs:result>\n            token inputs:wrapS = \"clamp\"\n            token inputs:wrapT = \"clamp\"\n            float3 outputs:rgb\n        }\n    }\n}\n";
}
function pp219200_usdz(array $radii,string $jpg): string {
    $z='';$dir='';$n=0;
    foreach(['pitsa.usda'=>pp219200_usda($radii),'pitsa.jpg'=>$jpg] as $name=>$d){
        $at=strlen($z);$pad=(64-($at+30+strlen($name)+4)%64)%64;$ex=pack('vv',0x1986,$pad).str_repeat("\0",$pad);$c=crc32($d);$l=strlen($d);
        $h=pack('vvvvvVVVvv',20,0,0,0,0x21,$c,$l,$l,strlen($name),strlen($ex)); // the date is always 1.1.1980: the same pizza = the same file
        $z.="PK\x03\x04".$h.$name.$ex.$d;$dir.="PK\x01\x02".pack('v',20).$h.pack('vvvVV',0,0,0,0,$at).$name.$ex;$n++;
    }
    return $z.$dir."PK\x05\x06".pack('vvvvVVv',0,0,$n,$n,strlen($dir),strlen($z),0);
}

/* ---------- the page inside m.php ---------- */
/** $p: [name, toppings, price, photo, allergens] of the menu, $k: key of the photo, $url: link with a view */
function pp219200_html(array $p,string $k,string $s,string $l,callable $url): string {
    $T=PP219200_T[$l];$e=static fn(string $x):string=>htmlspecialchars($x,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');$cm=pp219200_cm();$two=count($cm)===2;if($s!=='m'&&!isset($cm[$s])||$s==='m'&&!$two)$s=$two?'m':(string)array_key_first($cm);
    $n=static fn(float $x):string=>str_replace('.',',',(string)round($x,1)).($l==='ru'?' см':' cm');$see=$s==='m'?['v','s']:[$s];$max=max($cm);$w=static fn(string $x):int=>(int)round($cm[$x]/$max*20)*5; // width classes w5…w100
    $o='<section class="lp92"><h2>'.$e($p[0]).'</h2><p class="to92">'.$e($p[1]).'</p>';
    if($two){$o.='<nav class="su92" aria-label="'.$e($T[0]).'">';foreach(['m'=>$T[3],'v'=>$T[9].' '.$n($cm['v']),'s'=>$T[10].' '.$n($cm['s'])] as $x=>$t)$o.='<a href="'.$e($url($k,$x)).'"'.($x===$s?' aria-current="true"':'').'>'.$e($t).'</a>';$o.='</nav>';}
    $f='laud.php?p='.$k.'&s='.$s.'&d='.rawurlencode(implode('-',$cm)).'&f=pitsa.';
    $o.='<button type="button" class="nu50 lb92" id="laud92" data-i="'.$e($f.'usdz').'" data-a="'.$e($f.'glb').'" data-n="'.$e($p[0]).'" hidden>'.$e($T[4]).'</button>';
    $o.='<div class="pa92'.(count($see)===2?' kaks92':'').'">';foreach($see as $x)$o.='<figure class="w'.$w($x).'"><img src="assets/laud-v219200/'.$k.'.jpg" alt="" width="512" height="512"><figcaption>'.$n($cm[$x]).'</figcaption></figure>';$o.='</div>';
    // the area, not the diameter: that is how much pizza there is
    if(count($see)===2&&($q=round(($cm['s']/$cm['v'])**2,1))>=1.1)$o.='<p class="kr92">'.$e(sprintf($T[11],$l==='en'?number_format($q,1):number_format($q,1,',',''))).'</p>';
    return $o.'<p class="vi92" id="abi92" hidden>'.$e($T[5]).'</p><p class="vi92" id="ei92">'.$e($T[6]).'</p><p><a class="ta50" href="'.$e($url('','')).'">'.$e($T[7]).'</a></p></section>';
}

/* ---------- OS: Trükised → Menüü lauale ---------- */
function pp219200_form(string $csrf,int $id,string $say): string {
    $d=pp203000_dia();$e=static fn(string $x):string=>htmlspecialchars($x,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');$cm=pp219200_cm();
    $o='<div class="lf92" id="laual92"><h3>Pitsa kliendi laual</h3>'.($say!==''?'<p class="msg'.($say==='1'?'':' bad').'" role="status">'.($say==='1'?'Salvestatud.':'Ei salvestunud. Kirjuta läbimõõt sentimeetrites, 10 kuni 80, ja väike peab olema väiksem kui suur.').'</p>':'');
    $o.='<p class="hint30">'.($cm?'Töötab: klient puudutab menüüs pitsa pilti ja näeb seda telefoni kaameraga oma laual päris suuruses.':'Kirjuta õhukese pitsa läbimõõt. Siis näeb klient menüüst pitsat oma laual päris suuruses.').'</p>';
    $o.='<form method="post" action="./"><input type="hidden" name="csrf" value="'.$e($csrf).'"><input type="hidden" name="action" value="laual92"><input type="hidden" name="id" value="'.$id.'">';
    foreach([0=>'Väike, cm',1=>'Suur, cm'] as $k=>$n)$o.='<label><span>'.$n.'</span><input name="dia['.$k.']" inputmode="decimal" maxlength="4" required value="'.(isset($d[$k])?str_replace('.',',',(string)$d[$k]):'').'"></label>';
    return $o.'<button type="submit" class="primary">Salvesta</button></form></div>';
}
/** '1' = saved */
function pp219200_save(array $p): string {
    $v=[];foreach([0,1] as $k){$x=is_array($p['dia']??null)?($p['dia'][$k]??''):'';$x=str_replace(',','.',trim(is_string($x)?$x:''));if(!is_numeric($x)||$x<10||$x>80)return 'viga';$v[$k]=(float)$x;}
    if($v[0]>=$v[1])return 'viga';
    pp203000_dia_save(['dia'=>[0=>(string)$v[0],1=>(string)$v[1]]]);$d=pp203000_dia();
    return ($d[0]??0)==$v[0]&&($d[1]??0)==$v[1]?'1':'viga';
}
