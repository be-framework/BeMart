<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Module;

use BEAR\Package\AbstractAppModule;
use BEAR\Package\Module\AppMetaModule;
use BEAR\Package\PackageModule;
use BEAR\Resource\Module\JsonSchemaModule;
use BEAR\Resource\ResourceObject;
use BEAR\Sunday\Extension\Transfer\TransferInterface;
use Be\Framework\Module\BeModule;
use MyVendor\BeMart\Auth\AdminLoginChallengeInterface;
use MyVendor\BeMart\Auth\AdminSessionWriterInterface;
use MyVendor\BeMart\Auth\CartSessionPrefixInterface;
use MyVendor\BeMart\Auth\CustomerSessionWriterInterface;
use MyVendor\BeMart\Auth\HtmlAdminLoginChallengeAdapter;
use MyVendor\BeMart\Auth\SessionStarterInterface;
use MyVendor\BeMart\Auth\SessionStarterCsrfStore;
use MyVendor\BeMart\Auth\NullSessionStarter;
use MyVendor\BeMart\Auth\NoopAdminSessionWriter;
use MyVendor\BeMart\Auth\NoopCartSessionPrefix;
use MyVendor\BeMart\Auth\NoopCustomerSessionWriter;
use MyVendor\BeMart\Be\Reason\Provider\AddressIdProvider;
use MyVendor\BeMart\Be\Reason\Provider\AdminIdProvider;
use MyVendor\BeMart\Be\Reason\Provider\BlockIdProvider;
use MyVendor\BeMart\Be\Reason\Provider\CategoryIdProvider;
use MyVendor\BeMart\Be\Reason\Provider\CalendarHolidayIdProvider;
use MyVendor\BeMart\Be\Reason\Provider\ClassCategoryIdProvider;
use MyVendor\BeMart\Be\Reason\Provider\ClassNameIdProvider;
use MyVendor\BeMart\Be\Reason\Provider\CustomerIdProvider;
use MyVendor\BeMart\Be\Reason\Provider\DeliveryIdProvider;
use MyVendor\BeMart\Be\Reason\Provider\NewsIdProvider;
use MyVendor\BeMart\Be\Reason\Provider\PageIdProvider;
use MyVendor\BeMart\Be\Reason\Provider\PaymentMethodAdminIdProvider;
use MyVendor\BeMart\Be\Reason\Provider\ProductClassRegisterIdProvider;
use MyVendor\BeMart\Be\Reason\Provider\ResetKeyProvider;
use MyVendor\BeMart\Be\Reason\Provider\TagIdProvider;
use MyVendor\BeMart\Be\Reason\Provider\TaxRuleIdProvider;
use MyVendor\BeMart\Be\Reason\Query\AdminMasterRegistry;
use MyVendor\BeMart\Be\Reason\Query\AdminMasterRegistryInterface;
use MyVendor\BeMart\Be\Reason\Query\Factory\AdminFactory;
use MyVendor\BeMart\Be\Reason\Query\Factory\CartFactory;
use MyVendor\BeMart\Be\Reason\Query\Factory\CustomerFactory;
use MyVendor\BeMart\Be\Reason\Query\Factory\FinalizedOrderFactory;
use MyVendor\BeMart\Be\Reason\Query\Factory\LoginHistoryFactory;
use MyVendor\BeMart\Be\Reason\Query\Factory\OrderFactory;
use MyVendor\BeMart\Be\Reason\Query\Factory\OrderHistoryFactory;
use MyVendor\BeMart\Be\Reason\Query\Factory\OrderItemFactory;
use MyVendor\BeMart\Be\Reason\Query\Factory\ProductClassFactory;
use MyVendor\BeMart\Be\Reason\Query\Factory\ProductFactory;
use MyVendor\BeMart\Be\Reason\Query\Factory\TemplateFactory;
use MyVendor\BeMart\Be\Reason\Service\ClockInterface;
use MyVendor\BeMart\Be\Reason\Service\CustomerInitialPointInterface;
use MyVendor\BeMart\Be\Reason\Service\InquiryTicketIssuerInterface;
use MyVendor\BeMart\Be\Reason\Service\OrderNoIssuerInterface;
use MyVendor\BeMart\Be\Reason\Service\RandomOrderNoIssuer;
use MyVendor\BeMart\Be\Reason\Service\SystemClock;
use MyVendor\BeMart\Be\Reason\Service\UniqidInquiryTicketIssuer;
use MyVendor\BeMart\Be\Reason\Service\DefaultPaymentMethodFactory;
use MyVendor\BeMart\Be\Reason\Service\DefaultPurchaseFlow;
use MyVendor\BeMart\Be\Reason\Service\FixedCustomerInitialPoint;
use MyVendor\BeMart\Be\Reason\Service\InventoryAllocatorInterface;
use MyVendor\BeMart\Be\Reason\Service\MailerInterface;
use MyVendor\BeMart\Be\Reason\Service\CacheClearerInterface;
use MyVendor\BeMart\Be\Reason\Service\ClassCsvCompatibilityInterface;
use MyVendor\BeMart\Be\Reason\Service\ClientIpInterface;
use MyVendor\BeMart\Be\Reason\Service\CustomizeAssetWriterInterface;
use MyVendor\BeMart\Be\Reason\Service\MaintenanceModeInterface;
use MyVendor\BeMart\Be\Reason\Service\MasterDataWriterInterface;
use MyVendor\BeMart\Be\Reason\Service\NativePasswordHasher;
use MyVendor\BeMart\Be\Reason\Service\NoopInventoryAllocator;
use MyVendor\BeMart\Be\Reason\Service\NoopMailer;
use MyVendor\BeMart\Be\Reason\Service\NoopPaymentGateway;
use MyVendor\BeMart\Be\Reason\Service\OrderPdfCompatibilityInterface;
use MyVendor\BeMart\Be\Reason\Service\PasswordHasherInterface;
use MyVendor\BeMart\Be\Reason\Service\PaymentGatewayInterface;
use MyVendor\BeMart\Be\Reason\Service\PaymentMethodFactoryInterface;
use MyVendor\BeMart\Be\Reason\Service\PreOrderClaimInterface;
use MyVendor\BeMart\Be\Reason\Service\PurchaseFlowInterface;
use MyVendor\BeMart\Be\Reason\Service\SqlPreOrderClaim;
use MyVendor\BeMart\Be\Reason\Service\SecurityConfigWriterInterface;
use MyVendor\BeMart\Be\Reason\Service\TemplateCompatibilityInterface;
use MyVendor\BeMart\Be\Reason\Service\TwoFactorAuthInterface;
use MyVendor\BeMart\Compatibility\Eccube\EccubeCacheClearer;
use MyVendor\BeMart\Compatibility\Eccube\EccubeClassCsvCompatibility;
use MyVendor\BeMart\Compatibility\Eccube\EccubeClientIp;
use MyVendor\BeMart\Compatibility\Eccube\EccubeCustomizeAssetWriter;
use MyVendor\BeMart\Compatibility\Eccube\EccubeMaintenanceMode;
use MyVendor\BeMart\Compatibility\Eccube\EccubeMasterDataWriter;
use MyVendor\BeMart\Compatibility\Eccube\EccubeSecurityConfigWriter;
use MyVendor\BeMart\Compatibility\Eccube\EccubeTemplateCompatibility;
use MyVendor\BeMart\Compatibility\Eccube\EccubeTwoFactorAuth;
use MyVendor\BeMart\Compatibility\Eccube\OrderPdfCompatibilityService;
use MyVendor\BeMart\DataLoader\StockLoader;
use BEAR\Csrf\CsrfModule;
use BEAR\QueryRepository\AppSurrogateKeyModule;
use BEAR\Csrf\CsrfStoreInterface;
use MyVendor\BeMart\Provide\Transfer\ApiDownloadContentTypePolicy;
use MyVendor\BeMart\Provide\Transfer\DownloadContentTypePolicyInterface;
use MyVendor\BeMart\Provide\Transfer\DownloadResponder;
use MyVendor\BeMart\Support\Resource\AdminLoginFormSubmissionInterface;
use MyVendor\BeMart\Support\Resource\ApiMutationResponse;
use MyVendor\BeMart\Support\Resource\ExplicitAdminLoginFormSubmission;
use MyVendor\BeMart\Support\Resource\MutationResponseInterface;
use Ray\Di\Scope;
use Ray\WebFormModule\FormFactory;

/**
 * Shared application module.
 *
 * This module is intentionally production-neutral: it installs BEAR/Be
 * framework infrastructure and bindings that are valid in every context, but
 * it does not bind Fake Reasons, dev logging, sessions, CSRF adapters, or SQL.
 * Context modules compose those concerns explicitly.
 */
final class AppModule extends AbstractAppModule
{
    /** @var list<class-string> */
    private const REASON_PROVIDERS = [
        AddressIdProvider::class,
        AdminIdProvider::class,
        BlockIdProvider::class,
        CalendarHolidayIdProvider::class,
        CategoryIdProvider::class,
        ClassCategoryIdProvider::class,
        ClassNameIdProvider::class,
        CustomerIdProvider::class,
        DeliveryIdProvider::class,
        NewsIdProvider::class,
        PageIdProvider::class,
        PaymentMethodAdminIdProvider::class,
        ProductClassRegisterIdProvider::class,
        ResetKeyProvider::class,
        TagIdProvider::class,
        TaxRuleIdProvider::class,
    ];

    /** @var list<class-string> */
    private const MEDIA_QUERY_FACTORIES = [
        AdminFactory::class,
        CartFactory::class,
        CustomerFactory::class,
        FinalizedOrderFactory::class,
        LoginHistoryFactory::class,
        OrderFactory::class,
        OrderHistoryFactory::class,
        OrderItemFactory::class,
        ProductClassFactory::class,
        ProductFactory::class,
        TemplateFactory::class,
    ];

    protected function configure(): void
    {
        $this->install(new PackageModule());
        $this->install(new AppSurrogateKeyModule('bemart'));
        $this->override(new AppErrorModule());
        $this->override(new CanonicalResourceRouterModule());
        $this->bind(ApiDownloadContentTypePolicy::class);
        // #[Link(dataLoader:)] asks the injector for the class by name, which a compiled injector answers only when bound
        $this->bind(StockLoader::class);
        $this->bind(DownloadContentTypePolicyInterface::class)->to(ApiDownloadContentTypePolicy::class);
        $this->bind(TransferInterface::class)->to(DownloadResponder::class);
        $this->bind(MutationResponseInterface::class)->to(ApiMutationResponse::class);
        $this->bind(AdminLoginFormSubmissionInterface::class)->to(ExplicitAdminLoginFormSubmission::class);
        // PackageModule does not bind @AppName by itself; BEAR\Package\Module
        // factory normally overrides it. Install explicitly so tests can use
        // `new Injector(new *Module(...))` without the factory.
        $this->override(new AppMetaModule($this->appMeta));

        // Admin ログ表示 viewer reads this FIXED application-log path. It is
        // pinned in the module rather than resolved from the per-context
        // `logDir` — loading this (production-neutral) module IS the context
        // choice, so the module simply states where its log lives. A prod
        // context module may override it with the deployment's log location.
        $this->bind()->annotatedWith('adminLogPath')->toInstance(
            $this->appMeta->appDir . '/var/log/bemart.json',
        );

        // Runtime-marker files (customize assets, active template) are keyed
        // by DATABASE_URL so HTTP/browser readback shares state across
        // requests. Non-SQL contexts get an empty default; the SQL context
        // module overrides it with the actual URL.
        $this->bind()->annotatedWith('databaseUrl')->toInstance('');

        $this->install(
            new JsonSchemaModule(
                $this->appMeta->appDir . '/var/json_schema',
                $this->appMeta->appDir . '/var/json_validate',
            ),
        );

        // The wire field stays `csrfToken`: every template and the admin JS submit
        // it under that name. The same-origin gate is off by default; a context that
        // knows the canonical origin (ProdModule, a test harness) installs
        // AllowedOriginModule to turn it on. See docs/methodology/csrf-protection.md.
        $this->install(CsrfModule::withoutSameOriginCheck(tokenField: 'csrfToken'));
        // One store for every context: the bundled SessionCsrfStore calls session_start() itself.
        // HtmlModule and EccubeModule swap the starter for the cookie one; CLI keeps the null starter.
        $this->bind(SessionStarterInterface::class)->to(NullSessionStarter::class);
        $this->bind(CsrfStoreInterface::class)->to(SessionStarterCsrfStore::class)->in(Scope::SINGLETON);

        // Be Framework: BecomingInterface, SemanticLogger, semantic validator,
        // Been provider. Dev/Test contexts override logging with DevLoggingModule;
        // prod keeps BeModule's plain Becoming/SemanticLogger bindings.
        $this->install(new BeModule('MyVendor\\BeMart\\Be\\Semantic'));

        $this->bind(PasswordHasherInterface::class)->to(NativePasswordHasher::class);
        $this->bind(HtmlAdminLoginChallengeAdapter::class);
        $this->bind(AdminLoginChallengeInterface::class)->to(HtmlAdminLoginChallengeAdapter::class);
        $this->bind(CustomerSessionWriterInterface::class)->to(NoopCustomerSessionWriter::class)->in(Scope::SINGLETON);
        $this->bind(AdminSessionWriterInterface::class)->to(NoopAdminSessionWriter::class)->in(Scope::SINGLETON);
        $this->bind(CartSessionPrefixInterface::class)->to(NoopCartSessionPrefix::class)->in(Scope::SINGLETON);

        // Production-safe defaults for external domain services. FakeModule
        // overrides these with deterministic recording fakes; prod keeps the
        // same explicit bindings so every Be Final can be resolved without
        // leaking test doubles into production.
        $this->bind(InventoryAllocatorInterface::class)->to(NoopInventoryAllocator::class)->in(Scope::SINGLETON);
        $this->bind(PaymentGatewayInterface::class)->to(NoopPaymentGateway::class)->in(Scope::SINGLETON);
        $this->bind(PreOrderClaimInterface::class)->to(SqlPreOrderClaim::class)->in(Scope::SINGLETON);
        $this->bind(MailerInterface::class)->to(NoopMailer::class)->in(Scope::SINGLETON);
        $this->bind(CustomerInitialPointInterface::class)->to(FixedCustomerInitialPoint::class)->in(Scope::SINGLETON);
        $this->bind(ClockInterface::class)->to(SystemClock::class)->in(Scope::SINGLETON);
        $this->bind(OrderNoIssuerInterface::class)->to(RandomOrderNoIssuer::class)->in(Scope::SINGLETON);
        $this->bind(InquiryTicketIssuerInterface::class)->to(UniqidInquiryTicketIssuer::class)->in(Scope::SINGLETON);
        $this->bind(PurchaseFlowInterface::class)->to(DefaultPurchaseFlow::class)->in(Scope::SINGLETON);
        $this->bind(PaymentMethodFactoryInterface::class)->to(DefaultPaymentMethodFactory::class)->in(Scope::SINGLETON);
        $this->bind(OrderPdfCompatibilityInterface::class)->to(OrderPdfCompatibilityService::class)->in(Scope::SINGLETON);
        $this->bind(TwoFactorAuthInterface::class)->to(EccubeTwoFactorAuth::class)->in(Scope::SINGLETON);
        $this->bind(SecurityConfigWriterInterface::class)->to(EccubeSecurityConfigWriter::class)->in(Scope::SINGLETON);
        $this->bind(CacheClearerInterface::class)->to(EccubeCacheClearer::class)->in(Scope::SINGLETON);
        $this->bind(CustomizeAssetWriterInterface::class)->to(EccubeCustomizeAssetWriter::class)->in(Scope::SINGLETON);
        $this->bind(MaintenanceModeInterface::class)->to(EccubeMaintenanceMode::class)->in(Scope::SINGLETON);
        $this->bind(MasterDataWriterInterface::class)->to(EccubeMasterDataWriter::class)->in(Scope::SINGLETON);
        $this->bind(ClassCsvCompatibilityInterface::class)->to(EccubeClassCsvCompatibility::class)->in(Scope::SINGLETON);
        $this->bind(TemplateCompatibilityInterface::class)->to(EccubeTemplateCompatibility::class)->in(Scope::SINGLETON);
        $this->bind(ClientIpInterface::class)->to(EccubeClientIp::class)->in(Scope::SINGLETON);

        // Shared registry over master storage interfaces. The storage
        // implementations come from the active persistence module (Fake or SQL).
        $this->bind(AdminMasterRegistryInterface::class)->to(AdminMasterRegistry::class);

        // Ray.Compiler requires explicit bindings for concrete classes that
        // Be injects as Reasons and that Ray.MediaQuery instantiates as
        // #[DbQuery] result factories. Non-compiled fake/test injectors could
        // JIT these classes, but prod compiled SQL contexts cannot.
        foreach (self::REASON_PROVIDERS as $provider) {
            $this->bind($provider);
        }

        foreach (self::MEDIA_QUERY_FACTORIES as $factory) {
            $this->bind($factory);
        }

        // FormFactory builds AbstractForm instances with their Aura.Input /
        // Aura.Filter / Aura.Html dependencies self-contained. It is cheap in
        // JSON contexts and rendered only by HtmlModule.
        $this->bind(FormFactory::class);
    }
}
