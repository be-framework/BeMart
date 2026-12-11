<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Resource\Page\Admin;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use MyVendor\BeMart\Be\Reason\Query\MailTemplateStorageInterface;
use MyVendor\BeMart\Be\Reason\Service\AdminSession;
use MyVendor\BeMart\Support\Resource\MutationResponseInterface;

/**
 * EC-CUBE doDeleteMailTemplate — POST to the delete resource of a mail template.
 *
 * The mail-template master still needs a full file-backed delete in
 * a later adapter pass.
 */
class MailTemplateDelete extends ResourceObject
{
    public function __construct(
        private readonly AdminSession $adminSession,
        private readonly MailTemplateStorageInterface $mailTemplates,
        private readonly MutationResponseInterface $mutationResponse,
    ) {
    }

    /**
     * ALPS `doDeleteMailTemplate` に対応する POST 操作。
     *
     * @psalm-taint-source input $mailTemplateId
     */
    #[Alps('doDeleteMailTemplate')]
    #[JsonSchema(schema: 'post-admin-mail-template-delete.json', params: 'post-admin-mail-template-delete.param.json')]
    #[Link(rel: 'goMailTemplateList', href: 'page://self/admin/mail-template', method: 'get')]
    #[CsrfToken]
    #[SameOrigin]
    public function onPost(int $mailTemplateId): static
    {
        if ($this->adminSession->adminId === null) {
            $this->code = Code::FORBIDDEN;
            $this->body = ['message' => 'この操作には管理者ログインが必要です。'];

            return $this;
        }

        $template = $this->mailTemplates->item($mailTemplateId);
        if ($template === null) {
            $this->code = Code::NOT_FOUND;
            $this->body = ['message' => 'メールテンプレートが見つかりませんでした。'];

            return $this;
        }

        $this->mailTemplates->delete($mailTemplateId);
        $this->code = Code::OK;
        $this->body = [
            'transitionId' => 'doDeleteMailTemplate',
            'mailTemplateId' => $template->mailTemplateId,
            'mailTemplateName' => $template->mailTemplateName,
            'mailTemplateFileName' => $template->mailTemplateFileName,
            'message' => 'メールテンプレート削除Resourceへ到達しました。',
        ];
        ($this->mutationResponse)($this, Code::OK, '/admin/mail-template');

        return $this;
    }
}
