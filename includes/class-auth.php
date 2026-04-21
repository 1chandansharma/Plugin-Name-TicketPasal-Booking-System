<?php
if (!defined('ABSPATH')) exit;

class TPS_Auth {

    public static function init() {
        add_action('template_redirect', [__CLASS__, 'protect_dashboard']);
        add_action('wp_ajax_tps_login',    [__CLASS__, 'ajax_login']);
        add_action('wp_ajax_nopriv_tps_login', [__CLASS__, 'ajax_login']);
        add_action('wp_ajax_tps_register', [__CLASS__, 'ajax_register']);
        add_action('wp_ajax_nopriv_tps_register', [__CLASS__, 'ajax_register']);
    }

    // Redirect non-logged-in users away from dashboard
    public static function protect_dashboard() {
        $dashboard_id = get_option('tps_dashboard_page_id');
        if (is_page($dashboard_id) && !is_user_logged_in()) {
            wp_redirect(add_query_arg(
                'redirect_to',
                urlencode(get_permalink($dashboard_id)),
                get_permalink(get_option('tps_login_page_id'))
            ));
            exit;
        }
    }

    // Auto-create required pages on activation
    public static function create_pages() {
        $pages = [
            'tps_login_page_id' => [
                'title'   => 'My Account',
                'content' => '[tps_login_register]',
                'slug'    => 'my-account',
            ],
            'tps_dashboard_page_id' => [
                'title'   => 'My Dashboard',
                'content' => '[tps_dashboard]',
                'slug'    => 'my-dashboard',
            ],
        ];

        foreach ($pages as $option_key => $page) {
            $existing_id = get_option($option_key);
            if ($existing_id && get_post($existing_id)) continue;

            $page_id = wp_insert_post([
                'post_title'   => $page['title'],
                'post_name'    => $page['slug'],
                'post_content' => $page['content'],
                'post_status'  => 'publish',
                'post_type'    => 'page',
            ]);

            if (!is_wp_error($page_id)) {
                update_option($option_key, $page_id);
            }
        }
    }

    // ── AJAX: Login ─────────────────────────────────────
    public static function ajax_login() {
        check_ajax_referer('tps_nonce', 'nonce');

        $email    = sanitize_email($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $remember = !empty($_POST['remember']);

        if (empty($email) || empty($password)) {
            wp_send_json_error(['message' => 'Please enter email and password.']);
        }

        // Allow login with email
        $user = get_user_by('email', $email);
        if (!$user) {
            wp_send_json_error(['message' => 'No account found with this email.']);
        }

        $result = wp_signon([
            'user_login'    => $user->user_login,
            'user_password' => $password,
            'remember'      => $remember,
        ], is_ssl());

        if (is_wp_error($result)) {
            wp_send_json_error(['message' => 'Incorrect password. Please try again.']);
        }

        wp_send_json_success([
            'message'  => 'Login successful! Redirecting...',
            'redirect' => get_permalink(get_option('tps_dashboard_page_id')),
        ]);
    }

    // ── AJAX: Register ──────────────────────────────────
    public static function ajax_register() {
        check_ajax_referer('tps_nonce', 'nonce');

        $first_name = sanitize_text_field($_POST['first_name'] ?? '');
        $last_name  = sanitize_text_field($_POST['last_name'] ?? '');
        $email      = sanitize_email($_POST['email'] ?? '');
        $phone      = sanitize_text_field($_POST['phone'] ?? '');
        $password   = $_POST['password'] ?? '';
        $confirm_pw = $_POST['confirm_password'] ?? '';
        $is_agent   = !empty($_POST['is_agent']);
        $agent_code = sanitize_text_field($_POST['agent_code'] ?? '');

        // ── Validation ──────────────────────────────────
        $errors = [];

        if (empty($first_name)) $errors[] = 'First name is required.';
        if (empty($last_name))  $errors[] = 'Last name is required.';
        if (empty($email) || !is_email($email)) $errors[] = 'Valid email is required.';
        if (empty($phone))      $errors[] = 'Phone number is required.';
        if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters.';
        if ($password !== $confirm_pw) $errors[] = 'Passwords do not match.';
        if (email_exists($email)) $errors[] = 'This email is already registered.';

        // Agent code check
        if ($is_agent) {
            $valid_code = get_option('tps_agent_code', '');
            if (empty($valid_code) || $agent_code !== $valid_code) {
                $errors[] = 'Invalid agent code. Contact TicketPasal office.';
                $is_agent = false;
            }
        }

        if (!empty($errors)) {
            wp_send_json_error(['message' => implode('<br>', $errors)]);
        }

        // ── Create user ─────────────────────────────────
        $username = sanitize_user(strtolower($first_name . $last_name));
        $i = 1;
        $original = $username;
        while (username_exists($username)) {
            $username = $original . $i;
            $i++;
        }

        $user_id = wp_create_user($username, $password, $email);

        if (is_wp_error($user_id)) {
            wp_send_json_error(['message' => $user_id->get_error_message()]);
        }

        // Set user data
        $role = $is_agent ? 'tps_agent' : 'subscriber';
        wp_update_user([
            'ID'           => $user_id,
            'first_name'   => $first_name,
            'last_name'    => $last_name,
            'display_name' => $first_name . ' ' . $last_name,
            'role'         => $role,
        ]);

        update_user_meta($user_id, 'tps_phone', $phone);
        update_user_meta($user_id, 'tps_user_type', $is_agent ? 'agent' : 'customer');

        // Auto-login
        wp_set_current_user($user_id);
        wp_set_auth_cookie($user_id, true);

        // Welcome email
        TPS_Notifications::welcome_email($user_id);

        wp_send_json_success([
            'message'  => 'Account created! Welcome, ' . $first_name . '!',
            'redirect' => get_permalink(get_option('tps_dashboard_page_id')),
        ]);
    }
}