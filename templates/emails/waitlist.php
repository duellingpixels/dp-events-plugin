<?php
/** @var \DpEvents\Registration\Registration $registration */
/** @var string $event_title */
/** @var string $header */
/** @var string $custom_message */
defined('ABSPATH') || exit;
echo wp_kses_post($header); ?>
<?php if (!empty($custom_message)) : ?>
<div><?php echo wp_kses_post($custom_message); ?></div>
<?php endif; ?>
