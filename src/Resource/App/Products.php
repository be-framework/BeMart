<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Resource\App;

use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Be\Framework\BecomingInterface;
use MyVendor\BeMart\Be\Final\AdminProductCreated;
use MyVendor\BeMart\Be\Input\AdminCreateProductInput;
use MyVendor\BeMart\Be\Reason\Entity\ProductEntity;
use MyVendor\BeMart\Be\Reason\Query\ProductQueryInterface;
use MyVendor\BeMart\Support\ProductImageCatalog;

use function array_filter;
use function array_map;
use function array_values;
use function assert;
use function sprintf;
use function urlencode;

/** The product collection, which every stored `app://self/product/rows` depends on */
class Products extends ResourceObject
{
    public function __construct(
        private readonly ProductQueryInterface $productQuery,
        private readonly BecomingInterface $becoming,
    ) {
    }

    /**
     * @param string|null $nameKeyword product name keyword
     * @param string|null $name        the storefront's own field name for the same keyword
     */
    public function onGet(string|null $nameKeyword = null, string|null $name = null, int $limit = 500): static
    {
        $keyword = $nameKeyword ?? $name;
        $products = $keyword === null || $keyword === ''
            ? $this->productQuery->list($limit, 0)
            : $this->productQuery->search($keyword, $limit);

        $visible = array_values(array_filter(
            $products,
            static fn (ProductEntity $product): bool => $product->productStatus === ProductEntity::STATUS_VISIBLE,
        ));

        $this->code = Code::OK;
        $this->body = ['products' => array_map($this->row(...), $visible)];

        return $this;
    }

    public function onPost(
        string $productCode,
        string $productName,
        int $price02,
        int|null $stock = null,
        int|null $productStatus = null,
        string|null $description = null,
        string|null $searchWord = null,
        string|null $note = null,
    ): static {
        $final = ($this->becoming)(new AdminCreateProductInput(
            productCode: $productCode,
            productName: $productName,
            price02: $price02,
            stock: $stock,
            productStatus: $productStatus,
            description: $description,
            searchWord: $searchWord,
            note: $note,
        ));

        assert($final instanceof AdminProductCreated);

        $this->code = Code::CREATED;
        $this->headers['Location'] = sprintf('/product?productCode=%s', urlencode($final->productCode));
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

    /** @return array{id: string, productCode: string, name: string, productName: string, price02: int, descriptionList: string, mainListImage: string, categoryNames: list<string>, tagNames: list<string>} */
    private function row(ProductEntity $product): array
    {
        return [
            // EC-CUBE templates call this `Product.id`; the stable public identity is the code,
            // so both names carry it.
            'id' => $product->productCode,
            'productCode' => $product->productCode,
            'name' => $product->productName,
            'productName' => $product->productName,
            'price02' => $product->price02,
            'descriptionList' => $product->description ?? '',
            'mainListImage' => $product->imagePath ?? ProductImageCatalog::forProductCode($product->productCode),
            'categoryNames' => $product->categoryNames,
            'tagNames' => $product->tagNames,
        ];
    }
}
