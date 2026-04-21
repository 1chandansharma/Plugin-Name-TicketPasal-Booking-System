(function($) {
    'use strict';
    
    // ═══ LOGIN FORM ═══════════════════════════════════════════
    $(document).on('submit', '#tps-login-form', function(e) {
        e.preventDefault();
        const $form = $(this);
        tpsFormSubmit($form, '#tps-login-msg', function(res) {
            tpsMsg('#tps-login-msg', 'success', '✅ ' + res.message);
            setTimeout(() => {
                const redirect = $form.find('[name=redirect_to]').val() || res.redirect;
                window.location.href = redirect;
            }, 800);
        });
    });
    
    // ═══ REGISTER FORM ════════════════════════════════════════
    $(document).on('submit', '#tps-register-form', function(e) {
        e.preventDefault();
        const pw  = $(this).find('[name=password]').val();
        const cpw = $(this).find('[name=confirm_password]').val();
        if (pw !== cpw) {
            tpsMsg('#tps-register-msg', 'error', '❌ Passwords do not match.');
            return;
        }
        tpsFormSubmit($(this), '#tps-register-msg', function(res) {
            tpsMsg('#tps-register-msg', 'success', '✅ ' + res.message);
            setTimeout(() => window.location.href = res.redirect, 900);
        });
    });
    
    // ═══ PROFILE FORM ═════════════════════════════════════════
    $(document).on('submit', '#tps-profile-form', function(e) {
        e.preventDefault();
        tpsFormSubmit($(this), '#tps-profile-msg', function(res) {
            tpsMsg('#tps-profile-msg', 'success', '✅ ' + res.message);
        });
    });
    
    // ═══ FILTER BOOKINGS ══════════════════════════════════════
    $(document).on('click', '.tps-filter', function() {
        $('.tps-filter').removeClass('active');
        $(this).addClass('active');
    
        const filter = $(this).data('filter');
        if (filter === 'all') {
            $('.tps-bcard').fadeIn(200);
        } else {
            $('.tps-bcard').hide();
            $('.tps-bcard[data-status="' + filter + '"]').fadeIn(200);
        }
    });
    
    // ═══ OPEN BOOKING DETAIL MODAL ════════════════════════════
    window.tpsOpenDetail = function(bookingId) {
        $('#tps-detail-content').html('<div class="tps-loading">⏳ Loading...</div>');
        $('#tps-detail-modal').fadeIn(250);
    
        $.post(TPS.ajax_url, {
            action: 'tps_get_booking',
            booking_id: bookingId,
            nonce: TPS.nonce
        }, function(res) {
            if (res.success) {
                renderBookingDetail(res.data.booking);
            } else {
                $('#tps-detail-content').html('<p>Could not load booking.</p>');
            }
        });
    };
    
    function renderBookingDetail(b) {
        const statusMap = {
            inquiry_pending:  { label: '🔍 Pending Review',    color: '#f59e0b' },
            price_sent:       { label: '💰 Price Available',   color: '#3b82f6' },
            payment_pending:  { label: '⏳ Awaiting Payment',  color: '#8b5cf6' },
            receipt_uploaded: { label: '📤 Receipt Submitted', color: '#f97316' },
            confirmed:        { label: '✅ Payment Confirmed', color: '#10b981' },
            ticket_issued:    { label: '🎫 Ticket Issued',     color: '#1a3c5e' },
            cancelled:        { label: '❌ Cancelled',          color: '#ef4444' },
        };
        const st = statusMap[b.booking_status] || { label: b.booking_status, color: '#666' };
    
        // Build timeline
        const steps = [
            { key: 'inquiry_pending',  label: 'Inquiry Submitted' },
            { key: 'price_sent',       label: 'Price Sent' },
            { key: 'payment_pending',  label: 'Payment Initiated' },
            { key: 'receipt_uploaded', label: 'Receipt Submitted' },
            { key: 'confirmed',        label: 'Payment Confirmed' },
            { key: 'ticket_issued',    label: 'Ticket Issued' },
        ];
        const order  = Object.keys(statusMap);
        const curIdx = order.indexOf(b.booking_status);
    
        let timeline = steps.map((s, i) => {
            const sIdx = order.indexOf(s.key);
            const done = sIdx <= curIdx && b.booking_status !== 'cancelled';
            const cur  = sIdx === curIdx;
            return `<div style="display:flex;align-items:center;gap:10px;margin-bottom:8px;">
                <div style="width:26px;height:26px;border-radius:50%;display:flex;align-items:center;justify-content:center;
                    font-size:12px;font-weight:700;flex-shrink:0;
                    background:${done ? '#10b981' : '#e5e7eb'};
                    color:${done ? '#fff' : '#999'};">
                    ${done ? '✓' : (i + 1)}
                </div>
                <span style="font-size:13px;font-weight:${cur ? '700' : '400'};
                    color:${done ? '#065f46' : '#999'};">${s.label}</span>
            </div>`;
        }).join('');
    
        let actionBtn = '';
        if (['price_sent','payment_pending'].includes(b.booking_status) && b.ticket_price) {
            actionBtn = `<button class="tps-btn-primary" style="margin-top:12px;width:100%;"
                onclick="tpsCloseDetail();tpsOpenPayment(${b.booking_id},'${b.booking_ref}','${parseInt(b.ticket_price).toLocaleString()}')">
                💳 Proceed to Payment
            </button>`;
        }
        if (b.booking_status === 'ticket_issued' && b.ticket_url) {
            actionBtn = `<a href="${b.ticket_url}" target="_blank"
                class="tps-btn-download" style="display:block;text-align:center;margin-top:12px;padding:12px;">
                📥 Download E-Ticket
            </a>`;
        }
    
        const priceBlock = b.ticket_price ? `
            <div style="background:linear-gradient(135deg,#059669,#10b981);color:#fff;border-radius:10px;padding:16px;text-align:center;margin:14px 0;">
                <div style="font-size:13px;opacity:.85;">Total Price</div>
                <div style="font-size:28px;font-weight:700;">NPR ${parseInt(b.ticket_price).toLocaleString()}</div>
                ${b.price_validity ? '<div style="font-size:12px;opacity:.8;margin-top:4px;">Valid until: ' + b.price_validity + '</div>' : ''}
            </div>` : '';
    
        const html = `
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;flex-wrap:wrap;gap:8px;">
                <div>
                    <span style="background:#dbeafe;color:#1e3a8a;padding:3px 12px;border-radius:20px;font-size:12px;font-weight:700;">
                        ${b.booking_ref}
                    </span>
                </div>
                <span style="background:${st.color}18;color:${st.color};border:1px solid ${st.color}40;
                    padding:4px 12px;border-radius:20px;font-size:12px;font-weight:600;">${st.label}</span>
            </div>
    
            <div style="display:flex;align-items:center;gap:12px;padding:16px;background:#f8fafc;border-radius:10px;margin-bottom:16px;">
                <div style="text-align:center;flex:1;">
                    <div style="font-size:20px;font-weight:700;color:#1a3c5e;">${b.flight_from || '—'}</div>
                    ${b.dep_time ? '<div style="font-size:12px;color:#888;">' + b.dep_time + '</div>' : ''}
                </div>
                <div style="flex:1;text-align:center;color:#1a3c5e;font-size:20px;">
                    ✈️<div style="font-size:11px;color:#888;margin-top:2px;">${b.airline || ''}</div>
                </div>
                <div style="text-align:center;flex:1;">
                    <div style="font-size:20px;font-weight:700;color:#1a3c5e;">${b.flight_to || '—'}</div>
                    ${b.arr_time ? '<div style="font-size:12px;color:#888;">' + b.arr_time + '</div>' : ''}
                </div>
            </div>
    
            <table style="width:100%;border-collapse:collapse;font-size:13px;margin-bottom:12px;">
                ${row('Date', b.departure_date)}
                ${row('Passengers', (b.adults||1) + ' Adult(s)' + (b.children>0?', '+b.children+' Child':'') + (b.infants>0?', '+b.infants+' Infant':''))}
                ${row('Class', b.travel_class)}
                ${b.flight_number ? row('Flight No', b.flight_number) : ''}
                ${b.baggage ? row('Baggage', b.baggage) : ''}
                ${b.admin_remarks ? row('Message', b.admin_remarks) : ''}
            </table>
    
            ${priceBlock}
    
            <div style="margin-top:16px;">
                <div style="font-size:13px;font-weight:700;color:#444;margin-bottom:8px;">Booking Progress</div>
                ${timeline}
            </div>
    
            ${actionBtn}
        `;
    
        $('#tps-detail-content').html(html);
    }
    
    function row(label, val) {
        if (!val) return '';
        return `<tr style="border-bottom:1px solid #f3f4f6;">
            <td style="padding:7px 4px;color:#666;font-weight:600;width:40%;">${label}</td>
            <td style="padding:7px 4px;color:#111;">${val}</td>
        </tr>`;
    }
    
    window.tpsCloseDetail = function() { $('#tps-detail-modal').fadeOut(200); };
    
    // ═══ PAYMENT MODAL ════════════════════════════════════════
    window.tpsOpenPayment = function(bookingId, ref, price) {
        $('#tps-pay-booking-id').val(bookingId);
        $('#tps-pay-amount').text('Amount to Pay: NPR ' + price);
        $('#tps-receipt-msg').html('');
        $('#tps-receipt-form')[0].reset();
        $('#tps-file-preview').html('');
        $('#tps-receipt-submit .btn-text').show();
        $('#tps-receipt-submit .btn-loader').hide();
        $('#tps-payment-modal').fadeIn(250);
    };
    
    window.tpsClosePayment = function() { $('#tps-payment-modal').fadeOut(200); };
    
    // File preview
    $(document).on('change', '#tps-receipt-file', function() {
        const file = this.files[0];
        if (!file) return;
        const size = (file.size / 1024).toFixed(1) + ' KB';
        $('#tps-file-preview').html(
            '<div style="background:#d1fae5;border-radius:6px;padding:8px 12px;font-size:13px;margin-top:8px;color:#065f46;">' +
            '📎 ' + file.name + ' (' + size + ')' +
            '</div>'
        );
    });
    
    // Drag & drop
    const dropArea = document.getElementById('tps-drop-area');
    if (dropArea) {
        ['dragenter','dragover'].forEach(e => {
            dropArea.addEventListener(e, ev => { ev.preventDefault(); dropArea.classList.add('drag-over'); });
        });
        ['dragleave','drop'].forEach(e => {
            dropArea.addEventListener(e, ev => {
                ev.preventDefault();
                dropArea.classList.remove('drag-over');
                if (e === 'drop' && ev.dataTransfer.files.length) {
                    document.getElementById('tps-receipt-file').files = ev.dataTransfer.files;
                    $(document.getElementById('tps-receipt-file')).trigger('change');
                }
            });
        });
    }
    
    // Receipt form submit
    $(document).on('submit', '#tps-receipt-form', function(e) {
        e.preventDefault();
    
        const file = document.getElementById('tps-receipt-file').files[0];
        if (!file) {
            tpsMsg('#tps-receipt-msg', 'error', '❌ Please select a receipt file.');
            return;
        }
    
        const $btn = $('#tps-receipt-submit');
        $btn.find('.btn-text').hide();
        $btn.find('.btn-loader').show();
        $btn.prop('disabled', true);
    
        const fd = new FormData(this);
    
        $.ajax({
            url: TPS.ajax_url,
            type: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            success: function(res) {
                if (res.success) {
                    tpsMsg('#tps-receipt-msg', 'success', '✅ ' + res.data.message);
                    $btn.hide();
                    setTimeout(() => location.reload(), 2500);
                } else {
                    tpsMsg('#tps-receipt-msg', 'error', '❌ ' + (res.data.message || 'Upload failed.'));
                    $btn.find('.btn-text').show();
                    $btn.find('.btn-loader').hide();
                    $btn.prop('disabled', false);
                }
            },
            error: function() {
                tpsMsg('#tps-receipt-msg', 'error', '❌ Network error. Please try again.');
                $btn.find('.btn-text').show();
                $btn.find('.btn-loader').hide();
                $btn.prop('disabled', false);
            }
        });
    });

    // ═══ INTERCEPT TICKET PASAL SEARCH BUTTON ═════════════════
    // The booking form uses onclick="searchFlights()" on the .tp-search-btn button.
    // We wrap the original searchFlights() function so we can gate it behind login.
    $(document).ready(function() {

        // Wait until the page's own scripts have defined searchFlights(), then wrap it.
        const _waitForSearchFlights = setInterval(function() {
            if (typeof window.searchFlights === 'function') {
                clearInterval(_waitForSearchFlights);

                const _originalSearchFlights = window.searchFlights;

                window.searchFlights = function() {

                    // ── Collect & validate the form fields first ──────────────
                    const from        = (document.getElementById('from')      || {}).value || '';
                    const to          = (document.getElementById('to')        || {}).value || '';
                    const departure   = (document.getElementById('departure') || {}).value || '';
                    const returnDate  = (document.getElementById('return')    || {}).value || '';
                    const mobile      = (document.getElementById('mobile')    || {}).value || '';
                    const nationality = (document.getElementById('nationality')|| {}).value || '';
                    const tripType    = (document.querySelector('input[name="trip"]:checked') || {}).value || 'oneway';
                    const travelClass = (document.querySelector('input[name="travelClass"]:checked') || {}).value || 'Economy';

                    // Basic validation mirrors the original searchFlights() checks
                    if (!from || !to || !departure || !mobile || !nationality) {
                        alert('Please fill in all required fields.\n\nDon\'t forget to open Traveller Details and select your nationality!');
                        return;
                    }
                    if (tripType === 'round' && !returnDate) {
                        alert('Please select a return date for Round Trip.');
                        return;
                    }
                    if (mobile.length !== 10) {
                        alert('Please enter a valid 10-digit mobile number.');
                        return;
                    }

                    // ── Gate behind login ─────────────────────────────────────
                    if (!TPS.is_logged_in) {

                        // Collect traveller counts from the global `travellers` object
                        // (defined in the booking widget's own script block)
                        const tObj = (typeof travellers !== 'undefined') ? travellers : { adult: 1, child: 0, infant: 0, labor: 0, student: 0 };

                        // Save all inquiry data so we can restore it after login
                        const pendingData = {
                            // ── Flight fields ──────────────────────────────
                            flight_from:    from,
                            flight_to:      to,
                            departure_date: departure,
                            return_date:    returnDate,
                            trip_type:      tripType,
                            travel_class:   travelClass,
                            nationality:    nationality,
                            mobile:         '+977' + mobile,

                            // ── Passenger counts ───────────────────────────
                            adults:   tObj.adult   || 1,
                            children: tObj.child   || 0,
                            infants:  tObj.infant  || 0,
                            labor:    tObj.labor   || 0,
                            students: tObj.student || 0,
                        };

                        sessionStorage.setItem('tps_pending_inquiry', JSON.stringify(pendingData));
                        tpsShowLoginPrompt();
                        return;
                    }

                    // ── User is logged in — proceed with original modal flow ──
                    _originalSearchFlights();
                };
            }
        }, 100); // check every 100 ms until searchFlights is available

    });
    
    function tpsShowLoginPrompt() {
        const existing = document.getElementById('tps-login-prompt-overlay');
        if (existing) { existing.style.display = 'flex'; return; }
    
        const overlay = document.createElement('div');
        overlay.id = 'tps-login-prompt-overlay';
        overlay.style.cssText = `
            position:fixed;inset:0;background:rgba(0,0,0,.6);z-index:999999;
            display:flex;align-items:center;justify-content:center;padding:20px;
            backdrop-filter:blur(4px);
        `;
        overlay.innerHTML = `
            <div style="background:#fff;border-radius:14px;max-width:400px;width:100%;overflow:hidden;
                box-shadow:0 30px 80px rgba(0,0,0,.3);animation:tpsModalIn .25s ease;">
                <div style="background:linear-gradient(135deg,#0f2544,#1a3c5e);padding:24px;text-align:center;color:#fff;">
                    <div style="font-size:40px;margin-bottom:8px;">✈️</div>
                    <h3 style="margin:0 0 6px;font-size:20px;">Login Required</h3>
                    <p style="margin:0;opacity:.8;font-size:14px;">Login or create an account to submit your flight inquiry</p>
                </div>
                <div style="padding:24px;">
                    <a href="${TPS.login_url}?redirect_to=${encodeURIComponent(window.location.href)}"
                        style="display:block;padding:14px;background:#1a3c5e;color:#fff;text-align:center;
                        border-radius:8px;text-decoration:none;font-weight:700;margin-bottom:10px;font-size:15px;">
                        🔑 Login to My Account
                    </a>
                    <a href="${TPS.login_url}?tab=register&redirect_to=${encodeURIComponent(window.location.href)}"
                        style="display:block;padding:13px;border:2px solid #1a3c5e;color:#1a3c5e;text-align:center;
                        border-radius:8px;text-decoration:none;font-weight:700;font-size:15px;">
                        📝 Create New Account
                    </a>
                    <button onclick="document.getElementById('tps-login-prompt-overlay').style.display='none'"
                        style="display:block;width:100%;margin-top:10px;padding:10px;background:none;
                        border:none;color:#888;cursor:pointer;font-size:13px;">
                        ✕ Cancel
                    </button>
                </div>
            </div>
        `;
        document.body.appendChild(overlay);
    }
    
    function submitInquiry(data) {
        data.action = 'tps_submit_inquiry';
        data.nonce  = TPS.nonce;
    
        $.post(TPS.ajax_url, data, function(res) {
            if (res.success) {
                showInquirySuccess(res.data);
            } else {
                alert('Error: ' + (res.data.message || 'Submission failed.'));
            }
        });
    }
    
    function showInquirySuccess(data) {
        const overlay = document.createElement('div');
        overlay.style.cssText = `
            position:fixed;inset:0;background:rgba(0,0,0,.6);z-index:999999;
            display:flex;align-items:center;justify-content:center;padding:20px;
            backdrop-filter:blur(4px);
        `;
        overlay.innerHTML = `
            <div style="background:#fff;border-radius:14px;max-width:420px;width:100%;
                box-shadow:0 30px 80px rgba(0,0,0,.3);overflow:hidden;animation:tpsModalIn .25s ease;">
                <div style="background:linear-gradient(135deg,#059669,#10b981);padding:28px;text-align:center;color:#fff;">
                    <div style="font-size:50px;margin-bottom:8px;">✅</div>
                    <h3 style="margin:0 0 6px;font-size:20px;">Inquiry Submitted!</h3>
                    <p style="margin:0;opacity:.85;font-size:14px;">${data.message}</p>
                </div>
                <div style="padding:24px;text-align:center;">
                    <p style="color:#555;font-size:14px;margin-bottom:20px;">
                        We will notify you via <strong>Email & SMS</strong> once we find the best fare for you.
                    </p>
                    <a href="${data.dashboard_url}"
                        style="display:block;padding:13px;background:#1a3c5e;color:#fff;text-align:center;
                        border-radius:8px;text-decoration:none;font-weight:700;font-size:15px;">
                        📊 Go to My Dashboard
                    </a>
                </div>
            </div>
        `;
        document.body.appendChild(overlay);
    }
    
    // ═══ RESTORE PENDING INQUIRY AFTER LOGIN ══════════════════
    // If user just logged in and had a pending inquiry, auto-submit it
    if (TPS.is_logged_in) {
        const pending = sessionStorage.getItem('tps_pending_inquiry');
        if (pending) {
            const data = JSON.parse(pending);
            sessionStorage.removeItem('tps_pending_inquiry');
            submitInquiry(data);
        }
    }
    
    // ═══ CLOSE MODALS ON ESC KEY ══════════════════════════════
    $(document).on('keydown', function(e) {
        if (e.key === 'Escape') {
            $('#tps-detail-modal, #tps-payment-modal').fadeOut(200);
        }
    });
    
    // ═══ UTILITY ══════════════════════════════════════════════
    function tpsFormSubmit($form, msgTarget, onSuccess) {
        const $btn = $form.find('[type=submit]');
        $btn.find('.btn-text').hide();
        $btn.find('.btn-loader').show();
        $btn.prop('disabled', true);
    
        $.post(TPS.ajax_url, $form.serialize(), function(res) {
            if (res.success) {
                tpsMsg(msgTarget, 'success', '✅ ' + res.data.message);
                if (onSuccess) onSuccess(res.data);
            } else {
                tpsMsg(msgTarget, 'error', '❌ ' + (res.data.message || 'Something went wrong.'));
            }
        }).fail(function() {
            tpsMsg(msgTarget, 'error', '❌ Network error. Please try again.');
        }).always(function() {
            $btn.find('.btn-text').show();
            $btn.find('.btn-loader').hide();
            $btn.prop('disabled', false);
        });
    }
    
    function tpsMsg(target, type, msg) {
        $(target).html('<div class="tps-msg tps-msg-' + type + '">' + msg + '</div>');
        $(target)[0].scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
    
    // Add modal animation to global styles
    if (!document.getElementById('tps-modal-anim')) {
        const style = document.createElement('style');
        style.id = 'tps-modal-anim';
        style.textContent = '@keyframes tpsModalIn{from{opacity:0;transform:scale(.92) translateY(-15px)}to{opacity:1;transform:scale(1) translateY(0)}}';
        document.head.appendChild(style);
    }
    
})(jQuery);