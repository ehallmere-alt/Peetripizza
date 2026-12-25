<?php declare(strict_types=1);
/* Peetri Pizza v20.35: the kitchen page sends its layers as a few glued files (built by tools/kitchen-bundle.py).
 * dashboard.php still lists every layer. If a run in the page differs from the built one, or the built file is
 * missing, that run is sent as separate files, exactly as before.
 * PP20350_ALL=false: only a device that opened dashboard.php?kiire=1 gets the glued files (cookie, ?kiire=0 turns it
 * off again). The owner checks it on one tablet first; after that set PP20350_ALL to true for every kitchen. */
const PP20350_ALL = false;
function pp20350_html(string $html): string {
    $root = dirname(__DIR__);
    $list = @include __DIR__ . '/kitchen-bundle-andmed-v20350.php';
    if (!is_array($list)) return $html;
    foreach ($list as [$file, $tags]) {
        if (!is_file($root . '/assets/' . strtok($file, '?'))) continue;
        $at = 0; $first = null; $cut = [];
        foreach ($tags as $tag) {
            $p = strpos($html, $tag, $at);
            if ($p === false) continue 2;
            $first ??= $p; $cut[] = $p; $at = $p + strlen($tag);
        }
        $new = str_ends_with($tags[0], '</script>')
            ? '<script src="assets/' . $file . '" defer></script>'
            : '<link rel="stylesheet" href="assets/' . $file . '">';
        for ($i = count($tags) - 1; $i >= 0; $i--) $html = substr_replace($html, $i === 0 ? $new : '', $cut[$i], strlen($tags[$i]));
    }
    return $html;
}
function pp20350_on(): bool {
    $ask = $_GET['kiire'] ?? null;
    if ($ask === '0' || $ask === '1') {
        setcookie('pp_kiire', $ask, ['expires' => time() + 180 * 86400, 'path' => dirname((string)$_SERVER['SCRIPT_NAME']),
            'secure' => !empty($_SERVER['HTTPS']), 'httponly' => true, 'samesite' => 'Lax']);
        return $ask === '1';
    }
    $own = $_COOKIE['pp_kiire'] ?? null;
    return $own === '1' || (PP20350_ALL && $own !== '0');
}
if (pp20350_on()) ob_start(static fn(string $h): string => pp20350_html($h));
