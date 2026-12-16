<?php

declare(strict_types=1);

use MyVendor\BeMart\Bootstrap;

require dirname(__DIR__) . '/vendor/autoload.php';

$database = '/persist/bemart.sqlite3';
if (! is_file($database)) {
    copy(dirname(__DIR__) . '/var/db/wasm.sqlite3', $database);
}

$sessions = '/persist/sessions';
if (! is_dir($sessions)) {
    mkdir($sessions, 0777, true);
}

ini_set('session.save_path', $sessions);
session_start([
    'use_strict_mode' => true,
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
]);

// php-cgi-wasm does not pass Origin / Sec-Fetch-Site to PHP; the service worker only serves its own origin.
$_SERVER['HTTP_SEC_FETCH_SITE'] ??= 'same-origin';

exit((new Bootstrap())('prod-html-eccube-sql-hal-app', $GLOBALS, $_SERVER));
