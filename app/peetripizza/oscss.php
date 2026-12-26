<?php
declare(strict_types=1);
/* Peetri Pizza v20.41 (103): stylesheets of Robinsoni OS in one answer (auth/os-css-v204100.php). Only public files of assets/, no session, no data. */
require __DIR__.'/auth/os-css-v204100.php';
$n=pp204100_names(is_string($_GET['f']??null)?$_GET['f']:'');
if(!$n){http_response_code(404);header('Content-Type: text/plain; charset=utf-8');exit('404');}
$k=pp204100_key($n);$css=pp204100_build($n);
header('Content-Type: text/css; charset=utf-8');header('X-Content-Type-Options: nosniff');header('Vary: Accept-Encoding');
header('Cache-Control: '.(($_GET['k']??'')===$k?'public, max-age=31536000, immutable':'no-cache'));
if(function_exists('gzencode')&&!ini_get('zlib.output_compression')&&str_contains((string)($_SERVER['HTTP_ACCEPT_ENCODING']??''),'gzip')){header('Content-Encoding: gzip');$css=(string)gzencode($css,6);}
echo $css;
