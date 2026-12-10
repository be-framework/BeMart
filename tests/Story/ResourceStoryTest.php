<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Tests\Story;

use BEAR\AppMeta\Meta;
use BEAR\Dev\Story\AbstractStoryTest;
use BEAR\Dev\Story\StoryResource;
use BEAR\Resource\ResourceInterface;
use Koriym\FileUpload\FileUpload;
use MyVendor\BeMart\Module\ObserveModule;
use MyVendor\BeMart\Module\TestModule;
use Override;
use PHPUnit\Framework\Attributes\DataProviderExternal;

use function dirname;

/**
 * Follows each story in-process and compares its semantic log tree with tests/Story/golden.
 *
 * On mismatch or missing golden, the actual tree is saved under var/tmp/story-received/; review it and promote with
 * `composer story:accept`.
 */
class ResourceStoryTest extends AbstractStoryTest
{
    /** @var non-empty-string|null */
    protected string|null $customerId = null;

    #[Override]
    protected function newResource(): ResourceInterface
    {
        return new StoryResource(
            new StoryModule(new TestModule(new Meta('MyVendor\\BeMart', 'test')), $this->customerId),
            ObserveModule::EXTRA_CREDENTIALS,
        );
    }

    /**
     * @param array<string, mixed> $body
     * @param string|list<string>  $flow
     */
    #[DataProviderExternal(Stories::class, 'forGuests')]
    #[DataProviderExternal(Stories::class, 'forAdmins')]
    public function testFollows(
        string $uri,
        int $code,
        string $path,
        array $body,
        string|array $flow = [],
        string $alps = '',
    ): void {
        unset($flow, $alps);
        $this->assertStory($uri, $code, $path, $body);
    }

    /**
     * @param array<string, mixed> $body
     * @param string|list<string>  $flow
     */
    #[DataProviderExternal(Stories::class, 'forAdminOrders')]
    public function testFollowsAdminOrders(
        string $uri,
        int $code,
        string $path,
        array $body,
        string|array $flow = [],
        string $alps = '',
    ): void {
        unset($flow, $alps);
        $this->assertStory($uri, $code, $path, $body);
    }

    /**
     * @param array<string, mixed> $body
     * @param string|list<string>  $flow
     */
    #[DataProviderExternal(Stories::class, 'forMembers')]
    public function testFollowsAsMember(
        string $uri,
        int $code,
        string $path,
        array $body,
        string|array $flow = [],
        string $alps = '',
    ): void {
        unset($flow, $alps);
        $this->signIn(StoryModule::MEMBER_ID);
        $this->assertStory($uri, $code, $path, $body);
    }

    /**
     * @param array<string, mixed> $body
     * @param string|list<string>  $flow
     */
    #[DataProviderExternal(Stories::class, 'forBuyers')]
    public function testFollowsAsBuyer(
        string $uri,
        int $code,
        string $path,
        array $body,
        string|array $flow = [],
        string $alps = '',
    ): void {
        unset($flow, $alps);
        $this->signIn(StoryModule::BUYER_ID);
        $this->assertStory($uri, $code, $path, $body);
    }

    /**
     * @param class-string<\Throwable> $exception
     * @param string|list<string>      $flow
     */
    #[DataProviderExternal(Stories::class, 'unfollowable')]
    public function testRefuses(
        string $uri,
        string $exception,
        string|array $flow = [],
        string $alps = '',
    ): void {
        unset($flow, $alps);
        $this->expectException($exception);

        $this->resource()->get($uri);
    }

    /**
     * @param array<string, string> $query
     * @param string|list<string>   $flow
     */
    #[DataProviderExternal(Stories::class, 'uploads')]
    public function testUploads(
        string $uri,
        array $query,
        string $file,
        int $code,
        string $path,
        string|array $flow = [],
        string $alps = '',
    ): void {
        unset($flow, $alps);
        $ro = $this->resource()->post($uri, $query + ['file' => FileUpload::fromFile(dirname(__DIR__, 2) . '/' . $file)]);
        $this->assertEnd($ro, $code, $path);
        $this->assertIsArray($ro->body);
    }

    /** @param non-empty-string|null $customerId */
    protected function signIn(string|null $customerId): void
    {
        $this->customerId = $customerId;
        $this->resetResource();
    }
}
