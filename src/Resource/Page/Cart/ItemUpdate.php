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
use MyVendor\BeMart\Be\Final\CartItemQuantityUpdated;
use MyVendor\BeMart\Be\Input\UpdateCartItemQuantityInput;
use MyVendor\BeMart\Support\Resource\MutationResponseInterface;

use function assert;

/** EC-CUBE doUpdateCartItemQuantity — replace the quantity of a cart item. */
class ItemUpdate extends ResourceObject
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
     * @psalm-taint-source input $quantity
     * @psalm-taint-source input $sessionPrefix
     */
    #[Alps('doUpdateCartItemQuantity')]
    #[JsonSchema(schema: 'post-cart-item-update.json', params: 'post-cart-item-update.param.json')]
    #[Link(rel: 'goCart', href: 'page://self/cart')]
    #[CsrfToken]
    #[SameOrigin]
    public function onPost(
        string $productCode,
        int $quantity,
        string $sessionPrefix = self::DEFAULT_SESSION_PREFIX,
    ): static {
        $final = ($this->becoming)(new UpdateCartItemQuantityInput(
            productCode: $productCode,
            quantity: $quantity,
            sessionPrefix: $this->cartSessionPrefix->prefix() ?? $sessionPrefix,
        ));

        assert($final instanceof CartItemQuantityUpdated);

        $this->code = Code::OK;
        $this->body = [
            'cartKey' => $final->cartKey,
            'productCode' => $final->productCode,
            'requestedQuantity' => $final->requestedQuantity,
            'adjustedQuantity' => $final->adjustedQuantity,
            'unitPrice' => $final->unitPrice,
            'totalPrice' => $final->totalPrice,
            'deliveryFeeTotal' => $final->deliveryFeeTotal,
            'saleTypeName' => $final->saleTypeName,
        ];

        ($this->mutationResponse)($this, $this->code, '/cart');

        return $this;
    }
}
