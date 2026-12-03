<?php
declare(strict_types=1);
namespace DpEvents\Tests\Unit\Newsletter;

use DpEvents\Newsletter\Subscriber;
use PHPUnit\Framework\TestCase;

/**
 * Simulates dp-email-newsletter < 2.8.6: subscriber create/update + lookup exist,
 * but the tagging API (add_subscriber_tag / remove_subscriber_tag) does NOT.
 * A plain newsletter opt-in must still work against this manager.
 */
final class LegacyManager
{
    public array $subscribers = []; // email => (object){id,status}
    private int $seq = 0;

    public function get_subscriber_by_email($email)
    {
        return $this->subscribers[$email] ?? false;
    }
    public function create_or_update_subscriber($email, $data = [])
    {
        if (isset($this->subscribers[$email])) {
            $this->subscribers[$email]->status = $data['status'] ?? $this->subscribers[$email]->status;
            return true; // bool on update (matches real API)
        }
        $id = ++$this->seq;
        $this->subscribers[$email] = (object) ['id' => $id, 'status' => $data['status'] ?? 'active'];
        return $id; // id on create
    }
    public function update_subscriber($id, array $data): bool
    {
        foreach ($this->subscribers as $s) {
            if ($s->id === $id) { $s->status = $data['status'] ?? $s->status; return true; }
        }
        return false;
    }
    // NOTE: deliberately no add_subscriber_tag / remove_subscriber_tag (pre-2.8.6).
}

final class OptInWithoutTaggingTest extends TestCase
{
    public function test_opt_in_creates_pending_subscriber_when_tagging_api_absent(): void
    {
        $m = new LegacyManager();
        $adapter = new Subscriber($m);
        self::assertTrue($adapter->markOptedIn('legacy@example.net', 'A', 'B'));
        // The public form never creates an active subscriber: the address is unverified.
        self::assertSame('pending', $m->subscribers['legacy@example.net']->status);
    }

    public function test_opt_in_leaves_existing_pending_subscriber_pending(): void
    {
        $m = new LegacyManager();
        $m->subscribers['pending@example.net'] = (object) ['id' => 7, 'status' => 'pending'];
        $adapter = new Subscriber($m);
        self::assertTrue($adapter->markOptedIn('pending@example.net', 'A', 'B'));
        self::assertSame('pending', $m->subscribers['pending@example.net']->status);
    }

    public function test_opt_in_does_not_change_an_existing_subscribers_status(): void
    {
        $m = new LegacyManager();
        $m->subscribers['gone@example.net'] = (object) ['id' => 8, 'status' => 'unsubscribed'];
        $m->subscribers['here@example.net'] = (object) ['id' => 9, 'status' => 'active'];
        $adapter = new Subscriber($m);
        self::assertTrue($adapter->markOptedIn('gone@example.net', 'A', 'B'));
        self::assertTrue($adapter->markOptedIn('here@example.net', 'A', 'B'));
        self::assertSame('unsubscribed', $m->subscribers['gone@example.net']->status);
        self::assertSame('active', $m->subscribers['here@example.net']->status);
    }

    public function test_opt_in_is_skipped_when_manager_cannot_look_up_by_email(): void
    {
        // Without a lookup, create_or_update_subscriber() could overwrite an existing status.
        $m = new class {
            public array $calls = [];
            public function create_or_update_subscriber($email, $data = [])
            {
                $this->calls[] = $email;
                return 1;
            }
        };
        $adapter = new Subscriber($m);
        self::assertFalse($adapter->markOptedIn('nolookup@example.net', 'A', 'B'));
        self::assertSame([], $m->calls);
    }

    public function test_opt_in_is_noop_when_manager_absent(): void
    {
        $adapter = new Subscriber(null);
        self::assertFalse($adapter->markOptedIn('z@example.net', 'A', 'B'));
    }
}
