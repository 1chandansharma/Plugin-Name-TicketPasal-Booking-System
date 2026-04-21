<?php
/**
 * admin/admin-single-booking.php
 *
 * NOTE: This file is for reference only.
 * The actual single booking management happens through
 * WordPress standard post edit screen with our meta boxes.
 *
 * Meta boxes are registered in ticketpasal-system.php:
 * - tps_inquiry_info       → Shows passenger & inquiry details (read only)
 * - tps_price_upload       → Admin fills price after checking IATA
 * - tps_payment_receipt    → Shows customer's payment receipt
 * - tps_ticket_upload      → Admin uploads final ticket PDF
 * - tps_booking_status     → Admin changes booking status
 */

if (!defined('ABSPATH')) exit;

// This page is not directly accessed.
// Go to: WP Admin → TP Bookings → Click "Manage" on any booking
// That takes you to: /wp-admin/post.php?post=ID&action=edit
// Which shows all our custom meta boxes.
?>