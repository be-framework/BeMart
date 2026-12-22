<?php

declare(strict_types=1);

/**
 * Empties the resource cache and purges the CDN, for when the database changes without a write
 * through the application. Run it with the server's environment.
 */

use BEAR\QueryRepository\Cdn\FastlyCachePurger;
use BEAR\QueryRepository\PurgerInterface;
use BEAR\RepositoryModule\Annotation\ResourceObjectPool;
use MyVendor\BeMart\Injector;
use Symfony\Component\Cache\Adapter\TagAwareAdapterInterface;

require dirname(__DIR__) . '/vendor/autoload.php';

$injector = Injector::getInstance(getenv('APP_CONTEXT') ?: 'prod-html-eccube-sql-hal-app');

$pool = $injector->getInstance(TagAwareAdapterInterface::class, ResourceObjectPool::class);
if (! $pool->clear()) {
    fwrite(STDERR, "clear-caches: the resource cache was not cleared\n");
    exit(1);
}

// The CDN last: a page it refetches before the cache is empty would be stored again for a year.
$purger = $injector->getInstance(PurgerInterface::class);
$purger('bemart');

$cdn = $purger instanceof FastlyCachePurger ? 'purged' : 'not configured';
echo "clear-caches: done (CDN {$cdn})\n";
