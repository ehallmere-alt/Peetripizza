<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.1 — Robinsoni OS, pack 2 of owner 24.12 «Улучшаем дизайн и функционал админки пока не скажу стоп».
 *  1 Pizzeria page: «Teine pitseeria» goes straight to another pizzeria, without the way back through Täna.
 *  2 Aruanne on the computer: Pitseeriad and Populaarsemad pitsad side by side.
 *  3 Kuu aruanne: the same header as every page, four numbers in a row, no «Andmeid pole» block on the paper.
 *  4 Tooted: one period for the whole page, no tabs with 0.
 *  5 Koduleht: a pizzeria the site did not tell about is «seis teadmata» and is not counted as open.
 *  6 «Valmis 6.01?»: what every pizzeria is missing is said once.
 * Reads only our own files. Nothing goes to peetripizza.ee.
 */

/** (1) A closed list with the other pizzerias; '' when there is only one. */
function pp20100_jump(array $ids,int $cur,callable $nameOf,callable $brandChip): string {
    $o='';foreach($ids as $id){$id=(int)$id;if($id===$cur)continue;
        $o.='<li><a href="?v=koht&amp;id='.$id.'">'.$brandChip($id).'<span>'.pp1861_e($nameOf($id)).'</span></a></li>';}
    return $o===''?'':'<details class="jump201"><summary>Teine pitseeria</summary><ul>'.$o.'</ul></details>';
}

/** (6) Marks missing in every row: [column => true]. $rows = [id, mgr, contract, tablet, confirmed, all]; the tablet link is per pizzeria, so it stays in the rows. */
function pp20100_common(array $rows): array {
    if(count($rows)<2)return [];
    $o=[];foreach([1,2,4] as $c)if(!array_filter($rows,static fn($r)=>$r[$c]))$o[$c]=true;
    return $o;
}
