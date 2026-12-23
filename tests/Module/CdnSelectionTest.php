<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Tests\Module;

use BEAR\AppMeta\Meta;
use BEAR\QueryRepository\Cdn\FastlyCacheControlHeaderSetter;
use BEAR\QueryRepository\Cdn\FastlyCachePurger;
use BEAR\QueryRepository\CdnCacheControlHeaderSetterInterface;
use BEAR\QueryRepository\PurgerInterface;
use Fastly\Api\PurgeApi;
use GuzzleHttp\Client;
use MyVendor\BeMart\Module\AppModule;
use MyVendor\BeMart\Module\IncompleteFastlyConfigException;
use MyVendor\BeMart\Module\ProdModule;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use Ray\Di\Injector;
use Ray\Di\InjectorInterface;
use ReflectionProperty;

use function putenv;

/** Each case runs in its own process: ProdModule reads the environment while it is configured. */
final class CdnSelectionTest extends TestCase
{
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testBothFastlyVariablesSelectTheFastlyCdn(): void
    {
        putenv(ProdModule::FASTLY_API_KEY_ENV . '=dummy-key');
        putenv(ProdModule::FASTLY_SERVICE_ID_ENV . '=dummy-service');

        $injector = $this->prodInjector();

        self::assertInstanceOf(FastlyCachePurger::class, $injector->getInstance(PurgerInterface::class));
        self::assertInstanceOf(FastlyCacheControlHeaderSetter::class, $injector->getInstance(CdnCacheControlHeaderSetterInterface::class));
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testThePurgeCallHasATimeout(): void
    {
        putenv(ProdModule::FASTLY_API_KEY_ENV . '=dummy-key');
        putenv(ProdModule::FASTLY_SERVICE_ID_ENV . '=dummy-service');

        $api = $this->prodInjector()->getInstance(PurgeApi::class);
        $client = (new ReflectionProperty($api, 'client'))->getValue($api);
        self::assertInstanceOf(Client::class, $client);
        $config = (new ReflectionProperty($client, 'config'))->getValue($client);

        self::assertSame(5, $config['timeout']);
        self::assertSame(2, $config['connect_timeout']);
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testWithoutFastlyVariablesNothingIsSentToFastly(): void
    {
        putenv(ProdModule::FASTLY_API_KEY_ENV);
        putenv(ProdModule::FASTLY_SERVICE_ID_ENV);

        self::assertNotInstanceOf(FastlyCachePurger::class, $this->prodInjector()->getInstance(PurgerInterface::class));
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testAKeyWithoutAServiceIdRefusesToBoot(): void
    {
        putenv(ProdModule::FASTLY_API_KEY_ENV . '=dummy-key');
        putenv(ProdModule::FASTLY_SERVICE_ID_ENV);

        $this->expectException(IncompleteFastlyConfigException::class);
        $this->expectExceptionMessage(ProdModule::FASTLY_SERVICE_ID_ENV);
        $this->prodInjector();
    }

    private function prodInjector(): InjectorInterface
    {
        putenv(ProdModule::ALLOWED_ORIGIN_ENV . '=https://shop.example');

        return new Injector(new ProdModule(new AppModule(new Meta('MyVendor\\BeMart', 'prod-app'))));
    }
}
