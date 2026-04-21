<?php
/**
 * Plugin Name: TicketPasal Booking System
 * Description: Flight inquiry and booking dashboard system for TicketPasal
 * Version: 1.0.0
 * Author: TicketPasal
 */

if (!defined('ABSPATH')) exit;

// ── Constants ──────────────────────────────────────────────
define('TPS_VERSION', '1.0.0');
define('TPS_DIR',     plugin_dir_path(__FILE__));
define('TPS_URL',     plugin_dir_url(__FILE__));

// ── Load all include files ──────────────────────────────────
require_once TPS_DIR . 'includes/class-database.php';
require_once TPS_DIR . 'includes/class-post-types.php';
require_once TPS_DIR . 'includes/class-notifications.php';
require_once TPS_DIR . 'includes/class-auth.php';
require_once TPS_DIR . 'includes/class-ajax-handlers.php';

// ── Activation ─────────────────────────────────────────────
register_activation_hook(__FILE__, 'tps_activate');

function tps_activate() {
    if (class_exists('TPS_Database'))   TPS_Database::create_tables();
    if (class_exists('TPS_Post_Types')) TPS_Post_Types::register();
    tps_create_pages();
    flush_rewrite_rules();
}

// ── Create required pages on activation ────────────────────
function tps_create_pages() {
    $pages = [
        'tps_login_page_id' => [
            'title'   => 'Flight Account',
            'slug'    => 'flight-account',
            'content' => '[tps_login_register]',
        ],
        'tps_dashboard_page_id' => [
            'title'   => 'My Dashboard',
            'slug'    => 'my-dashboard',
            'content' => '[tps_dashboard]',
        ],
    ];

    foreach ($pages as $option_key => $page) {
        $existing_id = get_option($option_key);
        if ($existing_id && get_post($existing_id)) continue;

        $found = get_page_by_path($page['slug']);
        if ($found) {
            update_option($option_key, $found->ID);
            continue;
        }

        $new_id = wp_insert_post([
            'post_title'   => $page['title'],
            'post_name'    => $page['slug'],
            'post_content' => $page['content'],
            'post_status'  => 'publish',
            'post_type'    => 'page',
        ]);

        if (!is_wp_error($new_id)) {
            update_option($option_key, $new_id);
        }
    }
}

// ── Initialize Plugin ───────────────────────────────────────
add_action('plugins_loaded', 'tps_init');

function tps_init() {
    if (!class_exists('TPS_Post_Types')) return;

    TPS_Post_Types::init();

    if (class_exists('TPS_Auth'))           TPS_Auth::init();
    if (class_exists('TPS_Ajax_Handlers'))  TPS_Ajax_Handlers::init();
    if (class_exists('TPS_Admin_Manager'))  TPS_Admin_Manager::init();
}

// ── Frontend Scripts & Styles ───────────────────────────────
add_action('wp_enqueue_scripts', 'tps_enqueue_frontend');

function tps_enqueue_frontend() {
    wp_enqueue_style(
        'tps-auth',
        TPS_URL . 'assets/css/auth.css',
        [], TPS_VERSION
    );
    wp_enqueue_style(
        'tps-dashboard',
        TPS_URL . 'assets/css/dashboard.css',
        [], TPS_VERSION
    );

    wp_enqueue_script('jquery');

    wp_enqueue_script(
        'tps-main',
        TPS_URL . 'assets/js/main.js',
        ['jquery'], TPS_VERSION, true
    );

    // ── CRITICAL: Pass data to JavaScript ──────────────
    wp_localize_script('tps-main', 'TPS', [
        'ajax_url'      => admin_url('admin-ajax.php'),
        'nonce'         => wp_create_nonce('tps_nonce'),
        'is_logged_in'  => is_user_logged_in() ? 'yes' : 'no',
        'login_url'     => get_permalink(get_option('tps_login_page_id'))     ?: home_url('/flight-account/'),
        'dashboard_url' => get_permalink(get_option('tps_dashboard_page_id')) ?: home_url('/my-dashboard/'),
        'user_name'     => is_user_logged_in() ? wp_get_current_user()->display_name : '',
    ]);
}

// ── Admin Scripts ───────────────────────────────────────────
add_action('admin_enqueue_scripts', 'tps_enqueue_admin');

function tps_enqueue_admin() {
    if (file_exists(TPS_DIR . 'assets/css/admin.css')) {
        wp_enqueue_style('tps-admin', TPS_URL . 'assets/css/admin.css', [], TPS_VERSION);
    }
    if (file_exists(TPS_DIR . 'assets/js/admin.js')) {
        wp_enqueue_script('tps-admin-js', TPS_URL . 'assets/js/admin.js', ['jquery'], TPS_VERSION, true);
        wp_localize_script('tps-admin-js', 'TPS_Admin', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('tps_admin_nonce'),
        ]);
    }
}

// ── Shortcodes ──────────────────────────────────────────────
add_shortcode('tps_login_register', 'tps_shortcode_login');
add_shortcode('tps_dashboard',      'tps_shortcode_dashboard');

function tps_shortcode_login() {
    if (is_user_logged_in()) {
        $url = get_permalink(get_option('tps_dashboard_page_id')) ?: home_url('/my-dashboard/');
        wp_redirect($url);
        exit;
    }
    $template = TPS_DIR . 'templates/login-register.php';
    if (!file_exists($template)) {
        return '<p style="color:red;">Template missing: templates/login-register.php</p>';
    }
    ob_start();
    include $template;
    return ob_get_clean();
}

function tps_shortcode_dashboard() {
    if (!is_user_logged_in()) {
        $login_url = get_permalink(get_option('tps_login_page_id')) ?: home_url('/flight-account/');
        wp_redirect($login_url);
        exit;
    }
    $template = TPS_DIR . 'templates/dashboard.php';
    if (!file_exists($template)) {
        return '<p style="color:red;">Template missing: templates/dashboard.php</p>';
    }
    ob_start();
    include $template;
    return ob_get_clean();
}

// ── Admin Manager ───────────────────────────────────────────
class TPS_Admin_Manager {

    public static function init() {
        add_action('admin_menu',     [__CLASS__, 'add_menus']);
        add_action('add_meta_boxes', [__CLASS__, 'add_meta_boxes']);
        add_action('save_post',      [__CLASS__, 'save_meta'], 10, 2);
    }

    public static function add_menus() {
        add_menu_page(
            'TicketPasal Bookings',
            'TP Bookings',
            'manage_options',
            'tps-bookings',
            [__CLASS__, 'page_bookings'],
            'dashicons-airplane',
            4
        );
        add_submenu_page(
            'tps-bookings', 'All Bookings', 'All Bookings',
            'manage_options', 'tps-bookings', [__CLASS__, 'page_bookings']
        );
        add_submenu_page(
            'tps-bookings', 'Settings', 'Settings',
            'manage_options', 'tps-settings', [__CLASS__, 'page_settings']
        );
    }

    public static function page_bookings() {
        $file = TPS_DIR . 'admin/admin-bookings.php';
        if (file_exists($file)) include $file;
        else echo '<div class="wrap"><h1>TP Bookings</h1><p>Missing: admin/admin-bookings.php</p></div>';
    }

    public static function page_settings() {
        // Handle page creation
        if (isset($_GET['action']) && $_GET['action'] === 'create_pages') {
            tps_create_pages();
            echo '<div class="notice notice-success"><p>✅ Pages created!</p></div>';
        }
        // Handle save
        if (isset($_POST['tps_save_settings'])) {
            check_admin_referer('tps_settings_nonce');
            self::save_settings();
            echo '<div class="notice notice-success"><p>✅ Settings saved!</p></div>';
        }
        $file = TPS_DIR . 'admin/admin-settings.php';
        if (file_exists($file)) include $file;
        else echo '<div class="wrap"><h1>Settings</h1><p>Missing: admin/admin-settings.php</p></div>';
    }

    private static function save_settings() {
        $fields = [
            'tps_qr_code_url'          => sanitize_url($_POST['qr_code_url']         ?? ''),
            'tps_payment_instruction'  => sanitize_textarea_field($_POST['payment_instruction'] ?? ''),
            'tps_company_phone'        => sanitize_text_field($_POST['company_phone'] ?? ''),
            'tps_extra_emails'         => sanitize_text_field($_POST['extra_emails']  ?? ''),
            'tps_agent_code'           => sanitize_text_field($_POST['agent_code']    ?? ''),
            'tps_sms_enabled'          => !empty($_POST['sms_enabled']) ? 1 : 0,
            'tps_sparrow_token'        => sanitize_text_field($_POST['sparrow_token'] ?? ''),
            'tps_sparrow_from'         => sanitize_text_field($_POST['sparrow_from']  ?? 'TicketPasal'),
            'tps_logo_url'             => sanitize_url($_POST['logo_url']             ?? ''),
        ];
        if (!empty($_POST['login_page_id'])) {
            update_option('tps_login_page_id', intval($_POST['login_page_id']));
        }
        if (!empty($_POST['dashboard_page_id'])) {
            update_option('tps_dashboard_page_id', intval($_POST['dashboard_page_id']));
        }
        if (!empty($_FILES['qr_upload']['name'])) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
            require_once ABSPATH . 'wp-admin/includes/media.php';
            require_once ABSPATH . 'wp-admin/includes/image.php';
            $att_id = media_handle_upload('qr_upload', 0);
            if (!is_wp_error($att_id)) {
                $fields['tps_qr_code_url'] = wp_get_attachment_url($att_id);
            }
        }
        foreach ($fields as $key => $value) {
            update_option($key, $value);
        }
    }

    // ── Meta Boxes ─────────────────────────────────────────
    public static function add_meta_boxes() {
        add_meta_box('tps_inquiry_info',  '📋 Inquiry Details',                      [__CLASS__, 'metabox_inquiry'], 'tps_booking', 'normal', 'high');
        add_meta_box('tps_price_upload',  '✈️ Upload Price & Flight Details',         [__CLASS__, 'metabox_price'],   'tps_booking', 'normal', 'high');
        add_meta_box('tps_receipt_box',   '💳 Payment Receipt',                       [__CLASS__, 'metabox_receipt'], 'tps_booking', 'side',   'high');
        add_meta_box('tps_ticket_upload', '🎫 Upload & Issue Ticket',                 [__CLASS__, 'metabox_ticket'],  'tps_booking', 'side',   'high');
        add_meta_box('tps_status_box',    '🔄 Booking Status',                        [__CLASS__, 'metabox_status'],  'tps_booking', 'side',   'high');
    }

    public static function metabox_inquiry($post) {
        $fields = [
            'booking_ref'     => '🔖 Reference',
            'passenger_name'  => '👤 Name',
            'passenger_email' => '📧 Email',
            'passenger_phone' => '📱 Phone',
            'flight_from'     => '🛫 From',
            'flight_to'       => '🛬 To',
            'departure_date'  => '📅 Departure',
            'return_date'     => '📅 Return',
            'trip_type'       => '🔄 Trip Type',
            'adults'          => '👨 Adults',
            'children'        => '👧 Children',
            'infants'         => '👶 Infants',
            'travel_class'    => '💺 Class',
            'nationality'     => '🌏 Nationality',
            'mobile'          => '📱 Mobile',
            'submitted_at'    => '🕐 Submitted',
        ];
        echo '<table style="width:100%;border-collapse:collapse;">';
        foreach ($fields as $key => $label) {
            $val = get_post_meta($post->ID, $key, true);
            if (empty($val)) continue;
            echo '<tr style="border-bottom:1px solid #f0f0f0;">
                <td style="padding:7px;font-weight:600;color:#555;width:35%;font-size:13px;">' . $label . '</td>
                <td style="padding:7px;font-size:13px;">' . esc_html($val) . '</td>
            </tr>';
        }
        echo '</table>';
    }

    public static function metabox_price($post) {
        wp_nonce_field('tps_save_price_nonce', 'tps_price_nonce');
        $fields = [
            'airline'        => ['label' => '✈️ Airline',           'type' => 'text',   'placeholder' => 'e.g. Nepal Airlines'],
            'flight_number'  => ['label' => '🔢 Flight Number',     'type' => 'text',   'placeholder' => 'e.g. RA202'],
            'dep_time'       => ['label' => '🕐 Departure Time',    'type' => 'text',   'placeholder' => 'e.g. 06:00 AM'],
            'arr_time'       => ['label' => '🕑 Arrival Time',      'type' => 'text',   'placeholder' => 'e.g. 08:30 AM'],
            'duration'       => ['label' => '⏱ Duration',           'type' => 'text',   'placeholder' => 'e.g. 2h 30m'],
            'baggage'        => ['label' => '🧳 Baggage',           'type' => 'text',   'placeholder' => 'e.g. 23kg + 7kg cabin'],
            'ticket_price'   => ['label' => '💰 Total Price (NPR)', 'type' => 'number', 'placeholder' => 'e.g. 25000'],
            'price_validity' => ['label' => '⏳ Price Valid Until', 'type' => 'date',   'placeholder' => ''],
            'admin_remarks'  => ['label' => '📝 Message to Customer','type' => 'textarea','placeholder' => 'Any info for the customer...'],
        ];
        echo '<div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;padding:8px;">';
        foreach ($fields as $key => $info) {
            $val = get_post_meta($post->ID, $key, true);
            if ($info['type'] === 'textarea') {
                echo '<div style="grid-column:1/-1;"><label style="display:block;font-size:12px;font-weight:600;color:#555;margin-bottom:4px;">' . $info['label'] . '</label>
                    <textarea name="tps_' . $key . '" rows="2" placeholder="' . esc_attr($info['placeholder']) . '"
                    style="width:100%;padding:8px;border:1.5px solid #ddd;border-radius:6px;font-size:13px;">' . esc_textarea($val) . '</textarea></div>';
            } else {
                echo '<div><label style="display:block;font-size:12px;font-weight:600;color:#555;margin-bottom:4px;">' . $info['label'] . '</label>
                    <input type="' . $info['type'] . '" name="tps_' . $key . '" value="' . esc_attr($val) . '"
                    placeholder="' . esc_attr($info['placeholder']) . '"
                    style="width:100%;padding:8px;border:1.5px solid #ddd;border-radius:6px;font-size:13px;"></div>';
            }
        }
        echo '</div>';
        echo '<div style="margin:10px 8px;padding:10px;background:#eff6ff;border-radius:6px;font-size:12px;color:#1e40af;border-left:3px solid #3b82f6;">
            💡 Fill details above → Change status to <strong>"Price Sent"</strong> → Click <strong>Update</strong>. Customer gets email + SMS automatically.
        </div>';
    }

    public static function metabox_receipt($post) {
        $receipt_url = get_post_meta($post->ID, 'receipt_url', true);
        $receipt_at  = get_post_meta($post->ID, 'receipt_uploaded_at', true);
        $price       = get_post_meta($post->ID, 'ticket_price', true);
        echo '<div style="padding:8px;">';
        if ($receipt_url) {
            echo '<div style="background:#d1fae5;border-radius:6px;padding:10px;margin-bottom:10px;">
                <strong style="color:#065f46;">✅ Receipt Received</strong>';
            if ($receipt_at) echo '<br><small style="color:#6b7280;">Uploaded: ' . esc_html($receipt_at) . '</small>';
            if ($price) echo '<br><strong style="color:#059669;">Amount: NPR ' . number_format($price) . '</strong>';
            echo '</div>';
            $ext = strtolower(pathinfo($receipt_url, PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg','jpeg','png','gif'])) {
                echo '<a href="' . esc_url($receipt_url) . '" target="_blank">
                    <img src="' . esc_url($receipt_url) . '" style="width:100%;border-radius:6px;border:1px solid #ddd;cursor:zoom-in;">
                </a>';
            }
            echo '<a href="' . esc_url($receipt_url) . '" target="_blank"
                style="display:block;margin-top:8px;padding:8px;text-align:center;background:#1a3c5e;color:#fff;border-radius:6px;text-decoration:none;font-size:13px;">
                📄 View Receipt
            </a>';
        } else {
            echo '<div style="text-align:center;padding:20px;color:#9ca3af;">
                <div style="font-size:32px;margin-bottom:8px;">⏳</div>
                <p style="margin:0;font-size:13px;">Waiting for customer payment receipt...</p>
            </div>';
        }
        echo '</div>';
    }

    public static function metabox_ticket($post) {
        wp_nonce_field('tps_ticket_nonce_action', 'tps_ticket_nonce');
        $ticket_url = get_post_meta($post->ID, 'ticket_url', true);
        $issued_at  = get_post_meta($post->ID, 'ticket_issued_at', true);
        echo '<div style="padding:8px;">';
        if ($ticket_url) {
            echo '<div style="background:#d1fae5;border-radius:6px;padding:10px;margin-bottom:10px;text-align:center;">
                <strong style="color:#065f46;">✅ Ticket Issued</strong>';
            if ($issued_at) echo '<br><small style="color:#6b7280;">' . esc_html($issued_at) . '</small>';
            echo '</div>
            <a href="' . esc_url($ticket_url) . '" target="_blank"
               style="display:block;padding:8px;text-align:center;background:#059669;color:#fff;border-radius:6px;text-decoration:none;font-size:13px;margin-bottom:10px;">
                📥 View Issued Ticket
            </a>
            <p style="font-size:12px;color:#9ca3af;text-align:center;">Upload below to replace:</p>';
        } else {
            echo '<div style="background:#fef3c7;border-radius:6px;padding:10px;margin-bottom:10px;font-size:12px;color:#78350f;">
                ⚡ Upload the ticket PDF/image here after issuing it. Customer will be notified automatically.
            </div>';
        }
        echo '<label style="display:block;font-size:12px;font-weight:600;color:#555;margin-bottom:4px;">Select Ticket File (PDF or Image)</label>
        <input type="file" name="tps_ticket_file" id="tps_ticket_file" accept=".pdf,.jpg,.jpeg,.png"
               style="width:100%;padding:4px;margin-bottom:8px;font-size:12px;">
        <button type="button" id="tps_upload_ticket_btn" data-booking="' . $post->ID . '"
            style="width:100%;padding:10px;background:#1a3c5e;color:#fff;border:none;border-radius:6px;cursor:pointer;font-size:13px;font-weight:600;">
            🎫 Upload & Issue Ticket to Customer
        </button>
        <div id="tps_ticket_status" style="margin-top:8px;"></div>
        </div>';
    }

    public static function metabox_status($post) {
        wp_nonce_field('tps_status_nonce_action', 'tps_status_nonce');
        $current = get_post_meta($post->ID, 'booking_status', true) ?: 'inquiry_pending';
        $statuses = [
            'inquiry_pending'  => ['label' => '🔍 Inquiry Pending',    'color' => '#f59e0b'],
            'price_sent'       => ['label' => '💰 Price Sent',          'color' => '#3b82f6'],
            'payment_pending'  => ['label' => '⏳ Payment Pending',     'color' => '#8b5cf6'],
            'receipt_uploaded' => ['label' => '📤 Receipt Received',    'color' => '#f97316'],
            'confirmed'        => ['label' => '✅ Payment Confirmed',   'color' => '#10b981'],
            'ticket_issued'    => ['label' => '🎫 Ticket Issued',       'color' => '#1a3c5e'],
            'cancelled'        => ['label' => '❌ Cancelled',            'color' => '#ef4444'],
        ];
        echo '<div style="padding:5px;">';
        foreach ($statuses as $val => $info) {
            $checked = ($current === $val) ? 'checked' : '';
            $bg      = ($current === $val) ? $info['color'] : '#f5f5f5';
            $color   = ($current === $val) ? '#fff' : '#333';
            echo '<label style="display:flex;align-items:center;gap:8px;margin:4px 0;padding:8px 10px;border-radius:6px;cursor:pointer;font-size:13px;background:' . $bg . ';color:' . $color . ';">
                <input type="radio" name="tps_booking_status" value="' . $val . '" ' . $checked . '>
                ' . $info['label'] . '
            </label>';
        }
        echo '<div style="margin-top:12px;padding-top:10px;border-top:1px solid #f0f0f0;">
            <p style="font-size:11px;color:#9ca3af;margin:0 0 8px;text-transform:uppercase;letter-spacing:.4px;">Manual Notifications</p>
            <button type="button" onclick="tpsAdminSendNotification(' . $post->ID . ', \'price\')"
                style="width:100%;padding:7px;margin-bottom:5px;background:#dbeafe;color:#1e40af;border:1px solid #93c5fd;border-radius:5px;cursor:pointer;font-size:12px;font-weight:600;">
                📧 Resend Price Email+SMS
            </button>
            <button type="button" onclick="tpsAdminSendNotification(' . $post->ID . ', \'ticket\')"
                style="width:100%;padding:7px;background:#d1fae5;color:#065f46;border:1px solid #6ee7b7;border-radius:5px;cursor:pointer;font-size:12px;font-weight:600;">
                📧 Resend Ticket Email+SMS
            </button>
        </div>
        <div style="margin-top:8px;padding:8px;background:#f0fdf4;border-radius:5px;font-size:11px;color:#166534;">
            💡 Changing to <strong>Price Sent</strong> or <strong>Ticket Issued</strong> auto-notifies customer when you click Update.
        </div>';
        echo '</div>';
    }

    // ── Save Meta on Post Update ────────────────────────────
    public static function save_meta($post_id, $post) {
        if (!isset($post) || $post->post_type !== 'tps_booking') return;
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
        if (!current_user_can('edit_post', $post_id)) return;

        // Save price fields
        if (isset($_POST['tps_price_nonce']) && wp_verify_nonce($_POST['tps_price_nonce'], 'tps_save_price_nonce')) {
            $price_fields = ['tps_airline','tps_flight_number','tps_dep_time','tps_arr_time',
                             'tps_duration','tps_baggage','tps_ticket_price','tps_price_validity','tps_admin_remarks'];
            foreach ($price_fields as $field) {
                if (isset($_POST[$field])) {
                    $meta_key = str_replace('tps_', '', $field);
                    update_post_meta($post_id, $meta_key, sanitize_text_field($_POST[$field]));
                }
            }
        }

        // Save status and trigger notifications
        if (isset($_POST['tps_status_nonce']) && wp_verify_nonce($_POST['tps_status_nonce'], 'tps_status_nonce_action')
            && isset($_POST['tps_booking_status'])) {

            $new_status = sanitize_text_field($_POST['tps_booking_status']);
            $old_status = get_post_meta($post_id, 'booking_status', true);

            $valid = ['inquiry_pending','price_sent','payment_pending','receipt_uploaded','confirmed','ticket_issued','cancelled'];
            if (in_array($new_status, $valid)) {
                update_post_meta($post_id, 'booking_status', $new_status);

                remove_action('save_post', [__CLASS__, 'save_meta']);
                wp_update_post(['ID' => $post_id, 'post_status' => $new_status]);
                add_action('save_post', [__CLASS__, 'save_meta'], 10, 2);

                if ($new_status !== $old_status && class_exists('TPS_Notifications')) {
                    if ($new_status === 'price_sent')    TPS_Notifications::price_sent($post_id);
                    if ($new_status === 'ticket_issued') TPS_Notifications::ticket_issued($post_id);
                }
            }
        }
    }
}