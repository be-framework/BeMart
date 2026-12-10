<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Tests\Story;

use BEAR\Dev\Http\HttpResource;
use BEAR\Resource\Code;
use BEAR\Resource\Exception\ParameterException;
use BEAR\Resource\ResourceInterface;
use Override;
use PHPUnit\Framework\Attributes\DataProviderExternal;

use function dirname;

/**
 * Follows the same stories as ResourceStoryTest over HTTP on the Fake HAL app with an admin signed in,
 * from the links the representations carry, as the customer of the row's role (a guest without one).
 */
final class HttpStoryTest extends ResourceStoryTest
{
    #[Override]
    protected function newResource(): ResourceInterface
    {
        $headers = ['Sec-Fetch-Site' => 'same-origin'];
        if ($this->customerId !== null) {
            $headers['X-BeMart-Test-Customer-Id'] = $this->customerId;
        }

        $http = dirname(__DIR__) . '/Http';

        return HttpResource::create($http . '/story-json-index.php', $this->storyLog($http . '/log/http'), $headers);
    }

    /** @param class-string<\Throwable> $exception */
    #[Override]
    #[DataProviderExternal(Stories::class, 'unfollowable')]
    public function testRefuses(
        string $uri,
        string $exception,
        mixed ...$meta,
    ): void {
        if ($exception === ParameterException::class) {
            unset($meta);
            // The server answers a request it cannot invoke with 400 instead of throwing to the client
            $this->assertSame(Code::BAD_REQUEST, $this->resource()->get($uri)->code);

            return;
        }

        parent::testRefuses($uri, $exception, ...$meta);
    }

    /** No guest row ends differently signed in as the buyer; the order history opens to a signed-in customer only */
    public function testRunsAsGuestUnlessSignedIn(): void
    {
        $this->assertSame(Code::UNAUTHORIZED, $this->resource()->get('page://self/mypage/order-history')->code);
        $this->signIn(StoryModule::BUYER_ID);
        $this->assertSame(Code::OK, $this->resource()->get('page://self/mypage/order-history')->code);
    }
}
