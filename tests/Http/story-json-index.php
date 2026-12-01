<?php

declare(strict_types=1);

use MyVendor\BeMart\Bootstrap;
use MyVendor\BeMart\Tests\Support\HttpStoryModule;

// The admin 2FA login challenge lives in $_SESSION, which has to survive from one request to the next
$sessionPath = __DIR__ . '/../../var/tmp/http-story/session';
if (! is_dir($sessionPath)) {
    mkdir($sessionPath, 0777, true);
}

session_save_path($sessionPath);
session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
]);

require __DIR__ . '/../../vendor/autoload.php';

// The story client names the customer it signs in as; without the header it is a guest
$customerId = $_SERVER['HTTP_X_BEMART_TEST_CUSTOMER_ID'] ?? null;
$customerId = is_string($customerId) && $customerId !== '' ? $customerId : null;

exit((new Bootstrap())('admin-test-hal-app', $GLOBALS, $_SERVER, new HttpStoryModule($customerId)));
