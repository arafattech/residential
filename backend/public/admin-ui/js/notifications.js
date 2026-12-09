/* The bell: shows the notifications of the signed-in person, refreshes by itself. */
(function () {
    'use strict';
    const Admin = window.Admin;
    const root = () => document.getElementById('notif');

    function render(data) {
        const n = root();
        if (!n) return;
        const count = n.querySelector('[data-notif-count]');
        count.textContent = data.unread > 99 ? '99+' : data.unread;
        count.hidden = !data.unread;
        const list = n.querySelector('[data-notif-list]');
        if (!data.items.length) { list.innerHTML = '<p class="notif-empty">No notifications.</p>'; return; }
        list.innerHTML = data.items.map((i) =>
            '<a class="notif-item s-' + Admin.esc(i.status) + ' ' + (i.read ? 'is-read' : 'is-unread') + '" href="' + Admin.esc(i.url || '#') + '" data-id="' + Admin.esc(i.id) + '">'
            + '<div class="notif-title">' + Admin.esc(i.title) + '</div>'
            + (i.body ? '<div class="notif-body">' + Admin.esc(i.body) + '</div>' : '')
            + '<div class="notif-at">' + Admin.esc(i.at || '') + '</div></a>').join('');
    }

    async function load() {
        const n = root();
        if (!n || document.hidden) return;
        try { render(await Admin.request(n.dataset.feed, { method: 'GET', quiet: true })); } catch (e) { /* try again later */ }
    }

    document.addEventListener('DOMContentLoaded', () => {
        const n = root();
        if (!n) return;
        load();
        setInterval(load, 30000);

        n.querySelector('[data-notif-toggle]').addEventListener('click', (e) => {
            const panel = n.querySelector('[data-notif-panel]');
            panel.hidden = !panel.hidden;
            e.currentTarget.setAttribute('aria-expanded', panel.hidden ? 'false' : 'true');
            if (!panel.hidden) load();
        });
        document.addEventListener('click', (e) => { if (!n.contains(e.target)) n.querySelector('[data-notif-panel]').hidden = true; });

        n.querySelector('[data-notif-read-all]').addEventListener('click', async () => {
            try { await Admin.request(n.dataset.readAll, { quiet: true }); } catch (e) { /* ignore */ }
            load();
        });
        n.querySelector('[data-notif-clear]').addEventListener('click', async () => {
            try { await Admin.request(n.dataset.clear, { method: 'DELETE', quiet: true }); } catch (e) { /* ignore */ }
            load();
        });
        n.querySelector('[data-notif-list]').addEventListener('click', async (e) => {
            const a = e.target.closest('.notif-item');
            if (!a) return;
            e.preventDefault();
            try { await Admin.request(n.dataset.readUrl + '/' + a.dataset.id + '/read', { quiet: true }); } catch (err) { /* open it anyway */ }
            if (a.getAttribute('href') && a.getAttribute('href') !== '#') location.href = a.getAttribute('href');
            else load();
        });
    });
})();
