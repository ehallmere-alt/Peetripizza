<?php
declare(strict_types=1);
/**
 * Peetri Pizza v21.0.88 — Robinsoni OS: the page travels packed (gzip), as the styles already do in oscss.php.
 * With 18 pizzerias «Pitseeriad» is 600 KB of text and 77 KB packed: on a phone outside Wi-Fi that is the difference.
 * Only a whole HTML page is packed: files, pictures, an empty 204 and anything that names its own length stay as they are.
 */
function pp218800_pack(string $b,int $f): string {
    if($f&PHP_OUTPUT_HANDLER_CLEAN)return ''; // thrown away by the code that sends a file instead
    if(!($f&PHP_OUTPUT_HANDLER_START)||!($f&PHP_OUTPUT_HANDLER_FINAL)||strlen($b)<1400||headers_sent())return $b;
    $html=false;foreach(headers_list() as $h){if(preg_match('~^Content-(Length|Encoding|Disposition|Range):~i',$h))return $b;if(preg_match('~^Content-Type:\s*text/html~i',$h))$html=true;}
    if(!$html||!function_exists('gzencode')||ini_get('zlib.output_compression')||!preg_match('~\bgzip\b(?!\s*;\s*q=0(?:\.0*)?(?:\s*(?:,|$)))~i',(string)($_SERVER['HTTP_ACCEPT_ENCODING']??'')))return $b;
    $z=gzencode($b,5);if($z===false)return $b;
    header('Content-Encoding: gzip');header('Vary: Accept-Encoding',false);return $z;
}
