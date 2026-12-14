/* Forms: the whole form goes to the server as ONE json field, tabs, conditional fields, slugs, uploads,
 * colour fields, live notes. Rich text is in rich.js, repeaters and builders in collections.js. */
(function () {
    'use strict';
    const Admin = window.Admin;

    // ---- form -> object (the same shape PHP builds from a normal post) -------------------------------------------
    function parseName(name) {
        const m = name.match(/^([^\[]+)(.*)$/);
        const parts = [m[1]];
        const re = /\[([^\]]*)\]/g;
        let x;
        while ((x = re.exec(m[2]))) parts.push(x[1]);
        return parts;
    }
    function setPath(container, parts, value) {
        const head = parts[0];
        const rest = parts.slice(1);
        if (!rest.length) { head === '' ? container.push(value) : (container[head] = value); return; }
        let child = container[head];
        if (child === undefined || typeof child !== 'object' || child === null) {
            child = rest[0] === '' ? [] : {};
            container[head] = child;
        }
        setPath(child, rest, value);
    }
    Admin.formToObject = function (form) {
        const root = {};
        for (const [name, value] of new FormData(form).entries()) {
            if (name === '_token' || name === '_method' || name === '_form' || value instanceof File) continue;
            setPath(root, parseName(name), value);
        }
        return root;
    };

    // Big forms (a page with dozens of sections) pass PHP's max_input_vars, which drops fields without a word.
    // One json field has no such limit. The server turns it back into input (App\Admin\Http\Middleware\DecodeFormPayload).
    const KEEP = ['_token', '_method', '_form'];
    function restore(form) {
        form.querySelectorAll('[data-was-disabled]').forEach((el) => { el.disabled = el.dataset.wasDisabled === '1'; delete el.dataset.wasDisabled; });
        form.querySelector('input[name=_form]')?.remove();
        delete form.dataset.submitting;
        form.querySelector('[type=submit].is-loading')?.classList.remove('is-loading');
    }
    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-json-form')) return;
        if (Admin.uploading > 0) {
            e.preventDefault();
            Admin.toast({ type: 'warning', title: 'Please wait', body: 'A file is still uploading.' });
            return;
        }
        if (form.dataset.submitting) { e.preventDefault(); return; }
        form.dataset.submitting = '1';
        let field = form.querySelector('input[name=_form]');
        if (!field) {
            field = document.createElement('input');
            field.type = 'hidden';
            field.name = '_form';
            form.appendChild(field);
        }
        field.value = JSON.stringify(Admin.formToObject(form));
        form.querySelectorAll('input[name], select[name], textarea[name]').forEach((el) => {
            if (KEEP.includes(el.name)) return;
            el.dataset.wasDisabled = el.disabled ? '1' : '0';
            el.disabled = true;
        });
        form.querySelector('[type=submit]')?.classList.add('is-loading');
    });
    window.addEventListener('pageshow', (e) => {
        if (e.persisted) document.querySelectorAll('form[data-json-form]').forEach(restore);
    });

    // Ctrl/Cmd + S saves the form on the page
    document.addEventListener('keydown', (e) => {
        if (!(e.ctrlKey || e.metaKey) || e.key.toLowerCase() !== 's') return;
        const form = document.querySelector('form[data-json-form]');
        if (!form) return;
        e.preventDefault();
        form.requestSubmit();
    });

    // ---- tabs ----------------------------------------------------------------------------------------------------
    function activateTab(tabs, key, remember) {
        tabs.querySelectorAll(':scope > .tab-list > .tab-btn').forEach((b) => {
            const on = b.dataset.tab === key;
            b.classList.toggle('is-active', on);
            b.setAttribute('aria-selected', on ? 'true' : 'false');
        });
        tabs.querySelectorAll(':scope > .tab-panel').forEach((p) => { p.hidden = p.dataset.panel !== key; });
        if (remember) {
            const url = new URL(location.href);
            url.searchParams.set('tab', key);
            history.replaceState(null, '', url);
            const input = document.querySelector('[data-tab-input]');
            if (input) input.value = key;
        }
    }
    Admin.mount((root) => {
        root.querySelectorAll('[data-tabs]').forEach((tabs) => {
            if (tabs.dataset.ready) return;
            tabs.dataset.ready = '1';
            const first = tabs.closest('form')?.querySelector('[data-tabs]') === tabs;
            const wanted = first ? new URL(location.href).searchParams.get('tab') : null;
            const withError = [...tabs.querySelectorAll(':scope > .tab-panel')].find((p) => p.querySelector('.has-error'));
            const buttons = [...tabs.querySelectorAll(':scope > .tab-list > .tab-btn')];
            const key = (withError && withError.dataset.panel)
                || (wanted && buttons.some((b) => b.dataset.tab === wanted) ? wanted : null)
                || buttons[0]?.dataset.tab;
            if (key) activateTab(tabs, key, false);
            const input = document.querySelector('[data-tab-input]');
            if (input && first && key) input.value = key;
        });
    });
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.tab-btn');
        if (!btn) return;
        const tabs = btn.closest('[data-tabs]');
        activateTab(tabs, btn.dataset.tab, tabs.closest('form')?.querySelector('[data-tabs]') === tabs);
    });

    // ---- fields that only show for some values of another field --------------------------------------------------
    function valueOf(form, name) {
        const els = [...form.querySelectorAll('[name="' + CSS.escape(name) + '"]')].filter((el) => el.dataset.swDisabled !== '1');
        if (!els.length) return '';
        const last = els[els.length - 1];
        return last.type === 'checkbox' ? (last.checked ? '1' : '0') : last.value;
    }
    function evalShowWhen(form) {
        form.querySelectorAll('[data-show-when]').forEach((cell) => {
            let cond;
            try { cond = JSON.parse(cell.dataset.showWhen); } catch (e) { return; }
            const show = cond.values.includes(String(valueOf(form, cond.name)));
            if (cell.hidden === !show && cell.dataset.swInit) return;
            cell.dataset.swInit = '1';
            cell.hidden = !show;
            cell.querySelectorAll('input, select, textarea').forEach((el) => {
                if (show) { if (el.dataset.swDisabled === '1') { el.disabled = false; delete el.dataset.swDisabled; } }
                else if (!el.disabled) { el.disabled = true; el.dataset.swDisabled = '1'; }
            });
        });
    }
    Admin.mount((root) => {
        const forms = new Set();
        const own = root.closest ? root.closest('form') : null;
        if (own) forms.add(own);
        if (root.querySelectorAll) root.querySelectorAll('form').forEach((f) => forms.add(f));
        forms.forEach(evalShowWhen);
    });
    document.addEventListener('change', (e) => { const f = e.target.closest('form'); if (f) evalShowWhen(f); });

    // ---- slugs and keys: always made by the server, so the rules live in one place -------------------------------
    const cache = new Map();
    async function ask(text, mode) {
        const k = mode + '|' + text;
        if (!cache.has(k)) {
            try { cache.set(k, (await Admin.request(Admin.meta('admin-slug-url'), { json: { text, mode }, quiet: true })).value); }
            catch (e) { return text; }
        }
        return cache.get(k);
    }
    document.addEventListener('focusin', (e) => {
        if (e.target.matches?.('[data-slug-target], [data-snake-target]')) e.target.dataset.prev = e.target.value;
    });
    document.addEventListener('focusout', async (e) => {
        const el = e.target;
        if (!el.matches?.('input')) return;
        const form = el.closest('form');
        if (el.hasAttribute('data-slug')) {
            if (el.value !== '') el.value = await ask(el.value, 'slug');
            return;
        }
        if (el.hasAttribute('data-slug-target') && form?.dataset.operation === 'create' && el.value !== el.dataset.prev) {
            const target = form.querySelector('[name="' + CSS.escape(el.dataset.slugTarget) + '"]');
            if (!target) return;
            // still the automatic one (empty, or what the old name made): keep it in step with the name
            if (target.value === '' || target.value === await ask(el.dataset.prev || '', 'slug')) target.value = await ask(el.value, 'slug');
        }
        if (el.hasAttribute('data-snake-target') && el.value !== el.dataset.prev) {
            const target = form.querySelector('[name="' + CSS.escape(el.dataset.snakeTarget) + '"]');
            if (target && target.value === '') target.value = await ask(el.value, 'snake');
        }
    });

    // ---- a field that starts as a text made from other fields (Field::autoFill) ------------------------------------
    // data-autofill="{name} | {address}": every {field} must have a value. On a new record the field follows the other
    // fields while the person has not typed their own text in it. The server makes the same text if the field arrives empty.
    function autoText(target, form) {
        let missing = false;
        const text = target.dataset.autofill.replace(/\{([^{}]+)\}/g, (_, name) => {
            const source = form.querySelector('[name="' + CSS.escape(name) + '"]');
            const value = source ? String(source.value).trim() : '';
            if (value === '') missing = true;
            return value;
        });
        if (missing) return '';
        const max = Number(target.getAttribute('maxlength')) || 0;
        return max ? text.slice(0, max).trimEnd() : text;
    }
    function followSources(form, changed) {
        form.querySelectorAll('[data-autofill]').forEach((target) => {
            if (changed && !target.dataset.autofill.includes('{' + changed + '}')) return;
            if (target.value !== '' && target.value !== (target.dataset.auto || '')) return; // the person typed their own text
            target.dataset.auto = target.value = autoText(target, form);
        });
    }
    document.addEventListener('focusout', (e) => {
        const form = e.target.closest?.('form');
        if (form && form.dataset.operation === 'create' && e.target.name) followSources(form, e.target.name);
    });
    Admin.mount((root) => {
        // a form that comes back after a mistake: a text that is still the automatic one keeps following
        root.querySelectorAll('[data-autofill]').forEach((target) => {
            const form = target.closest('form');
            if (form && form.dataset.operation === 'create' && target.value !== '' && target.value === autoText(target, form)) target.dataset.auto = target.value;
        });
    });

    // ---- a select with a search box (Field::searchable) -------------------------------------------------------------
    // The plain <select> stays in the form and keeps the value (the form, "show when" and the live notes read it as before).
    // This is only its face: a button that shows the chosen text and a list with a search box. data-tier on an option:
    // "main" = bold, "sub" = normal and indented, "hidden" = not listed.
    function buildCombo(select) {
        if (select.dataset.comboReady) return;
        select.dataset.comboReady = '1';
        select.classList.add('combo-native');

        const wrap = document.createElement('div');
        wrap.className = 'combo';
        wrap.innerHTML = '<button type="button" class="input combo-trigger" aria-haspopup="listbox" aria-expanded="false"><span class="combo-text"></span></button>'
            + '<div class="combo-panel" hidden><input type="search" class="input combo-search" placeholder="Search…" autocomplete="off" aria-label="Search the list">'
            + '<ul class="combo-list" role="listbox"></ul><p class="combo-empty muted" hidden>Nothing matches.</p></div>';
        select.after(wrap);
        const trigger = wrap.querySelector('.combo-trigger');
        const text = wrap.querySelector('.combo-text');
        const panel = wrap.querySelector('.combo-panel');
        const search = wrap.querySelector('.combo-search');
        const list = wrap.querySelector('.combo-list');
        const empty = wrap.querySelector('.combo-empty');

        const rows = [...select.options].filter((o) => o.dataset.tier !== 'hidden').map((o) => {
            const li = document.createElement('li');
            li.className = 'combo-opt' + (o.dataset.tier ? ' tier-' + o.dataset.tier : '');
            li.setAttribute('role', 'option');
            li.dataset.value = o.value;
            li.textContent = o.textContent.trim();
            list.appendChild(li);
            return li;
        });
        let active = -1;
        const shown = () => rows.filter((li) => !li.hidden);

        function sync() {
            const chosen = select.options[select.selectedIndex];
            text.textContent = chosen ? chosen.textContent.trim() : '';
            trigger.disabled = select.disabled;
            trigger.classList.toggle('is-invalid', select.classList.contains('is-invalid'));
            rows.forEach((li) => li.setAttribute('aria-selected', li.dataset.value === select.value ? 'true' : 'false'));
        }
        function mark(i) {
            const visible = shown();
            if (!visible.length) { active = -1; return; }
            active = (i + visible.length) % visible.length;
            visible.forEach((li, n) => li.classList.toggle('is-active', n === active));
            visible[active].scrollIntoView({ block: 'nearest' });
        }
        function place() {
            const r = trigger.getBoundingClientRect();
            const room = innerHeight - r.bottom;
            panel.style.left = r.left + 'px';
            panel.style.width = r.width + 'px';
            if (room < 340 && r.top > room) { panel.style.top = 'auto'; panel.style.bottom = (innerHeight - r.top + 4) + 'px'; }
            else { panel.style.bottom = 'auto'; panel.style.top = (r.bottom + 4) + 'px'; }
        }
        function open() {
            if (select.disabled || !panel.hidden) return;
            search.value = '';
            rows.forEach((li) => { li.hidden = false; });
            empty.hidden = true;
            panel.hidden = false;
            trigger.setAttribute('aria-expanded', 'true');
            place();
            const at = shown().findIndex((li) => li.dataset.value === select.value);
            mark(at < 0 ? 0 : at);
            search.focus();
        }
        function close(refocus) {
            if (panel.hidden) return;
            panel.hidden = true;
            trigger.setAttribute('aria-expanded', 'false');
            if (refocus) trigger.focus();
        }
        function pick(li) {
            if (!li) return;
            const changed = select.value !== li.dataset.value;
            select.value = li.dataset.value;
            sync();
            close(true);
            if (changed) select.dispatchEvent(new Event('change', { bubbles: true }));
        }

        trigger.addEventListener('click', () => (panel.hidden ? open() : close(true)));
        trigger.addEventListener('keydown', (e) => {
            if (['ArrowDown', 'ArrowUp'].includes(e.key)) { e.preventDefault(); open(); }
        });
        search.addEventListener('input', () => {
            const q = search.value.trim().toLowerCase();
            rows.forEach((li) => { li.hidden = q !== '' && !li.textContent.toLowerCase().includes(q); });
            empty.hidden = shown().length > 0;
            mark(0);
        });
        search.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowDown') { e.preventDefault(); mark(active + 1); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); mark(active - 1); }
            else if (e.key === 'Enter') { e.preventDefault(); pick(shown()[active]); }
            else if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); close(true); }
            else if (e.key === 'Tab') close(false);
        });
        list.addEventListener('mousedown', (e) => e.preventDefault()); // the search box keeps its focus until a row is picked
        list.addEventListener('click', (e) => pick(e.target.closest('.combo-opt')));
        list.addEventListener('mousemove', (e) => {
            const li = e.target.closest('.combo-opt');
            if (li) mark(shown().indexOf(li));
        });
        document.addEventListener('mousedown', (e) => { if (!wrap.contains(e.target)) close(false); });
        window.addEventListener('resize', () => { if (!panel.hidden) place(); });
        window.addEventListener('scroll', () => { if (!panel.hidden) place(); }, true);
        select.addEventListener('change', sync);
        new MutationObserver(sync).observe(select, { attributes: true, attributeFilter: ['disabled', 'class'] });
        sync();
    }
    Admin.mount((root) => {
        if (root.matches?.('select[data-combo]')) buildCombo(root);
        root.querySelectorAll?.('select[data-combo]').forEach(buildCombo);
    });

    // ---- show / hide a password ------------------------------------------------------------------------------------
    document.addEventListener('click', (e) => {
        const b = e.target.closest?.('[data-reveal]');
        if (!b) return;
        const input = b.parentElement.querySelector('input');
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        b.innerHTML = Admin.icon(show ? 'eye-off' : 'eye');
    });

    // ---- colour fields -------------------------------------------------------------------------------------------
    document.addEventListener('input', (e) => {
        const c = e.target.closest?.('[data-color]');
        if (!c) return;
        const sw = c.querySelector('[data-color-swatch]');
        const tx = c.querySelector('[data-color-text]');
        if (e.target === sw) tx.value = sw.value;
        else if (/^#[0-9a-fA-F]{6}$/.test(tx.value)) sw.value = tx.value;
    });

    // ---- the permissions grid of the Roles page ----------------------------------------------------------------------
    // View is the way in: ticking anything else of an area ticks its View, clearing View clears the rest of the area (the
    // server does the same, this only shows it). "All", a column title and "Tick everything" never tick a flag (a box that
    // says what a person is, not what they may do: gets leads); clearing does clear them.
    function settle(box) {
        const row = box.closest('.perm-row');
        const view = row.querySelector('input[data-perm="view"]');
        if (!view) return;
        if (box === view) {
            if (!view.checked) row.querySelectorAll('input[data-perm]').forEach((b) => { b.checked = false; });
        } else if (box.checked) {
            view.checked = true;
        }
    }
    document.addEventListener('change', (e) => {
        const box = e.target.closest?.('[data-perms] input[data-perm]');
        if (box) settle(box);
    });
    document.addEventListener('click', (e) => {
        const btn = e.target.closest?.('[data-perms] [data-perm-row], [data-perms] [data-perm-col], [data-perms] [data-perms-all]');
        if (!btn) return;
        const scope = btn.matches('[data-perm-row]') ? btn.closest('.perm-row') : btn.matches('[data-perm-col]') ? btn.closest('.perm-group') : btn.closest('[data-perms]');
        let boxes = [...scope.querySelectorAll('input[data-perm]')];
        if (btn.matches('[data-perm-col]')) boxes = boxes.filter((b) => b.dataset.perm === btn.dataset.permCol);
        const power = boxes.filter((b) => !('permFlag' in b.dataset));
        const on = btn.matches('[data-perms-all]') ? btn.dataset.permsAll === '1' : !power.every((b) => b.checked);
        boxes.forEach((b) => { if (!on || power.includes(b)) { b.checked = on; settle(b); } });
    });

    // ---- read a text file into another field (SVG code) ----------------------------------------------------------
    document.addEventListener('change', (e) => {
        const input = e.target.closest?.('[data-filereader]');
        if (!input || !input.files[0]) return;
        const maxKb = Number(input.dataset.maxKb || 0);
        if (maxKb && input.files[0].size > maxKb * 1024) {
            Admin.toast({ type: 'danger', title: 'That file is bigger than ' + maxKb + ' KB.' });
            input.value = '';
            return;
        }
        const target = input.closest('form').querySelector('[name="' + CSS.escape(input.dataset.into) + '"]');
        const reader = new FileReader();
        reader.onload = () => {
            if (target) { target.value = String(reader.result); target.dispatchEvent(new Event('input', { bubbles: true })); }
            input.value = '';
        };
        reader.readAsText(input.files[0]);
    });

    // ---- notes and previews that follow the form (the server renders them) ---------------------------------------
    const refreshLive = Admin.debounce(async (form) => {
        const base = form.dataset.liveBase;
        if (!base) return;
        for (const el of form.querySelectorAll('[data-live]')) {
            try {
                const res = await Admin.request(base + '/' + encodeURIComponent(el.dataset.live), {
                    json: { _record: form.dataset.record || null, state: Admin.formToObject(form) }, quiet: true,
                });
                el.innerHTML = res.html;
            } catch (e) { /* keep what is shown */ }
        }
    }, 350);
    document.addEventListener('input', (e) => { const f = e.target.closest?.('form[data-live-base]'); if (f) refreshLive(f); });
    document.addEventListener('change', (e) => { const f = e.target.closest?.('form[data-live-base]'); if (f) refreshLive(f); });

    // ---- uploads: a picked file is sent at once, the form keeps only its stored path -----------------------------
    async function send(file, box) {
        const mb = Number(box.dataset.maxKb || 0) / 1024;
        if (box.dataset.maxKb && file.size > box.dataset.maxKb * 1024) throw new Error('That file is bigger than ' + (mb >= 1 ? Math.round(mb) + ' MB' : box.dataset.maxKb + ' KB') + '.');
        const fd = new FormData();
        fd.append('file', file);
        fd.append('directory', box.dataset.directory || '');
        fd.append('kind', box.dataset.kind || 'image');
        Admin.uploading++;
        try {
            return await Admin.request(Admin.meta('admin-upload-url'), { body: fd, quiet: true });
        } catch (err) {
            throw new Error((err.data && err.data.errors && Object.values(err.data.errors)[0][0]) || err.message || 'The file could not be uploaded.');
        } finally {
            Admin.uploading--;
        }
    }
    function status(box, text, bad) {
        const s = box.querySelector('[data-upload-status]');
        if (!s) return;
        s.textContent = text || '';
        s.classList.toggle('is-error', !!bad);
    }
    function showPreview(box, path, url) {
        const prev = box.querySelector('[data-upload-preview]');
        const kind = box.dataset.kind;
        if (!path) { prev.innerHTML = ''; return; }
        if (kind === 'video') prev.innerHTML = '<video src="' + Admin.esc(url) + '" muted loop playsinline controls preload="metadata"></video>';
        else if (kind === 'document') prev.innerHTML = '<a class="file-chip" href="' + Admin.esc(url) + '" target="_blank" rel="noopener" title="' + Admin.esc(path.split('/').pop()) + '">View uploaded PDF</a>';
        else if (kind === 'file' && !/\.(jpe?g|png|gif|webp|avif|svg|bmp)$/i.test(path)) prev.innerHTML = '<span class="file-chip">' + Admin.esc(path.split('/').pop()) + '</span>';
        else prev.innerHTML = '<img src="' + Admin.esc(url) + '" alt="">';
    }
    document.addEventListener('click', (e) => {
        const pick = e.target.closest('[data-upload-pick]');
        if (pick) { pick.closest('.upload').querySelector('[data-upload-file]').click(); return; }
        const clear = e.target.closest('[data-upload-clear]');
        if (clear) {
            const box = clear.closest('.upload');
            box.querySelector('[data-upload-input]').value = '';
            showPreview(box, '', '');
            clear.hidden = true;
            const label = box.querySelector('[data-upload-pick-label]');
            if (label) label.textContent = label.textContent.replace(/^Replace/, 'Choose');
            return;
        }
        const rm = e.target.closest('[data-thumb-remove]');
        if (rm) rm.closest('[data-thumb]').remove();
    });
    document.addEventListener('change', async (e) => {
        const input = e.target.closest?.('[data-upload-file]');
        if (!input || !input.files.length) return;
        const box = input.closest('.upload');
        const files = [...input.files];
        input.value = '';
        for (const file of files) {
            status(box, 'Uploading ' + file.name + '…');
            try {
                const res = await send(file, box);
                if (box.hasAttribute('data-upload-multi')) {
                    const item = document.createElement('div');
                    item.className = 'thumb-item';
                    item.setAttribute('data-thumb', '');
                    item.innerHTML = '<input type="hidden" name="' + Admin.esc(box.dataset.name) + '" value="' + Admin.esc(res.path) + '">'
                        + '<img src="' + Admin.esc(res.url) + '" alt=""><button type="button" class="thumb-remove" data-thumb-remove title="Remove">' + Admin.icon('x') + '</button>'
                        + '<span class="grip thumb-grip" data-grip title="Drag to reorder">' + Admin.icon('grip') + '</span>';
                    box.querySelector('[data-thumbs]').appendChild(item);
                } else {
                    box.querySelector('[data-upload-input]').value = res.path;
                    showPreview(box, res.path, res.url);
                    const clear = box.querySelector('[data-upload-clear]');
                    if (clear) clear.hidden = false;
                    const label = box.querySelector('[data-upload-pick-label]');
                    if (label) label.textContent = label.textContent.replace(/^Choose/, 'Replace');
                }
                status(box, '');
            } catch (err) {
                status(box, err.message, true);
            }
        }
    });
})();
