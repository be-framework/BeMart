<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Module;

use RuntimeException;

use function sprintf;

final class IncompleteFastlyConfigException extends RuntimeException
{
    public function __construct(string $missingEnv)
    {
        parent::__construct(sprintf('%s is not set. Set both Fastly variables, or neither to run without a CDN.', $missingEnv));
    }
}
