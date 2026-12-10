<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Tests\Http;

use BEAR\Resource\ResourceInterface;
use MyVendor\BeMart\Tests\Hypermedia\CustomerInquiryWorkflowTest as Workflow;
use MyVendor\BeMart\Tests\Support\LocalServerHost;

final class CustomerInquiryWorkflowTest extends Workflow
{
    protected function newResource(): ResourceInterface
    {
        return new HttpResource(
            LocalServerHost::for(self::class)->host,
            __DIR__ . '/json-index.php',
            __DIR__ . '/log',
        );
    }
}
