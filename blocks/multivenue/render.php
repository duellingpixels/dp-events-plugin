<?php
/** @var array $attributes */

use DpEvents\PostType\EventMeta;
use DpEvents\PostType\EventPostType;
use DpEvents\PostType\MultiVenueRepository;
use DpEvents\PostType\SessionRepository;
use DpEvents\Rest\RegisterController;
use DpEvents\Rest\MultiVenueController;

defined('ABSPATH') || exit;

$dp_parent_id = (int) ($attributes['parentId'] ?? 0);
if ($dp_parent_id === 0 || get_post_type($dp_parent_id) !== EventPostType::SLUG || !EventMeta::isParent($dp_parent_id)) {
    echo '<p>' . esc_html__('No multi-venue event selected.', 'dp-events') . '</p>';
    return;
}

$dp_children = (new MultiVenueRepository())->publishedChildren($dp_parent_id);
$dp_parent = get_post($dp_parent_id);
$dp_show_title = ($attributes['showTitle'] ?? true);
$dp_show_desc = ($attributes['showDescription'] ?? false);
$dp_show_image = ($attributes['showImage'] ?? false);
$dp_show_spots = ($attributes['showSpots'] ?? false);
$dp_show_location_detail = ($attributes['showLocationDetail'] ?? true);
$dp_button_variation = ($attributes['buttonStyle'] ?? 'primary') === 'secondary' ? 'is-style-outline' : 'is-style-fill';
$dp_confirmation_url = esc_url((string) ($attributes['confirmationUrl'] ?? ''));

$dp_user = wp_get_current_user();
$dp_is_preview = (bool) apply_filters('dp_events_is_preview', defined('REST_REQUEST') && REST_REQUEST);
$dp_prefill = $dp_user->exists() && !$dp_is_preview;

$dp_rest_url = esc_url_raw(rest_url(RegisterController::NAMESPACE . '/register'));
$dp_cap_url = esc_url_raw(rest_url(MultiVenueController::NAMESPACE . '/multivenue/' . $dp_parent_id . '/capacity'));
$dp_nonce = wp_create_nonce('wp_rest');
$dp_sessions_repo = new SessionRepository();
$dp_turnstile = apply_filters('dp_events_turnstile_adapter', new \DpEvents\Security\Turnstile());
?>
<div class="dp-events-registration dp-mv-registration"
     data-parent-id="<?php echo esc_attr((string) $dp_parent_id); ?>"
     data-rest="<?php echo esc_attr($dp_rest_url); ?>"
     data-capacity-rest="<?php echo esc_attr($dp_cap_url); ?>"
     data-nonce="<?php echo esc_attr($dp_nonce); ?>"
     data-show-spots="<?php echo esc_attr($dp_show_spots ? '1' : '0'); ?>"
     <?php if ($dp_confirmation_url !== '') : ?>data-confirmation-url="<?php echo esc_attr($dp_confirmation_url); ?>"<?php endif; ?>>

    <?php if ($dp_show_image && has_post_thumbnail($dp_parent_id)) : ?>
        <div class="dp-events-image"><?php echo get_the_post_thumbnail($dp_parent_id, 'large'); ?></div>
    <?php endif; ?>
    <?php if ($dp_show_title) : ?>
        <h3 class="dp-events-title"><?php echo esc_html(get_the_title($dp_parent_id)); ?></h3>
    <?php endif; ?>
    <?php if ($dp_show_desc && $dp_parent) : ?>
        <div class="dp-events-description"><?php
            echo wpautop(wp_kses_post(preg_replace('#<!--\s*/?wp:.*?-->#s', '', (string) $dp_parent->post_content)));
        ?></div>
    <?php endif; ?>

    <?php if ($dp_children === []) : ?>
        <p class="dp-events-status"><?php esc_html_e('No locations are available yet.', 'dp-events'); ?></p>
    <?php else : ?>
        <fieldset class="dp-mv-locations">
            <legend><?php esc_html_e('Choose your location', 'dp-events'); ?></legend>
            <?php foreach ($dp_children as $dp_child) :
                $dp_cid = $dp_child->ID;
                $dp_type = EventMeta::locationType($dp_cid); ?>
                <label class="dp-mv-card" data-location-id="<?php echo esc_attr((string) $dp_cid); ?>" data-location-slug="<?php echo esc_attr($dp_child->post_name); ?>">
                    <input type="radio" name="dp_location" value="<?php echo esc_attr((string) $dp_cid); ?>" />
                    <span class="dp-mv-card-name"><?php echo esc_html(get_the_title($dp_child)); ?></span>
                    <?php if ($dp_show_location_detail) :
                        if ($dp_type === 'online') {
                            $dp_detail = __('Virtual', 'dp-events');
                        } else {
                            // Distinct, in-order session location values (dp_sessions[*][location]).
                            $dp_card_locs = [];
                            foreach ($dp_sessions_repo->effectiveForEvent($dp_cid) as $dp_card_s) {
                                if ($dp_card_s->location !== '' && !in_array($dp_card_s->location, $dp_card_locs, true)) {
                                    $dp_card_locs[] = $dp_card_s->location;
                                }
                            }
                            $dp_detail = implode(', ', $dp_card_locs);
                        }
                        if ($dp_detail !== '') : ?>
                        <span class="dp-mv-card-detail"><?php echo esc_html($dp_detail); ?></span>
                    <?php endif; endif; ?>
                    <span class="dp-mv-card-status" data-role="card-status" data-location-id="<?php echo esc_attr((string) $dp_cid); ?>"></span>
                </label>
            <?php endforeach; ?>
        </fieldset>

        <?php foreach ($dp_children as $dp_child) :
            $dp_cid = $dp_child->ID;
            $dp_tz = EventMeta::timezone($dp_cid);
            $dp_sessions = $dp_sessions_repo->effectiveForEvent($dp_cid);
            $dp_questions = EventMeta::questions($dp_cid); ?>
            <div class="dp-mv-panel" data-location-panel="<?php echo esc_attr((string) $dp_cid); ?>" hidden>
                <?php if ($dp_sessions !== []) : ?>
                <ul class="dp-events-sessions">
                    <?php foreach ($dp_sessions as $dp_s) :
                        $dp_local = (new DateTimeImmutable($dp_s->startsAtUtc, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone($dp_tz)); ?>
                        <li class="dp-events-session">
                            <?php echo esc_html(wp_date(get_option('date_format') . ' ' . get_option('time_format'), $dp_local->getTimestamp(), new DateTimeZone($dp_tz))); ?>
                            (<?php echo esc_html($dp_tz); ?>)
                            <?php if ($dp_s->location !== '') : ?><span class="dp-events-session-location">— <?php echo esc_html($dp_s->location); ?></span><?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>

                <form class="dp-events-form dp-mv-form" data-role="form" data-location-id="<?php echo esc_attr((string) $dp_cid); ?>" hidden>
                    <p class="dp-events-status" data-role="status" data-location-id="<?php echo esc_attr((string) $dp_cid); ?>"></p>
                    <div class="dp-events-name-row">
                        <p><label><?php esc_html_e('First name', 'dp-events'); ?>
                            <input type="text" name="first_name" required value="<?php echo $dp_prefill ? esc_attr($dp_user->first_name) : ''; ?>" /></label></p>
                        <p><label><?php esc_html_e('Last name', 'dp-events'); ?>
                            <input type="text" name="last_name" value="<?php echo $dp_prefill ? esc_attr($dp_user->last_name) : ''; ?>" /></label></p>
                    </div>
                    <p><label><?php esc_html_e('Email', 'dp-events'); ?>
                        <input type="email" name="email" required value="<?php echo $dp_prefill ? esc_attr($dp_user->user_email) : ''; ?>" /></label></p>

                    <?php foreach ($dp_questions as $dp_q) : ?>
                        <?php $dp_name = 'answers[' . esc_attr($dp_q['key']) . ']';
                        if ($dp_q['type'] === 'radio' && $dp_q['options'] !== []) : ?>
                        <?php // Inline styles: the compiled block stylesheet has no rules for a radio group. ?>
                        <fieldset class="dp-events-choice" style="border:0;padding:0;margin:0 0 1rem;">
                            <legend style="padding:0;margin-bottom:0.35rem;font-weight:600;font-size:0.95em;"><?php echo esc_html($dp_q['label']); ?></legend>
                            <?php foreach ($dp_q['options'] as $dp_opt) : ?>
                                <label style="display:block;font-weight:400;">
                                    <input type="radio" name="<?php echo $dp_name; ?>" value="<?php echo esc_attr($dp_opt); ?>" style="margin-right:0.5rem;" <?php echo $dp_q['required'] ? 'required' : ''; ?> />
                                    <?php echo esc_html($dp_opt); ?>
                                </label>
                            <?php endforeach; ?>
                        </fieldset>
                        <?php continue; endif; ?>
                        <p><label><?php echo esc_html($dp_q['label']); ?>
                        <?php if ($dp_q['type'] === 'textarea') : ?>
                            <textarea name="<?php echo $dp_name; ?>" <?php echo $dp_q['required'] ? 'required' : ''; ?>></textarea>
                        <?php elseif (in_array($dp_q['type'], ['select', 'radio'], true)) : ?>
                            <select name="<?php echo $dp_name; ?>" <?php echo $dp_q['required'] ? 'required' : ''; ?>>
                                <option value=""></option>
                                <?php foreach ($dp_q['options'] as $dp_opt) : ?>
                                    <option value="<?php echo esc_attr($dp_opt); ?>"><?php echo esc_html($dp_opt); ?></option>
                                <?php endforeach; ?>
                            </select>
                        <?php else : ?>
                            <input type="text" name="<?php echo $dp_name; ?>" <?php echo $dp_q['required'] ? 'required' : ''; ?> />
                        <?php endif; ?>
                        </label></p>
                    <?php endforeach; ?>

                    <p style="position:absolute;left:-9999px;" aria-hidden="true">
                        <label>Leave blank <input type="text" name="hp" value="" autocomplete="off" tabindex="-1" /></label>
                    </p>
                    <p><label><input type="checkbox" name="subscribe" value="1" />
                        <?php esc_html_e('Subscribe to our newsletter', 'dp-events'); ?></label></p>
                    <?php if (EventMeta::effectiveRequireTurnstile($dp_cid) && $dp_turnstile->isAvailable()) : ?>
                        <div class="dp-events-turnstile"><?php echo $dp_turnstile->renderWidget(); // trusted markup from the newsletter verifier ?></div>
                    <?php endif; ?>
                    <div class="wp-block-button <?php echo esc_attr($dp_button_variation); ?>">
                        <button type="submit" class="wp-block-button__link wp-element-button"><?php esc_html_e('Register', 'dp-events'); ?></button>
                    </div>
                </form>
                <p class="dp-events-result" data-role="result" data-location-id="<?php echo esc_attr((string) $dp_cid); ?>" hidden></p>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
