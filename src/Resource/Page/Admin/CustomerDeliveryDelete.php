<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Resource\Page\Admin;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Be\Framework\BecomingInterface;
use MyVendor\BeMart\Be\Final\AdminCustomerDeliveryAddressDeleted;
use MyVendor\BeMart\Be\Input\AdminDeleteCustomerDeliveryAddressInput;
use MyVendor\BeMart\Support\Resource\MutationResponseInterface;

use function assert;
use function sprintf;
use function urlencode;

/**
 * EC-CUBE doDeleteCustomerDeliveryAddress — admin drops one address row of a
 * customer ({@see CustomerDeliveryEdit} creates and updates them).
 */
class CustomerDeliveryDelete extends ResourceObject
{
    public function __construct(
        private readonly BecomingInterface $becoming,
        private readonly MutationResponseInterface $mutationResponse,
    ) {
    }

    /**
     * Remove one customer delivery address. The Be Final guards the
     * AdminSession (403 first) then verifies the address is owned by the
     * route-param customer before deleting.
     *
     * @psalm-taint-source input $customerId
     * @psalm-taint-source input $addressId
     */
    #[Alps('doDeleteCustomerDeliveryAddress')]
    #[JsonSchema(schema: 'post-admin-customer-delivery-delete.json', params: 'post-admin-customer-delivery-delete.param.json')]
    #[Link(rel: 'goCustomer', href: 'page://self/admin/customer')]
    #[Link(rel: 'goCustomerList', href: 'page://self/admin/customer-list')]
    #[CsrfToken]
    #[SameOrigin]
    public function onPost(string $customerId, string $addressId): static
    {
        $final = ($this->becoming)(new AdminDeleteCustomerDeliveryAddressInput(
            customerId: $customerId,
            addressId: $addressId,
        ));

        assert($final instanceof AdminCustomerDeliveryAddressDeleted);

        ($this->mutationResponse)($this, Code::OK, sprintf('/admin/customer?customerId=%s', urlencode($customerId)));
        $this->body = [
            'addressId' => $final->addressId,
            'customerId' => $final->customerId,
        ];

        return $this;
    }
}
