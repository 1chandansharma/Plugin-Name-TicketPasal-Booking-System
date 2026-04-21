<?php
if (!defined('ABSPATH')) exit;

class TPS_Database {
    public static function create_tables() {
        global $wpdb;
        $charset = $wpdb->get_charset_collate();

        // We use WordPress custom post type for bookings
        // This table is for activity log
        $sql = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tps_activity_log (
            id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            booking_id  BIGINT UNSIGNED NOT NULL,
            user_id     BIGINT UNSIGNED NOT NULL,
            action      VARCHAR(100)    NOT NULL,
            details     TEXT,
            created_at  DATETIME        DEFAULT CURRENT_TIMESTAMP
        ) $charset;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }

    public static function log($booking_id, $action, $details = '') {
        global $wpdb;
        $wpdb->insert(
            $wpdb->prefix . 'tps_activity_log',
            [
                'booking_id' => $booking_id,
                'user_id'    => get_current_user_id(),
                'action'     => $action,
                'details'    => $details,
            ]
        );
    }
}