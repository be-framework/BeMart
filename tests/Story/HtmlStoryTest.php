<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Tests\Story;

use BEAR\Dev\Http\HttpResource;
use BEAR\Dev\Story\AbstractStoryTest;
use BEAR\Resource\ResourceInterface;
use Override;
use PHPUnit\Framework\Attributes\DataProviderExternal;

use function dirname;

/**
 * Follows the guest stories over HTTP on the Fake HTML app, from the links and forms the pages carry.
 *
 * The admin stories are not followed here: this app has no admin signed in, and the admin forms send PUT and DELETE
 * as a POST with `_method`, which the client refuses.
 */
final class HtmlStoryTest extends AbstractStoryTest
{
    #[Override]
    protected function newResource(): ResourceInterface
    {
        $http = dirname(__DIR__) . '/Http';

        return HttpResource::create(
            $http . '/index.php',
            $this->storyLog($http . '/log/html'),
            ['Sec-Fetch-Site' => 'same-origin'],
        );
    }

    /**
     * @param array<string, mixed> $body
     * @param string|list<string>  $flow
     */
    #[DataProviderExternal(LinkStories::class, 'forGuests')]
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
