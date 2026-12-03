<?php
declare(strict_types=1);
namespace DpEvents\Tests\Integration\Admin;

use DpEvents\Admin\DeletionGuard;
use DpEvents\Database\Schema;
use DpEvents\PostType\EventMeta;
use DpEvents\Registration\RegistrationRepository;
use DpEvents\Registration\Status;
use WP_UnitTestCase;

final class DeletionGuardTest extends WP_UnitTestCase
{
    public function set_up(): void
    {
        parent::set_up();
        Schema::install();
    }

    public function test_blocks_child_with_active_registrations(): void
    {
        $child = self::factory()->post->create(['post_type' => 'dp_event']);
        (new RegistrationRepository())->upsert($child, ['status' => Status::Confirmed,
            'first_name' => 'A', 'last_name' => 'B', 'email' => 'a@example.net', 'user_id' => 0,
            'subscribed_newsletter' => false]);
        self::assertTrue(DeletionGuard::hasActiveRegistrations($child));
        self::assertTrue(DeletionGuard::blocksDeletion($child));
    }

    public function test_blocks_parent_when_any_child_active(): void
    {
        $parent = self::factory()->post->create(['post_type' => 'dp_event']);
        update_post_meta($parent, EventMeta::IS_PARENT, '1');
        $child = self::factory()->post->create(['post_type' => 'dp_event']);
        update_post_meta($child, EventMeta::PARENT_EVENT, (string) $parent);
        (new RegistrationRepository())->upsert($child, ['status' => Status::Waitlisted,
            'first_name' => 'A', 'last_name' => 'B', 'email' => 'a@example.net', 'user_id' => 0,
            'subscribed_newsletter' => false]);
        self::assertTrue(DeletionGuard::blocksDeletion($parent));
    }

    public function test_allows_clean_event(): void
    {
        $event = self::factory()->post->create(['post_type' => 'dp_event']);
        self::assertFalse(DeletionGuard::blocksDeletion($event));
    }
}
