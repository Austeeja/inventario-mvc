/**
 * Reportes dinámicos: vista previa asíncrona (Fetch) y exportación a Excel, PDF y CSV
 * con los mismos filtros.
 */
'use strict';

document.addEventListener('DOMContentLoaded', () => {
    const filters = document.getElementById('reportFilters');
    if (!filters) return;

    const h = App.escapeHtml;
    const head = document.getElementById('reportHead');
    const body = document.getElementById('reportBody');
    const foot = document.getElementById('reportFoot');
    let type = document.querySelector('[data-report].active')?.dataset.report || 'existencias';
    let controller = null;

    const fmt = (value, kind) => {
        if (value === null || value === undefined || value === '') return '';
        if (kind === 'money') return App.money(value);
        if (kind === 'number') return App.qty(value);
        if (kind === 'date') return App.date(value);
        return h(value);
    };
    const align = kind => (kind === 'money' || kind === 'number') ? 'text-end' : '';

    function toggleFilters() {
        filters.querySelectorAll('[data-for]').forEach(el => {
            const visible = el.dataset.for.split(' ').includes(type);
            el.classList.toggle('d-none', !visible);
            el.querySelectorAll('input, select').forEach(i => (i.disabled = !visible));
        });
    }

    const params = () => App.formToObject(filters);

    async function load() {
        controller?.abort();
        controller = new AbortController();
        const colspan = head.querySelectorAll('th').length || 8;
        body.innerHTML = `<tr><td colspan="${colspan}" class="text-center py-4"><span class="spinner-border spinner-border-sm me-2"></span>Generando…</td></tr>`;
        foot.innerHTML = '';
        if (type === 'kardex' && !filters.product_id.value) {
            head.innerHTML = '';
            body.innerHTML = '<tr><td class="text-center text-body-secondary py-4"><i class="bi bi-arrow-up-circle me-1"></i>Selecciona un producto para generar su kárdex.</td></tr>';
            document.getElementById('reportTitle').textContent = 'Kárdex de producto';
            document.getElementById('reportMeta').textContent = '';
            return;
        }
        try {
            const r = await App.api(`api/reportes/${type}`, { params: params(), signal: controller.signal });
            const cols = Object.entries(r.columns);
            document.getElementById('reportTitle').textContent = r.title;
            document.getElementById('reportMeta').textContent = `${r.rows.length} fila(s)` +
                Object.entries(r.filters || {}).filter(([, v]) => v).map(([k, v]) => ` · ${k}: ${v}`).join('');
            head.innerHTML = `<tr>${cols.map(([, [label, kind]]) => `<th class="${align(kind)}">${h(label)}</th>`).join('')}</tr>`;
            body.innerHTML = r.rows.length
                ? r.rows.map(row => `<tr>${cols.map(([key, [, kind]]) => `<td class="${align(kind)}">${fmt(row[key], kind)}</td>`).join('')}</tr>`).join('')
                : `<tr><td colspan="${cols.length}" class="text-center text-body-secondary py-4">Sin resultados con los filtros seleccionados</td></tr>`;
            foot.innerHTML = r.totals && r.rows.length
                ? `<tr>${cols.map(([key, [, kind]], i) => `<td class="${align(kind)}">${r.totals[key] !== undefined ? (typeof r.totals[key] === 'number' ? fmt(r.totals[key], kind) : h(r.totals[key])) : (i === 0 ? 'TOTAL' : '')}</td>`).join('')}</tr>`
                : '';
        } catch (e) {
            if (e.name === 'AbortError') return;
            body.innerHTML = `<tr><td colspan="8" class="text-center text-danger py-4">${h(e.message)}</td></tr>`;
        }
    }

    document.querySelectorAll('[data-report]').forEach(tab => tab.addEventListener('click', () => {
        document.querySelectorAll('[data-report]').forEach(t => t.classList.remove('active'));
        tab.classList.add('active');
        type = tab.dataset.report;
        toggleFilters();
        load();
    }));

    filters.addEventListener('input', App.debounce(load, 400));
    filters.addEventListener('change', load);
    filters.addEventListener('submit', e => { e.preventDefault(); load(); });

    // La exportación usa una URL GET con los mismos filtros (descarga directa del archivo).
    document.querySelectorAll('[data-export]').forEach(btn => btn.addEventListener('click', () => {
        if (type === 'kardex' && !filters.product_id.value) {
            App.toast('Selecciona un producto para exportar el kárdex.', 'warning');
            return;
        }
        window.location.href = App.url(`reportes/${type}/exportar/${btn.dataset.export}`, params());
    }));

    toggleFilters();
    load();
});
