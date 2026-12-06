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
use PHPUnit\Framework\TestCase;
use Ray\Di\AbstractModule;
use Symfony\Component\Cache\Adapter\AdapterInterface;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

use function array_column;
use function in_array;

/**
 * Each row of the product list names its own product entry, so one product's purge reaches the lists that show it
 *
 * The shared `product-corpus` tag answers an admin edit of the whole corpus; this is the finer path
 * for a change to a single product.
 */
final class ProductsDependsOnTest extends TestCase
{
    private const LIST = 'app://self/products?limit=3';

    public function testPurgingARowEntryDropsTheListThatShowsIt(): void
    {
        [$resource, $repository, $logger] = $this->wire();

        $rows = $resource->get(self::LIST)->body['products'];
        $code = (string) $rows[0]['productCode'];
        self::assertContains(
            '_product_productCode=' . $code,
            self::saveValueTags($logger->flush()),
            'the list was stored without a tag for its row',
        );

        $resource->get(self::LIST);
        self::assertContains('cache_hit', self::types($logger->flush()), 'the second read is not a hit');

        $repository->purge(new Uri('app://self/product?productCode=' . $code));
        $logger->flush();

        $resource->get(self::LIST);
        self::assertContains('cache_miss', self::types($logger->flush()), 'the list kept a row that was purged');
    }

    public function testPurgingAProductNotInTheListLeavesTheListCached(): void
    {
        [$resource, $repository, $logger] = $this->wire();
        $resource->get(self::LIST);
        $logger->flush();

        $repository->purge(new Uri('app://self/product?productCode=not-in-the-list'));
        $logger->flush();

        $resource->get(self::LIST);
        self::assertContains('cache_hit', self::types($logger->flush()));
    }

    public function testEveryRowOfTheListIsATag(): void
    {
        [$resource, , $logger] = $this->wire();

        $rows = $resource->get(self::LIST)->body['products'];

        $tags = self::saveValueTags($logger->flush());
        foreach (array_column($rows, 'productCode') as $code) {
            self::assertTrue(in_array('_product_productCode=' . $code, $tags, true), $code . ' is not a tag of the list');
        }
    }

    /** @return array{ResourceInterface, QueryRepositoryInterface, SemanticLoggerInterface} */
    private function wire(): array
    {
        $override = new class extends AbstractModule {
            protected function configure(): void
            {
                $this->bind(AdapterInterface::class)->annotatedWith(ResourceObjectPool::class)->toInstance(new ArrayAdapter());
                $this->install(new ProdQueryRepositoryLogModule('php://memory'));
            }
        };
        $injector = Injector::getOverrideInstance('cli-fake-hal-app', $override);

        return [
            $injector->getInstance(ResourceInterface::class),
            $injector->getInstance(QueryRepositoryInterface::class),
            $injector->getInstance(SemanticLoggerInterface::class, CacheLog::class),
        ];
    }

    /** @return list<string> */
    private static function types(\Koriym\SemanticLogger\LogJson $log): array
    {
        return array_column(self::nodes($log), 'type');
    }

    /** @return list<string> */
    private static function saveValueTags(\Koriym\SemanticLogger\LogJson $log): array
    {
        foreach (self::nodes($log) as $node) {
            if ($node['type'] === 'save_value') {
                return (array) ($node['context']['tags'] ?? []);
            }
        }

        return [];
    }

    /** @return list<array<string, mixed>> */
    private static function nodes(\Koriym\SemanticLogger\LogJson $log): array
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
