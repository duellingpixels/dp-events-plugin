<?php
declare(strict_types=1);
namespace DpEvents\Tests\Integration\Admin;

use DpEvents\Admin\RegistrationsTable;
use DpEvents\PostType\EventMeta;
use DpEvents\Registration\RegistrationRepository;
use DpEvents\Registration\Status;
use WP_UnitTestCase;

final class AggregatedRegistrationsTest extends WP_UnitTestCase
{
    private function child(int $parent, string $title): int
    {
        $id = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish', 'post_title' => $title]);
        update_post_meta($id, EventMeta::PARENT_EVENT, (string) $parent);
        return $id;
    }

    private function parentWithTwo(): array
    {
        $parent = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish']);
        update_post_meta($parent, EventMeta::IS_PARENT, '1');
        $mel = $this->child($parent, 'Melbourne');
        $syd = $this->child($parent, 'Sydney');
        $repo = new RegistrationRepository();
        $repo->upsert($mel, ['status' => Status::Confirmed, 'first_name' => 'Mel', 'last_name' => 'A', 'email' => 'mel@example.net', 'user_id' => 0, 'subscribed_newsletter' => false]);
        $repo->upsert($syd, ['status' => Status::Confirmed, 'first_name' => 'Syd', 'last_name' => 'B', 'email' => 'syd@example.net', 'user_id' => 0, 'subscribed_newsletter' => false]);
        return [$parent, $mel, $syd];
    }

    public function test_parent_table_aggregates_children_with_location(): void
    {
        [$parent] = $this->parentWithTwo();
        $table = new RegistrationsTable($parent);
        $table->prepare_items();
        self::assertCount(2, $table->items);
        $locations = array_map(fn ($r) => $table->column_default($r, 'location'), $table->items);
        sort($locations);
        self::assertSame(['Melbourne', 'Sydney'], $locations);
    }

    public function test_location_filter_narrows_to_one_child(): void
    {
        [$parent, $mel] = $this->parentWithTwo();
        $_GET['dp_location'] = (string) $mel;
        $table = new RegistrationsTable($parent);
        $table->prepare_items();
        unset($_GET['dp_location']);
        self::assertCount(1, $table->items);
        self::assertSame('mel@example.net', $table->items[0]->email);
    }

    public function test_search_filters_by_email(): void
    {
        [$parent] = $this->parentWithTwo();
        $_GET['s'] = 'syd@';
        $table = new RegistrationsTable($parent);
        $table->prepare_items();
        unset($_GET['s']);
        self::assertCount(1, $table->items);
        self::assertSame('syd@example.net', $table->items[0]->email);
    }
}
