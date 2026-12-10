<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Tests\Story;

use BEAR\Dev\Story\AbstractStoryTest;
use BEAR\Resource\ResourceInterface;
use MyVendor\BeMart\Tests\Fake\Csrf\FakeCsrfToken;
use MyVendor\BeMart\Tests\Support\Hypermedia\WorkflowDbSession;
use Override;
use PHPUnit\Framework\Attributes\DataProviderExternal;

/** Story test on the SQL context */
final class PersistedStoryTest extends AbstractStoryTest
{
    private WorkflowDbSession|null $db = null;

    #[Override]
    protected function setUp(): void
    {
        $this->db = WorkflowDbSession::startForAdmin(StoryModule::ADMIN_ID, FakeCsrfToken::DEFAULT_TOKEN);
    }

    #[Override]
    protected function tearDown(): void
    {
        $this->db?->restore();
        $this->db = null;
    }

    #[Override]
    protected function newResource(): ResourceInterface
    {
        $this->assertNotNull($this->db);

        return $this->db->resource();
    }

    /** @param array<string, mixed> $body */
    #[DataProviderExternal(Stories::class, 'persisted')]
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
}
