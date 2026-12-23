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

/** A page that shows one person's data must tell shared caches not to keep it; an admin page that shows none is left alone */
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
            'admin customer' => ['page://self/admin/customer?email=alice%40example.com'],
            'admin order' => ['page://self/admin/order?orderNo=order-001'],
            'cart' => ['page://self/cart'],
            'mypage' => ['page://self/mypage'],
            'login' => ['page://self/login'],
            'shopping' => ['page://self/shopping'],
            'customer profile' => ['app://self/customer/profile?customerId=0123456789abcdef0123456789abcdef'],
            'order header' => ['app://self/order/header'],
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
            'product detail' => ['page://self/product?productCode=sample-001'],
            'product list' => ['page://self/products'],
            'product corpus' => ['app://self/products'],
            'product rows' => ['app://self/product/rows'],
            'admin top' => ['page://self/admin/index'],
            'admin base info' => ['page://self/admin/base-info'],
        ];
    }

    #[DataProvider('sharedPages')]
    public function testASharedPageIsNotMarkedNoStore(string $uri): void
    {
        self::assertFalse(str_contains($this->resource->get($uri)->headers['Cache-Control'] ?? '', 'no-store'));
    }
}
