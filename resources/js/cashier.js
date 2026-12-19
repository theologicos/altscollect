/**
 * cashier.js — progressive enhancement for Cashier Desk payment form,
 * searchable entity inputs, ledger sort/filter/search, & Collections receipt modal.
 */
import { initSearchableSelects } from './searchable-select.js';

(function () {
    initSearchableSelects();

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
            var openReceiptBtn = event.target ? event.target.closest('[data-open-receipt]') : null;
            if (!openReceiptBtn && event.target && event.target.closest('button, form, a, input, select')) {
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

    // Cashier Ledger: sort (newest/oldest), status (All/Open/Closed), date scope, & live search
    var ledgerControls = document.querySelector('[data-ledger-controls]');
    if (ledgerControls) {
        var mode = ledgerControls.getAttribute('data-ledger-mode') || 'cashier';
        var pagePath = ledgerControls.getAttribute('data-ledger-page') || '/cashierdashboard';
        var todayStr = ledgerControls.getAttribute('data-today') || '';
        var currentDateParam = ledgerControls.getAttribute('data-date-param') || todayStr;

        var searchInput = ledgerControls.querySelector('[data-ledger-search]');
        var statusButtons = ledgerControls.querySelectorAll('[data-ledger-status]');
        var dateInput = ledgerControls.querySelector('[data-ledger-date]');
        var todayBtn = ledgerControls.querySelector('[data-ledger-today]');
        var allDatesBtn = ledgerControls.querySelector('[data-ledger-all-dates]');
        var sortSelect = ledgerControls.querySelector('[data-ledger-sort]');

        var rows = Array.from(document.querySelectorAll('tr[data-ledger-row]'));
        var tbody = rows.length > 0 ? rows[0].parentElement : null;
        var emptyFilterRow = document.getElementById('ledger-empty-filter');

        var activeStatusBtn = ledgerControls.querySelector('.status-pill.is-active');
        var currentStatus = activeStatusBtn ? (activeStatusBtn.getAttribute('data-ledger-status') || 'all') : 'all';

        function buildQueryString(dateParamValue) {
            var params = new URLSearchParams();
            params.set('date', dateParamValue);
            if (currentStatus !== 'all') {
                params.set('status', currentStatus);
            }
            if (sortSelect && sortSelect.value !== 'newest') {
                params.set('sort', sortSelect.value);
            }
            if (searchInput && searchInput.value.trim() !== '') {
                params.set('q', searchInput.value.trim());
            }
            return params.toString();
        }

        function syncUrlAndForms() {
            var qs = buildQueryString(currentDateParam);
            var targetUrl = pagePath + (qs ? '?' + qs : '');
            if (window.history && typeof window.history.replaceState === 'function') {
                window.history.replaceState(null, '', targetUrl + window.location.hash);
            }
            document.querySelectorAll('[data-return-to-input]').forEach(function (input) {
                input.value = targetUrl;
            });
        }

        function applyLedgerState() {
            var sortOrder = sortSelect ? sortSelect.value : 'newest';
            var query = searchInput ? searchInput.value.trim().toLowerCase() : '';
            var terms = query === '' ? [] : query.split(/\s+/);

            if (tbody && rows.length > 1) {
                var sortedRows = rows.slice().sort(function (a, b) {
                    var dateA = a.getAttribute('data-date') || '';
                    var dateB = b.getAttribute('data-date') || '';
                    if (dateA !== dateB) {
                        return sortOrder === 'oldest'
                            ? dateA.localeCompare(dateB)
                            : dateB.localeCompare(dateA);
                    }
                    var idA = Number(a.getAttribute('data-id') || 0);
                    var idB = Number(b.getAttribute('data-id') || 0);
                    return sortOrder === 'oldest' ? idA - idB : idB - idA;
                });

                sortedRows.forEach(function (row) {
                    tbody.appendChild(row);
                });
                if (emptyFilterRow) {
                    tbody.appendChild(emptyFilterRow);
                }
            }

            var visibleCount = 0;
            var openCount = 0;
            var closedCount = 0;
            var openAmount = 0;
            var totalAmount = 0;

            rows.forEach(function (row) {
                var rowStatus = row.getAttribute('data-status') || '';
                var haystack = row.getAttribute('data-search') || '';
                var amount = Number(row.getAttribute('data-amount') || 0);

                var statusMatch = currentStatus === 'all' || rowStatus === currentStatus;
                var searchMatch = terms.length === 0 || terms.every(function (term) {
                    return haystack.indexOf(term) !== -1;
                });

                var show = statusMatch && searchMatch;
                row.hidden = !show;

                if (show) {
                    visibleCount++;
                    totalAmount += amount;
                    if (rowStatus === 'Open') {
                        openCount++;
                        openAmount += amount;
                    } else {
                        closedCount++;
                    }
                }
            });

            if (emptyFilterRow) {
                emptyFilterRow.hidden = !(rows.length > 0 && visibleCount === 0);
            }

            if (mode === 'cashier') {
                var paySummary = document.getElementById('payment-summary');
                var payOutstanding = document.getElementById('payment-outstanding');
                if (paySummary) {
                    paySummary.textContent = 'Showing ' + visibleCount + ' of ' + rows.length + ' collections · ' + openCount + ' open';
                }
                if (payOutstanding) {
                    payOutstanding.textContent = formatCurrency(openAmount);
                }
            } else {
                var colSummary = document.getElementById('collections-summary');
                var colTotal = document.getElementById('collections-total');
                if (colSummary) {
                    colSummary.textContent = 'Showing ' + visibleCount + ' of ' + rows.length + ' collections · ' + openCount + ' open · ' + closedCount + ' closed';
                }
                if (colTotal) {
                    colTotal.textContent = formatCurrency(totalAmount);
                }
            }

            syncUrlAndForms();
        }

        function navigateWithDate(nextDateParam) {
            var qs = buildQueryString(nextDateParam);
            var hash = mode === 'cashier' ? '#pending-payments' : '#collections';
            window.location.href = pagePath + '?' + qs + hash;
        }

        statusButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                currentStatus = btn.getAttribute('data-ledger-status') || 'all';
                statusButtons.forEach(function (other) {
                    var active = other === btn;
                    other.classList.toggle('is-active', active);
                    other.setAttribute('aria-pressed', active ? 'true' : 'false');
                });
                applyLedgerState();
            });
        });

        if (sortSelect) {
            sortSelect.addEventListener('change', applyLedgerState);
        }

        if (searchInput) {
            searchInput.addEventListener('input', applyLedgerState);
        }

        if (dateInput) {
            dateInput.addEventListener('change', function () {
                if (dateInput.value) {
                    navigateWithDate(dateInput.value);
                } else {
                    navigateWithDate('all');
                }
            });
        }

        if (todayBtn) {
            todayBtn.addEventListener('click', function () {
                navigateWithDate(todayStr);
            });
        }

        if (allDatesBtn) {
            allDatesBtn.addEventListener('click', function () {
                navigateWithDate('all');
            });
        }

        applyLedgerState();
    }
})();
