<?php
if (!defined('ABSPATH')) exit;

$user     = wp_get_current_user();
$user_id  = $user->ID;
$bookings = TPS_Post_Types::get_user_bookings($user_id);
$tab      = isset($_GET['tab']) ? sanitize_text_field($_GET['tab']) : 'bookings';

// Count statuses
$counts = [];
foreach ($bookings as $b) {
    $s = get_post_meta($b->ID, 'booking_status', true);
    $counts[$s] = ($counts[$s] ?? 0) + 1;
}

$status_config = [
    'inquiry_pending'  => ['label' => 'Pending Review',    'color' => '#f59e0b', 'icon' => '🔍'],
    'price_sent'       => ['label' => 'Price Available',   'color' => '#3b82f6', 'icon' => '💰'],
    'payment_pending'  => ['label' => 'Awaiting Payment',  'color' => '#8b5cf6', 'icon' => '⏳'],
    'receipt_uploaded' => ['label' => 'Receipt Submitted', 'color' => '#f97316', 'icon' => '📤'],
    'confirmed'        => ['label' => 'Payment Confirmed', 'color' => '#10b981', 'icon' => '✅'],
    'ticket_issued'    => ['label' => 'Ticket Issued',     'color' => '#1a3c5e', 'icon' => '🎫'],
    'cancelled'        => ['label' => 'Cancelled',         'color' => '#ef4444', 'icon' => '❌'],
];

$qr_url              = get_option('tps_qr_code_url', '');
$payment_instruction = get_option('tps_payment_instruction', 'Scan QR with eSewa / Khalti / Bank app and pay the exact amount.');
$company_phone       = get_option('tps_company_phone', '');
?>

<div class="tps-dash">

    <!-- ═══ TOP BAR ═══════════════════════════════════════ -->
    <div class="tps-dash-topbar">
        <div class="tps-user-greet">
            <div class="tps-avatar"><?php echo strtoupper(substr($user->display_name, 0, 1)); ?></div>
            <div>
                <h2>Hi, <?php echo esc_html($user->first_name ?: $user->display_name); ?>! 👋</h2>
                <span><?php echo esc_html($user->user_email); ?></span>
            </div>
        </div>
        <a href="<?php echo wp_logout_url(home_url()); ?>" class="tps-btn-logout">Logout</a>
    </div>

    <!-- ═══ STAT CARDS ════════════════════════════════════ -->
    <div class="tps-stat-row">
        <div class="tps-stat" style="--c:#1a3c5e">
            <span class="tps-stat-num"><?php echo count($bookings); ?></span>
            <span class="tps-stat-lbl">Total Inquiries</span>
        </div>
        <div class="tps-stat" style="--c:#f59e0b">
            <span class="tps-stat-num"><?php echo ($counts['inquiry_pending'] ?? 0) + ($counts['price_sent'] ?? 0); ?></span>
            <span class="tps-stat-lbl">Awaiting Action</span>
        </div>
        <div class="tps-stat" style="--c:#10b981">
            <span class="tps-stat-num"><?php echo $counts['ticket_issued'] ?? 0; ?></span>
            <span class="tps-stat-lbl">Tickets Issued</span>
        </div>
        <div class="tps-stat" style="--c:#8b5cf6">
            <span class="tps-stat-num"><?php echo ($counts['receipt_uploaded'] ?? 0) + ($counts['payment_pending'] ?? 0); ?></span>
            <span class="tps-stat-lbl">In Progress</span>
        </div>
    </div>

    <!-- ═══ TAB NAV ═══════════════════════════════════════ -->
    <div class="tps-tabs">
        <a href="?tab=bookings" class="tps-tab <?php echo $tab === 'bookings' ? 'active' : ''; ?>">✈️ My Bookings</a>
        <a href="?tab=profile"  class="tps-tab <?php echo $tab === 'profile'  ? 'active' : ''; ?>">👤 My Profile</a>
    </div>

    <!-- ═══ BOOKINGS TAB ══════════════════════════════════ -->
    <?php if ($tab === 'bookings'): ?>

    <?php if (empty($bookings)): ?>
    <div class="tps-empty">
        <div class="tps-empty-icon">✈️</div>
        <h3>No Inquiries Yet</h3>
        <p>Go to the flight search and submit your first inquiry.</p>
        <a href="<?php echo home_url('/'); ?>" class="tps-btn-primary">Search Flights →</a>
    </div>
    <?php else: ?>

    <!-- Action required banner -->
    <?php
    $action_needed = array_filter($bookings, function($b) {
        return in_array(get_post_meta($b->ID, 'booking_status', true), ['price_sent']);
    });
    ?>
    <?php if (!empty($action_needed)): ?>
    <div class="tps-action-banner">
        <span>💰 You have <?php echo count($action_needed); ?> booking(s) with price ready!</span>
        <span>Review and pay to confirm your seat.</span>
    </div>
    <?php endif; ?>

    <!-- Filter Bar -->
    <div class="tps-filter-bar">
        <button class="tps-filter active" data-filter="all">All (<?php echo count($bookings); ?>)</button>
        <?php foreach ($status_config as $key => $cfg):
            if (empty($counts[$key])) continue; ?>
        <button class="tps-filter" data-filter="<?php echo $key; ?>">
            <?php echo $cfg['icon']; ?> <?php echo $cfg['label']; ?> (<?php echo $counts[$key] ?? 0; ?>)
        </button>
        <?php endforeach; ?>
    </div>

    <!-- Booking Cards -->
    <div class="tps-booking-list">
        <?php foreach ($bookings as $b):
            $bid     = $b->ID;
            $status  = get_post_meta($bid, 'booking_status', true);
            $cfg     = $status_config[$status] ?? ['label' => $status, 'color' => '#999', 'icon' => '📋'];

            $ref     = get_post_meta($bid, 'booking_ref', true);
            $from    = get_post_meta($bid, 'flight_from', true);
            $to      = get_post_meta($bid, 'flight_to', true);
            $date    = get_post_meta($bid, 'departure_date', true);
            $class   = get_post_meta($bid, 'travel_class', true);
            $adults  = get_post_meta($bid, 'adults', true);
            $children= get_post_meta($bid, 'children', true);
            $price   = get_post_meta($bid, 'ticket_price', true);
            $airline = get_post_meta($bid, 'airline', true);
            $dep_t   = get_post_meta($bid, 'dep_time', true);
            $arr_t   = get_post_meta($bid, 'arr_time', true);
            $ticket  = get_post_meta($bid, 'ticket_url', true);
            $created = get_the_date('d M Y, g:i a', $bid);
        ?>
        <div class="tps-bcard" data-status="<?php echo esc_attr($status); ?>">

            <!-- Card Top -->
            <div class="tps-bcard-top">
                <div class="tps-bcard-ref">
                    <span class="tps-ref-badge"><?php echo esc_html($ref); ?></span>
                    <small>Submitted: <?php echo $created; ?></small>
                </div>
                <span class="tps-status-pill" style="background:<?php echo $cfg['color']; ?>15; color:<?php echo $cfg['color']; ?>; border:1px solid <?php echo $cfg['color']; ?>40;">
                    <?php echo $cfg['icon']; ?> <?php echo $cfg['label']; ?>
                </span>
            </div>

            <!-- Route -->
            <div class="tps-bcard-route">
                <div class="tps-route-city">
                    <strong><?php echo esc_html($from); ?></strong>
                    <?php if ($dep_t): ?><small><?php echo esc_html($dep_t); ?></small><?php endif; ?>
                </div>
                <div class="tps-route-mid">
                    <span>✈</span>
                    <div class="tps-route-line"></div>
                    <?php if ($airline): ?><small><?php echo esc_html($airline); ?></small><?php endif; ?>
                </div>
                <div class="tps-route-city tps-route-right">
                    <strong><?php echo esc_html($to); ?></strong>
                    <?php if ($arr_t): ?><small><?php echo esc_html($arr_t); ?></small><?php endif; ?>
                </div>
            </div>

            <!-- Meta Info Row -->
            <div class="tps-bcard-meta">
                <span>📅 <?php echo esc_html($date); ?></span>
                <span>👥 <?php echo esc_html($adults); ?> Adult<?php echo $adults > 1 ? 's' : ''; ?>
                    <?php echo $children > 0 ? ', ' . $children . ' Child' : ''; ?>
                </span>
                <span>💺 <?php echo esc_html($class); ?></span>
                <?php if ($price): ?>
                <span class="tps-price-chip">💰 NPR <?php echo number_format($price); ?></span>
                <?php endif; ?>
            </div>

            <!-- Actions Row -->
            <div class="tps-bcard-actions">
                <button class="tps-btn-outline-sm"
                        onclick="tpsOpenDetail(<?php echo $bid; ?>)">
                    📋 View Details
                </button>

                <?php if (in_array($status, ['price_sent', 'payment_pending'])): ?>
                <button class="tps-btn-pay"
                        onclick="tpsOpenPayment(<?php echo $bid; ?>, '<?php echo esc_js($ref); ?>', '<?php echo esc_js(number_format($price)); ?>')">
                    💳 Pay Now
                </button>
                <?php endif; ?>

                <?php if ($status === 'ticket_issued' && $ticket): ?>
                <a href="<?php echo esc_url($ticket); ?>" target="_blank" class="tps-btn-download">
                    📥 Download Ticket
                </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- ═══ PROFILE TAB ═══════════════════════════════════ -->
    <?php elseif ($tab === 'profile'): ?>
    <div class="tps-profile-box">
        <h3>👤 My Profile</h3>
        <div id="tps-profile-msg"></div>
        <form id="tps-profile-form">
            <input type="hidden" name="action" value="tps_update_profile">
            <input type="hidden" name="nonce" value="<?php echo wp_create_nonce('tps_nonce'); ?>">

            <div class="tps-field-row">
                <div class="tps-field">
                    <label>First Name</label>
                    <input type="text" name="first_name" value="<?php echo esc_attr($user->first_name); ?>" required>
                </div>
                <div class="tps-field">
                    <label>Last Name</label>
                    <input type="text" name="last_name" value="<?php echo esc_attr($user->last_name); ?>" required>
                </div>
            </div>

            <div class="tps-field">
                <label>📧 Email <small>(cannot change)</small></label>
                <input type="email" value="<?php echo esc_attr($user->user_email); ?>" disabled>
            </div>

            <div class="tps-field">
                <label>📱 Phone</label>
                <input type="tel" name="phone"
                       value="<?php echo esc_attr(get_user_meta($user_id, 'tps_phone', true)); ?>"
                       placeholder="+977 98XXXXXXXX">
            </div>

            <div class="tps-field-row">
                <div class="tps-field">
                    <label>🛂 Passport Number</label>
                    <input type="text" name="passport"
                           value="<?php echo esc_attr(get_user_meta($user_id, 'tps_passport', true)); ?>"
                           placeholder="Optional - for faster booking">
                </div>
                <div class="tps-field">
                    <label>🎂 Date of Birth</label>
                    <input type="date" name="dob"
                           value="<?php echo esc_attr(get_user_meta($user_id, 'tps_dob', true)); ?>">
                </div>
            </div>

            <div class="tps-field">
                <label>🌏 Nationality</label>
                <input type="text" name="nationality"
                       value="<?php echo esc_attr(get_user_meta($user_id, 'tps_nationality', true)); ?>"
                       placeholder="e.g. Nepali">
            </div>

            <hr style="margin:20px 0; border:1px solid #f0f0f0;">
            <h4>🔒 Change Password</h4>
            <div class="tps-field-row">
                <div class="tps-field">
                    <label>New Password</label>
                    <input type="password" name="new_password" placeholder="Leave blank to keep current" minlength="8">
                </div>
                <div class="tps-field">
                    <label>Confirm Password</label>
                    <input type="password" name="confirm_password" placeholder="Repeat new password">
                </div>
            </div>

            <button type="submit" class="tps-btn-primary">💾 Save Profile</button>
        </form>
    </div>
    <?php endif; ?>

</div><!-- end .tps-dash -->

<!-- ═══════ BOOKING DETAIL MODAL ══════════════════════════ -->
<div id="tps-detail-modal" class="tps-modal" style="display:none;">
    <div class="tps-modal-bg" onclick="tpsCloseDetail()"></div>
    <div class="tps-modal-box">
        <div class="tps-modal-head">
            <h3>📋 Booking Details</h3>
            <button onclick="tpsCloseDetail()" class="tps-modal-close">✕</button>
        </div>
        <div class="tps-modal-body" id="tps-detail-content">
            <div class="tps-loading">Loading...</div>
        </div>
    </div>
</div>

<!-- ═══════ PAYMENT MODAL ══════════════════════════════════ -->
<div id="tps-payment-modal" class="tps-modal" style="display:none;">
    <div class="tps-modal-bg" onclick="tpsClosePayment()"></div>
    <div class="tps-modal-box tps-modal-wide">
        <div class="tps-modal-head">
            <h3>💳 Complete Payment</h3>
            <button onclick="tpsClosePayment()" class="tps-modal-close">✕</button>
        </div>
        <div class="tps-modal-body">
            <div class="tps-payment-grid">

                <!-- LEFT: QR + Instructions -->
                <div class="tps-pay-left">
                    <div class="tps-amount-badge" id="tps-pay-amount">Amount: —</div>

                    <?php if ($qr_url): ?>
                    <div class="tps-qr-box">
                        <p>Scan to Pay</p>
                        <img src="<?php echo esc_url($qr_url); ?>" alt="Payment QR">
                        <small>eSewa / Khalti / Bank QR</small>
                    </div>
                    <?php else: ?>
                    <div class="tps-no-qr">
                        <p>QR Code will be shown here.</p>
                        <?php if ($company_phone): ?>
                        <p>📞 Call us: <strong><?php echo esc_html($company_phone); ?></strong></p>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <div class="tps-pay-instructions">
                        <p><?php echo wp_kses_post($payment_instruction); ?></p>
                        <?php if ($company_phone): ?>
                        <p>❓ Need help? <strong><?php echo esc_html($company_phone); ?></strong></p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- RIGHT: Upload Receipt -->
                <div class="tps-pay-right">
                    <h4>📤 Upload Payment Receipt</h4>
                    <p>After paying, upload a screenshot or photo of your payment receipt.</p>

                    <div id="tps-receipt-msg"></div>

                    <form id="tps-receipt-form">
                        <input type="hidden" name="action"     value="tps_upload_receipt">
                        <input type="hidden" name="nonce"      value="<?php echo wp_create_nonce('tps_nonce'); ?>">
                        <input type="hidden" name="booking_id" id="tps-pay-booking-id">

                        <div class="tps-upload-area" id="tps-drop-area">
                            <input type="file" name="receipt" id="tps-receipt-file"
                                   accept="image/*,.pdf" required>
                            <div class="tps-upload-inner">
                                <div class="tps-upload-icon">📁</div>
                                <p>Click or drag file here</p>
                                <small>JPG, PNG, or PDF · Max 5MB</small>
                            </div>
                        </div>
                        <div id="tps-file-preview"></div>

                        <button type="submit" class="tps-btn-primary tps-btn-full" id="tps-receipt-submit">
                            <span class="btn-text">📤 Submit Receipt</span>
                            <span class="btn-loader" style="display:none">⏳ Uploading...</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>