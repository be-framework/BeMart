<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Tests\Resource;

use BEAR\Resource\Code;
use BEAR\Resource\ResourceInterface;
use DOMDocument;
use DOMElement;
use DOMXPath;
use MyVendor\BeMart\Be\Reason\Fake\Service\FakeAdminSession;
use MyVendor\BeMart\Be\Reason\Service\AdminSession;
use MyVendor\BeMart\Tests\Support\HtmlTestInjector;
use PHPUnit\Framework\TestCase;
use Ray\Di\AbstractModule;

use function assert;

/** The doUpdateProduct form of the admin product page, filled with the product and submitted as a browser would */
final class AdminProductHtmlRenderTest extends TestCase
{
    private const string PRODUCT_CODE = 'admin-active-001';
    private const string UNLIMITED_STOCK_PRODUCT_CODE = 'sample-002';

    private ResourceInterface $resource;

    protected function setUp(): void
    {
        $session = new FakeAdminSession('ad000000000000000000000000000001');
        $injector = HtmlTestInjector::getOverrideInstance(new class ($session) extends AbstractModule {
            public function __construct(private readonly FakeAdminSession $session)
            {
                parent::__construct();
            }

            protected function configure(): void
            {
                $this->bind(AdminSession::class)->toInstance($this->session);
            }
        });
        $this->resource = $injector->getInstance(ResourceInterface::class);
    }

    public function testUpdateFormIsFilledWithTheProduct(): void
    {
        $fields = $this->updateFormFields(self::PRODUCT_CODE);

        $this->assertSame([
            'productCode' => self::PRODUCT_CODE,
            'productName' => '管理画面用 商品A',
            'price02' => '3500',
            'stock' => '20',
            'description' => 'Wave 8 admin grid: visible row',
            'searchWord' => '管理 active',
            'note' => 'internal note A',
            'productStatus' => '1',
        ], $this->withoutCsrf($fields));
    }

    public function testUpdateFormReachesTheUpdate(): void
    {
        $update = $this->resource->post('page://self/admin/product-update', $this->updateFormFields(self::PRODUCT_CODE));

        $this->assertSame(Code::SEE_OTHER, $update->code);
        $this->assertSame('/admin/product?productCode=' . self::PRODUCT_CODE, $update->headers['Location']);
    }

    public function testUpdateFormOfAnUnlimitedStockProductKeepsItUnlimited(): void
    {
        $fields = $this->updateFormFields(self::UNLIMITED_STOCK_PRODUCT_CODE);
        $this->assertSame('', $fields['stock']);

        $update = $this->resource->post('page://self/admin/product-update', $fields);

        $this->assertSame(Code::SEE_OTHER, $update->code);
        $this->assertNull($update->body['stock']);
    }

    /** @return array<string, string> */
    private function updateFormFields(string $productCode): array
    {
        $html = $this->resource->get('page://self/admin/product?productCode=' . $productCode)->toString();
        $dom = new DOMDocument();
        @$dom->loadHTML('<?xml encoding="UTF-8">' . $html);
        $xpath = new DOMXPath($dom);
        $form = $xpath->query('//form[@rel="doUpdateProduct"]')?->item(0);
        $this->assertInstanceOf(DOMElement::class, $form);

        $fields = [];
        foreach ($xpath->query('.//input[@name] | .//textarea[@name]', $form) ?: [] as $field) {
            assert($field instanceof DOMElement);
            $fields[$field->getAttribute('name')] = $field->tagName === 'textarea' ? $field->textContent : $field->getAttribute('value');
        }

        foreach ($xpath->query('.//select[@name]', $form) ?: [] as $select) {
            assert($select instanceof DOMElement);
            $selected = $xpath->query('.//option[@selected]', $select)?->item(0);
            $this->assertInstanceOf(DOMElement::class, $selected, $select->getAttribute('name') . ' has no selected option');
            $fields[$select->getAttribute('name')] = $selected->getAttribute('value');
        }

        return $fields;
    }

    /**
     * @param array<string, string> $fields
     *
     * @return array<string, string>
     */
    private function withoutCsrf(array $fields): array
    {
        $this->assertArrayHasKey('csrfToken', $fields);
        unset($fields['csrfToken']);

        return $fields;
    }
}
