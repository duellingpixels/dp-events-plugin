<?php

declare(strict_types=1);

namespace DpEvents\Email;

defined('ABSPATH') || exit;

final class Mailer
{
    /**
     * Send an HTML email via wp_mail().
     *
     * We deliberately go through wp_mail() rather than calling the newsletter provider
     * directly: when dp-email-newsletter is active it intercepts wp_mail() (via pre_wp_mail),
     * stamps its own configured/verified sender, routes through the provider, and records the
     * send in DP Email Logs — so the newsletter plugin stays the single source of truth for the
     * sender and delivery. When it is inactive, this is a normal WordPress email.
     *
     * @param list<string> $attachments
     */
    public function send(string $to, string $subject, string $htmlBody, array $attachments = []): bool
    {
        $header = class_exists('\DpemailWP\Utils\EmailTemplate')
            ? \DpemailWP\Utils\EmailTemplate::transactional_header()
            : '';
        $footer = class_exists('\DpemailWP\Utils\EmailTemplate')
            ? \DpemailWP\Utils\EmailTemplate::transactional_footer()
            : '';

        $html = '<!DOCTYPE html><html><head>'
            . '<meta charset="UTF-8">'
            . '<meta name="viewport" content="width=device-width,initial-scale=1.0">'
            . '<title>' . htmlspecialchars($subject, ENT_QUOTES, 'UTF-8') . '</title>'
            . '</head>'
            . '<body style="font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,sans-serif;line-height:1.6;color:#333;margin:0;padding:0;background-color:#f4f4f4;">'
            . '<div style="max-width:600px;margin:40px auto;background-color:#ffffff;border-radius:8px;overflow:hidden;box-shadow:0 2px 4px rgba(0,0,0,0.1);">'
            . $header
            . '<div style="padding:40px 30px;">' . $htmlBody . '</div>'
            . $footer
            . '</div>'
            . '</body></html>';

        return (bool) wp_mail(
            $to,
            $subject,
            $html,
            ['Content-Type: text/html; charset=UTF-8'],
            $attachments
        );
    }
}
