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
use Koriym\SemanticLogger\SemanticLoggerInterface;
use MyVendor\BeMart\Be\Reason\Fake\Service\FakeAdminSession;
use MyVendor\BeMart\Be\Reason\Service\AdminSession;
use MyVendor\BeMart\Be\Reason\Service\ProductCacheInvalidatorInterface;
use MyVendor\BeMart\Injector;
use MyVendor\BeMart\Tests\Support\CacheLogReader;
use PDO;
use PDOException;
use PHPUnit\Framework\TestCase;
use Ray\Di\AbstractModule;
use Ray\Di\InjectorInterface;
use Symfony\Component\Cache\Adapter\PdoTagAwareAdapter;
use Symfony\Component\Cache\Adapter\TagAwareAdapterInterface;

use function getenv;
use function ltrim;
use function parse_url;
use function putenv;
use function sprintf;

/**
 * The declared dependencies end to end on a real MySQL, read back as rows of the two cache tables
 *
 * `#[Embed]` (product -> stock), `#[DependsOn]` (list -> each product) and `#[Link(rel: 'collection')]`
 * (admin write -> list) each write tags into `cache_tags`; the admin write runs with the corpus
 * invalidation replaced by a no-op, so only the declaration can drop the list.
 */
final class PdoCascadeTest extends TestCase
{
    private const ITEMS = 'bemart_cascade_cache_items';
    private const TAGS = 'bemart_cascade_cache_tags';
    private const LIST = 'app://self/products?limit=2';
    private const LIST_TAG = '_products_limit=2';

    private static InjectorInterface|null $injector = null;

    private PDO $pdo;
    private ResourceInterface $resource;
    private QueryRepositoryInterface $repository;
    private SemanticLoggerInterface $logger;
    private CacheLogReader $reader;
    private string $code;

    protected function setUp(): void
    {
        $parts = parse_url((string) getenv('DATABASE_URL'));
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
        $injector = self::$injector ??= $this->build();
        $this->resource = $injector->getInstance(ResourceInterface::class);
        $this->repository = $injector->getInstance(QueryRepositoryInterface::class);
        $this->logger = $injector->getInstance(SemanticLoggerInterface::class, CacheLog::class);
        $this->reader = new CacheLogReader();

        $this->code = (string) $this->resource->get(self::LIST)->body['products'][0]['productCode'];
        $this->resource->get('app://self/product', ['productCode' => $this->code]);
        $this->logger->flush();
    }

    protected function tearDown(): void
    {
        putenv('CACHE_PDO_DSN');
        putenv('CACHE_PDO_USER');
        putenv('CACHE_PDO_PASS');
        if (isset($this->pdo)) {
            $this->dropTables();
        }
    }

    public function testEachDeclarationWritesItsTagRows(): void
    {
        self::assertSame(3, $this->items(), 'list, product and stock are three entries');
        self::assertSame(1, $this->liveItemsTagged(self::LIST_TAG), 'the list');
        self::assertSame(2, $this->liveItemsTagged('_product_stock_productCode=' . $this->code), 'the stock and the product that embeds it');
        self::assertSame(3, $this->liveItemsTagged('_product_productCode=' . $this->code), 'the product, the stock that depends on it and the list that shows it');
    }

    public function testPurgingTheStockDeletesTheProductAndTheStockButNotTheList(): void
    {
        $this->repository->purge(new Uri('app://self/product/stock?productCode=' . $this->code));

        self::assertSame(0, $this->liveItemsTagged('_product_stock_productCode=' . $this->code));
        self::assertSame(1, $this->items(), 'only the list is left');
        self::assertSame(1, $this->liveItemsTagged(self::LIST_TAG));
    }

    public function testPurgingTheProductDeletesTheStockAndTheListThatShowIt(): void
    {
        $this->repository->purge(new Uri('app://self/product?productCode=' . $this->code));

        self::assertSame(0, $this->liveItemsTagged(self::LIST_TAG), 'the list kept a row that was purged');
        self::assertSame(0, $this->liveItemsTagged('_product_productCode=' . $this->code));
        self::assertSame(0, $this->liveItemsTagged('_product_stock_productCode=' . $this->code), 'the stock depends on the product');
        self::assertSame(0, $this->items());
    }

    public function testAnAdminWriteDeletesTheListAndLeavesTheProduct(): void
    {
        $this->resource->put('page://self/admin/product', ['productCode' => 'admin-active-001', 'productName' => '更新後']);

        self::assertContains('invalidate', $this->reader->types($this->logger->flush()), 'the write purged nothing');
        self::assertSame(0, $this->liveItemsTagged(self::LIST_TAG), 'the list survived the write');
        self::assertSame(2, $this->items(), 'the product and its stock are not part of the collection');

        $this->resource->get(self::LIST);
        self::assertContains('cache_miss', $this->reader->types($this->logger->flush()));
        self::assertSame(1, $this->liveItemsTagged(self::LIST_TAG), 'the list was not stored again');
    }

    public function testPurgedEntriesLeaveTagRowsThatPruneRemoves(): void
    {
        $this->repository->purge(new Uri('app://self/product?productCode=' . $this->code));
        self::assertGreaterThan(0, $this->orphanTagRows(), 'the tags table kept no row of the deleted entries');

        $pool = self::$injector?->getInstance(TagAwareAdapterInterface::class, ResourceObjectPool::class);
        self::assertInstanceOf(PdoTagAwareAdapter::class, $pool);
        $pool->prune();

        self::assertSame(0, $this->orphanTagRows());
        self::assertSame(0, $this->items());
    }

    private function build(): InjectorInterface
    {
        return Injector::getOverrideInstance('cli-fake-hal-app', new class extends AbstractModule {
            protected function configure(): void
            {
                $this->install(new StoragePdoModule(
                    'CACHE_PDO_DSN',
                    'CACHE_PDO_USER',
                    'CACHE_PDO_PASS',
                    ['db_table' => 'bemart_cascade_cache_items', 'db_tags_table' => 'bemart_cascade_cache_tags'],
                ));
                $this->bind(ProductCacheInvalidatorInterface::class)->toInstance(new class implements ProductCacheInvalidatorInterface {
                    public function invalidateCorpus(): void
                    {
                    }
                });
                $this->bind(AdminSession::class)->toInstance(new FakeAdminSession('ad000000000000000000000000000001'));
                $this->install(new ProdQueryRepositoryLogModule('php://memory'));
            }
        });
    }

    private function items(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM ' . self::ITEMS)->fetchColumn();
    }

    private function liveItemsTagged(string $tag): int
    {
        $statement = $this->pdo->prepare(sprintf(
            'SELECT COUNT(*) FROM %s i JOIN %s t ON t.item_id = i.item_id WHERE t.item_tag = ?',
            self::ITEMS,
            self::TAGS,
        ));
        $statement->execute([$tag]);

        return (int) $statement->fetchColumn();
    }

    private function orphanTagRows(): int
    {
        return (int) $this->pdo->query(sprintf(
            'SELECT COUNT(*) FROM %s WHERE item_id NOT IN (SELECT item_id FROM %s)',
            self::TAGS,
            self::ITEMS,
        ))->fetchColumn();
    }

    private function dropTables(): void
    {
        $this->pdo->exec('DROP TABLE IF EXISTS ' . self::ITEMS);
        $this->pdo->exec('DROP TABLE IF EXISTS ' . self::TAGS);
    }
}
