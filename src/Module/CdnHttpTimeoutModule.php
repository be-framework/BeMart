<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Module;

use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use Override;
use Ray\Di\AbstractModule;

/** Bounds the CDN purge calls: a write waits for its purge, and Guzzle waits forever by default. */
final class CdnHttpTimeoutModule extends AbstractModule
{
    private const string OPTIONS = 'bemart_cdn_http_options';

    #[Override]
    protected function configure(): void
    {
        $this->bind()->annotatedWith(self::OPTIONS)->toInstance(['connect_timeout' => 2, 'timeout' => 5]);
        $this->bind(ClientInterface::class)->toConstructor(Client::class, ['config' => self::OPTIONS]);
    }
}
