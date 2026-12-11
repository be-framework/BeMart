<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Tests\Story;

use Be\Framework\Becoming;
use Be\Framework\BecomingInterface;
use MyVendor\BeMart\Be\Reason\Fake\Service\FakeAdminSession;
use MyVendor\BeMart\Be\Reason\Fake\Service\FakeClock;
use MyVendor\BeMart\Be\Reason\Fake\Service\FakeInquiryTicketIssuer;
use MyVendor\BeMart\Be\Reason\Fake\Service\FakeOrderNoIssuer;
use MyVendor\BeMart\Be\Reason\Fake\Service\FakeSession;
use MyVendor\BeMart\Be\Reason\Service\AdminSession;
use MyVendor\BeMart\Be\Reason\Service\ClockInterface;
use MyVendor\BeMart\Be\Reason\Service\CustomerSession;
use MyVendor\BeMart\Be\Reason\Service\InquiryTicketIssuerInterface;
use MyVendor\BeMart\Be\Reason\Query\FavoriteStorageInterface;
use MyVendor\BeMart\Be\Reason\Service\OrderNoIssuerInterface;
use MyVendor\BeMart\Tests\Support\HttpStoryFavoriteStorage;
use Override;
use Ray\Di\AbstractModule;

/** Story bindings */
final class StoryModule extends AbstractModule
{
    public const string ADMIN_ID = 'ad000000000000000000000000000001';
    public const string MEMBER_ID = '0123456789abcdef0123456789abcdef';
    public const string BUYER_ID = 'customer-001';

    /** @var array<non-empty-string, non-empty-string|null> */
    public const array CUSTOMER_OF_ROLE = [
        'ログインしていない客' => null,
        '管理者' => null,
        'ログインした会員' => self::MEMBER_ID,
        '注文したことのある会員' => self::BUYER_ID,
    ];

    public function __construct(
        AbstractModule $module,
        private readonly string|null $customerId = null,
    ) {
        parent::__construct($module);
    }

    #[Override]
    protected function configure(): void
    {
        // TestModule's DevBecoming flushes the logger after each becoming, which would split a story's tree.
        $this->bind(BecomingInterface::class)->to(Becoming::class);
        $this->bind(CustomerSession::class)->toInstance(new FakeSession($this->customerId));
        // Every customer has sample-001 as a favorite, as in the HTTP runners
        $this->bind(FavoriteStorageInterface::class)->to(HttpStoryFavoriteStorage::class);
        $this->bind(AdminSession::class)->toInstance(new FakeAdminSession(self::ADMIN_ID));
        // Fixed time and numbering, so a run reproduces its golden
        $this->bind(ClockInterface::class)->to(FakeClock::class);
        $this->bind(OrderNoIssuerInterface::class)->to(FakeOrderNoIssuer::class);
        $this->bind(InquiryTicketIssuerInterface::class)->to(FakeInquiryTicketIssuer::class);
    }
}
