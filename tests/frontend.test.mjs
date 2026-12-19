import test from 'node:test';
import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';
import vm from 'node:vm';

const root = path.resolve(import.meta.dirname, '..');

function makeElement(tag = 'div', attrs = {}) {
  const listeners = new Map();
  const classSet = new Set(String(attrs.class || '').split(/\s+/).filter(Boolean));
  const el = {
    tagName: tag.toUpperCase(),
    id: attrs.id || '',
    value: attrs.value ?? '',
    textContent: attrs.textContent ?? '',
    hidden: Boolean(attrs.hidden),
    dataset: { ...(attrs.dataset || {}) },
    attributes: { ...attrs },
    children: [],
    parentElement: null,
    className: attrs.class || '',
    classList: {
      add: (...cls) => cls.forEach((c) => classSet.add(c)),
      remove: (...cls) => cls.forEach((c) => classSet.delete(c)),
      toggle: (c, force) => {
        if (force === undefined) {
          if (classSet.has(c)) {
            classSet.delete(c);
            return false;
          }
          classSet.add(c);
          return true;
        }
        if (force) classSet.add(c);
        else classSet.delete(c);
        return Boolean(force);
      },
      contains: (c) => classSet.has(c),
    },
    innerHTML: '',
    setCustomValidity() {},
    setAttribute(k, v) {
      this.attributes[k] = String(v);
      if (k === 'class') {
        classSet.clear();
        String(v).split(/\s+/).filter(Boolean).forEach((c) => classSet.add(c));
        this.className = String(v);
      }
      if (k === 'id') this.id = String(v);
    },
    getAttribute(k) {
      return Object.prototype.hasOwnProperty.call(this.attributes, k) ? this.attributes[k] : null;
    },
    removeAttribute(k) {
      delete this.attributes[k];
    },
    hasAttribute(k) {
      return Object.prototype.hasOwnProperty.call(this.attributes, k);
    },
    addEventListener(type, fn) {
      if (!listeners.has(type)) listeners.set(type, []);
      listeners.get(type).push(fn);
    },
    dispatchEvent(event) {
      event.target = event.target || el;
      event.preventDefault = event.preventDefault || (() => {});
      const run = (target) => {
        for (const fn of listenersFor(target, event.type)) {
          fn(event);
        }
      };
      let cur = el;
      while (cur) {
        run(cur);
        cur = cur.parentElement;
      }
    },
    appendChild(child) {
      child.parentElement = el;
      el.children.push(child);
      return child;
    },
    append(...nodes) {
      nodes.forEach((n) => el.appendChild(n));
    },
    insertAdjacentElement(_pos, child) {
      const target = el.parentElement || el;
      child.parentElement = target;
      target.children.push(child);
      return child;
    },
    closest(selector) {
      const parts = selector.split(',').map((s) => s.trim());
      let cur = el;
      while (cur) {
        for (const p of parts) {
          if (p.startsWith('[') && p.endsWith(']')) {
            const attr = p.slice(1, -1);
            if (cur.hasAttribute(attr)) return cur;
          } else if (p.startsWith('.')) {
            if (cur.classList.contains(p.slice(1))) return cur;
          } else if (cur.tagName.toLowerCase() === p.toLowerCase()) {
            return cur;
          }
        }
        cur = cur.parentElement;
      }
      return null;
    },
    querySelectorAll() {
      return [];
    },
    querySelector() {
      return null;
    },
  };
  el._listeners = listeners;
  return el;
}

function listenersFor(el, type) {
  return (el._listeners && el._listeners.get(type)) || [];
}

test('H1: clicking Receipt button inside .row-clickable[data-collection] opens #receipt-dialog', async () => {
  const collectionData = {
    receipt_number: 'OR-2026-0001',
    status: 'Closed',
    amount: 500,
    driver_name: 'Juan',
    taxi_number: 'TX-101',
    plate_number: 'ABC-123',
    owner_name: 'Pedro',
    date_label: 'Dec 13, 2026',
    time_label: '10:00 AM',
    recorded_by_name: 'Cashier',
    cooperative_percent_snapshot: '60.00',
    owner_percent_snapshot: '40.00',
    cooperative_share_amount: 300,
    owner_share_amount: 200,
    remarks: 'Paid',
  };

  let modalOpened = false;
  const receiptDialog = makeElement('dialog', { id: 'receipt-dialog' });
  receiptDialog.showModal = () => { modalOpened = true; };
  receiptDialog.close = () => { modalOpened = false; };

  const row = makeElement('tr', {
    class: 'row-clickable',
    'data-collection': JSON.stringify(collectionData),
  });
  const receiptBtn = makeElement('button', {
    type: 'button',
    class: 'btn--sm',
    'data-open-receipt': '',
  });
  row.appendChild(receiptBtn);

  const ids = {
    'receipt-dialog': receiptDialog,
    'rcpt-number': makeElement('span', { id: 'rcpt-number' }),
    'rcpt-status': makeElement('span', { id: 'rcpt-status', class: 'payment-status-paid' }),
    'rcpt-amount': makeElement('strong', { id: 'rcpt-amount' }),
    'rcpt-driver': makeElement('dd', { id: 'rcpt-driver' }),
    'rcpt-taxi': makeElement('dd', { id: 'rcpt-taxi' }),
    'rcpt-owner': makeElement('dd', { id: 'rcpt-owner' }),
    'rcpt-date': makeElement('dd', { id: 'rcpt-date' }),
    'rcpt-recorded-by': makeElement('dd', { id: 'rcpt-recorded-by' }),
    'rcpt-split': makeElement('dd', { id: 'rcpt-split' }),
    'rcpt-remarks': makeElement('dd', { id: 'rcpt-remarks' }),
  };

  globalThis.document = {
    getElementById: (id) => ids[id] || null,
    querySelectorAll: (sel) => {
      if (sel === '.row-clickable[data-collection]') return [row];
      if (sel === '[data-open-receipt]') return [receiptBtn];
      return [];
    },
    querySelector: () => null,
    createElement: (tag) => makeElement(tag),
    addEventListener: () => {},
  };
  globalThis.window = { location: { href: 'http://localhost:8000/collections' } };
  globalThis.history = { replaceState() {} };

  const cashierUrl = new URL('../resources/js/cashier.js', import.meta.url).href + '?v=' + Date.now();
  await import(cashierUrl);

  receiptBtn.dispatchEvent({ type: 'click', target: receiptBtn });
  assert.equal(modalOpened, true, 'Expected clicking [data-open-receipt] button to call receiptDialog.showModal()');
  assert.equal(ids['rcpt-number'].textContent, 'OR-2026-0001');
});

test('H2: mobile card CSS (<= 640px) explicitly preserves [hidden] display:none over tbody tr display:grid', () => {
  const cashierCss = fs.readFileSync(path.join(root, 'resources/css/cashier.css'), 'utf8');
  const dashboardCss = fs.readFileSync(path.join(root, 'resources/css/dashboard.css'), 'utf8');

  assert.match(
    cashierCss,
    /tbody\s+tr\s*\{\s*display:\s*grid;[\s\S]*?tbody\s+tr\[hidden\]\s*\{\s*display:\s*none;/,
    'cashier.css must declare tbody tr[hidden] { display: none; } after tbody tr { display: grid; }'
  );

  assert.match(
    dashboardCss,
    /\.panel--flush\s+tbody\s+tr\s*\{\s*display:\s*grid;[\s\S]*?\.panel--flush\s+tbody\s+tr\[hidden\]\s*\{\s*display:\s*none;/,
    'dashboard.css must declare .panel--flush tbody tr[hidden] { display: none; } after .panel--flush tbody tr { display: grid; }'
  );
});

test('M6: dashboard topbar search filters daily collections and syncs cleanly with section filters', async () => {
  const globalSearch = makeElement('input', { name: 'q', value: '' });
  const topbar = makeElement('div', { class: 'topbar' });
  topbar.appendChild(globalSearch);

  const colMatch = makeElement('tr', { 'data-search-row': '', textContent: 'OR-1001 TX-101 Juan Dela Cruz' });
  const colOther = makeElement('tr', { 'data-search-row': '', textContent: 'OR-1002 TX-202 Pedro Reyes' });
  const colEmpty = makeElement('tr', { id: 'collections-empty-filter', hidden: true });
  const dailyTbody = makeElement('tbody', { id: 'daily-collections-table-body' });
  dailyTbody.querySelectorAll = (sel) => (sel === 'tr[data-search-row]' ? [colMatch, colOther] : []);

  const taxiMatch = makeElement('tr', { 'data-search-row': '', textContent: 'TX-101 Pedro' });
  const taxiTbody = makeElement('tbody', { id: 'taxi-table-body' });
  taxiTbody.querySelectorAll = (sel) => (sel === 'tr[data-search-row]' ? [taxiMatch] : []);

  const ids = {
    'daily-collections-table-body': dailyTbody,
    'collections-empty-filter': colEmpty,
    'taxi-table-body': taxiTbody,
  };

  globalThis.document = {
    getElementById: (id) => ids[id] || null,
    querySelectorAll: () => [],
    querySelector: (sel) => (sel === '.topbar input[name="q"]' ? globalSearch : null),
    createElement: (tag) => makeElement(tag),
  };
  globalThis.window = { confirm: () => true };

  const dashUrl = new URL('../resources/js/dashboard.js', import.meta.url).href + '?v=' + Date.now();
  await import(dashUrl);

  globalSearch.value = 'Juan';
  globalSearch.dispatchEvent({ type: 'input', target: globalSearch });

  assert.equal(colMatch.hidden, false, 'Matching receipt row in #daily-collections must stay visible');
  assert.equal(colOther.hidden, true, 'Non-matching receipt row in #daily-collections must be hidden');
  assert.equal(colEmpty.hidden, true, 'Empty filter row stays hidden when at least one row matches');

  globalSearch.value = 'NONEXISTENT_QUERY';
  globalSearch.dispatchEvent({ type: 'input', target: globalSearch });
  assert.equal(colEmpty.hidden, false, 'Empty filter row must appear when 0 collection rows match');
});

test('M7: users/index.php dialogs wire backdrop click-to-close on dialog.staff-dialog', () => {
  const usersView = fs.readFileSync(path.join(root, 'resources/views/users/index.php'), 'utf8');
  assert.match(
    usersView,
    /event\.target\s*===\s*(dialog|createDialog|editDialog|d)\s*&&/,
    'users/index.php must attach click-outside-to-close (event.target === dialog) backdrop handler to staff dialogs'
  );
});

test('M8: searchable-select preserves label association and accessible name on generated combobox input', async () => {
  const label = makeElement('label', { for: 'taxi-select', textContent: 'Taxi Unit' });
  label.htmlFor = 'taxi-select';

  const select = makeElement('select', { id: 'taxi-select', 'data-searchable-select': '' });
  select.hasAttribute = (k) => k === 'required' || Object.prototype.hasOwnProperty.call(select.attributes, k);
  select.options = [
    makeElement('option', { value: '', textContent: 'Select taxi…' }),
    makeElement('option', { value: '1', textContent: 'TX-101 · ABC-123' }),
  ];

  const parent = makeElement('div');
  parent.appendChild(label);
  parent.appendChild(select);
  select.closest = (sel) => (sel === 'label' ? null : null);

  const rootMock = {
    querySelectorAll: (sel) => (sel === 'select[data-searchable-select]' ? [select] : []),
    querySelector: (sel) => (sel === 'label[for="taxi-select"]' ? label : null),
  };

  globalThis.document = {
    querySelectorAll: () => [],
    querySelector: (sel) => (sel === 'label[for="taxi-select"]' ? label : null),
    createElement: (tag) => makeElement(tag),
    addEventListener: () => {},
  };

  const { initSearchableSelects } = await import(
    new URL('../resources/js/searchable-select.js', import.meta.url).href + '?v=' + Date.now()
  );
  initSearchableSelects(rootMock);

  const wrapper = parent.children.find((c) => c.className === 'searchable-select');
  assert.ok(wrapper, 'Searchable select wrapper should be created');
  const control = wrapper.children[0];
  const comboboxInput = control.children.find((c) => c.getAttribute('role') === 'combobox');
  assert.ok(comboboxInput, 'Combobox input should exist');

  const hasLabelRef =
    (comboboxInput.id && label.getAttribute('for') === comboboxInput.id) ||
    Boolean(comboboxInput.getAttribute('aria-label')) ||
    Boolean(comboboxInput.getAttribute('aria-labelledby'));
  assert.equal(hasLabelRef, true, 'Generated combobox input must have an accessible name via label[for], aria-labelledby, or aria-label');
});
