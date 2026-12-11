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
use Be\Framework\Exception\SemanticVariableException;
use MyVendor\BeMart\Be\Exception\LoginIdFormatException;
use MyVendor\BeMart\Be\Exception\MemberNameFormatException;
use MyVendor\BeMart\Be\Final\MemberFetched;
use MyVendor\BeMart\Be\Final\MemberUpdated;
use MyVendor\BeMart\Be\Input\GetMemberInput;
use MyVendor\BeMart\Be\Input\UpdateMemberInput;
use MyVendor\BeMart\Form\AdminMemberForm;
use Ray\WebFormModule\FormFactory;

use function assert;
use function sprintf;
use function trim;
use function urlencode;

/**
 * EC-CUBE doUpdateMember — edits the `name` of an admin member (idempotent).
 *
 * A rejected browser form (`mode=member_form`) renders the member edit page
 * with the field error.
 */
class MemberUpdate extends ResourceObject
{
    public function __construct(
        private readonly BecomingInterface $becoming,
        private readonly FormFactory $formFactory,
    ) {
    }

    /**
     * Edits `name` only. The other admin fields (authority, work,
     * passwordHash) have their own dedicated transitions. EC-CUBE 4.3
     * dtb_member has no email column, so no mailAddress field is accepted.
     *
     * @psalm-taint-source input $loginId
     * @psalm-taint-source input $name
     */
    #[Alps('doUpdateMember')]
    #[JsonSchema(schema: 'post-admin-member-update.json', params: 'post-admin-member-update.param.json')]
    #[Link(rel: 'goMember', href: 'page://self/admin/member', method: 'get')]
    #[CsrfToken]
    #[SameOrigin]
    public function onPost(
        string $loginId,
        string|null $name = null,
        string|null $mode = null,
    ): static {
        $browserForm = $mode === 'member_form';
        if ($browserForm && trim((string) $name) === '') {
            return $this->rejectForm($loginId, (string) $name, 'name', '入力してください。');
        }

        try {
            $final = ($this->becoming)(new UpdateMemberInput(
                loginId: $loginId,
                name: $name,
            ));
        } catch (SemanticVariableException $e) {
            if (! $browserForm) {
                throw $e;
            }

            $exception = $e->getErrors()->exceptions[0] ?? null;
            $field = match (true) {
                $exception instanceof LoginIdFormatException => 'loginId',
                $exception instanceof MemberNameFormatException => 'name',
                default => 'name',
            };

            return $this->rejectForm(
                $loginId,
                (string) $name,
                $field,
                $e->getErrors()->getMessages('ja')[0] ?? '入力内容を確認してください。',
            );
        }

        assert($final instanceof MemberUpdated);

        $this->code = Code::SEE_OTHER;
        $this->headers['Location'] = sprintf('/admin/member?loginId=%s', urlencode($final->loginId));
        $this->body = [
            'adminId' => $final->adminId,
            'loginId' => $final->loginId,
            'name' => $final->name,
            'authority' => $final->authority,
            'work' => $final->work,
            'sortNo' => $final->sortNo,
        ];

        return $this;
    }

    private function rejectForm(string $loginId, string $name, string $field, string $message): static
    {
        $stored = ($this->becoming)(new GetMemberInput(loginId: $loginId));
        assert($stored instanceof MemberFetched);

        $form = $this->formFactory->newInstance(AdminMemberForm::class);
        assert($form instanceof AdminMemberForm);
        $form->fillValues(['loginId' => $loginId, 'name' => $name]);
        $form->setDomainError($field, $message);

        $this->code = Code::BAD_REQUEST;
        $this->body = [
            'adminId' => $stored->adminId,
            'loginId' => $stored->loginId,
            'name' => $name,
            'authority' => $stored->authority,
            'work' => $stored->work,
            'sortNo' => $stored->sortNo,
            'message' => $message,
            'errors' => [$field => $message],
            'form' => $form,
        ];

        return $this;
    }
}
