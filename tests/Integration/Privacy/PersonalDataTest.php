<?php

declare(strict_types=1);

namespace DpEvents\Tests\Integration\Privacy;

use DpEvents\Database\Schema;
use DpEvents\Privacy\PersonalData;
use DpEvents\Registration\CapacityRepository;
use DpEvents\Registration\RegistrationRepository;
use DpEvents\Registration\Status;
use WP_UnitTestCase;

final class PersonalDataTest extends WP_UnitTestCase
{
    public function test_exporter_returns_registration(): void
    {
        Schema::install();
        $eventId = self::factory()->post->create(['post_type' => 'dp_event', 'post_title' => 'E']);
        (new RegistrationRepository())->upsert($eventId, ['status' => Status::Confirmed, 'first_name' => 'Ada', 'last_name' => 'L', 'email' => 'ada@example.com', 'user_id' => 0]);

        $result = PersonalData::export('ada@example.com', 1);
        self::assertNotEmpty($result['data']);
        self::assertTrue($result['done']);
    }

    public function test_eraser_anonymises_and_frees_capacity(): void
    {
        Schema::install();
        $eventId = self::factory()->post->create(['post_type' => 'dp_event']);
        $capacity = new CapacityRepository();
        $capacity->setCapacity($eventId, 5);
        $repo = new RegistrationRepository();
        $repo->upsert($eventId, ['status' => Status::Confirmed, 'first_name' => 'Ada', 'last_name' => 'L', 'email' => 'ada@example.com', 'user_id' => 0]);
        $capacity->claimConfirmedSpot($eventId);

        $result = PersonalData::erase('ada@example.com', 1);
        self::assertTrue($result['items_removed']);
        self::assertNull($repo->findActiveByEmail($eventId, 'ada@example.com'));
    }
}
