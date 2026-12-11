<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Tests\Http;

use Koriym\PhpServer\PhpServer;
use MyVendor\BeMart\Tests\Support\LocalServerHost;
use PHPUnit\Framework\TestCase;

use function bin2hex;
use function escapeshellarg;
use function explode;
use function http_build_query;
use function is_string;
use function preg_match;
use function preg_split;
use function random_bytes;
use function shell_exec;
use function sprintf;
use function str_contains;
use function sys_get_temp_dir;
use function tempnam;
use function trim;

/**
 * SQL-backed browser-form regression for admin page maintenance.
 */
final class HttpSqlAdminPageFormTest extends TestCase
{
    private const ADMIN_ID = '1';
    private const CSRF_TOKEN = 'admin-page-form-csrf-token';

    private static PhpServer|null $server = null;
    private string $cookieJar;

    public static function setUpBeforeClass(): void
    {
        self::$server = new PhpServer(LocalServerHost::for(self::class)->host, __DIR__ . '/html-sql-index.php');
        self::$server->start();
    }

    protected function setUp(): void
    {
        $this->cookieJar = (string) tempnam(sys_get_temp_dir(), 'bemart-sql-admin-page-cookie-');
    }

    public function testAdminPageCanBeCreatedUpdatedAndDeletedThroughHtmlForms(): void
    {
        $new = $this->request('GET', '/admin/page/page');
        $this->assertSame(200, $new['status'], $new['body']);
        $this->assertStringContainsString('action="/admin/page/page-list"', $new['body']);
        $this->assertStringContainsString('name="pageName"', $new['body']);
        $this->assertStringContainsString('name="pageUrl"', $new['body']);
        $this->assertStringContainsString('name="pageFileName"', $new['body']);
        $this->assertStringContainsString('id="main_edit_tpl_data"', $new['body']);
        $this->assertStringContainsString('disabled="disabled"', $new['body']);

        $suffix = bin2hex(random_bytes(4));
        $pageName = 'HTTPページ' . $suffix;
        $pageUrl = 'http-page-' . $suffix;
        $pageFileName = 'http_page_' . $suffix;
        $created = $this->form('POST', '/admin/page/page-list', [
            'pageName' => $pageName,
            'pageUrl' => $pageUrl,
            'pageFileName' => $pageFileName,
            'csrfToken' => $this->csrfToken($new['body']),
        ]);

        $this->assertSame(303, $created['status'], $created['body']);
        $location = $created['headers']['Location'] ?? '';
        $this->assertStringStartsWith('/admin/page/page?pageId=', $location);
        $pageId = $this->pageIdFromLocation($location);

        $detail = $this->request('GET', $location);
        $this->assertSame(200, $detail['status'], $detail['body']);
        $this->assertStringContainsString('action="/admin/page/page"', $detail['body']);
        $this->assertStringContainsString('<input type="hidden" name="pageId" value="' . $pageId . '">', $detail['body']);
        $this->assertStringContainsString('value="' . $pageName . '"', $detail['body']);
        $this->assertStringContainsString('value="' . $pageUrl . '"', $detail['body']);
        $this->assertStringContainsString('value="' . $pageFileName . '"', $detail['body']);

        $updatedName = 'HTTPページ更新' . $suffix;
        $updatedUrl = 'http-page-updated-' . $suffix;
        $updatedFileName = 'http_page_updated_' . $suffix;
        $updated = $this->form('POST', '/admin/page/page', [
            'pageId' => $pageId,
            'pageName' => $updatedName,
            'pageUrl' => $updatedUrl,
            'pageFileName' => $updatedFileName,
            'csrfToken' => $this->csrfToken($detail['body']),
        ]);

        $this->assertSame(303, $updated['status'], $updated['body']);
        $this->assertSame('/admin/page/page?pageId=' . $pageId, $updated['headers']['Location'] ?? null);

        $updatedDetail = $this->request('GET', '/admin/page/page?pageId=' . $pageId);
        $this->assertSame(200, $updatedDetail['status'], $updatedDetail['body']);
        $this->assertStringContainsString('value="' . $updatedName . '"', $updatedDetail['body']);
        $this->assertStringContainsString('value="' . $updatedUrl . '"', $updatedDetail['body']);
        $this->assertStringContainsString('value="' . $updatedFileName . '"', $updatedDetail['body']);

        $listBeforeDelete = $this->request('GET', '/admin/page/page-list');
        $this->assertSame(200, $listBeforeDelete['status'], $listBeforeDelete['body']);
        $this->assertStringContainsString($updatedName, $listBeforeDelete['body']);
        $this->assertStringContainsString('action="/admin/page/page-delete"', $listBeforeDelete['body']);
        $this->assertStringContainsString('<input type="hidden" name="pageId" value="' . $pageId . '">', $listBeforeDelete['body']);

        $deleted = $this->form('POST', '/admin/page/page-delete', [
            'pageId' => $pageId,
            'csrfToken' => self::CSRF_TOKEN,
        ]);

        $this->assertSame(303, $deleted['status'], $deleted['body']);
        $this->assertSame('/admin/page/page-list', $deleted['headers']['Location'] ?? null);

        $list = $this->request('GET', '/admin/page/page-list');
        $this->assertSame(200, $list['status'], $list['body']);
        $this->assertStringNotContainsString($updatedName, $list['body']);
    }

    /**
     * @param array<string, string> $fields
     *
     * @return array{status: int, headers: array<string, string>, body: string}
     */
    private function form(string $method, string $path, array $fields = []): array
    {
        $jar = escapeshellarg($this->cookieJar);
        $curl = sprintf(
            'curl -s -i -b %s -c %s -H %s -H %s -H %s -X %s -d %s %s',
            $jar,
            $jar,
            escapeshellarg('X-BeMart-Test-Admin-Id: ' . self::ADMIN_ID),
            escapeshellarg('X-BeMart-Test-Csrf-Token: ' . self::CSRF_TOKEN),
            escapeshellarg('Sec-Fetch-Site: same-origin'),
            escapeshellarg($method),
            escapeshellarg(http_build_query($fields)),
            escapeshellarg('http://' . LocalServerHost::for(self::class)->host . $path),
        );
        $raw = shell_exec($curl);
        $this->assertIsString($raw);

        return $this->parseResponse($raw);
    }

    /** @return array{status: int, headers: array<string, string>, body: string} */
    private function request(string $method, string $path): array
    {
        $jar = escapeshellarg($this->cookieJar);
        $curl = sprintf(
            'curl -s -i -b %s -c %s -H %s -H %s -H %s -X %s %s',
            $jar,
            $jar,
            escapeshellarg('X-BeMart-Test-Admin-Id: ' . self::ADMIN_ID),
            escapeshellarg('X-BeMart-Test-Csrf-Token: ' . self::CSRF_TOKEN),
            escapeshellarg('Sec-Fetch-Site: same-origin'),
            escapeshellarg($method),
            escapeshellarg('http://' . LocalServerHost::for(self::class)->host . $path),
        );
        $raw = shell_exec($curl);
        $this->assertIsString($raw);

        return $this->parseResponse($raw);
    }

    /** @return array{status: int, headers: array<string, string>, body: string} */
    private function parseResponse(string $raw): array
    {
        $parts = preg_split("/\r?\n\r?\n/", $raw, 2);
        $this->assertIsArray($parts);
        $headerBlock = $parts[0] ?? '';
        $body = $parts[1] ?? '';
        $this->assertIsString($headerBlock);
        $this->assertIsString($body);

        $lines = preg_split('/\r?\n/', $headerBlock) ?: [];
        $statusLine = $lines[0] ?? '';
        $this->assertIsString($statusLine);
        $this->assertSame(1, preg_match('/\s(\d{3})\s/', $statusLine, $match), $raw);

        $headers = [];
        foreach ($lines as $line) {
            if (! is_string($line) || ! str_contains($line, ':')) {
                continue;
            }

            [$name, $value] = explode(':', $line, 2);
            $headers[$name] = trim($value);
        }

        return ['status' => (int) $match[1], 'headers' => $headers, 'body' => $body];
    }

    private function csrfToken(string $body): string
    {
        $this->assertSame(1, preg_match('/name="csrfToken" value="([^"]*)"/', $body, $match), $body);

        return $match[1];
    }

    private function pageIdFromLocation(string $location): string
    {
        $this->assertSame(1, preg_match('/[?&]pageId=([^&]+)/', $location, $match), $location);

        return $match[1];
    }
}
