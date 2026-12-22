<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Auth;

use Override;

use function explode;
use function headers_sent;
use function session_name;
use function session_start;
use function session_status;
use function strtolower;
use function trim;

use const PHP_SAPI;
use const PHP_SESSION_ACTIVE;

/**
 * Production {@see SessionStarterInterface}: starts a cookie-backed PHP session under a given
 * cookie name, once, with the options every BeMart session adapter and the CSRF store share.
 *
 * Extracted from near-identical private methods that used to live on the session adapters
 * ({@see EccubeSharedSessionAdapter}, {@see HtmlAdminSessionAdapter}) and the since-removed CSRF
 * adapter - each hardcoded the same cookie name and the same options, so which cookie a request's
 * session lived under was a fact only recoverable by reading Auth/ adapter internals rather than
 * the context module that wires them. See #93.
 */
final class CookieSessionStarter implements SessionStarterInterface
{
    public function __construct(
        private readonly string $cookieName,
    ) {
    }

    #[Override]
    public function ensureStarted(): void
    {
        // CLI has no real session. Tests can still poke $_SESSION directly;
        // this starter just won't try to start a session machinery that
        // would emit a warning or fail.
        if (PHP_SAPI === 'cli') {
            return;
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        if (headers_sent()) {
            // Cannot start a session now; treat request as anonymous.
            return;
        }

        session_name($this->cookieName);
        // No error suppression: if session_start emits a warning, surface
        // it. The headers_sent() guard above covers the common case;
        // other failures (session.save_path unwritable, etc.) are
        // operator-config issues that must be visible in the error log,
        // not silently swallowed into "request is anonymous".
        session_start([
            'use_strict_mode' => true,
            'cookie_httponly' => true,
            'cookie_samesite' => 'Lax',
            // PHP would add its own Cache-Control; the response's headers are the only ones.
            'cache_limiter' => '',
            // Over plain HTTP the php.ini value of session.cookie_secure stands.
            ...($this->isHttps() ? ['cookie_secure' => true] : []),
        ]);
    }

    #[Override]
    public function resume(): void
    {
        if (isset($_COOKIE[$this->cookieName])) {
            $this->ensureStarted();
        }
    }

    /** A TLS-terminating proxy forwards plain HTTP, so the forwarded scheme counts too. */
    private function isHttps(): bool
    {
        $https = strtolower($_SERVER['HTTPS'] ?? '');
        $forwardedProto = explode(',', $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '');

        return ($https !== '' && $https !== 'off') || strtolower(trim($forwardedProto[0])) === 'https';
    }
}
