<?php
if (!defined('ABSPATH')) exit;

// ── Get filter values ──────────────────────────────────────
$current_status = isset($_GET['status'])
    ? sanitize_text_field($_GET['status'])
    : 'all';

$search = isset($_GET['search'])
    ? sanitize_text_field($_GET['search'])
    : '';

$paged    = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
$per_page = 15;

// ── All valid statuses ─────────────────────────────────────
$all_statuses = [
    'inquiry_pending'  => ['label' => 'Inquiry Pending',    'color' => '#f59e0b', 'icon' => '🔍'],
    'price_sent'       => ['label' => 'Price Sent',          'color' => '#3b82f6', 'icon' => '💰'],
    'payment_pending'  => ['label' => 'Payment Pending',     'color' => '#8b5cf6', 'icon' => '⏳'],
    'receipt_uploaded' => ['label' => 'Receipt Received',    'color' => '#f97316', 'icon' => '📤'],
    'confirmed'        => ['label' => 'Payment Confirmed',   'color' => '#10b981', 'icon' => '✅'],
    'ticket_issued'    => ['label' => 'Ticket Issued',       'color' => '#1a3c5e', 'icon' => '🎫'],
    'cancelled'        => ['label' => 'Cancelled',           'color' => '#ef4444', 'icon' => '❌'],
];

// ── Query bookings ─────────────────────────────────────────
$query_args = [
    'post_type'      => 'tps_booking',
    'posts_per_page' => $per_page,
    'paged'          => $paged,
    'orderby'        => 'date',
    'order'          => 'DESC',
    'post_status'    => array_keys($all_statuses),
];

// Filter by status
if ($current_status !== 'all') {
    $query_args['post_status'] = [$current_status];
}

// Search by reference, name, email
if (!empty($search)) {
    $query_args['meta_query'] = [
        'relation' => 'OR',
        [
            'key'     => 'booking_ref',
            'value'   => $search,
            'compare' => 'LIKE',
        ],
        [
            'key'     => 'passenger_name',
            'value'   => $search,
            'compare' => 'LIKE',
        ],
        [
            'key'     => 'passenger_email',
            'value'   => $search,
            'compare' => 'LIKE',
        ],
        [
            'key'     => 'passenger_phone',
            'value'   => $search,
            'compare' => 'LIKE',
        ],
        [
            'key'     => 'flight_from',
            'value'   => $search,
            'compare' => 'LIKE',
        ],
        [
            'key'     => 'flight_to',
            'value'   => $search,
            'compare' => 'LIKE',
        ],
    ];
}

$query         = new WP_Query($query_args);
$bookings      = $query->posts;
$total_pages   = $query->max_num_pages;
$total_found   = $query->found_posts;

// ── Count per status for badges ────────────────────────────
$status_counts = [];
foreach (array_keys($all_statuses) as $s) {
    $c = new WP_Query([
        'post_type'      => 'tps_booking',
        'post_status'    => [$s],
        'posts_per_page' => -1,
        'fields'         => 'ids',
    ]);
    $status_counts[$s] = $c->found_posts;
    wp_reset_postdata();
}

$total_all = array_sum($status_counts);

// ── Base URL for filters ───────────────────────────────────
$base_url = admin_url('admin.php?page=tps-bookings');
?>

<div class="wrap tps-admin-wrap">

    <!-- ══ PAGE HEADER ══════════════════════════════════════ -->
    <div class="tps-admin-header">
        <div class="tps-admin-header-left">
            <h1>✈️ Flight Bookings</h1>
            <p>Manage all customer flight inquiries and bookings</p>
        </div>
        <div class="tps-admin-header-right">
            <a href="<?php echo esc_url($base_url); ?>" class="tps-refresh-btn" title="Refresh">
                🔄 Refresh
            </a>
        </div>
    </div>

    <!-- ══ STAT CARDS ═══════════════════════════════════════ -->
    <div class="tps-admin-stats">

        <!-- Total -->
        <div class="tps-admin-stat" style="border-top-color:#1a3c5e;">
            <span class="tps-admin-stat-num"><?php echo $total_all; ?></span>
            <span class="tps-admin-stat-lbl">Total Bookings</span>
        </div>

        <!-- Needs Attention: receipt_uploaded -->
        <div class="tps-admin-stat" style="border-top-color:#f97316;">
            <span class="tps-admin-stat-num"
                  style="color:#f97316;">
                <?php echo $status_counts['receipt_uploaded'] ?? 0; ?>
            </span>
            <span class="tps-admin-stat-lbl">⚡ Receipt Waiting</span>
        </div>

        <!-- Pending inquiry -->
        <div class="tps-admin-stat" style="border-top-color:#f59e0b;">
            <span class="tps-admin-stat-num" style="color:#f59e0b;">
                <?php echo $status_counts['inquiry_pending'] ?? 0; ?>
            </span>
            <span class="tps-admin-stat-lbl">🔍 New Inquiries</span>
        </div>

        <!-- Ticket issued -->
        <div class="tps-admin-stat" style="border-top-color:#10b981;">
            <span class="tps-admin-stat-num" style="color:#10b981;">
                <?php echo $status_counts['ticket_issued'] ?? 0; ?>
            </span>
            <span class="tps-admin-stat-lbl">🎫 Tickets Issued</span>
        </div>

    </div>

    <!-- ══ ALERT: Receipts waiting ══════════════════════════ -->
    <?php if (($status_counts['receipt_uploaded'] ?? 0) > 0): ?>
    <div class="tps-alert-banner">
        <span>
            ⚡ <strong><?php echo $status_counts['receipt_uploaded']; ?> booking(s)</strong>
            have payment receipts waiting for your verification!
        </span>
        <a href="<?php echo esc_url(add_query_arg('status', 'receipt_uploaded', $base_url)); ?>">
            View Now →
        </a>
    </div>
    <?php endif; ?>

    <!-- ══ SEARCH BAR ════════════════════════════════════════ -->
    <div class="tps-search-bar">
        <form method="get" action="<?php echo esc_url($base_url); ?>">
            <input type="hidden" name="page" value="tps-bookings">
            <?php if ($current_status !== 'all'): ?>
            <input type="hidden" name="status" value="<?php echo esc_attr($current_status); ?>">
            <?php endif; ?>
            <div class="tps-search-inner">
                <input type="text"
                       name="search"
                       value="<?php echo esc_attr($search); ?>"
                       placeholder="🔍 Search by reference, name, email, phone, route...">
                <button type="submit">Search</button>
                <?php if (!empty($search)): ?>
                <a href="<?php echo esc_url($base_url); ?>">✕ Clear</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- ══ STATUS FILTER TABS ════════════════════════════════ -->
    <div class="tps-status-tabs">
        <a href="<?php echo esc_url($base_url); ?>"
           class="tps-status-tab <?php echo $current_status === 'all' ? 'active' : ''; ?>">
            All
            <span class="tps-tab-count"><?php echo $total_all; ?></span>
        </a>
        <?php foreach ($all_statuses as $slug => $info): ?>
        <a href="<?php echo esc_url(add_query_arg('status', $slug, $base_url)); ?>"
           class="tps-status-tab <?php echo $current_status === $slug ? 'active' : ''; ?>"
           style="<?php echo $current_status === $slug ? '--tab-color:' . $info['color'] . ';' : ''; ?>">
            <?php echo $info['icon']; ?> <?php echo $info['label']; ?>
            <?php if (!empty($status_counts[$slug])): ?>
            <span class="tps-tab-count"
                  style="background:<?php echo $info['color']; ?>15;color:<?php echo $info['color']; ?>;">
                <?php echo $status_counts[$slug]; ?>
            </span>
            <?php endif; ?>
        </a>
        <?php endforeach; ?>
    </div>

    <!-- ══ RESULTS INFO ══════════════════════════════════════ -->
    <?php if (!empty($bookings)): ?>
    <div class="tps-results-info">
        Showing <?php echo count($bookings); ?> of <?php echo $total_found; ?> booking(s)
        <?php if (!empty($search)): ?>
        for "<strong><?php echo esc_html($search); ?></strong>"
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- ══ BOOKINGS TABLE ════════════════════════════════════ -->
    <?php if (empty($bookings)): ?>

    <div class="tps-no-results">
        <div class="tps-no-results-icon">✈️</div>
        <h3>No bookings found</h3>
        <p>
            <?php if (!empty($search)): ?>
                No results for "<?php echo esc_html($search); ?>".
                <a href="<?php echo esc_url($base_url); ?>">Clear search</a>
            <?php else: ?>
                No bookings in this category yet.
            <?php endif; ?>
        </p>
    </div>

    <?php else: ?>

    <div class="tps-table-wrap">
        <table class="tps-bookings-table">
            <thead>
                <tr>
                    <th>Reference</th>
                    <th>Passenger</th>
                    <th>Route</th>
                    <th>Date</th>
                    <th>Pax</th>
                    <th>Price</th>
                    <th>Status</th>
                    <th>Submitted</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($bookings as $booking):
                    $bid     = $booking->ID;
                    $status  = get_post_meta($bid, 'booking_status', true) ?: 'inquiry_pending';
                    $cfg     = $all_statuses[$status] ?? ['label' => $status, 'color' => '#999', 'icon' => '📋'];

                    $ref     = get_post_meta($bid, 'booking_ref',      true);
                    $from    = get_post_meta($bid, 'flight_from',       true);
                    $to      = get_post_meta($bid, 'flight_to',         true);
                    $date    = get_post_meta($bid, 'departure_date',    true);
                    $adults  = get_post_meta($bid, 'adults',            true) ?: 1;
                    $children= get_post_meta($bid, 'children',          true) ?: 0;
                    $infants = get_post_meta($bid, 'infants',           true) ?: 0;
                    $price   = get_post_meta($bid, 'ticket_price',      true);
                    $pname   = get_post_meta($bid, 'passenger_name',    true);
                    $pemail  = get_post_meta($bid, 'passenger_email',   true);
                    $pphone  = get_post_meta($bid, 'passenger_phone',   true);
                    $receipt = get_post_meta($bid, 'receipt_url',       true);
                    $ticket  = get_post_meta($bid, 'ticket_url',        true);

                    $created    = get_the_date('d M Y', $bid);
                    $created_t  = get_the_date('g:i a', $bid);
                    $edit_url   = get_edit_post_link($bid);

                    // Highlight rows needing attention
                    $row_class = '';
                    if ($status === 'receipt_uploaded') $row_class = 'tps-row-urgent';
                    if ($status === 'inquiry_pending')  $row_class = 'tps-row-new';
                ?>
                <tr class="tps-booking-row <?php echo $row_class; ?>" data-id="<?php echo $bid; ?>">

                    <!-- Reference -->
                    <td>
                        <span class="tps-ref-code"><?php echo esc_html($ref); ?></span>
                        <div class="tps-row-id">#<?php echo $bid; ?></div>
                    </td>

                    <!-- Passenger Info -->
                    <td>
                        <div class="tps-passenger-name"><?php echo esc_html($pname); ?></div>
                        <div class="tps-passenger-contact">
                            <span>📧 <?php echo esc_html($pemail); ?></span>
                            <?php if ($pphone): ?>
                            <span>📱 <?php echo esc_html($pphone); ?></span>
                            <?php endif; ?>
                        </div>
                    </td>

                    <!-- Route -->
                    <td>
                        <div class="tps-route-display">
                            <strong><?php echo esc_html($from); ?></strong>
                            <span class="tps-arrow">→</span>
                            <strong><?php echo esc_html($to); ?></strong>
                        </div>
                    </td>

                    <!-- Date -->
                    <td>
                        <div class="tps-date-display">
                            📅 <?php echo esc_html($date); ?>
                        </div>
                    </td>

                    <!-- Passengers -->
                    <td>
                        <span class="tps-pax-info">
                            <?php echo esc_html($adults); ?>A
                            <?php echo $children > 0 ? ' ' . $children . 'C' : ''; ?>
                            <?php echo $infants  > 0 ? ' ' . $infants  . 'I' : ''; ?>
                        </span>
                    </td>

                    <!-- Price -->
                    <td>
                        <?php if ($price): ?>
                        <span class="tps-price-display">
                            NPR <?php echo number_format($price); ?>
                        </span>
                        <?php else: ?>
                        <span class="tps-no-price">—</span>
                        <?php endif; ?>
                    </td>

                    <!-- Status -->
                    <td>
                        <span class="tps-status-badge"
                              style="background:<?php echo $cfg['color']; ?>18;
                                     color:<?php echo $cfg['color']; ?>;
                                     border:1px solid <?php echo $cfg['color']; ?>40;">
                            <?php echo $cfg['icon']; ?> <?php echo $cfg['label']; ?>
                        </span>
                        <?php if ($status === 'receipt_uploaded'): ?>
                        <div style="font-size:11px; color:#f97316; font-weight:600; margin-top:3px;">
                            ⚡ Needs your action!
                        </div>
                        <?php endif; ?>
                    </td>

                    <!-- Submitted -->
                    <td>
                        <div class="tps-date-display">
                            <?php echo $created; ?>
                            <small><?php echo $created_t; ?></small>
                        </div>
                    </td>

                    <!-- Actions -->
                    <td>
                        <div class="tps-row-actions">
                            <a href="<?php echo esc_url($edit_url); ?>"
                               class="tps-action-btn tps-btn-manage">
                                ✏️ Manage
                            </a>

                            <?php if ($receipt): ?>
                            <a href="<?php echo esc_url($receipt); ?>"
                               target="_blank"
                               class="tps-action-btn tps-btn-receipt">
                                📄 Receipt
                            </a>
                            <?php endif; ?>

                            <?php if ($ticket): ?>
                            <a href="<?php echo esc_url($ticket); ?>"
                               target="_blank"
                               class="tps-action-btn tps-btn-ticket">
                                🎫 Ticket
                            </a>
                            <?php endif; ?>

                            <!-- Quick Status Change -->
                            <div class="tps-quick-status" id="qstatus-<?php echo $bid; ?>">
                                <select class="tps-status-select"
                                        data-booking="<?php echo $bid; ?>"
                                        onchange="tpsQuickStatus(this)">
                                    <?php foreach ($all_statuses as $s_slug => $s_info): ?>
                                    <option value="<?php echo $s_slug; ?>"
                                            <?php selected($status, $s_slug); ?>>
                                        <?php echo $s_info['icon']; ?> <?php echo $s_info['label']; ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </td>

                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- ══ PAGINATION ═══════════════════════════════════════ -->
    <?php if ($total_pages > 1): ?>
    <div class="tps-pagination">
        <?php
        $page_links = paginate_links([
            'base'      => add_query_arg('paged', '%#%'),
            'format'    => '',
            'current'   => $paged,
            'total'     => $total_pages,
            'prev_text' => '← Prev',
            'next_text' => 'Next →',
            'type'      => 'array',
        ]);

        if ($page_links) {
            foreach ($page_links as $link) {
                echo '<span class="tps-page-item">' . $link . '</span>';
            }
        }
        ?>
    </div>
    <?php endif; ?>

    <?php endif; // end if bookings ?>

</div><!-- .tps-admin-wrap -->


<!-- ══════════════════════════════════════════════════════════
     INLINE ADMIN CSS (only for this page)
══════════════════════════════════════════════════════════════ -->
<style>
/* ── Wrap & Header ─────────────────────────────────────── */
.tps-admin-wrap { max-width: 1400px; }

.tps-admin-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin: 20px 0 16px;
    flex-wrap: wrap;
    gap: 10px;
}
.tps-admin-header h1 { margin: 0 0 4px; font-size: 22px; color: #1a3c5e; }
.tps-admin-header p  { margin: 0; color: #666; font-size: 13px; }

.tps-refresh-btn {
    padding: 8px 16px;
    background: #f0f0f0;
    border-radius: 6px;
    text-decoration: none;
    color: #333;
    font-size: 13px;
    transition: background .2s;
}
.tps-refresh-btn:hover { background: #e0e0e0; color: #333; }

/* ── Stats ─────────────────────────────────────────────── */
.tps-admin-stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 14px;
    margin-bottom: 18px;
}

.tps-admin-stat {
    background: #fff;
    border-radius: 10px;
    border-top: 4px solid #1a3c5e;
    padding: 16px 18px;
    box-shadow: 0 2px 8px rgba(0,0,0,.07);
    text-align: center;
}
.tps-admin-stat-num {
    display: block;
    font-size: 28px;
    font-weight: 700;
    color: #1a3c5e;
    line-height: 1.2;
}
.tps-admin-stat-lbl {
    font-size: 12px;
    color: #777;
    margin-top: 3px;
    display: block;
}

/* ── Alert Banner ──────────────────────────────────────── */
.tps-alert-banner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    background: linear-gradient(135deg, #fff7ed, #ffedd5);
    border: 1px solid #fdba74;
    border-left: 5px solid #f97316;
    border-radius: 8px;
    padding: 12px 18px;
    margin-bottom: 16px;
    font-size: 14px;
    color: #7c2d12;
    flex-wrap: wrap;
    gap: 8px;
}
.tps-alert-banner a {
    color: #ea580c;
    font-weight: 700;
    text-decoration: none;
}
.tps-alert-banner a:hover { text-decoration: underline; }

/* ── Search Bar ────────────────────────────────────────── */
.tps-search-bar {
    margin-bottom: 14px;
}
.tps-search-inner {
    display: flex;
    gap: 8px;
    align-items: center;
    flex-wrap: wrap;
}
.tps-search-inner input[type=text] {
    flex: 1;
    min-width: 200px;
    padding: 9px 14px;
    border: 1.5px solid #ddd;
    border-radius: 7px;
    font-size: 14px;
}
.tps-search-inner input:focus {
    outline: none;
    border-color: #1a3c5e;
    box-shadow: 0 0 0 3px rgba(26,60,94,.08);
}
.tps-search-inner button {
    padding: 9px 20px;
    background: #1a3c5e;
    color: #fff;
    border: none;
    border-radius: 7px;
    font-size: 14px;
    cursor: pointer;
    font-weight: 600;
}
.tps-search-inner a {
    color: #888;
    font-size: 13px;
    text-decoration: none;
}
.tps-search-inner a:hover { color: #e74c3c; }

/* ── Status Tabs ───────────────────────────────────────── */
.tps-status-tabs {
    display: flex;
    gap: 4px;
    flex-wrap: wrap;
    border-bottom: 2px solid #e5e7eb;
    margin-bottom: 16px;
    padding-bottom: 0;
}

.tps-status-tab {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 9px 14px;
    font-size: 13px;
    color: #555;
    text-decoration: none;
    border-radius: 7px 7px 0 0;
    border-bottom: 3px solid transparent;
    margin-bottom: -2px;
    transition: all .2s;
    white-space: nowrap;
}
.tps-status-tab:hover { color: #1a3c5e; background: #f8fafc; }
.tps-status-tab.active {
    color: #1a3c5e;
    background: #fff;
    border-bottom-color: #1a3c5e;
    font-weight: 700;
}

.tps-tab-count {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: #f0f0f0;
    color: #555;
    border-radius: 10px;
    padding: 1px 7px;
    font-size: 11px;
    font-weight: 700;
    min-width: 20px;
}

/* ── Results Info ──────────────────────────────────────── */
.tps-results-info {
    font-size: 13px;
    color: #888;
    margin-bottom: 10px;
}

/* ── Table ─────────────────────────────────────────────── */
.tps-table-wrap {
    background: #fff;
    border-radius: 10px;
    box-shadow: 0 2px 12px rgba(0,0,0,.07);
    overflow: hidden;
    overflow-x: auto;
}

.tps-bookings-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
}

.tps-bookings-table thead tr {
    background: #1a3c5e;
    color: #fff;
}
.tps-bookings-table thead th {
    padding: 13px 14px;
    text-align: left;
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: .4px;
    white-space: nowrap;
}

.tps-booking-row {
    border-bottom: 1px solid #f3f4f6;
    transition: background .15s;
}
.tps-booking-row:hover { background: #f8fafc; }
.tps-booking-row:last-child { border-bottom: none; }

.tps-booking-row td {
    padding: 12px 14px;
    vertical-align: middle;
}

/* Row highlight states */
.tps-row-urgent { background: #fff7ed !important; }
.tps-row-urgent:hover { background: #ffedd5 !important; }
.tps-row-new { background: #eff6ff !important; }
.tps-row-new:hover { background: #dbeafe !important; }

/* Cell content styles */
.tps-ref-code {
    font-weight: 700;
    color: #1a3c5e;
    font-family: monospace;
    font-size: 13px;
    background: #dbeafe;
    padding: 3px 8px;
    border-radius: 4px;
}
.tps-row-id { font-size: 11px; color: #aaa; margin-top: 3px; }

.tps-passenger-name { font-weight: 600; color: #111; }
.tps-passenger-contact {
    display: flex;
    flex-direction: column;
    gap: 2px;
    font-size: 11px;
    color: #666;
    margin-top: 3px;
}

.tps-route-display {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 14px;
}
.tps-route-display strong { color: #1a3c5e; }
.tps-arrow { color: #94a3b8; }

.tps-date-display { font-size: 13px; }
.tps-date-display small { display: block; color: #aaa; font-size: 11px; margin-top: 2px; }

.tps-pax-info {
    font-size: 13px;
    font-weight: 600;
    color: #374151;
}

.tps-price-display {
    font-weight: 700;
    color: #059669;
    font-size: 13px;
}
.tps-no-price { color: #d1d5db; }

.tps-status-badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
    white-space: nowrap;
}

/* ── Row Actions ───────────────────────────────────────── */
.tps-row-actions {
    display: flex;
    flex-direction: column;
    gap: 5px;
    min-width: 120px;
}

.tps-action-btn {
    display: block;
    padding: 5px 10px;
    border-radius: 5px;
    text-decoration: none;
    font-size: 12px;
    font-weight: 600;
    text-align: center;
    transition: opacity .2s;
}
.tps-action-btn:hover { opacity: .8; }

.tps-btn-manage { background: #1a3c5e; color: #fff; }
.tps-btn-receipt { background: #f97316; color: #fff; }
.tps-btn-ticket  { background: #059669; color: #fff; }

.tps-status-select {
    width: 100%;
    padding: 4px 6px;
    border: 1.5px solid #e5e7eb;
    border-radius: 5px;
    font-size: 11px;
    cursor: pointer;
    background: #f9fafb;
    color: #374151;
}
.tps-status-select:focus { outline: none; border-color: #1a3c5e; }

/* ── No Results ────────────────────────────────────────── */
.tps-no-results {
    text-align: center;
    padding: 60px 20px;
    background: #fff;
    border-radius: 10px;
    box-shadow: 0 2px 8px rgba(0,0,0,.07);
}
.tps-no-results-icon { font-size: 52px; margin-bottom: 14px; }
.tps-no-results h3 { color: #374151; margin-bottom: 8px; }
.tps-no-results p  { color: #9ca3af; font-size: 14px; }
.tps-no-results a  { color: #1a3c5e; }

/* ── Pagination ────────────────────────────────────────── */
.tps-pagination {
    display: flex;
    justify-content: center;
    gap: 6px;
    margin-top: 20px;
    flex-wrap: wrap;
}
.tps-page-item .page-numbers {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 36px;
    height: 36px;
    border: 1.5px solid #e5e7eb;
    border-radius: 7px;
    text-decoration: none;
    color: #374151;
    font-size: 13px;
    transition: all .2s;
}
.tps-page-item .page-numbers:hover { border-color: #1a3c5e; color: #1a3c5e; }
.tps-page-item .page-numbers.current {
    background: #1a3c5e;
    border-color: #1a3c5e;
    color: #fff;
}
.tps-page-item .page-numbers.dots { border: none; }

/* ── Responsive ────────────────────────────────────────── */
@media (max-width: 1024px) { .tps-admin-stats { grid-template-columns: repeat(2,1fr); } }
@media (max-width: 600px)  { .tps-admin-stats { grid-template-columns: 1fr 1fr; } }
</style>