/* The list page: search, filters, columns menu, row selection and bulk actions, switches, drag order, row links. */
(function () {
    'use strict';
    const Admin = window.Admin;

    // ---- search and filters --------------------------------------------------------------------------------------
    document.addEventListener('change', (e) => {
        if (e.target.matches?.('[data-autosubmit]')) e.target.form.submit();
    });
    const typed = Admin.debounce((input) => {
        sessionStorage.setItem('admin.search-focus', '1');
        input.form.submit();
    }, 450);
    document.addEventListener('input', (e) => { if (e.target.matches?.('[data-search]')) typed(e.target); });
    Admin.mount((root) => {
        const s = root.querySelector?.('[data-search]');
        if (s && sessionStorage.getItem('admin.search-focus')) {
            sessionStorage.removeItem('admin.search-focus');
            s.focus();
            s.setSelectionRange(s.value.length, s.value.length);
        }
    });

    // ---- columns menu (remembered per list) ----------------------------------------------------------------------
    function applyColumns(list) {
        const key = 'admin.cols.' + list.dataset.resource;
        let stored = null;
        try { stored = JSON.parse(localStorage.getItem(key) || 'null'); } catch (e) { /* ignore */ }
        list.querySelectorAll('[data-col-toggle]').forEach((box) => {
            if (stored && Object.prototype.hasOwnProperty.call(stored, box.dataset.colToggle)) box.checked = !!stored[box.dataset.colToggle];
            list.querySelectorAll('[data-col="' + box.dataset.colToggle + '"]').forEach((c) => { c.hidden = !box.checked; });
        });
    }
    document.addEventListener('change', (e) => {
        const box = e.target.closest?.('[data-col-toggle]');
        if (!box) return;
        const list = box.closest('[data-list]');
        const key = 'admin.cols.' + list.dataset.resource;
        let stored = {};
        try { stored = JSON.parse(localStorage.getItem(key) || '{}') || {}; } catch (err) { /* ignore */ }
        stored[box.dataset.colToggle] = box.checked;
        localStorage.setItem(key, JSON.stringify(stored));
        applyColumns(list);
    });
    Admin.mount((root) => root.querySelectorAll?.('[data-list]').forEach(applyColumns));

    // ---- selecting rows ------------------------------------------------------------------------------------------
    function updateSelection(list) {
        const rows = [...list.querySelectorAll('[data-select-row]')];
        const ids = rows.filter((r) => r.checked).map((r) => r.value);
        const bar = list.querySelector('[data-bulk-bar]');
        if (bar) {
            bar.hidden = ids.length === 0;
            bar.querySelector('[data-bulk-count]').textContent = ids.length;
            bar.querySelectorAll('[data-bulk-ids]').forEach((holder) => {
                holder.innerHTML = ids.map((id) => '<input type="hidden" name="ids[]" value="' + Admin.esc(id) + '">').join('');
            });
        }
        const all = list.querySelector('[data-select-all]');
        if (all) { all.checked = rows.length > 0 && ids.length === rows.length; all.indeterminate = ids.length > 0 && ids.length < rows.length; }
    }
    document.addEventListener('change', (e) => {
        const list = e.target.closest?.('[data-list]');
        if (!list) return;
        if (e.target.matches('[data-select-all]')) list.querySelectorAll('[data-select-row]').forEach((r) => { r.checked = e.target.checked; });
        if (e.target.matches('[data-select-all], [data-select-row]')) updateSelection(list);
    });

    // ---- switches in the list ------------------------------------------------------------------------------------
    document.addEventListener('change', async (e) => {
        const sw = e.target.closest?.('input[data-toggle]');
        if (!sw) return;
        sw.disabled = true;
        try {
            const res = await Admin.request(sw.dataset.url, { json: { field: sw.dataset.field, value: sw.checked ? 1 : 0 } });
            if (res.reload) location.reload();
        } catch (err) {
            sw.checked = !sw.checked;
        } finally {
            sw.disabled = false;
        }
    });

    // ---- a row opens its edit page -------------------------------------------------------------------------------
    document.addEventListener('click', (e) => {
        const row = e.target.closest?.('tr[data-href]');
        if (!row || e.target.closest('a, button, input, label, select, textarea, summary, .switch')) return;
        if (e.ctrlKey || e.metaKey) window.open(row.dataset.href, '_blank');
        else location.href = row.dataset.href;
    });

    // ---- drag order ----------------------------------------------------------------------------------------------
    document.addEventListener('admin:sorted', async (e) => {
        const body = e.target;
        const list = body.closest?.('[data-list]');
        if (!list || !body.matches('[data-sortable-rows]') || !list.dataset.reorderUrl) return;
        const order = [...body.querySelectorAll('tr[data-id]')].map((r) => r.dataset.id);
        try { await Admin.request(list.dataset.reorderUrl, { json: { order } }); } catch (err) { /* the toast says why */ }
    });
})();
