(function($) {
    'use strict';

    // ═══ QUICK STATUS CHANGE FROM BOOKINGS LIST ═══════════
    window.tpsQuickStatus = function(select) {
        const bookingId = $(select).data('booking');
        const newStatus = $(select).val();
        const $select   = $(select);

        // Confirm for important status changes
        const confirmMessages = {
            ticket_issued: 'This will notify the customer their ticket is ready. Continue?',
            price_sent:    'This will send price details to the customer. Continue?',
            cancelled:     'Are you sure you want to cancel this booking?',
        };

        if (confirmMessages[newStatus]) {
            if (!confirm(confirmMessages[newStatus])) {
                // Reset select to previous value
                location.reload();
                return;
            }
        }

        $select.prop('disabled', true);
        $select.css('opacity', '.5');

        $.post(TPS_Admin.ajax_url, {
            action:     'tps_admin_update_status',
            booking_id: bookingId,
            status:     newStatus,
            nonce:      TPS_Admin.nonce,
        }, function(res) {
            if (res.success) {
                // Flash row green briefly
                const $row = $select.closest('tr');
                $row.css('background', '#d1fae5');
                setTimeout(() => {
                    $row.css('background', '');
                    location.reload();
                }, 800);
            } else {
                alert('Error: ' + (res.data?.message || 'Update failed.'));
                $select.prop('disabled', false);
                $select.css('opacity', '1');
            }
        }).fail(function() {
            alert('Network error. Please try again.');
            $select.prop('disabled', false);
            $select.css('opacity', '1');
        });
    };

    // ═══ TICKET UPLOAD FROM META BOX ══════════════════════
    $(document).on('click', '#tps_upload_ticket_btn', function() {
        const $btn      = $(this);
        const bookingId = $btn.data('booking');
        const fileInput = document.getElementById('tps_ticket_file');
        const $status   = $('#tps_ticket_status');

        if (!fileInput || !fileInput.files.length) {
            tpsAdminMsg($status, 'error', '⚠️ Please select a file first.');
            return;
        }

        const file = fileInput.files[0];

        // Validate file type
        const allowed = ['application/pdf', 'image/jpeg', 'image/png', 'image/jpg'];
        if (!allowed.includes(file.type)) {
            tpsAdminMsg($status, 'error', '⚠️ Only PDF, JPG, or PNG allowed.');
            return;
        }

        // Validate file size (10MB max for tickets)
        if (file.size > 10 * 1024 * 1024) {
            tpsAdminMsg($status, 'error', '⚠️ File too large. Max 10MB.');
            return;
        }

        $btn.prop('disabled', true).text('⏳ Uploading...');

        const fd = new FormData();
        fd.append('action',      'tps_admin_upload_ticket');
        fd.append('booking_id',  bookingId);
        fd.append('ticket_file', file);
        fd.append('nonce',       TPS_Admin.nonce);

        $.ajax({
            url:         TPS_Admin.ajax_url,
            type:        'POST',
            data:        fd,
            processData: false,
            contentType: false,
            success: function(res) {
                if (res.success) {
                    tpsAdminMsg($status, 'success',
                        '✅ ' + res.data.message + '<br>' +
                        '<a href="' + res.data.ticket_url + '" target="_blank">View Ticket →</a>'
                    );
                    $btn.text('✅ Ticket Uploaded!');

                    // Reload page after 2 seconds to reflect status change
                    setTimeout(() => location.reload(), 2000);
                } else {
                    tpsAdminMsg($status, 'error', '❌ ' + (res.data?.message || 'Upload failed.'));
                    $btn.prop('disabled', false).text('🎫 Upload & Issue Ticket');
                }
            },
            error: function() {
                tpsAdminMsg($status, 'error', '❌ Network error. Try again.');
                $btn.prop('disabled', false).text('🎫 Upload & Issue Ticket');
            }
        });
    });

    // ═══ MANUAL SEND NOTIFICATION ═════════════════════════
    window.tpsAdminSendNotification = function(bookingId, type) {
        const labels = {
            price:           'Send price details email+SMS to customer?',
            ticket:          'Notify customer that ticket is ready?',
            inquiry_confirm: 'Re-send inquiry confirmation to customer?',
        };

        if (!confirm(labels[type] || 'Send notification?')) return;

        $.post(TPS_Admin.ajax_url, {
            action:     'tps_admin_send_notification',
            booking_id: bookingId,
            type:       type,
            nonce:      TPS_Admin.nonce,
        }, function(res) {
            if (res.success) {
                tpsAdminAlert('✅ Notification sent successfully!', 'success');
            } else {
                tpsAdminAlert('❌ Failed to send notification.', 'error');
            }
        });
    };

    // ═══ FILE INPUT: Show selected filename ════════════════
    $(document).on('change', '#tps_ticket_file', function() {
        const file = this.files[0];
        if (!file) return;

        const size = (file.size / 1024).toFixed(1) + ' KB';
        const ext  = file.name.split('.').pop().toUpperCase();

        $('#tps_ticket_status').html(
            '<div style="padding:8px;background:#f0f9ff;border:1px solid #bae6fd;border-radius:6px;font-size:12px;margin-top:6px;color:#0369a1;">' +
            '📎 <strong>' + file.name + '</strong> (' + ext + ' · ' + size + ')' +
            '</div>'
        );
    });

    // ═══ HIGHLIGHT META BOXES ═════════════════════════════
    // Add visual indicator to the price meta box
    // to remind admin to fill it when status is inquiry_pending
    $(document).ready(function() {
        const $priceBox = $('#tps_price_upload');
        const $statusBox = $('#tps_booking_status');

        // Check current status from radio buttons
        const currentStatus = $statusBox.find('input[name=booking_status]:checked').val();

        if (currentStatus === 'inquiry_pending') {
            $priceBox.css({
                'border': '2px solid #f59e0b',
                'border-radius': '8px',
            });
            $priceBox.find('.inside').prepend(
                '<div style="background:#fffbeb;border:1px solid #fcd34d;padding:10px 14px;border-radius:6px;margin-bottom:12px;font-size:13px;color:#92400e;">' +
                '⚡ <strong>Action needed:</strong> Check your IATA software for this route and fill in the price details below.' +
                '</div>'
            );
        }

        if (currentStatus === 'receipt_uploaded') {
            // Highlight ticket upload box
            $('#tps_ticket_upload').css({
                'border': '2px solid #f97316',
                'border-radius': '8px',
            });
        }
    });

    // ═══ UTILITY FUNCTIONS ════════════════════════════════
    function tpsAdminMsg($container, type, html) {
        const bg    = type === 'success' ? '#d1fae5' : '#fee2e2';
        const color = type === 'success' ? '#065f46' : '#7f1d1d';
        const border= type === 'success' ? '#6ee7b7' : '#fca5a5';

        $container.html(
            '<div style="padding:10px;border-radius:6px;font-size:13px;margin-top:8px;' +
            'background:' + bg + ';color:' + color + ';border:1px solid ' + border + ';">' +
            html + '</div>'
        );
    }

    function tpsAdminAlert(message, type) {
        const $alert = $('<div>')
            .css({
                position: 'fixed',
                top: '60px',
                right: '20px',
                zIndex: 99999,
                padding: '14px 20px',
                borderRadius: '8px',
                fontSize: '14px',
                fontWeight: '600',
                boxShadow: '0 4px 20px rgba(0,0,0,.15)',
                background: type === 'success' ? '#059669' : '#dc2626',
                color: '#fff',
                maxWidth: '300px',
            })
            .html(message);

        $('body').append($alert);
        setTimeout(() => $alert.fadeOut(400, function() { $(this).remove(); }), 3000);
    }

})(jQuery);