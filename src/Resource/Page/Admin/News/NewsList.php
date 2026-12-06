<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Resource\Page\Admin\News;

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
use MyVendor\BeMart\Be\Final\AdminNewsListFetched;
use MyVendor\BeMart\Be\Final\NewsCreated;
use MyVendor\BeMart\Be\Input\CreateNewsInput;
use MyVendor\BeMart\Be\Input\GetAdminNewsListInput;
use BEAR\Resource\Annotation\JsonSchema;

use function assert;
use function sprintf;
use function urlencode;

/**
 * EC-CUBE goNewsList + doCreateNews — collection endpoint (Wave 9).
 */
#[NoHttpCache]
class NewsList extends ResourceObject
{
    public function __construct(
        private readonly BecomingInterface $becoming,
        private readonly MutationResponseInterface $mutationResponse,
    ) {
    }

    /** ALPS `goNewsList` に対応する GET 操作。 */
    #[Alps('goNewsList')]
    #[JsonSchema(schema: 'get-admin-news-news-list.json')]
    #[Link(rel: 'doCreateNews', href: 'page://self/admin/news/news-list', method: 'post')]
    #[Link(rel: 'goNews', href: 'page://self/admin/news/news', method: 'get')]
    #[Link(rel: 'doUpdateNews', href: 'page://self/admin/news/news', method: 'put')]
    #[Link(rel: 'doDeleteNews', href: 'page://self/admin/news/news', method: 'delete')]
    #[Link(rel: 'doToggleVisible', href: 'page://self/admin/toggle-visible', method: 'put')]
    #[Link(rel: 'goPageList', href: 'page://self/admin/page/page-list')]
    public function onGet(): static
    {
        $final = ($this->becoming)(new GetAdminNewsListInput());

        assert($final instanceof AdminNewsListFetched);

        $this->code = Code::OK;
        $this->body = [
            'count' => $final->count,
            'news' => $final->news,
        ];

        return $this;
    }

    /**
     * ALPS `doCreateNews` に対応する POST 操作。
     * @psalm-taint-source input $newsTitle
     * @psalm-taint-source input $publishDate
     * @psalm-taint-source input $newsDescription
     * @psalm-taint-source input $newsUrl
     * @psalm-taint-source input $linkMethod
     */
    #[Alps('doCreateNews')]
    #[JsonSchema(schema: 'post-admin-news-news-list.json', params: 'post-admin-news-news-list.param.json')]
    #[Link(rel: 'goNewsList', href: 'page://self/admin/news/news-list')]
    #[CsrfToken]
    #[SameOrigin]
    public function onPost(
        string $newsTitle,
        string $publishDate,
        string|null $newsDescription = null,
        string|null $newsUrl = null,
        bool $linkMethod = false,
    ): static {
        $final = ($this->becoming)(new CreateNewsInput(
            newsTitle: $newsTitle,
            publishDate: $publishDate,
            newsDescription: $newsDescription,
            newsUrl: $newsUrl,
            linkMethod: $linkMethod,
        ));

        assert($final instanceof NewsCreated);

        ($this->mutationResponse)($this, Code::CREATED, sprintf('/admin/news/news?newsId=%s', urlencode($final->newsId)));
        $this->body = [
            'newsId' => $final->newsId,
            'newsTitle' => $final->newsTitle,
            'newsDescription' => $final->newsDescription,
            'newsUrl' => $final->newsUrl,
            'publishDate' => $final->publishDate,
            'linkMethod' => $final->linkMethod,
        ];

        return $this;
    }
}
