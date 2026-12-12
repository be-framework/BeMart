<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Tests\Http;

use BEAR\Dev\Http\HttpResource as DevHttpResource;
use BEAR\Resource\Code;
use MyVendor\BeMart\Tests\Fake\Csrf\FakeCsrfToken;
use PHPUnit\Framework\TestCase;

/** The admin product pages of the browser Fake app show an update or a delete after its redirect, to that session only */
final class HtmlAdminProductUpdateTest extends TestCase
{
    private const string PAGE = 'page://self/admin/product?productCode=admin-active-001';
    private const string UPDATED_ROW_WITHDRAWN = '#<tr id="ex-product-admin-active-001">(?:(?!</tr>).)*Story Product(?:(?!</tr>).)*idea-admin-badge--discontinued">廃止<#s';

    public function testUpdatedProductIsShownAfterTheRedirect(): void
    {
        $resource = $this->newResource();
        $update = $resource->post('page://self/admin/product-update', [
            'csrfToken' => FakeCsrfToken::DEFAULT_TOKEN,
            'productCode' => 'admin-active-001',
            'productName' => 'Story Product',
            'price02' => '1500',
        ]);
        $this->assertSame(Code::SEE_OTHER, $update->code);

        $page = (string) $resource->get(self::PAGE)->view;
        $this->assertStringContainsString('name="productName" class="form-control" placeholder="商品名" value="Story Product"', $page);
        $this->assertStringContainsString('name="price02" class="form-control" value="1500"', $page);
        $this->assertStringContainsString('name="stock" class="form-control" value="20"', $page);
    }

    public function testUpdatedThenDeletedProductIsListedAsWithdrawn(): void
    {
        $resource = $this->newResource();
        $resource->post('page://self/admin/product-update', [
            'csrfToken' => FakeCsrfToken::DEFAULT_TOKEN,
            'productCode' => 'admin-active-001',
            'productName' => 'Story Product',
        ]);
        $delete = $resource->post('page://self/admin/product-delete', [
            'csrfToken' => FakeCsrfToken::DEFAULT_TOKEN,
            'productCode' => 'admin-active-001',
        ]);
        $this->assertSame(Code::SEE_OTHER, $delete->code);

        $list = (string) $resource->get('page://self/admin/product-list')->view;
        $this->assertMatchesRegularExpression(self::UPDATED_ROW_WITHDRAWN, $list);
    }

    public function testAnotherSessionStillSeesTheFixture(): void
    {
        $page = (string) $this->newResource()->get(self::PAGE)->view;

        $this->assertStringContainsString('value="管理画面用 商品A"', $page);
    }

    private function newResource(): DevHttpResource
    {
        return DevHttpResource::create(__DIR__ . '/index.php', __DIR__ . '/log/html-admin-product-update.log', [
            'Sec-Fetch-Site' => 'same-origin',
            'X-BeMart-Test-Guest' => '1',
            'X-BeMart-Test-Admin' => '1',
        ]);
    }
}
