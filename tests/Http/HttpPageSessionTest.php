<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Tests\Http;

use BEAR\Resource\Code;
use MyVendor\BeMart\Tests\Support\LocalServerHost;
use PDO;
use PHPUnit\Framework\TestCase;

use function dirname;

/** The front controller itself: which visitor gets a session, and which response a shared cache may keep. */
final class HttpPageSessionTest extends TestCase
{
    private const PRODUCT_CODE = 'http-page-session-001';

    private HttpResource $resource;

    protected function setUp(): void
    {
        $this->resource = new HttpResource(
            LocalServerHost::for(self::class)->host,
            dirname(__DIR__, 2) . '/public/page.php',
            __DIR__ . '/log/page-session.log',
        );
        $this->deleteProduct();
        $pdo = $this->pdo();
        $pdo->exec(
            'INSERT INTO dtb_product (product_status_id, name, create_date, update_date, discriminator_type) '
            . "VALUES (1, 'HttpPageSessionTest fixture', NOW(), NOW(), 'product')",
        );
        $pdo->exec(sprintf(
            'INSERT INTO dtb_product_class (product_id, sale_type_id, product_code, price02, stock, stock_unlimited, visible, create_date, update_date, discriminator_type) '
            . "VALUES (%d, 1, '%s', 1000, 50, 0, 1, NOW(), NOW(), 'productclass')",
            (int) $pdo->lastInsertId(),
            self::PRODUCT_CODE,
        ));
    }

    protected function tearDown(): void
    {
        $this->deleteProduct();
    }

    public function testAnonymousVisitorOfAPublicPageGetsNoSession(): void
    {
        foreach (['page://self/', 'page://self/help/about', 'page://self/products', 'page://self/product?productCode=' . self::PRODUCT_CODE] as $uri) {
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

    private function deleteProduct(): void
    {
        $pdo = $this->pdo();
        $pdo->exec(sprintf("DELETE FROM dtb_product_class WHERE product_code = '%s'", self::PRODUCT_CODE));
        $pdo->exec("DELETE FROM dtb_product WHERE name = 'HttpPageSessionTest fixture'");
    }

    private function pdo(): PDO
    {
        $databaseUrl = $_SERVER['DATABASE_URL'] ?? $_ENV['DATABASE_URL'] ?? null;
        if (! is_string($databaseUrl) || $databaseUrl === '') {
            self::markTestSkipped('DATABASE_URL is not set');
        }

        $parts = (array) parse_url($databaseUrl);
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $parts['host'] ?? '127.0.0.1',
            $parts['port'] ?? 3306,
            trim($parts['path'] ?? '', '/'),
        );

        return new PDO($dsn, $parts['user'] ?? '', $parts['pass'] ?? '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    }
}
