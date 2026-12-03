<?php
declare(strict_types=1);
namespace DpEvents\Tests\Unit\Newsletter;

use DpEvents\Newsletter\Subscriber;
use PHPUnit\Framework\TestCase;

final class FakeManager
{
    public array $subscribers = []; // email => (object){id,status}
    public array $tags = [];        // [subscriberId => [tagName,...]]
    private int $seq = 0;

    public function get_subscriber_by_email($email)
    {
        return $this->subscribers[$email] ?? false;
    }
    public function create_or_update_subscriber($email, $data = [])
    {
        if (isset($this->subscribers[$email])) {
            $this->subscribers[$email]->status = $data['status'] ?? $this->subscribers[$email]->status;
            return true; // returns bool on update (matches real API)
        }
        $id = ++$this->seq;
        $this->subscribers[$email] = (object) ['id' => $id, 'status' => $data['status'] ?? 'active'];
        return $id; // returns id on create
    }
    public function update_subscriber($id, array $data): bool
    {
        foreach ($this->subscribers as $s) {
            if ($s->id === $id) { $s->status = $data['status'] ?? $s->status; return true; }
        }
        return false;
    }
    public function add_subscriber_tag(int $id, $tag): bool
    {
        $this->tags[$id][] = (string) $tag;
        return true;
    }
    public function remove_subscriber_tag(int $id, $tag): bool
    {
        $this->tags[$id] = array_values(array_diff($this->tags[$id] ?? [], [(string) $tag]));
        return true;
    }
}

final class SubscriberTaggingTest extends TestCase
{
    public function test_ensure_record_only_creates_pending_subscriber_and_returns_id(): void
    {
        $m = new FakeManager();
        $adapter = new Subscriber($m);
        $id = $adapter->ensureRecordId('new@example.net', 'A', 'B');
        self::assertSame(1, $id);
        self::assertSame('pending', $m->subscribers['new@example.net']->status);
    }

    public function test_ensure_returns_existing_id_without_changing_status(): void
    {
        $m = new FakeManager();
        $m->subscribers['has@example.net'] = (object) ['id' => 42, 'status' => 'active'];
        $adapter = new Subscriber($m);
        self::assertSame(42, $adapter->ensureRecordId('has@example.net', 'A', 'B'));
        self::assertSame('active', $m->subscribers['has@example.net']->status);
    }

    public function test_tag_location_adds_tag_by_id(): void
    {
        $m = new FakeManager();
        $adapter = new Subscriber($m);
        self::assertTrue($adapter->tagLocation('t@example.net', 'A', 'B', 'summit-mel'));
        $id = $m->subscribers['t@example.net']->id;
        self::assertSame(['summit-mel'], $m->tags[$id]);
    }

    public function test_mark_opted_in_never_sets_active(): void
    {
        $m = new FakeManager();
        $adapter = new Subscriber($m);
        $adapter->ensureRecordId('o@example.net', 'A', 'B'); // pending
        $adapter->markOptedIn('o@example.net', 'A', 'B');
        self::assertSame('pending', $m->subscribers['o@example.net']->status);
    }

    public function test_untag_location_removes_tag(): void
    {
        $m = new FakeManager();
        $adapter = new Subscriber($m);
        $adapter->tagLocation('u@example.net', 'A', 'B', 'summit-syd');
        self::assertTrue($adapter->untagLocation('u@example.net', 'summit-syd'));
        $id = $m->subscribers['u@example.net']->id;
        self::assertSame([], $m->tags[$id]);
    }

    public function test_methods_are_noops_when_manager_absent(): void
    {
        $adapter = new Subscriber(null);
        self::assertNull($adapter->ensureRecordId('z@example.net', 'A', 'B'));
        self::assertFalse($adapter->tagLocation('z@example.net', 'A', 'B', 'x'));
        self::assertFalse($adapter->untagLocation('z@example.net', 'x'));
    }
}
