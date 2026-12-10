<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Tests\Story;

use Normalizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function array_filter;
use function basename;
use function bin2hex;
use function dirname;
use function file_get_contents;
use function file_put_contents;
use function implode;
use function mkdir;
use function preg_replace;
use function random_bytes;
use function rmdir;
use function symlink;
use function sys_get_temp_dir;
use function unlink;
use function sprintf;
use function str_replace;

class StoryCoverageTest extends TestCase
{
    private const COPIED = ['alps.json', 'tags.html', 'src', 'tests/Story'];

    /** @var list<string> */
    private array $copies = [];

    protected function tearDown(): void
    {
        foreach ($this->copies as $copy) {
            foreach (self::COPIED as $path) {
                unlink($copy . '/' . $path);
            }

            rmdir($copy . '/tests');
            rmdir($copy);
        }
    }

    public function testTheFlowTagsOfTheStoriesAndAlpsAgree(): void
    {
        $this->assertSame(
            ['unknown' => [], 'flow' => [], 'golden' => []],
            StoryCoverage::forRepository()->drift(),
            'Fix the story tag of the row, or the flow-* tags in alps.json; run phpunit and accept a missing golden with `composer story:accept`; give each row its own golden file name, in NFC.',
        );
    }

    public function testTheVocabularyDefinesEveryTagOfAlps(): void
    {
        $this->assertSame([], StoryCoverage::forRepository()->vocabularyMismatch(), 'Make tags.html define exactly the tags of alps.json, put every state-changing transition in a feature, and give each story a start, goal and start page that exist.');
    }

    public function testAStateChangingTransitionInNoFeatureIsMismatched(): void
    {
        $coverage = $this->withChanged('alps.json', static fn (string $json): string => str_replace('"tag": "account src-router feature-account"', '"tag": "account src-router"', $json));

        $this->assertContains('doLogout changes state but is in no feature', $coverage->vocabularyMismatch());
    }

    public function testEveryStoryIsWalkedFromItsStartToItsGoalOrMarkedPending(): void
    {
        $this->assertSame([], StoryCoverage::forRepository()->pendingMismatch());
    }

    public function testAStoryWithoutARowAndWithoutAPendingMarkIsMismatched(): void
    {
        $coverage = $this->withChanged('tags.html', static fn (string $html): string => (string) preg_replace('/\s*<p data-role="pending">[^<]*<\/p>(?=(?:(?!<dt).)*?<\/dd>)/su', '', $html, 1));

        $mismatch = $coverage->pendingMismatch();
        $this->assertCount(1, $mismatch);
        $this->assertStringContainsString('has no row that walks it', $mismatch[0]);
    }

    public function testAPendingStoryThatARowWalksIsMismatched(): void
    {
        $coverage = $this->withChanged('tags.html', static fn (string $html): string => (string) preg_replace('/(<dt id="flow-customer-find-product".*?<p data-role="evidence">[^<]*<\/p>)/su', '$1<p data-role="pending">理由</p>', $html, 1));

        $this->assertSame(
            ['flow-customer-find-product is marked pending in tags.html but "客が一覧で商品を見つけてカートに入れる" walks it; remove the mark'],
            $coverage->pendingMismatch(),
        );
    }

    public function testThePendingReasonIsInTheFlowTable(): void
    {
        $coverage = StoryCoverage::forRepository();
        $pending = array_filter($coverage->userStories(), static fn (array $story): bool => $story['pending'] !== '');

        $this->assertNotSame([], $pending);
        foreach ($pending as $story) {
            $this->assertStringContainsString('- 保留: ' . $story['pending'], $coverage->flowsMarkdown());
        }
    }

    /** A copy of the repository whose $file is changed; the rest is linked, so rows and goldens stay the ones under test */
    private function withChanged(string $file, callable $change): StoryCoverage
    {
        $root = dirname(__DIR__, 2);
        $copy = sys_get_temp_dir() . '/story-coverage-' . bin2hex(random_bytes(4));
        mkdir($copy . '/tests', 0777, true);
        $this->copies[] = $copy;
        foreach (self::COPIED as $path) {
            if ($path !== $file) {
                symlink($root . '/' . $path, $copy . '/' . $path);
            }
        }

        file_put_contents($copy . '/' . $file, $change((string) file_get_contents($root . '/' . $file)));

        return new StoryCoverage($copy);
    }

    public function testTheFlowTableIsCurrent(): void
    {
        $this->assertTrue(StoryCoverage::forRepository()->isFlowsMarkdownCurrent(), 'Run `composer story:flows`.');
    }

    public function testAGoldenFileNameIsTheSameForAComposedAndADecomposedName(): void
    {
        $coverage = StoryCoverage::forRepository();
        $composed = 'カードで支払う 2 回目';
        $file = basename($coverage->goldenFile($composed));

        $this->assertSame('カードで支払う-2-回目.stree.txt', $file);
        $this->assertSame($file, basename($coverage->goldenFile((string) Normalizer::normalize($composed, Normalizer::FORM_D))));
    }

    public function testAGoldenFileNameKeepsTheMarksOfALetterInNfc(): void
    {
        $coverage = StoryCoverage::forRepository();
        // か + U+309A has no composed form, so the mark stays after NFC
        $this->assertSame('か゚く.stree.txt', basename($coverage->goldenFile('か゚く')));
        // J + U+030C lower-cases to j + U+030C, which composes to U+01F0
        $this->assertSame("\u{01F0}ump.stree.txt", basename($coverage->goldenFile("J\u{030C}ump")));
    }

    public function testEachRowLinksToTheDiagramOfItsFlows(): void
    {
        $this->assertTrue(StoryCoverage::forRepository()->isLinkedStoriesCurrent(), 'Run `composer story:flows`.');
    }

    public function testCustomDiagramUrlTemplateRendersParameterizedSeeAndFlowLinks(): void
    {
        $coverage = new StoryCoverage(
            dirname(__DIR__, 2),
            diagramUrlTemplate: 'https://gen-ui.example/alps{?tag,tagOnly,label,title}',
            sourceBaseUrl: 'https://example.test/repo/',
        );

        $this->assertSame(
            'https://gen-ui.example/alps?tag=flow-a,flow-b&tagOnly=1&label=title',
            $coverage->diagramUrl(['flow-a', 'flow-b']),
        );
        $this->assertSame(
            'https://gen-ui.example/alps?tag=flow-a&tagOnly=1&label=title&title=%E6%B3%A8%E6%96%87',
            $coverage->diagramUrl(['flow-a'], '注文'),
        );
        $this->assertStringContainsString(
            "'alps' => 'https://gen-ui.example/alps?tag=flow-customer-inquiry&tagOnly=1&label=title&title=",
            $coverage->linkedStories(),
        );
        $this->assertStringContainsString(
            'https://gen-ui.example/alps?tag=flow-customer-find-product&tagOnly=1&label=title',
            $coverage->flowsMarkdown(),
        );
    }

    public function testAStoryNoFollowedTransitionCarriesIsMismatched(): void
    {
        $name = '断られた問い合わせで遷移が止まる';
        $coverage = StoryCoverage::forRepository();
        $uri = LinkStories::followable()[$name]['uri'];

        $this->assertSame([], $coverage->flowMismatch($name, $uri, ['flow-customer-inquiry']));
        $this->assertSame(
            ['flow-customer-purchase is carried by none of the followed transitions'],
            $coverage->flowMismatch($name, $uri, ['flow-customer-inquiry', 'flow-customer-purchase']),
        );
    }

    /**
     * @param list<string>   $links
     * @param list<int|null> $codes
     * @param list<string>   $followed
     */
    #[DataProvider('goldens')]
    public function testFollowedRelsAreTheLinksWhoseRequestWasMade(array $links, array $codes, array $followed): void
    {
        $this->assertSame($followed, StoryCoverage::forRepository()->followedRels(self::golden($links, $codes)));
    }

    /** @return iterable<string, array{list<string>, list<int|null>, list<string>}> */
    public static function goldens(): iterable
    {
        yield 'every link is followed' => [['self:a', 'self:b'], [200, 200, 200], ['a', 'b']];
        yield 'the chain stops early' => [['self:a', 'self:b', 'self:c'], [200, 200, 400], ['a', 'b']];
        yield 'a 303 is followed by the GET of its Location' => [['self:a', 'self:b'], [200, 303, 200, 200], ['a', 'b']];
        yield 'a 201 is followed by the GET of its Location' => [['self:a', 'self:b'], [200, 201, 200, 200], ['a', 'b']];
        yield 'a link after a 303 and its Location GET is still followed' => [['self:a', 'self:b', 'self:c'], [200, 303, 200, 400], ['a', 'b']];
        yield 'a link after a 201 and its Location GET is still followed' => [['self:a', 'self:b', 'self:c'], [200, 201, 200, 400], ['a', 'b']];
        yield 'a failed request without a code still follows its link' => [['self:a', 'self:b'], [200, null], ['a']];
        yield 'a story that follows nothing' => [[], [200], []];
    }

    /** A request inside another request belongs to no link */
    public function testARequestInsideARequestIsNotAStep(): void
    {
        $golden = self::golden(['self:a', 'self:b'], [200, 400], "│   ├── resource_request get 'page://self/embedded'\n│   │   └── close resource_response\n│   │       ├── code: 303");

        $this->assertSame(['a'], StoryCoverage::forRepository()->followedRels($golden));
    }

    /**
     * @param list<string>                $links
     * @param list<int|null>              $codes
     * @param list<array{string, string}> $reached
     */
    #[DataProvider('reached')]
    public function testReachedStepsEndWithoutAnErrorOnThePageTheyLandOn(array $links, array $codes, array $reached): void
    {
        $this->assertSame($reached, StoryCoverage::forRepository()->reachedSteps(self::golden($links, $codes)));
    }

    public function testTheIndexPageLandsOnTheTopPath(): void
    {
        $golden = str_replace("'page://self/step1'", "'page://self/index'", self::golden(['self:goTop'], [200, 200]));

        $this->assertSame([['goTop', '/']], StoryCoverage::forRepository()->reachedSteps($golden));
    }

    /** @return iterable<string, array{list<string>, list<int|null>, list<array{string, string}>}> */
    public static function reached(): iterable
    {
        yield 'a 303 lands on its Location' => [['self:a', 'self:b'], [200, 303, 200, 200], [['a', '/step2'], ['b', '/step3']]];
        yield 'a 400 is followed but not reached' => [['self:a', 'self:b'], [200, 200, 400], [['a', '/step1']]];
        yield 'a 303 whose Location fails is not reached' => [['self:a', 'self:b'], [200, 303, 404], []];
        yield 'a 201 lands on its Location' => [['self:a'], [200, 201, 200], [['a', '/step2']]];
    }

    /** @param list<array{string, string|null}> $steps */
    #[DataProvider('walks')]
    public function testAStoryIsWalkedFromItsStartThroughAChangeToItsGoal(string $uri, array $steps, string $flow, bool $walked): void
    {
        $this->assertSame($walked, StoryCoverage::forRepository()->walksThrough($uri, $steps, $flow));
    }

    /** @return iterable<string, array{string, list<array{string, string|null}>, string, bool}> */
    public static function walks(): iterable
    {
        $withdraw = [['goMypageWithdraw', null], ['goMypageWithdrawConfirm', null], ['doWithdrawCustomer', null]];

        yield 'from the start page to the goal' => ['page://self/mypage#link=', $withdraw, 'flow-customer-withdraw', true];
        yield 'opening the start page on the way' => ['page://self/mypage/history?orderNo=1#link=', [['goMypage', '/mypage'], ...$withdraw], 'flow-customer-withdraw', true];
        yield 'a rel to the start state that lands on another page' => ['page://self/mypage/history?orderNo=1#link=', [['goMypage', '/mypage/change'], ...$withdraw], 'flow-customer-withdraw', false];
        yield 'a rel whose landing page is unknown does not enter' => ['page://self/mypage/history?orderNo=1#link=', [['goMypage', null], ...$withdraw], 'flow-customer-withdraw', false];
        yield 'not from the start page' => ['page://self/mypage/withdraw#link=', [['goMypageWithdrawConfirm', null], ['doWithdrawCustomer', null]], 'flow-customer-withdraw', false];
        yield 'a rel the start page also offers, followed from another page' => ['page://self/mypage/history#link=', [['goProduct', '/product']], 'flow-customer-find-product', false];
        yield 'the goal without a change of the story' => ['page://self/admin/customer-list#link=', [['goCustomer', null]], 'flow-admin-manage-customer', false];
        yield 'the goal by a change of the story' => ['page://self/admin/customer-list#link=', [['doCreateCustomer', null]], 'flow-admin-manage-customer', true];
        yield 'a story with no change needs only the goal' => ['page://self/#link=', [['goProductList', null], ['goProduct', null]], 'flow-customer-find-product', true];
        yield 'a story not in tags.html is not walked' => ['page://self/#link=', [['goProductList', null]], 'flow-customer-no-such-story', false];
    }

    /**
     * @param list<string>   $links
     * @param list<int|null> $codes
     */
    private static function golden(array $links, array $codes, string $nested = ''): string
    {
        $lines = ["link_request get 'page://self/start'", '├── uri: page://self/start'];
        foreach ($links as $i => $link) {
            $lines[] = sprintf('├── links[%d]: %s', $i, $link);
        }

        foreach ($codes as $i => $code) {
            $lines[] = sprintf("├── resource_request get 'page://self/step%d'", $i);
            $lines[] = '│   ├── method: GET';
            $nested === '' || $lines[] = $nested;
            if ($code !== null) {
                $lines[] = '│   └── close resource_response';
                $lines[] = sprintf('│       ├── code: %d', $code);
                $lines[] = '│       └── durationMs: [volatile]';
            }
        }

        $lines[] = '└── close link_response';

        return implode("\n", $lines);
    }
}
