<?php

declare(strict_types=1);

namespace MyVendor\BeMart\DataLoader;

use BEAR\Resource\DataLoader\DataLoaderInterface;
use MyVendor\BeMart\Be\Reason\Entity\ProductStockEntity;
use MyVendor\BeMart\Be\Reason\Query\ProductQueryInterface;
use Override;

use function array_column;
use function array_map;
use function array_unique;
use function array_values;

/** The stock of every product code asked for, read in one query; an unknown code has no row */
final class StockLoader implements DataLoaderInterface
{
    public function __construct(
        private readonly ProductQueryInterface $productQuery,
    ) {
    }

    /**
     * @param list<array<string, string>> $queries
     *
     * @return list<array{productCode: string, stock: int|null, stockFind: bool}>
     */
    #[Override]
    public function __invoke(array $queries): array
    {
        $productCodes = array_values(array_unique(array_column($queries, 'productCode')));
        if ($productCodes === []) {
            return [];
        }

        return array_map(
            static fn (ProductStockEntity $product): array => [
                'productCode' => $product->productCode,
                'stock' => $product->stock,
                // a product that is not stock-managed never runs out
                'stockFind' => $product->stock === null || $product->stock > 0,
            ],
            $this->productQuery->stocks($productCodes),
        );
    }
}
