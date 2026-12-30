<?php
declare(strict_types=1);
/**
 * Peetri Pizza v19.36 — «Pildista» (owner 17.12 «фото надо реальные»): one tap on a recipe, lesson or offer opens the phone
 * camera; the picture is made smaller in the browser (assets/os-photo-v19360.js) and saved at once in place of the old one.
 * An own photo takes the «Näidis» mark off. Same storage as the edit form (pp19251_photo / pp19280_store). Owner only.
 */

const PP19360_CAM='<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/></svg>';

/** The button: a small form with a camera file input. $fields = hidden name => value. */
function pp19360_btn(string $action,array $fields): string {
    $e=static fn($v):string=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    $o='<form method="post" enctype="multipart/form-data" class="snap360"><input type="hidden" name="csrf" value="'.$e(pp_csrf()).'"><input type="hidden" name="action" value="'.$e($action).'">';
    foreach($fields as $k=>$v)$o.='<input type="hidden" name="'.$e($k).'" value="'.$e($v).'">';
    return $o.'<label class="rc251-btn snap360b">'.PP19360_CAM.'<span>Pildista</span><input type="file" name="photo" accept="image/*" capture="environment" data-pp19360-snap></label>'
        .'<noscript><button type="submit" class="rc251-btn">Salvesta foto</button></noscript></form>';
}
/** Caption on an example picture. */
function pp19360_hint(array $r): string {if(!empty($r['site']))return '<figcaption class="ph360">Foto kodulehelt</figcaption>'; /* v20.5 */return !empty($r['demo'])?'<figcaption class="ph360">Näidis · asenda oma fotoga</figcaption>':'';}

/** Recipe photo: '' ok, else an error code. */
function pp19360_rc_photo(string $rid,?array $file): string {return (string)pp214700_locked(pp19251_file(),static fn()=>pp19360_rc_photo0($rid,$file),'rcphoto');} // v21.0.48
function pp19360_rc_photo0(string $rid,?array $file): string {
    if(!pp19251_id_ok($rid))return 'rcphoto';$all=pp19251_all();if(!isset($all[$rid])||!$file)return 'rcphoto';
    $h=pp19251_photo($rid,$file);if($h==='')return 'rcphoto';
    $all=pp19251_all();if(!isset($all[$rid]))return 'rcphoto';
    $all[$rid]['photo']=$h;unset($all[$rid]['demo'],$all[$rid]['site']);
    return pp19251_save_all($all)?'':'rcphoto';
}
/** Lesson / offer photo: '' ok, 'big', or 'photo'. */
function pp19360_fr_photo(string $sec,string $id,?array $file): string {
    if(!in_array($sec,['koolitus','pakkumised'],true)||!pp19280_id_ok($id)||!isset(pp19280_all($sec)[$id])||!$file)return 'photo';
    $h=pp19280_store($sec,$id,'photo',$file);if($h==='big')return 'big';if($h==='')return 'photo';
    $ok=pp19280_write(static function(array $j)use($sec,$id,$h){if(isset($j[$sec][$id])&&is_array($j[$sec][$id])){$j[$sec][$id]['photo']=$h;unset($j[$sec][$id]['demo']);$j[$sec][$id]['at']=$j[$sec][$id]['at']??time();}return $j;});
    $GLOBALS['pp19280_reload']=true;
    return $ok?'':'photo';
}
