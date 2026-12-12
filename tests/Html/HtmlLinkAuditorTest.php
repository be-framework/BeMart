<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Tests\Html;

use MyVendor\BeMart\Support\Html\HtmlAffordance;
use MyVendor\BeMart\Support\Html\HtmlLinkAuditor;
use MyVendor\BeMart\Support\Html\LinkHeader;
use MyVendor\BeMart\Tests\Support\RecordingHtmlLinkAuditLogger;
use PHPUnit\Framework\TestCase;

final class HtmlLinkAuditorTest extends TestCase
{
    private RecordingHtmlLinkAuditLogger $logger;
    private HtmlLinkAuditor $auditor;

    protected function setUp(): void
    {
        $this->logger = new RecordingHtmlLinkAuditLogger();
        $this->auditor = new HtmlLinkAuditor($this->logger);
    }

    public function testMissingTarget(): void
    {
        $this->auditor->audit([new LinkHeader('goNext', '/next')], '<a href="/other">Other</a>');

        $this->assertSame(['goNext:target-missing'], $this->reasons());
    }

    public function testMissingSemanticToken(): void
    {
        $this->auditor->audit([new LinkHeader('goNext', '/next')], '<a href="/next">Next</a>');

        $this->assertSame(['goNext:semantic-token-missing'], $this->reasons());
    }

    public function testSemanticAnchor(): void
    {
        $this->auditor->audit([new LinkHeader('goNext', '/next')], '<a href="/next" class="goNext">Next</a>');

        $this->assertSame([], $this->reasons());
    }

    public function testEmptyTokenDoesNotMatchEmptyRelOrClass(): void
    {
        $affordance = new HtmlAffordance('/next', 'get');

        $this->assertFalse($affordance->hasToken(''));
    }

    public function testUnsafeMethodForm(): void
    {
        $this->auditor->audit(
            [new LinkHeader('doCheckout', '/checkout', 'post')],
            '<form action="/checkout" method="post" rel="doCheckout"></form>',
        );

        $this->assertSame([], $this->reasons());
    }

    public function testUppercasePostMethodIsPost(): void
    {
        $this->auditor->audit(
            [new LinkHeader('doCheckout', '/checkout', 'post')],
            '<form action="/checkout" method="POST" rel="doCheckout"></form>',
        );

        $this->assertSame([], $this->reasons());
    }

    public function testUnquotedAndSingleQuotedAttributes(): void
    {
        $this->auditor->audit(
            [new LinkHeader('doCheckout', '/checkout', 'post'), new LinkHeader('goNext', '/next')],
            "<form action=/checkout method=post rel=doCheckout></form><a href='/next' rel='goNext'>Next</a>",
        );

        $this->assertSame([], $this->reasons());
    }

    public function testAttributeNameInsideAnotherValueIsNotAnAttribute(): void
    {
        $this->auditor->audit(
            [new LinkHeader('doCheckout', '/checkout', 'post'), new LinkHeader('goNext', '/next')],
            '<form title="method=post here" action="/checkout" rel="doCheckout"></form>'
            . '<a onclick="location.href=\'/elsewhere\'" href="/next" rel="goNext">Next</a>',
        );

        $this->assertSame(['doCheckout:method-mismatch'], $this->reasons());
    }

    public function testDialogFormIsNotAnAffordance(): void
    {
        $this->auditor->audit(
            [new LinkHeader('goCheckout', '/checkout')],
            '<form action="/checkout" method="dialog" rel="goCheckout"></form>',
        );

        $this->assertSame(['goCheckout:target-missing'], $this->reasons());
    }

    public function testUnsafeMethodFormNamedOnlyByClass(): void
    {
        $this->auditor->audit(
            [new LinkHeader('doCheckout', '/checkout', 'post')],
            '<form action="/checkout" method="post" class="doCheckout"></form>',
        );

        $this->assertSame(['doCheckout:semantic-token-missing'], $this->reasons());
    }

    public function testFormWithoutPostMethodSubmitsAsGet(): void
    {
        $this->auditor->audit(
            [new LinkHeader('doPut', '/checkout', 'put'), new LinkHeader('goCheckout', '/checkout')],
            '<form action="/checkout" method="put" rel="doPut goCheckout"></form>',
        );

        $this->assertSame(['doPut:method-mismatch'], $this->reasons());
    }

    public function testUnsafeMethodMismatch(): void
    {
        $this->auditor->audit(
            [new LinkHeader('doCheckout', '/checkout', 'post')],
            '<a href="/checkout" class="doCheckout">Checkout</a>',
        );

        $this->assertSame(['doCheckout:method-mismatch'], $this->reasons());
    }

    public function testSecondAnchorAmongMultipleIsFound(): void
    {
        $this->auditor->audit(
            [new LinkHeader('goNext', '/next')],
            '<a href="/prev" class="goPrev">Prev</a><a href="/next" class="goNext">Next</a>',
        );

        $this->assertSame([], $this->reasons());
    }

    public function testNoAnchorsReportsTargetMissing(): void
    {
        $this->auditor->audit([new LinkHeader('goNext', '/next')], '<p>No links here</p>');

        $this->assertSame(['goNext:target-missing'], $this->reasons());
    }

    public function testDataHrefAttributeIsNotMistakenForHref(): void
    {
        $this->auditor->audit(
            [new LinkHeader('goNext', '/next')],
            '<a data-href="/next" class="goNext">Next</a>',
        );

        $this->assertSame(['goNext:target-missing'], $this->reasons());
    }

    public function testHiddenMethodInputDoesNotChangeFormMethod(): void
    {
        $this->auditor->audit(
            [new LinkHeader('doDelete', '/checkout', 'delete')],
            '<form action="/checkout" method="post" rel="doDelete">'
                . '<input type="hidden" name="_method" value="delete"></form>',
        );

        $this->assertSame(['doDelete:method-mismatch'], $this->reasons());
    }

    public function testAnchorWithQueryStringMatchesLinkByPath(): void
    {
        $this->auditor->audit(
            [new LinkHeader('viewProduct', '/admin/product')],
            '<a href="/admin/product?productCode=x" class="viewProduct">Product</a>',
        );

        $this->assertSame([], $this->reasons());
    }

    public function testMethodQueryParameterDoesNotChangeFormMethod(): void
    {
        $this->auditor->audit(
            [new LinkHeader('doBlock', '/admin/block/block', 'put')],
            '<form action="/admin/block/block?blockId=42&amp;_method=put" method="post" rel="doBlock"></form>',
        );

        $this->assertSame(['doBlock:method-mismatch'], $this->reasons());
    }

    /** @return list<string> */
    private function reasons(): array
    {
        $reasons = [];
        foreach ($this->logger->drain() as $warning) {
            $reasons[] = $warning['rel'] . ':' . $warning['reason'];
        }

        return $reasons;
    }
}
