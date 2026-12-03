<?php

declare(strict_types=1);

namespace DpEvents\Core;

defined('ABSPATH') || exit;

final class Plugin
{
    public function run(): void
    {
        add_action('init', [Capabilities::class, 'maybeUpgrade']);
        load_plugin_textdomain('dp-events', false, dirname((string) DP_EVENTS_BASENAME) . '/languages');
        \DpEvents\Support\Dependencies::boot();
        \DpEvents\PostType\EventPostType::boot();
        \DpEvents\Email\AsyncDispatcher::boot();
        \DpEvents\Email\ReminderScheduler::boot();
        (new \DpEvents\Rest\CapacityController())->boot();
        (new \DpEvents\Rest\RegisterController())->boot();
        (new \DpEvents\Rest\MultiVenueController())->boot();
        \DpEvents\Blocks\RegistrationBlock::boot();
        \DpEvents\Blocks\MultiVenueBlock::boot();
        \DpEvents\Blocks\EventsListBlock::boot();
        \DpEvents\Privacy\PersonalData::boot();
        if (is_admin()) {
            \DpEvents\Admin\EventMetaBoxes::boot();
            \DpEvents\Admin\RegistrationsPage::boot();
            \DpEvents\Admin\SettingsPage::boot();
            \DpEvents\Admin\LocationsHub::boot();
            \DpEvents\Admin\DeletionGuard::boot();
            \DpEvents\Admin\EventListColumn::boot();
        }
    }
}
