<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Tests\Http;

use BEAR\Resource\Code;
use MyVendor\BeMart\Tests\Support\LocalServerHost;
use PHPUnit\Framework\TestCase;

use function dirname;

/** The front controller itself: which visitor gets a session, and which response a shared cache may keep. */
final class HttpPageSessionTest extends TestCase
{
    private HttpResource $resource;

    protected function setUp(): void
    {
        $this->resource = new HttpResource(
            LocalServerHost::for(self::class)->host,
            dirname(__DIR__, 2) . '/public/page.php',
            __DIR__ . '/log/page-session.log',
        );
    }

    public function testAnonymousVisitorOfAPublicPageGetsNoSession(): void
    {
        foreach (['page://self/', 'page://self/help/about'] as $uri) {
            $ro = $this->resource->get($uri);

            $this->assertSame(Code::OK, $ro->code, $ro->toString());
            $this->assertArrayNotHasKey('Set-Cookie', $ro->headers, $uri);
            $this->assertStringNotContainsString('private', $ro->headers['Cache-Control'] ?? '', $uri);
            $this->assertStringNotContainsString('no-store', $ro->headers['Cache-Control'] ?? '', $uri);
        }
    }

    public function testResponseThatReplacesAnExpiredSessionCookieIsPrivate(): void
    {
        $context = stream_context_create(['http' => ['header' => 'Cookie: ECCUBE=expiredsessionid']]);

        $stream = fopen(sprintf('http://%s/', LocalServerHost::for(self::class)->host), 'r', false, $context);
        $this->assertIsResource($stream);
        $headers = implode("\n", (array) stream_get_meta_data($stream)['wrapper_data']) . "\n";
        fclose($stream);

        $this->assertStringContainsString('Set-Cookie: ECCUBE=', $headers);
        $this->assertStringContainsString("Cache-Control: private, no-store\n", $headers);
        $this->assertStringNotContainsString('CDN-Cache-Control', $headers);
    }

    public function testCartStartsASessionAndIsNotCached(): void
    {
        $ro = $this->resource->get('page://self/cart');

        $this->assertSame(Code::OK, $ro->code, $ro->toString());
        $this->assertStringStartsWith('ECCUBE=', $ro->headers['Set-Cookie'] ?? '');
        $this->assertStringContainsString('no-store', $ro->headers['Cache-Control']);
    }

    public function testResponseWithoutItsOwnPolicyIsPrivate(): void
    {
        $ro = $this->resource->get('page://self/mypage');

        $this->assertSame(Code::UNAUTHORIZED, $ro->code, $ro->toString());
        $this->assertSame('private, no-store', $ro->headers['Cache-Control']);
    }
}
