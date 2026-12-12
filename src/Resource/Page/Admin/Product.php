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
use Be\Framework\BecomingInterface;
use MyVendor\BeMart\Be\Final\AdminProductFetched;
use MyVendor\BeMart\Be\Input\GetAdminProductInput;
use MyVendor\BeMart\Form\AdminProductEditForm;
use BEAR\Resource\Annotation\JsonSchema;
use Ray\WebFormModule\FormFactory;

use function assert;
use function sprintf;
use function urlencode;

/**
 * EC-CUBE admin product surface — combines goProduct (admin variant),
 * doCreateProduct in one
 * ResourceObject keyed at `page://self/admin/product`.
 *
 * Method routing:
 *   - onGet    — goProduct (admin variant) → 200 / 403 / 404
 *   - onPost   — doCreateProduct           → 201 / 400 / 403 / 409
 *
 * The customer-facing Product.php (Pilot 1) lives at
 * `page://self/product` — a sibling resource for the consumer path
 * (shallow body, no AUTHZ). This admin resource surfaces the full
 * ProductEntity including the admin-only columns (note, searchWord,
 * productStatus).
 *
 * CSRF: enforced on every state-changing method (POST).
 * The onGet path is read-only and skips CSRF (same convention as
 * AdminCustomer onGet).
 */
class Product extends ResourceObject
{
    public function __construct(
        private readonly BecomingInterface $becoming,
        private readonly ResourceInterface $resource,
        private readonly FormFactory $formFactory,
    ) {
    }

    /**
     * goProduct (admin variant) — fetch full product detail.
     *
     * @psalm-taint-source input $productCode
     */
    #[Alps('goProduct')]
    #[JsonSchema(schema: 'get-admin-product.json', params: 'get-admin-product.param.json')]
    #[Link(rel: 'goProductList', href: 'page://self/admin/product-list')]
    #[Link(rel: 'doUpdateProduct', href: 'page://self/admin/product-update', method: 'post')]
    #[Link(rel: 'doDeleteProduct', href: 'page://self/admin/product-delete', method: 'post')]
    #[Link(rel: 'doCopyProduct', href: 'page://self/admin/product-copy', method: 'post')]
    #[Link(rel: 'goCategory', href: 'page://self/admin/category/category{?categoryId}')]
    #[Link(rel: 'goProductClass', href: 'page://self/admin/product/product-class{?productCode}')]
    public function onGet(string $productCode): static
    {
        $final = ($this->becoming)(new GetAdminProductInput(productCode: $productCode));

        assert($final instanceof AdminProductFetched);

        $form = $this->formFactory->newInstance(AdminProductEditForm::class);
        assert($form instanceof AdminProductEditForm);
        $form->fillValues([
            'productName' => $final->productName,
            'productCode' => $final->productCode,
            'price02' => (string) $final->price02,
            'stock' => $final->stock === null ? '' : (string) $final->stock,
            'productStatus' => (string) $final->productStatus,
            'description' => $final->description ?? '',
            'searchWord' => $final->searchWord ?? '',
            'note' => $final->note ?? '',
        ]);

        $this->code = Code::OK;
        $this->body = [
            'form' => $form,
            'productCode' => $final->productCode,
            'productName' => $final->productName,
            'price02' => $final->price02,
            'stock' => $final->stock,
            'productStatus' => $final->productStatus,
            'description' => $final->description,
            'searchWord' => $final->searchWord,
            'note' => $final->note,
            'mainImage' => $final->imagePath,
            'categoryNames' => $final->categoryNames,
            'tagNames' => $final->tagNames,
            'classNames' => $final->classNames,
            'productStatusOptions' => [
                1 => '公開',
                2 => '非公開',
                3 => '廃止',
            ],
        ];

        return $this;
    }

    /**
     * doCreateProduct — create a new product.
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
    #[Alps('doCreateProduct')]
    #[JsonSchema(schema: 'post-admin-product.json', params: 'post-admin-product.param.json')]
    #[CsrfToken]
    #[SameOrigin]
    public function onPost(
        string $productCode,
        string $productName,
        int $price02,
        int|string|null $stock = null,
        int|null $productStatus = null,
        string|null $description = null,
        string|null $searchWord = null,
        string|null $note = null,
    ): static {
        $created = $this->resource->post('app://self/products', [
            'productCode' => $productCode,
            'productName' => $productName,
            'price02' => $price02,
            'stock' => $stock === '' ? null : $stock,
            'productStatus' => $productStatus,
            'description' => $description,
            'searchWord' => $searchWord,
            'note' => $note,
        ]);

        $this->code = Code::CREATED;
        $this->headers['Location'] = sprintf('/admin/product?productCode=%s', urlencode((string) $created->body['productCode']));
        $this->body = $created->body;

        return $this;
    }
}
