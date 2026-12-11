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
use MyVendor\BeMart\Be\Final\TemplateSelected;
use MyVendor\BeMart\Be\Input\SelectTemplateInput;
use MyVendor\BeMart\Support\Resource\MutationResponseInterface;

use function assert;

/** EC-CUBE doSelectTemplate — POST to the select resource of a template. */
class TemplateSelect extends ResourceObject
{
    public function __construct(
        private readonly BecomingInterface $becoming,
        private readonly MutationResponseInterface $mutationResponse,
    ) {
    }

    /**
     * ALPS `doSelectTemplate` に対応する POST 操作。
     *
     * @psalm-taint-source input $templateId
     */
    #[Alps('doSelectTemplate')]
    #[JsonSchema(schema: 'post-admin-template-template-select.json', params: 'post-admin-template-template-select.param.json')]
    #[Link(rel: 'doDownloadTemplate', href: 'page://self/admin/template/template-list', method: 'post')]
    #[CsrfToken]
    #[SameOrigin]
    public function onPost(string $templateId): static
    {
        $final = ($this->becoming)(new SelectTemplateInput(templateId: $templateId));

        assert($final instanceof TemplateSelected);

        ($this->mutationResponse)($this, Code::OK, '/admin/template/template-list');
        $this->body = [
            'transitionId' => 'doSelectTemplate',
            'templateId' => $final->templateId,
            'message' => 'テンプレートを適用しました。',
        ];

        return $this;
    }
}
