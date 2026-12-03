<?php

declare(strict_types=1);

namespace DpEvents\Tests\Integration\Registration;

use DpEvents\Database\Schema;
use DpEvents\Registration\CapacityRepository;
use WP_UnitTestCase;

final class CapacityRepositoryTest extends WP_UnitTestCase
{
    private CapacityRepository $repo;
    private int $eventId = 0;

    public function set_up(): void
    {
        parent::set_up();
        Schema::install();
        $this->repo = new CapacityRepository();
        $this->eventId = self::factory()->post->create(['post_type' => 'dp_event']);
    }

    public function test_set_capacity_creates_row(): void
    {
        $this->repo->setCapacity($this->eventId, 2);
        $state = $this->repo->state($this->eventId);
        self::assertSame(2, $state['capacity']);
        self::assertSame(0, $state['confirmed_count']);
        self::assertSame(2, $state['spots_left']);
    }

    public function test_claim_confirmed_until_full_then_blocks(): void
    {
        $this->repo->setCapacity($this->eventId, 2);
        self::assertTrue($this->repo->claimConfirmedSpot($this->eventId));
        self::assertTrue($this->repo->claimConfirmedSpot($this->eventId));
        self::assertFalse($this->repo->claimConfirmedSpot($this->eventId)); // full
        self::assertSame(2, $this->repo->state($this->eventId)['confirmed_count']);
    }

    public function test_zero_capacity_is_unlimited(): void
    {
        $this->repo->setCapacity($this->eventId, 0);
        self::assertTrue($this->repo->claimConfirmedSpot($this->eventId));
        self::assertTrue($this->repo->claimConfirmedSpot($this->eventId));
    }

    public function test_release_then_promote(): void
    {
        $this->repo->setCapacity($this->eventId, 1);
        self::assertTrue($this->repo->claimConfirmedSpot($this->eventId));
        $this->repo->incrementWaitlist($this->eventId);
        $this->repo->releaseConfirmedSpot($this->eventId);
        self::assertSame(0, $this->repo->state($this->eventId)['confirmed_count']);
        // Promotion re-claims the freed seat for a waitlister:
        self::assertTrue($this->repo->claimConfirmedSpot($this->eventId));
        $this->repo->decrementWaitlist($this->eventId);
        self::assertSame(0, $this->repo->state($this->eventId)['waitlist_count']);
    }

    public function test_release_does_not_go_below_zero(): void
    {
        $this->repo->setCapacity($this->eventId, 5);
        // confirmed_count is 0 — releasing must stay at 0, not underflow to -1.
        $this->repo->releaseConfirmedSpot($this->eventId);
        self::assertSame(0, $this->repo->state($this->eventId)['confirmed_count']);

        $this->repo->decrementWaitlist($this->eventId);
        self::assertSame(0, $this->repo->state($this->eventId)['waitlist_count']);
    }

    public function test_recount_reconciles_from_registrations(): void
    {
        global $wpdb;
        $this->repo->setCapacity($this->eventId, 5);
        $wpdb->query(
            $wpdb->prepare(
                "UPDATE {$wpdb->prefix}dp_event_capacity SET confirmed_count = 99 WHERE event_id = %d",
                $this->eventId
            )
        );
        $this->repo->recount($this->eventId); // no registrations exist
        self::assertSame(0, $this->repo->state($this->eventId)['confirmed_count']);
    }
}
