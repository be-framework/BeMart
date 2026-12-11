<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Tests\Http;

use Koriym\PhpServer\PhpServer;
use MyVendor\BeMart\Tests\Support\LocalServerHost;
use PHPUnit\Framework\TestCase;

use function explode;
use function http_build_query;
use function is_string;
use function preg_match;
use function preg_split;
use function sprintf;
use function str_contains;
use function sys_get_temp_dir;
use function tempnam;
use function trim;

/**
 * SQL-backed browser-form regression for admin order-status settings.
 *
 * The feature matrix row is the settings-side `POST /admin/order-status-list-update`
 * operation, not the per-order status-change `POST /admin/order-status`.
 * This pins the actual HTML form affordance.
 */
final class HttpSqlAdminOrderStatusFormTest extends TestCase
{
    private const ADMIN_ID = 'ad000000000000000000000000000001';
    private const CSRF_TOKEN = 'admin-order-status-form-csrf-token';

    private static PhpServer|null $server = null;
    private string $cookieJar;

    public static function setUpBeforeClass(): void
    {
        self::$server = new PhpServer(LocalServerHost::for(self::class)->host, __DIR__ . '/html-sql-index.php');
        self::$server->start();
    }

    protected function setUp(): void
    {
        $this->cookieJar = (string) tempnam(sys_get_temp_dir(), 'bemart-sql-admin-order-status-cookie-');
    }

    public function testOrderStatusSettingsHtmlFormReachesListUpdateResource(): void
    {
        $page = $this->request('GET', '/admin/order-status');
        $this->assertSame(200, $page['status'], $page['body']);
        $this->assertStringContainsString('name="csrfToken"', $page['body']);
        $this->assertStringContainsString('value="' . self::CSRF_TOKEN . '"', $page['body']);

        $response = $this->form('POST', '/admin/order-status-list-update', [
            'order_status_1_customer_order_status_name' => '注文受付',
            'order_status_1_name' => '新規受付',
            'order_status_1_color' => '#437ec4',
            'order_status_1_display_order_count' => '1',
            'orderStatusRows' => 'html-form-submit',
            'csrfToken' => $this->csrfToken($page['body']),
        ]);

        $this->assertSame(303, $response['status'], $response['body']);
        $this->assertSame('/admin/order-status', $response['headers']['Location'] ?? null);

        $readback = $this->request('GET', '/admin/order-status');
        $this->assertSame(200, $readback['status'], $readback['body']);
        $this->assertStringContainsString('id="order_status_row_1"', $readback['body']);
        $this->assertStringContainsString('value="新規受付"', $readback['body']);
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

    /**
     * @param array<string, mixed> $fields
     *
     * @return array{status: int, headers: array<string, string>, body: string}
     */
    private function form(string $method, string $path, array $fields): array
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

    private function csrfToken(string $body): string
    {
        $this->assertSame(1, preg_match('/name="csrfToken" value="([^"]*)"/', $body, $match), $body);

        return $match[1];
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

}
