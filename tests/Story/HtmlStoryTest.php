<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Tests\Story;

use BEAR\Dev\Http\HttpResource;
use BEAR\Dev\Story\AbstractStoryTest;
use BEAR\Resource\ResourceInterface;
use Override;
use PHPUnit\Framework\Attributes\DataProviderExternal;

use function array_key_exists;
use function dirname;
use function is_string;
use function sprintf;
use function var_export;

/** Story test over HTTP on the HTML app */
final class HtmlStoryTest extends AbstractStoryTest
{
    /** @var non-empty-string|null */
    private string|null $customerId = null;

    private bool $admin = false;

    #[Override]
    protected function setUp(): void
    {
        $role = $this->providedData()['notes']['role'] ?? null;
        if ($role === null) {
            return;
        }

        if (! is_string($role) || ! array_key_exists($role, StoryModule::CUSTOMER_OF_ROLE)) {
            self::fail(sprintf('Unknown role %s; use a role of StoryModule::CUSTOMER_OF_ROLE', var_export($role, true)));
        }

        $this->admin = $role === '管理者';
        $this->customerId = StoryModule::CUSTOMER_OF_ROLE[$role];
    }

    #[Override]
    protected function newResource(): ResourceInterface
    {
        $http = dirname(__DIR__) . '/Http';

        $headers = ['Sec-Fetch-Site' => 'same-origin'];
        if ($this->customerId !== null) {
            $headers['X-BeMart-Test-Customer-Id'] = $this->customerId;
        } else {
            $headers['X-BeMart-Test-Guest'] = '1';
        }

        if ($this->admin) {
            $headers['X-BeMart-Test-Admin'] = '1';
        }

        return HttpResource::create($http . '/index.php', $this->storyLog($http . '/log/html'), $headers);
    }

    /** @param array<string, mixed> $body */
    #[DataProviderExternal(Stories::class, 'forGuests')]
    #[DataProviderExternal(Stories::class, 'forMembers')]
    #[DataProviderExternal(Stories::class, 'forBuyers')]
    #[DataProviderExternal(Stories::class, 'forAdmins')]
    #[DataProviderExternal(Stories::class, 'forAdminOrders')]
    public function testFollows(
        string $uri,
        int $code,
        string $path,
        array $body,
        mixed ...$meta,
    ): void {
        unset($body, $meta);
        $this->assertStory($uri, $code, $path);
    }
}
