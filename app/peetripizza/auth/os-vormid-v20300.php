<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.3 — Robinsoni OS, pack 4 of owner 24.12 «Улучшаем дизайн и функционал админки пока не скажу стоп».
 *  1 Kaebus: pizzeria, order, category and status fold into one line, so the answer comes right after the letter.
 *  2 Pitseeriad, opened row: «OS loeb ise» is one line with its state.
 *  3 Kampaania form: what is needed first, the rest behind «Veel».
 *  4 Arved: without contracts a button to Lepingud, the company form stays folded.
 *  5 Esitlus on the phone: one row of buttons, no hole in the numbers, one list instead of ten boxes.
 *  6 Video: own name in the header, buttons in one line, even pictures.
 * Reads only our own files. Nothing goes to peetripizza.ee.
 */

/** (1) Opens the fold around the complaint form; stays open until the pizzeria and the category are known. */
function pp20300_meta_open(array $t,callable $nameOf): string {
    $pid=(int)$t['pid'];$cat=PP19530_CATS[$t['cat']]??'';
    $line=[$pid>0?$nameOf($pid):'Pitseeria valimata'];
    if((string)$t['ord']!=='')$line[]=(string)$t['ord'];
    $line[]=$cat!==''?$cat:'kategooria valimata';
    return '<details class="mt203"'.($pid>0&&$cat!==''?'':' open').'><summary><span>'.pp19530_e(implode(' · ',$line)).'</span><em>Muuda</em></summary>';
}

/** (3) Opens the «Veel» fold; open when an edited campaign already uses something inside. */
function pp20300_more_open(array $v,bool $edit): string {
    $used=$edit&&((string)$v['was']!==''||(int)$v['cost']>0||(string)$v['rc']!=='');
    return '<details class="mr203 w95"'.($used?' open':'').'><summary>Veel: tavahind, pilt, kulu ja kasum</summary><div class="f95">';
}

/** (2) State of «OS loeb ise» in one or two words. */
function pp20300_reads(string $s): string {
    return ['none'=>'väljas','ok'=>'sees','bad'=>'vale parool','net'=>'koduleht ei vasta'][$s]??'salvestatud';
}
