<?php
declare(strict_types=1);
/**
 * Peetri Pizza v20.70 — Robinsoni OS, pack 20: a picture where there were only words (owner 26.12 «Добавь или иконки или эскизы а то не понятно что где»).
 *  1 Kõik lehed: an icon for every page.   2–4 Hinnad, Tooted, Aruanne, Omahind: the photo of the pizza by its name.
 *  5 Ekraanid: a small drawing of every kind of picture.   6 Kampaaniad and Postitused: icons.
 * Photos are those of the website already in assets/menuu-v20500/. No photo = a plain pizza, never the photo of another one.
 */
const PP207000_ICO=[
    'aastapilt'=>'<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M7 16v-4M12 16V9M17 16v-6"/>','votjad&osa=kysimus'=>'<path d="M4 5h16v11H11l-4 4v-4H4z"/><path d="m9 10.500 2.200 2.200L15.500 8.500"/>',
    'votjad&osa=kirjad'=>'<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/>','votjad&osa=pakk'=>'<path d="M4 8l8-4 8 4v9l-8 4-8-4zM4 8l8 4 8-4M12 12v9"/>',
    'punktid'=>'<path d="M4 11l8-7 8 7v9h-5v-6H9v6H4z"/>','kaebused'=>'<path d="M4 5h16v11H10l-4 4v-4H4z"/><path d="M12 8v3.5M12 13.6v.1"/>',
    'kalender'=>'<rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M8 3v4M16 3v4"/>','paevapilt'=>'<rect x="4" y="4" width="16" height="16" rx="3"/><path d="m4 16 5-5 4 4 3-3 4 4"/>',
    'hommik'=>'<path d="M4 18h16M7 18a5 5 0 0 1 10 0M12 9V6M5.6 11.6 4 10M18.4 11.6 20 10"/>','ekraan&kuva=kaart'=>'<path d="M12 20s6-5.4 6-10a6 6 0 0 0-12 0c0 4.6 6 10 6 10Z"/><circle cx="12" cy="10" r="2"/>',
    'ekraan'=>'<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M9 20h6M12 16v4M8 12v-2M12 12V8M16 12V9"/>',
    'aruanne'=>'<path d="M5 20V11M12 20V4M19 20v-6"/>','kuu'=>'<path d="M6 3h9l4 4v14H6z"/><path d="M9 17v-3M12.5 17v-6M16 17v-4"/>','aasta'=>'<path d="M4 20h16M4 16l5-5 4 3 7-8"/><path d="M15.5 6H20v4.5"/>',
    'karbid'=>'<path d="M3 9.500 6 5h12l3 4.500V19H3zM3 9.500h18M10 5l-.7 4.500M14 5l.7 4.500"/><path d="M9 14h6"/>',
    'ost'=>'<path d="M3 5h3l2 10h10l2-7H7"/><circle cx="9.5" cy="19" r="1.3"/><circle cx="16.5" cy="19" r="1.3"/>','menuu'=>'<path d="M12 6c-2-1.5-5-2-8-1.500V19c3-.5 6 0 8 1.5 2-1.5 5-2 8-1.500V4.500C17 4 14 4.5 12 6zM12 6v14"/>',
    'grammid'=>'<path d="M5 20h14l-1.5-10h-11zM7 6h10M12 6v4"/><path d="M12 17l1.5-3"/>','allergeenid'=>'<path d="M12 21V9M12 13c-3 0-4.5-1.5-4.5-4.500C10.5 8.5 12 10 12 13zM12 13c3 0 4.5-1.5 4.5-4.500C13.5 8.5 12 10 12 13zM12 9c-2-1.5-2-4 0-6 2 2 2 4.5 0 6z"/>',
    'kampaaniad&osa=kuupitsa'=>'<path d="M12 3.500l2.6 5.4 5.9.8-4.3 4.1 1.1 5.900L12 16.900l-5.3 2.8 1.1-5.900L3.5 9.700l5.9-.8z"/>','kampaaniad&osa=uuspitsa'=>'<path d="M10.5 20 3.5 8c4-2 10-2 14 0l-1 1.7"/><path d="M17 12v8M13 16h8"/>',
    'kampaaniad&osa=tulemused'=>'<path d="M5 20V11M12 20V4M19 20v-6"/>','video'=>'<rect x="3" y="6" width="12" height="12" rx="2"/><path d="m15 11 6-3.500v9L15 13z"/>',
    'trykised&osa=tellimus'=>'<path d="M3 7h11v9H3zM14 10h4l3 3v3h-7"/><circle cx="7" cy="17.5" r="1.7"/><circle cx="17" cy="17.5" r="1.7"/>',
    'toob'=>'<path d="M3 7h11v9H3zM14 10h4l3 3v3h-7"/><circle cx="7" cy="17.500" r="1.700"/><circle cx="17" cy="17.500" r="1.700"/>',
    'tervis'=>'<path d="M3 12h4l2.5-6 4 12 2.5-6h5"/>','uus'=>'<path d="M5 10v10h9M4 10h16l-1-5H5zM19 10v3"/><path d="M19 15v6M16 18h6"/>',
    'esitlus'=>'<rect x="3" y="4" width="18" height="12" rx="1.5"/><path d="m10 7.5 4.5 2.5-4.5 2.500zM12 16v4M8 20h8"/>','arved'=>'<path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6"/>',
    'pitseeriad#koogile'=>'<path d="M4 10v4h3l7 4V6l-7 4z"/><path d="M17.5 9.500a4 4 0 0 1 0 5"/>','pitseeriad#kontaktid'=>'<path d="M6.6 3.5 9 3l1.6 4.3-2 1.300a11 11 0 0 0 6.8 6.800l1.3-2L21 15l-.5 2.400A2.5 2.5 0 0 1 18 19.5 15.5 15.5 0 0 1 4.5 6a2.5 2.5 0 0 1 2.1-2.500z"/>',
    'pitseeriad#juhatajad'=>'<circle cx="9" cy="8" r="3.5"/><path d="M3 20c0-4 2.5-6 6-6s6 2 6 6M16 5a3.5 3.5 0 0 1 0 6M18 14.500c2 .8 3 2.7 3 5.5"/>','pitseeriad#lulitid'=>'<rect x="3" y="7" width="18" height="10" rx="5"/><circle cx="16" cy="12" r="2.5"/>',
    'raske'=>'<path d="M12 4 21 20H3z"/><path d="M12 10v4.500M12 17v.1"/>',
    'kontroll'=>'<circle cx="12" cy="12" r="9"/><path d="m8 12.5 3 3 5.5-6"/>','pitseeriad#andmed'=>'<ellipse cx="12" cy="6" rx="7.5" ry="3"/><path d="M4.5 6v12c0 1.7 3.4 3 7.5 3s7.5-1.3 7.5-3V6M4.5 12c0 1.7 3.4 3 7.5 3s7.5-1.3 7.5-3"/>',
    'plaan'=>'<rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M8 3v4M16 3v4M8 14.500l2 2 4-4"/>','puhad'=>'<path d="M4 9h16v4H4zM6 13v8h12v-8M12 9v12M12 9C9 9 7 7.5 7.5 5.500S11 4 12 9c1-5 4-5.5 4.5-3.500S15 9 12 9z"/>',
    'fotod'=>'<path d="M4 7h4l1.5-2.500h5L16 7h4v12H4z"/><circle cx="12" cy="12.7" r="3.5"/>','profiil'=>'<circle cx="12" cy="12" r="9"/><circle cx="12" cy="10" r="3"/><path d="M6.5 18.500c1-2.5 3-3.5 5.5-3.500s4.5 1 5.5 3.5"/>','wolt'=>'<path d="M5 9h14l-1 11H6zM9 9V7a3 3 0 0 1 6 0v2"/>',
    'teeise'=>'<path d="M4 20l1-4L16 5l3 3L8 19z"/><path d="M14 7l3 3"/>',
];
/** Icon of a page of pp206000_map(); a page without its own takes that of the sub-tab. '' never for a page of the map. */
function pp207000_ico(string $page,string $sub=''): string {
    $k=str_starts_with($page,'fr&s=')?substr($page,5):$page;$p=PP207000_ICO[$k]??(PP19280_ICONS[$k]??(PP19190_ICONS[['pitseeriad#sms'=>'sms','pitseeriad#google'=>'star','pitseeriad#seadmed'=>'device','pitseeriad#kiri'=>'letter'][$k]??'']??''));
    if($p==='')return pp202800_sub_ico(['kampaaniad&osa=omahind'=>'omahind','kampaaniad&osa=reklaam'=>'postitused'][$k]??$k)?:pp202800_sub_ico($sub!==''?$sub:'pitseeriad');
    return str_starts_with($p,'<svg')?$p:'<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">'.$p.'</svg>';
}
/** Small round photo of a product, one of $brands (none given = Peetri first, then Pappa). No photo: a plain pizza. */
function pp207000_pic(string $name,array $brands=[]): string {
    static $m=[];$k=$name.'|'.implode(',',$brands);if(isset($m[$k]))return $m[$k];$s='';
    foreach($brands?:pp211700_photo() as $b)if($s==='')$s=pp203000_photo($name,[$b]);
    return $m[$k]='<i class="ph70">'.($s!==''?'<img src="'.htmlspecialchars(pp204100_small($s),ENT_QUOTES).'" alt="" width="40" height="40" loading="lazy" decoding="async">':pp202800_sub_ico('tooted')).'</i>';
}
/** v21.0.79: the same for a recipe: the photo the owner gave it comes first, as in the list of recipes. */
function pp217900_pic(string $id,array $r,array $brands=[]): string {
    return ($r['photo']??'')===''?pp207000_pic((string)($r['name']??''),$brands):'<i class="ph70"><img src="'.pp204100_small(pp20500_src($id,$r)).'" alt="" width="40" height="40" loading="lazy" decoding="async"></i>';
}
/** A drawing of what the screen shows, 16:9. Colours of the class, nothing real in it. */
function pp207000_screen(string $t): string {
    $c=static fn(float $x,float $y,float $r):string=>'<circle class="z" cx="'.$x.'" cy="'.$y.'" r="'.$r.'"/><circle class="j" cx="'.$x.'" cy="'.$y.'" r="'.($r*.74).'"/>';
    $l=static fn(float $x,float $y,float $w,string $k='t'):string=>'<rect class="'.$k.'" x="'.$x.'" y="'.$y.'" width="'.$w.'" height="3" rx="1.5"/>';$o='';
    if($t==='hitid')for($i=0;$i<6;$i++){$x=16+$i%3*24;$y=15+intdiv($i,3)*22;$o.=$c($x,$y,7).$l($x-7,$y+9,14);}
    elseif($t==='top3'){$o=$c(18,27,13).$c(45,29,10).$c(68,31,8);foreach([[9,14,'1'],[37,19,'2'],[61,23,'3']] as [$x,$y,$n])$o.='<circle class="n" cx="'.$x.'" cy="'.$y.'" r="4.5"/><text x="'.$x.'" y="'.($y+2.3).'">'.$n.'</text>';}
    elseif($t==='pitsad')for($i=0;$i<8;$i++){$x=5+intdiv($i,4)*38;$y=6+$i%4*9.5;$o.=$c($x+4,$y+3,3.6).$l($x+10,$y+1.5,14).$l($x+27,$y+1.5,6,'p');}
    elseif($t==='kombod')$o=$c(20,24,13).'<path class="b" d="M42 14h8v5l2 4v14H40V23l2-4z"/>'.$l(58,17,16).$l(58,24,12).$l(58,31,14,'p');
    elseif($t==='lisad')$o='<path class="b" d="M10 12h8v5l2 4v16H8V21l2-4zM28 16h11l-1.5 21h-8z"/>'.$l(47,14,20).$l(71,14,5,'p').$l(47,22,16).$l(71,22,5,'p').$l(47,30,18).$l(71,30,5,'p');
    elseif($t==='boonus'){$o=$c(23,23,16);for($i=0;$i<5;$i++){$a=$i*M_PI/5;$o.='<path class="s" d="M'.round(23-17*cos($a),1).' '.round(23-17*sin($a),1).'L'.round(23+17*cos($a),1).' '.round(23+17*sin($a),1).'"/>';}$o.='<text class="g" x="60" y="22">10 = 1</text>'.$l(48,30,24);}
    return '<svg class="sc70" viewBox="0 0 80 46" aria-hidden="true" focusable="false"><rect class="f" width="80" height="46" rx="3"/>'.$o.'</svg>';
}
