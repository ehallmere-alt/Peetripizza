<?php
declare(strict_types=1);
// v19.71 test helper: read / write a vault-sealed value (session file, os-feed token) the way the app does.
// php vault-worker.php <app bootstrap.php> open|seal   (value on stdin, result on stdout)
require $argv[1];
$in=stream_get_contents(STDIN);
echo $argv[2]==='seal'?pp19710_seal((string)$in):pp19710_open((string)$in);
