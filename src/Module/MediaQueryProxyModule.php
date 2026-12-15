<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Module;

use Override;
use Ray\Di\AbstractModule;
use Ray\MediaQuery\DbQueryConfig;
use Ray\MediaQuery\MediaQueryModule;

/** Registers every public #[DbQuery] interface as a Ray.MediaQuery proxy. */
final class MediaQueryProxyModule extends AbstractModule
{
    public function __construct(private readonly string $appDir)
    {
        parent::__construct();
    }

    #[Override]
    protected function configure(): void
    {
        $root = $this->appDir;
        /**
         * A plain MediaQuery directory scan would discover non-query helper
         * classes in be/src/Reason/Query. Use MediaQueryModule with a
         * #[DbQuery]-filtered Queries object to exclude them.
         *
         * @psalm-suppress InternalClass
         * @psalm-suppress InternalMethod
         */
        $this->install(new MediaQueryModule(
            MediaQueryQueries::fromAppRoot($root),
            [new DbQueryConfig($root . '/var/sql')],
        ));
    }
}
