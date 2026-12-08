<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Tests\Module;

use BEAR\QueryRepository\ProdQueryRepositoryLogModule;
use BEAR\QueryRepository\QueryRepositoryInterface;
use BEAR\QueryRepository\StoragePdoModule;
use BEAR\RepositoryModule\Annotation\CacheLog;
use BEAR\RepositoryModule\Annotation\ResourceObjectPool;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\Uri;
use Koriym\SemanticLogger\LogJson;
use Koriym\SemanticLogger\SemanticLoggerInterface;
use MyVendor\BeMart\Injector;
use PDO;
use PDOException;
use PHPUnit\Framework\TestCase;
use Ray\Di\AbstractModule;
use Symfony\Component\Cache\Adapter\PdoTagAwareAdapter;
use Symfony\Component\Cache\Adapter\TagAwareAdapterInterface;

use function getenv;
use function parse_url;
use function putenv;
use function restore_error_handler;
use function set_error_handler;
use function sleep;
use function sprintf;

use const E_USER_WARNING;

/**
 * The shared cache store on a real MySQL: what the resource cache saves, serves, drops by tag and prunes.
 *
 * The DSN comes from DATABASE_URL, the connection the SQL suites already need, and the
 * test owns two tables of its own so it never touches the shop schema.
 */
final class PdoStorageTest extends TestCase
{
    private const ITEMS_TABLE = 'bemart_test_cache_items';
    private const TAGS_TABLE = 'bemart_test_cache_tags';

    private static \Ray\Di\InjectorInterface|null $injector = null;
    private static \Ray\Di\InjectorInterface|null $unreachable = null;

    private PDO $pdo;

    /** @var array<string, string|false> */
    private array $cachePdoEnv = [];

    protected function setUp(): void
    {
        foreach (['CACHE_PDO_DSN', 'CACHE_PDO_USER', 'CACHE_PDO_PASS'] as $name) {
            $this->cachePdoEnv[$name] = getenv($name);
        }

        $url = (string) getenv('DATABASE_URL');
        $parts = parse_url($url);
        if ($parts === false || ! isset($parts['host'], $parts['user'], $parts['path'])) {
            self::markTestSkipped('DATABASE_URL is not set: the shared cache store needs a real MySQL.');
        }

        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $parts['host'], $parts['port'] ?? 3306, ltrim($parts['path'], '/'));
        putenv('CACHE_PDO_DSN=' . $dsn);
        putenv('CACHE_PDO_USER=' . $parts['user']);
        putenv('CACHE_PDO_PASS=' . ($parts['pass'] ?? ''));

        try {
            $this->pdo = new PDO($dsn, $parts['user'], $parts['pass'] ?? '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        } catch (PDOException $e) {
            self::markTestSkipped('The server DATABASE_URL points at is unreachable: ' . $e->getMessage());
        }

        $this->dropTables();
    }

    protected function tearDown(): void
    {
        foreach ($this->cachePdoEnv as $name => $value) {
            putenv($value === false ? $name : $name . '=' . $value);
        }

        if (isset($this->pdo)) {
            $this->dropTables();
        }
    }

    public function testAResourceIsSavedServedAndDroppedByTagInMySql(): void
    {
        [$resource, $logger] = $this->wire();
        $uri = 'app://self/product/rows?limit=3';

        $resource->get($uri);
        self::assertContains('save_value', self::types($logger->flush()), 'the cold read stored nothing');
        self::assertGreaterThan(0, $this->rows(self::ITEMS_TABLE), 'nothing reached the items table');

        $resource->get($uri);
        self::assertContains('cache_hit', self::types($logger->flush()), 'the second read did not come from MySQL');

        $this->injector()->getInstance(QueryRepositoryInterface::class)->purge(new Uri('app://self/product/rows'));
        self::assertGreaterThan(0, $this->rows(self::TAGS_TABLE), 'the tag version never reached the tags table');
        $logger->flush();

        $resource->get($uri);
        self::assertContains('cache_miss', self::types($logger->flush()), 'a purged tag still served from MySQL');
    }

    public function testPruneRemovesOnlyTheExpiredRows(): void
    {
        $pool = $this->injector()->getInstance(TagAwareAdapterInterface::class, ResourceObjectPool::class);
        self::assertInstanceOf(PdoTagAwareAdapter::class, $pool);

        $short = $pool->getItem('short')->set('x')->expiresAfter(1);
        $long = $pool->getItem('long')->set('y')->expiresAfter(3600);
        $pool->save($short);
        $pool->save($long);
        self::assertSame(2, $this->rows(self::ITEMS_TABLE));

        sleep(2);

        self::assertTrue($pool->prune());
        self::assertSame(1, $this->rows(self::ITEMS_TABLE));
        self::assertTrue($pool->hasItem('long'));
        self::assertFalse($pool->hasItem('short'));
    }

    public function testAnUnreachableStoreDegradesToUncachedReadsAndIsLogged(): void
    {
        putenv('CACHE_PDO_DSN=mysql:host=127.0.0.1;port=1;dbname=nowhere');
        [$resource, $logger] = $this->wire(self::$unreachable ??= $this->build());

        $warnings = [];
        set_error_handler(static function (int $no, string $message) use (&$warnings): bool {
            $warnings[] = $message;

            return true;
        }, E_USER_WARNING);
        try {
            $response = $resource->get('app://self/product/rows?limit=3');
        } finally {
            restore_error_handler();
        }

        self::assertSame(200, $response->code);
        self::assertContains('cache_error', self::types($logger->flush()), 'a store that is down looks like a cold cache');
        self::assertNotEmpty($warnings);
        self::assertStringContainsString('Connection refused', $warnings[0]);
    }

    private function injector(): \Ray\Di\InjectorInterface
    {
        return self::$injector ??= $this->build();
    }

    private function build(): \Ray\Di\InjectorInterface
    {
        return Injector::getOverrideInstance('cli-fake-hal-app', new class extends AbstractModule {
            protected function configure(): void
            {
                $this->install(new StoragePdoModule(
                    'CACHE_PDO_DSN',
                    'CACHE_PDO_USER',
                    'CACHE_PDO_PASS',
                    ['db_table' => 'bemart_test_cache_items', 'db_tags_table' => 'bemart_test_cache_tags'],
                ));
                $this->install(new ProdQueryRepositoryLogModule('php://memory'));
            }
        });
    }

    /** @return array{ResourceInterface, SemanticLoggerInterface} */
    private function wire(\Ray\Di\InjectorInterface|null $injector = null): array
    {
        $injector ??= $this->injector();

        return [$injector->getInstance(ResourceInterface::class), $injector->getInstance(SemanticLoggerInterface::class, CacheLog::class)];
    }

    private function rows(string $table): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM ' . $table)->fetchColumn();
    }

    private function dropTables(): void
    {
        $this->pdo->exec('DROP TABLE IF EXISTS ' . self::ITEMS_TABLE);
        $this->pdo->exec('DROP TABLE IF EXISTS ' . self::TAGS_TABLE);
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
