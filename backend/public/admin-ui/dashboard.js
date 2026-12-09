/* The dashboard (/admin). Two small things, everything else is plain HTML made on the server:
 *   1. the period picker: choosing a ready-made period reloads at once; "Custom range" shows the two dates
 *   2. the line chart: a vertical line and a small box with the numbers follow the pointer (or the arrow keys)
 * Without this file the page still works: the dates are always shown and there is an Apply button.
 */
(function () {
    'use strict';

    // ---- 1. period picker ------------------------------------------------------------------------------------------
    document.querySelectorAll('[data-period]').forEach((form) => {
        const select = form.querySelector('select[name=range]');
        const custom = form.querySelector('[data-period-custom]');
        if (!select || !custom) return;

        const sync = () => {
            const on = select.value === 'custom';
            custom.hidden = !on;
            // dates that are not used stay out of the address
            custom.querySelectorAll('input').forEach((input) => { input.disabled = !on; input.required = on; });
        };
        select.addEventListener('change', () => {
            sync();
            if (select.value !== 'custom') form.requestSubmit();
            else custom.querySelector('input')?.focus();
        });
        sync();
    });

    // ---- 2. line chart hover ---------------------------------------------------------------------------------------
    document.querySelectorAll('[data-line-chart]').forEach((canvas) => {
        let chart;
        try { chart = JSON.parse(canvas.dataset.chart || ''); } catch (e) { return; }
        const points = chart.points || [];
        if (!points.length) return;

        const cross = canvas.querySelector('[data-cross]');
        const tip = canvas.querySelector('[data-tip]');
        const dots = [...canvas.querySelectorAll('[data-hover-dot]')];
        let current = -1;

        const hide = () => {
            current = -1;
            cross.hidden = tip.hidden = true;
            dots.forEach((d) => { d.hidden = true; });
        };

        const show = (i) => {
            if (i === current) return;
            current = i;
            const p = points[i];
            cross.style.left = p.x + '%';
            dots.forEach((d, k) => { d.style.left = p.x + '%'; d.style.top = p.ys[k] + '%'; d.hidden = false; });

            // names come from the data: text nodes only, never HTML
            tip.replaceChildren();
            const title = document.createElement('div');
            title.className = 'viz-tip-title';
            title.textContent = p.label;
            tip.append(title);
            chart.series.forEach((s, k) => {
                const row = document.createElement('div');
                row.className = 'viz-tip-row';
                const key = document.createElement('span');
                key.className = 'viz-key is-line';
                key.style.setProperty('--c', 'var(--viz-' + s.slot + ')');
                const value = document.createElement('strong');
                value.textContent = p.values[k];
                const name = document.createElement('span');
                name.textContent = s.label;
                row.append(key, value, name);
                tip.append(row);
            });
            tip.hidden = cross.hidden = false;
            // the box sits left of the line in the right half of the chart, so it never leaves the card
            tip.style.left = p.x > 55 ? 'auto' : 'calc(' + p.x + '% + 12px)';
            tip.style.right = p.x > 55 ? 'calc(' + (100 - p.x) + '% + 12px)' : 'auto';
        };

        const nearest = (clientX) => {
            const box = canvas.getBoundingClientRect();
            const at = ((clientX - box.left) / box.width) * 100;
            let best = 0;
            points.forEach((p, i) => { if (Math.abs(p.x - at) < Math.abs(points[best].x - at)) best = i; });
            return best;
        };

        canvas.addEventListener('pointermove', (e) => show(nearest(e.clientX)));
        canvas.addEventListener('pointerdown', (e) => show(nearest(e.clientX)));
        canvas.addEventListener('pointerleave', () => { if (document.activeElement !== canvas) hide(); });
        canvas.addEventListener('focus', () => show(points.length - 1));
        canvas.addEventListener('blur', hide);
        canvas.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowLeft' || e.key === 'ArrowRight') {
                e.preventDefault();
                show(Math.min(points.length - 1, Math.max(0, (current < 0 ? points.length - 1 : current) + (e.key === 'ArrowRight' ? 1 : -1))));
            } else if (e.key === 'Escape') {
                hide();
            }
        });
    });
})();
