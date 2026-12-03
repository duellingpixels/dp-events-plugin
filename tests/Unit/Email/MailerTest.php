<?php

declare(strict_types=1);

namespace DpEvents\Tests\Unit\Email;

use Brain\Monkey;
use Brain\Monkey\Functions;
use DpEvents\Email\Mailer;
use PHPUnit\Framework\TestCase;

final class MailerTest extends TestCase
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

    public function test_sends_html_via_wp_mail(): void
    {
        $captured = [];
        Functions\when('wp_mail')->alias(function ($to, $subject, $body, $headers, $attachments) use (&$captured): bool {
            $captured = compact('to', 'subject', 'body', 'headers', 'attachments');

            return true;
        });

        $mailer = new Mailer();
        $ok = $mailer->send('a@example.com', 'Hi', '<p>Body</p>', ['/tmp/x.ics']);

        self::assertTrue($ok);
        self::assertSame('a@example.com', $captured['to']);
        self::assertSame('Hi', $captured['subject']);
        // Body is wrapped in a full HTML document with a 600px max-width container.
        self::assertStringContainsString('<!DOCTYPE html>', $captured['body']);
        self::assertStringContainsString('max-width:600px', $captured['body']);
        self::assertStringContainsString('<p>Body</p>', $captured['body']);
        // HTML content type so the newsletter plugin (or core) sends it as HTML, not plain text.
        self::assertContains('Content-Type: text/html; charset=UTF-8', $captured['headers']);
        self::assertSame(['/tmp/x.ics'], $captured['attachments']);
    }

    public function test_returns_false_when_wp_mail_fails(): void
    {
        Functions\when('wp_mail')->justReturn(false);

        $mailer = new Mailer();

        self::assertFalse($mailer->send('a@example.com', 'Hi', '<p>Body</p>'));
    }

    public function test_does_not_set_a_from_header(): void
    {
        // dp-email-newsletter is the single source of truth for the sender, so dp-events
        // must NOT inject its own From — it would override the verified sender.
        $captured = [];
        Functions\when('wp_mail')->alias(function ($to, $subject, $body, $headers, $attachments) use (&$captured): bool {
            $captured = $headers;

            return true;
        });

        (new Mailer())->send('a@example.com', 'Hi', '<p>Body</p>');

        foreach ($captured as $header) {
            self::assertStringStartsNotWith('From:', (string) $header);
        }
    }
}
