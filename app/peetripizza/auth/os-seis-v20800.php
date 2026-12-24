<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.8 — Robinsoni OS, pack 8 of owner 24.12 («Го дальше»).
 *  1 Pizzeria page, computer: the day chart and the week block side by side instead of two full-width charts.
 *  2 Fixed: the day letters under «See nädal ja eelmine» did not stand under their bars on the computer.
 *  3 Pizzeria page, phone: three even tiles in a row; ▲▼ always under the number.
 *  4 Koduleht: pizzerias the site says nothing about are one line that opens, not a row of «seis teadmata» each.
 *  5 SMS kliendile: account first, price and e-mail under «Veel»; two columns on the computer.
 *  6 Esmaspäeva kiri: the preview opens on a tap. Google'i hinnang: link and «Tšekil» in one row on the phone.
 * Reads only our own files. Nothing new is sent anywhere.
 */

/** (4) $known / $unknown = ready <li> rows. Nobody known = all rows stay visible. */
function pp20800_site_list(array $known,array $unknown): string {
    if(!$known||count($unknown)<2)return '<ul class="list86">'.implode('',$known).implode('',$unknown).'</ul>';
    return '<ul class="list86">'.implode('',$known).'</ul><details class="un208"><summary>Seis teadmata: '.count($unknown).' pitseeriat</summary><ul class="list86">'.implode('',$unknown).'</ul></details>';
}
