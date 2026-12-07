<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Tests\Resource;

use BEAR\QueryRepository\ProdQueryRepositoryLogModule;
use BEAR\QueryRepository\QueryRepositoryInterface;
use BEAR\RepositoryModule\Annotation\CacheLog;
use BEAR\RepositoryModule\Annotation\ResourceObjectPool;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\Uri;
use Koriym\SemanticLogger\SemanticLoggerInterface;
use MyVendor\BeMart\Be\Reason\Query\ProductQueryInterface;
use MyVendor\BeMart\DataLoader\StockLoader;
use MyVendor\BeMart\Injector;
use MyVendor\BeMart\Tests\Support\CacheLogReader;
use PHPUnit\Framework\TestCase;
use Ray\Di\AbstractModule;
use Symfony\Component\Cache\Adapter\AdapterInterface;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

use function array_column;

/**
 * The stored rows carry a tag per row and no stock; every read gets the stock of all rows in one query
 */
final class ProductRowsTest extends TestCase
{
    private const ROWS = 'app://self/product/rows';
    private const ROWS_WITH_STOCK = 'app://self/product/rows#link=crawl:stock';

    private ResourceInterface $resource;
    private QueryRepositoryInterface $repository;
    private SemanticLoggerInterface $logger;
    private CacheLogReader $log;

    /** @var list<list<string>> the product codes of each stocks() call */
    private array $stockQueries = [];

    protected function setUp(): void
    {
        $stockQuery = $this->createStub(ProductQueryInterface::class);
        $products = Injector::getInstance('cli-fake-hal-app')->getInstance(ProductQueryInterface::class);
        $stockQuery->method('stocks')->willReturnCallback(function (array $productCodes) use ($products): array {
            $this->stockQueries[] = $productCodes;

            return $products->stocks($productCodes);
        });

        $override = new class (new StockLoader($stockQuery)) extends AbstractModule {
            public function __construct(private readonly StockLoader $stockLoader)
            {
                parent::__construct();
            }

            protected function configure(): void
            {
                $this->bind(AdapterInterface::class)->annotatedWith(ResourceObjectPool::class)->toInstance(new ArrayAdapter());
                $this->bind(StockLoader::class)->toInstance($this->stockLoader);
                $this->install(new ProdQueryRepositoryLogModule('php://memory'));
            }
        };
        $injector = Injector::getOverrideInstance('cli-fake-hal-app', $override);
        $this->resource = $injector->getInstance(ResourceInterface::class);
        $this->repository = $injector->getInstance(QueryRepositoryInterface::class);
        $this->logger = $injector->getInstance(SemanticLoggerInterface::class, CacheLog::class);
        $this->log = new CacheLogReader();
    }

    public function testEveryRowIsATagOfTheStoredList(): void
    {
        $rows = (array) $this->resource->get(self::ROWS)->body;

        $saved = $this->log->contextOf($this->logger->flush(), 'save_value', self::ROWS);
        self::assertNotNull($saved, 'the rows were not stored');
        self::assertNotEmpty($rows);
        foreach (array_column($rows, 'productCode') as $code) {
            self::assertContains('_product_productCode=' . $code, (array) $saved['tags'], $code . ' is not a tag of the rows');
        }
    }

    public function testPurgingAProductTheRowsDoNotShowLeavesThemStored(): void
    {
        $this->resource->get(self::ROWS);
        $this->logger->flush();

        $this->repository->purge(new Uri('app://self/product?productCode=not-in-the-rows'));
        $this->logger->flush();

        $this->resource->get(self::ROWS);
        self::assertContains('cache_hit', $this->log->types($this->logger->flush()));
    }

    public function testTheCrawlGivesEachRowItsOwnStock(): void
    {
        $rows = (array) $this->resource->get(self::ROWS_WITH_STOCK)->body;

        self::assertNotEmpty($rows);
        foreach ($rows as $row) {
            self::assertCount(1, $row['productStock'], $row['productCode'] . ' has no stock of its own');
            self::assertSame($row['productCode'], $row['productStock'][0]['productCode']);
        }
    }

    public function testACachedReadStillGetsStockAndTheStoreKeepsNone(): void
    {
        $this->resource->get(self::ROWS_WITH_STOCK);
        $this->logger->flush();

        $hit = (array) $this->resource->get(self::ROWS_WITH_STOCK)->body;
        self::assertContains('cache_hit', $this->log->types($this->logger->flush()), 'the second read is not a hit');
        self::assertArrayHasKey('productStock', $hit[0], 'a cached read lost its stock');

        $stored = (array) $this->resource->get(self::ROWS)->body;
        self::assertContains('cache_hit', $this->log->types($this->logger->flush()));
        self::assertArrayNotHasKey('productStock', $stored[0], 'the stored rows hold stock');
    }

    public function testOneReadAsksForTheStockOfEveryRowAtOnce(): void
    {
        $codes = array_column((array) $this->resource->get(self::ROWS)->body, 'productCode');
        $this->stockQueries = [];

        $this->resource->get(self::ROWS_WITH_STOCK);
        self::assertSame([$codes], $this->stockQueries);

        $this->resource->get(self::ROWS_WITH_STOCK);
        self::assertCount(2, $this->stockQueries, 'a cached read did not read stock again');
    }

    public function testOneProductListPageReadsStockInOneQuery(): void
    {
        $this->resource->get('page://self/products');

        self::assertCount(1, $this->stockQueries);
    }
}
