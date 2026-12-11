<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Resource\Page\Mypage;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Be\Framework\BecomingInterface;
use MyVendor\BeMart\Be\Final\FavoriteRemoved;
use MyVendor\BeMart\Be\Input\RemoveFavoriteInput;
use MyVendor\BeMart\Support\Resource\MutationResponseInterface;

use function assert;

/**
 * EC-CUBE doRemoveFavorite — remove a product from the favorites.
 *
 * Re-removing an absent item returns 200 with alreadyAbsent=true rather than 404.
 * productCode is not validated against the catalog: a stored row is removed, not a product.
 */
class FavoriteRemove extends ResourceObject
{
    public function __construct(
        private readonly BecomingInterface $becoming,
        private readonly MutationResponseInterface $mutationResponse,
    ) {
    }

    /** @psalm-taint-source input $productCode */
    #[Alps('doRemoveFavorite')]
    #[JsonSchema(schema: 'post-mypage-favorite-remove.json', params: 'post-mypage-favorite-remove.param.json')]
    #[Link(rel: 'goMypageWithdraw', href: 'page://self/mypage/withdraw')]
    #[Link(rel: 'goMypage', href: 'page://self/mypage')]
    #[CsrfToken]
    #[SameOrigin]
    public function onPost(string $productCode): static
    {
        $final = ($this->becoming)(new RemoveFavoriteInput(productCode: $productCode));

        assert($final instanceof FavoriteRemoved);

        $this->code = Code::OK;
        $this->body = [
            'customerId' => $final->customerId,
            'productCode' => $final->productCode,
            'alreadyAbsent' => $final->alreadyAbsent,
        ];

        ($this->mutationResponse)($this, $this->code, '/mypage/favorite-list');

        return $this;
    }
}
