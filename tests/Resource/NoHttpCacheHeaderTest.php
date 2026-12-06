<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Tests\Resource;

use BEAR\Resource\ResourceInterface;
use MyVendor\BeMart\Be\Reason\Fake\Service\FakeAdminSession;
use MyVendor\BeMart\Be\Reason\Fake\Service\FakeSession;
use MyVendor\BeMart\Be\Reason\Service\AdminSession;
use MyVendor\BeMart\Be\Reason\Service\CustomerSession;
use MyVendor\BeMart\Injector;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Ray\Di\AbstractModule;

use function str_contains;

/** A page that reads the session or carries a CSRF token must tell shared caches not to keep it */
final class NoHttpCacheHeaderTest extends TestCase
{
    private ResourceInterface $resource;

    protected function setUp(): void
    {
        $injector = Injector::getOverrideInstance('cli-fake-hal-app', new class extends AbstractModule {
            protected function configure(): void
            {
                $this->bind(AdminSession::class)->toInstance(new FakeAdminSession('ad000000000000000000000000000001'));
                $session = new FakeSession('0123456789abcdef0123456789abcdef');
                $this->bind(FakeSession::class)->toInstance($session);
                $this->bind(CustomerSession::class)->toInstance($session);
            }
        });
        $this->resource = $injector->getInstance(ResourceInterface::class);
    }

    /** @return array<string, array{string}> */
    public static function privatePages(): array
    {
        return [
            'admin top' => ['page://self/admin/index'],
            'admin product edit' => ['page://self/admin/product?productCode=admin-active-001'],
            'admin base info' => ['page://self/admin/base-info'],
            'cart' => ['page://self/cart'],
            'mypage' => ['page://self/mypage'],
            'login' => ['page://self/login'],
            'product detail with its CSRF token' => ['page://self/product?productCode=sample-001'],
        ];
    }

    #[DataProvider('privatePages')]
    public function testAPrivatePageIsNeverStoredByASharedCache(string $uri): void
    {
        $cacheControl = $this->resource->get($uri)->headers['Cache-Control'] ?? '';

        self::assertStringContainsString('no-store', $cacheControl);
        self::assertStringContainsString('private', $cacheControl);
    }

    /** @return array<string, array{string}> */
    public static function sharedPages(): array
    {
        return [
            'top' => ['page://self/index'],
            'trade law' => ['page://self/help/trade-law'],
            'product corpus' => ['app://self/products'],
        ];
    }

    #[DataProvider('sharedPages')]
    public function testASharedPageIsNotMarkedNoStore(string $uri): void
    {
        self::assertFalse(str_contains($this->resource->get($uri)->headers['Cache-Control'] ?? '', 'no-store'));
    }
}
