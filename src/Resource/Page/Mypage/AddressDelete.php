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
use MyVendor\BeMart\Be\Final\CustomerAddressDeleted;
use MyVendor\BeMart\Be\Input\DeleteCustomerAddressInput;
use MyVendor\BeMart\Support\Resource\MutationResponseInterface;

use function assert;

/**
 * EC-CUBE doDeleteCustomerAddress — remove an address of the logged-in customer.
 *
 * Ownership and authentication are enforced in the Be Final, as for {@see Address}.
 */
class AddressDelete extends ResourceObject
{
    public function __construct(
        private readonly BecomingInterface $becoming,
        private readonly MutationResponseInterface $mutationResponse,
    ) {
    }

    /** @psalm-taint-source input $addressId */
    #[Alps('doDeleteCustomerAddress')]
    #[JsonSchema(schema: 'post-mypage-address-delete.json', params: 'post-mypage-address-delete.param.json')]
    #[Link(rel: 'goFavoriteList', href: 'page://self/mypage/favorite-list')]
    #[Link(rel: 'goCustomerAddressList', href: 'page://self/mypage/address-list')]
    #[CsrfToken]
    #[SameOrigin]
    public function onPost(string $addressId): static
    {
        $final = ($this->becoming)(new DeleteCustomerAddressInput(addressId: $addressId));

        assert($final instanceof CustomerAddressDeleted);

        $this->code = Code::OK;
        $this->body = [
            'addressId' => $final->addressId,
            'customerId' => $final->customerId,
        ];

        ($this->mutationResponse)($this, $this->code, '/mypage/address-list');

        return $this;
    }
}
