<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Resource\Page\Admin\Block;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Be\Framework\BecomingInterface;
use MyVendor\BeMart\Be\Final\BlockDeleted;
use MyVendor\BeMart\Be\Input\DeleteBlockInput;
use MyVendor\BeMart\Support\Resource\MutationResponseInterface;

use function assert;

/** EC-CUBE doDeleteBlock — POST to the delete resource of a block. */
class BlockDelete extends ResourceObject
{
    public function __construct(
        private readonly BecomingInterface $becoming,
        private readonly MutationResponseInterface $mutationResponse,
    ) {
    }

    /**
     * ALPS `doDeleteBlock` に対応する POST 操作。
     * @psalm-taint-source input $blockId
     */
    #[Alps('doDeleteBlock')]
    #[JsonSchema(schema: 'post-admin-block-block-delete.json', params: 'post-admin-block-block-delete.param.json')]
    #[Link(rel: 'goBlockList', href: 'page://self/admin/block/block-list')]
    #[Link(rel: 'goLayoutList', href: 'page://self/admin/layout/layout-list')]
    #[CsrfToken]
    #[SameOrigin]
    public function onPost(string $blockId): static
    {
        $final = ($this->becoming)(new DeleteBlockInput(blockId: $blockId));

        assert($final instanceof BlockDeleted);

        ($this->mutationResponse)($this, Code::OK, '/admin/block/block-list');
        $this->body = ['blockId' => $final->blockId];

        return $this;
    }
}
