<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Resource\Page\Admin\Template;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Be\Framework\BecomingInterface;
use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use MyVendor\BeMart\Be\Exception\TemplateNotFoundException;
use MyVendor\BeMart\Be\Exception\UnauthorizedAdminAccessException;
use MyVendor\BeMart\Be\Final\AdminTemplateListFetched;
use MyVendor\BeMart\Be\Final\TemplateDownloaded;
use MyVendor\BeMart\Be\Input\DownloadTemplateInput;
use MyVendor\BeMart\Be\Input\GetAdminTemplateListInput;
use BEAR\Resource\Annotation\JsonSchema;

use function assert;

/**
 * EC-CUBE goTemplateList — list-only endpoint (Wave 9). ALPS exposes
 * no other affordances; template upload / activation is Phase 2.
 */
class TemplateList extends ResourceObject
{
    public function __construct(
        private readonly BecomingInterface $becoming,
    ) {
    }

    /** ALPS `goTemplateList` に対応する GET 操作。 */
    #[Alps('goTemplateList')]
    #[JsonSchema(schema: 'get-admin-template-template-list.json')]
    #[Link(rel: 'goTemplateInstall', href: 'page://self/admin/template/template-add', method: 'get')]
    #[Link(rel: 'doSelectTemplate', href: 'page://self/admin/template/template-select', method: 'post')]
    #[Link(rel: 'doDownloadTemplate', href: 'page://self/admin/template/template-list', method: 'post')]
    #[Link(rel: 'doDeleteTemplate', href: 'page://self/admin/template/template-delete', method: 'post')]
    public function onGet(): static
    {
        $final = ($this->becoming)(new GetAdminTemplateListInput());

        assert($final instanceof AdminTemplateListFetched);

        $this->code = Code::OK;
        $this->body = [
            'count' => $final->count,
            'templates' => $final->templates,
        ];

        return $this;
    }

    /** Downloads a template zip (doDownloadTemplate). ALPS unsafe → POST.
     * ALPS `doDownloadTemplate` に対応する POST 操作。
     *
     * @psalm-taint-source input $templateId
     */
    #[Alps('doDownloadTemplate')]
    #[JsonSchema(schema: 'post-admin-template-template-list.json', params: 'post-admin-template-template-list.param.json')]
    #[Link(rel: 'doDeleteTemplate', href: 'page://self/admin/template/template-delete', method: 'post')]
    #[CsrfToken]
    #[SameOrigin]
    public function onPost(string $templateId): static
    {
        $final = ($this->becoming)(new DownloadTemplateInput(templateId: $templateId));

        assert($final instanceof TemplateDownloaded);

        $this->code = Code::OK;
        $this->headers['Content-Type'] = 'application/zip';
        $this->headers['Content-Disposition'] = $final->archive->contentDisposition;
        $this->body = $final->archive->content;

        return $this;
    }
}
