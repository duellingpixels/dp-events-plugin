<?php

declare(strict_types=1);

namespace DpEvents\Tests\Unit\PostType;

use Brain\Monkey;
use Brain\Monkey\Functions;
use DpEvents\PostType\EventMeta;
use PHPUnit\Framework\TestCase;

final class EventMetaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }

    public function test_questions_decodes_stored_json(): void
    {
        // Use json_encode directly so we don't call wp_json_encode in test-body before it's stubbed.
        // The stub is still registered so EventMeta::questions() (which calls get_post_meta) works.
        Functions\when('get_post_meta')->justReturn(
            json_encode([['key' => 'diet', 'label' => 'Dietary needs', 'type' => 'text', 'required' => false, 'options' => []]])
        );

        $questions = EventMeta::questions(123);
        self::assertCount(1, $questions);
        self::assertSame('diet', $questions[0]['key']);
    }

    public function test_questions_empty_when_meta_missing(): void
    {
        Functions\when('get_post_meta')->justReturn('');
        self::assertSame([], EventMeta::questions(123));
    }
}
