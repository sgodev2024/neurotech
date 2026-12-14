(function (root, factory) {
    'use strict';
    const api = factory();
    if (typeof module === 'object' && module.exports) {
        module.exports = api;
    }
    if (root && root.document) {
        const boot = function () {
            root.document.querySelectorAll('[data-brand-product-picker]').forEach(function (form) {
                api.attachPicker(form, root);
            });
        };
        if (root.document.readyState === 'loading') {
            root.document.addEventListener('DOMContentLoaded', boot);
        } else {
            boot();
        }
    }
}(typeof window === 'undefined' ? null : window, function () {
    'use strict';

    function validId(value) {
        const id = String(value == null ? '' : value);
        return /^[1-9]\d*$/.test(id) ? id : null;
    }

    function createSelection(initial, assignedIds) {
        const assigned = new Set((assignedIds || []).map(validId).filter(Boolean));
        const entries = new Map();
        const selection = {
            set: function (value, name, checked) {
                const id = validId(value);
                if (!id || assigned.has(id)) return;
                if (checked) {
                    entries.set(id, { id: id, name: typeof name === 'string' && name ? name : '#' + id });
                } else {
                    entries.delete(id);
                }
            },
            has: function (value) { return entries.has(String(value)); },
            values: function () { return Array.from(entries.values()); },
            ids: function () { return Array.from(entries.keys()); },
            size: function () { return entries.size; }
        };
        if (Array.isArray(initial)) {
            initial.forEach(function (item) {
                if (item && typeof item === 'object') selection.set(item.id, item.name, true);
                else selection.set(item, null, true);
            });
        }
        return selection;
    }

    function parseArray(value) {
        try {
            const parsed = JSON.parse(value || '[]');
            return Array.isArray(parsed) ? parsed : [];
        } catch (error) {
            return [];
        }
    }

    function attachPicker(form, win) {
        if (form.dataset.pickerReady === '1') return;
        form.dataset.pickerReady = '1';
        const doc = win.document;
        const key = form.dataset.storageKey;
        const assignedIds = parseArray(form.dataset.assignedIds);
        const checkboxes = Array.from(form.querySelectorAll('.available-prod-check'));
        const checkAll = form.querySelector('#checkAllAvailable');
        const count = form.querySelector('[data-selection-count]');
        const list = form.querySelector('[data-selection-list]');
        const inputs = form.querySelector('[data-selection-inputs]');
        let storageAvailable = true;

        function readStored() {
            try { return parseArray(win.sessionStorage.getItem(key)); }
            catch (error) { storageAvailable = false; return []; }
        }
        if (form.dataset.clearSelection === '1') {
            try { win.sessionStorage.removeItem(key); }
            catch (error) { storageAvailable = false; }
        }
        let selection = createSelection(readStored(), assignedIds);
        parseArray(form.dataset.initialSelection).forEach(function (id) {
            selection.set(id, null, true);
        });
        checkboxes.forEach(function (checkbox) {
            // Hidden payload includes selections from all pages without duplicate values.
            checkbox.removeAttribute('name');
            if (selection.has(checkbox.value)) selection.set(checkbox.value, checkbox.dataset.productName, true);
            checkbox.addEventListener('change', function () {
                selection.set(checkbox.value, checkbox.dataset.productName, checkbox.checked);
                persist();
                render();
            });
        });

        function persist() {
            try {
                win.sessionStorage.setItem(key, JSON.stringify(selection.values()));
                storageAvailable = true;
            } catch (error) {
                storageAvailable = false;
            }
        }

        function render() {
            checkboxes.forEach(function (checkbox) { checkbox.checked = selection.has(checkbox.value); });
            if (checkAll) {
                const checked = checkboxes.filter(function (checkbox) { return checkbox.checked; }).length;
                checkAll.checked = checkboxes.length > 0 && checked === checkboxes.length;
                checkAll.indeterminate = checked > 0 && checked < checkboxes.length;
            }
            count.textContent = String(selection.size());
            list.textContent = '';
            inputs.textContent = '';
            const input = doc.createElement('input');
            input.type = 'hidden';
            input.name = 'product_ids';
            input.value = selection.ids().join(',');
            inputs.appendChild(input);
            selection.values().forEach(function (item) {
                const row = doc.createElement('li');
                row.appendChild(doc.createTextNode(item.name + ' '));
                const remove = doc.createElement('button');
                remove.type = 'button';
                remove.className = 'btn btn-link btn-sm text-danger p-0 ms-1';
                remove.textContent = 'Bỏ chọn';
                remove.setAttribute('aria-label', 'Bỏ chọn ' + item.name);
                remove.addEventListener('click', function () {
                    selection.set(item.id, null, false);
                    persist();
                    render();
                });
                row.appendChild(remove);
                list.appendChild(row);
            });
        }

        if (checkAll) {
            checkAll.addEventListener('change', function () {
                checkboxes.forEach(function (checkbox) {
                    selection.set(checkbox.value, checkbox.dataset.productName, checkAll.checked);
                });
                persist();
                render();
            });
        }
        form.addEventListener('submit', function (event) {
            if (selection.size() === 0) {
                event.preventDefault();
                win.alert('Vui lòng chọn ít nhất một sản phẩm để thêm vào nhãn hàng.');
                return;
            }
            persist();
            render();
            // Keep the draft until the server confirms a successful save on the next page.
        });
        win.addEventListener('pageshow', function (event) {
            if (event.persisted && storageAvailable) {
                selection = createSelection(readStored(), assignedIds);
                render();
            }
        });
        persist();
        render();
        return { selection: function () { return selection; } };
    }

    return { createSelection: createSelection, attachPicker: attachPicker };
}));
