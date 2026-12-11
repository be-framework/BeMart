<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Resource\Page\Admin\Template;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Be\Framework\BecomingInterface;
use MyVendor\BeMart\Be\Final\TemplateDeleted;
use MyVendor\BeMart\Be\Input\DeleteTemplateInput;
use MyVendor\BeMart\Support\Resource\MutationResponseInterface;

use function assert;

/** EC-CUBE doDeleteTemplate — POST to the delete resource of a template. */
class TemplateDelete extends ResourceObject
{
    public function __construct(
        private readonly BecomingInterface $becoming,
        private readonly MutationResponseInterface $mutationResponse,
    ) {
    }

    /**
     * ALPS `doDeleteTemplate` に対応する POST 操作。
     *
     * @psalm-taint-source input $templateId
     */
    #[Alps('doDeleteTemplate')]
    #[JsonSchema(schema: 'post-admin-template-template-delete.json', params: 'post-admin-template-template-delete.param.json')]
    #[Link(rel: 'goTemplateList', href: 'page://self/admin/template/template-list', method: 'get')]
    #[CsrfToken]
    #[SameOrigin]
    public function onPost(string $templateId): static
    {
        $final = ($this->becoming)(new DeleteTemplateInput(templateId: $templateId));

        assert($final instanceof TemplateDeleted);

        ($this->mutationResponse)($this, Code::OK, '/admin/template/template-list');
        $this->body = [
            'transitionId' => 'doDeleteTemplate',
            'templateId' => $final->templateId,
            'message' => 'テンプレートを削除しました。',
        ];

        return $this;
    }
}
