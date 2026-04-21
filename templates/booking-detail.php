<?php
/**
 * templates/booking-detail.php
 * Shows a single booking detail - used via AJAX in dashboard modal
 * This template is loaded via get_booking AJAX call
 */
if (!defined('ABSPATH')) exit;

// This template data is passed via AJAX (see class-ajax-handlers.php)
// The rendered HTML is built in JavaScript (renderBookingDetail function in main.js)
// This file exists as reference for the booking detail structure

// If accessed directly as a page (optional standalone view)
if (!isset($booking_id)) {
    $booking_id = isset($_GET['booking_id']) ? intval($_GET['booking_id']) : 0;
}

if (!$booking_id) return;

$user_id = get_current_user_id();
$booking = TPS_Post_Types::get_booking($booking_id, $user_id);

if (!$booking) {
    echo '<div class="tps-msg tps-msg-error">❌ Booking not found or access denied.</div>';
    return;
}

// Get all meta
$status     = get_post_meta($booking_id, 'booking_status', true);
$ref        = get_post_meta($booking_id, 'booking_ref', true);
$from       = get_post_meta($booking_id, 'flight_from', true);
$to         = get_post_meta($booking_id, 'flight_to', true);
$date       = get_post_meta($booking_id, 'departure_date', true);
$adults     = get_post_meta($booking_id, 'adults', true);
$children   = get_post_meta($booking_id, 'children', true);
$infants    = get_post_meta($booking_id, 'infants', true);
$class      = get_post_meta($booking_id, 'travel_class', true);
$price      = get_post_meta($booking_id, 'ticket_price', true);
$airline    = get_post_meta($booking_id, 'airline', true);
$flight_no  = get_post_meta($booking_id, 'flight_number', true);
$dep_time   = get_post_meta($booking_id, 'dep_time', true);
$arr_time   = get_post_meta($booking_id, 'arr_time', true);
$baggage    = get_post_meta($booking_id, 'baggage', true);
$validity   = get_post_meta($booking_id, 'price_validity', true);
$remarks    = get_post_meta($booking_id, 'admin_remarks', true);
$ticket_url = get_post_meta($booking_id, 'ticket_url', true);
$receipt    = get_post_meta($booking_id, 'receipt_url', true);
$submitted  = get_post_meta($booking_id, 'submitted_at', true);

$status_config = [
    'inquiry_pending'  => ['label' => '🔍 Pending Review',    'color' => '#f59e0b'],
    'price_sent'       => ['label' => '💰 Price Available',   'color' => '#3b82f6'],
    'payment_pending'  => ['label' => '⏳ Awaiting Payment',  'color' => '#8b5cf6'],
    'receipt_uploaded' => ['label' => '📤 Receipt Submitted', 'color' => '#f97316'],
    'confirmed'        => ['label' => '✅ Payment Confirmed', 'color' => '#10b981'],
    'ticket_issued'    => ['label' => '🎫 Ticket Issued',     'color' => '#1a3c5e'],
    'cancelled'        => ['label' => '❌ Cancelled',          'color' => '#ef4444'],
];

$st    = $status_config[$status] ?? ['label' => $status, 'color' => '#666'];
$color = $st['color'];
?>

<!-- Reference & Status -->
<div style="display:flex; justify-content:space-between; align-items:center;
            flex-wrap:wrap; gap:10px; margin-bottom:18px;">
    <span style="font-size:14px; font-weight:700; color:#1a3c5e;
                 background:#dbeafe; padding:5px 14px; border-radius:20px;">
        <?php echo esc_html($ref); ?>
    </span>
    <span style="padding:5px 14px; border-radius:20px; font-size:13px; font-weight:600;
                 background:<?php echo $color; ?>18; color:<?php echo $color; ?>;
                 border:1px solid <?php echo $color; ?>40;">
        <?php echo $st['label']; ?>
    </span>
</div>

<!-- Route Display -->
<div style="display:flex; align-items:center; gap:14px;
            background:#f8fafc; border-radius:10px; padding:18px;
            margin-bottom:16px;">
    <div style="text-align:center; flex:1;">
        <div style="font-size:22px; font-weight:700; color:#1a3c5e;">
            <?php echo esc_html($from); ?>
        </div>
        <?php if ($dep_time): ?>
        <div style="font-size:12px; color:#888; margin-top:3px;">
            <?php echo esc_html($dep_time); ?>
        </div>
        <?php endif; ?>
    </div>
    <div style="flex:1; text-align:center;">
        <div style="font-size:24px; color:#1a3c5e;">✈️</div>
        <?php if ($airline): ?>
        <div style="font-size:11px; color:#888;">
            <?php echo esc_html($airline); ?>
        </div>
        <?php endif; ?>
    </div>
    <div style="text-align:center; flex:1;">
        <div style="font-size:22px; font-weight:700; color:#1a3c5e;">
            <?php echo esc_html($to); ?>
        </div>
        <?php if ($arr_time): ?>
        <div style="font-size:12px; color:#888; margin-top:3px;">
            <?php echo esc_html($arr_time); ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Details Grid -->
<table style="width:100%; border-collapse:collapse; font-size:13px; margin-bottom:16px;">
    <?php
    $rows = [
        ['📅 Date',          $date],
        ['👥 Passengers',    $adults . ' Adult(s)' . ($children > 0 ? ', ' . $children . ' Child(ren)' : '') . ($infants > 0 ? ', ' . $infants . ' Infant(s)' : '')],
        ['💺 Class',         $class],
        ['🔢 Flight No',     $flight_no],
        ['🧳 Baggage',       $baggage],
        ['📝 Our Message',   $remarks],
        ['🕐 Submitted',     $submitted],
    ];

    foreach ($rows as [$label, $value]):
        if (empty($value)) continue;
    ?>
    <tr style="border-bottom:1px solid #f3f4f6;">
        <td style="padding:8px 4px; color:#6b7280; font-weight:600; width:38%; font-size:12px;">
            <?php echo $label; ?>
        </td>
        <td style="padding:8px 4px; color:#111; font-weight:500;">
            <?php echo esc_html($value); ?>
        </td>
    </tr>
    <?php endforeach; ?>
</table>

<!-- Price Block -->
<?php if ($price): ?>
<div style="background:linear-gradient(135deg,#059669,#10b981);
            color:#fff; border-radius:10px; padding:18px;
            text-align:center; margin-bottom:16px;">
    <div style="font-size:13px; opacity:.85; margin-bottom:4px;">Total Price</div>
    <div style="font-size:30px; font-weight:700; line-height:1.1;">
        NPR <?php echo number_format($price); ?>
    </div>
    <?php if ($validity): ?>
    <div style="font-size:12px; opacity:.8; margin-top:6px;">
        Price valid until: <?php echo esc_html($validity); ?>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- Progress Timeline -->
<div style="margin-bottom:16px;">
    <div style="font-size:12px; text-transform:uppercase; letter-spacing:.5px;
                color:#9ca3af; font-weight:600; margin-bottom:12px;">
        Booking Progress
    </div>
    <?php
    $steps = [
        ['inquiry_pending',  '1', 'Inquiry Submitted'],
        ['price_sent',       '2', 'Price Sent to You'],
        ['payment_pending',  '3', 'Payment Initiated'],
        ['receipt_uploaded', '4', 'Receipt Submitted'],
        ['confirmed',        '5', 'Payment Confirmed'],
        ['ticket_issued',    '6', 'Ticket Issued! 🎉'],
    ];

    $order = array_column($steps, 0);
    $cur_i = array_search($status, $order);
    if ($cur_i === false) $cur_i = -1;
    if ($status === 'cancelled') $cur_i = -1;

    foreach ($steps as $i => [$s_key, $s_num, $s_label]):
        $done = ($i <= $cur_i);
        $cur  = ($i === $cur_i);
    ?>
    <div style="display:flex; align-items:center; gap:10px; margin-bottom:8px;">
        <div style="width:26px; height:26px; border-radius:50%;
                    display:flex; align-items:center; justify-content:center;
                    font-size:12px; font-weight:700; flex-shrink:0;
                    background:<?php echo $done ? '#059669' : '#e5e7eb'; ?>;
                    color:<?php echo $done ? '#fff' : '#9ca3af'; ?>;">
            <?php echo $done ? '✓' : $s_num; ?>
        </div>
        <span style="font-size:13px;
                     font-weight:<?php echo $cur ? '700' : '400'; ?>;
                     color:<?php echo $done ? '#065f46' : ($cur ? '#111' : '#9ca3af'); ?>;">
            <?php echo esc_html($s_label); ?>
        </span>
    </div>
    <?php endforeach; ?>

    <?php if ($status === 'cancelled'): ?>
    <div style="padding:10px; background:#fee2e2; border-radius:6px; color:#7f1d1d; font-size:13px;">
        ❌ This booking has been cancelled.
    </div>
    <?php endif; ?>
</div>

<!-- Action Buttons -->
<?php if (in_array($status, ['price_sent', 'payment_pending']) && $price): ?>
<a href="?tab=bookings#pay-<?php echo $booking_id; ?>"
   style="display:block; padding:14px; background:#1a3c5e; color:#fff;
          text-align:center; border-radius:8px; text-decoration:none;
          font-weight:700; font-size:15px; margin-top:4px;">
    💳 Proceed to Payment
</a>
<?php endif; ?>

<?php if ($status === 'ticket_issued' && $ticket_url): ?>
<a href="<?php echo esc_url($ticket_url); ?>"
   target="_blank"
   style="display:block; padding:14px; background:#059669; color:#fff;
          text-align:center; border-radius:8px; text-decoration:none;
          font-weight:700; font-size:15px; margin-top:4px;">
    📥 Download E-Ticket
</a>
<?php endif; ?>