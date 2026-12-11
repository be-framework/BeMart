<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Resource\Page\Cart;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use MyVendor\BeMart\Support\Resource\MutationResponseInterface;
use Be\Framework\BecomingInterface;
use Be\Framework\Exception\SemanticVariableException;
use MyVendor\BeMart\Auth\CartSessionPrefixInterface;
use MyVendor\BeMart\Be\Exception\CartItemNotInCartException;
use MyVendor\BeMart\Be\Exception\OutOfStockException;
use MyVendor\BeMart\Be\Exception\ProductClassNotFoundException;
use MyVendor\BeMart\Be\Final\CartItemAdded;
use MyVendor\BeMart\Be\Input\AddCartItemInput;
use BEAR\Resource\Annotation\JsonSchema;

use function assert;

/**
 * EC-CUBE doAddCartItem —カートに商品を追加。
 *
 * Resource is the HTTP entry point: it builds AddCartItemInput, hands it
 * to Becoming, and projects the resulting CartItemAdded into the response
 * body. Domain exceptions are mapped to HTTP codes per the integration
 * contract (see application-implement.md §DomainException → Code mapping).
 */
class Item extends ResourceObject
{
    private const DEFAULT_SESSION_PREFIX = 'session-prefix-1';

    public function __construct(
        private readonly BecomingInterface $becoming,
        private readonly CartSessionPrefixInterface $cartSessionPrefix,
        private readonly MutationResponseInterface $mutationResponse,
    ) {
    }

    /**
     * Phase B Slice 9: all three params arrive from the HTTP request body
     * and are user-controlled. Declared as taint sources so Psalm can
     * trace them through Becoming into any downstream sink (Phase 2 will
     * surface real flows once Fake Reasons are swapped for DB-backed
     * implementations).
     *
     * @psalm-taint-source input $productCode
     * @psalm-taint-source input $quantity
     * @psalm-taint-source input $sessionPrefix
     */
    #[Alps('doAddCartItem')]
    #[JsonSchema(schema: 'post-cart-item.json', params: 'post-cart-item.param.json')]
    #[Link(rel: 'goCart', href: 'page://self/cart')]
    #[Link(rel: 'doRemoveCartItem', href: 'page://self/cart/item-remove', method: 'post')]
    #[Link(rel: 'goCheckoutEntry', href: 'page://self/shopping')]
    #[CsrfToken]
    #[SameOrigin]
    public function onPost(
        string $productCode,
        int|null $quantity = null,
        string $sessionPrefix = self::DEFAULT_SESSION_PREFIX,
        string|null $operation = null,
    ): static
    {
        if ($operation !== null && $operation !== 'add') {
            $this->code = Code::BAD_REQUEST;
            $this->body = ['message' => 'Invalid cart operation.', 'productCode' => $productCode];

            return $this;
        }

        if ($quantity === null) {
            return $this->missingQuantity($productCode);
        }

        $final = ($this->becoming)(new AddCartItemInput(
            $productCode,
            $quantity,
            $this->cartSessionPrefix->prefix() ?? $sessionPrefix,
        ));

        assert($final instanceof CartItemAdded);

        $this->code = Code::CREATED;
        $this->headers['Location'] = '/cart';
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

        if ($operation === 'add') {
            return $this->redirectToCartOnSuccess();
        }

        return $this->redirectToCartOnHtmlSuccess();
    }

    private function missingQuantity(string $productCode): static
    {
        $this->code = Code::BAD_REQUEST;
        $this->body = ['message' => 'Invalid input.', 'productCode' => $productCode, 'quantity' => null];

        return $this;
    }

    private function redirectToCartOnSuccess(): static
    {
        if ($this->code < 400) {
            $this->code = Code::SEE_OTHER;
            $this->headers['Location'] = '/cart';
        }

        return $this;
    }

    private function redirectToCartOnHtmlSuccess(): static
    {
        ($this->mutationResponse)($this, $this->code, '/cart');

        return $this;
    }

}
