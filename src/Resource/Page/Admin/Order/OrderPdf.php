<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Resource\Page\Admin\Order;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use MyVendor\BeMart\Be\Reason\Service\AdminSession;
use MyVendor\BeMart\Form\AdminOrderPdfForm;
use Ray\WebFormModule\FormFactory;
use BEAR\Resource\Annotation\JsonSchema;

use function assert;

/**
 * EC-CUBE 帳票出力 — Order Tier-2 (`admin/Order/order_pdf.twig`).
 *
 *   GET /admin/order/order-pdf?orderNo=…
 *
 * The delivery-note (納品書) PDF options screen: the admin sets a
 * title / greeting / note / print date, then submits to the PDF
 * exporter. The actual PDF generation lives at the sibling
 * {@see ExportOrderPdf} resource (a Phase 2 stub that streams
 * `application/pdf`); this resource is the options FORM only.
 *
 * AUTHZ is a direct admin-session check (Pattern B — this GET serves
 * the form shell, no Be transition is invoked); a non-admin firewall
 * is refused with 403. The options form renders blank so the page is
 * faithful with empty JSON-backed fake storage.
 */
#[NoHttpCache]
class OrderPdf extends ResourceObject
{
    public function __construct(
        private readonly AdminSession $adminSession,
        private readonly FormFactory $formFactory,
    ) {
    }

    /**
     * ALPS `goOrderPdf` に対応する GET 操作。
     * @psalm-taint-source input $orderNo
     */
    #[Alps('goOrderPdf')]
    #[JsonSchema(schema: 'get-admin-order-order-pdf.json', params: 'get-admin-order-order-pdf.param.json')]
    #[Link(rel: 'goExportOrderPdf', href: 'page://self/admin/order/export-order-pdf{?orderNo}', method: 'get')]
    #[Link(rel: 'goOrderList', href: 'page://self/admin/order-list')]
    public function onGet(string $orderNo = ''): static
    {
        if ($this->adminSession->adminId === null) {
            $this->code = Code::FORBIDDEN;
            $this->body = ['message' => 'この操作には管理者ログインが必要です。'];

            return $this;
        }

        $form = $this->formFactory->newInstance(AdminOrderPdfForm::class);
        assert($form instanceof AdminOrderPdfForm);
        $form->fillValues([
            'title' => '納品書',
            'message1' => 'お買い上げありがとうございます。',
            'message2' => '下記の内容にて納品させていただきます。',
            'message3' => 'ご確認くださいますようお願いいたします。',
            'note1' => '', 'note2' => '', 'note3' => '',
            'issue_date' => '',
        ]);

        $this->code = Code::OK;
        $this->body = [
            'form' => $form,
            'orderNo' => $orderNo,
        ];

        return $this;
    }
}
