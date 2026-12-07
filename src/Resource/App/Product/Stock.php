<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Resource\App\Product;

use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use MyVendor\BeMart\DataLoader\StockLoader;

/** Do not cache it or make a cached read depend on it: orders change it and announce nothing */
class Stock extends ResourceObject
{
    public function __construct(
        private readonly StockLoader $stockLoader,
    ) {
    }

    public function onGet(string $productCode): static
    {
        foreach (($this->stockLoader)([['productCode' => $productCode]]) as $row) {
            if ($row['productCode'] === $productCode) {
                $this->code = Code::OK;
                $this->body = $row;

                return $this;
            }
        }

        $this->code = Code::NOT_FOUND;
        $this->body = ['productCode' => $productCode];

        return $this;
    }
}
