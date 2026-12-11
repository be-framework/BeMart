<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Resource\Page\Admin\Category;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\RepositoryModule\Annotation\Purge;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use MyVendor\BeMart\Support\Resource\MutationResponseInterface;
use Be\Framework\BecomingInterface;
use Be\Framework\Exception\SemanticVariableException;
use MyVendor\BeMart\Be\Exception\CategoryNotFoundException;
use MyVendor\BeMart\Be\Exception\UnauthorizedAdminAccessException;
use MyVendor\BeMart\Be\Final\AdminCategoryFetched;
use MyVendor\BeMart\Be\Final\CategoryDeleted;
use MyVendor\BeMart\Be\Final\CategoryUpdated;
use MyVendor\BeMart\Be\Input\DeleteCategoryInput;
use MyVendor\BeMart\Be\Input\GetAdminCategoryInput;
use MyVendor\BeMart\Be\Input\UpdateCategoryInput;
use BEAR\Resource\Annotation\JsonSchema;

use function assert;
use function sprintf;
use function urlencode;

/**
 * EC-CUBE doDeleteCategory — POST to the delete resource of a category.
 */
class CategoryDelete extends ResourceObject
{
    public function __construct(
        private readonly BecomingInterface $becoming,
        private readonly MutationResponseInterface $mutationResponse,
    ) {
    }

    /**
     * ALPS `doDeleteCategory` に対応する POST 操作。
     * @psalm-taint-source input $categoryId
     */
    #[Alps('doDeleteCategory')]
    #[JsonSchema(schema: 'post-admin-category-category-delete.json', params: 'post-admin-category-category-delete.param.json')]
    #[Link(rel: 'goCategoryList', href: 'page://self/admin/category/category-list')]
    #[CsrfToken]
    #[SameOrigin]
    #[Purge(uri: 'app://self/product-master')]
    public function onPost(string $categoryId): static
    {
        $final = ($this->becoming)(new DeleteCategoryInput(categoryId: $categoryId));

        assert($final instanceof CategoryDeleted);

        ($this->mutationResponse)($this, Code::OK, '/admin/category/category-list');
        $this->body = [
            'categoryId' => $final->categoryId,
        ];

        return $this;
    }
}
