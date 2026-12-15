<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Be\Final;

use MyVendor\BeMart\Be\Exception\UnauthorizedAdminAccessException;
use MyVendor\BeMart\Be\Reason\Entity\CategoryEntity;
use MyVendor\BeMart\Be\Reason\Query\CategoryIdQueryInterface;
use MyVendor\BeMart\Be\Reason\Query\CategoryStorageInterface;
use MyVendor\BeMart\Be\Reason\Service\AdminSession;
use Ray\Di\Di\Inject;
use Ray\InputQuery\Attribute\Input;

use function array_shift;
use function assert;
use function count;
use function ctype_digit;
use function fclose;
use function fgetcsv;
use function fopen;
use function fwrite;
use function implode;
use function rewind;
use function str_starts_with;
use function strlen;
use function substr;
use function trim;

/**
 * Category CSV imported — Final, real ingestion (doImportCategoryCsv).
 *
 *   ImportCategoryCsvInput → CategoryCsvImported  (Direct, unsafe, admin AUTHZ)
 *
 * Columns are found by header name, as in EC-CUBE. The names
 * {@see CategoryCsvExported} writes are accepted too, so an exported CSV
 * can be imported back. Unknown columns are ignored.
 *
 *   - delete-flag `1` + a non-empty id → {@see CategoryStorageInterface::delete}
 *   - otherwise → upsert via {@see CategoryStorageInterface::put}; an empty
 *     id allocates a new one through {@see CategoryIdQueryInterface::next};
 *     an empty parent id becomes a root node; without a `sortNo` value,
 *     `sortNo` follows row order.
 *
 * AUTHZ: no admin session → UnauthorizedAdminAccessException (403). Rows
 * with an empty name (and no delete flag) are skipped as malformed.
 * `imported` / `deleted` report what the parse sent to storage; durable
 * persistence is exercised by the SQL suite (Fake writes are no-ops, the
 * established convention).
 */
final readonly class CategoryCsvImported
{
    private const FIELD_BY_HEADER = [
        'カテゴリID' => 'id',
        'categoryId' => 'id',
        'カテゴリ名' => 'name',
        'categoryName' => 'name',
        '親カテゴリID' => 'parentId',
        'parentId' => 'parentId',
        'sortNo' => 'sortNo',
        'カテゴリ削除フラグ' => 'deleteFlag',
    ];

    private const UTF8_BOM = "\u{FEFF}";

    public bool $accepted;

    /** CSV records INCLUDING the header row; blank records are not counted. */
    public int $lineCount;

    public int $imported;
    public int $deleted;
    public string $message;

    public function __construct(
        #[Input] string $csv,
        #[Inject] AdminSession $adminSession,
        #[Inject] CategoryStorageInterface $categories,
        #[Inject] CategoryIdQueryInterface $categoryIds,
    ) {
        if ($adminSession->adminId === null) {
            throw new UnauthorizedAdminAccessException();
        }

        $records = $this->records($csv);
        $this->lineCount = count($records);

        $column = [];
        foreach (array_shift($records) ?? [] as $index => $header) {
            $field = self::FIELD_BY_HEADER[trim($header)] ?? null;
            if ($field !== null) {
                $column[$field] ??= $index;
            }
        }

        $cell = static fn (array $fields, string $field): string => isset($column[$field])
            ? trim($fields[$column[$field]] ?? '')
            : '';

        $imported = 0;
        $deleted = 0;
        $rowOrder = 0;
        foreach ($records as $fields) {
            $id = $cell($fields, 'id');
            $name = $cell($fields, 'name');
            $parentId = $cell($fields, 'parentId');
            $sortNo = $cell($fields, 'sortNo');

            if ($cell($fields, 'deleteFlag') === '1') {
                if ($id !== '') {
                    $categories->delete($id);
                    $deleted++;
                }

                continue;
            }

            if ($name === '') {
                continue;
            }

            $categoryId = $id !== '' ? $id : $categoryIds->next()->value;
            $categories->put(new CategoryEntity(
                categoryId: $categoryId,
                categoryName: $name,
                parentId: $parentId !== '' ? $parentId : null,
                sortNo: ctype_digit($sortNo) ? (int) $sortNo : $rowOrder,
            ));
            $imported++;
            $rowOrder++;
        }

        $this->imported = $imported;
        $this->deleted = $deleted;
        $this->accepted = true;
        $this->message = "カテゴリCSVを取り込みました（登録/更新 {$imported}件・削除 {$deleted}件）。";
    }

    /**
     * Quoted fields may span lines. `escape: ''` matches the writer in
     * {@see CategoryCsvExported}: a field ending in `\` would otherwise
     * swallow the records after it.
     *
     * @return list<list<string>>
     */
    private function records(string $csv): array
    {
        if (str_starts_with($csv, self::UTF8_BOM)) {
            $csv = substr($csv, strlen(self::UTF8_BOM));
        }

        $stream = fopen('php://memory', 'rb+');
        assert($stream !== false);
        fwrite($stream, $csv);
        rewind($stream);

        $records = [];
        while (($fields = fgetcsv($stream, null, ',', '"', '')) !== false) {
            if ($fields === [null]) {
                continue;
            }

            /** @var list<string> $fields */
            if (trim(implode('', $fields)) === '') {
                continue;
            }

            $records[] = $fields;
        }

        fclose($stream);

        return $records;
    }
}
