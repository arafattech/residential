/* Core of the admin scripts: the shared things every page uses. Written once, used everywhere:
 *   Admin.request()  every AJAX call (adds the CSRF token, shows the toast the server sent, handles errors)
 *   Admin.toast()    the small notices in the corner (the server builds the same toasts: App\Admin\Support\Toast)
 *   Admin.confirm()  the one "are you sure" dialog (any form with data-confirm opens it)
 *   Admin.mount()    register code that has to run on a page and on every part added later (a new repeater item)
 */
(function () {
    'use strict';

    const Admin = (window.Admin = window.Admin || {});
    const mounts = [];

    Admin.seq = 0;
    Admin.uploading = 0;

    Admin.mount = (fn) => mounts.push(fn);
    Admin.init = (root) => mounts.forEach((fn) => fn(root || document));

    Admin.meta = (name) => document.querySelector('meta[name="' + name + '"]')?.content || '';
    Admin.csrf = () => Admin.meta('csrf-token');
    Admin.esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    Admin.icon = (name, cls) => '<svg class="icon ' + (cls || '') + '" viewBox="0 0 24 24" aria-hidden="true"><use href="#i-' + name + '"/></svg>';
    Admin.debounce = (fn, ms) => { let t; return (...a) => { clearTimeout(t); t = setTimeout(() => fn(...a), ms); }; };

    // ---- toasts --------------------------------------------------------------------------------------------------
    const TOAST_ICON = { success: 'check-badge', warning: 'warning', danger: 'x-circle', info: 'info' };

    Admin.toast = function (t) {
        const box = document.getElementById('toasts');
        if (!box || !t || !t.title) return;
        const type = TOAST_ICON[t.type] ? t.type : 'info';
        const el = document.createElement('div');
        el.className = 'toast toast-' + type;
        el.setAttribute('role', type === 'danger' ? 'alert' : 'status');
        el.innerHTML = Admin.icon(TOAST_ICON[type])
            + '<div class="toast-text"><div class="toast-title">' + Admin.esc(t.title) + '</div>'
            + (t.body ? '<div class="toast-body">' + Admin.esc(t.body) + '</div>' : '') + '</div>'
            + '<button type="button" class="toast-close" aria-label="Close">' + Admin.icon('x') + '</button>';
        const close = () => { el.classList.add('is-leaving'); setTimeout(() => el.remove(), 220); };
        el.querySelector('.toast-close').addEventListener('click', close);
        box.appendChild(el);
        if (!t.persistent) setTimeout(close, type === 'danger' ? 8000 : 5000);
    };

    // ---- requests ------------------------------------------------------------------------------------------------
    Admin.request = async function (url, opts) {
        opts = opts || {};
        const init = {
            method: opts.method || 'POST',
            credentials: 'same-origin',
            headers: { 'X-CSRF-TOKEN': Admin.csrf(), 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
        };
        if (opts.json !== undefined) {
            init.headers['Content-Type'] = 'application/json';
            init.body = JSON.stringify(opts.json);
        } else if (opts.body) {
            init.body = opts.body;
        }

        let res;
        try {
            res = await fetch(url, init);
        } catch (e) {
            if (!opts.quiet) Admin.toast({ type: 'danger', title: 'No connection', body: 'The server could not be reached. Check your connection and try again.' });
            throw e;
        }
        if (res.redirected && /\/admin\/login/.test(res.url)) {
            location.reload(); // the session ended
            throw new Error('session ended');
        }

        let data = null;
        try { data = await res.json(); } catch (e) { /* not json */ }
        if (data && data.toast && !opts.quiet) Admin.toast(data.toast);

        if (!res.ok) {
            const message = res.status === 419 ? 'Your session expired. Reload the page and try again.'
                : (data && data.errors ? Object.values(data.errors)[0][0] : (data && data.message) || 'Something went wrong (' + res.status + ').');
            if (!opts.quiet && !(data && data.toast)) Admin.toast({ type: 'danger', title: message });
            const err = new Error(message);
            err.status = res.status;
            err.data = data;
            throw err;
        }
        return data;
    };

    // ---- the one confirm dialog ----------------------------------------------------------------------------------
    Admin.confirm = function (o) {
        const dlg = document.getElementById('confirm-dialog');
        if (!dlg || !dlg.showModal) return Promise.resolve(window.confirm(o.title || 'Are you sure?'));
        dlg.querySelector('[data-confirm-title]').textContent = o.title || 'Are you sure?';
        const text = dlg.querySelector('[data-confirm-text]');
        text.textContent = o.text || '';
        text.hidden = !o.text;
        dlg.querySelector('[data-confirm-ok]').textContent = o.button || 'Confirm';
        dlg.querySelector('.modal-box').classList.toggle('is-danger', !!o.danger);
        dlg.returnValue = '';

        return new Promise((resolve) => {
            const done = () => { dlg.removeEventListener('close', done); resolve(dlg.returnValue === 'ok'); };
            dlg.addEventListener('close', done);
            dlg.showModal();
            dlg.querySelector('button[value=cancel]').focus();
        });
    };

    document.addEventListener('submit', async (e) => {
        const form = e.target;
        if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-confirm') || form.dataset.confirmed === '1') return;
        e.preventDefault();
        const ok = await Admin.confirm({
            title: form.dataset.confirmTitle, text: form.dataset.confirmText, button: form.dataset.confirmButton,
            danger: form.hasAttribute('data-confirm-danger'),
        });
        if (!ok) return;
        form.dataset.confirmed = '1';
        e.submitter ? form.requestSubmit(e.submitter) : form.requestSubmit();
    });

    // ---- small page things ---------------------------------------------------------------------------------------
    document.addEventListener('click', (e) => {
        // menus (<details class="menu">) close when the person clicks elsewhere
        document.querySelectorAll('details.menu[open]').forEach((d) => { if (!d.contains(e.target)) d.removeAttribute('open'); });
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') document.querySelectorAll('details.menu[open]').forEach((d) => d.removeAttribute('open'));
    });
    // a menu that would run under the bottom of the window (or the sticky save bar) opens upward instead
    document.addEventListener('toggle', (e) => {
        const d = e.target;
        const panel = d instanceof HTMLDetailsElement && d.classList.contains('menu') && d.open ? d.querySelector('.menu-panel') : null;
        if (!panel) return;
        d.classList.remove('menu-up');
        const box = d.getBoundingClientRect();
        const room = window.innerHeight - box.bottom - 72; // 72 = the sticky save bar
        if (panel.offsetHeight + 6 > room && box.top > room) d.classList.add('menu-up');
    }, true);

    document.addEventListener('DOMContentLoaded', () => {
        const shell = document.getElementById('shell');
        const toggle = document.getElementById('sidebar-toggle');
        if (shell && toggle) {
            if (localStorage.getItem('admin.sidebar') === 'collapsed' && window.innerWidth > 960) shell.classList.add('is-collapsed');
            toggle.addEventListener('click', () => {
                if (window.innerWidth <= 960) { shell.classList.toggle('is-open'); return; }
                shell.classList.toggle('is-collapsed');
                localStorage.setItem('admin.sidebar', shell.classList.contains('is-collapsed') ? 'collapsed' : 'open');
            });
            // a tap on the page closes the phone menu (but not the tap on its own button, which sits inside .main too)
            document.querySelector('.main')?.addEventListener('click', (e) => {
                if (!e.target.closest('#sidebar-toggle')) shell.classList.remove('is-open');
            });
        }

        // The menu scrolls on its own and every link reloads the page: remember where it was (the layout puts it back before the first paint),
        // and make sure the current page's item is in view (a first visit, or the menu got shorter when it was collapsed).
        const nav = document.querySelector('.nav');
        if (nav) {
            const save = () => { try { sessionStorage.setItem('admin.nav.scroll', String(nav.scrollTop)); } catch (e) { /* private mode */ } };
            nav.addEventListener('click', save);
            window.addEventListener('pagehide', save);
            const on = nav.querySelector('.nav-item.is-active');
            if (on) {
                const a = on.getBoundingClientRect();
                const n = nav.getBoundingClientRect();
                if (a.top < n.top) nav.scrollTop -= n.top - a.top + 8;
                else if (a.bottom > n.bottom) nav.scrollTop += a.bottom - n.bottom + 8;
            }
        }

        try {
            JSON.parse(document.getElementById('initial-toasts')?.textContent || '[]').forEach(Admin.toast);
        } catch (e) { /* ignore */ }

        Admin.init(document);
    });
})();
