<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Tests\Http;

use BEAR\Resource\ResourceInterface;
use MyVendor\BeMart\Tests\Hypermedia\AdminAuthorityRoleWorkflowTest as Workflow;
use MyVendor\BeMart\Tests\Support\LocalServerHost;

final class AdminAuthorityRoleWorkflowTest extends Workflow
{
    protected function newResource(): ResourceInterface
    {
        return new HttpResource(
            LocalServerHost::for(self::class)->host,
            __DIR__ . '/prod-json-index.php',
            __DIR__ . '/log/admin-authority-role-workflow.log',
        );
    }
}
