<?php

declare(strict_types=1);

use MyVendor\BeMart\Bootstrap;

require dirname(__DIR__) . '/vendor/autoload.php';

$database = '/persist/bemart.sqlite3';
$seed = dirname(__DIR__) . '/var/db/wasm.sqlite3';
$sessions = '/persist/sessions';

// Before Bootstrap, so a reset also recovers a broken database.
if (($_SERVER['REQUEST_URI'] ?? '') === '/?reset') {
    copy($seed, $database);
    foreach (glob($sessions . '/*') ?: [] as $session) {
        unlink($session);
    }

    // Stored pages would keep showing what the old database held. The application writes below
    // the temporary directory, under its own name.
    $written = sys_get_temp_dir() . '/MyVendor';
    if (is_dir($written)) {
        $entries = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($written, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($entries as $entry) {
            $entry->isDir() && ! $entry->isLink() ? rmdir($entry->getPathname()) : unlink($entry->getPathname());
        }
    }

    header('Content-Type: text/plain; charset=UTF-8');
    if (is_dir($written) && (new FilesystemIterator($written))->valid()) {
        http_response_code(500);
        echo "リセットできませんでした。保存したページが残っています\n";
        exit(1);
    }

    echo "リセットされました\n";
    exit(0);
}

if (! is_file($database)) {
    copy($seed, $database);
}

if (! is_dir($sessions)) {
    mkdir($sessions, 0777, true);
}

ini_set('session.save_path', $sessions);
session_start([
    'use_strict_mode' => true,
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
]);

// php-cgi-wasm does not pass Origin / Sec-Fetch-Site to PHP; the service worker refuses other origins' writes.
$_SERVER['HTTP_SEC_FETCH_SITE'] ??= 'same-origin';

exit((new Bootstrap())('prod-html-eccube-sql-hal-app', $GLOBALS, $_SERVER));
