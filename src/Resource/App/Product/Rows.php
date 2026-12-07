<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Resource\App\Product;

use BEAR\RepositoryModule\Annotation\Cacheable;
use BEAR\RepositoryModule\Annotation\DependsOn;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use MyVendor\BeMart\Be\Reason\Entity\ProductEntity;
use MyVendor\BeMart\Be\Reason\Query\ProductQueryInterface;
use MyVendor\BeMart\DataLoader\StockLoader;
use MyVendor\BeMart\Support\ProductImageCatalog;

use function array_filter;
use function array_map;
use function array_values;

/**
 * The visible products as a bare list of rows, which #[DependsOn] and the `stock` crawl read row by row
 *
 * The crawl adds each row's stock after the cache has stored or restored the rows, so no entry holds stock.
 */
#[Cacheable(expiry: 'medium')]
class Rows extends ResourceObject
{
    public function __construct(
        private readonly ProductQueryInterface $productQuery,
    ) {
    }

    /**
     * @param string|null $nameKeyword product name keyword
     * @param string|null $name        the storefront's own field name for the same keyword
     */
    #[DependsOn(uri: 'app://self/product?productCode={productCode}')]
    #[DependsOn(uri: 'app://self/products')]
    #[DependsOn(uri: 'app://self/product-master')]
    #[Link(rel: 'productStock', href: 'app://self/product/stock{?productCode}', crawl: 'stock', dataLoader: StockLoader::class)]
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
        $this->body = array_map($this->row(...), $visible);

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
