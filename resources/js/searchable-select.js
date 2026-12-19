/**
 * searchable-select.js — progressive enhancement converting growing <select>
 * dropdowns into accessible click-to-open searchable combobox inputs.
 */
export function initSearchableSelects(root = document) {
    const selects = root.querySelectorAll('select[data-searchable-select]');

    selects.forEach((select) => {
        if (select.dataset.searchableReady === '1') {
            return;
        }
        select.dataset.searchableReady = '1';

        const placeholderOpt = Array.from(select.options).find((opt) => opt.value === '');
        const placeholder =
            select.dataset.searchPlaceholder ||
            (placeholderOpt ? placeholderOpt.textContent.trim() : 'Click to search or select…');
        const isRequired = select.hasAttribute('required');

        // Prevent native browser error on hidden <select>; validate on visible input instead.
        select.removeAttribute('required');
        select.classList.add('searchable-select__native');
        select.tabIndex = -1;
        select.setAttribute('aria-hidden', 'true');

        const wrapper = document.createElement('div');
        wrapper.className = 'searchable-select';

        const control = document.createElement('div');
        control.className = 'searchable-select__control';

        const input = document.createElement('input');
        input.type = 'text';
        input.className = 'searchable-select__input';
        input.placeholder = placeholder;
        input.autocomplete = 'off';
        input.setAttribute('role', 'combobox');
        input.setAttribute('aria-autocomplete', 'list');
        input.setAttribute('aria-expanded', 'false');
        if (isRequired) {
            input.required = true;
        }

        const baseId = select.id || 'ss-' + Math.random().toString(36).slice(2, 8);
        const inputId = baseId + '-search';
        const listId = baseId + '-listbox';
        input.id = inputId;
        input.setAttribute('aria-controls', listId);

        const externalLabel = select.id
            ? root.querySelector('label[for="' + select.id + '"]') || document.querySelector('label[for="' + select.id + '"]')
            : null;
        const wrappingLabel = typeof select.closest === 'function' ? select.closest('label') : null;
        if (externalLabel) {
            externalLabel.setAttribute('for', inputId);
        }

        let accessibleLabel = select.dataset.searchLabel || '';
        if (!accessibleLabel && externalLabel) {
            accessibleLabel = (externalLabel.textContent || '').trim();
        } else if (!accessibleLabel && wrappingLabel && wrappingLabel.childNodes) {
            accessibleLabel = Array.from(wrappingLabel.childNodes)
                .filter((n) => n.nodeType === 3)
                .map((n) => n.textContent || '')
                .join(' ')
                .trim();
        }
        if (accessibleLabel || placeholder) {
            input.setAttribute('aria-label', accessibleLabel || placeholder);
        }

        const clearBtn = document.createElement('button');
        clearBtn.type = 'button';
        clearBtn.className = 'searchable-select__clear';
        clearBtn.setAttribute('aria-label', 'Clear selection');
        clearBtn.innerHTML = '&times;';
        clearBtn.hidden = true;

        const caret = document.createElement('span');
        caret.className = 'searchable-select__caret';
        caret.setAttribute('aria-hidden', 'true');
        caret.innerHTML =
            '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>';

        const listbox = document.createElement('ul');
        listbox.id = listId;
        listbox.className = 'searchable-select__list';
        listbox.setAttribute('role', 'listbox');
        listbox.hidden = true;

        control.append(input, clearBtn, caret);
        wrapper.append(control, listbox);
        select.insertAdjacentElement('afterend', wrapper);

        let activeIndex = -1;
        let visibleOptions = [];
        let isOpen = false;
        let suppressNextOpen = false;

        function getOptionsData() {
            return Array.from(select.options)
                .filter((opt) => opt.value !== '')
                .map((opt) => ({
                    value: opt.value,
                    label: opt.textContent.trim(),
                    searchText: ((opt.dataset.searchTerms || '') + ' ' + opt.textContent).toLowerCase(),
                }));
        }

        function syncFromSelect() {
            const selected = Array.from(select.options).find(
                (opt) => opt.value !== '' && opt.value === select.value
            );
            input.value = selected ? selected.textContent.trim() : '';
            clearBtn.hidden = input.value === '';
            input.setCustomValidity('');
        }

        function closeList() {
            if (!isOpen) {
                return;
            }
            isOpen = false;
            listbox.hidden = true;
            wrapper.classList.remove('is-open');
            input.setAttribute('aria-expanded', 'false');
            input.removeAttribute('aria-activedescendant');
            activeIndex = -1;
        }

        function selectOption(opt) {
            const changed = select.value !== opt.value;
            select.value = opt.value;
            input.value = opt.label;
            clearBtn.hidden = false;
            input.setCustomValidity('');
            closeList();
            if (changed) {
                select.dispatchEvent(new Event('change', { bubbles: true }));
            }
        }

        function setActiveIndex(nextIndex) {
            const items = listbox.querySelectorAll('.searchable-select__option');
            if (items.length === 0) {
                activeIndex = -1;
                input.removeAttribute('aria-activedescendant');
                return;
            }

            if (nextIndex < 0) {
                nextIndex = items.length - 1;
            } else if (nextIndex >= items.length) {
                nextIndex = 0;
            }

            items.forEach((el, idx) => {
                el.classList.toggle('is-active', idx === nextIndex);
            });

            activeIndex = nextIndex;
            const activeEl = items[activeIndex];
            if (activeEl) {
                input.setAttribute('aria-activedescendant', activeEl.id);
                activeEl.scrollIntoView({ block: 'nearest' });
            }
        }

        function renderList(filterText) {
            const query = filterText.trim().toLowerCase();
            const allOptions = getOptionsData();
            visibleOptions =
                query === ''
                    ? allOptions
                    : allOptions.filter((opt) => opt.searchText.includes(query));

            listbox.innerHTML = '';
            activeIndex = -1;

            if (visibleOptions.length === 0) {
                const empty = document.createElement('li');
                empty.className = 'searchable-select__empty';
                empty.textContent = 'No matching results';
                listbox.append(empty);
                return;
            }

            visibleOptions.forEach((opt, idx) => {
                const li = document.createElement('li');
                li.id = `${listId}-opt-${idx}`;
                li.className = 'searchable-select__option';
                li.setAttribute('role', 'option');
                li.textContent = opt.label;
                if (opt.value === select.value) {
                    li.classList.add('is-selected');
                    li.setAttribute('aria-selected', 'true');
                } else {
                    li.setAttribute('aria-selected', 'false');
                }

                li.addEventListener('pointerdown', (event) => {
                    event.preventDefault();
                    selectOption(opt);
                });

                listbox.append(li);
            });
        }

        function openList(filterText = '') {
            renderList(filterText);
            isOpen = true;
            listbox.hidden = false;
            wrapper.classList.add('is-open');
            input.setAttribute('aria-expanded', 'true');
            window.requestAnimationFrame(() => {
                listbox.scrollIntoView({ block: 'nearest' });
            });
        }

        input.addEventListener('focus', () => {
            if (suppressNextOpen) {
                suppressNextOpen = false;
                return;
            }
            // Show all available options when clicked/focused so user can browse or type.
            openList('');
        });

        input.addEventListener('click', () => {
            if (!isOpen) {
                openList('');
            }
        });

        input.addEventListener('input', () => {
            const typed = input.value;
            clearBtn.hidden = typed === '';

            const exact = getOptionsData().find(
                (opt) => opt.label.toLowerCase() === typed.trim().toLowerCase()
            );

            if (exact) {
                if (select.value !== exact.value) {
                    select.value = exact.value;
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                }
                input.setCustomValidity('');
            } else if (select.value !== '') {
                select.value = '';
                select.dispatchEvent(new Event('change', { bubbles: true }));
            }

            openList(typed);
        });

        input.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                if (!isOpen) {
                    openList('');
                }
                setActiveIndex(activeIndex + 1);
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                if (!isOpen) {
                    openList('');
                }
                setActiveIndex(activeIndex - 1);
            } else if (event.key === 'Enter' && isOpen) {
                if (visibleOptions.length > 0) {
                    event.preventDefault();
                    const picked = activeIndex >= 0 ? visibleOptions[activeIndex] : visibleOptions[0];
                    if (picked) {
                        selectOption(picked);
                    }
                }
            } else if (event.key === 'Escape' && isOpen) {
                event.preventDefault();
                event.stopPropagation();
                syncFromSelect();
                closeList();
            }
        });

        clearBtn.addEventListener('pointerdown', (event) => {
            event.preventDefault();
        });

        clearBtn.addEventListener('click', () => {
            const hadValue = select.value !== '';
            select.value = '';
            input.value = '';
            clearBtn.hidden = true;
            input.setCustomValidity('');
            if (hadValue) {
                select.dispatchEvent(new Event('change', { bubbles: true }));
            }
            openList('');
            input.focus();
        });

        document.addEventListener('pointerdown', (event) => {
            if (isOpen && !wrapper.contains(event.target)) {
                syncFromSelect();
                closeList();
            }
        });

        input.addEventListener('blur', () => {
            window.setTimeout(() => {
                if (isOpen && !wrapper.contains(document.activeElement)) {
                    syncFromSelect();
                    closeList();
                }
            }, 120);
        });

        select.addEventListener('change', () => {
            syncFromSelect();
        });

        const form = select.closest('form');
        if (form) {
            form.addEventListener('submit', (event) => {
                if (isRequired && select.value === '') {
                    event.preventDefault();
                    input.setCustomValidity('Please select an option from the list.');
                    input.reportValidity();
                    suppressNextOpen = false;
                    openList(input.value);
                    input.focus();
                } else {
                    input.setCustomValidity('');
                }
            });

            form.addEventListener('reset', () => {
                window.setTimeout(() => {
                    select.value = '';
                    syncFromSelect();
                    closeList();
                }, 0);
            });
        }

        syncFromSelect();
    });
}
