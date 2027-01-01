<?php
declare(strict_types=1);
/*
 * Peetri Pizza v19.19 — Robinsoni OS → Seaded in order (owner 17.12: «Вкладку Seaded организуй красиво, как в лучшей админке»,
 * «Päevapakkumised отдельным пунктом! Везде добавь иконки»). Line icons (inline SVG: the page CSP forbids style="")
 * and which section opens after a save (from the ?ok= code). Nothing here writes anything.
 */
const PP19190_ICONS=[
 'data'=>'<ellipse cx="12" cy="6" rx="7.5" ry="3"/><path d="M4.5 6v12c0 1.7 3.4 3 7.5 3s7.5-1.3 7.5-3V6M4.5 12c0 1.7 3.4 3 7.5 3s7.5-1.3 7.5-3"/>', // v21.0.75: Andmed had the lock of «Lukusta»
 'letter'=>'<rect x="3" y="5.5" width="18" height="13" rx="2"/><path d="M4 7l8 6 8-6"/>','star'=>'<path d="M12 3.5l2.6 5.4 5.9.8-4.3 4.1 1 5.9L12 16.9l-5.2 2.8 1-5.9L3.5 9.7l5.9-.8z"/>', // v19.96
 'megaphone'=>'<path d="M4 10v4h3l7 4V6L7 10z"/><path d="M17 9.5a3.5 3.5 0 0 1 0 5M7 14l1.5 5h2.5l-1-4.5"/>',
 'phone'=>'<path d="M6 3h3l1.5 4.5-2 1.5a11 11 0 0 0 6.5 6.5l1.5-2L21 15v3a2 2 0 0 1-2 2A16 16 0 0 1 4 5a2 2 0 0 1 2-2z"/>',
 'users'=>'<circle cx="9" cy="8" r="3.2"/><path d="M3 20c0-3.5 2.7-6 6-6s6 2.5 6 6"/><path d="M16 4.6a3.2 3.2 0 0 1 0 6.3M18 14.3c1.9.8 3 2.9 3 5.7"/>',
 'store'=>'<path d="M4 10h16l-1-5H5z"/><path d="M5 10v9h8M19 10v3"/><path d="M18 16v6M15 19h6"/>',
 'sms'=>'<path d="M4 5h16v11H9l-5 4z"/><path d="M8 10h.01M12 10h.01M16 10h.01"/>',
 'device'=>'<rect x="7" y="2.5" width="10" height="19" rx="2.2"/><path d="M11 18h2"/>',
 'video'=>'<rect x="3" y="6" width="13" height="12" rx="2"/><path d="M16 10.5l5-3v9l-5-3z"/>',
 'help'=>'<circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.5 2.5 0 1 1 3.5 2.3c-.6.3-1 .9-1 1.6v.6M12 17v.01"/>',
 'plus'=>'<path d="M12 5v14M5 12h14"/>',
 'switch'=>'<rect x="2.5" y="7" width="19" height="10" rx="5"/><circle cx="16.5" cy="12" r="3"/>', // v19.74: Lülitid
 'lock'=>'<rect x="5" y="10.5" width="14" height="10" rx="2"/><path d="M8 10.5V7.5a4 4 0 0 1 8 0v3"/>', // v19.71: Andmed
];
/** v21.0.68: the parts of Seaded, in this order. The same parts are in Kõik lehed (PP216700_PARTS). */
const PP216800_PARTS=['Köök'=>['koogile','kontaktid','raske','abi'],'Kliendile'=>['sms','google'],'Sissepääs'=>['juhatajad','seadmed','lukusta'],'Robinsoni OS'=>['lulitid','andmed','kiri','tekst','koik']];
function pp19190_ico(string $k): string {
    $p=PP19190_ICONS[$k]??'';if($p==='')return '';
    return '<svg class="i19" viewBox="0 0 24 24" aria-hidden="true">'.$p.'</svg>';
}
/** The section to open after a save (same ?ok= codes the four folds of 19.10 used). '' = none (the phone shows the menu). */
function pp19190_open(string $ok): string {
    static $map=[
     'koogile'=>['notice','notice0','task','taskbad','taskdel'],
     'kontaktid'=>['contacts','contactsbad'],
     'juhatajad'=>['mgr','mgrdel','mgrname','mgrpw','mgrids','mgrsame','mgrmany','mgrbad'],
     'sms'=>['sms','smsbad','smspart','smstest','smstestbad','smsnum'],
     'seadmed'=>['forgot','osout'],
    ];
    foreach($map as $sec=>$codes)if(in_array($ok,$codes,true))return $sec;
    return '';
}
