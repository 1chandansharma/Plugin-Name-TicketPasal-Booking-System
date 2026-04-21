<?php if (!defined('ABSPATH')) exit; ?>

<?php
if (isset($_POST['tps_save_settings'])) {
    check_admin_referer('tps_settings_save');

    $fields = [
        'tps_qr_code_url'          => sanitize_url($_POST['qr_code_url'] ?? ''),
        'tps_payment_instruction'  => sanitize_textarea_field($_POST['payment_instruction'] ?? ''),
        'tps_company_phone'        => sanitize_text_field($_POST['company_phone'] ?? ''),
        'tps_extra_emails'         => sanitize_text_field($_POST['extra_emails'] ?? ''),
        'tps_agent_code'           => sanitize_text_field($_POST['agent_code'] ?? ''),
        'tps_sms_enabled'          => !empty($_POST['sms_enabled']) ? 1 : 0,
        'tps_sms_provider'         => sanitize_text_field($_POST['sms_provider'] ?? 'sparrow'),
        'tps_sparrow_token'        => sanitize_text_field($_POST['sparrow_token'] ?? ''),
        'tps_sparrow_from'         => sanitize_text_field($_POST['sparrow_from'] ?? 'TicketPasal'),
        'tps_logo_url'             => sanitize_url($_POST['logo_url'] ?? ''),
        'tps_login_page_id'        => intval($_POST['login_page_id'] ?? 0),
        'tps_dashboard_page_id'    => intval($_POST['dashboard_page_id'] ?? 0),
    ];

    // Handle QR code upload
    if (!empty($_FILES['qr_upload']['name'])) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';
        $att_id = media_handle_upload('qr_upload', 0);
        if (!is_wp_error($att_id)) {
            $fields['tps_qr_code_url'] = wp_get_attachment_url($att_id);
        }
    }

    foreach ($fields as $key => $val) update_option($key, $val);
    echo '<div class="notice notice-success"><p>✅ Settings saved!</p></div>';
}
?>

<div class="wrap" style="max-width:900px;">
    <h1>⚙️ TicketPasal System Settings</h1>

    <form method="post" enctype="multipart/form-data">
        <?php wp_nonce_field('tps_settings_save'); ?>

        <div style="display:grid; grid-template-columns:1fr 1fr; gap:24px; margin-top:20px;">

            <!-- QR Code -->
            <div class="tps-settings-card">
                <h2>💳 Payment QR Code</h2>
                <?php $qr = get_option('tps_qr_code_url'); ?>
                <?php if ($qr): ?>
                <div style="text-align:center; margin:10px 0;">
                    <img src="<?php echo esc_url($qr); ?>" style="max-width:160px; border-radius:8px; border:2px solid #ddd;">
                    <p style="font-size:12px; color:#888;">Current QR Code</p>
                </div>
                <?php endif; ?>
                <label>Upload New QR Code Image</label>
                <input type="file" name="qr_upload" accept="image/*" style="width:100%; margin:6px 0;">
                <label>Or enter QR Image URL</label>
                <input type="url" name="qr_code_url" value="<?php echo esc_attr($qr); ?>"
                       style="width:100%;" placeholder="https://...">

                <label style="margin-top:12px; display:block;">Payment Instructions</label>
                <textarea name="payment_instruction" rows="4" style="width:100%;"
                    placeholder="Scan the QR code to pay via eSewa/Khalti/Bank..."
                    ><?php echo esc_textarea(get_option('tps_payment_instruction')); ?></textarea>

                <label style="margin-top:12px; display:block;">Company Phone</label>
                <input type="text" name="company_phone"
                       value="<?php echo esc_attr(get_option('tps_company_phone')); ?>"
                       style="width:100%;" placeholder="+977-1-XXXXXXX">
            </div>

            <!-- Email Settings -->
            <div class="tps-settings-card">
                <h2>📧 Email Settings</h2>
                <label>Extra Admin Emails (comma separated)</label>
                <input type="text" name="extra_emails"
                       value="<?php echo esc_attr(get_option('tps_extra_emails')); ?>"
                       style="width:100%;"
                       placeholder="agent@email.com, manager@email.com">
                <small>These emails also receive new booking notifications</small>

                <label style="margin-top:12px; display:block;">Email Logo URL</label>
                <input type="url" name="logo_url"
                       value="<?php echo esc_attr(get_option('tps_logo_url')); ?>"
                       style="width:100%;" placeholder="Logo URL for email headers">

                <h2 style="margin-top:20px;">📱 SMS Settings</h2>
                <label>
                    <input type="checkbox" name="sms_enabled" value="1"
                           <?php checked(get_option('tps_sms_enabled'), 1); ?>>
                    Enable SMS Notifications
                </label>

                <label style="margin-top:10px; display:block;">SMS Provider</label>
                <select name="sms_provider" style="width:100%;">
                    <option value="sparrow" <?php selected(get_option('tps_sms_provider'), 'sparrow'); ?>>Sparrow SMS (Nepal)</option>
                </select>

                <label style="margin-top:10px; display:block;">Sparrow SMS Token</label>
                <input type="text" name="sparrow_token"
                       value="<?php echo esc_attr(get_option('tps_sparrow_token')); ?>"
                       style="width:100%;" placeholder="Your Sparrow SMS API token">
                <small><a href="https://sparrowsms.com" target="_blank">Get token from sparrowsms.com →</a></small>

                <label style="margin-top:10px; display:block;">SMS Sender Name</label>
                <input type="text" name="sparrow_from"
                       value="<?php echo esc_attr(get_option('tps_sparrow_from', 'TicketPasal')); ?>"
                       style="width:100%;" maxlength="11">
            </div>

            <!-- Page Settings -->
            <div class="tps-settings-card">
                <h2>📄 Page Settings</h2>
                <label>Login/Register Page</label>
                <?php wp_dropdown_pages([
                    'name'             => 'login_page_id',
                    'selected'         => get_option('tps_login_page_id'),
                    'show_option_none' => '— Select Page —',
                    'style'            => 'width:100%;',
                ]); ?>
                <?php if ($pid = get_option('tps_login_page_id')): ?>
                <small><a href="<?php echo get_permalink($pid); ?>" target="_blank">View page →</a></small>
                <?php endif; ?>

                <label style="margin-top:12px; display:block;">Dashboard Page</label>
                <?php wp_dropdown_pages([
                    'name'             => 'dashboard_page_id',
                    'selected'         => get_option('tps_dashboard_page_id'),
                    'show_option_none' => '— Select Page —',
                    'style'            => 'width:100%;',
                ]); ?>
                <?php if ($did = get_option('tps_dashboard_page_id')): ?>
                <small><a href="<?php echo get_permalink($did); ?>" target="_blank">View page →</a></small>
                <?php endif; ?>
            </div>

            <!-- Agent Settings -->
            <div class="tps-settings-card">
                <h2>🤝 Agent Settings</h2>
                <label>Agent Registration Code</label>
                <input type="text" name="agent_code"
                       value="<?php echo esc_attr(get_option('tps_agent_code')); ?>"
                       style="width:100%;" placeholder="Secret code for agent registration">
                <small>Agents need this code to register as an Agent. Keep it private.</small>

                <div style="margin-top:16px; background:#f8f9fa; padding:14px; border-radius:8px;">
                    <strong>Registered Users:</strong>
                    <?php
                    $customers = count(get_users(['role' => 'subscriber', 'fields' => 'ID']));
                    $agents    = count(get_users(['role' => 'tps_agent', 'fields' => 'ID']));
                    ?>
                    <p style="margin:8px 0 0; font-size:14px;">
                        👥 Customers: <strong><?php echo $customers; ?></strong><br>
                        🤝 Agents: <strong><?php echo $agents; ?></strong>
                    </p>
                </div>
            </div>
        </div>

        <div style="margin-top:24px;">
            <input type="submit" name="tps_save_settings" value="💾 Save All Settings"
                   class="button button-primary button-large">
        </div>
    </form>
</div>

<style>
.tps-settings-card {
    background: #fff;
    border-radius: 10px;
    padding: 22px;
    box-shadow: 0 2px 12px rgba(0,0,0,.08);
}
.tps-settings-card h2 {
    margin: 0 0 16px;
    font-size: 16px;
    color: #1a3c5e;
    padding-bottom: 10px;
    border-bottom: 2px solid #f0f0f0;
}
.tps-settings-card label { font-size: 13px; font-weight: 600; color: #444; }
.tps-settings-card input[type=text],
.tps-settings-card input[type=url],
.tps-settings-card select,
.tps-settings-card textarea {
    width: 100%;
    padding: 8px 10px;
    border: 1.5px solid #ddd;
    border-radius: 6px;
    margin-top: 4px;
    font-size: 13px;
}
.tps-settings-card small { font-size: 11px; color: #888; display: block; margin-top: 3px; }
</style>