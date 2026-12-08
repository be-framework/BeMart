<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Resource\Page\Admin\Tag;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\RepositoryModule\Annotation\Purge;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use MyVendor\BeMart\Support\Resource\MutationResponseInterface;
use Be\Framework\BecomingInterface;
use MyVendor\BeMart\Be\Exception\TagNotFoundException;
use MyVendor\BeMart\Be\Exception\UnauthorizedAdminAccessException;
use MyVendor\BeMart\Be\Final\TagDeleted;
use MyVendor\BeMart\Be\Input\DeleteTagInput;
use BEAR\Resource\Annotation\JsonSchema;

use function assert;

/**
 * EC-CUBE doDeleteTag — single-row endpoint (Wave 9). ALPS exposes
 * neither doUpdateTag nor goTag — only DELETE.
 */
class Tag extends ResourceObject
{
    public function __construct(
        private readonly BecomingInterface $becoming,
        private readonly MutationResponseInterface $mutationResponse,
    ) {
    }

    /**
     * ALPS `doDeleteTag` に対応する DELETE 操作。
     * @psalm-taint-source input $tagId
     */
    #[Alps('doDeleteTag')]
    #[JsonSchema(schema: 'delete-admin-tag-tag.json', params: 'delete-admin-tag-tag.param.json')]
    #[Link(rel: 'goTagList', href: 'page://self/admin/tag/tag-list')]
    #[CsrfToken]
    #[SameOrigin]
    #[Purge(uri: 'app://self/product-master')]
    public function onDelete(string $tagId): static
    {
        $final = ($this->becoming)(new DeleteTagInput(tagId: $tagId));

        assert($final instanceof TagDeleted);

        ($this->mutationResponse)($this, Code::OK, '/admin/tag/tag-list');
        $this->body = ['tagId' => $final->tagId];

        return $this;
    }
}
