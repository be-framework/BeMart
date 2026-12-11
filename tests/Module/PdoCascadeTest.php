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
 * `#[DependsOn]` (product -> `product-master`, rows -> each product and so `product-master`) writes its
 * tags into `cache_tags`, and an admin write drops the rows through them. Stock is read live, so it owns no row.
 */
final class PdoCascadeTest extends TestCase
{
    private const ITEMS = 'bemart_cascade_cache_items';
    private const TAGS = 'bemart_cascade_cache_tags';
    private const LIST = 'app://self/product/rows?limit=2';
    private const LIST_TAG = '_product_rows_limit=2';
    private const MASTER_TAG = '_product-master_';

    private static InjectorInterface|null $injector = null;

    private PDO $pdo;
    private ResourceInterface $resource;
    private QueryRepositoryInterface $repository;
    private SemanticLoggerInterface $logger;
    private CacheLogReader $reader;
    private string $code;

    /** @var array<string, string|false> */
    private array $cachePdoEnv = [];

    protected function setUp(): void
    {
        foreach (['CACHE_PDO_DSN', 'CACHE_PDO_USER', 'CACHE_PDO_PASS'] as $name) {
            $this->cachePdoEnv[$name] = getenv($name);
        }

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

        $this->code = (string) $this->resource->get(self::LIST)->body[0]['productCode'];
        $this->resource->get('app://self/product', ['productCode' => $this->code]);
        $this->logger->flush();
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

    public function testEachDeclarationWritesItsTagRows(): void
    {
        self::assertSame(2, $this->items(), 'the list and the product are the only entries');
        self::assertSame(1, $this->liveItemsTagged(self::LIST_TAG), 'the list');
        self::assertSame(2, $this->liveItemsTagged(self::MASTER_TAG), 'the list and the product depend on the master data');
        self::assertSame(2, $this->liveItemsTagged('_product_productCode=' . $this->code), 'the product and the list that shows it');
    }

    public function testStockIsReadLiveAndLeavesNoRow(): void
    {
        $stock = $this->resource->get('app://self/product/stock', ['productCode' => $this->code])->body;
        $this->resource->get('app://self/product/stock', ['productCode' => $this->code]);

        self::assertSame($this->code, $stock['productCode']);
        self::assertSame(2, $this->items());
        self::assertSame(0, $this->tagRowsLike('%stock%'), 'a tag row names the stock');
    }

    public function testPurgingTheMasterDataDeletesTheProductAndTheList(): void
    {
        $this->repository->purge(new Uri('app://self/product-master'));

        self::assertSame(0, $this->liveItemsTagged(self::MASTER_TAG));
        self::assertSame(0, $this->items());
    }

    public function testPurgingTheProductDeletesTheListThatShowsIt(): void
    {
        $this->repository->purge(new Uri('app://self/product?productCode=' . $this->code));

        self::assertSame(0, $this->liveItemsTagged(self::LIST_TAG), 'the list kept a row that was purged');
        self::assertSame(0, $this->liveItemsTagged('_product_productCode=' . $this->code));
        self::assertSame(0, $this->items());
    }

    public function testAnAdminWriteDeletesTheListAndStoresTheProductAgain(): void
    {
        $this->resource->post('page://self/admin/product-update', ['productCode' => $this->code, 'productName' => '更新後']);

        $write = $this->logger->flush();
        self::assertContains('invalidate', $this->reader->types($write), 'the write purged nothing');
        self::assertNotNull($this->reader->contextOf($write, 'save_value', 'app://self/product?productCode=' . $this->code), 'the write did not store the product again');
        self::assertSame(0, $this->liveItemsTagged(self::LIST_TAG), 'the list survived the write');
        self::assertSame(1, $this->items(), 'an entry other than the product survived the write');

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

    private function tagRowsLike(string $pattern): int
    {
        $statement = $this->pdo->prepare(sprintf('SELECT COUNT(*) FROM %s WHERE item_tag LIKE ?', self::TAGS));
        $statement->execute([$pattern]);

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
