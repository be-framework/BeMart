<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Tests\Resource;

use BEAR\QueryRepository\ProdQueryRepositoryLogModule;
use BEAR\QueryRepository\QueryRepositoryInterface;
use BEAR\QueryRepository\ResourceStorageInterface;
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

use function array_column;

/**
 * The top page is a stored response: saved once, served from the store, revalidated by ETag, dropped by its tag
 *
 * `Page\Index` is the page that declares `#[CacheableResponse]` and no `#[Embed]`; the pages that
 * embed (`Page\Products`) are not stored as a whole, their embedded corpus is.
 */
final class IndexCacheableResponseTest extends TestCase
{
    private const INDEX = 'page://self/index';

    private ResourceInterface $resource;
    private QueryRepositoryInterface $repository;
    private ResourceStorageInterface $storage;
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
        $this->storage = $injector->getInstance(ResourceStorageInterface::class);
        $this->logger = $injector->getInstance(SemanticLoggerInterface::class, CacheLog::class);
        $this->reader = new CacheLogReader();
    }

    public function testTheFirstReadIsStoredUnderItsTagsAndTheSecondIsServedFromTheStore(): void
    {
        $this->resource->get(self::INDEX);
        $cold = $this->logger->flush();

        self::assertContains('cache_miss', $this->reader->types($cold));
        $saved = $this->reader->contextOf($cold, 'save_donut_view', self::INDEX);
        self::assertNotNull($saved, 'the rendered page was not stored');
        self::assertTrue($saved['saved']);
        self::assertContains('_index_', $saved['tags']);

        $this->resource->get(self::INDEX);

        self::assertSame(['get', 'cache_hit'], $this->reader->types($this->logger->flush()));
    }

    public function testTheStoredPageIsRevalidatedByItsETag(): void
    {
        $etag = $this->resource->get(self::INDEX)->headers['ETag'] ?? '';
        self::assertNotSame('', $etag, 'a stored response without a validator cannot be answered with a 304');

        self::assertNotNull($this->storage->validatedEntry($etag, new Uri(self::INDEX)));
        self::assertNull($this->storage->validatedEntry('"nobody-issued-this"', new Uri(self::INDEX)));
    }

    public function testPurgingTheTagDropsThePageAndItsValidator(): void
    {
        $etag = $this->resource->get(self::INDEX)->headers['ETag'] ?? '';
        $this->logger->flush();

        $this->repository->purge(new Uri(self::INDEX));
        self::assertContains('invalidate', $this->reader->types($this->logger->flush()));

        self::assertNull($this->storage->validatedEntry($etag, new Uri(self::INDEX)), 'a purged page is still answered with a 304');

        $this->resource->get(self::INDEX);
        self::assertContains('cache_miss', $this->reader->types($this->logger->flush()));
    }

    public function testThePageThatEmbedsTheCorpusIsServedItFromTheStore(): void
    {
        $this->resource->get('page://self/products');
        $this->logger->flush();

        $this->resource->get('page://self/products');
        $nodes = $this->reader->nodes($this->logger->flush());

        self::assertSame(['get', 'cache_hit'], array_column($nodes, 'type'));
        self::assertSame('app://self/product/rows', $nodes[0]['context']['uri']);
    }
}
