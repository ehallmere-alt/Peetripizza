<?php
declare(strict_types=1);
/* Peetri Pizza v18.94 — home-screen icon of Robinsoni Restoranid OS (served by PHP: the site denies *.json files). */
header('Content-Type: application/manifest+json; charset=utf-8');
header('Cache-Control: public, max-age=3600');
header('X-Content-Type-Options: nosniff');
echo json_encode([
 'id'=>'/peetripizza/os/',
 'name'=>'Robinsoni Restoranid OS',
 'short_name'=>'Robinsoni OS',
 'start_url'=>'/peetripizza/os/',
 'scope'=>'/peetripizza/os/',
 'display'=>'standalone',
 'background_color'=>'#0f3d2a',
 'theme_color'=>'#0f3d2a',
 'icons'=>[
  ['src'=>'../assets/os-icon-192-v1894.png','sizes'=>'192x192','type'=>'image/png','purpose'=>'any'],
  ['src'=>'../assets/os-icon-512-v1894.png','sizes'=>'512x512','type'=>'image/png','purpose'=>'any'],
  ['src'=>'../assets/os-icon-maskable-512-v1894.png','sizes'=>'512x512','type'=>'image/png','purpose'=>'maskable'],
 ],
],JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT);
