<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Resource\App;

use BEAR\RepositoryModule\Annotation\Cacheable;
use BEAR\RepositoryModule\Annotation\DependsOn;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Be\Framework\BecomingInterface;
use MyVendor\BeMart\Be\Final\AdminProductClassRegistered;
use MyVendor\BeMart\Be\Final\AdminProductDeleted;
use MyVendor\BeMart\Be\Final\AdminProductUpdated;
use MyVendor\BeMart\Be\Input\AdminDeleteProductInput;
use MyVendor\BeMart\Be\Input\AdminRegisterProductClassInput;
use MyVendor\BeMart\Be\Input\AdminUpdateProductInput;
use MyVendor\BeMart\Be\Reason\Entity\ProductEntity;
use MyVendor\BeMart\Be\Reason\Query\ProductQueryInterface;
use MyVendor\BeMart\Support\ProductImageCatalog;

use function assert;

/**
 * One product's master data; its stock is `app://self/product/stock`
 */
#[Cacheable(expiry: 'medium')]
class Product extends ResourceObject
{
    public function __construct(
        private readonly ProductQueryInterface $productQuery,
        private readonly BecomingInterface $becoming,
    ) {
    }

    #[DependsOn(uri: 'app://self/product-master')]
    #[Link(rel: 'collection', href: 'app://self/products')]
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

    /** Registers a product class (SKU) of the product */
    public function onPost(string $productCode, int $price02, int $stock, bool $stockUnlimited, int $deliveryFee): static
    {
        $final = ($this->becoming)(new AdminRegisterProductClassInput(
            productCode: $productCode,
            price02: $price02,
            stock: $stock,
            stockUnlimited: $stockUnlimited,
            deliveryFee: $deliveryFee,
        ));

        assert($final instanceof AdminProductClassRegistered);

        $this->code = Code::CREATED;
        $this->body = [
            'productClassId' => $final->productClassId,
            'productCode' => $final->productCode,
        ];

        return $this;
    }

    /** A null argument keeps the stored value */
    public function onPut(
        string $productCode,
        string|null $productName = null,
        int|null $price02 = null,
        int|null $stock = null,
        int|null $productStatus = null,
        string|null $description = null,
        string|null $searchWord = null,
        string|null $note = null,
    ): static {
        $final = ($this->becoming)(new AdminUpdateProductInput(
            productCode: $productCode,
            productName: $productName,
            price02: $price02,
            stock: $stock,
            productStatus: $productStatus,
            description: $description,
            searchWord: $searchWord,
            note: $note,
        ));

        assert($final instanceof AdminProductUpdated);

        $this->code = Code::OK;
        $this->body = [
            'productCode' => $final->productCode,
            'productName' => $final->productName,
            'price02' => $final->price02,
            'stock' => $final->stock,
            'productStatus' => $final->productStatus,
            'description' => $final->description,
        ];

        return $this;
    }

    public function onDelete(string $productCode): static
    {
        $final = ($this->becoming)(new AdminDeleteProductInput(productCode: $productCode));

        assert($final instanceof AdminProductDeleted);

        $this->code = Code::OK;
        $this->body = [
            'productCode' => $final->productCode,
            'productName' => $final->productName,
            'alreadyDeleted' => $final->alreadyDeleted,
        ];

        return $this;
    }
}
