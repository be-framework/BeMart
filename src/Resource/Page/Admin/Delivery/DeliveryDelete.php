<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Resource\Page\Admin\Delivery;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Be\Framework\BecomingInterface;
use MyVendor\BeMart\Be\Final\DeliveryDeleted;
use MyVendor\BeMart\Be\Input\DeleteDeliveryInput;
use MyVendor\BeMart\Support\Resource\MutationResponseInterface;

use function assert;

/**
 * EC-CUBE doDeleteDelivery — admin removes a delivery master (idempotent).
 */
class DeliveryDelete extends ResourceObject
{
    public function __construct(
        private readonly BecomingInterface $becoming,
        private readonly MutationResponseInterface $mutationResponse,
    ) {
    }

    /**
     * ALPS `doDeleteDelivery` に対応する POST 操作。
     * @psalm-taint-source input $deliveryId
     */
    #[Alps('doDeleteDelivery')]
    #[JsonSchema(schema: 'post-admin-delivery-delivery-delete.json', params: 'post-admin-delivery-delivery-delete.param.json')]
    #[Link(rel: 'goDeliveryList', href: 'page://self/admin/delivery/delivery-list')]
    #[Link(rel: 'goTaxRuleList', href: 'page://self/admin/tax-rule/tax-rule-list')]
    #[CsrfToken]
    #[SameOrigin]
    public function onPost(string $deliveryId): static
    {
        $final = ($this->becoming)(new DeleteDeliveryInput(deliveryId: $deliveryId));

        assert($final instanceof DeliveryDeleted);

        ($this->mutationResponse)($this, Code::OK, '/admin/delivery/delivery-list');
        $this->body = ['deliveryId' => $final->deliveryId];

        return $this;
    }
}
