<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Resource\Page\Cart;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Be\Framework\BecomingInterface;
use MyVendor\BeMart\Auth\CartSessionPrefixInterface;
use MyVendor\BeMart\Be\Final\CartItemRemoved;
use MyVendor\BeMart\Be\Input\RemoveCartItemInput;
use MyVendor\BeMart\Support\Resource\MutationResponseInterface;

use function assert;

/** EC-CUBE doRemoveCartItem — remove an item from the cart. */
class ItemRemove extends ResourceObject
{
    private const DEFAULT_SESSION_PREFIX = 'session-prefix-1';

    public function __construct(
        private readonly BecomingInterface $becoming,
        private readonly CartSessionPrefixInterface $cartSessionPrefix,
        private readonly MutationResponseInterface $mutationResponse,
    ) {
    }

    /**
     * @psalm-taint-source input $productCode
     * @psalm-taint-source input $sessionPrefix
     */
    #[Alps('doRemoveCartItem')]
    #[JsonSchema(schema: 'post-cart-item-remove.json', params: 'post-cart-item-remove.param.json')]
    #[Link(rel: 'goCart', href: 'page://self/cart')]
    #[CsrfToken]
    #[SameOrigin]
    public function onPost(
        string $productCode,
        string $sessionPrefix = self::DEFAULT_SESSION_PREFIX,
    ): static {
        $final = ($this->becoming)(new RemoveCartItemInput(
            productCode: $productCode,
            sessionPrefix: $this->cartSessionPrefix->prefix() ?? $sessionPrefix,
        ));

        assert($final instanceof CartItemRemoved);

        $this->code = Code::OK;
        $this->body = [
            'cartKey' => $final->cartKey,
            'productCode' => $final->productCode,
            'totalPrice' => $final->totalPrice,
            'deliveryFeeTotal' => $final->deliveryFeeTotal,
        ];

        ($this->mutationResponse)($this, $this->code, '/cart');

        return $this;
    }
}
