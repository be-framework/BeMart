<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Support\Html;

use function html_entity_decode;
use function is_string;
use function parse_url;
use function preg_match_all;
use function strtolower;

use const ENT_HTML5;
use const ENT_QUOTES;
use const PHP_URL_PATH;
use const PREG_SET_ORDER;
use const PREG_UNMATCHED_AS_NULL;

final readonly class HtmlLinkAuditor
{
    public function __construct(
        private HtmlLinkAuditLoggerInterface $logger,
    ) {
    }

    /** @param list<LinkHeader> $links */
    public function audit(array $links, string|null $html): void
    {
        if (! is_string($html) || $html === '') {
            foreach ($links as $link) {
                $this->logger->warning($link, 'html-missing');
            }

            return;
        }

        $affordances = $this->affordances($html);
        foreach ($links as $link) {
            $this->auditLink($link, $affordances);
        }
    }

    /** @param list<HtmlAffordance> $affordances */
    private function auditLink(LinkHeader $link, array $affordances): void
    {
        $targetMatches = [];
        $targetPath = $this->path($link->href);
        foreach ($affordances as $affordance) {
            if ($this->path($affordance->href) !== $targetPath) {
                continue;
            }

            $targetMatches[] = $affordance;
        }

        if ($targetMatches === []) {
            $this->logger->warning($link, 'target-missing');

            return;
        }

        $methodMatches = [];
        $method = strtolower($link->method);
        foreach ($targetMatches as $affordance) {
            if ($affordance->method !== $method) {
                continue;
            }

            $methodMatches[] = $affordance;
        }

        if ($methodMatches === []) {
            $this->logger->warning($link, 'method-mismatch');

            return;
        }

        foreach ($methodMatches as $affordance) {
            $named = $method === 'get' ? $affordance->hasToken($link->rel) : $affordance->hasRel($link->rel);
            if ($named) {
                return;
            }
        }

        $this->logger->warning($link, 'semantic-token-missing');
    }

    /** @return list<HtmlAffordance> */
    private function affordances(string $html): array
    {
        $affordances = [];
        if (preg_match_all('/<form\b(?P<attrs>[^>]*)>.*?<\/form>/is', $html, $formMatches, PREG_SET_ORDER) === false) {
            return $affordances;
        }

        foreach ($formMatches as $match) {
            $affordance = $this->formAffordance($match['attrs']);
            if ($affordance === null) {
                continue;
            }

            $affordances[] = $affordance;
        }

        if (preg_match_all('/<(?:a|area|link)\b(?P<attrs>[^>]*)>/i', $html, $tagMatches, PREG_SET_ORDER) === false) {
            return $affordances;
        }

        foreach ($tagMatches as $match) {
            $href = $this->attribute($match['attrs'], 'href');
            if ($href === null || $href === '') {
                continue;
            }

            $affordances[] = new HtmlAffordance(
                $href,
                'get',
                $this->attribute($match['attrs'], 'rel') ?? '',
                $this->attribute($match['attrs'], 'class') ?? '',
            );
        }

        return $affordances;
    }

    private function formAffordance(string $attrs): HtmlAffordance|null
    {
        $href = $this->attribute($attrs, 'action');
        if ($href === null || $href === '') {
            return null;
        }

        $method = strtolower($this->attribute($attrs, 'method') ?? 'get');
        if ($method === 'dialog') {
            return null;
        }

        $method = $method === 'post' ? 'post' : 'get';

        return new HtmlAffordance(
            $href,
            $method,
            $this->attribute($attrs, 'rel') ?? '',
            $this->attribute($attrs, 'class') ?? '',
        );
    }

    private function path(string $href): string
    {
        $path = parse_url($href, PHP_URL_PATH);

        return is_string($path) ? $path : $href;
    }

    /**
     * Reads the attributes in order, so a name inside another attribute's value is not taken for an attribute.
     * The first of duplicate attributes wins, as in an HTML parser.
     */
    private function attribute(string $attrs, string $name): string|null
    {
        if (preg_match_all('/([^\s"\'>\/=]+)(?:\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+)))?/', $attrs, $matches, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL) === false) {
            return null;
        }

        foreach ($matches as $match) {
            if (strtolower((string) $match[1]) !== $name) {
                continue;
            }

            $value = $match[2] ?? $match[3] ?? $match[4] ?? '';

            return html_entity_decode($value, ENT_QUOTES | ENT_HTML5);
        }

        return null;
    }
}
