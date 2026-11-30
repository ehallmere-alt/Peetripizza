<?php
// DEV TEST HARNESS ONLY. Never deploy. Active only under `php -S` (cli-server).
// Fakes a logged-in kitchen session so the dashboard can be tested without real credentials.
if (PHP_SAPI === 'cli-server') {
    // run-tests.js calls dashboard.php?__pp_test_reset=1 before every test so saved kitchen state
    // (statuses, Väljastus, prints, dough...) from an earlier test or run never leaks in.
    if (isset($_GET['__pp_test_reset'])) {
        $dir = dirname($_SERVER['SCRIPT_FILENAME']) . '/private_data';
        $it = is_dir($dir) ? new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) : [];
        foreach ($it as $f) { $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname()); }
        header('Content-Type: text/plain'); echo "reset\n"; exit;
    }
    session_name('PEETRI_STAFF');
    $second = ($_SERVER['HTTP_X_PP_TEST_LOCATION'] ?? '') === '100';
    session_id($second ? 'peetridevtestsession02' : 'peetridevtestsession01');
    session_start();
    $_SESSION['pp_pizzeria'] = ['id' => $second ? 100 : 99, 'name' => $second ? 'Test B' : 'Test'];
    $_SESSION['pp_staff'] = 'Test';
    $_SESSION['pp_logged_in'] = $_SESSION['pp_logged_in'] ?? time();
    $_SESSION['pp_last_seen'] = time();
}
