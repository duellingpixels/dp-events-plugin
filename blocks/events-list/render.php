<?php
/** @var array $attributes */

use DpEvents\Blocks\EventsListRepository;

defined('ABSPATH') || exit;

$dp_scope = in_array($attributes['scope'] ?? 'upcoming', ['upcoming', 'past', 'all'], true)
    ? (string) $attributes['scope']
    : 'upcoming';
$dp_count = max(1, min(100, (int) ($attributes['count'] ?? 3)));
$dp_columns = max(1, min(4, (int) ($attributes['columns'] ?? 3)));
$dp_show_image = (bool) ($attributes['showFeaturedImage'] ?? true);
$dp_show_location = (bool) ($attributes['showLocation'] ?? true);

$dp_items = (new EventsListRepository())->items($dp_scope, (array) $attributes, time(), $dp_count);

if ($dp_items === []) {
    echo '<p class="dp-events-list__empty">' . esc_html__('No events found.', 'dp-events') . '</p>';
    return;
}
?>
<div class="dp-events-list dp-events-list--cols-<?php echo esc_attr((string) $dp_columns); ?>">
    <?php foreach ($dp_items as $dp_item) : ?>
        <?php
        // External card links (landing/registration pages on other sites) open in a
        // new tab; links to the event's own page keep normal navigation.
        $dp_is_external = wp_parse_url($dp_item['url'], PHP_URL_HOST) !== wp_parse_url(home_url(), PHP_URL_HOST);
        $dp_target_attr = $dp_is_external ? ' target="_blank" rel="noopener noreferrer"' : '';
        ?>
        <article class="dp-events-card">
            <?php if ($dp_show_image && $dp_item['image_html'] !== '') : ?>
                <a href="<?php echo esc_url($dp_item['url']); ?>"<?php echo $dp_target_attr; // safe: static attribute string ?> class="dp-events-card__image">
                    <?php echo $dp_item['image_html']; // safe: get_the_post_thumbnail() output ?>
                </a>
            <?php endif; ?>

            <div class="dp-events-card__content">
                <?php if ($dp_item['status'] !== '') : ?>
                    <span class="dp-events-card__status dp-events-card__status--<?php echo esc_attr(sanitize_html_class(strtolower($dp_item['status']))); ?>">
                        <?php echo esc_html($dp_item['status']); ?>
                    </span>
                <?php endif; ?>

                <h3 class="dp-events-card__title">
                    <a href="<?php echo esc_url($dp_item['url']); ?>"<?php echo $dp_target_attr; // safe: static attribute string ?>><?php echo esc_html($dp_item['title']); ?></a>
                </h3>

                <ul class="dp-events-card__meta">
                    <li class="dp-events-card__date"><?php echo esc_html($dp_item['date_label']); ?></li>
                    <?php if ($dp_show_location && $dp_item['location_label'] !== '') : ?>
                        <li class="dp-events-card__location"><?php echo esc_html($dp_item['location_label']); ?></li>
                    <?php endif; ?>
                </ul>

                <a href="<?php echo esc_url($dp_item['url']); ?>"<?php echo $dp_target_attr; // safe: static attribute string ?> class="dp-events-card__link">
                    <?php esc_html_e('View event', 'dp-events'); ?> <span aria-hidden="true">&rarr;</span>
                </a>
            </div>
        </article>
    <?php endforeach; ?>
</div>
