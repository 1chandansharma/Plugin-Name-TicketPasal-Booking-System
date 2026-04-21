<?php if (!defined('ABSPATH')) exit; ?>

<div style="padding:15px;">
    <p style="background:#fff3cd; padding:10px; border-radius:5px; border-left:4px solid #ffc107;">
        ⚠️ Fill these details after checking your IATA ticketing software. 
        Saving will automatically send price notification to the customer.
    </p>
    
    <table class="form-table">
        <tr>
            <th>Airline Name</th>
            <td><input type="text" name="airline" class="regular-text" value="<?php echo esc_attr($meta['airline']); ?>" placeholder="e.g., Nepal Airlines, IndiGo"></td>
        </tr>
        <tr>
            <th>Flight Number</th>
            <td><input type="text" name="flight_number" class="regular-text" value="<?php echo esc_attr($meta['flight_number']); ?>" placeholder="e.g., RA202"></td>
        </tr>
        <tr>
            <th>Departure Time</th>
            <td><input type="text" name="departure_time" class="regular-text" value="<?php echo esc_attr($meta['departure_time']); ?>" placeholder="e.g., 10:30 AM KTM"></td>
        </tr>
        <tr>
            <th>Arrival Time</th>
            <td><input type="text" name="arrival_time" class="regular-text" value="<?php echo esc_attr($meta['arrival_time']); ?>" placeholder="e.g., 12:45 PM DEL"></td>
        </tr>
        <tr>
            <th>Total Ticket Price (NPR)</th>
            <td>
                <input type="number" name="ticket_price" class="regular-text" value="<?php echo esc_attr($meta['ticket_price']); ?>" placeholder="e.g., 25000">
                <p class="description">Include all taxes and fees</p>
            </td>
        </tr>
        <tr>
            <th>Price Breakdown</th>
            <td>
                <textarea name="price_breakdown" rows="3" class="large-text" placeholder="Base Fare: 20000&#10;Tax: 3000&#10;Fuel Surcharge: 2000"><?php echo esc_textarea($meta['price_breakdown']); ?></textarea>
            </td>
        </tr>
        <tr>
            <th>Price Valid Until</th>
            <td><input type="date" name="price_validity" value="<?php echo esc_attr($meta['price_validity']); ?>"></td>
        </tr>
        <tr>
            <th>Baggage Info</th>
            <td><input type="text" name="baggage_info" class="large-text" value="<?php echo esc_attr($meta['baggage_info']); ?>" placeholder="e.g., 23kg checked + 7kg cabin"></td>
        </tr>
        <tr>
            <th>Admin Notes (Internal)</th>
            <td><textarea name="admin_notes" rows="3" class="large-text" placeholder="Notes for your reference only"><?php echo esc_textarea($meta['admin_notes']); ?></textarea></td>
        </tr>
    </table>
    
    <p style="background:#d4edda; padding:10px; border-radius:5px; border-left:4px solid #28a745;">
        💡 After saving, change the <strong>Status to "Price Sent"</strong> in the side panel 
        to automatically notify the customer by email and SMS.
    </p>
</div>