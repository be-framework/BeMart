<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Tests\Support;

use MyVendor\BeMart\Be\Reason\Entity\FavoriteEntity;
use MyVendor\BeMart\Be\Reason\Query\FavoriteStorageInterface;
use MyVendor\BeMart\Be\Reason\Query\Result\FavoritePresence;
use Override;

/** Stateless favorites for stories over HTTP: every customer has sample-001 and no other product, so the list renders a remove form. */
final class HttpStoryFavoriteStorage implements FavoriteStorageInterface
{
    #[Override]
    public function add(FavoriteEntity $favorite): void
    {
    }

    #[Override]
    public function exists(string $customerId, string $productCode): FavoritePresence
    {
        return new FavoritePresence($productCode === 'sample-001');
    }

    /** @return list<FavoriteEntity> */
    #[Override]
    public function listByCustomer(string $customerId): array
    {
        return [new FavoriteEntity($customerId, 'sample-001', 'サンプル商品 A', 1200, 'sample-a.jpg')];
    }

    #[Override]
    public function delete(string $customerId, string $productCode): void
    {
    }
}
