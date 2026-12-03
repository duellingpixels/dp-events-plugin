<?php
/** @var int $capacity */
/** @var array<int,\DpEvents\PostType\Session> $sessions */
/** @var array<int,array{key:string,label:string,type:string,required:bool,options:list<string>}> $questions */
/** @var \WP_Post $post */
defined('ABSPATH') || exit;

$eventId = (int) $post->ID;
$dp_is_parent = \DpEvents\PostType\EventMeta::isParent($eventId);
?>
<div class="dp-event-form">

    <section class="dp-event-section">
        <h3><?php esc_html_e('Description', 'dp-events'); ?></h3>
        <?php wp_editor($post->post_content, 'dp_description', [
            'textarea_name' => 'dp_description',
            'textarea_rows' => 6,
            'media_buttons' => false,
            'teeny'         => true,
        ]); ?>
        <div class="dp-field">
            <label for="dp_landing_url"><?php esc_html_e('Promotional / landing page URL', 'dp-events'); ?></label>
            <input type="url" id="dp_landing_url" name="dp_landing_url" class="widefat"
                placeholder="https://"
                value="<?php echo esc_attr(\DpEvents\PostType\EventMeta::landingUrl($eventId)); ?>" />
            <p class="description"><?php esc_html_e('If set, the Events List block links this event\'s card here instead of the event page.', 'dp-events'); ?></p>
        </div>
    </section>

    <section class="dp-event-section">
        <h3><?php esc_html_e('Multi-venue', 'dp-events'); ?></h3>
        <div class="dp-field dp-field--check">
            <label>
                <input type="checkbox" name="dp_is_parent" value="1" id="dp-is-parent" <?php checked($dp_is_parent); ?> />
                <?php esc_html_e('This is a multi-venue parent (a container for location events)', 'dp-events'); ?>
            </label>
        </div>
    </section>

    <section class="dp-event-section">
        <h3><?php esc_html_e('Spam protection', 'dp-events'); ?></h3>
        <div class="dp-field dp-field--check">
            <label>
                <input type="checkbox" name="dp_require_turnstile" value="1"
                    <?php checked(\DpEvents\PostType\EventMeta::requireTurnstile($eventId)); ?> />
                <?php esc_html_e('Require Cloudflare Turnstile on this event\'s registration form', 'dp-events'); ?>
            </label>
        </div>
        <?php if (!(new \DpEvents\Security\Turnstile())->isAvailable()) : ?>
            <p class="description"><?php esc_html_e('Cloudflare Turnstile keys are not configured — set the Site Key and Secret Key under DP Email Newsletter → Settings.', 'dp-events'); ?></p>
        <?php elseif ($dp_is_parent) : ?>
            <p class="description"><?php esc_html_e('Applies to every location under this multi-venue event (locations inherit this setting).', 'dp-events'); ?></p>
        <?php endif; ?>
    </section>

    <?php if ($dp_is_parent) :
        $dp_children = (new \DpEvents\PostType\MultiVenueRepository())->allChildren($eventId);
        $dp_cap_repo = new \DpEvents\Registration\CapacityRepository(); ?>
    <section class="dp-event-section dp-locations-hub"
             data-parent="<?php echo esc_attr((string) $eventId); ?>"
             data-nonce="<?php echo esc_attr(wp_create_nonce('dp_events_hub')); ?>">
        <h3><?php esc_html_e('Locations', 'dp-events'); ?></h3>
        <ul class="dp-locations-list">
            <?php foreach ($dp_children as $dp_child) :
                $dp_state = $dp_cap_repo->state($dp_child->ID);
                $dp_count = $dp_state['capacity'] === 0
                    ? $dp_state['confirmed_count'] . ' · ' . esc_html__('unlimited', 'dp-events')
                    : $dp_state['confirmed_count'] . '/' . $dp_state['capacity']; ?>
                <li>
                    <strong><?php echo esc_html(get_the_title($dp_child)); ?></strong>
                    — <?php echo esc_html(\DpEvents\PostType\EventMeta::locationType($dp_child->ID)); ?>
                    — <?php echo esc_html(get_post_status($dp_child)); ?>
                    — <?php echo esc_html($dp_count); ?>
                    <a href="<?php echo esc_url((string) get_edit_post_link($dp_child->ID)); ?>"><?php esc_html_e('Edit', 'dp-events'); ?></a>
                </li>
            <?php endforeach; ?>
        </ul>
        <div class="dp-location-add">
            <input type="text" class="dp-new-location-title" placeholder="<?php esc_attr_e('Location name', 'dp-events'); ?>" />
            <button type="button" class="button dp-add-location"><?php esc_html_e('Add location', 'dp-events'); ?></button>
        </div>
    </section>
    <?php endif; ?>

    <section class="dp-event-section">
        <h3><?php esc_html_e('Sessions', 'dp-events'); ?></h3>
        <?php
        $dp_parent_id = (int) \DpEvents\PostType\EventMeta::parentEvent($eventId);
        if ($dp_parent_id > 0) {
            $dp_own = (new \DpEvents\PostType\SessionRepository())->forEvent($eventId);
            if ($dp_own === []) {
                $dp_inherited = (new \DpEvents\PostType\SessionRepository())->forEvent($dp_parent_id);
                if ($dp_inherited !== []) {
                    echo '<p class="description">' . sprintf(
                        esc_html__('Inheriting %d session(s) from the parent event — add a session here to override.', 'dp-events'),
                        count($dp_inherited)
                    ) . '</p>';
                }
            }
        }
        ?>
        <div class="dp-col-labels dp-col-labels--session">
            <span><?php esc_html_e('Start', 'dp-events'); ?></span>
            <span><?php esc_html_e('End', 'dp-events'); ?></span>
            <span><?php esc_html_e('Location / room', 'dp-events'); ?></span>
        </div>
        <div id="dp-sessions" data-role="repeater">
            <?php
            $rows = $sessions ?: [null];
            foreach ($rows as $i => $session) :
                $start = $session ? str_replace(' ', 'T', substr(get_date_from_gmt($session->startsAtUtc), 0, 16)) : '';
                $end   = $session ? str_replace(' ', 'T', substr(get_date_from_gmt($session->endsAtUtc), 0, 16)) : '';
            ?>
                <div class="dp-session-row">
                    <input type="datetime-local" name="dp_sessions[<?php echo (int) $i; ?>][starts_at]" value="<?php echo esc_attr($start); ?>" />
                    <input type="datetime-local" name="dp_sessions[<?php echo (int) $i; ?>][ends_at]"   value="<?php echo esc_attr($end); ?>" />
                    <input type="text" name="dp_sessions[<?php echo (int) $i; ?>][location]"
                        placeholder="<?php esc_attr_e('e.g. Room 4A', 'dp-events'); ?>"
                        value="<?php echo $session ? esc_attr($session->location) : ''; ?>" />
                </div>
            <?php endforeach; ?>
        </div>
        <button type="button" class="button" data-action="add-session" style="margin-top:6px;"><?php esc_html_e('Add session', 'dp-events'); ?></button>
    </section>

    <?php if (!$dp_is_parent) : ?>
    <section class="dp-event-section">
        <h3><?php esc_html_e('Registration', 'dp-events'); ?></h3>
        <div class="dp-field dp-field--check">
            <label>
                <input type="checkbox" name="dp_registration_open" value="1"
                    <?php checked(\DpEvents\PostType\EventMeta::registrationOpen($eventId)); ?> />
                <?php esc_html_e('Registration open', 'dp-events'); ?>
            </label>
        </div>
        <?php
        $dp_close_utc = \DpEvents\PostType\EventMeta::closeDateUtc($eventId);
        $dp_close_local = $dp_close_utc !== null
            ? str_replace(' ', 'T', substr(get_date_from_gmt($dp_close_utc), 0, 16))
            : '';
        // An event that has never had a reminder saved starts from the default in Events → Settings.
        $dp_reminder_offset = metadata_exists('post', $eventId, \DpEvents\PostType\EventMeta::REMINDER_OFFSET)
            ? \DpEvents\PostType\EventMeta::reminderOffsetHours($eventId)
            : \DpEvents\Admin\SettingsPage::defaultReminderOffset();
        ?>
        <div class="dp-field">
            <label for="dp_close_date"><?php esc_html_e('Registration closes', 'dp-events'); ?></label>
            <input type="datetime-local" id="dp_close_date" name="dp_close_date"
                value="<?php echo esc_attr($dp_close_local); ?>" />
            <p class="description"><?php
                /* translators: %s: the site timezone, e.g. Australia/Sydney */
                printf(esc_html__('Optional. Site timezone (%s). Leave blank for no close date.', 'dp-events'), esc_html(wp_timezone_string()));
            ?></p>
        </div>
        <div class="dp-field-row">
            <div class="dp-field dp-field--narrow">
                <label for="dp_capacity"><?php esc_html_e('Capacity', 'dp-events'); ?></label>
                <input type="number" id="dp_capacity" min="0" name="dp_capacity"
                    value="<?php echo esc_attr((string) $capacity); ?>" />
                <p class="description"><?php esc_html_e('0 = unlimited', 'dp-events'); ?></p>
            </div>
            <div class="dp-field dp-field--narrow">
                <label for="dp_reminder_offset"><?php esc_html_e('Reminder (hours before)', 'dp-events'); ?></label>
                <input type="number" id="dp_reminder_offset" min="0" name="dp_reminder_offset"
                    value="<?php echo esc_attr((string) $dp_reminder_offset); ?>" />
                <p class="description"><?php esc_html_e('0 = off', 'dp-events'); ?></p>
            </div>
        </div>
    </section>

    <section class="dp-event-section dp-location-section">
        <h3><?php esc_html_e('Location', 'dp-events'); ?></h3>
        <div class="dp-field">
            <label for="dp_location_type"><?php esc_html_e('Type', 'dp-events'); ?></label>
            <select id="dp_location_type" name="dp_location_type">
                <option value="physical" <?php selected(\DpEvents\PostType\EventMeta::locationType($eventId), 'physical'); ?>><?php esc_html_e('Physical venue', 'dp-events'); ?></option>
                <option value="online"   <?php selected(\DpEvents\PostType\EventMeta::locationType($eventId), 'online'); ?>><?php esc_html_e('Online', 'dp-events'); ?></option>
            </select>
        </div>
        <div class="dp-field">
            <label for="dp_location_address"><?php esc_html_e('Venue / address', 'dp-events'); ?></label>
            <input type="text" id="dp_location_address" name="dp_location_address"
                value="<?php echo esc_attr(\DpEvents\PostType\EventMeta::locationAddress($eventId)); ?>" />
        </div>
        <div class="dp-field">
            <label for="dp_location_join_url"><?php esc_html_e('Join URL', 'dp-events'); ?></label>
            <input type="url" id="dp_location_join_url" name="dp_location_join_url"
                value="<?php echo esc_attr(\DpEvents\PostType\EventMeta::locationJoinUrl($eventId)); ?>" />
        </div>
        <div class="dp-field">
            <label for="dp_location_details"><?php esc_html_e('Additional details', 'dp-events'); ?></label>
            <textarea id="dp_location_details" name="dp_location_details" rows="3"><?php echo esc_textarea(\DpEvents\PostType\EventMeta::locationDetails($eventId)); ?></textarea>
        </div>
        <div class="dp-field">
            <label for="dp_location_tag"><?php esc_html_e('Newsletter tag', 'dp-events'); ?></label>
            <input type="text" id="dp_location_tag" name="dp_location_tag"
                value="<?php echo esc_attr(\DpEvents\PostType\EventMeta::locationTag($eventId)); ?>" />
            <p class="description"><?php esc_html_e('Given only to registrants who tick the newsletter box on the form. Anyone who does not tick is not added to DP Email Newsletter and is not tagged.', 'dp-events'); ?></p>
        </div>
        <div class="dp-field">
            <label for="dp_timezone"><?php esc_html_e('Timezone', 'dp-events'); ?></label>
            <select id="dp_timezone" name="dp_timezone">
                <option value=""><?php esc_html_e('Site default', 'dp-events'); ?> (<?php echo esc_html(wp_timezone_string()); ?>)</option>
                <?php $dp_tz = get_post_meta($eventId, \DpEvents\PostType\EventMeta::TIMEZONE, true);
                foreach (timezone_identifiers_list() as $dp_id) : ?>
                    <option value="<?php echo esc_attr($dp_id); ?>" <?php selected($dp_tz, $dp_id); ?>><?php echo esc_html($dp_id); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="dp-field dp-field--check">
            <label>
                <input type="checkbox" name="dp_allow_waitlist" value="1" <?php checked(\DpEvents\PostType\EventMeta::allowWaitlist($eventId)); ?> />
                <?php esc_html_e('Allow waitlist when full', 'dp-events'); ?>
            </label>
        </div>
        <input type="hidden" name="dp_location_order" value="<?php echo esc_attr((string) \DpEvents\PostType\EventMeta::locationOrder($eventId)); ?>" />
        <input type="hidden" name="dp_parent_event" value="<?php echo esc_attr((string) \DpEvents\PostType\EventMeta::parentEvent($eventId)); ?>" />
    </section>

    <section class="dp-event-section">
        <h3><?php esc_html_e('Custom questions', 'dp-events'); ?></h3>
        <div class="dp-col-labels dp-col-labels--question">
            <span><?php esc_html_e('Label', 'dp-events'); ?></span>
            <span><?php esc_html_e('Type', 'dp-events'); ?></span>
            <span><?php esc_html_e('Options (comma-separated)', 'dp-events'); ?></span>
            <span><?php esc_html_e('Required', 'dp-events'); ?></span>
        </div>
        <div id="dp-questions" data-role="repeater">
            <?php
            $qrows = $questions ?: [null];
            foreach ($qrows as $i => $question) :
                // "checkbox" is not offered for new questions: the registration form has no
                // checkbox field and shows it as a text field. It stays selectable only on a
                // question that already uses it, so saving does not silently change its type.
                $dp_question_types = ['text', 'textarea', 'select', 'radio'];
                if ($question && $question['type'] === 'checkbox') {
                    $dp_question_types[] = 'checkbox';
                } ?>
                <div class="dp-question-row">
                    <input type="text" name="dp_questions[<?php echo (int) $i; ?>][label]"
                        placeholder="<?php esc_attr_e('Question label', 'dp-events'); ?>"
                        value="<?php echo $question ? esc_attr($question['label']) : ''; ?>" />
                    <input type="hidden" name="dp_questions[<?php echo (int) $i; ?>][key]"
                        value="<?php echo $question ? esc_attr($question['key']) : ''; ?>" />
                    <select name="dp_questions[<?php echo (int) $i; ?>][type]">
                        <?php foreach ($dp_question_types as $type) : ?>
                            <option value="<?php echo esc_attr($type); ?>"
                                <?php echo $question && $question['type'] === $type ? 'selected' : ''; ?>>
                                <?php echo esc_html($type); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <input type="text" name="dp_questions[<?php echo (int) $i; ?>][options]"
                        placeholder="<?php esc_attr_e('e.g. Yes, No, Maybe', 'dp-events'); ?>"
                        value="<?php echo $question ? esc_attr(implode(', ', $question['options'])) : ''; ?>" />
                    <div class="dp-field--check">
                        <label>
                            <input type="checkbox" name="dp_questions[<?php echo (int) $i; ?>][required]" value="1"
                                <?php echo $question && $question['required'] ? 'checked' : ''; ?> />
                            <?php esc_html_e('Required', 'dp-events'); ?>
                        </label>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <button type="button" class="button" data-action="add-question" style="margin-top:8px;"><?php esc_html_e('Add question', 'dp-events'); ?></button>
    </section>
    <?php endif; ?>

    <?php if (!$dp_is_parent) : ?>
    <section class="dp-event-section">
        <h3><?php esc_html_e('Email content', 'dp-events'); ?></h3>
        <p class="description">
            <?php esc_html_e('Customise the message body for each email type. Leave blank to use the default text.', 'dp-events'); ?><br>
            <?php esc_html_e('Available tokens:', 'dp-events'); ?>
            <code>{first_name}</code> <code>{event_title}</code> <code>{cancel_link}</code>
        </p>

        <p class="dp-email-subhead"><?php esc_html_e('Confirmation email', 'dp-events'); ?></p>
        <?php wp_editor(
            \DpEvents\PostType\EventMeta::emailConfirmation($eventId),
            'dp_email_confirmation',
            ['textarea_name' => 'dp_email_confirmation', 'textarea_rows' => 5, 'media_buttons' => true, 'teeny' => true]
        ); ?>

        <p class="dp-email-subhead"><?php esc_html_e('Waitlist email', 'dp-events'); ?></p>
        <?php wp_editor(
            \DpEvents\PostType\EventMeta::emailWaitlist($eventId),
            'dp_email_waitlist',
            ['textarea_name' => 'dp_email_waitlist', 'textarea_rows' => 5, 'media_buttons' => true, 'teeny' => true]
        ); ?>

        <p class="dp-email-subhead"><?php esc_html_e('Reminder email', 'dp-events'); ?></p>
        <?php wp_editor(
            \DpEvents\PostType\EventMeta::emailReminder($eventId),
            'dp_email_reminder',
            ['textarea_name' => 'dp_email_reminder', 'textarea_rows' => 5, 'media_buttons' => true, 'teeny' => true]
        ); ?>
    </section>
    <?php endif; ?>

</div>
