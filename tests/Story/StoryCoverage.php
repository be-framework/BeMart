<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Tests\Story;

use LogicException;

use function array_diff;
use function array_filter;
use function array_intersect;
use function array_key_last;
use function array_keys;
use function array_map;
use function array_unique;
use function array_values;
use function assert;
use function count;
use function dirname;
use function explode;
use function file_get_contents;
use function file_put_contents;
use function implode;
use function in_array;
use function is_array;
use function is_file;
use function is_string;
use function json_decode;
use function ksort;
use function preg_match;
use function preg_match_all;
use function preg_quote;
use function preg_replace;
use function preg_replace_callback;
use function sort;
use function sprintf;
use function str_starts_with;
use function strlen;
use function strstr;
use function strtolower;
use function str_replace;
use function trim;

use const JSON_THROW_ON_ERROR;

/** ストーリーの行が宣言する `feature-*` と、ALPS の遷移のタグの突き合わせ。ALPS はテストを知らない。 */
final class StoryCoverage
{
    public const NO_FLOW = '(no feature tag)';
    public const FLOWS_MARKDOWN = 'docs/story-flows.md';
    public const STORIES = 'tests/Story/LinkStories.php';
    /** The tag vocabulary next to alps.json, in the form of asd's tag-vocabulary.md: each tag is the id of a `<dt>` */
    public const VOCABULARY = 'tags.html';

    private const TRANSITION_TYPES = ['safe', 'unsafe', 'idempotent'];
    /** The tags a row declares and the checks compare */
    private const TAG_PREFIX = 'feature-';
    private const DIAGRAM_URL = 'alps.json.html?tag=%s&tagOnly=1&label=title';
    /** The comment above a row: GitHub Pages publishes `docs/` there */
    private const ROW_LINK = '// @see https://be-framework.github.io/BeMart/' . self::DIAGRAM_URL;

    /** @var array<string, list<string>> feature tags by transition id */
    private array $transitions = [];

    /** @var list<string> every tag of any descriptor */
    private array $tags = [];

    public function __construct(private readonly string $root)
    {
        $alps = json_decode((string) file_get_contents($root . '/alps.json'), true, 512, JSON_THROW_ON_ERROR);
        assert(is_array($alps) && is_array($alps['alps']['descriptor'] ?? null));
        foreach ($alps['alps']['descriptor'] as $descriptor) {
            $tags = explode(' ', (string) ($descriptor['tag'] ?? ''));
            $this->tags = [...$this->tags, ...array_filter($tags)];
            $features = array_values(array_filter($tags, static fn (string $tag): bool => str_starts_with($tag, self::TAG_PREFIX)));
            if (! in_array($descriptor['type'] ?? null, self::TRANSITION_TYPES, true)) {
                continue;
            }

            $this->transitions[(string) $descriptor['id']] = $features;
        }
    }

    public static function forRepository(): self
    {
        return new self(dirname(__DIR__, 2));
    }

    /**
     * `feature-*` タグごとに、そのタグの遷移を、その機能領域を宣言したストーリーが辿るかどうか。
     * 機能領域のタグのない遷移は `(no feature tag)` にまとめ、どれかのストーリーが辿るかで分ける。
     *
     * @return array<string, array{followed: list<string>, unfollowed: list<string>}>
     */
    public function flowCoverage(): array
    {
        $any = [];
        $declared = [];
        foreach ($this->followingStories() as [, $flows, $rels]) {
            $any = [...$any, ...$rels];
            foreach ($flows as $flow) {
                $declared[$flow] = [...($declared[$flow] ?? []), ...$rels];
            }
        }

        $coverage = [];
        foreach ($this->transitions as $id => $flows) {
            foreach ($flows ?: [self::NO_FLOW] as $flow) {
                $followers = $flow === self::NO_FLOW ? $any : ($declared[$flow] ?? []);
                $coverage[$flow][in_array($id, $followers, true) ? 'followed' : 'unfollowed'][] = $id;
            }
        }

        ksort($coverage);

        return array_map(
            static fn (array $ids): array => ['followed' => $ids['followed'] ?? [], 'unfollowed' => $ids['unfollowed'] ?? []],
            $coverage,
        );
    }

    /**
     * 行が宣言した `feature-*` と、行が辿る遷移のタグの食い違い。宣言のない行は、ALPS にない rel だけを見る。
     * 辿る遷移は、golden のある行は golden が記録したもの、ない行は `#link=` のもの。
     *
     * @param list<string> $flows
     *
     * @return list<string>
     */
    public function flowMismatch(string $name, string $uri, array $flows): array
    {
        return $this->mismatch($this->goldenRels($name) ?? $this->relsOf($uri), $flows);
    }

    /**
     * @param list<string> $rels
     * @param list<string> $flows
     *
     * @return list<string>
     */
    private function mismatch(array $rels, array $flows): array
    {
        $mismatch = [];
        foreach (array_diff($flows, $this->flowTags()) as $flow) {
            $mismatch[] = sprintf('%s is not a feature tag in alps.json', $flow);
        }

        $carried = [];
        foreach ($rels as $rel) {
            if (! isset($this->transitions[$rel])) {
                $mismatch[] = sprintf('%s is not a transition in alps.json', $rel);
                continue;
            }

            // A transition in no feature area cannot contradict the row's feature areas
            if ($this->transitions[$rel] === []) {
                continue;
            }

            $tags = array_intersect($flows, $this->transitions[$rel]);
            if ($flows !== [] && $tags === []) {
                $mismatch[] = sprintf('%s has none of %s', $rel, implode(' ', $flows));
            }

            $carried = [...$carried, ...$tags];
        }

        foreach (array_diff($flows, $carried, array_diff($flows, $this->flowTags())) as $flow) {
            $mismatch[] = sprintf('%s is carried by none of the followed transitions', $flow);
        }

        return $mismatch;
    }

    /**
     * ストーリーと ALPS の食い違い。どれかが空でなければ食い違っている。
     *
     * - unknown: ストーリーの URI にある rel が、ALPS の遷移にない（`<rel>`）
     * - flow: 行が宣言した `feature-*` が、ALPS にない、辿る遷移のタグと合わない、または辿る遷移に `feature-*` があるのに宣言しない（`<ストーリー名>: <理由>`）
     * - golden: golden を照合する行に golden がない（`<ストーリー名>: no golden; …`）
     *
     * @return array{unknown: list<string>, flow: list<string>, golden: list<string>}
     */
    public function drift(): array
    {
        $drift = ['unknown' => [], 'flow' => [], 'golden' => []];
        foreach (array_keys($this->goldenBacked()) as $name) {
            if (! is_file($this->goldenFile($name))) {
                $drift['golden'][] = sprintf('%s: no golden; record it with UPDATE_GOLDEN=1', $name);
            }
        }

        foreach ($this->stories() as $name => [$uri, $flows, $rels]) {
            foreach ($this->relsOf($uri) as $rel) {
                if (! isset($this->transitions[$rel])) {
                    $drift['unknown'][] = $rel;
                }
            }

            foreach ($rels as $rel) {
                if ($flows === [] && ($this->transitions[$rel] ?? []) !== []) {
                    $drift['flow'][] = sprintf('%s: follows %s of %s but declares no feature', $name, $rel, implode(' ', $this->transitions[$rel]));
                }
            }

            foreach ($this->mismatch($rels, $flows) as $reason) {
                $drift['flow'][] = sprintf('%s: %s', $name, $reason);
            }
        }

        $drift['unknown'] = array_values(array_unique($drift['unknown']));

        return $drift;
    }

    /**
     * `feature-*` タグごとの、公開の ALPS 図の URL・その機能領域を宣言したストーリーの行・その機能領域を宣言したストーリーが辿らない遷移。
     * `docs/` に置くので、図へのリンクは相対にする。
     */
    public function flowsMarkdown(): string
    {
        $stories = [];
        foreach ($this->followingStories() as $name => [, $flows]) {
            foreach ($flows as $flow) {
                $stories[$flow][] = $name;
            }
        }

        $lines = [
            '# 機能領域とストーリー',
            '',
            '`composer story:flows` が生成する。手で編集しない。',
            '',
            'ストーリーは `tests/Story/LinkStories.php` の行で、末尾の `feature-*` が、その行が辿る ALPS の機能領域を示す。',
            '',
            '| 機能領域 | ALPS の図 | ストーリー | 宣言したストーリーが辿らない遷移 |',
            '|---|---|---|---|',
        ];
        foreach ($this->flowCoverage() as $flow => $transitions) {
            $diagram = $flow === self::NO_FLOW ? '-' : sprintf('[図](' . self::DIAGRAM_URL . ')', $flow);
            $lines[] = sprintf(
                '| `%s` | %s | %s | %s |',
                $flow,
                $diagram,
                $this->cell($stories[$flow] ?? []),
                $this->cell($transitions['unfollowed'], '`'),
            );
        }

        return implode("\n", $lines) . "\n";
    }

    public function isFlowsMarkdownCurrent(): bool
    {
        return file_get_contents($this->root . '/' . self::FLOWS_MARKDOWN) === $this->flowsMarkdown();
    }

    public function writeFlowsMarkdown(): void
    {
        file_put_contents($this->root . '/' . self::FLOWS_MARKDOWN, $this->flowsMarkdown());
    }

    /**
     * `LinkStories.php` に、`feature-*` を宣言した行ごとに、その行の機能領域で絞った公開の ALPS 図へのリンクを書いたもの。
     * 行は `'<ストーリー名>' => [` の形で 1 つだけ書く。
     *
     * @throws LogicException 行がその形で 1 つだけ書かれていない
     */
    public function linkedStories(): string
    {
        $stale = '/^[ \t]*' . preg_quote((string) strstr(self::ROW_LINK, '%s', true), '/') . '.*\n/m';
        $source = (string) preg_replace($stale, '', (string) file_get_contents($this->root . '/' . self::STORIES));
        foreach ($this->stories() as $name => [, $flows]) {
            $key = sprintf("'%s' => [", str_replace(['\\', "'"], ['\\\\', "\\'"], $name));
            $link = $flows === [] ? '' : sprintf(self::ROW_LINK, implode(',', $flows));
            $source = (string) preg_replace_callback(
                '/^([ \t]*)' . preg_quote($key, '/') . '/m',
                static fn (array $match): string => $link === '' ? $match[0] : $match[1] . $link . "\n" . $match[0],
                $source,
                -1,
                $count,
            );
            if ($count !== 1) {
                throw new LogicException(sprintf('Write the story "%s" as exactly one row %s in %s; found %d.', $name, $key, self::STORIES, $count));
            }
        }

        return $source;
    }

    public function isLinkedStoriesCurrent(): bool
    {
        return file_get_contents($this->root . '/' . self::STORIES) === $this->linkedStories();
    }

    public function writeLinkedStories(): void
    {
        file_put_contents($this->root . '/' . self::STORIES, $this->linkedStories());
    }

    public function goldenFile(string $name): string
    {
        return sprintf('%s/tests/Story/golden/%s.stree.txt', $this->root, trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), '-'));
    }

    /**
     * golden が記録した、辿った順の rel。4xx・5xx で終わったリクエストも、その遷移を辿ったものとして数える。
     *
     * `link_request` の直下の `resource_request` が、順に、開始 URI、次のリンク、または 201・303 の Location の GET。
     *
     * @return list<string>
     */
    public function followedRels(string $golden): array
    {
        $links = [];
        $codes = [];
        $inResponse = false;
        foreach (explode("\n", $golden) as $line) {
            if (preg_match('/^├── links\[\d+\]: [a-z]+:(\w+)$/u', $line, $match) === 1) {
                $links[] = $match[1];
            } elseif (preg_match('/^[├└]── /u', $line) === 1) {
                $inResponse = false;
                if (preg_match('/^[├└]── resource_request /u', $line) === 1) {
                    $codes[] = null;
                }
            } elseif (preg_match('/^(?:│   |    )└── close resource_response$/u', $line) === 1) {
                $inResponse = true;
            } elseif ($inResponse && preg_match('/^(?:│   |    )    [├└]── code: (\d+)$/u', $line, $match) === 1) {
                $codes[array_key_last($codes)] = (int) $match[1];
            }
        }

        $followed = [];
        $next = 0;
        foreach ($codes as $i => $code) {
            $isLocation = $i > 0 && in_array($codes[$i - 1], [201, 303], true);
            if ($i === 0 || $isLocation) {
                continue;
            }

            if (isset($links[$next])) {
                $followed[] = $links[$next];
            }

            $next++;
        }

        return $followed;
    }

    public function transitionCount(): int
    {
        return count($this->transitions);
    }

    /**
     * 辿るストーリーに、`feature-*` を宣言しない行しかない遷移。
     *
     * @return list<string>
     */
    public function followedWithoutFlow(): array
    {
        $withFlow = [];
        $withoutFlow = [];
        foreach ($this->followingStories() as [, $flows, $rels]) {
            if ($flows === []) {
                $withoutFlow = [...$withoutFlow, ...$rels];
            } else {
                $withFlow = [...$withFlow, ...$rels];
            }
        }

        $rels = array_values(array_diff(array_unique($withoutFlow), $withFlow));
        sort($rels);

        return $rels;
    }

    /**
     * `alps.json` で使うのに語彙にないタグと、語彙にあるのにどの descriptor も使わないタグ。
     *
     * @return list<string>
     */
    public function vocabularyMismatch(): array
    {
        preg_match_all('/<dt\b[^>]*\bid="([^"]+)"/', (string) file_get_contents($this->root . '/' . self::VOCABULARY), $matches);
        $defined = $matches[1];
        $used = array_values(array_unique($this->tags));
        $mismatch = [];
        foreach (array_diff($used, $defined) as $tag) {
            $mismatch[] = sprintf('%s is used in alps.json but not defined in %s', $tag, self::VOCABULARY);
        }

        foreach (array_diff($defined, $used) as $tag) {
            $mismatch[] = sprintf('%s is defined in %s but no descriptor of alps.json uses it', $tag, self::VOCABULARY);
        }

        return $mismatch;
    }

    /** @return list<string> */
    private function flowTags(): array
    {
        $tags = [];
        foreach ($this->transitions as $flows) {
            $tags = [...$tags, ...$flows];
        }

        return array_values(array_unique($tags));
    }

    /** @param list<string> $items */
    private function cell(array $items, string $quote = ''): string
    {
        if ($items === []) {
            return '-';
        }

        return implode('<br>', array_map(static fn (string $item): string => $quote . str_replace('|', '\\|', $item) . $quote, $items));
    }

    /**
     * 辿るストーリーの URI・`feature-*`・辿った rel。golden を照合する行の rel は golden が記録した順、SQL で流す行とファイルを送る行は URI のとおり。
     *
     * @return array<string, array{string, list<string>, list<string>}>
     */
    private function followingStories(): array
    {
        $stories = [];
        foreach ($this->goldenBacked() as $name => $row) {
            $stories[$name] = [$row[0], $this->flows($row[4] ?? []), $this->goldenRels($name) ?? $this->relsOf($row[0])];
        }

        foreach (LinkStories::persisted() as $name => $row) {
            $stories[$name] = [$row[0], $this->flows($row[4] ?? []), $this->relsOf($row[0])];
        }

        foreach (LinkStories::uploads() as $name => $row) {
            $stories[$name] = [$row[0], $this->flows($row[5]), $this->relsOf($row[0])];
        }

        return $stories;
    }

    /** @return list<string>|null golden が記録した rel。golden がなければ null */
    private function goldenRels(string $name): array|null
    {
        $golden = $this->goldenFile($name);

        return is_file($golden) ? array_values(array_unique($this->followedRels((string) file_get_contents($golden)))) : null;
    }

    /** @return array<string, array<array-key, mixed>> */
    private function goldenBacked(): array
    {
        return LinkStories::followable() + LinkStories::forAdminOrders() + LinkStories::forMembers() + LinkStories::forBuyers();
    }

    /**
     * 辿るストーリーと、辿れないことを示すストーリーの URI・`feature-*`・辿る rel（辿れないストーリーは URI のとおり）。
     *
     * @return array<string, array{string, list<string>, list<string>}>
     */
    private function stories(): array
    {
        $stories = $this->followingStories();
        foreach (LinkStories::unfollowable() as $name => $row) {
            $stories[$name] = [$row[0], $this->flows($row[2]), $this->relsOf($row[0])];
        }

        return $stories;
    }

    /**
     * @param string|list<string> $flow
     *
     * @return list<string>
     */
    private function flows(string|array $flow): array
    {
        return is_string($flow) ? [$flow] : $flow;
    }

    /** @return list<string> */
    private function relsOf(string $uri): array
    {
        $fragment = strstr($uri, '#link=');
        if ($fragment === false || strlen($fragment) === 0) {
            return [];
        }

        preg_match_all('/(?:#link=|,)[a-z]+:(\w+)/', $fragment, $matches);

        return array_values(array_unique($matches[1]));
    }
}
