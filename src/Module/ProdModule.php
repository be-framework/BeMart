<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Module;

use BEAR\Package\Context\ProdModule as PackageProdModule;
use BEAR\Package\Module\ReadOnlyAppModule;
use BEAR\QueryRepository\Cdn\FastlyModule;
use BEAR\QueryRepository\StoragePdoModule;
use BEAR\QueryRepository\StorageRedisEnvModule;
use Override;
use Ray\Di\AbstractModule;

use function getenv;

/**
 * Production context: BEAR.Package's ProdModule, plus the real same-origin origin.
 *
 * {@see AppModule} always installs `CsrfModule::withoutSameOriginCheck()`, leaving
 * the same-origin gate off (`AllowedOrigin` null) so it is context-neutral. An
 * absent origin in production would leave that gate down for every request,
 * silently, so this module reads the env once at compile time, refuses to boot
 * without it, and rebinds `AllowedOrigin` to turn the gate on. The env read lives
 * here, unwrapped: the context module is the composition root.
 *
 * The shared cache store is chosen by which env var is set when the injector is
 * compiled: `CACHE_PDO_DSN` (PDO), else `REDIS_DSN` (Redis), else the per-host local cache.
 *
 * With both Fastly env vars set, writes purge the CDN by surrogate key. The API key is compiled into
 * the injector, so the compiled directories must not leave the host that holds the key.
 */
final class ProdModule extends AbstractModule
{
    /** Env var holding the canonical browser origin the same-origin gate compares against. */
    public const ALLOWED_ORIGIN_ENV = 'BEMART_ALLOWED_ORIGIN';

    /** Env var holding the PDO DSN of the shared cache store; `CACHE_PDO_USER` / `CACHE_PDO_PASS` carry its credentials. */
    public const CACHE_PDO_DSN_ENV = 'CACHE_PDO_DSN';
    public const CACHE_PDO_USER_ENV = 'CACHE_PDO_USER';
    public const CACHE_PDO_PASS_ENV = 'CACHE_PDO_PASS';

    /** Set when compiling app.phar: the archive is read-only, so writes go to the booting machine's temp directory. */
    public const READ_ONLY_APP_ENV = 'BEMART_READ_ONLY_APP';

    /** Env var holding the Redis DSN of the shared cache store. */
    public const REDIS_DSN_ENV = 'REDIS_DSN';

    public const FASTLY_API_KEY_ENV = 'BEMART_FASTLY_API_KEY';
    public const FASTLY_SERVICE_ID_ENV = 'BEMART_FASTLY_SERVICE_ID';

    #[Override]
    protected function configure(): void
    {
        $origin = getenv(self::ALLOWED_ORIGIN_ENV);
        if ($origin === false || $origin === '') {
            throw new MissingAllowedOriginException(self::ALLOWED_ORIGIN_ENV);
        }

        // The storage module is installed before PackageProdModule so its ResourceObjectPool
        // binding wins over the package's local cache (first-wins, see below).
        $storage = $this->storageModule();
        if ($storage !== null) {
            $this->install($storage);
        }

        $cdn = $this->cdnModule();
        if ($cdn !== null) {
            $this->install($cdn);
        }

        if ($this->hasEnv(self::READ_ONLY_APP_ENV)) {
            $this->install(new ReadOnlyAppModule());
        }

        // Ray.Di: within one configure(), install() is first-wins, not last-wins — so
        // AllowedOriginModule's binding only survives because PackageProdModule does not
        // bind AllowedOrigin itself. If that ever changes, this install() must move first.
        $this->install(new PackageProdModule());
        $this->install(new AllowedOriginModule($origin));
    }

    private function storageModule(): AbstractModule|null
    {
        if ($this->hasEnv(self::CACHE_PDO_DSN_ENV)) {
            return new StoragePdoModule(
                self::CACHE_PDO_DSN_ENV,
                $this->hasEnv(self::CACHE_PDO_USER_ENV) ? self::CACHE_PDO_USER_ENV : null,
                $this->hasEnv(self::CACHE_PDO_PASS_ENV) ? self::CACHE_PDO_PASS_ENV : null,
            );
        }

        if ($this->hasEnv(self::REDIS_DSN_ENV)) {
            return new StorageRedisEnvModule(self::REDIS_DSN_ENV);
        }

        return null;
    }

    private function cdnModule(): AbstractModule|null
    {
        $apiKey = (string) getenv(self::FASTLY_API_KEY_ENV);
        $serviceId = (string) getenv(self::FASTLY_SERVICE_ID_ENV);
        if ($apiKey === '' && $serviceId === '') {
            return null;
        }

        // With one missing, a CDN would keep pages that no write purges.
        if ($apiKey === '' || $serviceId === '') {
            throw new IncompleteFastlyConfigException($apiKey === '' ? self::FASTLY_API_KEY_ENV : self::FASTLY_SERVICE_ID_ENV);
        }

        return new FastlyModule($apiKey, $serviceId, new CdnHttpTimeoutModule());
    }

    private function hasEnv(string $name): bool
    {
        $value = getenv($name);

        return $value !== false && $value !== '';
    }
}
