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
use Be\Framework\BecomingInterface;
use MyVendor\BeMart\Be\Exception\InsufficientAuthorityException;
use MyVendor\BeMart\Be\Final\MemberDeleted;
use MyVendor\BeMart\Be\Input\DeleteMemberInput;

use function assert;

/**
 * EC-CUBE doDeleteMember — soft-delete (work=0) of an admin member.
 *
 * Idempotent replay returns 200 with `alreadyDeleted=true`. The caller's own
 * account, and any target that outranks the caller, raise
 * {@see InsufficientAuthorityException} → 403.
 */
class MemberDelete extends ResourceObject
{
    public function __construct(
        private readonly BecomingInterface $becoming,
    ) {
    }

    /**
     * @psalm-taint-source input $loginId
     */
    #[Alps('doDeleteMember')]
    #[JsonSchema(schema: 'post-admin-member-delete.json', params: 'post-admin-member-delete.param.json')]
    #[Link(rel: 'goMemberList', href: 'page://self/admin/member-list')]
    #[CsrfToken]
    #[SameOrigin]
    public function onPost(string $loginId, string|null $mode = null): static
    {
        $final = ($this->becoming)(new DeleteMemberInput(loginId: $loginId));

        assert($final instanceof MemberDeleted);

        $browserForm = $mode === 'member_form';
        $this->code = $browserForm ? Code::SEE_OTHER : Code::OK;
        if ($browserForm) {
            $this->headers['Location'] = '/admin/member-list';
        }
        $this->body = [
            'adminId' => $final->adminId,
            'loginId' => $final->loginId,
            'alreadyDeleted' => $final->alreadyDeleted,
            'message' => $final->alreadyDeleted
                ? '指定された管理者は既に削除されています。'
                : '管理者を削除しました。',
        ];

        return $this;
    }
}
