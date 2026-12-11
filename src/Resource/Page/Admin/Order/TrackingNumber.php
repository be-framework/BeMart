<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Resource\Page\Admin\Order;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Be\Framework\BecomingInterface;
use Be\Framework\Exception\SemanticVariableException;
use MyVendor\BeMart\Be\Exception\OrderNotFoundException;
use MyVendor\BeMart\Be\Exception\UnauthorizedAdminAccessException;
use MyVendor\BeMart\Be\Final\TrackingNumberUpdated;
use MyVendor\BeMart\Be\Input\UpdateTrackingNumberInput;
use MyVendor\BeMart\Support\Resource\MutationResponseInterface;
use BEAR\Resource\Annotation\JsonSchema;

use function assert;
use function sprintf;
use function urlencode;

/**
 * EC-CUBE doUpdateTrackingNumber — 伝票番号を更新する (Phase 3
 * ALPS-audit remediation).
 *
 *   POST /admin/order/tracking-number
 *
 * Inline single-row update of an order's shipping tracking number,
 * derived from EC-CUBE's `admin_shipping_update_tracking_number` route.
 * ALPS marks it `idempotent`.
 *
 * Failure mapping:
 *   - Invalid CSRF                          → 403
 *   - SemanticVariableException             → 400 (orderNo / trackingNumber)
 *   - UnauthorizedAdminAccessException      → 403 (no admin session)
 *   - OrderNotFoundException                → 404
 */
class TrackingNumber extends ResourceObject
{
    public function __construct(
        private readonly BecomingInterface $becoming,
        private readonly MutationResponseInterface $mutationResponse,
    ) {
    }

    /**
     * ALPS `doUpdateTrackingNumber` に対応する POST 操作。
     * @psalm-taint-source input $orderNo
     * @psalm-taint-source input $trackingNumber
     */
    #[Alps('doUpdateTrackingNumber')]
    #[JsonSchema(schema: 'post-admin-order-tracking-number.json', params: 'post-admin-order-tracking-number.param.json')]
    #[Link(rel: 'goOrder', href: 'page://self/admin/order{?orderNo}', method: 'get')]
    #[Link(rel: 'goOrderMail', href: 'page://self/admin/order/send-mail', method: 'get')]
    #[CsrfToken]
    #[SameOrigin]
    public function onPost(
        string $orderNo,
        string $trackingNumber,
    ): static {
        $final = ($this->becoming)(new UpdateTrackingNumberInput(
            orderNo: $orderNo,
            trackingNumber: $trackingNumber,
        ));

        assert($final instanceof TrackingNumberUpdated);

        ($this->mutationResponse)($this, Code::OK, sprintf('/admin/order?orderNo=%s', urlencode($final->orderNo)));
        $this->headers['Content-Type'] = 'application/json; charset=utf-8';
        $this->body = [
            'status' => 'OK',
            'orderNo' => $final->orderNo,
            'trackingNumber' => $final->trackingNumber,
            'message' => '伝票番号を更新しました。',
        ];

        return $this;
    }
}
