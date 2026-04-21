<?php
if (!defined('ABSPATH')) exit;

class TPS_Notifications {

    // ── Core email sender ───────────────────────────────
    private static function send_email($to, $subject, $body) {
        $headers = [
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . get_bloginfo('name') . ' <' . get_option('admin_email') . '>',
        ];
        return wp_mail($to, $subject, self::wrap_email($body), $headers);
    }

    // ── Email HTML wrapper ──────────────────────────────
    private static function wrap_email($body) {
        $site = get_bloginfo('name');
        $logo = get_option('tps_logo_url', '');
        $color = '#1a3c5e';

        return '<!DOCTYPE html><html><head><meta charset="UTF-8">
        <style>
            body{font-family:Arial,sans-serif;background:#f4f6f9;margin:0;padding:0}
            .wrap{max-width:600px;margin:30px auto;background:#fff;border-radius:10px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,.1)}
            .head{background:' . $color . ';padding:30px;text-align:center;color:#fff}
            .head h1{margin:8px 0 0;font-size:22px}
            .body{padding:30px}
            .info-box{background:#f8f9fa;border-left:4px solid ' . $color . ';padding:16px;border-radius:0 6px 6px 0;margin:18px 0}
            .info-box table{width:100%;border-collapse:collapse}
            .info-box td{padding:6px 4px;font-size:14px}
            .info-box td:first-child{font-weight:600;color:#555;width:45%}
            .price-box{background:linear-gradient(135deg,#27ae60,#2ecc71);color:#fff;border-radius:8px;padding:20px;text-align:center;margin:18px 0}
            .price-box .amount{font-size:32px;font-weight:bold}
            .btn{display:inline-block;padding:14px 32px;background:#e74c3c;color:#fff;text-decoration:none;border-radius:6px;font-weight:bold;font-size:15px;margin:18px 0}
            .foot{background:#f8f9fa;padding:20px;text-align:center;font-size:12px;color:#888;border-top:1px solid #eee}
        </style></head><body>
        <div class="wrap">
            <div class="head">
                ' . ($logo ? '<img src="' . $logo . '" style="max-height:50px;" alt="' . $site . '">' : '') . '
                <h1>✈️ ' . $site . '</h1>
            </div>
            <div class="body">' . $body . '</div>
            <div class="foot">
                <p>' . $site . ' | Professional Flight Ticketing</p>
                <p>This is an automated message. For support, contact us directly.</p>
            </div>
        </div></body></html>';
    }

    // ── SMS sender ──────────────────────────────────────
    private static function send_sms($phone, $message) {
        if (!get_option('tps_sms_enabled')) return;

        $provider = get_option('tps_sms_provider', 'sparrow');

        if ($provider === 'sparrow') {
            self::sparrow_sms($phone, $message);
        }
    }

    private static function sparrow_sms($phone, $message) {
        $token = get_option('tps_sparrow_token');
        $from  = get_option('tps_sparrow_from', 'TicketPasal');

        if (!$token) return;

        wp_remote_post('http://api.sparrowsms.com/v2/sms/', [
            'body'    => json_encode([
                'token' => $token,
                'from'  => $from,
                'to'    => $phone,
                'text'  => $message,
            ]),
            'headers' => ['Content-Type' => 'application/json'],
            'timeout' => 15,
        ]);
    }

    // ── Get booking meta helper ─────────────────────────
    private static function get_meta($booking_id) {
        $raw = get_post_meta($booking_id);
        $meta = [];
        foreach ($raw as $k => $v) $meta[$k] = $v[0];

        // Get user info
        $post = get_post($booking_id);
        if ($post) {
            $user = get_userdata($post->post_author);
            if ($user) {
                $meta['user_email']   = $user->user_email;
                $meta['user_name']    = $user->display_name;
                $meta['user_phone']   = get_user_meta($user->ID, 'tps_phone', true);
                $meta['user_id']      = $user->ID;
            }
        }
        $meta['booking_id']   = $booking_id;
        $meta['dashboard_url'] = get_permalink(get_option('tps_dashboard_page_id'));
        $meta['site_name']    = get_bloginfo('name');

        return $meta;
    }

    // ══════════════════════════════════════════════════
    // 1. Welcome Email (after registration)
    // ══════════════════════════════════════════════════
    public static function welcome_email($user_id) {
        $user = get_userdata($user_id);
        $dashboard_url = get_permalink(get_option('tps_dashboard_page_id'));

        $body = '
        <h2>Welcome to TicketPasal, ' . esc_html($user->first_name) . '! 🎉</h2>
        <p>Your account has been created successfully. You can now search for flights and submit booking inquiries.</p>

        <div class="info-box">
            <table>
                <tr><td>Name</td><td>' . esc_html($user->display_name) . '</td></tr>
                <tr><td>Email</td><td>' . esc_html($user->user_email) . '</td></tr>
            </table>
        </div>

        <p>Ready to book your next flight?</p>
        <a href="' . esc_url($dashboard_url) . '" class="btn">Go to My Dashboard →</a>
        ';

        self::send_email($user->user_email, 'Welcome to ' . get_bloginfo('name') . ' ✈️', $body);
    }

    // ══════════════════════════════════════════════════
    // 2. Inquiry submitted → Confirm to user
    // ══════════════════════════════════════════════════
    public static function inquiry_confirmation_to_user($booking_id) {
        $m = self::get_meta($booking_id);

        $body = '
        <h2>Hi ' . esc_html($m['user_name']) . ',</h2>
        <p>We have received your flight inquiry. Our team is checking the best available fares for you.</p>
        <p>We will notify you via email and SMS once we have the price details.</p>

        <div class="info-box">
            <table>
                <tr><td>Reference No</td><td><strong>' . esc_html($m['booking_ref'] ?? '') . '</strong></td></tr>
                <tr><td>From</td><td>' . esc_html($m['flight_from'] ?? '') . '</td></tr>
                <tr><td>To</td><td>' . esc_html($m['flight_to'] ?? '') . '</td></tr>
                <tr><td>Date</td><td>' . esc_html($m['departure_date'] ?? '') . '</td></tr>
                <tr><td>Passengers</td><td>
                    ' . ($m['adults'] ?? 1) . ' Adult(s)
                    ' . (($m['children'] ?? 0) > 0 ? ', ' . $m['children'] . ' Child(ren)' : '') . '
                    ' . (($m['infants'] ?? 0) > 0 ? ', ' . $m['infants'] . ' Infant(s)' : '') . '
                </td></tr>
                <tr><td>Class</td><td>' . esc_html($m['travel_class'] ?? '') . '</td></tr>
            </table>
        </div>

        <a href="' . esc_url($m['dashboard_url']) . '" class="btn">View My Dashboard</a>
        ';

        self::send_email(
            $m['user_email'],
            'Inquiry Received - ' . ($m['booking_ref'] ?? '') . ' | ' . $m['site_name'],
            $body
        );

        if (!empty($m['user_phone'])) {
            self::send_sms(
                $m['user_phone'],
                $m['site_name'] . ': Your inquiry ' . ($m['booking_ref'] ?? '') .
                ' (' . ($m['flight_from'] ?? '') . '-' . ($m['flight_to'] ?? '') .
                ') received. We\'ll notify you with price details soon. Dashboard: ' . $m['dashboard_url']
            );
        }
    }

    // ══════════════════════════════════════════════════
    // 3. New Inquiry → Admin notification
    // ══════════════════════════════════════════════════
    public static function new_inquiry_to_admin($booking_id) {
        $m        = self::get_meta($booking_id);
        $admin_url = admin_url('post.php?post=' . $booking_id . '&action=edit');
        $admin_email = get_option('admin_email');

        $body = '
        <h2>🔔 New Flight Inquiry Received!</h2>
        <p>A customer has submitted a new flight inquiry. Please check your IATA software and upload the price details.</p>

        <div class="info-box">
            <table>
                <tr><td>Reference</td><td><strong>' . esc_html($m['booking_ref'] ?? '') . '</strong></td></tr>
                <tr><td>Customer</td><td>' . esc_html($m['passenger_name'] ?? '') . '</td></tr>
                <tr><td>Email</td><td>' . esc_html($m['user_email']) . '</td></tr>
                <tr><td>Phone</td><td>' . esc_html($m['passenger_phone'] ?? $m['user_phone'] ?? '') . '</td></tr>
                <tr><td>Route</td><td>' . esc_html($m['flight_from'] ?? '') . ' → ' . esc_html($m['flight_to'] ?? '') . '</td></tr>
                <tr><td>Date</td><td>' . esc_html($m['departure_date'] ?? '') . '</td></tr>
                <tr><td>Trip Type</td><td>' . esc_html($m['trip_type'] ?? '') . '</td></tr>
                <tr><td>Passengers</td><td>' . ($m['adults'] ?? 1) . ' Adult(s), ' . ($m['children'] ?? 0) . ' Child(ren), ' . ($m['infants'] ?? 0) . ' Infant(s)</td></tr>
                <tr><td>Class</td><td>' . esc_html($m['travel_class'] ?? '') . '</td></tr>
                <tr><td>Notes</td><td>' . esc_html($m['passenger_notes'] ?? '—') . '</td></tr>
                <tr><td>Submitted</td><td>' . esc_html($m['submitted_at'] ?? '') . '</td></tr>
            </table>
        </div>

        <a href="' . esc_url($admin_url) . '" class="btn">Open in Admin Panel →</a>
        ';

        self::send_email(
            $admin_email,
            '🔔 NEW Inquiry: ' . ($m['booking_ref'] ?? '') . ' | ' . ($m['flight_from'] ?? '') . ' → ' . ($m['flight_to'] ?? ''),
            $body
        );

        // Extra admin emails
        $extra = get_option('tps_extra_emails', '');
        if (!empty($extra)) {
            foreach (explode(',', $extra) as $extra_email) {
                $extra_email = trim($extra_email);
                if (is_email($extra_email)) {
                    self::send_email(
                        $extra_email,
                        '🔔 NEW Inquiry: ' . ($m['booking_ref'] ?? ''),
                        $body
                    );
                }
            }
        }
    }

    // ══════════════════════════════════════════════════
    // 4. Price sent → User notification
    // ══════════════════════════════════════════════════
    public static function price_sent($booking_id) {
        $m = self::get_meta($booking_id);

        $price    = number_format((float)($m['ticket_price'] ?? 0));
        $validity = $m['price_validity'] ?? '';
        $remarks  = $m['admin_remarks'] ?? '';

        $body = '
        <h2>Hi ' . esc_html($m['user_name']) . ', 💰 Price Available!</h2>
        <p>Great news! We have found your flight. Here are the details:</p>

        <div class="info-box">
            <table>
                <tr><td>Reference</td><td><strong>' . esc_html($m['booking_ref'] ?? '') . '</strong></td></tr>
                <tr><td>Route</td><td>' . esc_html($m['flight_from'] ?? '') . ' → ' . esc_html($m['flight_to'] ?? '') . '</td></tr>
                <tr><td>Date</td><td>' . esc_html($m['departure_date'] ?? '') . '</td></tr>
                <tr><td>Airline</td><td>' . esc_html($m['airline'] ?? '') . '</td></tr>
                <tr><td>Flight No</td><td>' . esc_html($m['flight_number'] ?? '') . '</td></tr>
                <tr><td>Departure</td><td>' . esc_html($m['dep_time'] ?? '') . '</td></tr>
                <tr><td>Arrival</td><td>' . esc_html($m['arr_time'] ?? '') . '</td></tr>
                <tr><td>Duration</td><td>' . esc_html($m['duration'] ?? '') . '</td></tr>
                <tr><td>Baggage</td><td>' . esc_html($m['baggage'] ?? '') . '</td></tr>
            </table>
        </div>

        <div class="price-box">
            <div style="font-size:14px; opacity:.9">Total Price</div>
            <div class="amount">NPR ' . $price . '</div>
            ' . ($validity ? '<div style="font-size:13px; margin-top:6px; opacity:.85">Price valid until: ' . esc_html($validity) . '</div>' : '') . '
        </div>

        ' . ($remarks ? '<div class="info-box"><p><strong>Message from us:</strong><br>' . esc_html($remarks) . '</p></div>' : '') . '

        <p>If you wish to book this flight, click the button below to proceed with payment.</p>
        <a href="' . esc_url($m['dashboard_url']) . '" class="btn">Book Now →</a>
        <p style="font-size:13px; color:#888; margin-top:16px;">Go to your dashboard → Find this booking → Click "Pay Now"</p>
        ';

        self::send_email(
            $m['user_email'],
            '💰 Price Ready: ' . ($m['flight_from'] ?? '') . ' → ' . ($m['flight_to'] ?? '') . ' | NPR ' . $price,
            $body
        );

        if (!empty($m['user_phone'])) {
            self::send_sms(
                $m['user_phone'],
                $m['site_name'] . ': Price for inquiry ' . ($m['booking_ref'] ?? '') .
                ' (' . ($m['flight_from'] ?? '') . '-' . ($m['flight_to'] ?? '') . '): NPR ' . $price .
                '. Valid till ' . ($validity ?: 'limited time') .
                '. Login to pay: ' . $m['dashboard_url']
            );
        }
    }

    // ══════════════════════════════════════════════════
    // 5. Receipt uploaded → Admin notification
    // ══════════════════════════════════════════════════
    public static function receipt_uploaded_to_admin($booking_id) {
        $m         = self::get_meta($booking_id);
        $admin_url = admin_url('post.php?post=' . $booking_id . '&action=edit');
        $price     = number_format((float)($m['ticket_price'] ?? 0));

        $body = '
        <h2>💳 Payment Receipt Uploaded!</h2>
        <p>A customer has uploaded their payment receipt. Please verify the payment and issue the ticket.</p>

        <div class="info-box">
            <table>
                <tr><td>Reference</td><td><strong>' . esc_html($m['booking_ref'] ?? '') . '</strong></td></tr>
                <tr><td>Customer</td><td>' . esc_html($m['passenger_name'] ?? '') . '</td></tr>
                <tr><td>Phone</td><td>' . esc_html($m['user_phone'] ?? '') . '</td></tr>
                <tr><td>Route</td><td>' . esc_html($m['flight_from'] ?? '') . ' → ' . esc_html($m['flight_to'] ?? '') . '</td></tr>
                <tr><td>Amount</td><td><strong>NPR ' . $price . '</strong></td></tr>
                <tr><td>Receipt At</td><td>' . esc_html($m['receipt_uploaded_at'] ?? '') . '</td></tr>
            </table>
        </div>

        <a href="' . esc_url($admin_url) . '" class="btn">⚡ Verify & Issue Ticket →</a>
        ';

        self::send_email(
            get_option('admin_email'),
            '⚡ RECEIPT: ' . ($m['booking_ref'] ?? '') . ' - NPR ' . $price . ' | ' . ($m['passenger_name'] ?? ''),
            $body
        );
    }

    // ══════════════════════════════════════════════════
    // 6. Receipt uploaded → Confirm to user
    // ══════════════════════════════════════════════════
    public static function receipt_confirmation_to_user($booking_id) {
        $m = self::get_meta($booking_id);

        $body = '
        <h2>Hi ' . esc_html($m['user_name']) . ',</h2>
        <p>We have received your payment receipt for booking <strong>' . esc_html($m['booking_ref'] ?? '') . '</strong>.</p>
        <p>Our team will verify the payment and issue your e-ticket shortly. You will be notified via email and SMS.</p>

        <div class="info-box">
            <table>
                <tr><td>Reference</td><td>' . esc_html($m['booking_ref'] ?? '') . '</td></tr>
                <tr><td>Route</td><td>' . esc_html($m['flight_from'] ?? '') . ' → ' . esc_html($m['flight_to'] ?? '') . '</td></tr>
                <tr><td>Amount Paid</td><td>NPR ' . number_format((float)($m['ticket_price'] ?? 0)) . '</td></tr>
            </table>
        </div>

        <a href="' . esc_url($m['dashboard_url']) . '" class="btn">Track Booking Status</a>
        ';

        self::send_email(
            $m['user_email'],
            'Payment Receipt Received - ' . ($m['booking_ref'] ?? ''),
            $body
        );

        if (!empty($m['user_phone'])) {
            self::send_sms(
                $m['user_phone'],
                $m['site_name'] . ': Payment receipt received for ' . ($m['booking_ref'] ?? '') .
                '. We are verifying. Your ticket will be issued shortly!'
            );
        }
    }

    // ══════════════════════════════════════════════════
    // 7. Ticket issued → User
    // ══════════════════════════════════════════════════
    public static function ticket_issued($booking_id) {
        $m          = self::get_meta($booking_id);
        $ticket_url = $m['ticket_url'] ?? '';

        $body = '
        <h2>🎉 Your Ticket is Ready, ' . esc_html($m['user_name']) . '!</h2>
        <p>Congratulations! Your e-ticket has been issued. Have a wonderful journey!</p>

        <div class="info-box">
            <table>
                <tr><td>Reference</td><td><strong>' . esc_html($m['booking_ref'] ?? '') . '</strong></td></tr>
                <tr><td>Route</td><td>' . esc_html($m['flight_from'] ?? '') . ' → ' . esc_html($m['flight_to'] ?? '') . '</td></tr>
                <tr><td>Date</td><td>' . esc_html($m['departure_date'] ?? '') . '</td></tr>
                <tr><td>Airline</td><td>' . esc_html($m['airline'] ?? '') . '</td></tr>
                <tr><td>Flight No</td><td>' . esc_html($m['flight_number'] ?? '') . '</td></tr>
                <tr><td>Departure</td><td>' . esc_html($m['dep_time'] ?? '') . '</td></tr>
                <tr><td>Arrival</td><td>' . esc_html($m['arr_time'] ?? '') . '</td></tr>
                <tr><td>Baggage</td><td>' . esc_html($m['baggage'] ?? '') . '</td></tr>
            </table>
        </div>

        ' . ($ticket_url ? '
        <div style="text-align:center; margin:24px 0;">
            <a href="' . esc_url($ticket_url) . '" class="btn" style="background:#27ae60;">
                📥 Download Your E-Ticket
            </a>
        </div>
        ' : '') . '

        <a href="' . esc_url($m['dashboard_url']) . '" class="btn">View in Dashboard</a>

        <p style="margin-top:24px; padding:16px; background:#e8f5e9; border-radius:8px; font-size:14px;">
            ✅ <strong>Reminder:</strong> Please carry a printed copy or screenshot of your ticket.
            Arrive at the airport at least 2 hours before departure.
        </p>
        ';

        self::send_email(
            $m['user_email'],
            '🎫 Your Ticket is Ready! ' . ($m['flight_from'] ?? '') . ' → ' . ($m['flight_to'] ?? '') . ' | ' . ($m['booking_ref'] ?? ''),
            $body
        );

        if (!empty($m['user_phone'])) {
            self::send_sms(
                $m['user_phone'],
                $m['site_name'] . ': 🎫 Your ticket ' . ($m['booking_ref'] ?? '') .
                ' is ready! ' . ($m['flight_from'] ?? '') . '-' . ($m['flight_to'] ?? '') .
                ' on ' . ($m['dep_time'] ?? '') .
                '. Download from: ' . $m['dashboard_url'] . ' Have a great journey! ✈️'
            );
        }
    }
}