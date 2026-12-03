<?php

declare(strict_types=1);

namespace DpEvents\Database;

defined('ABSPATH') || exit;

final class Schema
{
    /**
     * Create/upgrade tables. Returns dbDelta's change list (empty when already current).
     *
     * @return array<string, string>
     */
    public static function install(): array
    {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $charset = $wpdb->get_charset_collate();
        $sessions = Tables::sessions($wpdb->prefix);
        $registrations = Tables::registrations($wpdb->prefix);
        $meta = Tables::registrationMeta($wpdb->prefix);
        $capacity = Tables::capacity($wpdb->prefix);

        $sql = [];

        $sql[] = "CREATE TABLE {$sessions} (
  id bigint(20) unsigned NOT NULL auto_increment,
  event_id bigint(20) unsigned NOT NULL,
  starts_at datetime NOT NULL,
  ends_at datetime NOT NULL,
  location text NOT NULL,
  sort_order int(11) NOT NULL default 0,
  PRIMARY KEY  (id),
  KEY event_id (event_id)
) {$charset};";

        $sql[] = "CREATE TABLE {$registrations} (
  id bigint(20) unsigned NOT NULL auto_increment,
  event_id bigint(20) unsigned NOT NULL,
  status varchar(20) NOT NULL default 'confirmed',
  first_name varchar(190) NOT NULL default '',
  last_name varchar(190) NOT NULL default '',
  email varchar(190) NOT NULL,
  user_id bigint(20) unsigned NOT NULL default 0,
  token char(64) NOT NULL,
  subscribed_newsletter tinyint(1) NOT NULL default 0,
  created_at datetime NOT NULL,
  cancelled_at datetime default NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY event_email (event_id,email),
  UNIQUE KEY token (token),
  KEY user_id (user_id),
  KEY status (status)
) {$charset};";

        $sql[] = "CREATE TABLE {$meta} (
  id bigint(20) unsigned NOT NULL auto_increment,
  registration_id bigint(20) unsigned NOT NULL,
  meta_key varchar(190) NOT NULL,
  meta_value longtext NOT NULL,
  PRIMARY KEY  (id),
  KEY registration_id (registration_id),
  KEY meta_key (meta_key)
) {$charset};";

        $sql[] = "CREATE TABLE {$capacity} (
  event_id bigint(20) unsigned NOT NULL,
  capacity int(11) NOT NULL default 0,
  confirmed_count int(11) NOT NULL default 0,
  waitlist_count int(11) NOT NULL default 0,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (event_id)
) {$charset};";

        $changes = [];
        foreach ($sql as $statement) {
            $changes += dbDelta($statement);
        }

        update_option('dp_events_db_version', DP_EVENTS_VERSION);

        return $changes;
    }
}
