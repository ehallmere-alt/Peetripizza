<?php
declare(strict_types=1);
/*
 * Peetri Pizza v18.94 — Robinsoni Restoranid OS, own address: https://www.crestudio.ee/peetripizza/os/
 * Same server and same private_data as the kitchen app; one update command keeps both. Its own session cookie
 * (auth/bootstrap.php, PEETRI_OS) and its own icon (os/manifest.php). The page itself is ../omanik.php.
 */
const PP1894_OS=true;
require dirname(__DIR__).'/omanik.php';
