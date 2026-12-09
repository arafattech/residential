/* Repeaters and builders (lists of items / sections inside a form) and drag-to-reorder for lists, rows and pictures.
 * Items are rendered by the server; a <template> holds a blank one. "__I<depth>__" in it becomes a fresh key. */
(function () {
    'use strict';
    const Admin = window.Admin;

    const itemsOf = (c) => c.querySelector(':scope > [data-items]');
    const itemList = (c) => [...itemsOf(c).children].filter((el) => el.hasAttribute('data-item'));
    const collectionOf = (el) => el.closest('[data-collection]');

    function titleOf(item) {
        const src = item.querySelector('[data-title-source]');
        const out = item.querySelector(':scope > .item-head [data-item-title]');
        if (!out) return;
        const v = src ? src.value.trim() : '';
        out.textContent = v || (out.closest('.block') ? '' : out.dataset.fallback || '');
    }

    function refresh(c) {
        const items = itemList(c);
        const max = Number(c.dataset.max || 0);
        const min = Number(c.dataset.min || 0);
        const add = c.querySelector(':scope > .collection-foot [data-add]');
        if (add) add.disabled = !!max && items.length >= max;
        items.forEach((item, i) => {
            const rm = item.querySelector(':scope > .item-head [data-remove], :scope > .item-simple-row [data-remove]');
            if (rm) rm.disabled = items.length <= min;
            // a copy would go over the limit of the list, or over the limit of this kind of section
            const copy = item.querySelector(':scope > .item-head [data-clone]');
            if (copy) {
                const blockMax = Number(item.dataset.blockMax || 0);
                copy.disabled = (!!max && items.length >= max)
                    || (!!blockMax && items.filter((it) => it.dataset.blockType === item.dataset.blockType).length >= blockMax);
            }
            item.querySelector(':scope > .item-head [data-move=up]')?.toggleAttribute('disabled', i === 0);
            item.querySelector(':scope > .item-head [data-move=down]')?.toggleAttribute('disabled', i === items.length - 1);
        });
        const empty = c.querySelector(':scope > [data-empty]');
        if (empty) empty.hidden = items.length > 0;
        c.querySelectorAll(':scope > .collection-foot [data-add-block]').forEach((b) => {
            const m = Number(b.dataset.blockMax || 0);
            b.disabled = !!m && items.filter((it) => it.dataset.blockType === b.dataset.addBlock).length >= m;
        });
    }

    function freshKey() { return 'n' + (++Admin.seq) + Math.random().toString(36).slice(2, 5); }

    function add(c, template) {
        const html = template.innerHTML.split('__I' + c.dataset.depth + '__').join(freshKey());
        const wrap = document.createElement('div');
        wrap.innerHTML = html.trim();
        const item = wrap.firstElementChild;
        itemsOf(c).appendChild(item);
        Admin.init(item);
        itemList(c).forEach(titleOf);
        refresh(c);
        item.querySelector('input:not([type=hidden]), textarea, select')?.focus({ preventScroll: true });
        item.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function clone(c, item) {
        const oldPrefix = item.dataset.prefix;
        const newSeg = freshKey();
        const newPrefix = oldPrefix.replace(/\[[^\]]*\]$/, '[' + newSeg + ']');
        // names (and the data-* that mention them) carry the prefix; element ids carry the same text without the brackets
        const idOf = (p) => 'f-' + p.replace(/[^A-Za-z0-9_]+/g, '-').replace(/^-+|-+$/g, '');
        const wrap = document.createElement('div');
        wrap.innerHTML = item.outerHTML.split(oldPrefix).join(newPrefix).split(idOf(oldPrefix)).join(idOf(newPrefix));
        const copy = wrap.firstElementChild;
        // typed values are not in the markup: copy them over, control by control
        const from = item.querySelectorAll('input, textarea, select');
        const to = copy.querySelectorAll('input, textarea, select');
        from.forEach((el, i) => {
            if (!to[i]) return;
            if (el.type === 'checkbox' || el.type === 'radio') to[i].checked = el.checked;
            else to[i].value = el.value;
        });
        // a copied section is a new section: the server gives it its own id
        copy.querySelectorAll('[data-block-type] > input[type=hidden][name$="[id]"]').forEach((el) => { el.value = ''; });
        copy.querySelectorAll('[data-ready]').forEach((el) => el.removeAttribute('data-ready'));
        copy.querySelectorAll('[data-item]').forEach((el) => el.classList.remove('is-collapsed'));
        item.after(copy);
        Admin.init(copy);
        itemList(c).forEach(titleOf);
        refresh(c);
    }

    document.addEventListener('click', (e) => {
        const t = e.target.closest('[data-add],[data-add-block],[data-remove],[data-move],[data-collapse],[data-clone]');
        if (!t || t.disabled) return;
        const item = t.closest('[data-item]');
        const c = t.hasAttribute('data-add') || t.hasAttribute('data-add-block') ? collectionOf(t) : (item && collectionOf(item.parentElement));
        if (!c) return;

        if (t.hasAttribute('data-add')) {
            add(c, c.querySelector(':scope > template[data-template]'));
        } else if (t.hasAttribute('data-add-block')) {
            add(c, c.querySelector(':scope > template[data-type="' + t.dataset.addBlock + '"]'));
            t.closest('details')?.removeAttribute('open');
        } else if (t.hasAttribute('data-remove')) {
            item.remove();
            refresh(c);
        } else if (t.hasAttribute('data-move')) {
            const up = t.dataset.move === 'up';
            const sibling = up ? item.previousElementSibling : item.nextElementSibling;
            if (sibling) up ? sibling.before(item) : sibling.after(item);
            refresh(c);
            item.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        } else if (t.hasAttribute('data-collapse')) {
            item.classList.toggle('is-collapsed');
        } else if (t.hasAttribute('data-clone')) {
            clone(c, item);
        }
    });

    document.addEventListener('input', (e) => {
        if (e.target.matches?.('[data-title-source]')) titleOf(e.target.closest('[data-item]'));
    });

    Admin.mount((root) => {
        // an item that is folded away but holds a mistake is opened, so the message is seen
        root.querySelectorAll('.item.is-collapsed').forEach((item) => { if (item.querySelector('.has-error')) item.classList.remove('is-collapsed'); });
        root.querySelectorAll('[data-item]').forEach(titleOf);
        root.querySelectorAll('[data-collection]').forEach(refresh);
        if (root.matches?.('[data-item]')) titleOf(root);
    });

    // ---- drag to reorder (collection items, list rows, pictures) -------------------------------------------------
    const DRAGGABLE = '[data-item], [data-thumb], tr[data-id]';
    let drag = null;

    document.addEventListener('mousedown', (e) => {
        const grip = e.target.closest('[data-grip]');
        const item = grip && grip.closest(DRAGGABLE);
        if (item) { item.draggable = true; item.dataset.armed = '1'; }
    });
    const disarm = () => document.querySelectorAll('[data-armed]').forEach((el) => { el.draggable = false; delete el.dataset.armed; });
    document.addEventListener('mouseup', disarm);
    document.addEventListener('dragstart', (e) => {
        const item = e.target.closest && e.target.closest(DRAGGABLE);
        if (!item || !item.dataset.armed) return;
        drag = { el: item, parent: item.parentElement, over: null, after: false };
        item.classList.add('is-dragging');
        e.dataTransfer.effectAllowed = 'move';
        e.dataTransfer.setData('text/plain', 'x');
    });
    document.addEventListener('dragover', (e) => {
        if (!drag) return;
        let over = e.target;
        while (over && over.parentElement !== drag.parent) over = over.parentElement;
        if (!over || over === drag.el || !over.matches?.(DRAGGABLE)) return;
        e.preventDefault();
        const r = over.getBoundingClientRect();
        const grid = drag.parent.classList.contains('thumb-grid');
        drag.after = grid ? e.clientX > r.left + r.width / 2 : e.clientY > r.top + r.height / 2;
        if (drag.over && drag.over !== over) drag.over.classList.remove('drop-before', 'drop-after');
        drag.over = over;
        over.classList.toggle('drop-after', drag.after);
        over.classList.toggle('drop-before', !drag.after);
    });
    document.addEventListener('drop', (e) => {
        if (!drag || !drag.over) return;
        e.preventDefault();
        drag.after ? drag.over.after(drag.el) : drag.over.before(drag.el);
    });
    document.addEventListener('dragend', () => {
        if (!drag) return;
        const { el, parent, over } = drag;
        el.classList.remove('is-dragging');
        over?.classList.remove('drop-before', 'drop-after');
        drag = null;
        disarm();
        const c = collectionOf(parent);
        if (c && parent.hasAttribute('data-items')) refresh(c);
        parent.dispatchEvent(new CustomEvent('admin:sorted', { bubbles: true }));
    });
})();
