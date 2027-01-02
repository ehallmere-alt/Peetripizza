<?php
/** Peetri Pizza v17.2 — read-only local dependency/markup check. CLI only. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = dirname(__DIR__);
$html = file_get_contents($root . '/dashboard.php');
if ($html === false) { fwrite(STDERR, "No dashboard.\n"); exit(2); }
$errors = [];
preg_match_all('~(?:src|href)=["\'](assets/[^"\']+\.(?:js|css)(?:\?[^"\']*)?)["\']~i', $html, $m);
$seen = [];
foreach ($m[1] as $uri) {
    $rel = explode('?', $uri, 2)[0];
    if (!is_file($root . '/' . $rel)) $errors[] = "Missing: $rel";
    if (isset($seen[$rel])) $errors[] = "Duplicate asset: $rel";
    $seen[$rel] = true;
}
foreach (['ordersPage','productsPage','statisticsPage','settingsPage'] as $id) {
    if (!str_contains($html, 'id="' . $id . '"')) $errors[] = "Missing page: $id";
}
if (!str_contains($html, 'pp170-booting')) $errors[] = 'Missing first-paint guard';
if (!str_contains($html, 'page:not(.active)')) $errors[] = 'Missing inactive-page guard';
if (!str_contains($html, 'html.pp170-booting body>.shell{visibility:hidden')) $errors[] = 'Missing v17.1 header boot guard';
if (!is_file($root . '/api/client-log.php')) $errors[] = 'Missing v17.4 client error journal endpoint';
$login = file_get_contents($root . '/index.php') ?: '';
if (!str_contains($login, 'login-v175.js') || !is_file($root . '/assets/login-v175.js') || !is_file($root . '/assets/login-v175.css')) $errors[] = 'Missing v17.5 login page assets';
// 21.0.98: the old layers live only inside the loaded bundles, so look for their sections there (was one line per version).
$pp17 = static fn(string $f): string => (string)@file_get_contents($root . '/assets/' . $f);
$app17 = $pp17('app-a-v1767.js') . $pp17('app-b-v1767.js');
foreach (['header-v127','header-v129','stats-v143','order-adapter','sound-v141','live-status-v155','kitchen-v113','valmis-v134','header-v115','header-v130','header-v132','header-v133','online-v142','features-v145','features-v146','features-v147','features-v148','live-v149','live-v150','live-v154','pickup-v155','kitchen-v155','kitchen-v156','home-v157','home-v158','peetri-v160','peetri-v161','peetri-v162','peetri-v163','peetri-v164','menu-live-v1692','header-v171','ui-v172','ops-v174','ops-v176','ops-v179','ops-v1711','ops-v1712','late-v1714','ops-v1722','ops-v1723','ops-v1724','ops-v1725','ops-v1726','ops-v1728','ops-v1729','ops-v1730','ops-v1732','ops-v1733','ops-v1734','ops-v1735','ops-v1736','ops-v1737','ops-v1738','ops-v1739','ops-v1740','ops-v1741','ops-v1745','ops-v1746','ops-v1747','ops-v1748','ops-v1749','ops-v1750','ops-v1751','ops-v1754','ops-v1755','ops-v1758','ops-v1763','ops-v1766','boot-v170'] as $f17) if (!str_contains($app17, '/* == assets/' . $f17 . '.js == */')) $errors[] = 'Missing section in app-a / app-b: ' . $f17;
foreach (['ops-v1710.js','ops-v1714.js','ops-v1716.js','ops-v1718.js','ops-v1719.js','ops-v1721.js','print-monitor-v1714.js','print-v169.js','operations-v168.js'] as $f17) if (!str_contains($app17, $f17) || !is_file($root . '/assets/' . $f17)) $errors[] = 'Late loader misses ' . $f17;
foreach (['assets/ops-v1714.css','assets/ops-v1716.css','assets/ops-v1718.css','assets/ops-v1719.css','assets/ops-v1721.css','assets/dough-v1712.css','assets/dough-v1714.css','assets/dough-v1739.css','assets/dough-v1740.css','assets/login-v1740.css','assets/manifest-v1740.json','assets/.htaccess','sw.js','api/site-status.php','api/version.php','api/print-log.php','api/kitchen-analytics.php','api/backup.php','api/release.php','api/dough-site.php'] as $f17) if (!is_file($root . '/' . $f17)) $errors[] = 'Missing file ' . $f17;
if (!str_contains($pp17('app-core-v141.js'), 'pp1717Mark') || !str_contains($pp17('app-v1767.css'), 'pp1717')) $errors[] = 'Missing v17.17 allergy marks';
foreach (['assets/timer-v1767.js','assets/app-a-v1767.js','assets/app-b-v1767.js','assets/app-v1767.css','tools/diag.php'] as $f17) if (!is_file($root . '/' . $f17) || ($f17 !== 'tools/diag.php' && !str_contains($html, $f17 . '?v='))) $errors[] = 'Missing v17.67 layer (' . $f17 . ')';
echo "Peetri Pizza v18.29 local smoke check — " . count($seen) . " assets referenced\n";
if ($errors) { foreach ($errors as $error) echo "FAIL: $error\n"; exit(1); }
echo "OK: all referenced assets present, page IDs and boot guards found.\n";
echo "NOTE: not a test of upstream LIVE, real printer, or PHP session setup.\n";
