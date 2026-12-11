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
 * EC-CUBE doDeleteTag — POST to the delete resource of a tag.
 */
class TagDelete extends ResourceObject
{
    public function __construct(
        private readonly BecomingInterface $becoming,
        private readonly MutationResponseInterface $mutationResponse,
    ) {
    }

    /**
     * ALPS `doDeleteTag` に対応する POST 操作。
     * @psalm-taint-source input $tagId
     */
    #[Alps('doDeleteTag')]
    #[JsonSchema(schema: 'post-admin-tag-tag-delete.json', params: 'post-admin-tag-tag-delete.param.json')]
    #[Link(rel: 'goTagList', href: 'page://self/admin/tag/tag-list')]
    #[CsrfToken]
    #[SameOrigin]
    #[Purge(uri: 'app://self/product-master')]
    public function onPost(string $tagId): static
    {
        $final = ($this->becoming)(new DeleteTagInput(tagId: $tagId));

        assert($final instanceof TagDeleted);

        ($this->mutationResponse)($this, Code::OK, '/admin/tag/tag-list');
        $this->body = ['tagId' => $final->tagId];

        return $this;
    }
}
