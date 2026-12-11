<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Tests\Http;

use BEAR\Csrf\CsrfSessionKey;
use BEAR\Resource\Code;
use MyVendor\BeMart\Be\Reason\Query\TwoFactorAuthStorageInterface;
use MyVendor\BeMart\Be\Reason\Service\TwoFactorAuthInterface;
use MyVendor\BeMart\Injector;
use MyVendor\BeMart\Tests\Support\LocalServerHost;
use PHPUnit\Framework\TestCase;

use function assert;
use function is_string;

final class HttpAdminLoginCookieFlowTest extends TestCase
{
    private const ADMIN_LOGIN_ID = 'test-admin';
    private const ADMIN_PASSWORD = 'local-dev-admin-password';
    private const CSRF_TOKEN = 'http-admin-login-cookie-flow-csrf-token';

    protected function setUp(): void
    {
        $_SESSION[CsrfSessionKey::DEFAULT_NAME] = self::CSRF_TOKEN;
    }

    protected function tearDown(): void
    {
        unset($_SESSION[CsrfSessionKey::DEFAULT_NAME]);
    }

    public function testTwoFactorCompletionElevatesCookieSessionForAdminPages(): void
    {
        $resource = new HttpResource(
            LocalServerHost::for(self::class)->host,
            __DIR__ . '/prod-json-index.php',
            __DIR__ . '/log/admin-login-cookie-flow.log',
        );

        $loginForm = $resource->get('page://self/admin/login');
        $this->assertSame(Code::OK, $loginForm->code);

        $login = $resource->post('page://self/admin/login', [
            'loginId' => self::ADMIN_LOGIN_ID,
            'password' => self::ADMIN_PASSWORD,
            'csrfToken' => self::CSRF_TOKEN,
        ]);

        $this->assertSame(Code::SEE_OTHER, $login->code, $login->toString());
        $next = $this->headerString($login, 'Location');
        $this->assertContains($next, ['/admin/two-factor-auth-set', '/admin/two-factor-auth']);

        $verified = $next === '/admin/two-factor-auth-set'
            ? $this->completeInitialTwoFactorSetup($resource, $next)
            : $this->completeTwoFactorChallenge($resource, $next);

        $this->assertSame(Code::SEE_OTHER, $verified->code, $verified->toString());
        $adminHome = $resource->get($this->headerString($verified, 'Location'));

        $this->assertSame(Code::OK, $adminHome->code, $adminHome->toString());
        $this->assertSame('/admin/index', $adminHome->body['_links']['self']['href'] ?? null);
    }

    private function completeInitialTwoFactorSetup(HttpResource $resource, string $location): HttpResponse
    {
        $setupForm = $resource->get($location);
        $this->assertSame(Code::OK, $setupForm->code, $setupForm->toString());
        $authKey = $this->bodyString($setupForm, 'authKey');

        return $resource->post($location, [
            'deviceToken' => $this->deviceToken($authKey),
            'csrfToken' => self::CSRF_TOKEN,
        ]);
    }

    private function completeTwoFactorChallenge(HttpResource $resource, string $location): HttpResponse
    {
        $challengeForm = $resource->get($location);
        $this->assertSame(Code::OK, $challengeForm->code, $challengeForm->toString());

        return $resource->post($location, [
            'deviceToken' => $this->deviceToken($this->storedSecret()),
            'csrfToken' => self::CSRF_TOKEN,
        ]);
    }

    private function deviceToken(string $secret): string
    {
        $twoFactorAuth = Injector::getInstance('prod-eccube-sql-hal-app')
            ->getInstance(TwoFactorAuthInterface::class);
        assert($twoFactorAuth instanceof TwoFactorAuthInterface);

        return $twoFactorAuth->generateDeviceToken($secret);
    }

    private function storedSecret(): string
    {
        $storage = Injector::getInstance('prod-eccube-sql-hal-app')
            ->getInstance(TwoFactorAuthStorageInterface::class);
        assert($storage instanceof TwoFactorAuthStorageInterface);
        $secret = $storage->secret(self::ADMIN_LOGIN_ID)->secret;

        $this->assertIsString($secret);
        $this->assertNotSame('', $secret);

        return $secret;
    }

    private function bodyString(HttpResponse $response, string $key): string
    {
        $value = $response->body[$key] ?? null;
        $this->assertIsString($value, $response->toString());
        $this->assertNotSame('', $value, $response->toString());

        return $value;
    }

    private function headerString(HttpResponse $response, string $key): string
    {
        $value = $response->headers[$key] ?? null;
        $this->assertTrue(is_string($value) && $value !== '', $response->toString());

        return $value;
    }
}
