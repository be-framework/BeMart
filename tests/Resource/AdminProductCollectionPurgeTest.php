<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Tests\Resource;

use BEAR\QueryRepository\ProdQueryRepositoryLogModule;
use BEAR\RepositoryModule\Annotation\CacheLog;
use BEAR\RepositoryModule\Annotation\ResourceObjectPool;
use BEAR\Resource\ResourceInterface;
use Koriym\SemanticLogger\LogJson;
use Koriym\SemanticLogger\SemanticLoggerInterface;
use MyVendor\BeMart\Be\Reason\Fake\Service\FakeAdminSession;
use MyVendor\BeMart\Be\Reason\Service\AdminSession;
use MyVendor\BeMart\Be\Reason\Service\ProductCacheInvalidatorInterface;
use MyVendor\BeMart\Injector;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Ray\Di\AbstractModule;
use Symfony\Component\Cache\Adapter\AdapterInterface;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

use function array_column;

/**
 * An admin product write purges the product list, whichever query string the list was cached under
 *
 * The admin page declares `#[Link(rel: 'collection')]` on its onGet(); the cache layer reads that
 * declaration when onPut() / onDelete() runs. The corpus invalidation the domain announces is
 * replaced by a no-op, so only the declaration can drop the list.
 */
final class AdminProductCollectionPurgeTest extends TestCase
{
    private const LISTS = [
        'default arguments' => 'app://self/products',
        'limit' => 'app://self/products?limit=3',
        'keyword' => 'app://self/products?nameKeyword=sample',
    ];

    /** @return array<string, array{string, array<string, mixed>}> */
    public static function writes(): array
    {
        return [
            'put' => ['put', ['productCode' => 'admin-active-001', 'productName' => '更新後']],
            'delete' => ['delete', ['productCode' => 'admin-active-001']],
        ];
    }

    /** @param array<string, mixed> $query */
    #[DataProvider('writes')]
    public function testAWriteDropsEveryCachedVariantOfTheList(string $method, array $query): void
    {
        [$resource, $logger] = $this->wire();
        foreach (self::LISTS as $uri) {
            $resource->get($uri);
        }

        $logger->flush();
        foreach (self::LISTS as $name => $uri) {
            $resource->get($uri);
            self::assertContains('cache_hit', self::types($logger->flush()), $name . ' was not cached before the write');
        }

        $resource->{$method}('page://self/admin/product', $query);
        $write = self::nodes($logger->flush());
        self::assertContains('invalidate', array_column($write, 'type'), 'the write purged nothing');

        foreach (self::LISTS as $name => $uri) {
            $resource->get($uri);
            self::assertContains('cache_miss', self::types($logger->flush()), $name . ' survived the write');
        }
    }

    public function testAReadPurgesNothing(): void
    {
        [$resource, $logger] = $this->wire();
        $resource->get(self::LISTS['limit']);
        $logger->flush();

        $resource->get('page://self/admin/product', ['productCode' => 'admin-active-001']);
        $logger->flush();

        $resource->get(self::LISTS['limit']);
        self::assertContains('cache_hit', self::types($logger->flush()));
    }

    /** @return array{ResourceInterface, SemanticLoggerInterface} */
    private function wire(): array
    {
        $override = new class extends AbstractModule {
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
        };
        $injector = Injector::getOverrideInstance('cli-fake-hal-app', $override);

        return [$injector->getInstance(ResourceInterface::class), $injector->getInstance(SemanticLoggerInterface::class, CacheLog::class)];
    }

    /** @return list<string> */
    private static function types(LogJson $log): array
    {
        return array_column(self::nodes($log), 'type');
    }

    /** @return list<array<string, mixed>> */
    private static function nodes(LogJson $log): array
    {
        $nodes = [];
        $walk = static function (array $node) use (&$walk, &$nodes): void {
            $nodes[] = $node;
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

        return $nodes;
    }
}
