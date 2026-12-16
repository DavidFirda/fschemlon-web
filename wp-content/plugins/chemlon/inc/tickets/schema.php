<?php
/**
 * Database tables of the ticket sale. Created on activation and upgraded with dbDelta().
 * Every amount is in euro cents, every date is local time (site time zone) 'Y-m-d H:i:s'.
 */

defined('ABSPATH') || exit;

function chemlon_table(string $name): string
{
    global $wpdb;
    return $wpdb->prefix . 'chemlon_' . $name;
}

function chemlon_install_tables(): void
{
    global $wpdb;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    $c = $wpdb->get_charset_collate();
    $p = $wpdb->prefix . 'chemlon_';

    // Prices of one concert. A type somebody bought is only hidden, never deleted.
    dbDelta("CREATE TABLE {$p}ticket_types (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  concert_id bigint(20) unsigned NOT NULL,
  name varchar(120) NOT NULL DEFAULT '',
  name_en varchar(120) NOT NULL DEFAULT '',
  price_cents int(11) NOT NULL DEFAULT 0,
  note varchar(200) NOT NULL DEFAULT '',
  note_en varchar(200) NOT NULL DEFAULT '',
  sort int(11) NOT NULL DEFAULT 0,
  active tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY  (id),
  KEY concert_id (concert_id)
) $c;");

    // Seats the organiser changed for one concert: open (sell a seat that is normally not sold),
    // blocked (not for sale), offline (sold or reserved outside the website).
    dbDelta("CREATE TABLE {$p}seat_states (
  concert_id bigint(20) unsigned NOT NULL,
  seat_id varchar(12) NOT NULL,
  state varchar(12) NOT NULL,
  note varchar(160) NOT NULL DEFAULT '',
  PRIMARY KEY  (concert_id,seat_id)
) $c;");

    dbDelta("CREATE TABLE {$p}codes (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  code varchar(40) NOT NULL,
  kind varchar(10) NOT NULL DEFAULT 'percent',
  value int(11) NOT NULL DEFAULT 0,
  concert_id bigint(20) unsigned DEFAULT NULL,
  valid_from datetime DEFAULT NULL,
  valid_until datetime DEFAULT NULL,
  max_uses int(11) DEFAULT NULL,
  used_count int(11) NOT NULL DEFAULT 0,
  active tinyint(1) NOT NULL DEFAULT 1,
  note varchar(200) NOT NULL DEFAULT '',
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY code (code)
) $c;");

    dbDelta("CREATE TABLE {$p}orders (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  number varchar(20) DEFAULT NULL,
  token_nonce varchar(40) NOT NULL DEFAULT '',
  concert_id bigint(20) unsigned NOT NULL,
  user_id bigint(20) unsigned DEFAULT NULL,
  email varchar(190) NOT NULL DEFAULT '',
  name varchar(120) NOT NULL DEFAULT '',
  phone varchar(40) NOT NULL DEFAULT '',
  status varchar(12) NOT NULL DEFAULT 'hold',
  lang varchar(5) NOT NULL DEFAULT 'sk',
  subtotal_cents int(11) NOT NULL DEFAULT 0,
  discount_cents int(11) NOT NULL DEFAULT 0,
  total_cents int(11) NOT NULL DEFAULT 0,
  code_id bigint(20) unsigned DEFAULT NULL,
  code varchar(40) NOT NULL DEFAULT '',
  created_at datetime NOT NULL,
  expires_at datetime DEFAULT NULL,
  paid_at datetime DEFAULT NULL,
  cancelled_at datetime DEFAULT NULL,
  cancel_reason varchar(200) NOT NULL DEFAULT '',
  refund_cents int(11) NOT NULL DEFAULT 0,
  provider varchar(12) NOT NULL DEFAULT '',
  provider_ref varchar(120) NOT NULL DEFAULT '',
  payment_ref varchar(120) NOT NULL DEFAULT '',
  terms_accepted_at datetime DEFAULT NULL,
  admin_note text NOT NULL,
  anonymized_at datetime DEFAULT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY number (number),
  KEY concert_status (concert_id,status),
  KEY user_id (user_id),
  KEY email (email),
  KEY status_expires (status,expires_at)
) $c;");

    dbDelta("CREATE TABLE {$p}order_items (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  order_id bigint(20) unsigned NOT NULL,
  seat_id varchar(12) NOT NULL,
  type_id bigint(20) unsigned DEFAULT NULL,
  type_name varchar(120) NOT NULL DEFAULT '',
  type_name_en varchar(120) NOT NULL DEFAULT '',
  price_cents int(11) NOT NULL DEFAULT 0,
  ticket_code varchar(16) DEFAULT NULL,
  checked_in_at datetime DEFAULT NULL,
  checked_in_by bigint(20) unsigned DEFAULT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY ticket_code (ticket_code),
  KEY order_id (order_id)
) $c;");

    // One row per seat that an order holds or bought. The primary key makes double sale impossible.
    dbDelta("CREATE TABLE {$p}seat_locks (
  concert_id bigint(20) unsigned NOT NULL,
  seat_id varchar(12) NOT NULL,
  order_id bigint(20) unsigned NOT NULL,
  PRIMARY KEY  (concert_id,seat_id),
  KEY order_id (order_id)
) $c;");

    dbDelta("CREATE TABLE {$p}complaints (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  order_number varchar(20) NOT NULL DEFAULT '',
  name varchar(120) NOT NULL DEFAULT '',
  email varchar(190) NOT NULL DEFAULT '',
  message text NOT NULL,
  status varchar(12) NOT NULL DEFAULT 'new',
  response text NOT NULL,
  lang varchar(5) NOT NULL DEFAULT 'sk',
  received_at datetime NOT NULL,
  deadline_at datetime NOT NULL,
  resolved_at datetime DEFAULT NULL,
  PRIMARY KEY  (id)
) $c;");

    dbDelta("CREATE TABLE {$p}log (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  user_id bigint(20) unsigned DEFAULT NULL,
  user_email varchar(190) NOT NULL DEFAULT '',
  action varchar(60) NOT NULL DEFAULT '',
  details text NOT NULL,
  ip varchar(45) NOT NULL DEFAULT '',
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY created_at (created_at)
) $c;");

    // Stripe events already processed (Stripe may send one event more than once).
    dbDelta("CREATE TABLE {$p}payment_events (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  event_id varchar(120) NOT NULL,
  type varchar(80) NOT NULL DEFAULT '',
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY event_id (event_id)
) $c;");

    if (get_option('chemlon_hall_blocked') === false) {
        add_option('chemlon_hall_blocked', CHEMLON_HALL_UNAVAILABLE, '', false);
    }
    if (get_option('chemlon_secret') === false) {
        add_option('chemlon_secret', bin2hex(random_bytes(32)), '', false);
    }
    update_option('chemlon_db_version', CHEMLON_DB_VERSION);
}
