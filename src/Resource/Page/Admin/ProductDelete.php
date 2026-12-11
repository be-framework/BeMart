<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Resource\Page\Admin;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use MyVendor\BeMart\Support\Resource\MutationResponseInterface;
use BEAR\Resource\Annotation\JsonSchema;


/**
 * EC-CUBE doDeleteProduct — POST to the delete resource of a product.
 */
class ProductDelete extends ResourceObject
{
    public function __construct(
        private readonly MutationResponseInterface $mutationResponse,
        private readonly ResourceInterface $resource,
    ) {
    }

    /**
     * doDeleteProduct — soft-delete (status=3). Idempotent replay
     * surfaces `alreadyDeleted=true`.
     *
     * @psalm-taint-source input $productCode
     */
    #[Alps('doDeleteProduct')]
    #[JsonSchema(schema: 'post-admin-product-delete.json', params: 'post-admin-product-delete.param.json')]
    #[CsrfToken]
    #[SameOrigin]
    public function onPost(
        string $productCode,
    ): static {
        $deleted = $this->resource->delete('app://self/product', ['productCode' => $productCode]);

        ($this->mutationResponse)($this, Code::OK, '/admin/product-list');
        $this->body = $deleted->body;
        $this->body['message'] = $deleted->body['alreadyDeleted']
            ? '指定された商品は既に削除されています。'
            : '商品を削除しました。';

        return $this;
    }
}
