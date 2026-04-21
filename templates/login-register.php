<?php if (!defined('ABSPATH')) exit;
if (is_user_logged_in()) {
    wp_redirect(get_permalink(get_option('tps_dashboard_page_id')));
    exit;
}
$redirect_to = isset($_GET['redirect_to']) ? esc_url(urldecode($_GET['redirect_to'])) : '';
?>

<div class="tps-auth-page">
    <div class="tps-auth-box">

        <!-- Tabs -->
        <div class="tps-auth-tabs">
            <button class="tps-auth-tab active" data-tab="login">🔑 Login</button>
            <button class="tps-auth-tab" data-tab="register">📝 Create Account</button>
        </div>

        <!-- ══ LOGIN FORM ══════════════════════════════ -->
        <div class="tps-tab-pane active" id="tps-tab-login">
            <div class="tps-auth-header">
                <h2>Welcome Back!</h2>
                <p>Login to access your bookings</p>
            </div>

            <div id="tps-login-msg"></div>

            <form id="tps-login-form" autocomplete="on">
                <input type="hidden" name="action" value="tps_login">
                <input type="hidden" name="nonce"  value="<?php echo wp_create_nonce('tps_nonce'); ?>">
                <input type="hidden" name="redirect_to" value="<?php echo $redirect_to; ?>">

                <div class="tps-field">
                    <label>📧 Email Address</label>
                    <input type="email" name="email"
                           placeholder="your@email.com"
                           autocomplete="email" required>
                </div>

                <div class="tps-field">
                    <label>🔒 Password</label>
                    <div class="tps-pw-wrap">
                        <input type="password" name="password" id="tps-login-pw"
                               placeholder="Your password"
                               autocomplete="current-password" required>
                        <button type="button" class="tps-eye" onclick="tpsTogglePw('tps-login-pw',this)">👁</button>
                    </div>
                </div>

                <div class="tps-field-row">
                    <label class="tps-check">
                        <input type="checkbox" name="remember" value="1"> Remember me
                    </label>
                    <a href="<?php echo wp_lostpassword_url(); ?>" class="tps-link">Forgot password?</a>
                </div>

                <button type="submit" class="tps-btn-primary tps-btn-full">
                    <span class="btn-text">Login →</span>
                    <span class="btn-loader" style="display:none">⏳ Logging in...</span>
                </button>
            </form>

            <p class="tps-auth-switch">
                Don't have an account?
                <button type="button" onclick="tpsSwitchTab('register')">Create one →</button>
            </p>
        </div>

        <!-- ══ REGISTER FORM ═══════════════════════════ -->
        <div class="tps-tab-pane" id="tps-tab-register">
            <div class="tps-auth-header">
                <h2>Create Account</h2>
                <p>Join to track and manage your bookings</p>
            </div>

            <div id="tps-register-msg"></div>

            <form id="tps-register-form" autocomplete="on">
                <input type="hidden" name="action" value="tps_register">
                <input type="hidden" name="nonce"  value="<?php echo wp_create_nonce('tps_nonce'); ?>">

                <div class="tps-field-row">
                    <div class="tps-field">
                        <label>👤 First Name</label>
                        <input type="text" name="first_name"
                               placeholder="First name"
                               autocomplete="given-name" required>
                    </div>
                    <div class="tps-field">
                        <label>👤 Last Name</label>
                        <input type="text" name="last_name"
                               placeholder="Last name"
                               autocomplete="family-name" required>
                    </div>
                </div>

                <div class="tps-field">
                    <label>📧 Email Address</label>
                    <input type="email" name="email"
                           placeholder="your@email.com"
                           autocomplete="email" required>
                </div>

                <div class="tps-field">
                    <label>📱 Phone Number</label>
                    <input type="tel" name="phone"
                           placeholder="+977 98XXXXXXXX"
                           autocomplete="tel" required>
                </div>

                <div class="tps-field-row">
                    <div class="tps-field">
                        <label>🔒 Password</label>
                        <div class="tps-pw-wrap">
                            <input type="password" name="password" id="tps-reg-pw"
                                   placeholder="Min 8 characters"
                                   autocomplete="new-password" required>
                            <button type="button" class="tps-eye"
                                    onclick="tpsTogglePw('tps-reg-pw',this)">👁</button>
                        </div>
                    </div>
                    <div class="tps-field">
                        <label>🔒 Confirm Password</label>
                        <div class="tps-pw-wrap">
                            <input type="password" name="confirm_password" id="tps-reg-pw2"
                                   placeholder="Repeat password"
                                   autocomplete="new-password" required>
                            <button type="button" class="tps-eye"
                                    onclick="tpsTogglePw('tps-reg-pw2',this)">👁</button>
                        </div>
                    </div>
                </div>

                <!-- Agent section -->
                <div class="tps-field">
                    <label class="tps-check">
                        <input type="checkbox" name="is_agent" id="tps-is-agent" value="1">
                        I am a Travel Agent
                    </label>
                </div>

                <div class="tps-field" id="tps-agent-code-field" style="display:none;">
                    <label>🔑 Agent Code</label>
                    <input type="text" name="agent_code" placeholder="Enter agent registration code">
                    <small>Contact TicketPasal office to get your agent code</small>
                </div>

                <button type="submit" class="tps-btn-primary tps-btn-full">
                    <span class="btn-text">Create Account →</span>
                    <span class="btn-loader" style="display:none">⏳ Creating account...</span>
                </button>
            </form>

            <p class="tps-auth-switch">
                Already have an account?
                <button type="button" onclick="tpsSwitchTab('login')">Login →</button>
            </p>
        </div>
    </div>
</div>

<script>
function tpsSwitchTab(tab) {
    document.querySelectorAll('.tps-auth-tab,.tps-tab-pane').forEach(el => el.classList.remove('active'));
    document.querySelector('[data-tab="' + tab + '"]').classList.add('active');
    document.getElementById('tps-tab-' + tab).classList.add('active');
}
document.querySelectorAll('.tps-auth-tab').forEach(btn => {
    btn.addEventListener('click', () => tpsSwitchTab(btn.dataset.tab));
});
document.getElementById('tps-is-agent').addEventListener('change', function() {
    document.getElementById('tps-agent-code-field').style.display = this.checked ? 'block' : 'none';
});
function tpsTogglePw(id, btn) {
    const f = document.getElementById(id);
    f.type = f.type === 'password' ? 'text' : 'password';
    btn.textContent = f.type === 'password' ? '👁' : '🙈';
}
</script>