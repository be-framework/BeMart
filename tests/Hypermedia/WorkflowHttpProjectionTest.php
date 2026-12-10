<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Tests\Hypermedia;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function basename;
use function class_exists;
use function glob;
use function is_subclass_of;

final class WorkflowHttpProjectionTest extends TestCase
{
    /** @return iterable<string, array{string}> */
    public static function workflowProvider(): iterable
    {
        $files = glob(__DIR__ . '/*WorkflowTest.php');
        self::assertNotFalse($files);
        self::assertNotEmpty($files);

        foreach ($files as $file) {
            $name = basename($file, '.php');

            yield $name => [$name];
        }
    }

    #[DataProvider('workflowProvider')]
    public function testEveryWorkflowRunsOverHttp(string $name): void
    {
        $workflowClass = __NAMESPACE__ . '\\' . $name;
        $httpClass = 'MyVendor\\BeMart\\Tests\\Http\\' . $name;

        self::assertTrue(class_exists($httpClass), "{$workflowClass} is missing an HTTP projection in tests/Http.");
        self::assertTrue(is_subclass_of($httpClass, $workflowClass), "{$httpClass} must extend {$workflowClass}.");
    }
}
