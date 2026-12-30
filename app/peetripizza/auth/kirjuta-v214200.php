<?php
declare(strict_types=1);
/*
 * Peetri Pizza v21.0.46 — a file that is open and locked is written over without ever being empty.
 * Before, many small files were first cut to nothing and then written: another page reading in that moment saw an empty file (a KINNI set in OS
 * was «gone», the kitchen's Otsas list was «empty»), and a full disk left them empty for good.
 */
/** $h: opened with «c+» and locked. false = nothing changed (the old contents are put back). */
function pp214200_put($h,string|false|null $new): bool {
    if(!is_string($new)||$new==='')return false;
    rewind($h);$old=(string)stream_get_contents($h);rewind($h);
    if(@fwrite($h,$new)===strlen($new)&&fflush($h))return ftruncate($h,strlen($new));
    rewind($h);@fwrite($h,$old);fflush($h);ftruncate($h,strlen($old));return false;
}
