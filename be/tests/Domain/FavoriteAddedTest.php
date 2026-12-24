<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Be\Tests\Domain;

use BEAR\AppMeta\Meta;
use Be\Framework\BecomingInterface;
use MyVendor\BeMart\Be\Exception\ProductNotFoundException;
use MyVendor\BeMart\Be\Final\FavoriteAdded;
use MyVendor\BeMart\Be\Input\AddFavoriteInput;
use MyVendor\BeMart\Be\Reason\Fake\Query\SessionFavoriteStorage;
use MyVendor\BeMart\Be\Reason\Fake\Service\FakeSession;
use MyVendor\BeMart\Be\Reason\Query\FavoriteStorageInterface;
use MyVendor\BeMart\Be\Reason\Service\CustomerSession;
use MyVendor\BeMart\Module\TestModule;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Ray\Di\AbstractModule;
use Ray\Di\Injector;
use Ray\Di\Scope;

final class FavoriteAddedTest extends TestCase
{
    private const CUSTOMER_ID = 'favorite-add-customer';

    private BecomingInterface $becoming;
    private FavoriteStorageInterface $favorites;

    protected function setUp(): void
    {
        $module = new TestModule(new Meta('MyVendor\\BeMart', 'test'));
        $module->override(new class (new FakeSession(self::CUSTOMER_ID)) extends AbstractModule {
            public function __construct(private readonly FakeSession $session)
            {
                parent::__construct();
            }

            protected function configure(): void
            {
                $this->bind(CustomerSession::class)->toInstance($this->session);
                // The query fixtures ignore writes; this one keeps them.
                $this->bind(FavoriteStorageInterface::class)->to(SessionFavoriteStorage::class)->in(Scope::SINGLETON);
            }
        });
        $injector = new Injector($module, dirname(__DIR__, 2) . '/var/tmp/test');
        $this->becoming = $injector->getInstance(BecomingInterface::class);
        $this->favorites = $injector->getInstance(FavoriteStorageInterface::class);
    }

    public function testProductOnSaleIsAdded(): void
    {
        $final = ($this->becoming)(new AddFavoriteInput(productCode: 'sample-001'));

        $this->assertInstanceOf(FavoriteAdded::class, $final);
        $this->assertSame('sample-001', $final->productCode);
        $this->assertTrue($this->favorites->exists(self::CUSTOMER_ID, 'sample-001')->exists);
    }

    #[TestWith(['admin-hidden-001'])]
    #[TestWith(['admin-withdrawn-001'])]
    public function testProductNotOnSaleIsNotFound(string $productCode): void
    {
        try {
            ($this->becoming)(new AddFavoriteInput(productCode: $productCode));
            $this->fail('A product that is not on sale was accepted');
        } catch (ProductNotFoundException) {
            $this->assertFalse($this->favorites->exists(self::CUSTOMER_ID, $productCode)->exists);
        }
    }
}
