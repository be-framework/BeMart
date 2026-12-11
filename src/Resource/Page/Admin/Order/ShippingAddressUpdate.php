<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Resource\Page\Admin\Order;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Be\Framework\BecomingInterface;
use MyVendor\BeMart\Be\Final\AdminShippingAddressUpdated;
use MyVendor\BeMart\Be\Input\AdminUpdateShippingAddressInput;

use function assert;

/**
 * EC-CUBE doUpdateShippingAddress (admin side) — overwrite the order's
 * shipping-address row with explicit fields. Picking from the address book is
 * {@see ShippingAddress}.
 *
 * Failure mapping:
 *   - Invalid CSRF                          → 403
 *   - SemanticVariableException             → 400
 *   - UnauthorizedAdminAccessException      → 403
 *   - OrderNotFoundException                → 404
 */
class ShippingAddressUpdate extends ResourceObject
{
    public function __construct(
        private readonly BecomingInterface $becoming,
    ) {
    }

    /**
     * @psalm-taint-source input $orderNo
     * @psalm-taint-source input $name01
     * @psalm-taint-source input $name02
     * @psalm-taint-source input $postalCode
     * @psalm-taint-source input $pref
     * @psalm-taint-source input $addr01
     * @psalm-taint-source input $addr02
     * @psalm-taint-source input $phoneNumber
     */
    #[Alps('doUpdateOrderShippingAddress')]
    #[JsonSchema(schema: 'post-admin-order-shipping-address-update.json', params: 'post-admin-order-shipping-address-update.param.json')]
    #[Link(rel: 'goOrder', href: 'page://self/admin/order{?orderNo}', method: 'get')]
    #[Link(rel: 'doSelectShippingAddress', href: 'page://self/admin/order/shipping-address', method: 'post')]
    #[Link(rel: 'doUpdateTrackingNumber', href: 'page://self/admin/order/tracking-number', method: 'post')]
    #[CsrfToken]
    #[SameOrigin]
    public function onPost(
        string $orderNo,
        string $name01,
        string $name02,
        string $postalCode,
        int $pref,
        string $addr01,
        string $addr02,
        string $phoneNumber,
    ): static {
        $final = ($this->becoming)(new AdminUpdateShippingAddressInput(
            orderNo: $orderNo,
            name01: $name01,
            name02: $name02,
            postalCode: $postalCode,
            pref: $pref,
            addr01: $addr01,
            addr02: $addr02,
            phoneNumber: $phoneNumber,
        ));

        assert($final instanceof AdminShippingAddressUpdated);

        $this->code = Code::OK;
        $this->body = [
            'orderNo' => $final->orderNo,
            'name01' => $final->name01,
            'name02' => $final->name02,
            'postalCode' => $final->postalCode,
            'pref' => $final->pref,
            'addr01' => $final->addr01,
            'addr02' => $final->addr02,
            'phoneNumber' => $final->phoneNumber,
        ];

        return $this;
    }
}
