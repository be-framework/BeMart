<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Tests\Story;

use BEAR\Dev\Http\HttpResource;
use BEAR\Dev\Story\AbstractStoryTest;
use BEAR\Resource\ResourceInterface;
use Override;
use PHPUnit\Framework\Attributes\DataProviderExternal;

use function dirname;

/** Story test over HTTP on the HTML app */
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

    /** @param array<string, mixed> $body */
    #[DataProviderExternal(Stories::class, 'forGuests')]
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
