<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Resource\Page\Admin\Payment;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Be\Framework\BecomingInterface;
use MyVendor\BeMart\Be\Final\PaymentMethodAdminDeleted;
use MyVendor\BeMart\Be\Input\DeletePaymentMethodAdminInput;
use MyVendor\BeMart\Support\Resource\MutationResponseInterface;

use function assert;

/**
 * EC-CUBE doDeletePayment — admin removes a payment master (idempotent).
 */
class PaymentDelete extends ResourceObject
{
    public function __construct(
        private readonly BecomingInterface $becoming,
        private readonly MutationResponseInterface $mutationResponse,
    ) {
    }

    /**
     * ALPS `doDeletePayment` に対応する POST 操作。
     * @psalm-taint-source input $paymentId
     */
    #[Alps('doDeletePayment')]
    #[JsonSchema(schema: 'post-admin-payment-payment-delete.json', params: 'post-admin-payment-payment-delete.param.json')]
    #[Link(rel: 'goPaymentList', href: 'page://self/admin/payment/payment-list')]
    #[Link(rel: 'goDeliveryList', href: 'page://self/admin/delivery/delivery-list')]
    #[CsrfToken]
    #[SameOrigin]
    public function onPost(string $paymentId): static
    {
        $final = ($this->becoming)(new DeletePaymentMethodAdminInput(paymentId: $paymentId));

        assert($final instanceof PaymentMethodAdminDeleted);

        ($this->mutationResponse)($this, Code::OK, '/admin/payment/payment-list');
        $this->body = ['paymentId' => $final->paymentId];

        return $this;
    }
}
