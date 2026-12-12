<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Tests\Story;

use BEAR\AppMeta\Meta;
use BEAR\Dev\Story\AbstractStoryTest;
use BEAR\Dev\Story\StoryResource;
use BEAR\Package\Module\ResourceObjectModule;
use BEAR\Resource\ResourceInterface;
use Koriym\FileUpload\FileUpload;
use MyVendor\BeMart\Module\ObserveModule;
use MyVendor\BeMart\Module\TestModule;
use Override;
use PHPUnit\Framework\Attributes\DataProviderExternal;

use function array_key_exists;
use function dirname;
use function is_string;
use function sprintf;
use function var_export;

/**
 * In-process story test against the golden files
 *
 * @see https://bearsunday.github.io/manuals/1.0/en/test.html#story-test
 */
class ResourceStoryTest extends AbstractStoryTest
{
    /** @var non-empty-string|null */
    protected string|null $customerId = null;

    #[Override]
    protected function newResource(): ResourceInterface
    {
        $meta = new Meta('MyVendor\\BeMart', 'test');
        $module = new StoryModule(new TestModule($meta), $this->customerId);
        $module->install(new ResourceObjectModule($meta->getResourceListGenerator()));

        return new StoryResource($module, ObserveModule::EXTRA_CREDENTIALS);
    }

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

        $this->customerId = StoryModule::CUSTOMER_OF_ROLE[$role];
    }

    /** @param array<string, mixed> $body */
    #[DataProviderExternal(Stories::class, 'forGuests')]
    #[DataProviderExternal(Stories::class, 'forAdmins')]
    #[DataProviderExternal(Stories::class, 'forAdminOrders')]
    #[DataProviderExternal(Stories::class, 'downloads')]
    #[DataProviderExternal(Stories::class, 'forMembers')]
    #[DataProviderExternal(Stories::class, 'forBuyers')]
    public function testFollows(
        string $uri,
        int $code,
        string $path,
        array $body,
        mixed ...$meta,
    ): void {
        unset($meta);
        $this->assertStory($uri, $code, $path, $body);
    }

    /** @param class-string<\Throwable> $exception */
    #[DataProviderExternal(Stories::class, 'unfollowable')]
    public function testRefuses(
        string $uri,
        string $exception,
        mixed ...$meta,
    ): void {
        unset($meta);
        $this->expectException($exception);

        $this->resource()->get($uri);
    }

    /** @param array<string, string> $query */
    #[DataProviderExternal(Stories::class, 'uploads')]
    public function testUploads(
        string $uri,
        array $query,
        string $file,
        int $code,
        string $path,
        mixed ...$meta,
    ): void {
        unset($meta);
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
