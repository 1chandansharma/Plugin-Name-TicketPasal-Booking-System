<?php
if (!defined('ABSPATH')) exit;

class TPS_Post_Types {

    public static function init() {
        add_action('init', [__CLASS__, 'register']);
    }

    public static function register() {

        // ── Register Post Type ─────────────────────────
        register_post_type('tps_booking', [
            'labels' => [
                'name'          => 'TP Bookings',
                'singular_name' => 'Booking',
                'menu_name'     => 'TP Bookings',
                'edit_item'     => 'Manage Booking',
                'all_items'     => 'All Bookings',
            ],
            'public'       => false,
            'show_ui'      => true,
            'show_in_menu' => false,
            'supports'     => ['title', 'author'],
            'has_archive'  => false,
            'rewrite'      => false,
        ]);

        // ── Register Custom Statuses ────────────────────
        $statuses = [
            'inquiry_pending'  => 'Inquiry Pending',
            'price_sent'       => 'Price Sent',
            'payment_pending'  => 'Payment Pending',
            'receipt_uploaded' => 'Receipt Uploaded',
            'confirmed'        => 'Confirmed',
            'ticket_issued'    => 'Ticket Issued',
            'cancelled'        => 'Cancelled',
        ];

        foreach ($statuses as $slug => $label) {
            register_post_status($slug, [
                'label'                     => $label,
                'public'                    => false,
                'show_in_admin_all_list'    => true,
                'show_in_admin_status_list' => true,
                'label_count'               => _n_noop(
                    $label . ' <span class="count">(%s)</span>',
                    $label . ' <span class="count">(%s)</span>'
                ),
            ]);
        }
    }

    // ── Get all bookings for a user ─────────────────────
    public static function get_user_bookings($user_id) {
        return get_posts([
            'post_type'      => 'tps_booking',
            'author'         => $user_id,
            'post_status'    => [
                'inquiry_pending', 'price_sent', 'payment_pending',
                'receipt_uploaded', 'confirmed', 'ticket_issued', 'cancelled',
            ],
            'posts_per_page' => -1,
            'orderby'        => 'date',
            'order'          => 'DESC',
        ]);
    }

    // ── Get single booking (verify ownership) ──────────
    public static function get_booking($booking_id, $user_id = null) {
        $booking = get_post($booking_id);
        if (!$booking || $booking->post_type !== 'tps_booking') return null;
        if ($user_id && (int)$booking->post_author !== (int)$user_id) return null;
        return $booking;
    }
}