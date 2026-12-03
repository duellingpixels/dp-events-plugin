<?php

declare(strict_types=1);

namespace DpEvents\Newsletter;

defined('ABSPATH') || exit;

final class Subscriber
{
    private ?object $manager;

    public function __construct(?object $manager = null)
    {
        if ($manager !== null) {
            $this->manager = $manager;

            return;
        }
        $class = '\\DpemailWP\\Subscriber\\Manager';
        if (!class_exists($class)) {
            $this->manager = null;
            return;
        }
        /** @phpstan-ignore-next-line (dynamic plugin-integration class; method_exists is intentional runtime check) */
        $this->manager = method_exists($class, 'instance') ? $class::instance() : new $class();
    }

    public function isAvailable(): bool
    {
        return $this->manager !== null && method_exists($this->manager, 'create_or_update_subscriber');
    }

    /**
     * True when the active newsletter exposes the tagging API (dp-email-newsletter 2.8.6+).
     * Opt-in works without it; location tagging silently no-ops when this is false.
     * Tagging is only ever asked for when the registrant ticked the newsletter box.
     */
    public function supportsTagging(): bool
    {
        return $this->hasTagging();
    }

    public function subscribe(string $email, string $firstName, string $lastName): bool
    {
        if (!$this->isAvailable()) {
            return false;
        }
        $result = $this->manager->create_or_update_subscriber($email, [
            'first_name' => $firstName,
            'last_name' => $lastName,
            'source' => 'dp_events',
        ]);

        return $result !== false;
    }

    private function hasTagging(): bool
    {
        return $this->manager !== null
            && method_exists($this->manager, 'add_subscriber_tag')
            && method_exists($this->manager, 'get_subscriber_by_email');
    }

    public function ensureRecordId(string $email, string $firstName, string $lastName): ?int
    {
        if (!$this->hasTagging()) {
            return null;
        }
        try {
            $existing = $this->manager->get_subscriber_by_email($email);
            if ($existing && isset($existing->id)) {
                return (int) $existing->id;
            }
            $created = $this->manager->create_or_update_subscriber($email, [
                'first_name' => $firstName,
                'last_name' => $lastName,
                'source' => 'dp_events',
                'status' => 'pending',
            ]);
            if (is_int($created) && $created > 0) {
                return $created;
            }
            $after = $this->manager->get_subscriber_by_email($email);
            return ($after && isset($after->id)) ? (int) $after->id : null;
        } catch (\Throwable $e) {
            error_log('[dp-events] ensureRecordId failed: ' . $e->getMessage());
            return null;
        }
    }

    public function tagLocation(string $email, string $firstName, string $lastName, string $tagName): bool
    {
        if ($tagName === '') {
            return false;
        }
        $id = $this->ensureRecordId($email, $firstName, $lastName);
        if ($id === null) {
            return false;
        }
        try {
            return (bool) $this->manager->add_subscriber_tag($id, $tagName);
        } catch (\Throwable $e) {
            error_log('[dp-events] tagLocation failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Record a newsletter opt-in from the public registration form.
     *
     * The form is public and the email address is not verified, so this never
     * makes anyone an active subscriber:
     *  - an address the newsletter already knows is left exactly as it is
     *    (status and name untouched);
     *  - a new address is added with status "pending".
     * DP Events sends no newsletter confirmation email. Moving a pending
     * subscriber to active is left to the newsletter plugin and the site owner.
     */
    public function markOptedIn(string $email, string $firstName, string $lastName): bool
    {
        // Opting in only needs subscriber create + lookup, NOT the tagging API,
        // so it works against newsletter versions older than 2.8.6.
        if (!$this->isAvailable()) {
            return false;
        }
        // Without a lookup we cannot tell a new address from an existing one, and
        // create_or_update_subscriber() would overwrite an existing subscriber's
        // status. Skip the add rather than risk that.
        if (!method_exists($this->manager, 'get_subscriber_by_email')) {
            return false;
        }
        try {
            $existing = $this->manager->get_subscriber_by_email($email);
            if ($existing && isset($existing->id)) {
                return true;
            }
            /** @phpstan-ignore-next-line (method verified in isAvailable(); dynamic plugin object) */
            $res = $this->manager->create_or_update_subscriber($email, [
                'first_name' => $firstName,
                'last_name' => $lastName,
                'source' => 'dp_events',
                'status' => 'pending',
            ]);
            return $res !== false;
        } catch (\Throwable $e) {
            error_log('[dp-events] markOptedIn failed: ' . $e->getMessage());
            return false;
        }
    }

    public function untagLocation(string $email, string $tagName): bool
    {
        if (!$this->hasTagging() || $tagName === '' || !method_exists($this->manager, 'remove_subscriber_tag')) {
            return false;
        }
        try {
            /** @phpstan-ignore-next-line (method verified in hasTagging(); dynamic plugin object) */
            $existing = $this->manager->get_subscriber_by_email($email);
            if (!$existing || !isset($existing->id)) {
                return false;
            }
            return (bool) $this->manager->remove_subscriber_tag((int) $existing->id, $tagName);
        } catch (\Throwable $e) {
            error_log('[dp-events] untagLocation failed: ' . $e->getMessage());
            return false;
        }
    }
}
