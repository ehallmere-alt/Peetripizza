<?php
declare(strict_types=1);
/**
 * v19.99 (owner 24.12 «Да» to «same back buttons on the kitchen side»): the inside of the back button of the side pages
 * (Halduskeskus, Seadmed, Süsteemi tervis, Statistika, Peetri Pizza koduleht, Köögi kontroll, juhend, abi, Taigna tellimine).
 * Same look as pp19980_back() in Robinsoni OS. The page keeps its own <a> with its id/classes (scripts use them) and adds
 * class «bk99»; look in assets/back-v19990.css. Fixed texts only; an old «← » in front of the text is dropped.
 */
function pp19990_back(string $label): string {
    return '<i aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M14.5 6l-6 6 6 6"/></svg></i><span>'.htmlspecialchars((string)preg_replace('/^←\s*/u','',$label),ENT_QUOTES,'UTF-8').'</span>';
}
