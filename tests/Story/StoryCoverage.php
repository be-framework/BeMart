<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Tests\Story;

use BEAR\ApiDoc\Annotation\Alps;
use DOMDocument;
use DOMElement;
use DOMXPath;
use LogicException;
use Normalizer;
use ReflectionAttribute;
use ReflectionMethod;
use RuntimeException;

use function array_column;
use function array_diff;
use function array_fill_keys;
use function array_filter;
use function array_intersect;
use function array_key_first;
use function array_key_last;
use function array_keys;
use function array_map;
use function array_merge;
use function array_slice;
use function array_unique;
use function array_values;
use function assert;
use function basename;
use function class_exists;
use function count;
use function dirname;
use function explode;
use function file_get_contents;
use function file_put_contents;
use function glob;
use function implode;
use function in_array;
use function is_array;
use function is_dir;
use function is_file;
use function is_string;
use function json_decode;
use function ksort;
use function ltrim;
use function mb_strlen;
use function mb_strtolower;
use function mb_substr;
use function method_exists;
use function mkdir;
use function preg_match;
use function preg_match_all;
use function preg_quote;
use function preg_replace;
use function preg_replace_callback;
use function proc_close;
use function proc_open;
use function rawurldecode;
use function rawurlencode;
use function rmdir;
use function rtrim;
use function scandir;
use function sort;
use function sprintf;
use function str_contains;
use function str_ends_with;
use function str_replace;
use function str_starts_with;
use function stream_get_contents;
use function strlen;
use function strrpos;
use function strstr;
use function strtok;
use function strtolower;
use function strtoupper;
use function substr;
use function token_get_all;
use function trim;
use function uasort;
use function ucwords;
use function uniqid;
use function unlink;
use function uri_template;

use const JSON_THROW_ON_ERROR;
use const LIBXML_NOERROR;
use const LIBXML_NOWARNING;
use const PHP_BINARY;
use const PREG_OFFSET_CAPTURE;
use const PREG_SET_ORDER;

/**
 * ストーリーの行が宣言する `flow-*`（ユーザーストーリー）と、ALPS の遷移のタグの突き合わせ。ALPS はテストを知らない。
 *
 * @psalm-type UserStory = array{title: string, summary: string, actor: string, start: string, startUri: string, goal: string, goalText: string, evidence: string, pending: string}
 * @psalm-type Step = array{rel: string, reached: bool, path: string|null, method: string|null, code: int|null, params: array<string, string>, records: list<string>}
 */
final class StoryCoverage
{
    public const NO_FLOW = '(no story)';
    public const FLOWS_MARKDOWN = 'docs/story-flows.md';
    public const STORIES = 'tests/Story/LinkStories.php';
    public const STORY_DOCS = 'docs/stories';
    /** The tag vocabulary next to alps.json, in the form of asd's tag-vocabulary.md: each tag is the id of a `<dt>` */
    public const VOCABULARY = 'tags.html';

    private const TRANSITION_TYPES = ['safe', 'unsafe', 'idempotent'];
    /** The tags a row declares and the checks compare */
    private const TAG_PREFIX = 'flow-';
    private const FEATURE_PREFIX = 'feature-';
    private const DIAGRAM_URL_TEMPLATE = 'https://be-framework.github.io/BeMart/alps.json.html{?tag,tagOnly,label,title}';
    private const GITHUB = 'https://github.com/be-framework/BeMart/blob/1.x/';
    private const GOLDEN_SUFFIX = '.stree.txt';
    /** story-docs が URL のこの位置にストーリーの `flow-*` を入れる */
    private const FLOW_PLACEHOLDER = '{flow}';
    /** 存在しないディレクトリ。HTTP・HTML のログは gitignore で、ポートと時刻が実行ごとに違うので、commit するページに入れない */
    private const NO_LOG = '/nonexistent/story-log';
    /** HttpStoryTest と HtmlStoryTest がストーリーごとのログを `http/` と `html/` に書くディレクトリ */
    private const STORY_LOG = 'tests/Http/log';
    /** story-docs が golden を記録する行のプロバイダ。`followable()` は `forGuests()` と `forAdmins()` を合わせたもの */
    private const DOCUMENTED_PROVIDERS = 'followable,forAdminOrders,forMembers,forBuyers';
    private const PAGE_NAMESPACE = 'MyVendor\\BeMart\\Resource\\Page\\';
    private const ACTORS = ['customer' => 'お客さま', 'admin' => '管理者'];
    /** A step shows a value longer than VALUE_LIMIT characters as its first VALUE_HEAD and `…`; the URI block keeps it whole */
    private const VALUE_LIMIT = 24;
    private const VALUE_HEAD = 12;

    /** @var array<string, list<string>> user-story tags by transition id */
    private array $transitions = [];

    /** @var array<string, string> the state each transition leads to, by transition id */
    private array $targets = [];

    /** @var array<string, true> the states some transition leads to */
    private array $states = [];

    /** @var list<string> the transitions that change state (unsafe or idempotent) */
    private array $changes = [];

    /** @var list<string> the transitions that change state and carry no `feature-*` */
    private array $unfeatured = [];

    /** @var list<string> every tag of any descriptor */
    private array $tags = [];

    /** @var array<string, string> the title of each descriptor that has one, by id */
    private array $titles = [];

    /** @var array<string, UserStory>|null */
    private array|null $userStories = null;

    public function __construct(
        private readonly string $root,
        private readonly string $diagramUrlTemplate = self::DIAGRAM_URL_TEMPLATE,
        private readonly string $sourceBaseUrl = self::GITHUB,
    ) {
        $alps = json_decode((string) file_get_contents($root . '/alps.json'), true, 512, JSON_THROW_ON_ERROR);
        assert(is_array($alps) && is_array($alps['alps']['descriptor'] ?? null));
        foreach ($alps['alps']['descriptor'] as $descriptor) {
            $id = (string) $descriptor['id'];
            $tags = explode(' ', (string) ($descriptor['tag'] ?? ''));
            $this->tags = [...$this->tags, ...array_filter($tags)];
            $flows = array_values(array_filter($tags, static fn (string $tag): bool => str_starts_with($tag, self::TAG_PREFIX)));
            if (! in_array($descriptor['type'] ?? null, self::TRANSITION_TYPES, true)) {
                continue;
            }

            $this->transitions[$id] = $flows;
            $this->targets[$id] = ltrim((string) ($descriptor['rt'] ?? ''), '#');
            if (($descriptor['type'] ?? null) !== 'safe') {
                $this->changes[] = $id;
                if (array_filter($tags, static fn (string $tag): bool => str_starts_with($tag, self::FEATURE_PREFIX)) === []) {
                    $this->unfeatured[] = $id;
                }
            }
        }

        $this->states = array_fill_keys($this->targets, true);
        $this->titles = self::titlesOf($alps['alps']['descriptor']);
    }

    public static function forRepository(): self
    {
        return new self(dirname(__DIR__, 2));
    }

    /**
     * `flow-*` タグごとに、そのタグの遷移を、そのストーリーを宣言した行が辿るかどうか。
     * ストーリーのタグのない遷移は `(no story)` にまとめ、どれかの行が辿るかで分ける。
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
     * 行が宣言した `flow-*` と、行が辿る遷移のタグの食い違い。宣言のない行は、ALPS にない rel だけを見る。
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
            $mismatch[] = sprintf('%s is not a story tag in alps.json', $flow);
        }

        $carried = [];
        foreach ($rels as $rel) {
            if (! isset($this->transitions[$rel])) {
                $mismatch[] = sprintf('%s is not a transition in alps.json', $rel);
                continue;
            }

            // A transition in no story cannot contradict the row's stories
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
     * - flow: 行が宣言した `flow-*` が、ALPS にない、辿る遷移のタグと合わない、または辿る遷移に `flow-*` があるのに宣言しない（`<ストーリー名>: <理由>`）
     * - golden: golden を照合する行に golden がない（`<ストーリー名>: no golden; …`）、2 つの行が同じ golden に書く、または golden の
     *   ファイル名が NFC でないか、どの行の golden でもない（`<ファイル名>: …`）
     *
     * @return array{unknown: list<string>, flow: list<string>, golden: list<string>}
     */
    public function drift(): array
    {
        $drift = ['unknown' => [], 'flow' => [], 'golden' => []];
        $expected = [];
        foreach (array_keys($this->goldenBacked()) as $name) {
            $file = $this->goldenFile($name);
            if (isset($expected[$file])) {
                $drift['golden'][] = sprintf('%s and %s: both rows write %s; change one of the names', $expected[$file], $name, basename($file));
            }

            $expected[$file] = $name;
            if (! is_file($file)) {
                $drift['golden'][] = sprintf('%s: no golden; run phpunit and accept with `composer story:accept`', $name);
            }
        }

        // macOS and Linux keep the name as written, so a decomposed name would match on one and miss on the other
        foreach (glob($this->root . '/tests/Story/golden/*' . self::GOLDEN_SUFFIX) ?: [] as $file) {
            if (! Normalizer::isNormalized(basename($file), Normalizer::FORM_C)) {
                $drift['golden'][] = sprintf('%s: the file name is not NFC', basename($file));
            } elseif (! isset($expected[$file])) {
                $drift['golden'][] = sprintf('%s: no row records this golden; rename it to its row or remove it', basename($file));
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
                    $drift['flow'][] = sprintf('%s: follows %s of %s but declares no story', $name, $rel, implode(' ', $this->transitions[$rel]));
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
     * ユーザーストーリーの索引。先頭に一覧（✓ は始まりから終わりまで通す行があるもの）、続いてストーリーごとの節（storySection()）、
     * 最後に網羅と機能領域。図へのリンクは GitHub Pages、テストコードと golden へのリンクは GitHub の `1.x` に向ける。
     */
    public function flowsMarkdown(): string
    {
        $rows = [];
        foreach ($this->followingStories() as $name => [$uri, $flows, $rels]) {
            // A golden gives the rels in order with the page each landed on, repeats kept and failed requests left out;
            // the URI rels are all a row without one has
            $golden = $this->goldenFile($name);
            $recorded = is_file($golden) ? (string) file_get_contents($golden) : null;
            $steps = $recorded === null ? array_map(static fn (string $rel): array => [$rel, null], $rels) : $this->reachedSteps($recorded);
            $reached = array_unique(array_column($steps, 0));
            foreach ($flows as $flow) {
                $rows[$flow][$name] = [$uri, $steps, count($reached), $recorded === null ? 0 : count($this->requests($recorded)), $flows];
            }
        }

        $endToEnd = $this->endToEnd();
        $lineOf = $this->rowLines();
        $lines = [
            '# ユーザーストーリー',
            '',
            '`composer story:flows` が `tags.html`・`alps.json`・`tests/Story/LinkStories.php` から作る。手で編集しない。✓ は始まりから終わりまで通すテストの行があるストーリー。テストごとの記録は [stories/index.md](stories/index.md)。',
        ];
        foreach (self::ACTORS as $actor => $heading) {
            $lines = [...$lines, '', '## ' . $heading, ''];
            foreach ($this->userStories() as $flow => $story) {
                if ($story['actor'] === $actor) {
                    $lines[] = sprintf('- [%s](#%s) %s', $story['title'], $flow, $this->walkMark($flow, $endToEnd));
                }
            }
        }

        foreach (self::ACTORS as $actor => $heading) {
            $lines = [...$lines, '', '## ' . $heading . 'のストーリー'];
            foreach ($this->userStories() as $flow => $story) {
                if ($story['actor'] !== $actor) {
                    continue;
                }

                $walking = $rows[$flow] ?? [];
                // The longest row by distinct reached rels, then by requests, so a tie goes to the row that does more
                uasort($walking, static fn (array $a, array $b): int => [$b[2], $b[3]] <=> [$a[2], $a[3]]);
                $representative = $endToEnd[$flow][0] ?? array_key_first($walking);
                $lines = [...$lines, ...$this->storySection($flow, $story, $walking, $representative, $lineOf)];
            }
        }

        $lines = [
            ...$lines,
            '',
            '## 網羅',
            '',
            '始まりから終わりまで通す行があるかが主な物差し。決まりは [`tests/Story/README.md`](' . $this->sourceBaseUrl . 'tests/Story/README.md) にある。',
            '',
            '| ストーリー | 通す | 辿った遷移 | 辿っていない遷移 |',
            '|---|---|---|---|',
        ];
        $coverage = $this->flowCoverage();
        foreach ($this->userStories() as $flow => $story) {
            $transitions = $coverage[$flow] ?? ['followed' => [], 'unfollowed' => []];
            $lines[] = sprintf(
                '| [%s](#%s) | %s | %d / %d | %s |',
                $story['title'],
                $flow,
                $this->walkMark($flow, $endToEnd),
                count($transitions['followed']),
                count($transitions['followed']) + count($transitions['unfollowed']),
                $this->cell($transitions['unfollowed'], '`'),
            );
        }

        $untagged = $coverage[self::NO_FLOW]['unfollowed'] ?? [];
        $lines[] = sprintf('| ストーリーのない遷移 | - | %d / %d | %s |', count($coverage[self::NO_FLOW]['followed'] ?? []), count($coverage[self::NO_FLOW]['followed'] ?? []) + count($untagged), $this->cell($untagged, '`'));

        $lines = [...$lines, '', '## 機能領域', '', '`feature-*` は図を絞り込むための機能領域で、状態を変える遷移はどれかに入る。網羅の対象ではない。', ''];
        foreach ($this->definitions('feature-') as $tag => $definition) {
            $lines[] = sprintf('- [%s](%s) <sub><code>%s</code></sub>', $definition['title'], $this->diagramUrl([$tag]), $tag);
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
     * `vendor/bin/story-docs` の起動コマンドと引数。
     *
     * @return non-empty-list<string>
     */
    private function storyDocsArguments(string $out, string $logDir): array
    {
        return [
            PHP_BINARY,
            $this->root . '/vendor/bin/story-docs',
            '--out=' . $out,
            '--stories=' . self::STORIES,
            '--method=' . self::DOCUMENTED_PROVIDERS,
            '--http-log=' . $logDir . '/http',
            '--html-log=' . $logDir . '/html',
            '--screen-log=' . $logDir . '/screen',
            '--alps-url=' . str_replace(rawurlencode(self::FLOW_PLACEHOLDER), self::FLOW_PLACEHOLDER, $this->diagramUrl([self::FLOW_PLACEHOLDER])),
            '--alps-embed',
            '--source-url=' . $this->sourceBaseUrl . '{path}#L{line}',
        ];
    }

    /** @throws RuntimeException story-docs が失敗した */
    private function generateStoryDocs(string $out, string $logDir): void
    {
        $process = proc_open($this->storyDocsArguments($out, $logDir), [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $this->root);
        if ($process === false) {
            throw new RuntimeException('story-docs を起動できない');
        }

        $output = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
        if (proc_close($process) !== 0) {
            throw new RuntimeException('story-docs が失敗した: ' . $output);
        }
    }

    /** @return list<string> the `*.md` file names of a directory */
    private function storyPages(string $dir): array
    {
        return array_values(array_filter(is_dir($dir) ? scandir($dir) : [], static fn (string $file): bool => str_ends_with($file, '.md')));
    }

    /** docs/stories を作り直す。なくなったストーリーのページは残さない */
    public function writeStoryDocs(): void
    {
        $this->rewriteStoryDocs(self::NO_LOG);
    }

    /**
     * GitHub Pages に出す docs/stories を、HttpStoryTest と HtmlStoryTest が書いたログと、story-screens が撮った画面を入れて作り直す。commit しない。
     *
     * @throws RuntimeException ログがない
     */
    public function writePublishedStoryDocs(): void
    {
        $logDir = $this->root . '/' . self::STORY_LOG;
        foreach (['http', 'html'] as $test) {
            if ((glob($logDir . '/' . $test . '/*.log') ?: []) === []) {
                throw new RuntimeException(self::STORY_LOG . '/' . $test . ' にストーリーのログがない。先に HttpStoryTest と HtmlStoryTest を走らせる');
            }
        }

        $this->rewriteStoryDocs($logDir);
    }

    private function rewriteStoryDocs(string $logDir): void
    {
        $out = $this->root . '/' . self::STORY_DOCS;
        foreach ($this->storyPages($out) as $page) {
            unlink($out . '/' . $page);
        }

        $this->generateStoryDocs($out, $logDir);
    }

    public function isStoryDocsCurrent(): bool
    {
        $out = $this->root . '/' . self::STORY_DOCS;
        // ALPS 図へのリンクは出力先からの相対パスで書かれるので、docs/stories と同じ深さに作って比べる
        $temporary = dirname($out) . '/' . uniqid('.story-docs-', true);
        mkdir($temporary);
        try {
            $this->generateStoryDocs($temporary, self::NO_LOG);
            $generated = $this->storyPages($temporary);
            $current = $generated === $this->storyPages($out);
            foreach ($current ? $generated : [] as $page) {
                $current = $current && file_get_contents($temporary . '/' . $page) === file_get_contents($out . '/' . $page);
            }
        } finally {
            foreach ($this->storyPages($temporary) as $page) {
                unlink($temporary . '/' . $page);
            }

            rmdir($temporary);
        }

        return $current;
    }

    /**
     * `LinkStories.php` に、`flow-*` を宣言した行ごとに、その行のストーリーで絞った公開の ALPS 図への URL を `'alps'` キーとして書いたもの。
     * 行は `'<ストーリー名>' => [` の形で 1 つだけ書く。
     *
     * @throws LogicException 行がその形で 1 つだけ書かれていない
     */
    public function linkedStories(): string
    {
        $source = (string) file_get_contents($this->root . '/' . self::STORIES);
        $source = (string) preg_replace("/^[ \t]*'alps' => '[^']*',\n/m", '', $source);
        foreach ($this->stories() as $name => [, $flows]) {
            $key = sprintf("'%s' => [", str_replace(['\\', "'"], ['\\\\', "\\'"], $name));
            $pattern = '/^([ \t]*)' . preg_quote($key, '/') . '/m';
            $count = preg_match_all($pattern, $source, $matches, PREG_OFFSET_CAPTURE);
            if ($count !== 1) {
                throw new LogicException(sprintf('Write the story "%s" as exactly one row %s in %s; found %d.', $name, $key, self::STORIES, (int) $count));
            }

            if ($flows === []) {
                continue;
            }

            $indent = $matches[1][0][0];
            $openBracketPos = $matches[0][0][1] + strlen($matches[0][0][0]) - 1;
            $closeBracketPos = $this->closingBracketPos($source, $openBracketPos);
            $lineStart = (int) strrpos(substr($source, 0, $closeBracketPos), "\n");
            if ($lineStart < $openBracketPos) {
                throw new LogicException(sprintf('Write the story "%s" over several lines in %s.', $name, self::STORIES));
            }

            $head = substr($source, 0, $lineStart + 1);
            $lastElement = rtrim($head);
            if (! str_ends_with($lastElement, ',') && ! str_ends_with($lastElement, '[')) {
                $head = $lastElement . ",\n";
            }

            $alpsLine = sprintf("%s    'alps' => '%s',\n", $indent, $this->diagramUrl($flows, $name));
            $source = $head . $alpsLine . substr($source, $lineStart + 1);
        }

        return $source;
    }

    private function closingBracketPos(string $source, int $openBracketPos): int
    {
        $depth = 0;
        $offset = $openBracketPos;
        foreach (token_get_all('<?php ' . substr($source, $openBracketPos)) as $i => $token) {
            if ($i === 0) {
                continue;
            }

            $text = is_array($token) ? $token[1] : $token;
            if ($text === '[') {
                $depth++;
            } elseif ($text === ']') {
                $depth--;
                if ($depth === 0) {
                    return $offset;
                }
            }

            $offset += strlen($text);
        }

        throw new LogicException('Unclosed story array in ' . self::STORIES);
    }

    public function isLinkedStoriesCurrent(): bool
    {
        return file_get_contents($this->root . '/' . self::STORIES) === $this->linkedStories();
    }

    public function writeLinkedStories(): void
    {
        file_put_contents($this->root . '/' . self::STORIES, $this->linkedStories());
    }

    /** Letters, their marks and digits of any script stay, other runs become `-`, in NFC */
    public function goldenFile(string $name): string
    {
        // Lower-casing a letter can leave its kept mark uncomposed, so normalize after it
        $normalized = (string) Normalizer::normalize(mb_strtolower($name), Normalizer::FORM_C);

        return sprintf('%s/tests/Story/golden/%s%s', $this->root, trim((string) preg_replace('/[^\p{L}\p{M}\p{N}]+/u', '-', $normalized), '-'), self::GOLDEN_SUFFIX);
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
        return array_map(static fn (array $step): string => $step[0], $this->steps($golden));
    }

    /**
     * golden が記録した、辿った順の rel のうち、着いたものと、着いたページの path（GET で着いたときだけ。POST などの応答は
     * そのページの状態とは限らないので null）。着いたのは、そのリクエストと、201・303 なら Location の GET が 4xx・5xx でないもの。
     *
     * @return list<array{string, string|null}>
     */
    public function reachedSteps(string $golden): array
    {
        return array_values(array_map(static fn (array $step): array => [$step[0], $step[2]], array_filter($this->steps($golden), static fn (array $step): bool => $step[1])));
    }

    /**
     * 行が、ストーリーを始まりの状態から終わりの状態まで通すか。
     *
     * 始まりに入るのは、始まりのページ（`data-start-uri`）を開いたとき: 行の URI のページか、辿った rel が着いたページ。
     * 入った後、ストーリーの状態を変える遷移（unsafe・idempotent）を 1 つ辿り（ストーリーにそれがあるとき）、終わりの状態に
     * 着けば通す。
     *
     * @param list<array{string, string|null}> $steps the rels the row reached, in order, with the path each landed on (null when unknown)
     */
    public function walksThrough(string $uri, array $steps, string $flow): bool
    {
        return $this->walk($uri, $steps, $flow)['goal'] !== null;
    }

    /**
     * walksThrough() の判定。通せば、終わりの状態に着いた step のキー（goal）。通さなければ goal は null で、そのわけとして、
     * 終わりの状態に着く step があるか（reached）、そのどれかが始まりから入ったあとか（entered）、ストーリーに状態を変える遷移が
     * あるか（changes）、そのどれかをどこかで通ったか（passed）。
     *
     * @param array<int, array{string, string|null}> $steps
     *
     * @return array{goal: int|null, reached: bool, entered: bool, changes: bool, passed: bool}
     */
    private function walk(string $uri, array $steps, string $flow): array
    {
        $story = $this->userStories()[$flow] ?? null;
        if ($story === null) {
            return ['goal' => null, 'reached' => false, 'entered' => false, 'changes' => false, 'passed' => false];
        }

        $changes = array_filter($this->changes, fn (string $id): bool => in_array($flow, $this->transitions[$id], true));
        $changed = $changes === [];
        $entered = $this->pathOf($uri) === $story['startUri'];
        $reached = false;
        $enteredGoal = false;
        $passed = false;
        foreach ($steps as $i => [$rel, $path]) {
            $passed = $passed || in_array($rel, $changes, true);
            $changed = $changed || ($entered && in_array($rel, $changes, true));
            if (($this->targets[$rel] ?? null) === $story['goal']) {
                if ($entered && $changed) {
                    return ['goal' => $i, 'reached' => true, 'entered' => true, 'changes' => $changes !== [], 'passed' => $passed];
                }

                $reached = true;
                $enteredGoal = $enteredGoal || $entered;
            }

            $entered = $entered || $path === $story['startUri'];
        }

        return ['goal' => null, 'reached' => $reached, 'entered' => $enteredGoal, 'changes' => $changes !== [], 'passed' => $passed];
    }

    /**
     * 始まりから終わりまで通す行がないのに保留の印（`<p data-role="pending">`）もないストーリーと、印があるのに通す行があるストーリー。
     *
     * @return list<string>
     */
    public function pendingMismatch(): array
    {
        $mismatch = [];
        foreach ($this->endToEnd() as $flow => $rows) {
            $pending = $this->userStories()[$flow]['pending'];
            if ($rows === [] && $pending === '') {
                $mismatch[] = sprintf('%s has no row that walks it from its start to its goal; add one, or give its <dd> in %s a <p data-role="pending"> with the reason', $flow, self::VOCABULARY);
            }

            if ($rows !== [] && $pending !== '') {
                $mismatch[] = sprintf('%s is marked pending in %s but "%s" walks it; remove the mark', $flow, self::VOCABULARY, $rows[0]);
            }
        }

        return $mismatch;
    }

    /** @param array<string, list<string>> $endToEnd */
    private function walkMark(string $flow, array $endToEnd): string
    {
        return match (true) {
            $endToEnd[$flow] !== [] => '✓',
            $this->userStories()[$flow]['pending'] !== '' => '保留',
            default => '—',
        };
    }

    /**
     * ストーリーごとに、始まりの状態から終わりの状態まで通す行。どの行も通さないストーリーは空。
     *
     * @return array<string, list<string>>
     */
    public function endToEnd(): array
    {
        $walked = array_map(static fn (): array => [], $this->userStories());
        $goldenBacked = $this->goldenBacked();
        foreach ($this->followingStories() as $name => [$uri, $flows]) {
            $golden = $this->goldenFile($name);
            // A row without a golden asserts the end it reaches in its own test; the pages its links land on are not recorded
            $steps = isset($goldenBacked[$name]) && is_file($golden)
                ? $this->reachedSteps((string) file_get_contents($golden))
                : array_map(static fn (array $link): array => [$link[0], null], $this->linksOf($uri));
            foreach ($flows as $flow) {
                if ($this->walksThrough($uri, $steps, $flow)) {
                    $walked[$flow][] = $name;
                }
            }
        }

        return $walked;
    }

    /**
     * `tags.html` の `flow-*` の定義。タイトルは `<dt>` の文、概要は `<dd>` の最初の文、始まりと終わりは `data-start`・
     * `data-goal`、始まりのページの path は `data-start-uri`、終わりの状態と確かめ方は `<dd>` の `p[data-role=goal]`・
     * `p[data-role=evidence]`。
     *
     * @return array<string, UserStory>
     */
    public function userStories(): array
    {
        return $this->userStories ??= $this->definitions(self::TAG_PREFIX);
    }

    /**
     * `tags.html` で、`$prefix` で始まるタグの定義。
     *
     * @return array<string, UserStory>
     */
    private function definitions(string $prefix): array
    {
        $dom = new DOMDocument();
        $dom->loadHTML((string) file_get_contents($this->root . '/' . self::VOCABULARY), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($dom);
        $definitions = [];
        foreach ($xpath->query('//dt[starts-with(@id, "' . $prefix . '")]') ?: [] as $dt) {
            assert($dt instanceof DOMElement);
            $dd = $dt->nextElementSibling;
            $definitions[$dt->getAttribute('id')] = [
                'title' => trim($dt->textContent),
                'summary' => $dd instanceof DOMElement && $dd->firstChild !== null ? trim((string) $dd->firstChild->textContent) : '',
                'actor' => $dt->getAttribute('data-actor'),
                'start' => $dt->getAttribute('data-start'),
                'startUri' => $dt->getAttribute('data-start-uri'),
                'goal' => $dt->getAttribute('data-goal'),
                'goalText' => self::role($xpath, $dd, 'goal'),
                'evidence' => self::role($xpath, $dd, 'evidence'),
                'pending' => self::role($xpath, $dd, 'pending'),
            ];
        }

        return $definitions;
    }

    /** The text of the `<p data-role="…">` of a `<dd>`; empty when it has none */
    private static function role(DOMXPath $xpath, DOMElement|null $dd, string $role): string
    {
        $p = $dd === null ? null : ($xpath->query(sprintf('p[@data-role="%s"]', $role), $dd) ?: null)?->item(0);

        return $p === null ? '' : trim($p->textContent);
    }

    /**
     * 行ごとの、`LinkStories.php` の行番号（`'<ストーリー名>' => [` の行）。
     *
     * @return array<string, int>
     */
    private function rowLines(): array
    {
        $lineOf = [];
        $source = explode("\n", (string) file_get_contents($this->root . '/' . self::STORIES));
        foreach (array_keys($this->stories()) as $name) {
            $key = sprintf("'%s' => [", str_replace(['\\', "'"], ['\\\\', "\\'"], $name));
            foreach ($source as $i => $line) {
                if (str_contains($line, $key)) {
                    $lineOf[$name] = $i + 1;
                    break;
                }
            }
        }

        return $lineOf;
    }

    /**
     * 行の名前のリンクと、あとに続く注記。golden がある行は名前が `docs/stories` のページへのリンクで、注記が
     * `LinkStories.php` の行と golden へのリンク（`（[テスト](…)・[記録](…)）`）。ない行は名前が `LinkStories.php` の行へのリンクで、注記は空。
     *
     * @param array<string, int> $lineOf
     *
     * @return array{string, string}
     */
    private function rowAndGolden(string $name, array $lineOf): array
    {
        $golden = $this->goldenFile($name);
        $source = sprintf('%s#L%d', $this->sourceBaseUrl . self::STORIES, $lineOf[$name]);
        if (! is_file($golden)) {
            return [sprintf('[%s](%s)', $name, $source), ''];
        }

        $page = basename($golden, self::GOLDEN_SUFFIX);

        return [
            sprintf('[%s](%s)', $name, substr(self::STORY_DOCS, strlen(dirname(self::FLOWS_MARKDOWN)) + 1) . '/' . $page . '.md'),
            sprintf('（[テスト](%s)・[記録](%s%s)）', $source, $this->sourceBaseUrl, substr($golden, strlen($this->root) + 1)),
        ];
    }

    /**
     * ストーリーの節: 概要、終わりの状態と確かめ方、図、代表の行が辿る遷移（終わりの状態に着くところまでは番号付き、その先は
     * 1 文）、テストの詳細、ほかの行。
     *
     * @param UserStory                                                                                 $story
     * @param array<string, array{string, list<array{string, string|null}>, int, int, list<string>}> $walking the rows that declare the story: URI, reached steps, two lengths, the stories the row declares
     * @param array<string, int>                                                                        $lineOf
     *
     * @return list<string>
     */
    private function storySection(string $flow, array $story, array $walking, string|null $representative, array $lineOf): array
    {
        $lines = ['', sprintf('<a id="%s"></a>', $flow), '', '### ' . $story['title'], ''];
        if ($story['summary'] !== '') {
            $lines = [...$lines, $story['summary'], ''];
        }

        foreach (['終わりの状態' => $story['goalText'], '確かめ方' => $story['evidence']] as $label => $text) {
            if ($text !== '') {
                $lines[] = sprintf('- %s: %s', $label, $text);
            }
        }

        if ($story['pending'] !== '') {
            $lines[] = '- 保留: ' . $story['pending'];
        }

        if ($representative === null) {
            return [...$lines, sprintf('- 遷移図: [遷移図を開く](%s)', $this->diagramUrl([$flow])), '', 'このストーリーを辿るテストの行はない。'];
        }

        [$uri, $reached, , , $declared] = $walking[$representative];
        $states = $this->statePath($story, $uri, $reached);
        $lines[] = sprintf('- 遷移図: [%s](%s "%s")', implode(' → ', array_map($this->title(...), $states)), $this->diagramUrl([$flow]), implode(' → ', $states));

        $steps = $this->rowSteps($representative, $uri);
        $reachedSteps = array_map(static fn (array $step): array => [$step['rel'], $step['path']], array_filter($steps, static fn (array $step): bool => $step['reached']));
        $verdict = $this->walk($uri, $reachedSteps, $flow);
        $goal = $verdict['goal'];
        [$row, $record] = $this->rowAndGolden($representative, $lineOf);
        $opening = sprintf('テスト「%s」%sは、%s', $row, $record, self::placed($this->title($states[0]), $this->pathOf($uri)));
        $lines[] = '';
        if ($steps === []) {
            $lines[] = $opening . 'を開く。';
        } else {
            $lines = [...$lines, $opening . 'から次の順に進む。', ''];
            foreach ($goal === null ? $steps : array_slice($steps, 0, $goal + 1) as $i => $step) {
                $lines[] = sprintf('%d. %s%s%s', $i + 1, $this->title($step['rel']), $this->stepNotes($step, $i !== $goal), $i === $goal ? '。ここで終わりの状態に着く ✓' : '');
            }
        }

        $rest = $goal === null ? [] : array_slice($steps, $goal + 1);
        if ($goal === null) {
            $lines = [...$lines, '', $this->notWalked($story, $verdict)];
        } elseif ($rest !== []) {
            $lines = [...$lines, '', $this->afterGoal($flow, $rest, $declared)];
        }

        $lines = [...$lines, '', '<details markdown="1"><summary>テストの詳細</summary>', '', sprintf('- タグ: `%s`', $flow)];
        if ($steps !== []) {
            $lines[] = '- rel: ' . implode(' → ', array_map(static fn (array $step): string => '`' . $step['rel'] . '`', $steps));
        }

        $records = array_merge(...array_map(static fn (array $step): array => $step['records'], $steps));
        if ($records !== []) {
            $lines[] = '- Be の記録: ' . implode('、', $records);
        }

        $lines = [...$lines, '- テストが辿る URI:', '', '  ```text', '  ' . $uri, '  ```', '', '</details>'];
        $others = array_values(array_filter(array_keys($walking), static fn (string $name): bool => $name !== $representative));
        if ($others !== []) {
            $lines = [...$lines, '', sprintf('<details markdown="1"><summary>ほかの行（%d）</summary>', count($others)), ''];
            foreach ($others as $name) {
                $lines[] = '- ' . implode('', $this->rowAndGolden($name, $lineOf));
            }

            $lines = [...$lines, '', '</details>'];
        }

        return $lines;
    }

    /**
     * 代表の行が通さないわけ。終わりの状態に着かないか、着くが始まりから入らないか、入ってから着くまでに状態を変える遷移を通らないか（walk() の判定）。
     *
     * @param UserStory                                                         $story
     * @param array{goal: int|null, reached: bool, entered: bool, changes: bool, passed: bool} $verdict
     */
    private function notWalked(array $story, array $verdict): string
    {
        $goal = $this->title($story['goal']);
        if (! $verdict['reached']) {
            return sprintf('この行は終わりの状態（%s）まで着かない。', $goal);
        }

        $title = $this->title($story['start']);
        // 始まり（トップページ、`/`）, or 始まりのマイページ（注文履歴一覧、`/mypage`） for a title that ends in its own note
        $start = str_ends_with($title, '）') ? '始まりの' . self::placed($title, $story['startUri']) : sprintf('始まり（%s、`%s`）', $title, $story['startUri']);
        $why = match (true) {
            $verdict['entered'] => '始まりから入ったあと、終わりの画面に着くまでに状態を変える遷移を通らない',
            $verdict['changes'] && ! $verdict['passed'] => $start . 'から入らず、状態を変える遷移も通らない',
            default => $start . 'から入らない',
        };

        return sprintf('この行は終わりの状態の画面（%s）まで進むが、%sので、始まりから終わりまで通す行には数えない。', $goal, $why);
    }

    /**
     * A state title with the path of its page: トップページ（`/`）, and a title that ends in its own note takes the path into it:
     * マイページ（注文履歴一覧、`/mypage`）
     */
    private static function placed(string $title, string $path): string
    {
        $page = '`' . $path . '`';

        return str_ends_with($title, '）') ? mb_substr($title, 0, -1) . '、' . $page . '）' : $title . '（' . $page . '）';
    }

    /**
     * 代表の行が終わりの状態に着いたあとの 1 文。次のストーリーは、行が宣言したストーリーのうち、その先の最初の遷移のタグにあるもの。
     *
     * @param non-empty-list<Step> $rest
     * @param list<string>         $declared
     */
    private function afterGoal(string $flow, array $rest, array $declared): string
    {
        $next = array_values(array_diff(array_intersect($declared, $this->transitions[$rest[0]['rel']] ?? []), [$flow]));
        $into = $next === []
            ? '続けて、'
            : implode('と', array_map(fn (string $tag): string => sprintf('[%s](#%s)', $this->userStories()[$tag]['title'] ?? $tag, $tag), $next)) . 'に入り、';
        $last = $rest[array_key_last($rest)];
        $done = array_map(
            fn (array $step, int $i): string => self::conjunctive($this->title($step['rel'])) . $this->stepNotes($step, $i !== array_key_last($rest)),
            $rest,
            array_keys($rest),
        );
        $end = $last['reached'] ? $this->title($this->landedState($last['rel'], $last['path'])) . 'に移る' : '、そこで止まる';

        return 'このあとテストは' . $into . implode('、', $done) . $end . '。';
    }

    /**
     * 行が辿った順の遷移。golden を照合する行は golden の記録から（失敗したリクエストも含む）、ほかの行は URI の `#link=` から。
     *
     * @return list<Step>
     */
    private function rowSteps(string $name, string $uri): array
    {
        $golden = $this->goldenFile($name);
        if (! isset($this->goldenBacked()[$name]) || ! is_file($golden)) {
            return array_map(
                static fn (array $link): array => ['rel' => $link[0], 'reached' => true, 'path' => null, 'method' => null, 'code' => null, 'params' => $link[1], 'records' => []],
                $this->linksOf($uri),
            );
        }

        $recorded = (string) file_get_contents($golden);
        $requests = $this->requests($recorded);

        return array_map(
            static fn (array $step): array => [
                'rel' => $step[0],
                'reached' => $step[1],
                'path' => $step[2],
                'method' => $requests[$step[3]][0],
                'code' => $requests[$step[3]][2],
                'params' => $requests[$step[3]][3],
                'records' => $requests[$step[3]][4],
            ],
            $this->steps($recorded),
        );
    }

    /**
     * 遷移の括弧書き: 送った値（名前は ALPS の title、なければ id。CSRF トークンと伏せた値は除く。長い値は頭だけ）と、状態を変える
     * 遷移か 200 でなかったリクエストの method と code。3xx で着いた先は、`$sayLanding` のときその状態の title で添える。
     * 書くことがなければ空。
     *
     * @param Step $step
     */
    private function stepNotes(array $step, bool $sayLanding): string
    {
        $notes = [];
        foreach ($step['params'] as $key => $value) {
            if ($key !== 'csrfToken' && $value !== '[FILTERED]') {
                // One line per step: a value that spans lines (a CSV body) would break the list item
                $value = (string) preg_replace('/\s*\R\s*/u', ' ', $value);
                $shown = mb_strlen($value) > self::VALUE_LIMIT ? mb_substr($value, 0, self::VALUE_HEAD) . '…' : $value;
                $notes[] = sprintf('%s = %s', $this->titles[$key] ?? '`' . $key . '`', $shown);
            }
        }

        if ($step['method'] !== null && (in_array($step['rel'], $this->changes, true) || $step['code'] !== 200)) {
            $status = sprintf('`%s %s`', $step['method'], $step['code'] ?? '—');
            $redirected = $step['code'] !== null && $step['code'] >= 300 && $step['code'] < 400 && $step['reached'];
            $notes[] = $sayLanding && $redirected ? sprintf('%s で%sに移る', $status, $this->title($this->landedState($step['rel'], $step['path']))) : $status;
        }

        return $notes === [] ? '' : '（' . implode('、', $notes) . '）';
    }

    /** The te-form of the verb a transition title ends with: 見る → 見て, 追加する → 追加して, 進む → 進んで */
    private static function conjunctive(string $title): string
    {
        $forms = [
            '/する$/u' => 'して',
            '/([見いきしちにひみりぎじびえけせてねへめれげぜでべ])る$/u' => '$1て',
            '/[うつる]$/u' => 'って',
            '/[むぶぬ]$/u' => 'んで',
            '/く$/u' => 'いて',
            '/ぐ$/u' => 'いで',
            '/す$/u' => 'して',
        ];
        foreach ($forms as $verb => $form) {
            if (preg_match($verb, $title) === 1) {
                return (string) preg_replace($verb, $form, $title);
            }
        }

        return sprintf('「%s」を辿って', $title);
    }

    /** The ALPS title of a descriptor; its id when it has none */
    private function title(string $id): string
    {
        return $this->titles[$id] ?? $id;
    }

    /**
     * @param array<array-key, mixed> $descriptors
     *
     * @return array<string, string>
     */
    private static function titlesOf(array $descriptors): array
    {
        $titles = [];
        foreach ($descriptors as $descriptor) {
            if (! is_array($descriptor)) {
                continue;
            }

            if (is_string($descriptor['id'] ?? null) && is_string($descriptor['title'] ?? null)) {
                $titles[$descriptor['id']] = $descriptor['title'];
            }

            $titles += self::titlesOf(is_array($descriptor['descriptor'] ?? null) ? $descriptor['descriptor'] : []);
        }

        return $titles;
    }

    /**
     * 行が実際に通った状態の並び: 最初のページの状態から、辿った rel が着いたページの状態を順に。続けて同じ状態は 1 つにし、
     * 始まりの状態を通ったあとで終わりの状態に着いたら止める（その先は別のストーリー）。
     *
     * @param UserStory                        $story
     * @param list<array{string, string|null}> $steps the reached rels with the page each landed on (null when unknown)
     *
     * @return list<string>
     *
     * @throws LogicException when the row's first page shows no state.
     */
    private function statePath(array $story, string $uri, array $steps): array
    {
        $page = $this->pathOf($uri);
        $shown = $this->statesOfPage($page);
        $first = $page === $story['startUri'] ? $story['start'] : (count($shown) === 1 ? $shown[0] : null);
        if ($first === null) {
            throw new LogicException(sprintf('%s shows no single ALPS state: give the onGet of its page one #[Alps] safe transition that alps.json has', $page));
        }

        $path = [$first];
        foreach ($steps as [$rel, $landed]) {
            // A story whose goal is its start ends only when a rel brings the row back after it has been there
            $started = $story['start'] !== $story['goal'] || in_array($story['start'], $path, true);
            $state = $this->landedState($rel, $landed);
            if ($state !== $path[array_key_last($path)]) {
                $path[] = $state;
            }

            if ($state === $story['goal'] && $started) {
                break;
            }
        }

        return $path;
    }

    /** The state of the page a rel landed on; the rel's `rt` when the page does not tell, or tells it among others */
    private function landedState(string $rel, string|null $landed): string
    {
        $rt = $this->targets[$rel] ?? $rel;
        $shown = $landed === null ? [] : $this->statesOfPage($landed);

        return count($shown) === 1 && ! in_array($rt, $shown, true) ? $shown[0] : $rt;
    }

    /**
     * The states a page shows: the `rt` of each safe transition its `onGet` carries in `#[Alps]`. A page whose `onGet`
     * names only an unsafe or idempotent transition shows no state of its own here.
     *
     * @return list<string>
     */
    private function statesOfPage(string $path): array
    {
        $class = self::PAGE_NAMESPACE . implode('\\', $this->pageSegments($path));
        if (! class_exists($class) || ! method_exists($class, 'onGet')) {
            return [];
        }

        $ids = array_map(static fn (ReflectionAttribute $alps): string => $alps->newInstance()->id, (new ReflectionMethod($class, 'onGet'))->getAttributes(Alps::class));
        $safe = array_filter($ids, fn (string $id): bool => isset($this->targets[$id]) && ! in_array($id, $this->changes, true));

        return array_values(array_unique(array_map(fn (string $id): string => $this->targets[$id], $safe)));
    }

    /** The path of a page: `page://self/mypage?x=1#link=…` is `/mypage`, and `page://self/index` is `/` */
    private function pathOf(string $uri): string
    {
        $page = (string) preg_replace('/^[a-z]+:\/\/self/', '', (string) strtok($uri, '#?'));

        return in_array($page, ['', '/index'], true) ? '/' : $page;
    }

    /**
     * golden が記録した、辿った順の rel、着いたかどうか、GET で着いたページの path（201・303 なら Location の GET の path、
     * GET でない応答で終わったら null）、その rel のリクエストの requests() での位置。
     *
     * @return list<array{string, bool, string|null, int}>
     */
    private function steps(string $golden): array
    {
        $links = [];
        foreach (explode("\n", $golden) as $line) {
            if (preg_match('/^├── links\[\d+\]: [a-z]+:(\w+)$/u', $line, $match) === 1) {
                $links[] = $match[1];
            }
        }

        $requests = $this->requests($golden);
        $codes = array_column($requests, 2);
        $paths = array_map(static fn (array $request): string|null => $request[0] === 'GET' ? $request[1] : null, $requests);

        $ok = static fn (int|null $code): bool => $code !== null && $code < 400;
        $steps = [];
        $next = 0;
        foreach ($codes as $i => $code) {
            $isLocation = $i > 0 && in_array($codes[$i - 1], [201, 303], true);
            if ($i === 0 || $isLocation) {
                continue;
            }

            if (isset($links[$next])) {
                $redirects = in_array($code, [201, 303], true);
                $landed = $redirects ? $i + 1 : $i;
                $steps[] = [$links[$next], $ok($code) && (! $redirects || $ok($codes[$landed] ?? null)), $paths[$landed] ?? null, $i];
            }

            $next++;
        }

        return $steps;
    }

    /**
     * golden の最上位のリクエスト: method、path、code（応答のないものは null）、`params.*`、Be の記録（そのリクエストが
     * 呼んだリソースのものも含め、`becoming` ごとに、その Input と、続く `being`・`being_final` の名前を ` → ` でつないだもの）。
     *
     * @return list<array{0: string, 1: string, 2: int|null, 3: array<string, string>, 4: list<string>}>
     */
    private function requests(string $golden): array
    {
        $heads = [];
        $codes = [];
        $params = [];
        $chains = [];
        $inResponse = false;
        foreach (explode("\n", $golden) as $line) {
            if (preg_match('/^[├└]── /u', $line) === 1) {
                $inResponse = false;
                if (preg_match("/^[├└]── resource_request (\\w+) '([^']*)'/u", $line, $match) === 1) {
                    $heads[] = [strtoupper($match[1]), $this->pathOf($match[2])];
                }

                continue;
            }

            $last = array_key_last($heads);
            if ($last === null) {
                continue;
            }

            if (preg_match('/^(?:│   |    )└── close resource_response$/u', $line) === 1) {
                $inResponse = true;
            } elseif ($inResponse && preg_match('/^(?:│   |    )    [├└]── code: (\d+)$/u', $line, $match) === 1) {
                $codes[$last] = (int) $match[1];
            } elseif (preg_match('/^(?:│   |    )[├└]── params\.([^:]+): ?(.*)$/u', $line, $match) === 1) {
                $params[$last][$match[1]] = $match[2];
            } elseif (preg_match('/^(?:│   |    )+[├└]── becoming (\w+)/u', $line, $match) === 1) {
                $chains[] = [$last, '`' . $match[1] . '`'];
            } elseif (preg_match('/^(?:│   |    ){2,}[├└]── being(?:_final)? (\w+)/u', $line, $match) === 1 && $chains !== []) {
                $chains[count($chains) - 1][1] .= ' → `' . $match[1] . '`';
            }
        }

        $records = [];
        foreach ($chains as [$i, $chain]) {
            $records[$i][] = $chain;
        }

        return array_map(
            static fn (int $i, array $head): array => [$head[0], $head[1], $codes[$i] ?? null, $params[$i] ?? [], $records[$i] ?? []],
            array_keys($heads),
            $heads,
        );
    }

    /**
     * 辿る行に、`flow-*` を宣言しない行しかない遷移。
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
     * `alps.json` で使うのに語彙にないタグ、語彙にあるのにどの descriptor も使わないタグ、状態を変えるのにどの機能領域にも
     * 入らない遷移、始まりか終わりが `alps.json` にないストーリー。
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

        foreach ($this->unfeatured as $id) {
            $mismatch[] = sprintf('%s changes state but is in no feature', $id);
        }

        foreach ($this->userStories() as $flow => $story) {
            foreach (['start', 'goal'] as $end) {
                if (! isset($this->states[$story[$end]])) {
                    $mismatch[] = sprintf('the data-%s "%s" of %s is not a state any transition of alps.json leads to', $end, $story[$end], $flow);
                }
            }

            if (! $this->isPagePath($story['startUri'])) {
                $mismatch[] = sprintf('the data-start-uri "%s" of %s is not the path of a page of src/Resource/Page', $story['startUri'], $flow);
            }
        }

        return $mismatch;
    }

    /** A path as rows write it (`/`, `/admin/order-list`; no trailing slash, no `/index`) whose page class exists */
    private function isPagePath(string $path): bool
    {
        $canonical = $path === '/' || (str_starts_with($path, '/') && ! str_ends_with($path, '/') && $this->pathOf('page://self' . $path) === $path);

        return $canonical && is_file($this->pageFile($path));
    }

    /** `/admin/order-list` is `src/Resource/Page/Admin/OrderList.php`, `/` is `Index.php` */
    private function pageFile(string $path): string
    {
        return sprintf('%s/src/Resource/Page/%s.php', $this->root, implode('/', $this->pageSegments($path)));
    }

    /**
     * `/admin/order-list` is `Admin`, `OrderList`; `/` is `Index`
     *
     * @return list<string>
     */
    private function pageSegments(string $path): array
    {
        $segments = array_filter(explode('/', $path), static fn (string $segment): bool => $segment !== '') ?: ['index'];

        return array_values(array_map(static fn (string $segment): string => str_replace(' ', '', ucwords(str_replace('-', ' ', $segment))), $segments));
    }

    /** @param list<string> $tags */
    public function diagramUrl(array $tags, string|null $title = null): string
    {
        $params = ['tag' => $tags, 'tagOnly' => '1', 'label' => 'title'];
        if ($title !== null) {
            $params['title'] = $title;
        }

        return uri_template($this->diagramUrlTemplate, $params);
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
    private function cell(array $items, string $quote): string
    {
        if ($items === []) {
            return '-';
        }

        return implode('<br>', array_map(static fn (string $item): string => $quote . str_replace('|', '\\|', $item) . $quote, $items));
    }

    /**
     * 辿る行の URI・`flow-*`・辿った rel。golden を照合する行の rel は golden が記録した順、SQL で流す行とファイルを送る行は URI のとおり。
     *
     * @return array<string, array{string, list<string>, list<string>}>
     */
    private function followingStories(): array
    {
        $stories = [];
        foreach ($this->goldenBacked() as $name => $row) {
            $stories[$name] = [$row['uri'], $this->flows($row['flow'] ?? []), $this->goldenRels($name) ?? $this->relsOf($row['uri'])];
        }

        foreach (LinkStories::persisted() as $name => $row) {
            $stories[$name] = [$row['uri'], $this->flows($row['flow'] ?? []), $this->relsOf($row['uri'])];
        }

        foreach (LinkStories::uploads() as $name => $row) {
            $stories[$name] = [$row['uri'], $this->flows($row['flow']), $this->relsOf($row['uri'])];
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
     * 辿る行と、辿れないことを示す行の URI・`flow-*`・辿る rel（辿れない行は URI のとおり）。
     *
     * @return array<string, array{string, list<string>, list<string>}>
     */
    private function stories(): array
    {
        $stories = $this->followingStories();
        foreach (LinkStories::unfollowable() as $name => $row) {
            $stories[$name] = [$row['uri'], $this->flows($row['flow'] ?? []), $this->relsOf($row['uri'])];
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
        return array_values(array_unique(array_column($this->linksOf($uri), 0)));
    }

    /**
     * The rels of the URI's `#link=` in order, repeats kept, with the query each carries
     *
     * @return list<array{string, array<string, string>}>
     */
    private function linksOf(string $uri): array
    {
        $fragment = strstr($uri, '#link=');
        if ($fragment === false) {
            return [];
        }

        preg_match_all('/(?:#link=|,)[a-z]+:(\w+)(?:\?([^,]*))?/', $fragment, $matches, PREG_SET_ORDER);
        $links = [];
        foreach ($matches as $match) {
            $params = [];
            foreach (explode('&', $match[2] ?? '') as $pair) {
                if ($pair !== '') {
                    [$key, $value] = explode('=', $pair, 2) + [1 => ''];
                    $params[rawurldecode($key)] = rawurldecode($value);
                }
            }

            $links[] = [$match[1], $params];
        }

        return $links;
    }
}
