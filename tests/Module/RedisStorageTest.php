<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Tests\Module;

use BEAR\QueryRepository\ProdQueryRepositoryLogModule;
use BEAR\QueryRepository\QueryRepositoryInterface;
use BEAR\QueryRepository\StorageRedisEnvModule;
use BEAR\RepositoryModule\Annotation\CacheLog;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\Uri;
use Koriym\SemanticLogger\LogJson;
use Koriym\SemanticLogger\SemanticLoggerInterface;
use MyVendor\BeMart\Injector;
use PHPUnit\Framework\TestCase;
use Ray\Di\AbstractModule;
use Ray\Di\InjectorInterface;

use function fclose;
use function fsockopen;
use function getenv;
use function parse_url;
use function putenv;

/**
 * The shared cache store on Redis, reached through REDIS_DSN.
 *
 * The degradation test needs no server: it points at a closed port. The round trip runs only
 * when REDIS_DSN names a reachable server.
 */
final class RedisStorageTest extends TestCase
{
    private string|false $dsn;

    protected function setUp(): void
    {
        $this->dsn = getenv('REDIS_DSN');
    }

    protected function tearDown(): void
    {
        putenv($this->dsn === false ? 'REDIS_DSN' : 'REDIS_DSN=' . $this->dsn);
    }

    public function testAResourceIsSavedServedAndDroppedByTagInRedis(): void
    {
        $this->skipWithoutRedis();

        [$injector, $resource, $logger] = $this->wire();
        $uri = 'app://self/product/rows?limit=3';

        $injector->getInstance(QueryRepositoryInterface::class)->purge(new Uri('app://self/product/rows'));
        $logger->flush();

        $resource->get($uri);
        self::assertContains('save_value', self::types($logger->flush()), 'the cold read stored nothing');

        $resource->get($uri);
        self::assertContains('cache_hit', self::types($logger->flush()), 'the second read did not come from Redis');

        $injector->getInstance(QueryRepositoryInterface::class)->purge(new Uri('app://self/product/rows'));
        $logger->flush();

        $resource->get($uri);
        self::assertContains('cache_miss', self::types($logger->flush()), 'a purged tag still served from Redis');
    }

    public function testAnUnreachableServerDegradesToUncachedReadsAndIsLogged(): void
    {
        putenv('REDIS_DSN=redis://127.0.0.1:1');

        [, $resource, $logger] = $this->wire();

        $response = $resource->get('app://self/product/rows?limit=3');

        self::assertSame(200, $response->code);
        self::assertContains('pool_error', self::types($logger->flush()), 'a store that is down looks like a cold cache');
    }

    /** Resolving the pool is what would connect; compiling the injector must not */
    public function testBuildingTheInjectorDoesNotConnect(): void
    {
        putenv('REDIS_DSN=redis://127.0.0.1:1');

        $injector = $this->build();

        self::assertInstanceOf(ResourceInterface::class, $injector->getInstance(ResourceInterface::class));
    }

    /** @return array{InjectorInterface, ResourceInterface, SemanticLoggerInterface} */
    private function wire(): array
    {
        $injector = $this->build();

        return [$injector, $injector->getInstance(ResourceInterface::class), $injector->getInstance(SemanticLoggerInterface::class, CacheLog::class)];
    }

    private function build(): InjectorInterface
    {
        return Injector::getOverrideInstance('cli-fake-hal-app', new class extends AbstractModule {
            protected function configure(): void
            {
                $this->install(new StorageRedisEnvModule('REDIS_DSN'));
                $this->install(new ProdQueryRepositoryLogModule('php://memory'));
            }
        });
    }

    private function skipWithoutRedis(): void
    {
        $parts = $this->dsn === false ? false : parse_url($this->dsn);
        if ($parts === false || ! isset($parts['host'])) {
            self::markTestSkipped('REDIS_DSN is not set.');
        }

        $socket = @fsockopen($parts['host'], $parts['port'] ?? 6379, $errno, $error, 1);
        if ($socket === false) {
            self::markTestSkipped('REDIS_DSN is not reachable: ' . $error);
        }

        fclose($socket);
    }

    /** @return list<string> */
    private static function types(LogJson $log): array
    {
        $types = [];
        $walk = static function (array $node) use (&$walk, &$types): void {
            $types[] = (string) $node['type'];
            foreach ((array) ($node['log'] ?? []) as $child) {
                $walk((array) $child);
            }

            if (isset($node['close'])) {
                $walk((array) $node['close']);
            }
        };

        foreach ((array) ($log->toArray()['log'] ?? []) as $node) {
            $walk((array) $node);
        }

        return $types;
    }
}
