<?php

declare(strict_types=1);

use MyVendor\BeMart\Bootstrap;
use MyVendor\BeMart\Tests\Support\HttpStoryModule;

$sessionPath = __DIR__ . '/../../var/tmp/html/session';
if (! is_dir($sessionPath)) {
    mkdir($sessionPath, 0777, true);
}

session_save_path($sessionPath);
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start([
        'use_strict_mode' => false,
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
    ]);
}

// HTTP tests run the HTML adapter but still use the deterministic FakeQuery
// corpus. Pin the cart session to the fake fixture prefix; real HTML entry
// points keep using the session-derived prefix.
$_SESSION['cart_session_prefix'] ??= 'session-prefix-1';

require __DIR__ . '/../../vendor/autoload.php';

// HtmlStoryTest names the customer of a signed-in role or marks a guest; with neither header, FakeModule signs in customer-001
// An admin story runs the admin app, whose FakeAdminSession signs in the admin
$context = isset($_SERVER['HTTP_X_BEMART_TEST_ADMIN']) ? 'admin-html-test-hal-app' : 'html-test-hal-app';
$customerId = $_SERVER['HTTP_X_BEMART_TEST_CUSTOMER_ID'] ?? null;
$isGuest = isset($_SERVER['HTTP_X_BEMART_TEST_GUEST']);
$override = match (true) {
    $isGuest => new HttpStoryModule(null),
    is_string($customerId) && $customerId !== '' => new HttpStoryModule($customerId),
    default => null,
};

exit((new Bootstrap())($context, $GLOBALS, $_SERVER, $override));
