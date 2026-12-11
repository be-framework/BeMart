<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Resource\Page\Admin\Delivery;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use MyVendor\BeMart\Support\Resource\MutationResponseInterface;
use Be\Framework\BecomingInterface;
use MyVendor\BeMart\Be\Final\AdminDeliveryListFetched;
use MyVendor\BeMart\Be\Final\DeliveryUpdated;
use MyVendor\BeMart\Be\Input\GetAdminDeliveryListInput;
use MyVendor\BeMart\Be\Input\UpdateDeliveryInput;
use MyVendor\BeMart\Form\AdminDeliveryForm;
use Ray\WebFormModule\FormFactory;
use BEAR\Resource\Annotation\JsonSchema;

use function assert;
use function sprintf;
use function urlencode;

/**
 * EC-CUBE doUpdateDelivery — single-row endpoint
 * (Wave 9θ).
 *
 *   - GET    → goDeliveryEdit (safe read, admin AUTHZ, Setting/Shop Tier-2)
 *   - POST   → doUpdateDelivery (admin edits a delivery master — idempotent)
 */
class Delivery extends ResourceObject
{
    public function __construct(
        private readonly BecomingInterface $becoming,
        private readonly FormFactory $formFactory,
        private readonly MutationResponseInterface $mutationResponse,
    ) {
    }

    /**
     * EC-CUBE 配送方法設定（編集） — Setting/Shop Tier-2.
     *
     * Thin GET renderer for `Setting/Shop/delivery_edit.twig`. An empty
     * `$deliveryId` renders a blank "new delivery" form; a known id
     * pre-fills the editor; an unknown id is 404. The delivery-master
     * list doubles as the AUTHZ gate — no admin session → 403.
     *
     * @psalm-taint-source input $deliveryId
     */
    #[Alps('doUpdateDelivery')]
    #[JsonSchema(schema: 'get-admin-delivery-delivery.json', params: 'get-admin-delivery-delivery.param.json')]
    #[Link(rel: 'doUpdateDelivery', href: 'page://self/admin/delivery/delivery', method: 'post')]
    #[Link(rel: 'doDeleteDelivery', href: 'page://self/admin/delivery/delivery-delete', method: 'post')]
    public function onGet(string $deliveryId = ''): static
    {
        $final = ($this->becoming)(new GetAdminDeliveryListInput());

        assert($final instanceof AdminDeliveryListFetched);

        $delivery = null;
        foreach ($final->deliveries as $row) {
            if ($row['deliveryId'] === $deliveryId) {
                $delivery = $row;

                break;
            }
        }

        if ($deliveryId !== '' && $delivery === null) {
            $this->code = Code::NOT_FOUND;
            $this->body = ['message' => '指定された配送方法は見つかりませんでした。'];

            return $this;
        }

        $form = $this->formFactory->newInstance(AdminDeliveryForm::class);
        assert($form instanceof AdminDeliveryForm);
        if ($delivery !== null) {
            $form->fillValues([
                'deliveryName' => $delivery['deliveryName'],
                'visible' => $delivery['visible'] ? '1' : null,
            ]);
        }

        $this->code = Code::OK;
        $this->body = [
            'form' => $form,
            'deliveryId' => $deliveryId,
            'delivery' => $delivery,
        ];

        return $this;
    }

    /**
     * ALPS `doUpdateDelivery` に対応する POST 操作。
     * @psalm-taint-source input $deliveryId
     * @psalm-taint-source input $deliveryName
     * @psalm-taint-source input $visible
     */
    #[Alps('doUpdateDelivery')]
    #[JsonSchema(schema: 'post-admin-delivery-delivery.json', params: 'post-admin-delivery-delivery.param.json')]
    #[Link(rel: 'goDeliveryList', href: 'page://self/admin/delivery/delivery-list')]
    #[CsrfToken]
    #[SameOrigin]
    public function onPost(
        string $deliveryId,
        string|null $deliveryName = null,
        bool|null $visible = null,
    ): static {
        $final = ($this->becoming)(new UpdateDeliveryInput(
            deliveryId: $deliveryId,
            deliveryName: $deliveryName,
            visible: $visible,
        ));

        assert($final instanceof DeliveryUpdated);

        ($this->mutationResponse)($this, Code::OK, sprintf('/admin/delivery/delivery?deliveryId=%s', urlencode($final->deliveryId)));
        $this->body = [
            'deliveryId' => $final->deliveryId,
            'deliveryName' => $final->deliveryName,
            'visible' => $final->visible,
        ];

        return $this;
    }
}
