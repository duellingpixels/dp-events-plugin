<?php

declare(strict_types=1);

namespace DpEvents\Tests\Unit\Rest;

use DpEvents\Newsletter\Subscriber;
use DpEvents\Rest\RegisterController;
use PHPUnit\Framework\TestCase;

/** A stand-in for the DP Email Newsletter subscriber manager (2.8.6+, with tagging). */
final class ChoiceFakeManager
{
    /** @var array<string,object> email => (object){id,status} */
    public array $subscribers = [];
    /** @var array<int,list<string>> subscriber id => tags */
    public array $tags = [];
    private int $seq = 0;

    public function get_subscriber_by_email($email)
    {
        return $this->subscribers[$email] ?? false;
    }

    public function create_or_update_subscriber($email, $data = [])
    {
        if (isset($this->subscribers[$email])) {
            $this->subscribers[$email]->status = $data['status'] ?? $this->subscribers[$email]->status;
            return true;
        }
        $id = ++$this->seq;
        $this->subscribers[$email] = (object) ['id' => $id, 'status' => $data['status'] ?? 'active'];
        return $id;
    }

    public function add_subscriber_tag(int $id, $tag): bool
    {
        $this->tags[$id][] = (string) $tag;
        return true;
    }
}

/**
 * The rule: a registrant reaches the newsletter list, and gets the event's
 * newsletter tag, only if they ticked the newsletter box.
 */
final class NewsletterChoiceTest extends TestCase
{
    public function test_no_tick_adds_nobody_and_tags_nobody(): void
    {
        $m = new ChoiceFakeManager();
        RegisterController::recordNewsletterChoice(new Subscriber($m), false, 'no@example.net', 'A', 'B', 'summit-mel');

        self::assertSame([], $m->subscribers);
        self::assertSame([], $m->tags);
    }

    public function test_no_tick_leaves_an_existing_subscriber_untagged_and_unchanged(): void
    {
        $m = new ChoiceFakeManager();
        $m->subscribers['has@example.net'] = (object) ['id' => 7, 'status' => 'active'];
        RegisterController::recordNewsletterChoice(new Subscriber($m), false, 'has@example.net', 'A', 'B', 'summit-mel');

        self::assertSame('active', $m->subscribers['has@example.net']->status);
        self::assertSame([], $m->tags);
    }

    public function test_tick_adds_a_new_address_as_pending_with_the_tag(): void
    {
        $m = new ChoiceFakeManager();
        RegisterController::recordNewsletterChoice(new Subscriber($m), true, 'yes@example.net', 'A', 'B', 'summit-mel');

        self::assertSame('pending', $m->subscribers['yes@example.net']->status);
        self::assertSame(['summit-mel'], $m->tags[$m->subscribers['yes@example.net']->id]);
    }

    public function test_tick_tags_an_existing_subscriber_without_changing_their_status(): void
    {
        $m = new ChoiceFakeManager();
        $m->subscribers['gone@example.net'] = (object) ['id' => 7, 'status' => 'unsubscribed'];
        $m->subscribers['here@example.net'] = (object) ['id' => 8, 'status' => 'active'];
        $adapter = new Subscriber($m);
        RegisterController::recordNewsletterChoice($adapter, true, 'gone@example.net', 'A', 'B', 'summit-mel');
        RegisterController::recordNewsletterChoice($adapter, true, 'here@example.net', 'A', 'B', 'summit-mel');

        self::assertSame('unsubscribed', $m->subscribers['gone@example.net']->status);
        self::assertSame('active', $m->subscribers['here@example.net']->status);
        self::assertSame(['summit-mel'], $m->tags[7]);
        self::assertSame(['summit-mel'], $m->tags[8]);
    }

    public function test_tick_with_no_tag_on_the_event_adds_a_pending_subscriber_and_no_tag(): void
    {
        $m = new ChoiceFakeManager();
        RegisterController::recordNewsletterChoice(new Subscriber($m), true, 'plain@example.net', 'A', 'B', '');

        self::assertSame('pending', $m->subscribers['plain@example.net']->status);
        self::assertSame([], $m->tags);
    }
}
