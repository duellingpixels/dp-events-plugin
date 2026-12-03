<?php

declare(strict_types=1);

namespace DpEvents\Email;

defined('ABSPATH') || exit;

final class Templates
{
    /** @param array<string,mixed> $vars */
    public static function render(string $name, array $vars): string
    {
        $theme = locate_template(['dp-events/emails/' . $name . '.php']);
        $path = $theme !== '' ? $theme : DP_EVENTS_PATH . 'templates/emails/' . $name . '.php';

        extract($vars, EXTR_SKIP);
        ob_start();
        include $path;

        return (string) ob_get_clean();
    }
}
