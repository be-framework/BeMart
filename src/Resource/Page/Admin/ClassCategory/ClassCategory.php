<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Resource\Page\Admin\ClassCategory;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use MyVendor\BeMart\Support\Resource\MutationResponseInterface;
use Be\Framework\BecomingInterface;
use Be\Framework\Exception\SemanticVariableException;
use MyVendor\BeMart\Be\Exception\ClassCategoryNotFoundException;
use MyVendor\BeMart\Be\Exception\UnauthorizedAdminAccessException;
use MyVendor\BeMart\Be\Final\ClassCategoryDeleted;
use MyVendor\BeMart\Be\Final\ClassCategoryUpdated;
use MyVendor\BeMart\Be\Input\DeleteClassCategoryInput;
use MyVendor\BeMart\Be\Input\UpdateClassCategoryInput;
use BEAR\Resource\Annotation\JsonSchema;

use function assert;
use function sprintf;
use function urlencode;

/**
 * EC-CUBE doUpdateClassCategory — POST renames a value (idempotent).
 * Removal is {@see ClassCategoryDelete}.
 */
class ClassCategory extends ResourceObject
{
    public function __construct(
        private readonly BecomingInterface $becoming,
        private readonly MutationResponseInterface $mutationResponse,
    ) {
    }

    /**
     * ALPS `doUpdateClassCategory` に対応する POST 操作。
     * @psalm-taint-source input $classCategoryId
     * @psalm-taint-source input $classCategoryName
     */
    #[Alps('doUpdateClassCategory')]
    #[JsonSchema(schema: 'post-admin-class-category-class-category.json', params: 'post-admin-class-category-class-category.param.json')]
    #[Link(rel: 'goClassCategoryList', href: 'page://self/admin/class-category/class-category-list')]
    #[CsrfToken]
    #[SameOrigin]
    public function onPost(
        string $classCategoryId,
        string|null $classCategoryName = null,
    ): static {
        $final = ($this->becoming)(new UpdateClassCategoryInput(
            classCategoryId: $classCategoryId,
            classCategoryName: $classCategoryName,
        ));

        assert($final instanceof ClassCategoryUpdated);

        ($this->mutationResponse)(
            $this,
            Code::OK,
            sprintf(
                '/admin/class-category/class-category-list?classNameId=%s',
                urlencode($final->classNameId),
            ),
        );
        $this->body = [
            'classCategoryId' => $final->classCategoryId,
            'classNameId' => $final->classNameId,
            'name' => $final->name,
        ];

        return $this;
    }
}
