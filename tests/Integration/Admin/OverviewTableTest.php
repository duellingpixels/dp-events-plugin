<?php

declare(strict_types=1);

namespace DpEvents\Tests\Integration\Admin;

use DpEvents\Admin\RegistrationsPage;
use DpEvents\Database\Schema;
use DpEvents\PostType\EventMeta;
use DpEvents\Registration\CapacityRepository;
use DpEvents\Registration\Registrar;
use DpEvents\Registration\RegistrationRepository;
use WP_UnitTestCase;

final class OverviewTableTest extends WP_UnitTestCase
{
    public function set_up(): void
    {
        parent::set_up();
        Schema::install();
        unset($_GET['event_id']);
    }

    public function tear_down(): void
    {
        unset($_GET['event_id']);
        parent::tear_down();
    }

    private function render(): string
    {
        ob_start();
        RegistrationsPage::render();

        return (string) ob_get_clean();
    }

    public function test_overview_renders_table_with_event_and_live_confirmed_count(): void
    {
        $event = self::factory()->post->create([
            'post_type' => 'dp_event', 'post_status' => 'publish', 'post_title' => 'Webinar X',
        ]);
        (new Registrar(new CapacityRepository(), new RegistrationRepository()))->register($event, [
            'first_name' => 'A', 'last_name' => 'B', 'email' => 'a@example.net', 'user_id' => 0, 'subscribe' => false, 'answers' => [],
        ]);

        $html = $this->render();

        self::assertStringContainsString('wp-list-table', $html);   // native table, not a bare list
        self::assertStringContainsString('dp-reg-overview', $html);
        self::assertStringContainsString('Webinar X', $html);
        self::assertStringContainsString('Next session', $html);    // column header
        self::assertStringContainsString('1 / ∞', $html);           // confirmed / unlimited capacity
    }

    public function test_overview_nests_multivenue_children_under_parent(): void
    {
        $parent = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish', 'post_title' => 'Summit']);
        update_post_meta($parent, EventMeta::IS_PARENT, '1');
        $mel = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish', 'post_title' => 'Melbourne']);
        update_post_meta($mel, EventMeta::PARENT_EVENT, (string) $parent);

        $html = $this->render();

        self::assertStringContainsString('Summit', $html);
        self::assertStringContainsString('(multi-venue)', $html);
        self::assertStringContainsString('Melbourne', $html);
        self::assertStringContainsString('dp-reg-child', $html);     // child row class present
    }

    public function test_overview_shows_empty_state_with_no_events(): void
    {
        $html = $this->render();

        self::assertStringContainsString('No events yet', $html);
        self::assertStringNotContainsString('wp-list-table', $html);
    }
}
