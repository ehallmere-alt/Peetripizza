<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.30 — the logo in the header of Robinsoni OS. v21.0.59: «?» with its help window (three languages) is gone,
 * owner 01.01.2027 «Это убрать». Do not bring it back.
 */
function pp203000_help(string $view,string $title,string $logo): string {
    return '<span class="h58-logo"><img src="../assets/'.htmlspecialchars($logo,ENT_QUOTES,'UTF-8').'" alt="Robinsoni OS" width="40" height="40"></span>';
}
