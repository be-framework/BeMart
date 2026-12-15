<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Be\Tests\Domain;

use BEAR\AppMeta\Meta;
use Be\Framework\BecomingInterface;
use MyVendor\BeMart\Be\Final\CategoryCsvExported;
use MyVendor\BeMart\Be\Final\CategoryCsvImported;
use MyVendor\BeMart\Be\Input\ExportCategoryInput;
use MyVendor\BeMart\Be\Input\ImportCategoryCsvInput;
use MyVendor\BeMart\Be\Reason\Entity\CategoryEntity;
use MyVendor\BeMart\Be\Reason\Fake\Service\FakeAdminSession;
use MyVendor\BeMart\Be\Reason\Query\CategoryStorageInterface;
use MyVendor\BeMart\Be\Reason\Service\AdminSession;
use MyVendor\BeMart\Module\TestModule;
use PHPUnit\Framework\TestCase;
use Ray\Di\AbstractModule;
use Ray\Di\Injector;

use function array_values;
use function assert;
use function dirname;

final class CategoryCsvImportedTest extends TestCase
{
    private BecomingInterface $becoming;
    private RecordingCategoryStorage $storage;

    protected function setUp(): void
    {
        $this->storage = new RecordingCategoryStorage();
        $base = new TestModule(new Meta('MyVendor\\BeMart', 'test'));
        $base->override(new class ($this->storage) extends AbstractModule {
            public function __construct(private readonly RecordingCategoryStorage $storage)
            {
                parent::__construct();
            }

            protected function configure(): void
            {
                $this->bind(AdminSession::class)->toInstance(new FakeAdminSession('ad000000000000000000000000000001'));
                $this->bind(CategoryStorageInterface::class)->toInstance($this->storage);
            }
        });

        $injector = new Injector($base, dirname(__DIR__, 2) . '/var/tmp/test');
        $this->becoming = $injector->getInstance(BecomingInterface::class);
    }

    public function testExportedCsvImportsBackUnchanged(): void
    {
        $categories = [
            new CategoryEntity('5', 'Shoes', null, 1),
            new CategoryEntity('7', "Blue\nMug", '5', 2),
            new CategoryEntity('8', 'Folder \\', null, 3),
            new CategoryEntity('9', 'Last', null, 4),
        ];
        foreach ($categories as $category) {
            $this->storage->put($category);
        }

        $this->storage->puts = [];

        $exported = ($this->becoming)(new ExportCategoryInput());
        assert($exported instanceof CategoryCsvExported);
        $imported = $this->import($exported->csv);

        $this->assertSame(4, $imported->imported);
        $this->assertSame(0, $imported->deleted);
        $this->assertEquals($categories, $this->storage->puts);
    }

    public function testColumnsAreFoundByHeaderName(): void
    {
        $imported = $this->import(
            "カテゴリ削除フラグ,階層,カテゴリ名,カテゴリID\n"
            . "0,1,Food,cat-food\n"
            . "1,1,Old,cat-old\n",
        );

        $this->assertSame(1, $imported->imported);
        $this->assertEquals([new CategoryEntity('cat-food', 'Food', null, 0)], $this->storage->puts);
        $this->assertSame(['cat-old'], $this->storage->deletes);
    }

    public function testByteOrderMarkAndCrlfAreNotPartOfTheValues(): void
    {
        $this->import("\u{FEFF}カテゴリID,カテゴリ名\r\ncat-food,Food\r\n");

        $this->assertEquals([new CategoryEntity('cat-food', 'Food', null, 0)], $this->storage->puts);
    }

    public function testBlankRecordsAreSkipped(): void
    {
        $imported = $this->import(" \n\nカテゴリID,カテゴリ名\n,\ncat-food,Food\n");

        $this->assertSame(2, $imported->lineCount);
        $this->assertEquals([new CategoryEntity('cat-food', 'Food', null, 0)], $this->storage->puts);
    }

    private function import(string $csv): CategoryCsvImported
    {
        $final = ($this->becoming)(new ImportCategoryCsvInput(csv: $csv));
        assert($final instanceof CategoryCsvImported);

        return $final;
    }
}

final class RecordingCategoryStorage implements CategoryStorageInterface
{
    /** @var array<string, CategoryEntity> */
    private array $rows = [];

    /** @var list<CategoryEntity> */
    public array $puts = [];

    /** @var list<string> */
    public array $deletes = [];

    public function list(): array
    {
        return array_values($this->rows);
    }

    public function item(string $categoryId): CategoryEntity|null
    {
        return $this->rows[$categoryId] ?? null;
    }

    public function put(CategoryEntity $category): void
    {
        $this->rows[$category->categoryId] = $category;
        $this->puts[] = $category;
    }

    public function delete(string $categoryId): void
    {
        unset($this->rows[$categoryId]);
        $this->deletes[] = $categoryId;
    }
}
