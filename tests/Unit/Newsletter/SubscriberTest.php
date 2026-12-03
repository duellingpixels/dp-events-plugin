<?php

declare(strict_types=1);

namespace DpEvents\Tests\Unit\Newsletter;

use DpEvents\Newsletter\Subscriber;
use PHPUnit\Framework\TestCase;

final class SubscriberTest extends TestCase
{
    public function test_returns_false_when_manager_class_absent(): void
    {
        // In the unit test env the DpemailWP class does not exist.
        $subscriber = new Subscriber();
        self::assertFalse($subscriber->subscribe('a@example.com', 'Ada', 'Lovelace'));
    }

    public function test_delegates_to_injected_manager(): void
    {
        $manager = new class {
            public array $calls = [];
            /** @return int */
            public function create_or_update_subscriber(string $email, array $data)
            {
                $this->calls[] = [$email, $data];

                return 99;
            }
        };

        $subscriber = new Subscriber($manager);
        $ok = $subscriber->subscribe('a@example.com', 'Ada', 'Lovelace');

        self::assertTrue($ok);
        self::assertSame('a@example.com', $manager->calls[0][0]);
        self::assertSame('Ada', $manager->calls[0][1]['first_name']);
        self::assertSame('dp_events', $manager->calls[0][1]['source']);
    }
}
