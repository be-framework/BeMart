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
use MyVendor\BeMart\Be\Final\CalendarHolidayDeleted;
use MyVendor\BeMart\Be\Input\DeleteCalendarHolidayInput;
use MyVendor\BeMart\Be\Reason\Service\AdminSession;
use MyVendor\BeMart\Support\Resource\MutationResponseInterface;

use function assert;

/**
 * EC-CUBE doDeleteCalendarHoliday — admin removes one holiday of the shop calendar.
 */
class CalendarHolidayDelete extends ResourceObject
{
    public function __construct(
        private readonly BecomingInterface $becoming,
        private readonly AdminSession $adminSession,
        private readonly MutationResponseInterface $mutationResponse,
    ) {
    }

    /**
     * EC-CUBE doDeleteCalendarHoliday.
     *
     * @psalm-taint-source input $calendarId
     */
    #[Alps('doDeleteCalendarHoliday')]
    #[JsonSchema(schema: 'post-admin-calendar-holiday-delete.json', params: 'post-admin-calendar-holiday-delete.param.json')]
    #[Link(rel: 'goCalendar', href: 'page://self/admin/calendar')]
    #[CsrfToken]
    #[SameOrigin]
    public function onPost(string|int|null $calendarId = null): static
    {
        if ($this->adminSession->adminId === null) {
            $this->code = Code::FORBIDDEN;
            $this->body = ['message' => 'この操作には管理者ログインが必要です。'];

            return $this;
        }

        $final = ($this->becoming)(new DeleteCalendarHolidayInput(calendarId: (string) $calendarId));

        assert($final instanceof CalendarHolidayDeleted);

        ($this->mutationResponse)($this, Code::OK, '/admin/calendar');
        $this->body = [
            'transitionId' => 'doDeleteCalendarHoliday',
            'calendarId' => $final->calendarId,
            'message' => '休日を削除しました。',
        ];

        return $this;
    }
}
