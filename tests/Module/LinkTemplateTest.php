<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Tests\Module;

use BEAR\Resource\Annotation\Link;
use BEAR\Resource\Exception\ResourceNotFoundException;
use BEAR\Resource\ResourceInterface;
use MyVendor\BeMart\Injector;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Ray\Aop\WeavedInterface;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use ReflectionMethod;
use ReflectionParameter;
use SensitiveParameter;
use SplFileInfo;

use function array_keys;
use function array_map;
use function array_merge;
use function dirname;
use function explode;
use function get_parent_class;
use function implode;
use function in_array;
use function ksort;
use function ltrim;
use function parse_str;
use function preg_match_all;
use function preg_replace;
use function rtrim;
use function str_replace;
use function strlen;
use function strtolower;
use function substr;

/**
 * A GET link must name every required parameter of its target's onGet in its href template
 *
 * Following a link expands the href with the source body, so an untemplated key is never
 * taken from the body and the target answers with a ParameterException.
 */
final class LinkTemplateTest extends TestCase
{
    private const RESOURCE_NS = 'MyVendor\BeMart\Resource\\';
    private const TEMPLATE_EXPRESSION = '/\{[^}]*\}/';
    private const RESOURCE_URI = '#^(page|app)://self/#';

    /**
     * ProductCopy's body carries the copy source as productCode and the new product as newProductCode.
     * No template key names the new product, and productCode would link to the source.
     */
    private const UNTEMPLATED = [
        'MyVendor\BeMart\Resource\Page\Admin\ProductCopy::onPost goProduct page://self/admin/product',
    ];

    /** @return array<string, array{class-string, string, string, string}> */
    public static function getLinks(): array
    {
        $cases = [];
        foreach (self::resourceClasses() as $class) {
            $reflection = new ReflectionClass($class);
            foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                if ($method->getDeclaringClass()->getName() !== $class) {
                    continue;
                }

                foreach ($method->getAttributes(Link::class) as $attribute) {
                    $link = $attribute->newInstance();
                    if (strtolower($link->method) !== 'get' || ! preg_match(self::RESOURCE_URI, $link->href)) {
                        continue;
                    }

                    $name = $class . '::' . $method->getName() . ' ' . $link->rel . ' ' . $link->href;
                    if (in_array($name, self::UNTEMPLATED, true)) {
                        continue;
                    }

                    $cases[$name] = [$class, $method->getName(), $link->rel, $link->href];
                }
            }
        }

        ksort($cases);

        return $cases;
    }

    /** @param class-string $class */
    #[DataProvider('getLinks')]
    public function testHrefNamesTheRequiredParametersOfTheTarget(string $class, string $method, string $rel, string $href): void
    {
        try {
            $target = $this->targetClass($href);
        } catch (ResourceNotFoundException $e) {
            self::markTestSkipped($class . '::' . $method . ' href "' . $href . '" does not resolve to a resource: ' . $e->getMessage());
        }

        $named = self::namedKeys($href);
        $missing = [];
        foreach ((new ReflectionMethod($target, 'onGet'))->getParameters() as $parameter) {
            if ($parameter->isOptional() || self::isInjected($parameter) || in_array($parameter->getName(), $named, true)) {
                continue;
            }

            $missing[] = $parameter->getName();
        }

        self::assertSame([], $missing, $class . '::' . $method . ' rel "' . $rel . '" href "' . $href . '" does not name the required parameter ' . implode(', ', $missing) . ' of ' . $target . '::onGet');
    }

    /** @return class-string */
    private function targetClass(string $href): string
    {
        $uri = (string) preg_replace(self::TEMPLATE_EXPRESSION, '', $href);
        $uri = explode('?', $uri)[0];
        $resource = Injector::getInstance('cli-fake-hal-app')->getInstance(ResourceInterface::class);
        $instance = $resource->newInstance($uri);
        $class = $instance::class;
        if ($instance instanceof WeavedInterface) {
            $class = get_parent_class($instance);
        }

        self::assertNotFalse($class, $href);

        return $class;
    }

    /** @return list<string> */
    private static function namedKeys(string $href): array
    {
        $keys = [];
        preg_match_all('/\{([^}]*)\}/', $href, $matches);
        foreach ($matches[1] as $expression) {
            foreach (explode(',', ltrim($expression, '+#./;?&')) as $variable) {
                $keys[] = rtrim(explode(':', $variable)[0], '*');
            }
        }

        $literal = explode('?', (string) preg_replace(self::TEMPLATE_EXPRESSION, '', $href), 2)[1] ?? '';
        parse_str($literal, $query);

        return array_merge($keys, array_map('strval', array_keys($query)));
    }

    /** A parameter with an attribute other than #[SensitiveParameter] gets its value from the resource parameter handlers, not from the request */
    private static function isInjected(ReflectionParameter $parameter): bool
    {
        foreach ($parameter->getAttributes() as $attribute) {
            if ($attribute->getName() !== SensitiveParameter::class) {
                return true;
            }
        }

        return false;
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
