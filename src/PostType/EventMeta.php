<?php

declare(strict_types=1);

namespace DpEvents\PostType;

defined('ABSPATH') || exit;

final class EventMeta
{
    public const REGISTRATION_OPEN = '_dp_registration_open';
    public const CLOSE_DATE = '_dp_close_date';
    public const QUESTIONS = '_dp_custom_questions';
    public const REMINDER_OFFSET = '_dp_reminder_offset';
    public const LOCATION_DEFAULT = '_dp_location_default';
    public const IS_PARENT = '_dp_is_multivenue_parent';
    public const PARENT_EVENT = '_dp_parent_event';
    public const LOCATION_TYPE = '_dp_location_type';
    public const LOCATION_JOIN_URL = '_dp_location_join_url';
    public const LANDING_URL = '_dp_landing_url';
    public const LOCATION_DETAILS = '_dp_location_details';
    public const LOCATION_TAG = '_dp_location_tag';
    public const TIMEZONE = '_dp_timezone';
    public const ALLOW_WAITLIST = '_dp_allow_waitlist';
    public const LOCATION_ORDER = '_dp_location_order';
    public const REQUIRE_TURNSTILE = '_dp_require_turnstile';
    public const EMAIL_CONFIRMATION = '_dp_email_confirmation';
    public const EMAIL_WAITLIST = '_dp_email_waitlist';
    public const EMAIL_REMINDER = '_dp_email_reminder';

    /** @return list<array{key:string,label:string,type:string,required:bool,options:list<string>}> */
    public static function questions(int $eventId): array
    {
        $raw = get_post_meta($eventId, self::QUESTIONS, true);
        if (!is_string($raw) || $raw === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [];
        }
        $out = [];
        foreach ($decoded as $item) {
            if (!is_array($item) || !isset($item['key'], $item['label'], $item['type'])) {
                continue;
            }
            $out[] = [
                'key' => (string) $item['key'],
                'label' => (string) $item['label'],
                'type' => (string) $item['type'],
                'required' => (bool) ($item['required'] ?? false),
                'options' => array_values(array_map(static fn ($v): string => (string) $v, (array) ($item['options'] ?? []))),
            ];
        }

        return $out;
    }

    public static function reminderOffsetHours(int $eventId): int
    {
        return (int) get_post_meta($eventId, self::REMINDER_OFFSET, true);
    }

    public static function registrationOpen(int $eventId): bool
    {
        return (bool) get_post_meta($eventId, self::REGISTRATION_OPEN, true);
    }

    public static function closeDateUtc(int $eventId): ?string
    {
        $value = get_post_meta($eventId, self::CLOSE_DATE, true);

        return is_string($value) && $value !== '' ? $value : null;
    }

    public static function isParent(int $eventId): bool
    {
        return get_post_meta($eventId, self::IS_PARENT, true) === '1';
    }

    public static function parentEvent(int $eventId): int
    {
        return (int) get_post_meta($eventId, self::PARENT_EVENT, true);
    }

    public static function locationType(int $eventId): string
    {
        $v = (string) get_post_meta($eventId, self::LOCATION_TYPE, true);
        return $v === 'online' ? 'online' : 'physical';
    }

    public static function locationAddress(int $eventId): string
    {
        return (string) get_post_meta($eventId, self::LOCATION_DEFAULT, true);
    }

    public static function locationJoinUrl(int $eventId): string
    {
        return (string) get_post_meta($eventId, self::LOCATION_JOIN_URL, true);
    }

    public static function landingUrl(int $eventId): string
    {
        return (string) get_post_meta($eventId, self::LANDING_URL, true);
    }

    public static function locationDetails(int $eventId): string
    {
        return (string) get_post_meta($eventId, self::LOCATION_DETAILS, true);
    }

    public static function locationTag(int $eventId): string
    {
        return (string) get_post_meta($eventId, self::LOCATION_TAG, true);
    }

    public static function timezone(int $eventId): string
    {
        $v = (string) get_post_meta($eventId, self::TIMEZONE, true);
        return $v !== '' ? $v : wp_timezone_string();
    }

    public static function allowWaitlist(int $eventId): bool
    {
        $v = get_post_meta($eventId, self::ALLOW_WAITLIST, true);
        // Default ON: only a stored '0' disables it.
        return $v !== '0';
    }

    public static function locationOrder(int $eventId): int
    {
        return (int) get_post_meta($eventId, self::LOCATION_ORDER, true);
    }

    public static function requireTurnstile(int $eventId): bool
    {
        return get_post_meta($eventId, self::REQUIRE_TURNSTILE, true) === '1';
    }

    public static function emailConfirmation(int $eventId): string
    {
        return (string) get_post_meta($eventId, self::EMAIL_CONFIRMATION, true);
    }

    public static function emailWaitlist(int $eventId): string
    {
        return (string) get_post_meta($eventId, self::EMAIL_WAITLIST, true);
    }

    public static function emailReminder(int $eventId): string
    {
        return (string) get_post_meta($eventId, self::EMAIL_REMINDER, true);
    }

    /**
     * Replace {token} placeholders in admin-authored email copy with runtime values.
     *
     * @param array<string,string> $tokens Map of token name → replacement value (HTML allowed).
     */
    public static function applyTokens(string $content, array $tokens): string
    {
        $search = array_map(static fn (string $k): string => '{' . $k . '}', array_keys($tokens));
        return str_replace($search, array_values($tokens), $content);
    }

    /**
     * Whether Turnstile is required for this event, inheriting a multi-venue
     * parent's setting so it can be ticked once on the parent for all locations.
     */
    public static function effectiveRequireTurnstile(int $eventId): bool
    {
        if (self::requireTurnstile($eventId)) {
            return true;
        }
        $parent = self::parentEvent($eventId);

        return $parent > 0 && self::requireTurnstile($parent);
    }
}
