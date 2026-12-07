<?php
declare(strict_types=1);
/*
 * Peetri Pizza v18.65 — tiny QR code maker for «Uue punkti seadistus» (owner shows a QR, the new point scans it).
 * Byte mode, error correction M, versions 1–10 (up to 213 bytes, a link is ~70). Draws an inline SVG on the server:
 * no library, nothing loaded from outside, works with the page CSP. Pure function, no files, no network.
 */

/** @return list<list<bool>>|null  square matrix, true = dark; null when the text is too long */
function pp1865_qr_matrix(string $text): ?array {
    // [total codewords, ec per block, [[blocks, data per block], ...]] for level M
    static $V=[1=>[26,10,[[1,16]]],2=>[44,16,[[1,28]]],3=>[70,26,[[1,44]]],4=>[100,18,[[2,32]]],5=>[134,24,[[2,43]]],
        6=>[172,16,[[4,27]]],7=>[196,18,[[4,31]]],8=>[242,22,[[2,38],[2,39]]],9=>[292,22,[[3,36],[2,37]]],10=>[346,26,[[4,43],[1,44]]]];
    static $ALIGN=[1=>[],2=>[6,18],3=>[6,22],4=>[6,26],5=>[6,30],6=>[6,34],7=>[6,22,38],8=>[6,24,42],9=>[6,26,46],10=>[6,28,50]];
    $bytes=array_values(unpack('C*',$text)?:[]);$n=count($bytes);
    $ver=0;
    foreach($V as $v=>[$tot,$ec,$groups]){
        $cap=0;foreach($groups as [$b,$d])$cap+=$b*$d;
        $bits=4+($v<10?8:16)+8*$n;
        if($bits<=$cap*8){$ver=$v;break;}
    }
    if($ver===0)return null;
    [$tot,$ecLen,$groups]=$V[$ver];
    $cap=0;foreach($groups as [$b,$d])$cap+=$b*$d;
    // data bits
    $bits=[];
    $put=static function(int $val,int $len)use(&$bits){for($i=$len-1;$i>=0;$i--)$bits[]=($val>>$i)&1;};
    $put(4,4);$put($n,$ver<10?8:16);foreach($bytes as $b)$put($b,8);
    $put(0,min(4,$cap*8-count($bits)));
    while(count($bits)%8)$bits[]=0;
    $data=[];for($i=0;$i<count($bits);$i+=8){$x=0;for($j=0;$j<8;$j++)$x=($x<<1)|$bits[$i+$j];$data[]=$x;}
    for($p=0;count($data)<$cap;$p^=1)$data[]=$p?0x11:0xEC;
    // Reed–Solomon over GF(256), polynomial 0x11D
    static $EXP=null,$LOG=null;
    if($EXP===null){$EXP=array_fill(0,512,0);$LOG=array_fill(0,256,0);$x=1;for($i=0;$i<255;$i++){$EXP[$i]=$x;$LOG[$x]=$i;$x<<=1;if($x&0x100)$x^=0x11D;}for($i=255;$i<512;$i++)$EXP[$i]=$EXP[$i-255];}
    $mul=static fn(int $a,int $b):int=>$a===0||$b===0?0:$EXP[$LOG[$a]+$LOG[$b]];
    $gen=[1];for($i=0;$i<$ecLen;$i++){$ng=array_fill(0,count($gen)+1,0);foreach($gen as $j=>$c){$ng[$j]^=$c;$ng[$j+1]^=$mul($c,$EXP[$i]);}$gen=$ng;}
    $blocks=[];$ecs=[];$pos=0;
    foreach($groups as [$b,$d])for($k=0;$k<$b;$k++){
        $blk=array_slice($data,$pos,$d);$pos+=$d;$blocks[]=$blk;
        $rem=array_fill(0,$ecLen,0);
        foreach($blk as $c){$f=$c^$rem[0];array_shift($rem);$rem[]=0;if($f)for($j=0;$j<$ecLen;$j++)$rem[$j]^=$mul($gen[$j+1],$f);}
        $ecs[]=$rem;
    }
    $final=[];$maxD=max(array_map('count',$blocks));
    for($i=0;$i<$maxD;$i++)foreach($blocks as $blk)if(isset($blk[$i]))$final[]=$blk[$i];
    for($i=0;$i<$ecLen;$i++)foreach($ecs as $e)$final[]=$e[$i];
    // matrix
    $size=17+4*$ver;
    $m=array_fill(0,$size,array_fill(0,$size,false));$fn=array_fill(0,$size,array_fill(0,$size,false));
    $set=static function(int $x,int $y,bool $d)use(&$m,&$fn){$m[$y][$x]=$d;$fn[$y][$x]=true;};
    for($i=0;$i<$size;$i++){$set(6,$i,$i%2===0);$set($i,6,$i%2===0);}
    foreach([[3,3],[$size-4,3],[3,$size-4]] as [$cx,$cy])
        for($dy=-4;$dy<=4;$dy++)for($dx=-4;$dx<=4;$dx++){$x=$cx+$dx;$y=$cy+$dy;if($x<0||$y<0||$x>=$size||$y>=$size)continue;$d=max(abs($dx),abs($dy));$set($x,$y,$d!==2&&$d!==4);}
    $al=$ALIGN[$ver];$na=count($al);
    for($i=0;$i<$na;$i++)for($j=0;$j<$na;$j++){
        if(($i===0&&$j===0)||($i===0&&$j===$na-1)||($i===$na-1&&$j===0))continue;
        for($dy=-2;$dy<=2;$dy++)for($dx=-2;$dx<=2;$dx++)$set($al[$i]+$dx,$al[$j]+$dy,max(abs($dx),abs($dy))!==1);
    }
    $format=static function(int $mask)use(&$set,$size){
        $d=(0<<3)|$mask; // level M = 00
        $r=$d;for($i=0;$i<10;$i++)$r=($r<<1)^((($r>>9)&1)*0x537);
        $b=(($d<<10)|$r)^0x5412;$bit=static fn(int $i):bool=>(($b>>$i)&1)===1;
        for($i=0;$i<=5;$i++)$set(8,$i,$bit($i));
        $set(8,7,$bit(6));$set(8,8,$bit(7));$set(7,8,$bit(8));
        for($i=9;$i<15;$i++)$set(14-$i,8,$bit($i));
        for($i=0;$i<8;$i++)$set($size-1-$i,8,$bit($i));
        for($i=8;$i<15;$i++)$set(8,$size-15+$i,$bit($i));
        $set(8,$size-8,true);
    };
    $format(0); // reserve
    if($ver>=7){
        $r=$ver;for($i=0;$i<12;$i++)$r=($r<<1)^((($r>>11)&1)*0x1F25);
        $b=($ver<<12)|$r;
        for($i=0;$i<18;$i++){$d=(($b>>$i)&1)===1;$a=$size-11+$i%3;$c=intdiv($i,3);$set($a,$c,$d);$set($c,$a,$d);}
    }
    // codewords, zigzag
    $i=0;$total=count($final)*8;
    for($right=$size-1;$right>=1;$right-=2){
        if($right===6)$right=5;
        for($vert=0;$vert<$size;$vert++)for($j=0;$j<2;$j++){
            $x=$right-$j;$up=(($right+1)&2)===0;$y=$up?$size-1-$vert:$vert;
            if(!$fn[$y][$x]&&$i<$total){$m[$y][$x]=(($final[$i>>3]>>(7-($i&7)))&1)===1;$i++;}
        }
    }
    $maskFn=[static fn($x,$y)=>($x+$y)%2===0,static fn($x,$y)=>$y%2===0,static fn($x,$y)=>$x%3===0,static fn($x,$y)=>($x+$y)%3===0,
        static fn($x,$y)=>(intdiv($x,3)+intdiv($y,2))%2===0,static fn($x,$y)=>$x*$y%2+$x*$y%3===0,static fn($x,$y)=>($x*$y%2+$x*$y%3)%2===0,static fn($x,$y)=>(($x+$y)%2+$x*$y%3)%2===0];
    $apply=static function(int $k)use(&$m,$fn,$size,$maskFn){$f=$maskFn[$k];for($y=0;$y<$size;$y++)for($x=0;$x<$size;$x++)if(!$fn[$y][$x]&&$f($x,$y))$m[$y][$x]=!$m[$y][$x];};
    $best=0;$bestP=PHP_INT_MAX;
    for($k=0;$k<8;$k++){
        $apply($k);$format($k);$p=pp1865_qr_penalty($m,$size);
        if($p<$bestP){$bestP=$p;$best=$k;}
        $apply($k); // undo
    }
    $apply($best);$format($best);
    return $m;
}
function pp1865_qr_penalty(array $m,int $size): int {
    $p=0;$dark=0;
    $lines=[];
    for($y=0;$y<$size;$y++){$row='';$col='';for($x=0;$x<$size;$x++){$row.=$m[$y][$x]?'1':'0';$col.=$m[$x][$y]?'1':'0';if($m[$y][$x])$dark++;}$lines[]=$row;$lines[]=$col;}
    foreach($lines as $l){
        if(preg_match_all('/0{5,}|1{5,}/',$l,$mm))foreach($mm[0] as $run)$p+=3+strlen($run)-5;
        $p+=40*(preg_match_all('/(?=(?:10111010000|00001011101))/',$l)?:0);
    }
    for($y=0;$y<$size-1;$y++)for($x=0;$x<$size-1;$x++){$c=$m[$y][$x];if($c===$m[$y][$x+1]&&$c===$m[$y+1][$x]&&$c===$m[$y+1][$x+1])$p+=3;}
    $p+=10*intdiv(abs($dark*20-$size*$size*10),$size*$size);
    return $p;
}
/** Inline SVG (black on white, 4-module quiet zone). $label = aria-label. */
function pp1865_qr_svg(string $text,string $label=''): string {
    $m=pp1865_qr_matrix($text);if($m===null)return '';
    $n=count($m);$q=4;$w=$n+2*$q;$d='';
    for($y=0;$y<$n;$y++){$x=0;while($x<$n){if(!$m[$y][$x]){$x++;continue;}$s=$x;while($x<$n&&$m[$y][$x])$x++;$d.='M'.($s+$q).' '.($y+$q).'h'.($x-$s).'v1h-'.($x-$s).'z';}}
    return '<svg class="qr" viewBox="0 0 '.$w.' '.$w.'" role="img" aria-label="'.htmlspecialchars($label,ENT_QUOTES,'UTF-8').'" shape-rendering="crispEdges" xmlns="http://www.w3.org/2000/svg"><rect width="'.$w.'" height="'.$w.'" fill="#fff"/><path fill="#000" d="'.$d.'"/></svg>';
}
