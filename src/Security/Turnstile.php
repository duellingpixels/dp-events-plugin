<?php

declare(strict_types=1);

namespace DpEvents\Security;

defined('ABSPATH') || exit;

/**
 * Thin adapter over dp-email-newsletter's Cloudflare Turnstile verifier
 * (\DpemailWP\Api\TurnstileVerifier, v2.8.6+). Keeps the dependency isolated
 * and mockable, and degrades to a no-op when the newsletter plugin is inactive
 * or Turnstile isn't configured — so a "require Turnstile" event never locks
 * registrations out when the dependency is missing.
 */
final class Turnstile
{
    private ?object $verifier;

    public function __construct(?object $verifier = null)
    {
        if ($verifier !== null) {
            $this->verifier = $verifier;

            return;
        }
        $class = '\\DpemailWP\\Api\\TurnstileVerifier';
        $this->verifier = class_exists($class) ? new $class() : null;
    }

    /** True only when the newsletter exposes a configured Turnstile (both keys set). */
    public function isAvailable(): bool
    {
        return $this->verifier !== null
            && method_exists($this->verifier, 'is_configured')
            && (bool) $this->verifier->is_configured();
    }

    /** The widget markup (and the verifier enqueues Cloudflare's api.js), or '' when unavailable. */
    public function renderWidget(): string
    {
        if (!$this->isAvailable() || !method_exists($this->verifier, 'render_widget')) {
            return '';
        }

        return (string) $this->verifier->render_widget(['theme' => 'light']);
    }

    /**
     * Verify a Turnstile response token. Returns true when unavailable (graceful
     * degradation — callers gate on isAvailable() before treating false as a failure).
     */
    public function verify(string $token, ?string $remoteIp = null): bool
    {
        if (!$this->isAvailable() || !method_exists($this->verifier, 'verify_token')) {
            return true;
        }
        $result = $this->verifier->verify_token($token, $remoteIp);

        return is_array($result) ? (bool) ($result['success'] ?? false) : (bool) $result;
    }
}
