/* The rich text field: a small editor (bold, headings, lists, links ...). It keeps the HTML in a hidden textarea,
 * which is what the form sends; the server cleans it again (App\Support\Html::clean). */
(function () {
    'use strict';
    const Admin = window.Admin;

    const ALLOWED = new Set(['P', 'BR', 'B', 'STRONG', 'I', 'EM', 'U', 'UL', 'OL', 'LI', 'H2', 'H3', 'H4', 'H5', 'HR', 'A', 'BLOCKQUOTE']);
    const DROP = new Set(['SCRIPT', 'STYLE', 'IFRAME', 'OBJECT', 'EMBED', 'TEMPLATE', 'NOSCRIPT']);

    function clean(node) {
        [...node.childNodes].forEach((ch) => {
            if (ch.nodeType === 3) return;
            if (ch.nodeType !== 1 || DROP.has(ch.tagName)) { ch.remove(); return; }
            clean(ch);
            if (!ALLOWED.has(ch.tagName)) {
                while (ch.firstChild) ch.parentNode.insertBefore(ch.firstChild, ch);
                ch.remove();
                return;
            }
            [...ch.attributes].forEach((a) => {
                const keep = ch.tagName === 'A' && a.name === 'href' && /^(https?:|mailto:|tel:|\/|#)/i.test(a.value.trim());
                if (!keep) ch.removeAttribute(a.name);
            });
        });
    }
    function sanitize(html) {
        const doc = new DOMParser().parseFromString('<body>' + html + '</body>', 'text/html');
        clean(doc.body);
        return doc.body.innerHTML;
    }

    const parts = (el) => ({ box: el.closest('[data-rich]'), body: el.closest('[data-rich]').querySelector('.rich-body'), input: el.closest('[data-rich]').querySelector('.rich-input') });

    function sync(box) {
        const body = box.querySelector('.rich-body');
        const html = body.innerHTML.trim();
        const empty = html === '' || html === '<br>' || /^<(p|div)>(<br>)?<\/(p|div)>$/i.test(html);
        box.querySelector('.rich-input').value = empty ? '' : html;
    }

    Admin.mount((root) => {
        root.querySelectorAll('[data-rich]:not([data-ready])').forEach((box) => {
            box.dataset.ready = '1';
            const body = box.querySelector('.rich-body');
            body.innerHTML = sanitize(box.querySelector('.rich-input').value || '');
        });
        try { document.execCommand('defaultParagraphSeparator', false, 'p'); } catch (e) { /* ignore */ }
    });

    document.addEventListener('input', (e) => {
        const body = e.target.closest?.('.rich-body');
        if (body) sync(body.closest('[data-rich]'));
    });
    document.addEventListener('focusout', (e) => {
        const body = e.target.closest?.('.rich-body');
        if (body) sync(body.closest('[data-rich]'));
    });
    document.addEventListener('paste', (e) => {
        const body = e.target.closest?.('.rich-body');
        if (!body) return;
        e.preventDefault();
        const html = e.clipboardData.getData('text/html');
        const text = e.clipboardData.getData('text/plain');
        document.execCommand('insertHTML', false, html ? sanitize(html) : Admin.esc(text).replace(/\n/g, '<br>'));
    });

    function activeStates(box) {
        const block = (document.queryCommandValue('formatBlock') || '').toLowerCase();
        box.querySelectorAll('.rich-btn').forEach((b) => {
            const c = b.dataset.cmd;
            let on = false;
            try {
                if (c === 'bold' || c === 'italic' || c === 'underline') on = document.queryCommandState(c);
                else if (c === 'bulletList') on = document.queryCommandState('insertUnorderedList');
                else if (c === 'orderedList') on = document.queryCommandState('insertOrderedList');
                else if (c === 'h2' || c === 'h3' || c === 'blockquote') on = block === c;
            } catch (err) { /* ignore */ }
            b.classList.toggle('is-on', on);
        });
    }
    document.addEventListener('selectionchange', () => {
        const sel = document.getSelection();
        const box = sel && sel.anchorNode && (sel.anchorNode.nodeType === 1 ? sel.anchorNode : sel.anchorNode.parentElement)?.closest?.('[data-rich]');
        if (box) activeStates(box);
    });

    let saved = null;
    document.addEventListener('mousedown', (e) => { if (e.target.closest?.('.rich-toolbar')) e.preventDefault(); });
    document.addEventListener('click', (e) => {
        const btn = e.target.closest?.('.rich-btn');
        if (btn) {
            const { box, body } = parts(btn);
            const cmd = btn.dataset.cmd;
            if (cmd === 'link') {
                const sel = getSelection();
                saved = sel.rangeCount ? sel.getRangeAt(0).cloneRange() : null;
                const panel = box.querySelector('.rich-link');
                panel.hidden = !panel.hidden;
                if (!panel.hidden) {
                    const a = sel.anchorNode && (sel.anchorNode.nodeType === 1 ? sel.anchorNode : sel.anchorNode.parentElement)?.closest('a');
                    const inp = panel.querySelector('[data-link-input]');
                    inp.value = a ? a.getAttribute('href') : '';
                    inp.focus();
                }
                return;
            }
            body.focus();
            const toggleBlock = (tag) => document.execCommand('formatBlock', false, (document.queryCommandValue('formatBlock') || '').toLowerCase() === tag ? 'p' : tag);
            const run = {
                bold: () => document.execCommand('bold'), italic: () => document.execCommand('italic'), underline: () => document.execCommand('underline'),
                h2: () => toggleBlock('h2'), h3: () => toggleBlock('h3'), blockquote: () => toggleBlock('blockquote'),
                bulletList: () => document.execCommand('insertUnorderedList'), orderedList: () => document.execCommand('insertOrderedList'),
                undo: () => document.execCommand('undo'), redo: () => document.execCommand('redo'),
            }[cmd];
            if (run) run();
            sync(box);
            activeStates(box);
            return;
        }

        const apply = e.target.closest?.('[data-link-apply]');
        const remove = e.target.closest?.('[data-link-remove]');
        if (apply || remove) {
            const { box, body } = parts(apply || remove);
            const panel = box.querySelector('.rich-link');
            body.focus();
            if (saved) { const sel = getSelection(); sel.removeAllRanges(); sel.addRange(saved); }
            const url = panel.querySelector('[data-link-input]').value.trim();
            if (remove || url === '') document.execCommand('unlink');
            else if (/^(https?:|mailto:|tel:|\/|#)/i.test(url)) document.execCommand('createLink', false, url);
            panel.hidden = true;
            sync(box);
        }
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && e.target.matches?.('[data-link-input]')) {
            e.preventDefault();
            e.target.closest('.rich-link').querySelector('[data-link-apply]').click();
        }
    });
})();
