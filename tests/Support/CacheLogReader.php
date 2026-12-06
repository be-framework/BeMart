<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Tests\Support;

use Koriym\SemanticLogger\LogJson;

use function array_column;

/** Reads the semantic log the resource cache writes, flattened across nested scopes */
final class CacheLogReader
{
    /** @return list<array<string, mixed>> */
    public function nodes(LogJson $log): array
    {
        $nodes = [];
        $walk = static function (array $node) use (&$walk, &$nodes): void {
            $nodes[] = $node;
            foreach ((array) ($node['log'] ?? []) as $child) {
                $walk((array) $child);
            }

            if (isset($node['close'])) {
                $walk((array) $node['close']);
            }
        };

        foreach ((array) ($log->toArray()['log'] ?? []) as $node) {
            $walk((array) $node);
        }

        return $nodes;
    }

    /** @return list<string> */
    public function types(LogJson $log): array
    {
        return array_column($this->nodes($log), 'type');
    }

    /**
     * The context of the first node of a type that is about the URI
     *
     * @return array<string, mixed>|null
     */
    public function contextOf(LogJson $log, string $type, string $uri): array|null
    {
        foreach ($this->nodes($log) as $node) {
            $context = (array) ($node['context'] ?? []);
            if ($node['type'] === $type && ($context['uri'] ?? $context['parent'] ?? null) === $uri) {
                return $context;
            }
        }

        return null;
    }
}
