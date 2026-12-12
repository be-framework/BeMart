<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Be\Reason\Fake\Query;

use MyVendor\BeMart\Be\Reason\Entity\ProductEntity;
use MyVendor\BeMart\Be\Reason\Entity\ProductStockEntity;
use MyVendor\BeMart\Be\Reason\Query\ProductCommandInterface;
use MyVendor\BeMart\Be\Reason\Query\ProductQueryInterface;
use MyVendor\BeMart\Be\Reason\Query\Result\CopiedProduct;
use Override;
use Ray\Di\Di\Named;

use function array_map;
use function is_array;
use function session_status;

use const PHP_SESSION_ACTIVE;

/**
 * Browser Fake product store: updates and deletes are kept in the session and read back over the fixtures; searches still match the fixture values.
 * Create and copy go to the static FakeQuery fixtures, so their results do not show.
 */
final class SessionProductStorage implements ProductQueryInterface, ProductCommandInterface
{
    public const string FIXTURE = 'product_fixture';
    private const string SESSION_KEY = 'bemart_fake_products';

    /** @var array<string, ProductEntity> */
    private static array $fallback = [];

    public function __construct(
        #[Named(self::FIXTURE)]
        private readonly ProductQueryInterface $fixtureQuery,
        #[Named(self::FIXTURE)]
        private readonly ProductCommandInterface $fixtureCommand,
    ) {
    }

    #[Override]
    public function item(string $productCode): ProductEntity|null
    {
        return $this->updated()[$productCode] ?? $this->fixtureQuery->item($productCode);
    }

    /** @return list<ProductEntity> */
    #[Override]
    public function list(int $limit, int $offset = 0): array
    {
        return $this->overlay($this->fixtureQuery->list($limit, $offset));
    }

    /** @return list<ProductEntity> */
    #[Override]
    public function search(string|null $nameKeyword, int $limit = 50): array
    {
        return $this->overlay($this->fixtureQuery->search($nameKeyword, $limit));
    }

    /** @return list<ProductEntity> */
    #[Override]
    public function listForExport(int $limit = 100, int $offset = 0): array
    {
        return $this->overlay($this->fixtureQuery->listForExport($limit, $offset));
    }

    /**
     * @param non-empty-list<string> $productCodes
     *
     * @return list<ProductStockEntity>
     */
    #[Override]
    public function stocks(array $productCodes): array
    {
        $updated = $this->updated();

        return array_map(
            static fn (ProductStockEntity $row): ProductStockEntity => isset($updated[$row->productCode])
                ? new ProductStockEntity($row->productCode, $updated[$row->productCode]->stock)
                : $row,
            $this->fixtureQuery->stocks($productCodes),
        );
    }

    #[Override]
    public function create(ProductEntity $product): void
    {
        $this->fixtureCommand->create($product);
    }

    #[Override]
    public function update(ProductEntity $product): void
    {
        $updated = $this->updated();
        $updated[$product->productCode] = $product;
        $this->write($updated);
    }

    #[Override]
    public function delete(string $productCode): void
    {
        $current = $this->item($productCode);
        if ($current === null) {
            return;
        }

        $this->update(new ProductEntity(
            productCode: $current->productCode,
            productName: $current->productName,
            price02: $current->price02,
            stock: $current->stock,
            productStatus: ProductEntity::STATUS_WITHDRAWN,
            description: $current->description,
            searchWord: $current->searchWord,
            note: $current->note,
            imagePath: $current->imagePath,
            categoryNames: $current->categoryNames,
            tagNames: $current->tagNames,
            classNames: $current->classNames,
        ));
    }

    #[Override]
    public function copy(string $sourceCode, string $newCode): CopiedProduct
    {
        return $this->fixtureCommand->copy($sourceCode, $newCode);
    }

    /**
     * @param list<ProductEntity> $products
     *
     * @return list<ProductEntity>
     */
    private function overlay(array $products): array
    {
        $updated = $this->updated();

        return array_map(
            static fn (ProductEntity $product): ProductEntity => $updated[$product->productCode] ?? $product,
            $products,
        );
    }

    /** @return array<string, ProductEntity> */
    private function updated(): array
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return self::$fallback;
        }

        /** @var mixed $rows */
        $rows = $_SESSION[self::SESSION_KEY] ?? [];
        if (! is_array($rows)) {
            return [];
        }

        $products = [];
        foreach ($rows as $code => $row) {
            if (! is_array($row)) {
                continue;
            }

            /** @psalm-suppress MixedArgument */
            $products[(string) $code] = new ProductEntity(...$row);
        }

        return $products;
    }

    /** @param array<string, ProductEntity> $products */
    private function write(array $products): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            self::$fallback = $products;

            return;
        }

        // The session starts before the autoloader in the HTML front controller, so it holds arrays, not objects
        $_SESSION[self::SESSION_KEY] = array_map(static fn (ProductEntity $product): array => (array) $product, $products);
    }
}
