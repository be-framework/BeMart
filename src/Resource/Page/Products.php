<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Resource\Page;

use BEAR\RepositoryModule\Annotation\CacheableResponse;
use BEAR\RepositoryModule\Annotation\DependsOn;
use BEAR\ApiDoc\Annotation\Alps;
use BEAR\Resource\Annotation\Embed;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\Code;
use BEAR\Resource\RequestInterface;
use BEAR\Resource\ResourceObject;

use function array_filter;
use function array_map;
use function array_slice;
use function array_values;
use function count;
use function in_array;
use function max;
use function min;
use function usort;

/**
 * EC-CUBE goProductList — 商品一覧ページ.
 *
 * Anonymous-accessible (returns 200 regardless of session state). Maps
 * to `page://self/products`, the target of the `goProductList`
 * transition declared on Index / Login and of the storefront header
 * search block.
 *
 * Earlier Phase 3 rendered only the empty-result scaffold. That kept the
 * EC-CUBE template port small but made the top-page "全ての商品" flow a
 * dead end. This resource now reads the existing ProductQuery corpus,
 * filters to public products, and projects the small row shape expected
 * by the ported EC-CUBE `Product/list.twig`.
 *
 * @see #ProductList in alps.json
 */
#[CacheableResponse]
class Products extends ResourceObject
{
    /** A product gone by the time its stock is read cannot be bought */
    private const STOCK_NOT_FOUND = ['stock' => null, 'stockFind' => false];

    /**
     * EC-CUBE goProductList — render the product-list page.
     *
     * `name` is the EC-CUBE header search field. `nameKeyword` is accepted
     * as a BeMart/API-friendly alias.
     *
     * @psalm-taint-source input $name
     * @psalm-taint-source input $nameKeyword
     */
    #[DependsOn(uri: 'app://self/products')]
    #[DependsOn(uri: 'app://self/product-master')]
    #[Alps('goProductList')]
    #[JsonSchema(schema: 'get-products.json', params: 'get-products.param.json')]
    #[Embed(rel: 'productSource', src: 'app://self/product/rows{?nameKeyword,name}#link=crawl:stock')]
    #[Link(rel: 'goProduct', href: 'page://self/product{?productCode}')]
    #[Link(rel: 'goCart', href: 'page://self/cart')]
    #[Link(rel: 'goTop', href: 'page://self/')]
    public function onGet(
        string|null $name = null,
        string|null $nameKeyword = null,
        int $limit = 50,
        int $offset = 0,
        string|null $category_id = null,
        string|null $pageno = null,
        string|null $disp_number = null,
        string|null $orderby = null,
    ): static
    {
        $dispNumber = $this->normalizeDispNumber($disp_number, $limit);
        $pageNo = max(1, (int) ($pageno ?? '1'));

        // #[Embed] put the request in the body before this method ran; the response shape is
        // fixed (additionalProperties: false), so it is consumed here rather than rendered.
        $source = $this->body['productSource'] ?? null;
        $rows = $source instanceof RequestInterface ? (array) $source()->body : [];

        $visibleProducts = $this->filterByCategory(array_values($rows), $category_id);
        $this->sortProducts($visibleProducts, $orderby);
        $totalItemCount = count($visibleProducts);
        $pagedProducts = array_slice(
            $visibleProducts,
            $offset > 0 ? $offset : (($pageNo - 1) * $dispNumber),
            $dispNumber,
        );

        $this->code = Code::OK;
        $this->body = [
            'transitionId' => 'goProductList',
            'totalItemCount' => $totalItemCount,
            'products' => array_map($this->withStock(...), $pagedProducts),
            'filters' => [
                'name' => $name,
                'nameKeyword' => $nameKeyword,
                'category_id' => $category_id,
                'categoryName' => $this->categoryName($category_id),
                'disp_number' => (string) $dispNumber,
                'orderby' => $orderby ?? '',
                'pageno' => (string) $pageNo,
            ],
            'pager' => $this->pager($totalItemCount, $pageNo, $dispNumber),
        ];

        return $this;
    }

    /**
     * @param array<string, mixed> $row a row of app://self/product/rows with its crawled `productStock`
     *
     * @return array<string, mixed>
     */
    private function withStock(array $row): array
    {
        /** @var list<array{stock: int|null, stockFind: bool}> $stocks */
        $stocks = $row['productStock'] ?? [];
        unset($row['productStock']);
        $stock = $stocks[0] ?? self::STOCK_NOT_FOUND;

        return $row + ['stock' => $stock['stock'], 'stockFind' => $stock['stockFind']];
    }

    /**
     * @param list<array<string, mixed>> $products rows of app://self/product/rows
     *
     * @return list<array<string, mixed>>
     */
    private function filterByCategory(array $products, string|null $categoryId): array
    {
        $categoryName = $this->categoryName($categoryId);
        if ($categoryName === null) {
            return $products;
        }

        return array_values(array_filter(
            $products,
            static fn (array $product): bool => in_array($categoryName, (array) ($product['categoryNames'] ?? []), true),
        ));
    }

    /** @param list<array<string, mixed>> $products */
    private function sortProducts(array &$products, string|null $orderby): void
    {
        if ($orderby === 'price_low' || $orderby === 'price_asc' || $orderby === '2') {
            usort($products, static fn (array $a, array $b): int => (int) $a['price02'] <=> (int) $b['price02']);

            return;
        }

        if ($orderby === 'price_high' || $orderby === 'price_desc' || $orderby === '3') {
            usort($products, static fn (array $a, array $b): int => (int) $b['price02'] <=> (int) $a['price02']);

            return;
        }

        // EC-CUBE's default order is configured in master data. BeMart's
        // fake corpus keeps insertion order as the deterministic default.
    }

    private function normalizeDispNumber(string|null $dispNumber, int $fallback): int
    {
        $value = (int) ($dispNumber ?? (string) min(20, max(1, $fallback)));

        return in_array($value, [20, 40, 60], true) ? $value : 20;
    }

    private function categoryName(string|null $categoryId): string|null
    {
        return match ($categoryId) {
            '1' => 'ジェラート',
            '2' => '新入荷',
            '3' => '彩のデザート',
            '4' => 'CUBE',
            '5' => 'アイスサンド',
            '6' => 'フルーツ',
            default => null,
        };
    }

    /** @return array{current: int, pageCount: int, previous: int|null, next: int|null, pages: list<int>} */
    private function pager(int $totalItemCount, int $pageNo, int $dispNumber): array
    {
        $pageCount = max(1, (int) ceil($totalItemCount / $dispNumber));
        $current = min(max(1, $pageNo), $pageCount);

        return [
            'current' => $current,
            'pageCount' => $pageCount,
            'previous' => $current > 1 ? $current - 1 : null,
            'next' => $current < $pageCount ? $current + 1 : null,
            'pages' => range(1, $pageCount),
        ];
    }
}
