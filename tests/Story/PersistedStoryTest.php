<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Tests\Story;

use BEAR\Dev\Story\AbstractStoryTest;
use BEAR\Resource\ResourceInterface;
use MyVendor\BeMart\Tests\Fake\Csrf\FakeCsrfToken;
use MyVendor\BeMart\Tests\Support\Hypermedia\WorkflowDbSession;
use Override;
use PHPUnit\Framework\Attributes\DataProviderExternal;

/**
 * Follows the stories that read back what they wrote, on the SQL context inside a rolled-back transaction.
 *
 * Needs the MySQL that tests/Hypermedia uses; the tree is not compared, as the ids the database assigns change per run.
 */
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

    /**
     * @param array<string, mixed> $body
     * @param string|list<string>  $flow
     */
    #[DataProviderExternal(LinkStories::class, 'persisted')]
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
}
