<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Resource\Page\Admin\News;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Be\Framework\BecomingInterface;
use MyVendor\BeMart\Be\Final\NewsDeleted;
use MyVendor\BeMart\Be\Input\DeleteNewsInput;
use MyVendor\BeMart\Support\Resource\MutationResponseInterface;

use function assert;

/** EC-CUBE doDeleteNews — POST to the delete resource of a news. */
class NewsDelete extends ResourceObject
{
    public function __construct(
        private readonly BecomingInterface $becoming,
        private readonly MutationResponseInterface $mutationResponse,
    ) {
    }

    /**
     * ALPS `doDeleteNews` に対応する POST 操作。
     * @psalm-taint-source input $newsId
     */
    #[Alps('doDeleteNews')]
    #[JsonSchema(schema: 'post-admin-news-news-delete.json', params: 'post-admin-news-news-delete.param.json')]
    #[Link(rel: 'goNewsList', href: 'page://self/admin/news/news-list')]
    #[Link(rel: 'goPageList', href: 'page://self/admin/page/page-list')]
    #[CsrfToken]
    #[SameOrigin]
    public function onPost(string $newsId): static
    {
        $final = ($this->becoming)(new DeleteNewsInput(newsId: $newsId));

        assert($final instanceof NewsDeleted);

        ($this->mutationResponse)($this, Code::OK, '/admin/news/news-list');
        $this->body = ['newsId' => $final->newsId];

        return $this;
    }
}
