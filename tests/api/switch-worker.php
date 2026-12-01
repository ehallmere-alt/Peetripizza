<?php
declare(strict_types=1);
require $argv[1];
$kind=$argv[2]??'';
$value=($argv[3]??'0')==='1';
exit(pp1843_set_switch(65,$kind,$value)?0:1);
