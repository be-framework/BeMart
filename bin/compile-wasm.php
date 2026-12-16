<?php

declare(strict_types=1);

use BEAR\Package\Compiler;

require dirname(__DIR__) . '/vendor/autoload.php';

ini_set('memory_limit', '-1');
putenv('BEMART_ALLOWED_ORIGIN=' . (getenv('WASM_ORIGIN') ?: 'http://localhost:8767'));
putenv('BEMART_READ_ONLY_APP=1');
putenv('DATABASE_URL=sqlite:/persist/bemart.sqlite3');

$compiler = new Compiler('MyVendor\BeMart', 'prod-html-eccube-sql-hal-app', dirname(__DIR__));
$code = $compiler();
exit($code === 0 ? $compiler->phar('bin/wasm.php') : $code);
