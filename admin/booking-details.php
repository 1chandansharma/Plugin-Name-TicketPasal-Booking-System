<?php
/**
 * meta-boxes/booking-details.php
 * Shows inquiry details - READ ONLY for admin reference
 */
if (!defined('ABSPATH')) exit;
?>

<div class="tps-meta-readonly">
    <p class="tps-meta-note">
        📋 This information was submitted by the customer. Read only.
    </p>

    <div class="tps-meta-grid">

        <div class="tps-meta-group tps-meta-full">
            <h4>🔖 Booking Reference</h4>
            <div class="tps-meta-value tps-ref-big">
                <?php echo esc_html(get_post_meta($post->ID, 'booking_ref', true)); ?>
            </div>
        </div>

        <div class="tps-meta-group">
            <h4>👤 Passenger Name</h4>
            <div class="tps-meta-value">
                <?php echo esc_html(get_post_meta($post->ID, 'passenger_name', true)); ?>
            </div>
        </div>

        <div class="tps-meta-group">
            <h4>📧 Email</h4>
            <div class="tps-meta-value">
                <a href="mailto:<?php echo esc_attr(get_post_meta($post->ID, 'passenger_email', true)); ?>">
                    <?php echo esc_html(get_post_meta($post->ID, 'passenger_email', true)); ?>
                </a>
            </div>
        </div>

        <div class="tps-meta-group">
            <h4>📱 Phone</h4>
            <div class="tps-meta-value">
                <a href="tel:<?php echo esc_attr(get_post_meta($post->ID, 'passenger_phone', true)); ?>">
                    <?php echo esc_html(get_post_meta($post->ID, 'passenger_phone', true) ?: '—'); ?>
                </a>
            </div>
        </div>

        <div class="tps-meta-group">
            <h4>🛫 From</h4>
            <div class="tps-meta-value tps-route-from">
                <?php echo esc_html(get_post_meta($post->ID, 'flight_from', true)); ?>
            </div>
        </div>

        <div class="tps-meta-group">
            <h4>🛬 To</h4>
            <div class="tps-meta-value tps-route-to">
                <?php echo esc_html(get_post_meta($post->ID, 'flight_to', true)); ?>
            </div>
        </div>

        <div class="tps-meta-group">
            <h4>📅 Departure Date</h4>
            <div class="tps-meta-value">
                <?php echo esc_html(get_post_meta($post->ID, 'departure_date', true)); ?>
            </div>
        </div>

        <div class="tps-meta-group">
            <h4>🔄 Trip Type</h4>
            <div class="tps-meta-value">
                <?php
                $type = get_post_meta($post->ID, 'trip_type', true);
                $types = [
                    'one_way'    => '➡️ One Way',
                    'round_trip' => '🔄 Round Trip',
                    'multi_city' => '🗺️ Multi City',
                ];
                echo esc_html($types[$type] ?? $type);
                ?>
            </div>
        </div>

        <?php $return = get_post_meta($post->ID, 'return_date', true); ?>
        <?php if ($return): ?>
        <div class="tps-meta-group">
            <h4>📅 Return Date</h4>
            <div class="tps-meta-value"><?php echo esc_html($return); ?></div>
        </div>
        <?php endif; ?>

        <div class="tps-meta-group">
            <h4>👥 Passengers</h4>
            <div class="tps-meta-value">
                <?php
                $adults   = get_post_meta($post->ID, 'adults', true) ?: 1;
                $children = get_post_meta($post->ID, 'children', true) ?: 0;
                $infants  = get_post_meta($post->ID, 'infants', true) ?: 0;
                echo $adults . ' Adult(s)';
                if ($children > 0) echo ', ' . $children . ' Child(ren)';
                if ($infants  > 0) echo ', ' . $infants  . ' Infant(s)';
                ?>
            </div>
        </div>

        <div class="tps-meta-group">
            <h4>💺 Travel Class</h4>
            <div class="tps-meta-value">
                <?php echo esc_html(get_post_meta($post->ID, 'travel_class', true)); ?>
            </div>
        </div>

        <div class="tps-meta-group">
            <h4>🕐 Submitted At</h4>
            <div class="tps-meta-value">
                <?php echo esc_html(get_post_meta($post->ID, 'submitted_at', true)); ?>
            </div>
        </div>

        <?php $notes = get_post_meta($post->ID, 'passenger_notes', true); ?>
        <?php if ($notes): ?>
        <div class="tps-meta-group tps-meta-full">
            <h4>📝 Customer Notes</h4>
            <div class="tps-meta-value tps-notes-box">
                <?php echo nl2br(esc_html($notes)); ?>
            </div>
        </div>
        <?php endif; ?>

    </div>
</div>

<style>
.tps-meta-readonly { padding: 4px; }

.tps-meta-note {
    background: #eff6ff;
    border-left: 4px solid #3b82f6;
    padding: 10px 14px;
    border-radius: 0 6px 6px 0;
    font-size: 13px;
    color: #1e40af;
    margin-bottom: 16px;
}

.tps-meta-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 14px;
}

.tps-meta-group { background: #f8fafc; border-radius: 8px; padding: 12px 14px; }
.tps-meta-full  { grid-column: 1 / -1; }

.tps-meta-group h4 {
    margin: 0 0 5px;
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: .5px;
    color: #64748b;
    font-weight: 600;
}

.tps-meta-value {
    font-size: 15px;
    font-weight: 600;
    color: #111;
}
.tps-meta-value a { color: #1a3c5e; text-decoration: none; }
.tps-meta-value a:hover { text-decoration: underline; }

.tps-ref-big {
    font-size: 20px;
    font-family: monospace;
    color: #1a3c5e;
    background: #dbeafe;
    padding: 6px 14px;
    border-radius: 6px;
    display: inline-block;
}

.tps-route-from { color: #059669; }
.tps-route-to   { color: #dc2626; }

.tps-notes-box {
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 6px;
    padding: 10px;
    font-size: 14px;
    font-weight: normal;
    color: #374151;
}
</style>