<?php
declare(strict_types=1);
/*
 * Peetri Pizza v19.96 — a tiny one-page A4 PDF writer for the franchise invoice (auth/os-arved-v19960.php). No library, nothing from outside.
 * Text in the built-in Helvetica (WinAnsi: õäöüšž€ work), lines, right-aligned numbers. y is counted from the top, in points.
 */
final class PP1996Pdf {
    private string $s='';
    private const W=[278,278,355,556,556,889,667,191,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,278,278,584,584,584,556,1015,667,667,722,722,667,611,778,722,278,500,667,556,833,722,778,667,778,722,667,611,722,667,944,667,667,611,278,278,278,469,556,333,556,556,500,556,556,278,556,556,222,222,500,222,833,556,556,556,556,333,500,278,556,500,722,500,500,500,334,260,334,584];
    private static function enc(string $t): string {
        $t=strtr($t,["\u{2212}"=>'-',"\u{202f}"=>' ',"\u{a0}"=>' ']);
        $o=function_exists('mb_convert_encoding')?mb_convert_encoding($t,'Windows-1252','UTF-8'):iconv('UTF-8','Windows-1252//TRANSLIT',$t);
        return preg_replace('/[\x00-\x1f]/','',(string)$o)??'';
    }
    public static function width(string $t,float $size): float {
        $n=0;foreach(str_split(self::enc($t)) as $c){if($c==='')continue;$o=ord($c);$n+=$o>=32&&$o<127?self::W[$o-32]:($o===0x80?556:($o>=0xC0&&$o<0xE0?722:556));}
        return $n*$size/1000;
    }
    /** Words that fit into $w points per line. */
    public static function wrap(string $t,float $size,float $w): array {
        $o=[];$l='';foreach(preg_split('/\s+/u',trim($t))?:[] as $x){$n=$l===''?$x:$l.' '.$x;if($l!==''&&self::width($n,$size)>$w){$o[]=$l;$l=$x;}else $l=$n;}
        if($l!=='')$o[]=$l;return $o;
    }
    public function text(float $x,float $y,string $t,float $size=10,bool $bold=false,bool $right=false,float $grey=0): void {
        if($right)$x-=self::width($t,$size);
        $this->s.=sprintf("%.2F g BT /F%d %.1F Tf %.2F %.2F Td (%s) Tj ET\n",$grey,$bold?2:1,$size,$x,842-$y,strtr(self::enc($t),['\\'=>'\\\\','('=>'\\(',')'=>'\\)']));
    }
    public function line(float $x1,float $y,float $x2,float $w=0.7): void {$this->s.=sprintf("0 G %.2F w %.2F %.2F m %.2F %.2F l S\n",$w,$x1,842-$y,$x2,842-$y);}
    public function out(string $title): string {
        $b=[1=>'<</Type/Catalog/Pages 2 0 R/Lang(et)>>','<</Type/Pages/Kids[3 0 R]/Count 1>>','<</Type/Page/Parent 2 0 R/MediaBox[0 0 595 842]/Contents 4 0 R/Resources<</Font<</F1 5 0 R/F2 6 0 R>>>>>>',
            '<</Length '.strlen($this->s).">>\nstream\n".$this->s."endstream",'<</Type/Font/Subtype/Type1/BaseFont/Helvetica/Encoding/WinAnsiEncoding>>','<</Type/Font/Subtype/Type1/BaseFont/Helvetica-Bold/Encoding/WinAnsiEncoding>>',
            '<</Title('.strtr(self::enc($title),['\\'=>'\\\\','('=>'\\(',')'=>'\\)']).')>>'];
        $o="%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";$at=[];foreach($b as $i=>$x){$at[$i]=strlen($o);$o.="$i 0 obj\n$x\nendobj\n";}
        $xr=strlen($o);$o.="xref\n0 8\n0000000000 65535 f \n";foreach($at as $p)$o.=sprintf("%010d 00000 n \n",$p);
        return $o."trailer\n<</Size 8/Root 1 0 R/Info 7 0 R>>\nstartxref\n$xr\n%%EOF\n";
    }
}
