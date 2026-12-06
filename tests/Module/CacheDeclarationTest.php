<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Tests\Module;

use MyVendor\BeMart\Injector;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use ReflectionMethod;
use ReflectionObject;
use SplFileInfo;

use function assert;
use function count;
use function dirname;
use function get_class;
use function implode;
use function in_array;
use function is_array;
use function ksort;
use function method_exists;
use function str_replace;
use function str_starts_with;
use function strlen;
use function substr;

/**
 * Ray.Aop keeps a cache declaration by extending the class
 *
 * A `final` resource, or one whose `onGet` is `final` or `private`, is instantiated plain: the
 * lookup never runs and the log stays empty rather than reporting a miss. Nothing else notices,
 * because a resource that never caches still answers correctly.
 */
final class CacheDeclarationTest extends TestCase
{
    private const ANNOTATION_NS = 'BEAR\RepositoryModule\Annotation\\';
    private const INTERCEPTOR_NS = 'BEAR\QueryRepository\Interceptor\\';
    private const RESOURCE_NS = 'MyVendor\BeMart\Resource\\';

    private const CLASS_LEVEL = ['Cacheable', 'CacheableResponse', 'DonutCache', 'NoHttpCache', 'HttpCache'];
    private const COMMANDS = ['Purge', 'PurgeAll', 'Refresh'];

    /** The reads that carry no declaration, and why */
    private const UNDECLARED = [
        'Page\Products' => 'its freshness rests on the 60-second stock floor of the embedded app://self/products, which a TTL-less cache would drop',
        'Page\ActionRedirect' => 'a redirect that reads nothing',
        'Page\UnsupportedRoute' => 'a fixed placeholder body',
    ];

    /** @return array<string, array{class-string, string, class-string|null}> */
    public static function declarations(): array
    {
        $cases = [];
        foreach (self::resourceClasses() as $class) {
            $reflection = new ReflectionClass($class);
            $name = substr($class, strlen(self::RESOURCE_NS));
            foreach ($reflection->getAttributes() as $attribute) {
                if (str_starts_with($attribute->getName(), self::ANNOTATION_NS)) {
                    $cases[$name . ' onGet'] = [$class, 'onGet', self::expected(substr($attribute->getName(), strlen(self::ANNOTATION_NS)))];
                }
            }

            foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                foreach ($method->getAttributes() as $attribute) {
                    if (str_starts_with($attribute->getName(), self::ANNOTATION_NS)) {
                        $cases[$name . ' ' . $method->getName()] = [$class, $method->getName(), self::expected(substr($attribute->getName(), strlen(self::ANNOTATION_NS)))];
                    }
                }
            }
        }

        ksort($cases);

        return $cases;
    }

    /** @param class-string $class */
    #[DataProvider('declarations')]
    public function testDeclarationReachesACacheInterceptor(string $class, string $method, string|null $expected): void
    {
        $instance = Injector::getInstance('cli-fake-hal-app')->getInstance($class);
        self::assertNotSame($class, get_class($instance), 'the class is instantiated plain, so no cache declaration on it can take effect');

        $bindings = (new ReflectionObject($instance))->getProperty('bindings');
        $map = $bindings->getValue($instance);
        assert(is_array($map));
        self::assertArrayHasKey($method, $map, "{$method} is not intercepted");

        foreach ($map[$method] as $interceptor) {
            $woven = get_class($interceptor);
            if ($expected === null ? str_starts_with($woven, self::INTERCEPTOR_NS) : $woven === $expected) {
                return;
            }
        }

        self::fail("{$method} is intercepted, but not by " . ($expected ?? 'the cache'));
    }

    /** @return array<string, array{class-string}> */
    public static function reads(): array
    {
        $cases = [];
        foreach (self::resourceClasses() as $class) {
            if (method_exists($class, 'onGet')) {
                $cases[substr($class, strlen(self::RESOURCE_NS))] = [$class];
            }
        }

        ksort($cases);

        return $cases;
    }

    /** @param class-string $class */
    #[DataProvider('reads')]
    public function testEveryReadDeclaresItsCachingOrIsListedAsUndeclared(string $class): void
    {
        $declared = [];
        foreach ((new ReflectionClass($class))->getAttributes() as $attribute) {
            $short = substr($attribute->getName(), strlen(self::ANNOTATION_NS));
            if (str_starts_with($attribute->getName(), self::ANNOTATION_NS) && in_array($short, self::CLASS_LEVEL, true)) {
                $declared[] = $short;
            }
        }

        $name = substr($class, strlen(self::RESOURCE_NS));
        if (isset(self::UNDECLARED[$name])) {
            self::assertSame([], $declared, "{$name} is listed as undeclared but declares " . implode(', ', $declared));

            return;
        }

        self::assertNotSame([], $declared, "{$name} reads without saying whether a cache may keep it: add #[NoHttpCache], #[Cacheable], #[CacheableResponse] or #[DonutCache]");
        self::assertFalse(in_array('NoHttpCache', $declared, true) && count($declared) > 1, "{$name} combines #[NoHttpCache] with a stored declaration");
    }

    public function testNoResourceIsFinal(): void
    {
        $final = [];
        foreach (self::resourceClasses() as $class) {
            if ((new ReflectionClass($class))->isFinal()) {
                $final[] = $class;
            }
        }

        self::assertSame([], $final, 'Ray.Aop cannot weave a final class');
    }

    /** @return class-string|null */
    private static function expected(string $attribute): string|null
    {
        return match (true) {
            in_array($attribute, self::COMMANDS, true) => self::INTERCEPTOR_NS . 'CommandInterceptor',
            $attribute === 'NoHttpCache', $attribute === 'HttpCache' => self::INTERCEPTOR_NS . 'HttpCacheInterceptor',
            default => null,
        };
    }

    /** @return list<class-string> */
    private static function resourceClasses(): array
    {
        $dir = dirname(__DIR__, 2) . '/src/Resource';
        $classes = [];
        /** @var SplFileInfo $file */
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir)) as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            /** @var class-string $class */
            $class = self::RESOURCE_NS . str_replace('/', '\\', substr($file->getPathname(), strlen($dir) + 1, -4));
            $classes[] = $class;
        }

        return $classes;
    }
}
