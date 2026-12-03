<?php

declare(strict_types=1);

namespace DpEvents\Rest;

use DpEvents\Newsletter\Subscriber;
use DpEvents\PostType\EventMeta;
use DpEvents\PostType\EventPostType;
use DpEvents\PostType\MultiVenueRepository;
use DpEvents\Registration\CapacityRepository;
use DpEvents\Registration\FieldValidator;
use DpEvents\Registration\Registrar;
use DpEvents\Registration\RegistrationRepository;
use DpEvents\Registration\RegistrationResult;
use DpEvents\Security\Turnstile;
use WP_REST_Request;
use WP_REST_Response;

defined('ABSPATH') || exit;

final class RegisterController
{
    public const NAMESPACE = 'dp-events/v1';

    public function boot(): void
    {
        add_action('rest_api_init', [$this, 'registerRoutes']);
        add_action('template_redirect', [$this, 'maybeHandleCancel']);
    }

    public function registerRoutes(): void
    {
        register_rest_route(self::NAMESPACE, '/register', [
            'methods' => 'POST',
            'callback' => [$this, 'handleRegister'],
            'permission_callback' => [$this, 'checkNonce'],
        ]);
    }

    public function checkNonce(WP_REST_Request $request): bool
    {
        // The hydration endpoint handed the client a fresh wp_rest nonce.
        return (bool) wp_verify_nonce((string) $request->get_header('X-WP-Nonce'), 'wp_rest');
    }

    public function handleRegister(WP_REST_Request $request): WP_REST_Response
    {
        $eventId = (int) $request->get_param('event_id');
        if (get_post_type($eventId) !== EventPostType::SLUG) {
            return $this->error('not_found', 'Event not found.', 404);
        }

        if (EventMeta::isParent($eventId)) {
            return $this->error('is_parent', 'Please choose a location to register for.', 422);
        }

        $parentId = (int) $request->get_param('parent_id');
        if ($parentId > 0) {
            if (EventMeta::parentEvent($eventId) !== $parentId) {
                return $this->error('bad_parent', 'Invalid location selection.', 422);
            }
        }

        // Honeypot: real users leave 'hp' empty.
        if ((string) $request->get_param('hp') !== '') {
            return $this->error('spam', 'Rejected.', 422);
        }

        // Cloudflare Turnstile — enforced server-side off the event's own meta (tamper-proof),
        // only when the event requires it AND the dependency is configured/available.
        if (EventMeta::effectiveRequireTurnstile($eventId)) {
            $turnstile = $this->turnstileAdapter();
            if ($turnstile->isAvailable()) {
                $ip = isset($_SERVER['REMOTE_ADDR'])
                    ? sanitize_text_field(wp_unslash((string) $_SERVER['REMOTE_ADDR']))
                    : null;
                if (!$turnstile->verify((string) $request->get_param('turnstile_token'), $ip)) {
                    return $this->error('turnstile_failed', __('Spam check failed — please try again.', 'dp-events'), 422);
                }
            }
        }

        if (!EventMeta::registrationOpen($eventId) || $this->pastCloseDate($eventId)) {
            return $this->error('closed', 'Registration is closed.', 422);
        }

        $email = sanitize_email((string) $request->get_param('email'));
        if (!is_email($email)) {
            return $this->error('invalid_email', 'Please enter a valid email address.', 422);
        }

        $firstName = sanitize_text_field((string) $request->get_param('first_name'));
        if ($firstName === '') {
            return $this->error('invalid_name', 'Please enter your name.', 422);
        }
        $lastName = sanitize_text_field((string) $request->get_param('last_name'));

        $rawAnswers = (array) ($request->get_param('answers') ?: []);
        [$answers, $fieldErrors] = FieldValidator::validate(EventMeta::questions($eventId), $rawAnswers);
        if ($fieldErrors !== []) {
            return new WP_REST_Response(['error' => 'validation', 'fields' => $fieldErrors], 422);
        }

        // Simple per-IP rate limit: max 5 attempts / 10 min.
        if ($this->rateLimited($eventId)) {
            return $this->error('rate_limited', 'Too many attempts, please try again shortly.', 429);
        }

        $registrar = new Registrar(new CapacityRepository(), new RegistrationRepository());
        $result = $registrar->register($eventId, [
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email,
            'user_id' => get_current_user_id(),
            'subscribe' => (bool) $request->get_param('subscribe'),
            'answers' => $answers,
        ]);

        if ($result->outcome === RegistrationResult::OUTCOME_FULL) {
            return new WP_REST_Response([
                'outcome' => 'full',
                'message' => __('Sorry, this location is full.', 'dp-events'),
            ], 422);
        }

        if ($result->outcome === RegistrationResult::OUTCOME_CONFIRMED
            || $result->outcome === RegistrationResult::OUTCOME_WAITLISTED) {
            self::recordNewsletterChoice(
                $this->subscriberAdapter(),
                (bool) $request->get_param('subscribe'),
                $email,
                $firstName,
                $lastName,
                EventMeta::locationTag($eventId)
            );
        }

        return new WP_REST_Response([
            'outcome' => $result->outcome,
            'waitlist_position' => $result->waitlistPosition,
            'message' => $this->message($result->outcome),
        ], 200);
    }

    /**
     * Pass a registrant on to the newsletter plugin, but only if they ticked the
     * "Subscribe to our newsletter" box. Someone who did not tick is never added
     * to the newsletter list and never given the event's newsletter tag.
     *
     * This runs once, when the form is submitted. Nothing else in the plugin adds
     * or tags a subscriber: a move from the waitlist to confirmed does not, and
     * there is no admin screen that adds a registration.
     */
    public static function recordNewsletterChoice(
        object $adapter,
        bool $ticked,
        string $email,
        string $firstName,
        string $lastName,
        string $tag
    ): void {
        if (!$ticked) {
            return;
        }
        $adapter->markOptedIn($email, $firstName, $lastName);
        if ($tag !== '') {
            $adapter->tagLocation($email, $firstName, $lastName, $tag);
        }
    }

    public function maybeHandleCancel(): void
    {
        if (!isset($_GET['dp_events_cancel'], $_GET['token'])) {
            return;
        }
        $token = sanitize_text_field(wp_unslash((string) $_GET['token']));
        $repo = new RegistrationRepository();
        $registration = $repo->findByToken($token);
        if ($registration === null) {
            wp_die(esc_html__('This registration could not be found or was already cancelled.', 'dp-events'));
        }
        if (!$registration->status->isActive()) {
            wp_die(esc_html__('This registration could not be found or was already cancelled.', 'dp-events'), '', ['response' => 200]);
        }

        // Opening the link (GET) only shows a confirmation page. The registration is
        // cancelled by the POST from that page's button, so a mail scanner or link
        // preview that fetches the URL cannot cancel anything.
        $requestMethod = isset($_SERVER['REQUEST_METHOD']) ? strtoupper((string) $_SERVER['REQUEST_METHOD']) : 'GET';
        if ($requestMethod !== 'POST' || !isset($_POST['dp_events_cancel_confirm'])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- visitor is not logged in; the secret token in the URL is the check
            $action = add_query_arg(['dp_events_cancel' => '1', 'token' => $token], home_url('/'));
            wp_die(
                '<p>' . esc_html(sprintf(
                    /* translators: %s: event title */
                    __('Cancel your registration for %s?', 'dp-events'),
                    get_the_title($registration->eventId)
                )) . '</p>'
                . '<form method="post" action="' . esc_url($action) . '">'
                . '<input type="hidden" name="dp_events_cancel_confirm" value="1" />'
                . '<button type="submit">' . esc_html__('Cancel my registration', 'dp-events') . '</button>'
                . '</form>',
                esc_html__('Cancel registration', 'dp-events'),
                ['response' => 200]
            );
        }

        $email = $registration->email;
        $tag = EventMeta::locationTag($registration->eventId);

        (new Registrar(new CapacityRepository(), $repo))->cancelById($registration->id);

        if ($tag !== '') {
            $otherEventIds = array_values(array_filter(
                (new MultiVenueRepository())->eventIdsWithTag($tag),
                static fn (int $id): bool => $id !== $registration->eventId
            ));
            if (!$repo->hasActiveByEmailInEvents($email, $otherEventIds)) {
                $this->subscriberAdapter()->untagLocation($email, $tag);
            }
        }

        wp_die(esc_html__('Your registration has been cancelled.', 'dp-events'), '', ['response' => 200]);
    }

    private function subscriberAdapter(): object
    {
        /** Filter: substitute the newsletter subscriber adapter (used in tests). */
        return apply_filters('dp_events_subscriber_adapter', new Subscriber());
    }

    private function turnstileAdapter(): object
    {
        /** Filter: substitute the Turnstile adapter (used in tests). */
        return apply_filters('dp_events_turnstile_adapter', new Turnstile());
    }

    private function rateLimited(int $eventId): bool
    {
        $ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash((string) $_SERVER['REMOTE_ADDR'])) : 'unknown';
        $key = 'dp_ev_rl_' . md5($eventId . '|' . $ip);
        $count = (int) get_transient($key);
        if ($count >= 5) {
            return true;
        }
        set_transient($key, $count + 1, 10 * MINUTE_IN_SECONDS);

        return false;
    }

    private function message(string $outcome): string
    {
        return match ($outcome) {
            RegistrationResult::OUTCOME_CONFIRMED => __('You are registered! Check your email for confirmation and a calendar invite.', 'dp-events'),
            RegistrationResult::OUTCOME_WAITLISTED => __('This event is full — you have been added to the waitlist and will be emailed if a spot opens up.', 'dp-events'),
            RegistrationResult::OUTCOME_FULL => __('Sorry, this location is full.', 'dp-events'),
            default => __('You are already registered for this event.', 'dp-events'),
        };
    }

    private function pastCloseDate(int $eventId): bool
    {
        $close = EventMeta::closeDateUtc($eventId);
        return $close !== null && strtotime($close . ' UTC') < time();
    }

    private function error(string $code, string $message, int $status): WP_REST_Response
    {
        return new WP_REST_Response(['error' => $code, 'message' => $message], $status);
    }
}
