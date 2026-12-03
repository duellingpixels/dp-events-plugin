<?php
/** @var \DpEvents\Registration\Registration $registration */
/** @var string $event_title */
/** @var string $header */
/** @var array<int,array{google:string,outlook:string,start:string,start_local:string,location:string}> $calendar_links */
/** @var string $cancel_url */
/** @var string $timezone_label */
/** @var string $venue_address */
/** @var string $join_url */
/** @var string $location_details */
/** @var string $custom_message */
defined('ABSPATH') || exit;
echo wp_kses_post($header); ?>
<?php if (!empty($custom_message)) : ?>
<div><?php echo wp_kses_post($custom_message); ?></div>
<?php endif; ?>
<h3><?php esc_html_e('Sessions', 'dp-events'); ?></h3>
<ul>
<?php foreach ($calendar_links as $link) : ?>
  <li>
    <?php echo esc_html($link['start_local']); ?>
    <?php if (!empty($timezone_label)) : ?>(<?php echo esc_html($timezone_label); ?>)<?php endif; ?>
    <?php if ($link['location'] !== '') : ?>— <?php echo esc_html($link['location']); ?><?php endif; ?>
    &middot; <a href="<?php echo esc_url($link['google']); ?>">Google</a>
    &middot; <a href="<?php echo esc_url($link['outlook']); ?>">Outlook</a>
  </li>
<?php endforeach; ?>
</ul>

<?php if (!empty($venue_address) || !empty($join_url) || !empty($location_details)) : ?>
<h3><?php esc_html_e('Your location', 'dp-events'); ?></h3>
<?php if (!empty($venue_address)) : ?>
  <p><strong><?php esc_html_e('Venue:', 'dp-events'); ?></strong> <?php echo esc_html($venue_address); ?></p>
<?php endif; ?>
<?php if (!empty($join_url)) : ?>
  <p><strong><?php esc_html_e('Join online:', 'dp-events'); ?></strong>
    <a href="<?php echo esc_url($join_url); ?>"><?php echo esc_html($join_url); ?></a></p>
<?php endif; ?>
<?php if (!empty($location_details)) : ?>
  <div><?php echo wp_kses_post($location_details); ?></div>
<?php endif; ?>
<?php endif; ?>
<p><?php esc_html_e('A calendar file (.ics) is attached.', 'dp-events'); ?></p>
<p><a href="<?php echo esc_url($cancel_url); ?>"><?php esc_html_e('Cancel my registration', 'dp-events'); ?></a></p>
