<?php

declare(strict_types=1);

namespace DpEvents\Tests\Integration\Registration;

use DpEvents\Database\Schema;
use DpEvents\Registration\RegistrationRepository;
use DpEvents\Registration\Status;
use WP_UnitTestCase;

final class RegistrationRepositoryTest extends WP_UnitTestCase
{
    private RegistrationRepository $repo;
    private int $eventId = 0;

    public function set_up(): void
    {
        parent::set_up();
        Schema::install();
        $this->repo = new RegistrationRepository();
        $this->eventId = self::factory()->post->create(['post_type' => 'dp_event']);
    }

    public function test_upsert_creates_then_finds_by_email(): void
    {
        $id = $this->repo->upsert($this->eventId, [
            'status' => Status::Confirmed,
            'first_name' => 'Ada',
            'last_name' => 'Lovelace',
            'email' => 'ada@example.com',
            'user_id' => 0,
        ]);
        self::assertGreaterThan(0, $id);

        $found = $this->repo->findActiveByEmail($this->eventId, 'ada@example.com');
        self::assertNotNull($found);
        self::assertSame('Ada', $found->firstName);
        self::assertNotSame('', $found->token);
    }

    public function test_reactivation_reuses_row_and_resets_fields(): void
    {
        $id = $this->repo->upsert($this->eventId, [
            'status' => Status::Confirmed, 'first_name' => 'Ada', 'last_name' => 'L',
            'email' => 'ada@example.com', 'user_id' => 0,
        ]);
        $this->repo->markCancelled($id);
        self::assertNull($this->repo->findActiveByEmail($this->eventId, 'ada@example.com'));

        $id2 = $this->repo->upsert($this->eventId, [
            'status' => Status::Waitlisted, 'first_name' => 'Ada', 'last_name' => 'L',
            'email' => 'ada@example.com', 'user_id' => 7,
        ]);
        self::assertSame($id, $id2, 'Must reuse the same row');

        $found = $this->repo->findActiveByEmail($this->eventId, 'ada@example.com');
        self::assertNotNull($found);
        self::assertSame(Status::Waitlisted, $found->status);
        self::assertSame(7, $found->userId);
    }

    public function test_oldest_waitlisted_is_returned_for_promotion(): void
    {
        $first = $this->repo->upsert($this->eventId, [
            'status' => Status::Waitlisted, 'first_name' => 'A', 'last_name' => '',
            'email' => 'a@example.com', 'user_id' => 0,
        ]);
        $this->repo->upsert($this->eventId, [
            'status' => Status::Waitlisted, 'first_name' => 'B', 'last_name' => '',
            'email' => 'b@example.com', 'user_id' => 0,
        ]);
        $oldest = $this->repo->oldestWaitlisted($this->eventId);
        self::assertNotNull($oldest);
        self::assertSame($first, $oldest->id);
    }
}
