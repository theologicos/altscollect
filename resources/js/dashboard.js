/**
 * dashboard.js — progressive enhancement for Fleet Master Data modals,
 * searchable entity inputs, & filtering.
 */
import { initSearchableSelects } from './searchable-select.js';

(function () {
    initSearchableSelects();

    function openDialogById(id) {
        var dialog = document.getElementById(id);
        if (dialog && typeof dialog.showModal === 'function') {
            dialog.showModal();
        }
    }

    function closeDialogById(id) {
        var dialog = document.getElementById(id);
        if (dialog && typeof dialog.close === 'function') {
            dialog.close();
        }
    }

    document.querySelectorAll('[data-open-dialog]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            openDialogById(btn.getAttribute('data-open-dialog'));
        });
    });

    document.querySelectorAll('[data-close-dialog]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            closeDialogById(btn.getAttribute('data-close-dialog'));
        });
    });

    document.querySelectorAll('dialog.fleet-dialog').forEach(function (dialog) {
        dialog.addEventListener('click', function (event) {
            if (event.target === dialog && typeof dialog.close === 'function') {
                dialog.close();
            }
        });
    });

    // Edit Taxi modal prefill
    document.querySelectorAll('[data-edit-taxi]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('edit-taxi-id').value = btn.getAttribute('data-id') || '';
            document.getElementById('edit-taxi-number').value = btn.getAttribute('data-taxi-number') || '';
            document.getElementById('edit-plate-number').value = btn.getAttribute('data-plate-number') || '';
            var ownerSelect = document.getElementById('edit-taxi-owner-id');
            if (ownerSelect) {
                ownerSelect.value = btn.getAttribute('data-owner-id') || '';
                ownerSelect.dispatchEvent(new Event('change', { bubbles: true }));
            }
            openDialogById('edit-taxi-dialog');
        });
    });

    // Edit Driver modal prefill
    document.querySelectorAll('[data-edit-driver]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('edit-driver-id').value = btn.getAttribute('data-id') || '';
            document.getElementById('edit-driver-name').value = btn.getAttribute('data-name') || '';
            document.getElementById('edit-driver-contact').value = btn.getAttribute('data-contact') || '';
            document.getElementById('edit-driver-address').value = btn.getAttribute('data-address') || '';
            document.getElementById('edit-driver-applied').value = btn.getAttribute('data-applied') || '';
            openDialogById('edit-driver-dialog');
        });
    });

    // Edit Owner modal prefill
    document.querySelectorAll('[data-edit-owner]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('edit-owner-id').value = btn.getAttribute('data-id') || '';
            document.getElementById('edit-owner-name').value = btn.getAttribute('data-name') || '';
            document.getElementById('edit-owner-contact').value = btn.getAttribute('data-contact') || '';
            document.getElementById('edit-owner-address').value = btn.getAttribute('data-address') || '';
            openDialogById('edit-owner-dialog');
        });
    });

    // Confirm delete forms
    document.querySelectorAll('[data-confirm-delete]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            var label = form.getAttribute('data-confirm-delete') || 'this record';
            if (!window.confirm('Delete ' + label + '? This cannot be undone.')) {
                event.preventDefault();
            }
        });
    });

    // Section Filter Bar Toggle
    document.querySelectorAll('[data-toggle-filter]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var bar = document.getElementById(btn.getAttribute('data-toggle-filter'));
            if (!bar) {
                return;
            }
            var willShow = bar.hasAttribute('hidden');
            if (willShow) {
                bar.removeAttribute('hidden');
                var input = bar.querySelector('input');
                if (input) {
                    input.focus();
                }
            } else {
                var field = bar.querySelector('input');
                if (field && field.value !== '') {
                    field.value = '';
                    field.dispatchEvent(new Event('input'));
                }
                bar.setAttribute('hidden', '');
            }
        });
    });

    var filterState = new Map();

    function applyTableFilters(tbody) {
        if (!tbody) {
            return;
        }
        var state = filterState.get(tbody) || { global: '', section: '' };
        var globalQ = state.global.trim().toLowerCase();
        var sectionQ = state.section.trim().toLowerCase();
        var matches = 0;

        tbody.querySelectorAll('tr[data-search-row]').forEach(function (row) {
            var haystack = (row.textContent || '').toLowerCase();
            var ok = (globalQ === '' || haystack.indexOf(globalQ) !== -1)
                && (sectionQ === '' || haystack.indexOf(sectionQ) !== -1);
            row.hidden = !ok;
            if (ok) {
                matches++;
            }
        });

        var emptyRow = tbody.querySelector('[data-empty-filter]')
            || (tbody.id === 'daily-collections-table-body' ? document.getElementById('collections-empty-filter') : null);
        if (emptyRow) {
            emptyRow.hidden = !((globalQ !== '' || sectionQ !== '') && matches === 0);
        }
    }

    document.querySelectorAll('[data-table-filter]').forEach(function (input) {
        input.addEventListener('input', function () {
            var tbody = document.getElementById(input.getAttribute('data-table-filter'));
            if (!tbody) {
                return;
            }
            var prev = filterState.get(tbody) || { global: '', section: '' };
            prev.section = input.value;
            filterState.set(tbody, prev);
            applyTableFilters(tbody);
        });
    });

    var globalSearch = document.querySelector('.topbar input[name="q"]');
    if (globalSearch) {
        globalSearch.addEventListener('input', function () {
            [
                'overview-collections-table-body',
                'taxi-table-body',
                'driver-table-body',
                'owner-table-body',
                'daily-collections-table-body',
                'financial-table-body',
            ].forEach(function (tbodyId) {
                var tbody = document.getElementById(tbodyId);
                if (!tbody) {
                    return;
                }
                var prev = filterState.get(tbody) || { global: '', section: '' };
                prev.global = globalSearch.value;
                filterState.set(tbody, prev);
                applyTableFilters(tbody);
            });
        });
    }

    // Edit Financial Entry modal prefill
    document.querySelectorAll('[data-edit-financial]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('edit-fin-id').value = btn.getAttribute('data-id') || '';
            document.getElementById('edit-fin-date').value = btn.getAttribute('data-date') || '';
            document.getElementById('edit-fin-ref').value = btn.getAttribute('data-reference') || '';
            document.getElementById('edit-fin-cat').value = btn.getAttribute('data-category') || '';
            document.getElementById('edit-fin-type').value = btn.getAttribute('data-type') || 'income';
            document.getElementById('edit-fin-amount').value = btn.getAttribute('data-amount') || '';
            document.getElementById('edit-fin-notes').value = btn.getAttribute('data-notes') || '';
            openDialogById('edit-financial-dialog');
        });
    });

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

    // Operational alerts popover: close when navigating to a section + fallback for older browsers
    var alertsPopover = document.getElementById('alerts-popover');
    var alertsTrigger = document.querySelector('[popovertarget="alerts-popover"]');
    if (alertsPopover) {
        function hideAlertsPopover() {
            if (typeof alertsPopover.hidePopover === 'function') {
                alertsPopover.hidePopover();
            } else {
                alertsPopover.classList.remove(':popover-open');
            }
        }

        alertsPopover.querySelectorAll('[data-alert-link]').forEach(function (link) {
            link.addEventListener('click', hideAlertsPopover);
        });

        if (!Object.hasOwn(HTMLElement.prototype, 'popover') && alertsTrigger) {
            alertsTrigger.addEventListener('click', function (event) {
                event.stopPropagation();
                alertsPopover.classList.toggle(':popover-open');
            });

            document.addEventListener('click', function (event) {
                if (!alertsPopover.contains(event.target) && !alertsTrigger.contains(event.target)) {
                    alertsPopover.classList.remove(':popover-open');
                }
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    alertsPopover.classList.remove(':popover-open');
                }
            });
        }
    }
})();
