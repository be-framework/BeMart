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
use MyVendor\BeMart\Injector;
use MyVendor\BeMart\Tests\Support\CacheLogReader;
use PHPUnit\Framework\TestCase;
use Ray\Di\AbstractModule;
use Symfony\Component\Cache\Adapter\AdapterInterface;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

/**
 * A product entry is stored under its embedded stock's tag, so purging the stock drops the product
 *
 * The product page reads `stock` through `#[Embed]`; a parent hit never re-reads the child, so the
 * tag is the only way a stock change can reach the stored parent.
 */
final class ProductEmbedDependencyTest extends TestCase
{
    private const PRODUCT = 'app://self/product?productCode=sample-001';
    private const STOCK = 'app://self/product/stock?productCode=sample-001';
    private const STOCK_TAG = '_product_stock_productCode=sample-001';

    private ResourceInterface $resource;
    private QueryRepositoryInterface $repository;
    private SemanticLoggerInterface $logger;
    private CacheLogReader $reader;

    protected function setUp(): void
    {
        $injector = Injector::getOverrideInstance('cli-fake-hal-app', new class extends AbstractModule {
            protected function configure(): void
            {
                $this->bind(AdapterInterface::class)->annotatedWith(ResourceObjectPool::class)->toInstance(new ArrayAdapter());
                $this->install(new ProdQueryRepositoryLogModule('php://memory'));
            }
        });
        $this->resource = $injector->getInstance(ResourceInterface::class);
        $this->repository = $injector->getInstance(QueryRepositoryInterface::class);
        $this->logger = $injector->getInstance(SemanticLoggerInterface::class, CacheLog::class);
        $this->reader = new CacheLogReader();
    }

    public function testTheParentIsStoredUnderTheEmbeddedChildsTag(): void
    {
        $this->resource->get(self::PRODUCT);
        $log = $this->logger->flush();

        $dependsOn = $this->reader->contextOf($log, 'depends_on', self::PRODUCT);
        self::assertNotNull($dependsOn, 'the embed was not recorded as a dependency');
        self::assertSame(self::STOCK, $dependsOn['child']);
        self::assertContains(self::STOCK_TAG, $dependsOn['childTags']);

        $saved = $this->reader->contextOf($log, 'save_value', self::PRODUCT);
        self::assertNotNull($saved, 'the product was not stored');
        self::assertContains(self::STOCK_TAG, $saved['tags'], 'the product does not carry the stock tag');
        self::assertContains('_product_productCode=sample-001', $saved['tags']);
    }

    public function testPurgingTheEmbeddedStockDropsTheParent(): void
    {
        $this->resource->get(self::PRODUCT);
        $this->resource->get(self::PRODUCT);
        self::assertContains('cache_hit', $this->reader->types($this->logger->flush()), 'the second read is not a hit');

        $this->repository->purge(new Uri(self::STOCK));
        $purge = $this->logger->flush();
        self::assertContains(self::STOCK_TAG, $this->invalidatedTags($purge));

        $this->resource->get(self::PRODUCT);
        $read = $this->reader->nodes($this->logger->flush());
        $get = $read[0];
        self::assertSame(self::PRODUCT, $get['context']['uri']);
        self::assertSame('cache_miss', $get['close']['type'], 'the parent survived the purge of its embedded child');
    }

    public function testPurgingAnotherProductsStockLeavesTheParentCached(): void
    {
        $this->resource->get(self::PRODUCT);
        $this->logger->flush();

        $this->repository->purge(new Uri('app://self/product/stock?productCode=sample-002'));
        $this->logger->flush();

        $this->resource->get(self::PRODUCT);
        self::assertContains('cache_hit', $this->reader->types($this->logger->flush()));
    }

    public function testAParentHitDoesNotReadTheChildAgain(): void
    {
        $this->resource->get(self::PRODUCT);
        $this->logger->flush();

        $this->resource->get(self::PRODUCT);

        self::assertSame(['get', 'cache_hit'], $this->reader->types($this->logger->flush()));
    }

    /** @return list<string> */
    private function invalidatedTags(\Koriym\SemanticLogger\LogJson $log): array
    {
        foreach ($this->reader->nodes($log) as $node) {
            if ($node['type'] === 'invalidate') {
                return (array) $node['context']['tags'];
            }
        }

        return [];
    }
}
