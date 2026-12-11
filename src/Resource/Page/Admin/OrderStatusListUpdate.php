<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Resource\Page\Admin;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use MyVendor\BeMart\Be\Reason\Service\AdminSession;
use MyVendor\BeMart\Support\Resource\MutationResponseInterface;

use function count;

/**
 * EC-CUBE doUpdateOrderStatusList — settings-side status list update.
 *
 * Separate from {@see OrderStatus::onPost()}, which updates one order's
 * workflow status. The settings screen submits the master-list shape; this
 * returns the accepted payload count without persisting master data.
 */
class OrderStatusListUpdate extends ResourceObject
{
    public function __construct(
        private readonly AdminSession $adminSession,
        private readonly MutationResponseInterface $mutationResponse,
    ) {
    }

    /**
     * @param array<array-key, mixed> $orderStatuses
     *
     * @psalm-taint-source input $orderStatuses
     * @psalm-taint-source input $orderStatusRows
     */
    #[Alps('doUpdateOrderStatusList')]
    #[JsonSchema(schema: 'post-admin-order-status-list-update.json', params: 'post-admin-order-status-list-update.param.json')]
    #[CsrfToken]
    #[SameOrigin]
    public function onPost(
        array $orderStatuses = [],
        string|null $orderStatusRows = null,
    ): static {
        if ($this->adminSession->adminId === null) {
            $this->code = Code::FORBIDDEN;
            $this->body = ['message' => 'この操作には管理者ログインが必要です。'];

            return $this;
        }

        ($this->mutationResponse)($this, Code::OK, '/admin/order-status');
        $this->body = [
            'transitionId' => 'doUpdateOrderStatusList',
            'count' => count($orderStatuses),
            'orderStatusRows' => $orderStatusRows,
            'message' => '対応状況一覧更新Resourceへ到達しました。',
        ];

        return $this;
    }
}
