<?php
/* Peetri Pizza v19.7 — one pizzeria's settings (brand, site switches, opening hours, copy switches, setup link/QR, name, hide).
   Moved here from omanik.php Seaded (v18.61–v19.4) unchanged, so Pitseeriad can show them under each pizzeria.
   Needs from the caller: $id $l $br $sw $SW92 $hid $e $site_names $siteRows98 $smsS $conf $tz. */
?>
    <header>
     <div class="who"><h2><?= $e($l['name']) ?></h2><?php if(isset($site_names[$id])&&$site_names[$id]!==$l['name']): ?><small>kodulehel „<?= $e($site_names[$id]) ?>”</small><?php endif; ?></div>
     <form method="post" class="seg" aria-label="Bränd"><?= $hid('brand',$id) ?><?php foreach(PP1848_BRANDS as $k=>$v): ?><button type="submit" name="brand" value="<?= $k ?>" class="<?= $k ?>"<?= $k===$br?' aria-pressed="true"':' aria-pressed="false"' ?>><?= $e($v) ?></button><?php endforeach; ?></form>
    </header>
    <?php // v19.39 (4): two short groups — what goes to the site, and the rest
     $grp37=['Kodulehele'=>['status','wait','pause','reopen','otsas','notify','ossend'],'Muu'=>['wolt','dough','bonus']];
     $grp37['Muu']=array_merge($grp37['Muu'],array_values(array_diff(array_keys($SW92),$grp37['Kodulehele'],$grp37['Muu'])));
     if(!pp217200_may((int)$id,'w')&&empty($sw['wolt']))$grp37['Muu']=array_values(array_diff($grp37['Muu'],['wolt'])); // v21.0.72: Wolt does not carry here
     foreach($grp37 as $gName37=>$gKeys37): $gOn37=0;foreach($gKeys37 as $kk)if(isset($SW92[$kk])&&!empty($sw[$kk]))$gOn37++; ?>
    <h4 class="g37"><?= $e($gName37) ?> <small><?= $gOn37 ?> / <?= count(array_filter($gKeys37,static fn($kk)=>isset($SW92[$kk]))) ?></small></h4>
    <ul class="switches g37l">
    <?php foreach($gKeys37 as $k): if(!isset($SW92[$k]))continue; [$title,$txt]=$SW92[$k]; $on=$sw[$k]; ?>
     <li class="<?= $on?'on':'' ?>">
      <div><b><?= $e($title) ?></b><p><?= $e($txt) ?></p><?php if($k==='wolt'&&$on&&!$sw['status']): ?><p class="warn">Ei tööta, sest „Tellimused kodulehele” on väljas.</p><?php endif; ?><?php if($k==='notify'&&$on&&!pp1875_sms_ready($smsS)&&!pp1875_email_ready($smsS)): ?><p class="warn">Ei saada veel midagi: SMS konto on seadistamata (Seaded → SMS kliendile).</p><?php elseif($k==='notify'&&$on&&$smsS['test_phone']!==''): ?><p class="warn">Proovirežiim: ainult <?= $e($smsS['test_phone']) ?>.</p><?php endif; ?></div>
      <?php if(in_array($k,['wolt','notify'],true)&&!$on): ?>
       <details class="confirm" id="cf<?= $k ?><?= (int)$id ?>"><summary class="tog" role="button" aria-label="<?= $e($title) ?>: väljas. Lülita sisse"><span class="knob"></span><span class="t">Väljas</span></summary><form method="post"><?= $hid('switch',$id) ?><input type="hidden" name="what" value="<?= $k ?>"><input type="hidden" name="on" value="1"><p><?= $k==='wolt'?'Pärast seda kutsub köök päris Wolt kulleri.':($smsS['test_phone']!==''?'Proovirežiim: SMS läheb ainult numbrile '.$e($smsS['test_phone']).'.':'Pärast seda saavad KÕIK selle pitseeria kliendid SMS-i.') ?></p><button type="submit" class="primary">Jah, lülita sisse</button></form></details>
      <?php else: ?>
       <form method="post"><?= $hid('switch',$id) ?><input type="hidden" name="what" value="<?= $k ?>"><input type="hidden" name="on" value="<?= $on?'0':'1' ?>"><button type="submit" class="tog" role="switch" aria-checked="<?= $on?'true':'false' ?>" aria-label="<?= $e($title) ?>"><span class="knob"></span><span class="t"><?= $on?'Sees':'Väljas' ?></span></button></form>
      <?php endif; ?>
     </li>
    <?php endforeach; ?>
    </ul>
    <?php endforeach; ?>
    <?php // v18.98: own opening hours (site has no request to change hours; we can only close earlier / open later)
     $S98=pp1898_point($id);$sr98=$siteRows98[(string)$id]??null;$wk98=$sr98?pp1881m_week_hours((array)$sr98['hours']):array_fill(1,7,null); ?>
    <details class="act sched98" id="aeg<?= $id ?>"<?= isset($_GET['ok'])&&str_starts_with((string)$_GET['ok'],'sched')&&$S98?' open':'' ?>>
     <summary><?= pp1895_ico('clock') ?>Lahtiolekuaeg<?= $S98?' <span class="on98">'.count($S98).(count($S98)===1?' päev':' päeva').' oma aeg</span>':'' ?><?= $S98&&!$sw['pause']?' <span class="no71">lüliti väljas</span>':'' ?></summary>
     <p class="hint98">Väljaspool seda aega paneb köögi tahvel pitseeria kodulehel KINNI ja avab hiljem uuesti. Kodulehe aegadest kauem lahti hoida ei saa. Tühi rida = nagu kodulehel.<?= !$sw['pause']?' <b>Töötab, kui „Pitseeria kodulehel sisse/välja” on sees.</b>':'' ?></p>
     <form method="post" class="sched98f"><?= $hid('sched-save',$id) ?>
      <?php for($d=1;$d<=7;$d++): $r=$S98[$d]??null; ?>
      <div class="r98"><b><?= PP1861_WD[$d] ?></b>
       <input type="time" name="sf[<?= $d ?>]" value="<?= $e($r['f']??'') ?>" aria-label="<?= PP1861_WD[$d] ?> alates" step="900">
       <span>–</span>
       <input type="time" name="st[<?= $d ?>]" value="<?= $e($r['t']??'') ?>" aria-label="<?= PP1861_WD[$d] ?> kuni" step="900">
       <label class="k98"><input type="checkbox" name="sk[<?= $d ?>]" value="1"<?= !empty($r['k'])?' checked':'' ?>>Kinni</label>
       <small><?= $wk98[$d]!==null?'kodulehel '.$e($wk98[$d]):'' ?></small></div>
      <?php endfor; ?>
      <?php // v19.32 owner 17.12 «закрывались за пол часа до закрытия»: N min before closing no new orders (everyone 30, a pizzeria may differ)
       $stA=pp19320_all();$stOwn=$stA['p'][$id]??null; ?>
      <div class="r98 stop32"><b>Lõpeta tellimine</b>
       <select name="stop" aria-label="See pitseeria: minutit enne sulgemist"><option value=""<?= $stOwn===null?' selected':'' ?>>Nagu kõigil (<?= $stA['all']?(int)$stA['all'].' min':'väljas' ?>)</option><?php foreach(PP19320_CHOICES as $c32): ?><option value="<?= $c32 ?>"<?= $stOwn===$c32?' selected':'' ?>><?= $c32?$c32.' min enne sulgemist':'Ei lõpeta varem' ?></option><?php endforeach; ?></select>
       <small>Kõik pitseeriad: <select name="stopall" aria-label="Kõik pitseeriad: minutit enne sulgemist"><?php foreach(PP19320_CHOICES as $c32): ?><option value="<?= $c32 ?>"<?= $stA['all']===$c32?' selected':'' ?>><?= $c32?$c32.' min':'väljas' ?></option><?php endforeach; ?></select></small></div>
      <p class="hint98">Nii mitu minutit enne sulgemist paneb köögi tahvel pitseeria kodulehel KINNI, uusi tellimusi ei tule. Sulgemisajal avab tagasi.</p>
      <button type="submit" class="primary">Salvesta aeg</button></form>
    </details>
    <div class="tools71">
     <?php if(count($conf)>1): ?><details class="act copy71" id="cp<?= (int)$id ?>"><summary>Kopeeri need lülitid teistele</summary><p>Teised pitseeriad saavad samad lülitid (Tellimused kodulehele, Ooteaeg kodulehele, Pitseeria kodulehel sisse/välja, Otsas kodulehele, Tainas Peetrile, Boonused). Wolt kuller jääb igaühel endiseks, sest see kutsub päris kulleri.</p><form method="post"><?= $hid('copy-switches',$id) ?><button type="submit" class="primary">Jah, kopeeri <?= count($conf)-1 ?> pitseeriale</button></form></details><?php endif; ?>
    </div>
    <?php $su=pp1865_status($id);$lk=pp1865_link($id);$labels=['tablet'=>'Tahvel','home'=>'Avakuval','printer'=>$su['noprinter']?'Printerit pole':'Printer','test'=>'Proovitšekk','sound'=>'Heli']; ?>
    <?php if(!$su['done']): // v19.39 (4): the setup block only while setup is not finished ?>
    <div class="pp1865-own">
     <div class="sh"><b>Seadistus</b><span class="cnt"><?= $su['done']?'Valmis'.($su['done_at']?' '.$e((new DateTimeImmutable('@'.$su['done_at']))->setTimezone($tz)->format('j.n')):''):$su['count'].' / '.$su['of'] ?></span></div>
     <ul class="chips"><?php foreach($labels as $k=>$v): ?><li class="<?= $su['steps'][$k]?'on':'' ?>"><span class="tk" aria-hidden="true"><?= $su['steps'][$k]?'✓':'' ?></span><?= $e($v) ?><span class="sr"><?= $su['steps'][$k]?' tehtud':' veel mitte' ?></span></li><?php endforeach; ?></ul>
     <details class="send" id="qr<?= (int)$id ?>"><summary>Saada punktile link või QR</summary>
      <div class="sendbox">
       <?= pp1865_qr_svg($lk,'QR: '.$l['name'].' seadistus') ?>
       <div>
        <p>Punkt avab selle tahvlis ja teeb 4 sammu ise: sisselogimine, printer, proovitšekk ja heli. Linnukesed tulevad siia ise.</p>
        <input class="lnk" type="text" readonly value="<?= $e($lk) ?>" aria-label="Seadistuse link">
        <p class="btns"><button type="button" class="primary" data-pp1865-copy="<?= $e($lk) ?>">Kopeeri link</button><button type="button" data-pp1865-share="<?= $e($lk) ?>" data-title="<?= $e($l['name']) ?>" hidden>Saada…</button></p>
        <p class="langs">Teises keeles: <a href="<?= $e(pp1865_link($id,'ru')) ?>" target="_blank" rel="noopener">RU</a> · <a href="<?= $e(pp1865_link($id,'en')) ?>" target="_blank" rel="noopener">EN</a></p>
       </div>
      </div>
     </details>
    </div>
    <?php endif; ?>
    <footer class="acts">
     <details class="act" id="nm<?= (int)$id ?>"><summary>Muuda nime</summary><form method="post" class="inline"><?= $hid('rename',$id) ?><input name="name" placeholder="<?= $e($l['name']) ?>" maxlength="60" aria-label="Uus nimi"><button type="submit" class="primary">Salvesta</button></form><small>Tühi = algne nimi.</small></details>
     <details class="act danger" id="hd<?= (int)$id ?>"><summary>Peida</summary><p>Peidetud pitseeria ei saa sisse logida.</p><form method="post"><?= $hid('hide',$id) ?><button type="submit" class="danger">Jah, peida</button></form></details>
    </footer>
