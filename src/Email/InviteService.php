<?php

declare(strict_types=1);

namespace DpEvents\Email;

use DpEvents\Calendar\IcsBuilder;
use DpEvents\Calendar\Links;
use DpEvents\PostType\EventMeta;
use DpEvents\PostType\SessionRepository;
use DpEvents\Registration\Registration;

defined('ABSPATH') || exit;

final class InviteService
{
    public function __construct(
        private readonly Mailer $mailer,
        private readonly SessionRepository $sessions,
    ) {
    }

    public function sendConfirmation(Registration $registration): bool
    {
        return $this->sendCalendarEmail($registration, 'confirmation', __('You are registered: ', 'dp-events'));
    }

    public function sendPromotion(Registration $registration): bool
    {
        return $this->sendCalendarEmail($registration, 'confirmation', __('A spot opened up: ', 'dp-events'));
    }

    public function sendWaitlist(Registration $registration): bool
    {
        $event = get_post($registration->eventId);
        $title = $event ? $event->post_title : '';
        $cancelUrl = $this->cancelUrl($registration);
        $body = Templates::render('waitlist', [
            'registration' => $registration,
            'event_title' => $title,
            'header' => '<h2>' . esc_html($title) . '</h2>',
            'cancel_url' => $cancelUrl,
            'custom_message' => $this->resolveCustomMessage(
                EventMeta::emailWaitlist($registration->eventId),
                $registration->firstName,
                $title,
                $cancelUrl
            ),
        ]);

        return $this->mailer->send(
            $registration->email,
            __('You are on the waitlist: ', 'dp-events') . $title,
            $body
        );
    }

    public function sendReminder(Registration $registration): bool
    {
        return $this->sendCalendarEmail($registration, 'reminder', __('Reminder: ', 'dp-events'));
    }

    private function sendCalendarEmail(Registration $registration, string $template, string $subjectPrefix): bool
    {
        $event = get_post($registration->eventId);
        if (!$event) {
            return false;
        }
        $sessions = $this->sessions->effectiveForEvent($registration->eventId);
        $title = $event->post_title;
        $description = wp_strip_all_tags($event->post_content);

        $timezone = EventMeta::timezone($registration->eventId);
        $tz = new \DateTimeZone($timezone);

        $attachments = [];
        $icsPath = null;
        if ($sessions !== []) {
            $ics = (new IcsBuilder())->build(
                $registration->eventId,
                $title,
                $description,
                $sessions,
                $registration->token,
                EventMeta::locationAddress($registration->eventId),
                EventMeta::locationJoinUrl($registration->eventId)
            );
            $icsPath = trailingslashit(get_temp_dir())
                . 'dp-event-' . $registration->eventId . '-' . wp_generate_password(12, false) . '.ics';
            file_put_contents($icsPath, $ics);
            $attachments[] = $icsPath;
        }

        $links = array_map(function ($s) use ($title, $description, $tz): array {
            $startLocal = (new \DateTimeImmutable($s->startsAtUtc, new \DateTimeZone('UTC')))->setTimezone($tz);
            return [
                'google' => Links::google($title, $description, $s),
                'outlook' => Links::outlook($title, $description, $s),
                'start' => $s->startsAtUtc,
                'start_local' => wp_date(
                    get_option('date_format') . ' ' . get_option('time_format'),
                    $startLocal->getTimestamp(),
                    $tz
                ),
                'location' => $s->location,
            ];
        }, $sessions);

        $cancelUrl = $this->cancelUrl($registration);
        $rawCustom = $template === 'reminder'
            ? EventMeta::emailReminder($registration->eventId)
            : EventMeta::emailConfirmation($registration->eventId);

        $header = '<h2>' . esc_html($title) . '</h2>';

        $body = Templates::render($template, [
            'registration' => $registration,
            'event_title' => $title,
            'header' => $header,
            'event_description' => $description,
            'sessions' => $sessions,
            'calendar_links' => $links,
            'cancel_url' => $cancelUrl,
            'timezone_label' => $timezone,
            'venue_address' => EventMeta::locationAddress($registration->eventId),
            'join_url' => EventMeta::locationJoinUrl($registration->eventId),
            'location_details' => EventMeta::locationDetails($registration->eventId),
            'custom_message' => $this->resolveCustomMessage($rawCustom, $registration->firstName, $title, $cancelUrl),
        ]);

        $sent = $this->mailer->send($registration->email, $subjectPrefix . $title, $body, $attachments);

        if ($icsPath !== null && file_exists($icsPath)) {
            @unlink($icsPath); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- best-effort temp cleanup
        }

        return $sent;
    }

    private function cancelUrl(Registration $registration): string
    {
        return add_query_arg(
            ['dp_events_cancel' => '1', 'token' => $registration->token],
            home_url('/')
        );
    }

    private function resolveCustomMessage(string $raw, string $firstName, string $eventTitle, string $cancelUrl): string
    {
        if ($raw === '') {
            return '';
        }
        $resolved = EventMeta::applyTokens($raw, [
            'first_name' => esc_html($firstName),
            'event_title' => esc_html($eventTitle),
            'cancel_link' => '<a href="' . esc_url($cancelUrl) . '">' . esc_html__('Cancel my registration', 'dp-events') . '</a>',
        ]);
        // Caption shortcodes: keep only the <img>, drop caption text and wrapper.
        $resolved = (string) preg_replace_callback(
            '/\[caption[^\]]*\](.*?)\[\/caption\]/s',
            static function (array $m): string {
                preg_match('/<img[^>]+>/i', $m[1], $img);
                return $img[0] ?? '';
            },
            $resolved
        );
        return strip_shortcodes($resolved);
    }
}
