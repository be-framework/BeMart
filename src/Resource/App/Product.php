<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Resource\App;

use BEAR\RepositoryModule\Annotation\Cacheable;
use BEAR\RepositoryModule\Annotation\DependsOn;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use MyVendor\BeMart\Be\Reason\Entity\ProductEntity;
use MyVendor\BeMart\Be\Reason\Query\ProductQueryInterface;
use MyVendor\BeMart\Support\ProductImageCatalog;

/**
 * One product's master data; its stock is `app://self/product/stock`
 */
#[Cacheable(expiry: 'medium')]
class Product extends ResourceObject
{
    public function __construct(
        private readonly ProductQueryInterface $productQuery,
    ) {
    }

    #[DependsOn(uri: 'app://self/product-master')]
    public function onGet(string $productCode): static
    {
        $product = $this->productQuery->item($productCode);
        if (! $product instanceof ProductEntity || $product->productStatus !== ProductEntity::STATUS_VISIBLE) {
            $this->code = Code::NOT_FOUND;
            $this->body['productCode'] = $productCode;

            return $this;
        }

        $this->code = Code::OK;
        $this->body['productCode'] = $product->productCode;
        $this->body['productName'] = $product->productName;
        $this->body['price02'] = $product->price02;
        $this->body['description'] = $product->description ?? '';
        $this->body['categoryNames'] = $product->categoryNames;
        $this->body['tagNames'] = $product->tagNames;
        $this->body['classNames'] = $product->classNames;
        $this->body['image'] = $product->imagePath ?? ProductImageCatalog::forProductCode($product->productCode);

        return $this;
    }
}
