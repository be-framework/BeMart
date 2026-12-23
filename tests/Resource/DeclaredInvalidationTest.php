<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Tests\Resource;

use BEAR\QueryRepository\ProdQueryRepositoryLogModule;
use BEAR\RepositoryModule\Annotation\CacheLog;
use BEAR\RepositoryModule\Annotation\ResourceObjectPool;
use BEAR\QueryRepository\QueryRepositoryInterface;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\Uri;
use Koriym\SemanticLogger\LogJson;
use Koriym\SemanticLogger\SemanticLoggerInterface;
use MyVendor\BeMart\Be\Reason\Fake\Service\FakeAdminSession;
use MyVendor\BeMart\Be\Reason\Service\AdminSession;
use MyVendor\BeMart\Injector;
use MyVendor\BeMart\Tests\Support\CacheLogReader;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Ray\Di\AbstractModule;
use Symfony\Component\Cache\Adapter\AdapterInterface;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

use function array_diff;
use function array_filter;
use function array_key_last;
use function array_values;
use function count;
use function json_encode;
use function in_array;

/**
 * An admin write drops the stored reads it declares
 *
 * Each case warms the reads, runs one write, then reads them again: `cache_hit` means the entry
 * survived, `cache_miss` means a declaration dropped it. A product read holds its own master row and
 * the names of its categories, tags and classes, the rows hold those of every visible product, and
 * neither holds stock. The stored product and list pages show stock and depend on those reads. A product write drops that product's read and every variant of the rows. A write
 * to the category, tag or class names drops every product read and the rows through
 * `app://self/product-master`, whether or not the read shows the name. Creating, renaming or deleting a
 * class category changes none of them and leaves the reads alone; so does any other write that changes none.
 */
final class DeclaredInvalidationTest extends TestCase
{
    private const INDEX = 'page://self/index';
    private const TRADE_LAW = 'page://self/help/trade-law';
    private const PRODUCT_PAGE = 'page://self/product?productCode=admin-active-001';
    private const OTHER_PRODUCT_PAGE = 'page://self/product?productCode=sample-001';
    private const PRODUCTS_PAGE = 'page://self/products';
    private const ROWS = 'app://self/product/rows';
    private const PRODUCT = 'app://self/product?productCode=admin-active-001';
    private const OTHER_PRODUCT = 'app://self/product?productCode=sample-001';
    /** The longest a stored product read may outlive a purge it missed */
    private const STALE_LIMIT_SECONDS = 3600;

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
                $this->bind(AdminSession::class)->toInstance(new FakeAdminSession('ad000000000000000000000000000001'));
                $this->install(new ProdQueryRepositoryLogModule('php://memory'));
            }
        });
        $this->resource = $injector->getInstance(ResourceInterface::class);
        $this->repository = $injector->getInstance(QueryRepositoryInterface::class);
        $this->logger = $injector->getInstance(SemanticLoggerInterface::class, CacheLog::class);
        $this->reader = new CacheLogReader();
    }

    public function testClearingTheCacheDropsEveryStoredRead(): void
    {
        $reads = [self::INDEX, self::TRADE_LAW, self::ROWS, self::PRODUCT, self::OTHER_PRODUCT];
        $this->warm($reads);

        $this->resource->post('page://self/admin/content/cache');

        foreach ($reads as $read) {
            self::assertFalse($this->isServedFromStore($read), "{$read} survived the cache clear");
        }
    }

    public function testASiteDesignWriteLeavesTheStoredReadsAlone(): void
    {
        $reads = [self::INDEX, self::TRADE_LAW, self::ROWS];
        $this->warm($reads);

        $this->resource->post('page://self/admin/content/css', ['css' => 'body { color: red; }']);

        foreach ($reads as $read) {
            self::assertTrue($this->isServedFromStore($read), "{$read} does not show the design and was dropped");
        }
    }

    /** @return array<string, array{string, string, array<string, mixed>, list<string>}> */
    public static function writesAndTheReadsTheyDrop(): array
    {
        $names = [self::PRODUCT, self::OTHER_PRODUCT, self::ROWS];
        $csvHeader = "規格分類ID,規格名ID,規格分類名\r\n";

        return [
            'category create' => ['post', 'page://self/admin/category/category-list', ['categoryName' => '新カテゴリ', 'sortNo' => 9], []],
            'category rename' => ['post', 'page://self/admin/category/category', ['categoryId' => 'cat-food', 'categoryName' => '改名'], $names],
            'category delete' => ['post', 'page://self/admin/category/category-delete', ['categoryId' => 'cat-food'], $names],
            'category csv import' => ['post', 'page://self/admin/category/csv', ['csv' => "カテゴリID,カテゴリ名,親カテゴリID,カテゴリ削除フラグ\ncat-food,食品,,0\n"], $names],
            'tag create' => ['post', 'page://self/admin/tag/tag-list', ['tagName' => '新タグ'], []],
            'tag delete' => ['post', 'page://self/admin/tag/tag-delete', ['tagId' => 'tg-new'], $names],
            'tag rename in master data' => ['post', 'page://self/admin/master-data-edit', ['masterType' => 'tag', 'rows' => [['id' => 'tg-new', 'name' => '改名']]], $names],
            'tag reorder' => ['post', 'page://self/admin/sort-no-move', ['masterType' => 'tag', 'rowId' => 'tg-new', 'sortNo' => 9], $names],
            'class name create' => ['post', 'page://self/admin/class-name/class-name-list', ['classNameLabel' => '素材'], []],
            'class name rename in master data' => ['post', 'page://self/admin/master-data-edit', ['masterType' => 'className', 'rows' => [['id' => 'cn-color', 'name' => 'Colour']]], $names],
            'class name rename' => ['post', 'page://self/admin/class-name/class-name', ['classNameId' => 'cn-color', 'classNameLabel' => 'Colour'], $names],
            'class name delete' => ['post', 'page://self/admin/class-name/class-name-delete', ['classNameId' => 'cn-color'], $names],
            'class name csv import' => ['post', 'page://self/admin/product/csv-class-name', ['csv' => "規格名ID,規格名\r\ncn-x,新\r\n"], $names],
            'class category create' => ['post', 'page://self/admin/class-category/class-category-list', ['classNameId' => 'cn-color', 'classCategoryName' => '緑'], []],
            'class category rename' => ['post', 'page://self/admin/class-category/class-category', ['classCategoryId' => 'cc-red', 'classCategoryName' => 'Crimson'], []],
            'class category delete' => ['post', 'page://self/admin/class-category/class-category-delete', ['classCategoryId' => 'cc-red'], []],
            'class category csv import' => ['post', 'page://self/admin/product/csv-class-category', ['csv' => $csvHeader . "cc-x,cn-color,新\r\n"], $names],
            'product create' => ['post', 'page://self/admin/product', ['productCode' => 'admin-new-001', 'productName' => '新商品', 'price02' => 100, 'productStatus' => 1], [self::ROWS]],
            'product edit' => ['post', 'page://self/admin/product-update', ['productCode' => 'admin-active-001', 'productName' => '更新後'], [self::PRODUCT, self::ROWS]],
            'hidden product made visible' => ['post', 'page://self/admin/product-update', ['productCode' => 'admin-hidden-001', 'productStatus' => 1], [self::ROWS]],
            'product delete' => ['post', 'page://self/admin/product-delete', ['productCode' => 'admin-active-001'], [self::PRODUCT, self::ROWS]],
            'product class registration' => ['post', 'page://self/admin/product/product-class', ['productCode' => 'admin-active-001', 'price02' => 1200, 'stock' => 3], [self::PRODUCT, self::ROWS]],
            'bulk status change' => ['post', 'page://self/admin/product-bulk-status', ['productCodes' => ['admin-active-001'], 'productStatus' => 1], [self::PRODUCT, self::ROWS]],
            'product csv import' => ['post', 'page://self/admin/product-csv', ['csv' => "productCode,productName,price02\ncsv-new-001,CSV商品,100\n"], [self::ROWS]],
            'product copy' => ['post', 'page://self/admin/product-copy', ['productCode' => 'admin-active-001', 'newProductCode' => 'admin-active-001.copy'], [self::ROWS]],
            'site design' => ['post', 'page://self/admin/content/css', ['css' => 'body { color: red; }'], []],
        ];
    }

    /**
     * @param array<string, mixed> $query
     * @param list<string>         $dropped
     */
    #[DataProvider('writesAndTheReadsTheyDrop')]
    public function testAWriteDropsExactlyTheReadsWhoseBodyItChanges(string $method, string $uri, array $query, array $dropped): void
    {
        $reads = [self::PRODUCT, self::OTHER_PRODUCT, self::ROWS, self::INDEX];
        $this->warm($reads);

        $response = $this->resource->{$method}($uri, $query);
        self::assertLessThan(400, $response->code, (string) json_encode($response->body));
        $write = $this->logger->flush();

        foreach ($reads as $read) {
            $storedAgain = $this->isStoredBy($write, $read);
            self::assertSame(
                in_array($read, $dropped, true),
                $storedAgain || ! $this->isServedFromStore($read),
                in_array($read, $dropped, true) ? "{$read} shows what the write changed and survived it" : "{$read} does not show what the write changed and was dropped",
            );
            if ($storedAgain) {
                self::assertTrue($this->isServedFromStore($read), "{$read} was stored again by the write and missed");
                self::assertArrayNotHasKey('stock', $this->resource->get($read)->body);
            }
        }
    }

    /** @return array<string, array{string, array<string, mixed>, list<string>}> */
    public static function writesAndThePagesTheyDrop(): array
    {
        $all = [self::PRODUCT_PAGE, self::OTHER_PRODUCT_PAGE, self::PRODUCTS_PAGE];

        return [
            'stock edit' => ['page://self/admin/product/product-class', ['productCode' => 'admin-active-001', 'price02' => 1200, 'stock' => 0], [self::PRODUCT_PAGE, self::PRODUCTS_PAGE]],
            'product create' => ['page://self/admin/product', ['productCode' => 'admin-new-001', 'productName' => '新商品', 'price02' => 100, 'productStatus' => 1], [self::PRODUCTS_PAGE]],
            'product delete' => ['page://self/admin/product-delete', ['productCode' => 'admin-active-001'], [self::PRODUCT_PAGE, self::PRODUCTS_PAGE]],
            'category rename' => ['page://self/admin/category/category', ['categoryId' => 'cat-food', 'categoryName' => '改名'], $all],
        ];
    }

    /**
     * @param array<string, mixed> $query
     * @param list<string>         $dropped
     */
    #[DataProvider('writesAndThePagesTheyDrop')]
    public function testAWriteDropsTheStoredPagesThatShowWhatItChanged(string $uri, array $query, array $dropped): void
    {
        $pages = [self::PRODUCT_PAGE, self::OTHER_PRODUCT_PAGE, self::PRODUCTS_PAGE, self::INDEX];
        $this->warm($pages);

        self::assertLessThan(400, $this->resource->post($uri, $query)->code);
        $this->logger->flush();

        foreach ($dropped as $page) {
            self::assertFalse($this->isServedFromStore($page), "{$page} survived the write");
        }

        foreach (array_diff($pages, $dropped) as $page) {
            self::assertTrue($this->isServedFromStore($page), "{$page} was dropped");
        }
    }

    public function testPurgingTheProductDropsTheListsThatShowIt(): void
    {
        $this->warm([self::PRODUCT, self::OTHER_PRODUCT, self::ROWS]);

        $this->repository->purge(new Uri(self::PRODUCT));

        self::assertFalse($this->isServedFromStore(self::PRODUCT));
        self::assertFalse($this->isServedFromStore(self::ROWS));
        self::assertTrue($this->isServedFromStore(self::OTHER_PRODUCT));
    }

    /** @return array<string, array{string}> */
    public static function storedProductReads(): array
    {
        return [
            'rows' => [self::ROWS],
            'product' => [self::PRODUCT],
        ];
    }

    #[DataProvider('storedProductReads')]
    public function testAStoredProductReadExpiresEvenIfNoPurgeReachesIt(string $uri): void
    {
        $this->logger->flush();
        $this->resource->get($uri);

        $policy = $this->reader->contextOf($this->logger->flush(), 'cache_policy', $uri);
        self::assertNotNull($policy, "{$uri} was not stored");
        self::assertLessThanOrEqual(self::STALE_LIMIT_SECONDS, $policy['resolvedTtl']);
    }

    /** @return array<string, array{string}> */
    public static function liveReads(): array
    {
        return [
            'stock' => ['app://self/product/stock?productCode=sample-001'],
            'agent product' => ['app://self/agent/product?productCode=sample-001'],
            'agent catalog' => ['app://self/agent/catalog?limit=3'],
        ];
    }

    /** What moves with every order is read on every request and no stored read depends on it */
    #[DataProvider('liveReads')]
    public function testAReadThatShowsStockIsNeverStored(string $uri): void
    {
        $this->warm([self::PRODUCT, self::ROWS]);

        self::assertSame(Code::OK, $this->resource->get($uri)->code);

        $stored = array_filter(
            $this->reader->nodes($this->logger->flush()),
            static fn (array $node): bool => in_array($node['type'], ['save_value', 'save_donut_view'], true),
        );
        self::assertSame([], array_values($stored));
        self::assertTrue($this->isServedFromStore(self::PRODUCT));
        self::assertTrue($this->isServedFromStore(self::ROWS));
    }

    public function testNoStoredReadCarriesStock(): void
    {
        // The page reads the rows with their stock crawled in; the stored rows must not keep it
        $this->resource->get('page://self/products');
        self::assertTrue($this->isServedFromStore(self::ROWS));

        $product = $this->resource->get(self::PRODUCT)->body;
        $rows = $this->resource->get(self::ROWS)->body;

        self::assertArrayNotHasKey('stock', $product);
        self::assertNotSame([], $rows);
        foreach ($rows as $row) {
            self::assertArrayNotHasKey('stock', $row);
            self::assertArrayNotHasKey('stockFind', $row);
            self::assertArrayNotHasKey('productStock', $row);
        }
    }

    public function testTheProductListPageShowsStockReadLive(): void
    {
        $rows = $this->resource->get('page://self/products')->body['products'];

        self::assertNotSame([], $rows);
        foreach ($rows as $row) {
            $stock = $this->resource->get('app://self/product/stock', ['productCode' => $row['productCode']])->body;
            self::assertSame([$stock['stock'], $stock['stockFind']], [$row['stock'], $row['stockFind']], (string) $row['productCode']);
        }
    }

    public function testABulkStatusChangeDropsOneProductPerCodeAndNoOther(): void
    {
        $codes = $this->productCodes();
        $changed = [$codes[0], $codes[1]];
        $untouched = $codes[2];
        $this->warm([...$this->productUris($codes), self::ROWS]);

        $this->resource->post('page://self/admin/product-bulk-status', ['productCodes' => $changed, 'productStatus' => 1]);

        foreach ($changed as $code) {
            self::assertFalse($this->isServedFromStore("app://self/product?productCode={$code}"), "{$code} was named by the write");
        }

        self::assertTrue($this->isServedFromStore("app://self/product?productCode={$untouched}"), "{$untouched} was not named by the write");
        self::assertFalse($this->isServedFromStore(self::ROWS));
    }

    /** @return list<string> */
    private function productCodes(): array
    {
        $codes = [];
        foreach ($this->resource->get(self::ROWS)->body as $row) {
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

    /** A write to a stored resource stores its read again before it returns */
    private function isStoredBy(LogJson $write, string $uri): bool
    {
        return $this->reader->contextOf($write, 'save_value', $uri) !== null;
    }

    /** The outermost read closes as `cache_hit`, or as `cache_miss` after storing itself again; anything else fails */
    private function isServedFromStore(string $uri): bool
    {
        $this->logger->flush();
        $this->resource->get($uri);
        $nodes = $this->reader->nodes($this->logger->flush());
        $closed = $nodes[array_key_last($nodes)]['type'];
        $stored = array_filter(
            $nodes,
            static fn (array $node): bool => in_array($node['type'], ['save_value', 'save_donut_view'], true) && ($node['context']['uri'] ?? $node['context']['parent'] ?? null) === $uri,
        );

        self::assertSame(['get', $uri], [$nodes[0]['type'], $nodes[0]['context']['uri'] ?? null]);
        self::assertContains($closed, ['cache_hit', 'cache_miss'], "{$uri} did not go through the store");
        self::assertSame($closed === 'cache_miss', $stored !== [], "{$uri}: {$closed} disagrees with what was stored");

        return $closed === 'cache_hit';
    }
}
