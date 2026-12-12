/**
 * cashier.js — progressive enhancement for Cashier Desk payment form & Collections receipt modal.
 */
(function () {
    // Cashier Desk: Add Payment dialog + dynamic split preview
    var paymentDialog = document.getElementById('payment-dialog');
    var openPayBtn = document.getElementById('add-payment-button');
    var cancelPayBtn = document.getElementById('cancel-payment-button');
    var closePayBtn = document.getElementById('close-payment-button');
    var unitSelect = document.getElementById('payment-unit');
    var ownerField = document.getElementById('payment-owner');
    var amountInput = document.getElementById('payment-amount');
    var previewBox = document.getElementById('split-preview');

    function updateSplitPreview() {
        if (!previewBox || !amountInput) {
            return;
        }
        var coopPct = Number(previewBox.getAttribute('data-coop-percent') || 60);
        var amountVal = Number(amountInput.value || 0);
        if (!Number.isFinite(amountVal) || amountVal <= 0) {
            previewBox.textContent = '';
            return;
        }
        var totalCents = Math.round(amountVal * 100);
        var coopBps = Math.round(coopPct * 100);
        var coopCents = Math.floor(((totalCents * coopBps) + 5000) / 10000);
        var ownerCents = totalCents - coopCents;
        previewBox.textContent =
            'Split snapshot: Cooperative ' + (coopCents / 100).toFixed(2) +
            ' (' + coopPct.toFixed(2) + '%) · Owner ' + (ownerCents / 100).toFixed(2);
    }

    if (unitSelect && ownerField) {
        unitSelect.addEventListener('change', function () {
            var opt = unitSelect.selectedOptions[0];
            ownerField.value = opt ? (opt.getAttribute('data-owner') || '') : '';
        });
    }

    if (amountInput) {
        amountInput.addEventListener('input', updateSplitPreview);
    }

    if (openPayBtn && paymentDialog && typeof paymentDialog.showModal === 'function') {
        openPayBtn.addEventListener('click', function () {
            paymentDialog.showModal();
        });
    }

    [cancelPayBtn, closePayBtn].forEach(function (btn) {
        if (btn && paymentDialog && typeof paymentDialog.close === 'function') {
            btn.addEventListener('click', function () {
                paymentDialog.close();
            });
        }
    });

    if (paymentDialog) {
        paymentDialog.addEventListener('click', function (event) {
            if (event.target === paymentDialog && typeof paymentDialog.close === 'function') {
                paymentDialog.close();
            }
        });
    }

    // Collections History: Click/keyboard row to open printable Receipt modal
    var receiptDialog = document.getElementById('receipt-dialog');
    var printBtn = document.getElementById('print-receipt-button');
    var closeReceiptBtns = document.querySelectorAll('[data-close-receipt]');

    function formatCurrency(value) {
        var num = Number(value || 0);
        return num.toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        });
    }

    function openReceipt(data) {
        if (!receiptDialog || typeof receiptDialog.showModal !== 'function') {
            return;
        }
        document.getElementById('rcpt-number').textContent = data.receipt_number || '—';
        document.getElementById('rcpt-status').textContent = data.status || 'Open';
        document.getElementById('rcpt-amount').textContent = formatCurrency(data.amount);
        document.getElementById('rcpt-driver').textContent = data.driver_name || '—';
        document.getElementById('rcpt-taxi').textContent =
            (data.taxi_number || '—') + (data.plate_number ? ' (' + data.plate_number + ')' : '');
        document.getElementById('rcpt-owner').textContent = data.owner_name || '—';
        document.getElementById('rcpt-date').textContent =
            (data.date_label || data.collection_date || '—') + (data.time_label ? ' · ' + data.time_label : '');
        document.getElementById('rcpt-recorded-by').textContent = data.recorded_by_name || '—';
        document.getElementById('rcpt-split').textContent =
            'Coop ' + (data.cooperative_percent_snapshot || '60.00') + '% (' + formatCurrency(data.cooperative_share_amount) + ') / ' +
            'Owner ' + (data.owner_percent_snapshot || '40.00') + '% (' + formatCurrency(data.owner_share_amount) + ')';
        document.getElementById('rcpt-remarks').textContent =
            data.remarks && String(data.remarks).trim() !== '' ? data.remarks : '—';

        receiptDialog.showModal();
    }

    document.querySelectorAll('.row-clickable[data-collection]').forEach(function (row) {
        function handleTrigger(event) {
            if (event.target && event.target.closest('button, form, a, input, select')) {
                return;
            }
            try {
                var parsed = JSON.parse(row.getAttribute('data-collection') || '{}');
                openReceipt(parsed);
            } catch (e) {
                // Ignore malformed row JSON
            }
        }

        row.addEventListener('click', handleTrigger);
        row.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' || event.key === ' ') {
                if (event.target && event.target.closest('button, form, a')) {
                    return;
                }
                event.preventDefault();
                handleTrigger(event);
            }
        });
    });

    closeReceiptBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (receiptDialog && typeof receiptDialog.close === 'function') {
                receiptDialog.close();
            }
        });
    });

    if (receiptDialog) {
        receiptDialog.addEventListener('click', function (event) {
            if (event.target === receiptDialog && typeof receiptDialog.close === 'function') {
                receiptDialog.close();
            }
        });
    }

    if (printBtn) {
        printBtn.addEventListener('click', function () {
            window.print();
        });
    }

    // Auto-sync Cooperative + Owner split inputs to 100.00 in Dashboard Settings
    var coopInput = document.getElementById('split-coop-percent');
    var ownerInput = document.getElementById('split-owner-percent');
    if (coopInput && ownerInput) {
        coopInput.addEventListener('input', function () {
            var c = Number(coopInput.value);
            if (Number.isFinite(c) && c >= 0 && c <= 100) {
                ownerInput.value = (100 - c).toFixed(2);
            }
        });
        ownerInput.addEventListener('input', function () {
            var o = Number(ownerInput.value);
            if (Number.isFinite(o) && o >= 0 && o <= 100) {
                coopInput.value = (100 - o).toFixed(2);
            }
        });
    }
})();
