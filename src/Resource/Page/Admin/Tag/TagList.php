<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Resource\Page\Admin\Tag;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use MyVendor\BeMart\Support\Resource\MutationResponseInterface;
use Be\Framework\BecomingInterface;
use Be\Framework\Exception\SemanticVariableException;
use MyVendor\BeMart\Be\Exception\UnauthorizedAdminAccessException;
use MyVendor\BeMart\Be\Final\AdminTagListFetched;
use MyVendor\BeMart\Be\Final\TagCreated;
use MyVendor\BeMart\Be\Input\CreateTagInput;
use MyVendor\BeMart\Be\Input\GetAdminTagListInput;
use MyVendor\BeMart\Form\AdminTagForm;
use Ray\WebFormModule\FormFactory;
use BEAR\Resource\Annotation\JsonSchema;

use function assert;

/**
 * EC-CUBE goTagList + doCreateTag — collection endpoint (Wave 9).
 */
#[NoHttpCache]
class TagList extends ResourceObject
{
    public function __construct(
        private readonly BecomingInterface $becoming,
        private readonly FormFactory $formFactory,
        private readonly MutationResponseInterface $mutationResponse,
    ) {
    }

    /** ALPS `goTagList` に対応する GET 操作。 */
    #[Alps('goTagList')]
    #[JsonSchema(schema: 'get-admin-tag-tag-list.json')]
    #[Link(rel: 'doCreateTag', href: 'page://self/admin/tag/tag-list', method: 'post')]
    #[Link(rel: 'doDeleteTag', href: 'page://self/admin/tag/tag', method: 'delete')]
    #[Link(rel: 'doSortNoMove', href: 'page://self/admin/sort-no-move', method: 'put')]
    public function onGet(): static
    {
        $final = ($this->becoming)(new GetAdminTagListInput());

        assert($final instanceof AdminTagListFetched);

        $this->code = Code::OK;
        $this->body = [
            'count' => $final->count,
            'tags' => $final->tags,
        ];
        // Phase 3: an empty AdminTagForm for the HTML list page to render
        // the inline-create input via `{{ form.input('name') }}`. JSON
        // contexts ignore `body.form`; the resource tests assert key-wise
        // on body and are unaffected.
        $this->body['form'] = $this->formFactory->newInstance(AdminTagForm::class);

        return $this;
    }

    /**
     * ALPS `doCreateTag` に対応する POST 操作。
     * @psalm-taint-source input $tagName
     */
    #[Alps('doCreateTag')]
    #[JsonSchema(schema: 'post-admin-tag-tag-list.json', params: 'post-admin-tag-tag-list.param.json')]
    #[Link(rel: 'goTagList', href: 'page://self/admin/tag/tag-list')]
    #[CsrfToken]
    #[SameOrigin]
    public function onPost(string $tagName): static
    {
        $final = ($this->becoming)(new CreateTagInput(tagName: $tagName));

        assert($final instanceof TagCreated);

        ($this->mutationResponse)($this, Code::CREATED, '/admin/tag/tag-list');
        $this->body = [
            'tagId' => $final->tagId,
            'tagName' => $final->tagName,
        ];

        return $this;
    }
}
