<?php
/** @var \DpEvents\Registration\Registration $registration */
/** @var string $event_title */
/** @var string $header */
/** @var array<int,array{google:string,outlook:string,start:string,start_local:string,location:string}> $calendar_links */
/** @var string $cancel_url */
/** @var string $timezone_label */
/** @var string $custom_message */
defined('ABSPATH') || exit;
echo wp_kses_post($header); ?>
<?php if (!empty($custom_message)) : ?>
<div><?php echo wp_kses_post($custom_message); ?></div>
<?php endif; ?>
<ul>
<?php foreach ($calendar_links as $link) : ?>
  <li>
    <?php echo esc_html($link['start_local']); ?>
    <?php if (!empty($timezone_label)) : ?>(<?php echo esc_html($timezone_label); ?>)<?php endif; ?>
    <?php if ($link['location'] !== '') : ?>— <?php echo esc_html($link['location']); ?><?php endif; ?>
  </li>
<?php endforeach; ?>
</ul>
<p><a href="<?php echo esc_url($cancel_url); ?>"><?php esc_html_e('Cancel my registration', 'dp-events'); ?></a></p>
