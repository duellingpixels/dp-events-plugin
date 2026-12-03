<?php
/**
 * @var array $attributes
 */
declare(strict_types=1);

defined('ABSPATH') || exit;

$dp_event_id = (int) ($attributes['eventId'] ?? 0);
if ($dp_event_id <= 0 || get_post_type($dp_event_id) !== \DpEvents\PostType\EventPostType::SLUG) {
    return;
}

$dp_state = (new \DpEvents\Registration\CapacityRepository())->state($dp_event_id);
$dp_close = \DpEvents\PostType\EventMeta::closeDateUtc($dp_event_id);
$dp_open = \DpEvents\PostType\EventMeta::registrationOpen($dp_event_id)
    && !($dp_close !== null && strtotime($dp_close . ' UTC') < time());
$dp_questions = \DpEvents\PostType\EventMeta::questions($dp_event_id);
$dp_full = $dp_state['capacity'] > 0 && $dp_state['confirmed_count'] >= $dp_state['capacity'];
$dp_user = wp_get_current_user();
// Under ServerSideRender the block renders via the block-renderer REST endpoint as the
// logged-in editor; suppress prefill there so the preview matches the anonymous public state.
$dp_is_preview = defined('REST_REQUEST') && REST_REQUEST;
/** Filter: force preview (no-prefill) context — true in the editor's ServerSideRender preview. */
$dp_is_preview = (bool) apply_filters('dp_events_is_preview', $dp_is_preview);
$dp_prefill = $dp_user->exists() && !$dp_is_preview;
$dp_rest_url = esc_url_raw(rest_url(\DpEvents\Rest\RegisterController::NAMESPACE . '/register'));
$dp_cap_url = esc_url_raw(rest_url(\DpEvents\Rest\CapacityController::NAMESPACE . '/events/' . $dp_event_id . '/capacity'));
// Nonce minted in the real page-render context (correct current user). view.js sends it
// on the capacity GET so a logged-in user's identity is preserved when the fresh nonce
// is minted there (a cookie-authed REST request without a nonce is reset to user 0).
$dp_nonce = wp_create_nonce('wp_rest');
$dp_show_title = (bool) ($attributes['showTitle'] ?? true);
$dp_show_sessions = (bool) ($attributes['showSessions'] ?? true);
$dp_show_description = (bool) ($attributes['showDescription'] ?? false);
$dp_show_image = (bool) ($attributes['showImage'] ?? false);
$dp_show_spots = (bool) ($attributes['showSpots'] ?? true);
$dp_button_variation = ($attributes['buttonStyle'] ?? 'primary') === 'secondary' ? 'is-style-outline' : 'is-style-fill';
$dp_confirmation_url = esc_url((string) ($attributes['confirmationUrl'] ?? ''));
$dp_sessions = $dp_show_sessions
    ? (new \DpEvents\PostType\SessionRepository())->forEvent($dp_event_id)
    : [];
?>
<div class="dp-events-registration"
     data-event-id="<?php echo esc_attr((string) $dp_event_id); ?>"
     data-rest="<?php echo esc_attr($dp_rest_url); ?>"
     data-capacity-rest="<?php echo esc_attr($dp_cap_url); ?>"
     data-nonce="<?php echo esc_attr($dp_nonce); ?>"
     data-show-spots="<?php echo esc_attr($dp_show_spots ? '1' : '0'); ?>"
     <?php if ($dp_confirmation_url !== '') : ?>data-confirmation-url="<?php echo esc_attr($dp_confirmation_url); ?>"<?php endif; ?>>
    <?php if ($dp_show_image) :
        $dp_thumb = get_the_post_thumbnail($dp_event_id, 'large', ['class' => 'dp-events-image']);
        if ($dp_thumb !== '') {
            echo $dp_thumb; // safe markup from core
        }
    endif; ?>
    <?php if ($dp_show_title) : ?>
        <h3 class="dp-events-title"><?php echo esc_html(get_the_title($dp_event_id)); ?></h3>
    <?php endif; ?>
    <?php
    if ($dp_show_description) :
        $dp_desc = (string) get_post_field('post_content', $dp_event_id);
        // Description is authored via TinyMCE (block editor is disabled for this CPT). Strip any
        // stray block-grammar comments so they never reach output or get block-rendered.
        $dp_desc = (string) preg_replace('#<!--\s*/?wp:.*?-->#s', '', $dp_desc);
        if (trim($dp_desc) !== '') : ?>
            <div class="dp-events-description"><?php echo wpautop(wp_kses_post($dp_desc)); ?></div>
        <?php endif;
    endif; ?>
    <?php if ($dp_show_sessions && $dp_sessions !== []) : ?>
        <ul class="dp-events-sessions">
            <?php foreach ($dp_sessions as $dp_session) :
                $dp_start = strtotime($dp_session->startsAtUtc . ' UTC');
                $dp_end = strtotime($dp_session->endsAtUtc . ' UTC');
                if ($dp_start === false) {
                    continue;
                }
                $dp_when = wp_date(get_option('date_format'), $dp_start)
                    . ', ' . wp_date(get_option('time_format'), $dp_start);
                if ($dp_end !== false) {
                    $dp_when .= ' – ' . wp_date(get_option('time_format'), $dp_end);
                }
                ?>
                <li class="dp-events-session">
                    <?php echo esc_html($dp_when); ?>
                    <?php if ($dp_session->location !== '') : ?>
                        <span class="dp-events-session-location"> · <?php echo esc_html($dp_session->location); ?></span>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <p class="dp-events-status" data-role="status">
        <?php
        if (!$dp_open) {
            esc_html_e('Registration is closed.', 'dp-events');
        } elseif ($dp_full) {
            esc_html_e('This event is full — join the waitlist below.', 'dp-events');
        } elseif ($dp_show_spots && $dp_state['capacity'] > 0) {
            printf(esc_html__('%d spots left.', 'dp-events'), (int) $dp_state['spots_left']);
        }
        ?>
    </p>
    <form class="dp-events-form" data-role="form" <?php echo $dp_open ? '' : 'hidden'; ?>>
        <input type="text" name="hp" value="" autocomplete="off" tabindex="-1" aria-hidden="true"
               style="position:absolute;left:-9999px;" />
        <div class="dp-events-name-row">
        <p>
            <label><?php esc_html_e('First name', 'dp-events'); ?>
                <input type="text" name="first_name" required
                       value="<?php echo esc_attr($dp_prefill ? $dp_user->first_name : ''); ?>" />
            </label>
        </p>
        <p>
            <label><?php esc_html_e('Last name', 'dp-events'); ?>
                <input type="text" name="last_name"
                       value="<?php echo esc_attr($dp_prefill ? $dp_user->last_name : ''); ?>" />
            </label>
        </p>
        </div>
        <p>
            <label><?php esc_html_e('Email', 'dp-events'); ?>
                <input type="email" name="email" required
                       value="<?php echo esc_attr($dp_prefill ? $dp_user->user_email : ''); ?>" />
            </label>
        </p>
        <?php foreach ($dp_questions as $dp_q) : ?>
            <?php if ($dp_q['type'] === 'radio' && $dp_q['options'] !== []) : ?>
            <?php // Inline styles: the compiled block stylesheet has no rules for a radio group. ?>
            <fieldset class="dp-events-choice" style="border:0;padding:0;margin:0 0 1rem;">
                <legend style="padding:0;margin-bottom:0.35rem;font-weight:600;font-size:0.95em;"><?php echo esc_html($dp_q['label']); ?></legend>
                <?php foreach ($dp_q['options'] as $dp_opt) : ?>
                    <label style="display:block;font-weight:400;">
                        <input type="radio" name="answers[<?php echo esc_attr($dp_q['key']); ?>]" value="<?php echo esc_attr($dp_opt); ?>" style="margin-right:0.5rem;" <?php echo $dp_q['required'] ? 'required' : ''; ?> />
                        <?php echo esc_html($dp_opt); ?>
                    </label>
                <?php endforeach; ?>
            </fieldset>
            <?php continue; endif; ?>
            <p>
                <label><?php echo esc_html($dp_q['label']); ?>
                <?php if ($dp_q['type'] === 'select') : ?>
                    <select name="answers[<?php echo esc_attr($dp_q['key']); ?>]" <?php echo $dp_q['required'] ? 'required' : ''; ?>>
                        <option value=""></option>
                        <?php foreach ($dp_q['options'] as $dp_opt) : ?>
                            <option value="<?php echo esc_attr($dp_opt); ?>"><?php echo esc_html($dp_opt); ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php elseif ($dp_q['type'] === 'textarea') : ?>
                    <textarea name="answers[<?php echo esc_attr($dp_q['key']); ?>]" <?php echo $dp_q['required'] ? 'required' : ''; ?>></textarea>
                <?php else : ?>
                    <input type="text" name="answers[<?php echo esc_attr($dp_q['key']); ?>]" <?php echo $dp_q['required'] ? 'required' : ''; ?> />
                <?php endif; ?>
                </label>
            </p>
        <?php endforeach; ?>
        <p>
            <label>
                <input type="checkbox" name="subscribe" value="1" />
                <?php esc_html_e('Subscribe to our newsletter', 'dp-events'); ?>
            </label>
        </p>
        <?php
        $dp_turnstile = apply_filters('dp_events_turnstile_adapter', new \DpEvents\Security\Turnstile());
        if (\DpEvents\PostType\EventMeta::effectiveRequireTurnstile($dp_event_id) && $dp_turnstile->isAvailable()) : ?>
            <div class="dp-events-turnstile"><?php echo $dp_turnstile->renderWidget(); // trusted markup from the newsletter verifier ?></div>
        <?php endif; ?>
        <div class="wp-block-button <?php echo esc_attr($dp_button_variation); ?>">
            <button type="submit" class="wp-block-button__link wp-element-button"><?php esc_html_e('Register', 'dp-events'); ?></button>
        </div>
    </form>
    <p class="dp-events-result" data-role="result" hidden></p>
</div>
