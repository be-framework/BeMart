<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Resource\Page\Admin\ClassName;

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
use MyVendor\BeMart\Be\Exception\ClassNameNotFoundException;
use MyVendor\BeMart\Be\Exception\UnauthorizedAdminAccessException;
use MyVendor\BeMart\Be\Final\ClassNameDeleted;
use MyVendor\BeMart\Be\Final\ClassNameUpdated;
use MyVendor\BeMart\Be\Input\DeleteClassNameInput;
use MyVendor\BeMart\Be\Input\UpdateClassNameInput;
use BEAR\Resource\Annotation\JsonSchema;

use function assert;

/**
 * EC-CUBE doDeleteClassName — POST to the delete resource of a class name.
 */
class ClassNameDelete extends ResourceObject
{
    public function __construct(
        private readonly BecomingInterface $becoming,
        private readonly MutationResponseInterface $mutationResponse,
    ) {
    }

    /**
     * ALPS `doDeleteClassName` に対応する POST 操作。
     * @psalm-taint-source input $classNameId
     */
    #[Alps('doDeleteClassName')]
    #[JsonSchema(schema: 'post-admin-class-name-class-name-delete.json', params: 'post-admin-class-name-class-name-delete.param.json')]
    #[Link(rel: 'goClassNameList', href: 'page://self/admin/class-name/class-name-list')]
    #[CsrfToken]
    #[SameOrigin]
    #[Purge(uri: 'app://self/product-master')]
    public function onPost(string $classNameId): static
    {
        $final = ($this->becoming)(new DeleteClassNameInput(classNameId: $classNameId));

        assert($final instanceof ClassNameDeleted);

        ($this->mutationResponse)($this, Code::OK, '/admin/class-name/class-name-list');
        $this->body = ['classNameId' => $final->classNameId];

        return $this;
    }
}
