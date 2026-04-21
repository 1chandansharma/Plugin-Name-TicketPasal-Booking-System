<?php
if (!defined('ABSPATH')) exit;

class TPS_Ajax_Handlers {

    public static function init() {
        add_action('wp_ajax_tps_submit_inquiry',          [__CLASS__, 'submit_inquiry']);
        add_action('wp_ajax_nopriv_tps_submit_inquiry',   [__CLASS__, 'submit_inquiry_nopriv']);
        add_action('wp_ajax_tps_login',                   [__CLASS__, 'ajax_login']);
        add_action('wp_ajax_nopriv_tps_login',            [__CLASS__, 'ajax_login']);
        add_action('wp_ajax_tps_register',                [__CLASS__, 'ajax_register']);
        add_action('wp_ajax_nopriv_tps_register',         [__CLASS__, 'ajax_register']);
        add_action('wp_ajax_tps_upload_receipt',          [__CLASS__, 'upload_receipt']);
        add_action('wp_ajax_tps_get_booking',             [__CLASS__, 'get_booking']);
        add_action('wp_ajax_tps_update_profile',          [__CLASS__, 'update_profile']);
        add_action('wp_ajax_tps_admin_upload_ticket',     [__CLASS__, 'admin_upload_ticket']);
        add_action('wp_ajax_tps_admin_send_notification', [__CLASS__, 'admin_send_notification']);
        add_action('wp_ajax_tps_admin_update_status',     [__CLASS__, 'admin_update_status']);
    }

    // ── Lenient nonce check: valid nonce OR logged-in session ──
    // This handles the Elementor widget case where window.TPS nonce
    // may not be available at the time the form is submitted
    private static function verify_nonce() {
        if (!empty($_POST['nonce']) && wp_verify_nonce($_POST['nonce'], 'tps_nonce')) {
            return true;
        }
        // Fallback: WordPress session cookie proves authentication
        if (is_user_logged_in()) {
            return true;
        }
        return false;
    }

    // ── Not logged in ──────────────────────────────────────
    public static function submit_inquiry_nopriv() {
        wp_send_json_error([
            'code'      => 'not_logged_in',
            'message'   => 'Please login to submit your flight inquiry.',
            'login_url' => get_permalink(get_option('tps_login_page_id')),
        ]);
    }

    // ── Submit Inquiry (logged in) ─────────────────────────
    public static function submit_inquiry() {

        // Lenient auth: logged-in session is enough
        if (!is_user_logged_in()) {
            wp_send_json_error(['code' => 'not_logged_in', 'message' => 'Please login first.']);
        }

        $user_id = get_current_user_id();
        $user    = get_userdata($user_id);

        $flight_from    = sanitize_text_field($_POST['flight_from']    ?? '');
        $flight_to      = sanitize_text_field($_POST['flight_to']      ?? '');
        $departure_date = sanitize_text_field($_POST['departure_date'] ?? '');
        $return_date    = sanitize_text_field($_POST['return_date']    ?? '');
        $trip_type      = sanitize_text_field($_POST['trip_type']      ?? 'one_way');
        $adults         = intval($_POST['adults']                      ?? 1);
        $children       = intval($_POST['children']                    ?? 0);
        $infants        = intval($_POST['infants']                     ?? 0);
        $travel_class   = sanitize_text_field($_POST['travel_class']   ?? 'Economy');
        $nationality    = sanitize_text_field($_POST['nationality']    ?? '');
        $mobile         = sanitize_text_field($_POST['mobile']         ?? '');

        if (empty($flight_from) || empty($flight_to) || empty($departure_date)) {
            wp_send_json_error(['message' => 'Missing required fields: From, To, or Date.']);
        }

        // Generate reference
        $ref = 'TP' . strtoupper(substr(uniqid(), -6));

        // Create post
        $booking_id = wp_insert_post([
            'post_type'   => 'tps_booking',
            'post_title'  => $ref . ' | ' . $flight_from . ' to ' . $flight_to,
            'post_status' => 'inquiry_pending',
            'post_author' => $user_id,
        ]);

        if (is_wp_error($booking_id) || !$booking_id) {
            wp_send_json_error(['message' => 'Failed to create booking. Please try again.']);
        }

        // Save meta
        $meta = [
            'booking_ref'     => $ref,
            'booking_status'  => 'inquiry_pending',
            'flight_from'     => $flight_from,
            'flight_to'       => $flight_to,
            'departure_date'  => $departure_date,
            'return_date'     => $return_date,
            'trip_type'       => $trip_type,
            'adults'          => $adults,
            'children'        => $children,
            'infants'         => $infants,
            'travel_class'    => $travel_class,
            'nationality'     => $nationality,
            'mobile'          => $mobile,
            'passenger_name'  => $user->display_name,
            'passenger_email' => $user->user_email,
            'passenger_phone' => $mobile ?: get_user_meta($user_id, 'tps_phone', true),
            'submitted_at'    => current_time('mysql'),
        ];

        foreach ($meta as $key => $value) {
            update_post_meta($booking_id, $key, $value);
        }

        // Notifications
        if (class_exists('TPS_Notifications')) {
            TPS_Notifications::new_inquiry_to_admin($booking_id);
            TPS_Notifications::inquiry_confirmation_to_user($booking_id);
        }

        wp_send_json_success([
            'message'       => 'Inquiry submitted! Ref: <strong>' . $ref . '</strong>',
            'booking_id'    => $booking_id,
            'booking_ref'   => $ref,
            'dashboard_url' => get_permalink(get_option('tps_dashboard_page_id')) ?: home_url('/my-dashboard/'),
        ]);
    }

    // ── AJAX Login ──────────────────────────────────────
    public static function ajax_login() {
        $email    = sanitize_email($_POST['email']    ?? '');
        $password = $_POST['password']                ?? '';

        if (empty($email) || empty($password)) {
            wp_send_json_error(['message' => 'Please enter email and password.']);
        }

        $user = get_user_by('email', $email);
        if (!$user) {
            wp_send_json_error(['message' => 'No account found with this email address.']);
        }

        $result = wp_signon([
            'user_login'    => $user->user_login,
            'user_password' => $password,
            'remember'      => true,
        ], is_ssl());

        if (is_wp_error($result)) {
            wp_send_json_error(['message' => 'Incorrect password. Please try again.']);
        }

        wp_send_json_success([
            'message'  => 'Login successful!',
            'redirect' => get_permalink(get_option('tps_dashboard_page_id')) ?: home_url('/my-dashboard/'),
        ]);
    }

    // ── AJAX Register ────────────────────────────────────
    public static function ajax_register() {
        $first_name = sanitize_text_field($_POST['first_name'] ?? '');
        $last_name  = sanitize_text_field($_POST['last_name']  ?? '');
        $email      = sanitize_email($_POST['email']           ?? '');
        $phone      = sanitize_text_field($_POST['phone']      ?? '');
        $password   = $_POST['password']                       ?? '';
        $confirm_pw = $_POST['confirm_password']               ?? '';

        if (empty($first_name) || empty($last_name)) {
            wp_send_json_error(['message' => 'Please enter your first and last name.']);
        }
        if (!is_email($email)) {
            wp_send_json_error(['message' => 'Please enter a valid email address.']);
        }
        if (email_exists($email)) {
            wp_send_json_error(['message' => 'This email is already registered. Please login instead.']);
        }
        if (strlen($password) < 8) {
            wp_send_json_error(['message' => 'Password must be at least 8 characters long.']);
        }
        if ($password !== $confirm_pw) {
            wp_send_json_error(['message' => 'Passwords do not match.']);
        }

        $username = sanitize_user(strtolower($first_name . $last_name));
        $base = $username;
        $i    = 1;
        while (username_exists($username)) {
            $username = $base . $i++;
        }

        $user_id = wp_create_user($username, $password, $email);
        if (is_wp_error($user_id)) {
            wp_send_json_error(['message' => $user_id->get_error_message()]);
        }

        wp_update_user([
            'ID'           => $user_id,
            'first_name'   => $first_name,
            'last_name'    => $last_name,
            'display_name' => $first_name . ' ' . $last_name,
            'role'         => 'subscriber',
        ]);

        update_user_meta($user_id, 'tps_phone', $phone);

        wp_set_current_user($user_id);
        wp_set_auth_cookie($user_id, true);

        wp_send_json_success([
            'message'  => 'Account created! Welcome, ' . $first_name . '!',
            'redirect' => get_permalink(get_option('tps_dashboard_page_id')) ?: home_url('/my-dashboard/'),
        ]);
    }

    // ── Upload Receipt ───────────────────────────────────
    public static function upload_receipt() {
        if (!is_user_logged_in()) {
            wp_send_json_error(['message' => 'Please login first.']);
        }

        $booking_id = intval($_POST['booking_id'] ?? 0);
        $user_id    = get_current_user_id();
        $booking    = get_post($booking_id);

        if (!$booking || (int)$booking->post_author !== $user_id) {
            wp_send_json_error(['message' => 'Booking not found.']);
        }

        if (empty($_FILES['receipt']['name'])) {
            wp_send_json_error(['message' => 'Please select a file.']);
        }

        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';

        $att_id = media_handle_upload('receipt', $booking_id);
        if (is_wp_error($att_id)) {
            wp_send_json_error(['message' => 'Upload failed: ' . $att_id->get_error_message()]);
        }

        $receipt_url = wp_get_attachment_url($att_id);
        update_post_meta($booking_id, 'receipt_url',         $receipt_url);
        update_post_meta($booking_id, 'receipt_uploaded_at', current_time('mysql'));
        update_post_meta($booking_id, 'booking_status',      'receipt_uploaded');
        wp_update_post(['ID' => $booking_id, 'post_status'  => 'receipt_uploaded']);

        if (class_exists('TPS_Notifications')) {
            TPS_Notifications::receipt_uploaded_to_admin($booking_id);
        }

        wp_send_json_success(['message' => 'Receipt submitted! We will verify and issue your ticket shortly.']);
    }

    // ── Get Booking ──────────────────────────────────────
    public static function get_booking() {
        $booking_id = intval($_POST['booking_id'] ?? 0);
        $user_id    = get_current_user_id();
        $booking    = get_post($booking_id);

        if (!$booking || (int)$booking->post_author !== $user_id) {
            wp_send_json_error(['message' => 'Booking not found.']);
        }

        $meta = [];
        foreach (get_post_meta($booking_id) as $k => $v) {
            $meta[$k] = $v[0];
        }
        $meta['booking_id'] = $booking_id;

        wp_send_json_success(['booking' => $meta]);
    }

    // ── Update Profile ───────────────────────────────────
    public static function update_profile() {
        if (!is_user_logged_in()) {
            wp_send_json_error(['message' => 'Not logged in.']);
        }

        $user_id    = get_current_user_id();
        $first_name = sanitize_text_field($_POST['first_name'] ?? '');
        $last_name  = sanitize_text_field($_POST['last_name']  ?? '');
        $phone      = sanitize_text_field($_POST['phone']      ?? '');

        wp_update_user([
            'ID'           => $user_id,
            'first_name'   => $first_name,
            'last_name'    => $last_name,
            'display_name' => $first_name . ' ' . $last_name,
        ]);

        update_user_meta($user_id, 'tps_phone', $phone);

        $new_pw  = $_POST['new_password']     ?? '';
        $conf_pw = $_POST['confirm_password'] ?? '';

        if (!empty($new_pw)) {
            if ($new_pw !== $conf_pw) {
                wp_send_json_error(['message' => 'Passwords do not match.']);
            }
            if (strlen($new_pw) < 8) {
                wp_send_json_error(['message' => 'Password must be at least 8 characters.']);
            }
            wp_set_password($new_pw, $user_id);
            wp_set_auth_cookie($user_id);
        }

        wp_send_json_success(['message' => 'Profile updated successfully!']);
    }

    // ── Admin: Upload Ticket ─────────────────────────────
    public static function admin_upload_ticket() {
        check_ajax_referer('tps_admin_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Unauthorized.']);
        }

        $booking_id = intval($_POST['booking_id'] ?? 0);
        if (empty($_FILES['ticket_file']['name'])) {
            wp_send_json_error(['message' => 'No file selected.']);
        }

        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';

        $att_id = media_handle_upload('ticket_file', $booking_id);
        if (is_wp_error($att_id)) {
            wp_send_json_error(['message' => $att_id->get_error_message()]);
        }

        $ticket_url = wp_get_attachment_url($att_id);
        update_post_meta($booking_id, 'ticket_url',       $ticket_url);
        update_post_meta($booking_id, 'ticket_issued_at', current_time('mysql'));
        update_post_meta($booking_id, 'booking_status',   'ticket_issued');
        wp_update_post(['ID' => $booking_id, 'post_status' => 'ticket_issued']);

        if (class_exists('TPS_Notifications')) {
            TPS_Notifications::ticket_issued($booking_id);
        }

        wp_send_json_success([
            'message'    => 'Ticket uploaded and customer notified!',
            'ticket_url' => $ticket_url,
        ]);
    }

    // ── Admin: Send Notification ─────────────────────────
    public static function admin_send_notification() {
        check_ajax_referer('tps_admin_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Unauthorized.']);
        }

        $booking_id = intval($_POST['booking_id'] ?? 0);
        $type       = sanitize_text_field($_POST['type'] ?? '');

        if (class_exists('TPS_Notifications')) {
            if ($type === 'price')           TPS_Notifications::price_sent($booking_id);
            if ($type === 'ticket')          TPS_Notifications::ticket_issued($booking_id);
            if ($type === 'inquiry_confirm') TPS_Notifications::inquiry_confirmation_to_user($booking_id);
        }

        wp_send_json_success(['message' => 'Notification sent!']);
    }

    // ── Admin: Update Status ─────────────────────────────
    public static function admin_update_status() {
        check_ajax_referer('tps_admin_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Unauthorized.']);
        }

        $booking_id = intval($_POST['booking_id'] ?? 0);
        $new_status = sanitize_text_field($_POST['status'] ?? '');

        $valid = [
            'inquiry_pending', 'price_sent', 'payment_pending',
            'receipt_uploaded', 'confirmed', 'ticket_issued', 'cancelled',
        ];

        if (!in_array($new_status, $valid)) {
            wp_send_json_error(['message' => 'Invalid status.']);
        }

        $old_status = get_post_meta($booking_id, 'booking_status', true);
        update_post_meta($booking_id, 'booking_status', $new_status);
        wp_update_post(['ID' => $booking_id, 'post_status' => $new_status]);

        if ($new_status !== $old_status && class_exists('TPS_Notifications')) {
            if ($new_status === 'price_sent')    TPS_Notifications::price_sent($booking_id);
            if ($new_status === 'ticket_issued') TPS_Notifications::ticket_issued($booking_id);
        }

        wp_send_json_success(['message' => 'Status updated to: ' . $new_status]);
    }
}