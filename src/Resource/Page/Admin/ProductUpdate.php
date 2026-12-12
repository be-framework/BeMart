<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Resource\Page\Admin;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use BEAR\Resource\Annotation\JsonSchema;

use function sprintf;
use function urlencode;

/**
 * EC-CUBE doUpdateProduct — POST to the update resource of a product.
 */
class ProductUpdate extends ResourceObject
{
    public function __construct(
        private readonly ResourceInterface $resource,
    ) {
    }

    /**
     * doUpdateProduct — edit an existing product (partial overwrite).
     *
     * @psalm-taint-source input $productCode
     * @psalm-taint-source input $productName
     * @psalm-taint-source input $price02
     * @psalm-taint-source input $stock
     * @psalm-taint-source input $productStatus
     * @psalm-taint-source input $description
     * @psalm-taint-source input $searchWord
     * @psalm-taint-source input $note
     */
    #[Alps('doUpdateProduct')]
    #[JsonSchema(schema: 'post-admin-product-update.json', params: 'post-admin-product-update.param.json')]
    #[Link(rel: 'goProductList', href: 'page://self/products')]
    #[CsrfToken]
    #[SameOrigin]
    public function onPost(
        string $productCode,
        string|null $productName = null,
        int|null $price02 = null,
        int|string|null $stock = null,
        int|null $productStatus = null,
        string|null $description = null,
        string|null $searchWord = null,
        string|null $note = null,
    ): static {
        $updated = $this->resource->put('app://self/product', [
            'productCode' => $productCode,
            'productName' => $productName,
            'price02' => $price02,
            'stock' => $stock === '' ? null : $stock,
            'productStatus' => $productStatus,
            'description' => $description,
            'searchWord' => $searchWord,
            'note' => $note,
        ]);

        $this->code = Code::SEE_OTHER;
        $this->headers['Location'] = sprintf('/admin/product?productCode=%s', urlencode((string) $updated->body['productCode']));
        $this->body = $updated->body;

        return $this;
    }
}
