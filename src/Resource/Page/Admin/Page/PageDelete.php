<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Resource\Page\Admin\Page;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Be\Framework\BecomingInterface;
use MyVendor\BeMart\Be\Final\PageDeleted;
use MyVendor\BeMart\Be\Input\DeletePageInput;
use MyVendor\BeMart\Support\Resource\MutationResponseInterface;

use function assert;

/** EC-CUBE doDeletePage — POST to the delete resource of a page. */
class PageDelete extends ResourceObject
{
    public function __construct(
        private readonly BecomingInterface $becoming,
        private readonly MutationResponseInterface $mutationResponse,
    ) {
    }

    /**
     * ALPS `doDeletePage` に対応する POST 操作。
     * @psalm-taint-source input $pageId
     */
    #[Alps('doDeletePage')]
    #[JsonSchema(schema: 'post-admin-page-page-delete.json', params: 'post-admin-page-page-delete.param.json')]
    #[Link(rel: 'goPageList', href: 'page://self/admin/page/page-list')]
    #[Link(rel: 'goBlockList', href: 'page://self/admin/block/block-list')]
    #[CsrfToken]
    #[SameOrigin]
    public function onPost(string $pageId): static
    {
        $final = ($this->becoming)(new DeletePageInput(pageId: $pageId));

        assert($final instanceof PageDeleted);

        ($this->mutationResponse)($this, Code::OK, '/admin/page/page-list');
        $this->body = ['pageId' => $final->pageId];

        return $this;
    }
}
