<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Be\Reason\Entity;

/** A null stock means the product is not stock-managed */
final readonly class ProductStockEntity
{
    public int|null $stock;

    public function __construct(
        public string $productCode,
        int|string|null $stock,
    ) {
        $this->stock = $stock === null ? null : (int) $stock;
    }
}
