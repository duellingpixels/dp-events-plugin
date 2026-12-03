<?php

declare(strict_types=1);

namespace DpEvents\Tests\Integration\Admin;

use DpEvents\Admin\CsvExporter;
use DpEvents\Database\Schema;
use DpEvents\Registration\RegistrationRepository;
use DpEvents\Registration\Status;
use WP_UnitTestCase;

final class CsvExporterTest extends WP_UnitTestCase
{
    public function test_csv_includes_core_columns_custom_answers_and_status(): void
    {
        Schema::install();
        $eventId = self::factory()->post->create(['post_type' => 'dp_event']);
        update_post_meta($eventId, \DpEvents\PostType\EventMeta::QUESTIONS, wp_json_encode([['key' => 'diet', 'label' => 'Diet', 'type' => 'text', 'required' => false, 'options' => []]]));
        $repo = new RegistrationRepository();
        $id = $repo->upsert($eventId, ['status' => Status::Confirmed, 'first_name' => 'Ada', 'last_name' => 'L', 'email' => 'ada@example.com', 'user_id' => 0]);
        $repo->saveAnswers($id, ['diet' => 'Vegan']);

        $csv = (new CsvExporter())->forEvent($eventId);

        self::assertStringContainsString('first_name,last_name,email,status', $csv);
        self::assertStringContainsString('Ada,L,ada@example.com,confirmed', $csv);
        self::assertStringContainsString('diet', $csv);
        self::assertStringContainsString('Vegan', $csv);
    }

    public function test_cells_that_look_like_formulas_get_a_leading_quote(): void
    {
        Schema::install();
        $eventId = self::factory()->post->create(['post_type' => 'dp_event']);
        update_post_meta($eventId, \DpEvents\PostType\EventMeta::QUESTIONS, wp_json_encode([['key' => 'note', 'label' => 'Note', 'type' => 'text', 'required' => false, 'options' => []]]));
        $repo = new RegistrationRepository();
        $id = $repo->upsert($eventId, ['status' => Status::Confirmed, 'first_name' => '=SUM(A1)', 'last_name' => '+1', 'email' => 'f@example.com', 'user_id' => 0]);
        $repo->saveAnswers($id, ['note' => '@cmd']);

        $rows = array_map('str_getcsv', array_filter(explode("\n", (new CsvExporter())->forEvent($eventId))));

        self::assertSame("'=SUM(A1)", $rows[1][0]);
        self::assertSame("'+1", $rows[1][1]);
        self::assertSame('f@example.com', $rows[1][2]); // "@" is only a risk at the start of a cell
        self::assertSame("'@cmd", $rows[1][5]);
    }

    public function test_parent_export_includes_each_locations_question_answers(): void
    {
        Schema::install();
        $parent = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish']);
        update_post_meta($parent, \DpEvents\PostType\EventMeta::IS_PARENT, '1');
        $repo = new RegistrationRepository();
        $questions = [
            'diet' => 'Vegan',
            'size' => 'XL',
        ];
        $order = 0;
        foreach ($questions as $key => $answer) {
            $child = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish']);
            update_post_meta($child, \DpEvents\PostType\EventMeta::PARENT_EVENT, (string) $parent);
            update_post_meta($child, \DpEvents\PostType\EventMeta::LOCATION_ORDER, (string) ++$order);
            update_post_meta($child, \DpEvents\PostType\EventMeta::QUESTIONS, wp_json_encode([['key' => $key, 'label' => ucfirst($key), 'type' => 'text', 'required' => false, 'options' => []]]));
            $id = $repo->upsert($child, ['status' => Status::Confirmed, 'first_name' => 'Ada', 'last_name' => 'L', 'email' => $key . '@example.com', 'user_id' => 0]);
            $repo->saveAnswers($id, [$key => $answer]);
        }

        $csv = (new CsvExporter())->forEvent($parent);

        self::assertStringContainsString('status,newsletter,diet,size', $csv);
        self::assertStringContainsString('Vegan', $csv);
        self::assertStringContainsString('XL', $csv);
    }
}
