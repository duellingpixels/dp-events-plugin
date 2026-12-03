<?php
declare(strict_types=1);
namespace DpEvents\Tests\Unit\Security;

use DpEvents\Security\Turnstile;
use PHPUnit\Framework\TestCase;

/** Mimics \DpemailWP\Api\TurnstileVerifier's public surface. */
final class FakeVerifier
{
    public ?string $lastToken = null;
    public ?string $lastIp = null;

    public function __construct(private bool $configured = true, private bool $tokenValid = true)
    {
    }
    public function is_configured(): bool
    {
        return $this->configured;
    }
    public function get_site_key(): string
    {
        return 'SITE_KEY';
    }
    public function render_widget($attributes = []): string
    {
        return '<div class="cf-turnstile" data-sitekey="SITE_KEY"></div>';
    }
    public function verify_token($token, $remote_ip = null): array
    {
        $this->lastToken = $token;
        $this->lastIp = $remote_ip;
        return ['success' => $this->tokenValid];
    }
}

final class TurnstileTest extends TestCase
{
    public function test_available_when_verifier_configured(): void
    {
        $t = new Turnstile(new FakeVerifier(true));
        self::assertTrue($t->isAvailable());
        self::assertStringContainsString('cf-turnstile', $t->renderWidget());
    }

    public function test_not_available_when_verifier_unconfigured(): void
    {
        $t = new Turnstile(new FakeVerifier(false));
        self::assertFalse($t->isAvailable());
        self::assertSame('', $t->renderWidget());
        // Unavailable → verify degrades to true (callers gate on isAvailable()).
        self::assertTrue($t->verify('anything'));
    }

    public function test_verify_passes_token_and_ip_through(): void
    {
        $fake = new FakeVerifier(true, true);
        $t = new Turnstile($fake);
        self::assertTrue($t->verify('tok-123', '203.0.113.9'));
        self::assertSame('tok-123', $fake->lastToken);
        self::assertSame('203.0.113.9', $fake->lastIp);
    }

    public function test_verify_returns_false_on_invalid_token(): void
    {
        $t = new Turnstile(new FakeVerifier(true, false));
        self::assertFalse($t->verify('bad-token'));
    }

    public function test_no_op_when_newsletter_absent(): void
    {
        // No verifier injected and the real class doesn't exist in unit context.
        $t = new Turnstile(null);
        self::assertFalse($t->isAvailable());
        self::assertSame('', $t->renderWidget());
        self::assertTrue($t->verify('x'));
    }
}
