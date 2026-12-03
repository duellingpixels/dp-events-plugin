<?php

declare(strict_types=1);

namespace DpEvents\Tests\Unit\Support;

use Brain\Monkey;
use Brain\Monkey\Functions;
use DpEvents\Support\Dependencies;
use PHPUnit\Framework\TestCase;

final class DependenciesTest extends TestCase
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

    public function test_newsletter_active_when_class_exists(): void
    {
        // The autoloaded test env may or may not have the class; assert the method reflects class_exists.
        $expected = class_exists('\\DpemailWP\\Services\\EmailServiceFactory');
        self::assertSame($expected, Dependencies::newsletterActive());
    }

    public function test_admin_notice_printed_when_inactive(): void
    {
        if (Dependencies::newsletterActive()) {
            self::markTestSkipped('Newsletter plugin present in this env.');
        }
        $this->stubNoticeFunctions('');
        ob_start();
        Dependencies::maybeNotice();
        $output = (string) ob_get_clean();
        self::assertStringContainsString('DP Email Newsletter', $output);
        self::assertStringContainsString(Dependencies::DISMISS_ACTION, $output); // carries the Dismiss link
    }

    public function test_admin_notice_hidden_once_dismissed_by_the_user(): void
    {
        if (Dependencies::newsletterActive()) {
            self::markTestSkipped('Newsletter plugin present in this env.');
        }
        $this->stubNoticeFunctions('1');
        ob_start();
        Dependencies::maybeNotice();
        self::assertSame('', (string) ob_get_clean());
    }

    private function stubNoticeFunctions(string $dismissedMeta): void
    {
        Functions\when('esc_html__')->returnArg();
        Functions\when('esc_url')->returnArg();
        Functions\when('get_current_user_id')->justReturn(1);
        Functions\when('get_user_meta')->justReturn($dismissedMeta);
        Functions\when('add_query_arg')->alias(static fn (string $key, string $value): string => '?' . $key . '=' . $value);
        Functions\when('wp_nonce_url')->returnArg();
    }
}
