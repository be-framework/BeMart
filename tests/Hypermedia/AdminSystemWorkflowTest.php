<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Tests\Hypermedia;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use MyVendor\BeMart\Be\Reason\Service\TwoFactorAuthInterface;
use BEAR\Dev\Http\AbstractWorkflowTest;
use MyVendor\BeMart\Tests\Support\Hypermedia\WorkflowDbSession;
use PHPUnit\Framework\Attributes\Depends;

use function assert;
use function bin2hex;
use function random_bytes;

class AdminSystemWorkflowTest extends AbstractWorkflowTest
{
    // dtb_member.id of test-admin. The DB-backed flow creates another
    // admin, so the session identity has to resolve to a real row: the
    // authority guard in MemberCreating compares the caller's authority.
    private const ADMIN_ID = '1';
    private const CSRF_TOKEN = 'workflow-system-csrf-token';
    private const ADMIN_PASSWORD = 'local-dev-admin-password';
    private const MEMBER_PASSWORD = 'workflow-member-password-2026';

    private static string $adminLoginId;
    private static string $memberLoginId;
    private static string $twoFactorAuthSecret;
    private static WorkflowDbSession|null $dbSession = null;

    public static function setUpBeforeClass(): void
    {
        $suffix = bin2hex(random_bytes(4));
        self::$adminLoginId = 'workflow-admin-' . $suffix;
        self::$memberLoginId = 'workflow-member-' . $suffix;
        self::$dbSession = WorkflowDbSession::startForAdmin(self::ADMIN_ID, self::CSRF_TOKEN);
    }

    public static function tearDownAfterClass(): void
    {
        self::$dbSession?->restore();
        self::$dbSession = null;

        parent::tearDownAfterClass();
    }

    protected function newResource(): ResourceInterface
    {
        assert(self::$dbSession instanceof WorkflowDbSession);

        return self::$dbSession->resource();
    }

    #[Alps('goAdminLogin')]
    public function testAdminLoginForm(): ResourceObject
    {
        $adminTop = $this->resource->get('page://self/admin/index');
        $this->assertSame(Code::OK, $adminTop->code);
        $memberList = $this->follow($adminTop, 'goMemberList');
        $created = $this->resource->post($this->linkHref($memberList, 'doCreateMember'), [
            'loginId' => self::$adminLoginId,
            'password' => self::ADMIN_PASSWORD,
            'name' => 'Workflow System Admin',
            'authority' => 0,
            'csrfToken' => self::CSRF_TOKEN,
        ]);
        $this->assertSame(Code::CREATED, $created->code);
        $this->assertSame(self::$adminLoginId, $this->bodyValue($created, 'loginId'));

        $loggedOut = $this->resource->post($this->linkHref($adminTop, 'doAdminLogout'), [
            'csrfToken' => self::CSRF_TOKEN,
        ]);
        $this->assertSame(Code::SEE_OTHER, $loggedOut->code);
        $response = $this->follow($loggedOut, 'goAdminLogin');

        $this->assertSame(Code::OK, $response->code);

        return $response;
    }

    #[Alps('doAdminLogin')]
    #[Depends('testAdminLoginForm')]
    public function testAdminLogsIn(ResourceObject $response): ResourceObject
    {
        $loggedIn = $this->resource->post($this->linkHref($response, 'doAdminLogin'), [
            'loginId' => self::$adminLoginId,
            'password' => self::ADMIN_PASSWORD,
            'csrfToken' => self::CSRF_TOKEN,
        ]);

        $this->assertSame(Code::SEE_OTHER, $loggedIn->code);
        $this->assertSame(self::$adminLoginId, $this->bodyValue($loggedIn, 'loginId'));
        assert(self::$dbSession instanceof WorkflowDbSession);
        self::$dbSession->session()->setAdminId((string) $this->bodyValue($loggedIn, 'adminId'));

        return $loggedIn;
    }

    #[Alps('goAdminTop')]
    #[Depends('testAdminLogsIn')]
    public function testAdminTop(ResourceObject $response): ResourceObject
    {
        return $this->follow($response, 'goAdminTop');
    }

    #[Alps('goMemberList')]
    #[Depends('testAdminTop')]
    public function testMemberList(ResourceObject $response): ResourceObject
    {
        return $this->follow($response, 'goMemberList');
    }

    #[Alps('doCreateMember')]
    #[Depends('testMemberList')]
    public function testCreatesMember(ResourceObject $response): ResourceObject
    {
        $created = $this->resource->post($this->linkHref($response, 'doCreateMember'), [
            'loginId' => self::$memberLoginId,
            'password' => self::MEMBER_PASSWORD,
            'name' => 'Workflow Member',
            'authority' => 1,
            'csrfToken' => self::CSRF_TOKEN,
        ]);

        $this->assertSame(Code::CREATED, $created->code);
        $this->assertSame(self::$memberLoginId, $this->bodyValue($created, 'loginId'));

        return $created;
    }

    #[Alps('goMember')]
    #[Depends('testCreatesMember')]
    public function testMember(ResourceObject $response): ResourceObject
    {
        return $this->follow($response, 'goMember', ['loginId' => self::$memberLoginId]);
    }

    #[Alps('doUpdateMember')]
    #[Depends('testMember')]
    public function testUpdatesMember(ResourceObject $response): ResourceObject
    {
        $updated = $this->resource->post($this->linkHref($response, 'doUpdateMember'), [
            'loginId' => self::$memberLoginId,
            'name' => 'Workflow Member Updated',
            'csrfToken' => self::CSRF_TOKEN,
        ]);

        $this->assertSame(Code::SEE_OTHER, $updated->code);
        $this->assertSame(self::$memberLoginId, $this->bodyValue($updated, 'loginId'));

        return $updated;
    }

    #[Alps('doUpdateAuthorityRole')]
    #[Depends('testUpdatesMember')]
    public function testUpdatesAuthorityRole(ResourceObject $response): ResourceObject
    {
        $member = $this->follow($response, 'goMember', ['loginId' => self::$memberLoginId]);
        $memberList = $this->follow($member, 'goMemberList');
        $updated = $this->resource->post($this->linkHref($memberList, 'doUpdateAuthorityRole'), [
            'loginId' => self::$memberLoginId,
            'authority' => 0,
            'csrfToken' => self::CSRF_TOKEN,
        ]);

        $this->assertSame(Code::SEE_OTHER, $updated->code);
        $this->assertSame('/admin/authority-role', $this->header($updated, 'Location'));
        $this->assertSame(self::$memberLoginId, $this->bodyValue($updated, 'loginId'));

        return $updated;
    }

    #[Alps('doDeleteMember')]
    #[Depends('testUpdatesAuthorityRole')]
    public function testDeletesMember(ResourceObject $response): ResourceObject
    {
        $member = $this->follow($response, 'goMember', ['loginId' => self::$memberLoginId]);
        $deleted = $this->resource->post($this->linkHref($member, 'doDeleteMember'), [
            'loginId' => self::$memberLoginId,
            'csrfToken' => self::CSRF_TOKEN,
        ]);

        $this->assertSame(Code::SEE_OTHER, $deleted->code);
        $this->assertSame(self::$memberLoginId, $this->bodyValue($deleted, 'loginId'));
        $this->assertFalse((bool) $this->bodyValue($deleted, 'alreadyDeleted'));

        return $deleted;
    }

    #[Alps('goMember')]
    #[Depends('testDeletesMember')]
    public function testConfirmsDeletedMemberIsInactive(ResourceObject $response): ResourceObject
    {
        $memberList = $this->follow($response, 'goMemberList');
        $member = $this->follow($memberList, 'goMember', ['loginId' => self::$memberLoginId]);

        $this->assertSame(0, $this->bodyValue($member, 'work'));

        return $member;
    }

    #[Alps('goLoginHistoryList')]
    #[Depends('testUpdatesAuthorityRole')]
    public function testLoginHistoryList(ResourceObject $response): ResourceObject
    {
        return $this->follow($response, 'goLoginHistoryList');
    }

    #[Alps('goSecurity')]
    #[Depends('testLoginHistoryList')]
    public function testSecurity(ResourceObject $response): ResourceObject
    {
        return $this->follow($response, 'goSecurity');
    }

    #[Alps('doUpdateSecurity')]
    #[Depends('testSecurity')]
    public function testUpdatesSecurity(ResourceObject $response): ResourceObject
    {
        $updated = $this->resource->post($this->linkHref($response, 'doUpdateSecurity'), [
            'adminAllowHosts' => '',
            'adminDenyHosts' => '',
            'frontAllowHosts' => '',
            'frontDenyHosts' => '',
            'trustedHosts' => '^localhost$',
            'csrfToken' => self::CSRF_TOKEN,
        ]);

        $this->assertSame(Code::SEE_OTHER, $updated->code);
        $this->assertSame('doUpdateSecurity', $this->bodyValue($updated, 'transitionId'));

        return $updated;
    }

    #[Alps('goTwoFactorAuthSet')]
    #[Depends('testUpdatesSecurity')]
    public function testTwoFactorAuthSet(ResourceObject $response): ResourceObject
    {
        return $this->follow($response, 'goTwoFactorAuthSet');
    }

    #[Alps('doSetTwoFactorAuth')]
    #[Depends('testTwoFactorAuthSet')]
    public function testSetsTwoFactorAuth(ResourceObject $response): ResourceObject
    {
        assert(self::$dbSession instanceof WorkflowDbSession);
        $twoFactorAuth = self::$dbSession->injector()->getInstance(TwoFactorAuthInterface::class);
        assert($twoFactorAuth instanceof TwoFactorAuthInterface);
        self::$twoFactorAuthSecret = (string) $this->bodyValue($response, 'authKey');
        $this->assertNotSame('', self::$twoFactorAuthSecret);
        $configured = $this->resource->post($this->linkHref($response, 'doSetTwoFactorAuth'), [
            'loginId' => self::$adminLoginId,
            'authKey' => self::$twoFactorAuthSecret,
            'deviceToken' => $twoFactorAuth->generateDeviceToken(self::$twoFactorAuthSecret),
            'csrfToken' => self::CSRF_TOKEN,
        ]);

        $this->assertSame(Code::SEE_OTHER, $configured->code);
        $this->assertSame('doSetTwoFactorAuth', $this->bodyValue($configured, 'transitionId'));
        $this->assertSame(self::$adminLoginId, $this->bodyValue($configured, 'loginId'));

        return $configured;
    }

    #[Alps('goTwoFactorAuth')]
    #[Depends('testSetsTwoFactorAuth')]
    public function testTwoFactorAuth(ResourceObject $response): ResourceObject
    {
        return $this->follow($response, 'goTwoFactorAuth');
    }

    #[Alps('doVerifyTwoFactorAuth')]
    #[Depends('testTwoFactorAuth')]
    public function testVerifiesTwoFactorAuth(ResourceObject $response): ResourceObject
    {
        assert(self::$dbSession instanceof WorkflowDbSession);
        $twoFactorAuth = self::$dbSession->injector()->getInstance(TwoFactorAuthInterface::class);
        assert($twoFactorAuth instanceof TwoFactorAuthInterface);
        $verified = $this->resource->post($this->linkHref($response, 'doVerifyTwoFactorAuth'), [
            'loginId' => self::$adminLoginId,
            'deviceToken' => $twoFactorAuth->generateDeviceToken(self::$twoFactorAuthSecret),
            'csrfToken' => self::CSRF_TOKEN,
        ]);

        $this->assertSame(Code::SEE_OTHER, $verified->code);
        $this->assertSame('doVerifyTwoFactorAuth', $this->bodyValue($verified, 'transitionId'));
        $this->assertSame(self::$adminLoginId, $this->bodyValue($verified, 'loginId'));

        return $verified;
    }

    #[Alps('goContentCache')]
    #[Depends('testAdminTop')]
    public function testContentCache(ResourceObject $response): ResourceObject
    {
        return $this->follow($response, 'goContentCache');
    }

    #[Alps('doClearCache')]
    #[Depends('testContentCache')]
    public function testClearsCache(ResourceObject $response): ResourceObject
    {
        $cleared = $this->resource->post($this->linkHref($response, 'doClearCache'), [
            'csrfToken' => self::CSRF_TOKEN,
        ]);

        $this->assertSame(Code::SEE_OTHER, $cleared->code);
        $this->assertSame('doClearCache', $this->bodyValue($cleared, 'transitionId'));

        return $cleared;
    }

    #[Alps('goMaintenance')]
    #[Depends('testClearsCache')]
    public function testMaintenance(ResourceObject $response): ResourceObject
    {
        return $this->follow($response, 'goMaintenance');
    }

    #[Alps('doToggleMaintenance')]
    #[Depends('testMaintenance')]
    public function testTogglesMaintenance(ResourceObject $response): ResourceObject
    {
        $toggled = $this->resource->post($this->linkHref($response, 'doToggleMaintenance'), [
            'enabled' => false,
            'csrfToken' => self::CSRF_TOKEN,
        ]);

        $this->assertSame(Code::SEE_OTHER, $toggled->code);
        $this->assertSame('doToggleMaintenance', $this->bodyValue($toggled, 'transitionId'));

        return $toggled;
    }

    #[Alps('goSystemInfo')]
    #[Depends('testTogglesMaintenance')]
    public function testSystemInfo(ResourceObject $response): ResourceObject
    {
        return $this->follow($response, 'goSystemInfo');
    }

    #[Alps('doAdminLogout')]
    #[Depends('testSystemInfo')]
    public function testAdminLogsOut(ResourceObject $response): void
    {
        $loggedOut = $this->resource->post($this->linkHref($response, 'doAdminLogout'), [
            'csrfToken' => self::CSRF_TOKEN,
        ]);

        $this->assertSame(Code::SEE_OTHER, $loggedOut->code);
    }
}
