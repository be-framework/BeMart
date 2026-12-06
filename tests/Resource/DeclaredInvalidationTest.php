<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Tests\Resource;

use BEAR\QueryRepository\ProdQueryRepositoryLogModule;
use BEAR\RepositoryModule\Annotation\CacheLog;
use BEAR\RepositoryModule\Annotation\ResourceObjectPool;
use BEAR\Resource\ResourceInterface;
use Koriym\SemanticLogger\SemanticLoggerInterface;
use MyVendor\BeMart\Be\Reason\Fake\Service\FakeAdminSession;
use MyVendor\BeMart\Be\Reason\Service\AdminSession;
use MyVendor\BeMart\Be\Reason\Service\ProductCacheInvalidatorInterface;
use MyVendor\BeMart\Injector;
use MyVendor\BeMart\Tests\Support\CacheLogReader;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Ray\Di\AbstractModule;
use Symfony\Component\Cache\Adapter\AdapterInterface;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

use function count;
use function in_array;

/**
 * An admin write drops the stored reads it declares, with the corpus invalidation replaced by a no-op
 *
 * Each case warms the reads, runs one write, then reads them again: `cache_hit` means the entry
 * survived, `cache_miss` means a declaration dropped it.
 */
final class DeclaredInvalidationTest extends TestCase
{
    private const INDEX = 'page://self/index';
    private const TRADE_LAW = 'page://self/help/trade-law';
    private const LIST = 'app://self/products';
    private const CATALOG = 'app://self/agent/catalog';

    private ResourceInterface $resource;
    private SemanticLoggerInterface $logger;
    private CacheLogReader $reader;

    protected function setUp(): void
    {
        $injector = Injector::getOverrideInstance('cli-fake-hal-app', new class extends AbstractModule {
            protected function configure(): void
            {
                $this->bind(AdapterInterface::class)->annotatedWith(ResourceObjectPool::class)->toInstance(new ArrayAdapter());
                $this->bind(ProductCacheInvalidatorInterface::class)->toInstance(new class implements ProductCacheInvalidatorInterface {
                    public function invalidateCorpus(): void
                    {
                    }
                });
                $this->bind(AdminSession::class)->toInstance(new FakeAdminSession('ad000000000000000000000000000001'));
                $this->install(new ProdQueryRepositoryLogModule('php://memory'));
            }
        });
        $this->resource = $injector->getInstance(ResourceInterface::class);
        $this->logger = $injector->getInstance(SemanticLoggerInterface::class, CacheLog::class);
        $this->reader = new CacheLogReader();
    }

    /** @return array<string, array{string, array<string, mixed>}> */
    public static function siteWideWrites(): array
    {
        return [
            'clear cache' => ['page://self/admin/content/cache', []],
            'custom css' => ['page://self/admin/content/css', ['css' => 'body { color: red; }']],
        ];
    }

    /** @param array<string, mixed> $query */
    #[DataProvider('siteWideWrites')]
    public function testASiteWideWriteDropsEveryStoredRead(string $uri, array $query): void
    {
        $reads = [self::INDEX, self::TRADE_LAW, self::LIST, self::CATALOG];
        $this->warm($reads);

        $this->resource->put($uri, $query);

        foreach ($reads as $read) {
            self::assertFalse($this->isServedFromStore($read), "{$read} survived {$uri}");
        }
    }

    public function testTheTradeLawWriteDropsOnlyThePageThatShowsIt(): void
    {
        $this->warm([self::INDEX, self::TRADE_LAW]);

        $this->resource->post('page://self/admin/trade-law', ['tradeLawBody' => '特定商取引法に基づく表記']);

        self::assertFalse($this->isServedFromStore(self::TRADE_LAW));
        self::assertTrue($this->isServedFromStore(self::INDEX));
    }

    public function testAProductEditDropsTheProductItsStockAndEveryReadThatShowsIt(): void
    {
        $code = 'admin-active-001';
        $reads = ["app://self/product/stock?productCode={$code}", "app://self/product?productCode={$code}", self::LIST, "app://self/agent/product?productCode={$code}", self::CATALOG . '?nameKeyword=admin'];
        $this->warm($reads);

        $this->resource->put('page://self/admin/product', ['productCode' => $code, 'productName' => '更新後']);

        foreach ($reads as $read) {
            self::assertFalse($this->isServedFromStore($read), "{$read} survived the edit");
        }
    }

    public function testAProductDeleteDropsTheListToo(): void
    {
        $code = 'admin-active-001';
        $this->warm([self::LIST, "app://self/product?productCode={$code}"]);

        $this->resource->delete('page://self/admin/product', ['productCode' => $code]);

        self::assertFalse($this->isServedFromStore(self::LIST));
        self::assertFalse($this->isServedFromStore("app://self/product?productCode={$code}"));
    }

    public function testABulkStatusChangeDropsOneProductPerCodeAndNoOther(): void
    {
        $codes = $this->productCodes();
        $changed = [$codes[0], $codes[1]];
        $untouched = $codes[2];
        $this->warm([...$this->productUris($codes), self::LIST]);

        $this->resource->post('page://self/admin/product-bulk-status', ['productCodes' => $changed, 'productStatus' => 1]);

        foreach ($changed as $code) {
            self::assertFalse($this->isServedFromStore("app://self/product?productCode={$code}"), "{$code} was named by the write");
        }

        self::assertTrue($this->isServedFromStore("app://self/product?productCode={$untouched}"), "{$untouched} was not named by the write");
        self::assertFalse($this->isServedFromStore(self::LIST));
    }

    /** @return list<string> */
    private function productCodes(): array
    {
        $codes = [];
        foreach ($this->resource->get(self::LIST)->body['products'] as $row) {
            $codes[] = (string) $row['productCode'];
        }

        self::assertGreaterThanOrEqual(3, count($codes));

        return $codes;
    }

    /**
     * @param list<string> $codes
     *
     * @return list<string>
     */
    private function productUris(array $codes): array
    {
        $uris = [];
        foreach ($codes as $code) {
            $uris[] = "app://self/product?productCode={$code}";
        }

        return $uris;
    }

    /** @param list<string> $uris */
    private function warm(array $uris): void
    {
        foreach ($uris as $uri) {
            $this->resource->get($uri);
        }

        $this->logger->flush();
    }

    /** A read that was stored again was a miss; a nested read being served says nothing about this one */
    private function isServedFromStore(string $uri): bool
    {
        $this->logger->flush();
        $this->resource->get($uri);
        foreach ($this->reader->nodes($this->logger->flush()) as $node) {
            if (in_array($node['type'], ['save_value', 'save_donut_view'], true) && ($node['context']['uri'] ?? $node['context']['parent'] ?? null) === $uri) {
                return false;
            }
        }

        return true;
    }
}
