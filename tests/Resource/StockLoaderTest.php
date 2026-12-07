<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Tests\Resource;

use MyVendor\BeMart\Be\Reason\Entity\ProductStockEntity;
use MyVendor\BeMart\Be\Reason\Query\ProductQueryInterface;
use MyVendor\BeMart\DataLoader\StockLoader;
use PHPUnit\Framework\TestCase;

final class StockLoaderTest extends TestCase
{
    public function testNoQueryReadsNothing(): void
    {
        $query = $this->createMock(ProductQueryInterface::class);
        $query->expects(self::never())->method('stocks');

        self::assertSame([], (new StockLoader($query))([]));
    }

    public function testACodeAskedForTwiceIsReadOnce(): void
    {
        $query = $this->createMock(ProductQueryInterface::class);
        $query->expects(self::once())->method('stocks')->with(['a', 'b'])->willReturn([]);

        (new StockLoader($query))([['productCode' => 'a'], ['productCode' => 'b'], ['productCode' => 'a']]);
    }

    public function testOnlyAProductWithNoneLeftCannotBeFound(): void
    {
        $query = $this->createStub(ProductQueryInterface::class);
        $query->method('stocks')->willReturn([
            new ProductStockEntity('not-managed', null),
            new ProductStockEntity('sold-out', 0),
            new ProductStockEntity('in-stock', 3),
        ]);

        $rows = (new StockLoader($query))([['productCode' => 'not-managed'], ['productCode' => 'sold-out'], ['productCode' => 'in-stock']]);

        self::assertSame([
            ['productCode' => 'not-managed', 'stock' => null, 'stockFind' => true],
            ['productCode' => 'sold-out', 'stock' => 0, 'stockFind' => false],
            ['productCode' => 'in-stock', 'stock' => 3, 'stockFind' => true],
        ], $rows);
    }
}
