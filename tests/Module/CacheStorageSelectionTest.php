<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Tests\Module;

use BEAR\AppMeta\Meta;
use BEAR\RepositoryModule\Annotation\ResourceObjectPool;
use MyVendor\BeMart\Injector as AppInjector;
use MyVendor\BeMart\Module\AppModule;
use MyVendor\BeMart\Module\ProdModule;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use Ray\Di\AbstractModule;
use Ray\Di\Injector;
use Ray\Di\InjectorInterface;
use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionProperty;
use Symfony\Component\Cache\Adapter\AdapterInterface;
use Symfony\Component\Cache\Adapter\PdoTagAwareAdapter;
use Symfony\Component\Cache\Adapter\RedisAdapter;
use Symfony\Component\Cache\Adapter\TagAwareAdapter;
use Symfony\Component\Cache\Adapter\TagAwareAdapterInterface;
use Ray\PsrCacheModule\FilesystemAdapter;

use function dirname;
use function file_get_contents;
use function getenv;
use function ini_set;
use function is_dir;
use function putenv;
use function str_contains;

/**
 * Which store the resource cache lands in is decided by the env var set when the injector is built.
 *
 * Each case runs in its own process: ProdModule reads the environment while it is configured.
 */
final class CacheStorageSelectionTest extends TestCase
{
    private const PDO_DSN = 'mysql:host=127.0.0.1;port=1;dbname=none';

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testWithoutAStoreEnvTheLocalCacheIsKept(): void
    {
        $this->clearStoreEnv();

        $pool = $this->prodInjector()->getInstance(TagAwareAdapterInterface::class, ResourceObjectPool::class);

        self::assertInstanceOf(TagAwareAdapter::class, $pool);
        self::assertInstanceOf(FilesystemAdapter::class, self::itemsPool($pool));
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testCachePdoDsnSelectsTheMySqlStore(): void
    {
        $this->clearStoreEnv();
        putenv('CACHE_PDO_DSN=' . self::PDO_DSN);
        putenv('CACHE_PDO_USER=app');
        putenv('CACHE_PDO_PASS=secret');

        $pool = $this->prodInjector()->getInstance(TagAwareAdapterInterface::class, ResourceObjectPool::class);

        self::assertInstanceOf(PdoTagAwareAdapter::class, $pool);
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testCachePdoDsnWorksWithoutCredentialVariables(): void
    {
        $this->clearStoreEnv();
        putenv('CACHE_PDO_DSN=' . self::PDO_DSN);

        $pool = $this->prodInjector()->getInstance(TagAwareAdapterInterface::class, ResourceObjectPool::class);

        self::assertInstanceOf(PdoTagAwareAdapter::class, $pool);
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testRedisDsnSelectsTheRedisStoreWithoutConnecting(): void
    {
        $this->clearStoreEnv();
        putenv('REDIS_DSN=redis://127.0.0.1:1');

        $pool = $this->prodInjector()->getInstance(TagAwareAdapterInterface::class, ResourceObjectPool::class);

        self::assertInstanceOf(TagAwareAdapter::class, $pool);
        self::assertInstanceOf(RedisAdapter::class, self::itemsPool($pool));
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testPdoWinsWhenBothStoresAreNamed(): void
    {
        $this->clearStoreEnv();
        putenv('CACHE_PDO_DSN=' . self::PDO_DSN);
        putenv('REDIS_DSN=redis://127.0.0.1:1');

        $pool = $this->prodInjector()->getInstance(TagAwareAdapterInterface::class, ResourceObjectPool::class);

        self::assertInstanceOf(PdoTagAwareAdapter::class, $pool);
    }

    /** The production context compiles its injector; the store has to survive that, not only the in-memory build */
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testTheCompiledProdContextUsesTheStoreFromTheEnv(): void
    {
        if (getenv('DATABASE_URL') === false || getenv('DATABASE_URL') === '') {
            self::markTestSkipped('DATABASE_URL not set — the prod context requires SQL wiring.');
        }

        $this->clearStoreEnv();
        putenv(ProdModule::ALLOWED_ORIGIN_ENV . '=https://shop.example');
        putenv('CACHE_PDO_DSN=' . self::PDO_DSN);

        // A distinct override class gets its own compiled script directory, so the contexts the
        // suite compiled up front, without a store, are not what is read back.
        // Compiling on demand reports itself through error_log(); the child's stderr would fail the test.
        ini_set('error_log', '/dev/null');
        $injector = AppInjector::getOverrideInstance('prod-eccube-sql-hal-app', new class extends AbstractModule {
            protected function configure(): void
            {
            }
        });

        self::assertInstanceOf(PdoTagAwareAdapter::class, $injector->getInstance(TagAwareAdapterInterface::class, ResourceObjectPool::class));
        self::assertNotInstanceOf(PdoTagAwareAdapter::class, $injector->getInstance(AdapterInterface::class, ResourceObjectPool::class));
    }

    /** Only the names of the env vars may reach the compiled scripts; their values are read at runtime */
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testCompiledScriptsHoldNoPdoCredentials(): void
    {
        $this->clearStoreEnv();
        putenv('CACHE_PDO_DSN=mysql:host=leak-probe-dsn-host;dbname=leak-probe-db');
        putenv('CACHE_PDO_USER=leak-probe-user');
        putenv('CACHE_PDO_PASS=leak-probe-pass');

        $this->compileProd(new class extends AbstractModule {
            protected function configure(): void
            {
            }
        });

        self::assertSame([], self::filesContaining('leak-probe'));
        self::assertNotSame([], self::filesContaining('CACHE_PDO_PASS'), 'the compiled store no longer reads its password from the env');
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testCompiledScriptsHoldNoRedisCredentials(): void
    {
        $this->clearStoreEnv();
        putenv('REDIS_DSN=redis://leak-probe-user:leak-probe-pass@127.0.0.1:1');

        $this->compileProd(new class extends AbstractModule {
            protected function configure(): void
            {
            }
        });

        self::assertSame([], self::filesContaining('leak-probe'));
        self::assertNotSame([], self::filesContaining('REDIS_DSN'));
    }

    /** The override class names the compiled directory: a build made under another env is read back as is */
    private function compileProd(AbstractModule $override): void
    {
        if (getenv('DATABASE_URL') === false || getenv('DATABASE_URL') === '') {
            self::markTestSkipped('DATABASE_URL not set — the prod context requires SQL wiring.');
        }

        putenv(ProdModule::ALLOWED_ORIGIN_ENV . '=https://shop.example');
        ini_set('error_log', '/dev/null');
        AppInjector::getOverrideInstance('prod-eccube-sql-hal-app', $override)->getInstance(TagAwareAdapterInterface::class, ResourceObjectPool::class);
    }

    /** @return list<string> */
    private static function filesContaining(string $needle): array
    {
        $hits = [];
        $root = dirname(__DIR__, 2) . '/var';
        foreach (['build/prod-eccube-sql-hal-app', 'tmp/prod-eccube-sql-hal-app'] as $dir) {
            if (! is_dir($root . '/' . $dir)) {
                continue;
            }

            foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/' . $dir, FilesystemIterator::SKIP_DOTS)) as $file) {
                if ($file->isFile() && str_contains((string) file_get_contents($file->getPathname()), $needle)) {
                    $hits[] = $file->getPathname();
                }
            }
        }

        return $hits;
    }

    private function prodInjector(): InjectorInterface
    {
        putenv(ProdModule::ALLOWED_ORIGIN_ENV . '=https://shop.example');

        return new Injector(new ProdModule(new AppModule(new Meta('MyVendor\\BeMart', 'prod-app'))));
    }

    private function clearStoreEnv(): void
    {
        foreach (['CACHE_PDO_DSN', 'CACHE_PDO_USER', 'CACHE_PDO_PASS', 'REDIS_DSN'] as $name) {
            putenv($name);
        }
    }

    private static function itemsPool(TagAwareAdapter $pool): mixed
    {
        return (new ReflectionProperty(TagAwareAdapter::class, 'pool'))->getValue($pool);
    }
}
