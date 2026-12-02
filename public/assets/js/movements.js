/**
 * Captura de movimientos (entradas, salidas y transferencias).
 * Los productos y existencias del almacén origen se cargan con Fetch;
 * el registro se envía como JSON y después se suben las evidencias al FTP.
 */
'use strict';

document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('movementForm');
    if (!form) return;

    const type = form.dataset.type;
    const needsSource = type !== 'ENTRADA';
    const costEditable = type === 'ENTRADA';
    const tbody = document.getElementById('items');
    const sourceSel = document.getElementById('source');
    const targetSel = document.getElementById('target');
    const h = App.escapeHtml;
    let products = [];

    async function loadProducts() {
        const warehouseId = needsSource ? sourceSel.value : '';
        try {
            const res = await App.api('api/movimientos/productos', { params: { warehouse_id: warehouseId } });
            products = res.data;
            tbody.querySelectorAll('tr').forEach(refreshRow);
            if (!tbody.children.length && (!needsSource || warehouseId)) addRow();
            document.getElementById('itemsHint').classList.toggle('d-none', !needsSource || !!warehouseId);
        } catch (e) {
            App.toast(e.message, 'danger');
        }
    }

    const productOptions = selected => '<option value="">Selecciona un producto…</option>' + products.map(p => {
        const disabled = needsSource && Number(p.stock) <= 0 && String(p.id) !== String(selected);
        return `<option value="${p.id}" ${String(p.id) === String(selected) ? 'selected' : ''} ${disabled ? 'disabled' : ''}>
            ${h(p.sku)} – ${h(p.name)}${needsSource ? ` (${App.qty(p.stock)} ${h(p.unit)})` : ''}</option>`;
    }).join('');

    function addRow() {
        if (needsSource && !sourceSel.value) {
            App.toast('Selecciona primero el almacén origen.', 'warning');
            sourceSel.focus();
            return;
        }
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td><select class="form-select product-select" required>${productOptions('')}</select></td>
            ${needsSource ? '<td class="text-end align-middle" data-available>—</td>' : ''}
            <td><input type="number" class="form-control" data-qty min="0.01" step="0.01" value="1" required></td>
            <td><div class="input-group"><span class="input-group-text">$</span>
                <input type="number" class="form-control" data-cost min="0" step="0.01" value="0" ${costEditable ? '' : 'readonly tabindex="-1"'}></div></td>
            <td class="text-end align-middle" data-subtotal>$0.00</td>
            <td class="text-end align-middle"><button type="button" class="btn btn-sm btn-outline-danger" data-remove title="Quitar"><i class="bi bi-x-lg"></i></button></td>`;
        tbody.appendChild(tr);
        tr.querySelector('select').focus();
        recalc();
    }

    function refreshRow(tr) {
        const sel = tr.querySelector('select');
        const current = sel.value;
        sel.innerHTML = productOptions(current);
        const p = products.find(x => String(x.id) === sel.value);
        const avail = tr.querySelector('[data-available]');
        if (avail) avail.textContent = p ? `${App.qty(p.stock)} ${p.unit}` : '—';
        recalc();
    }

    function recalc() {
        let qty = 0, total = 0;
        tbody.querySelectorAll('tr').forEach(tr => {
            const q = Number(tr.querySelector('[data-qty]').value || 0);
            const c = Number(tr.querySelector('[data-cost]').value || 0);
            const p = products.find(x => String(x.id) === tr.querySelector('select').value);
            const over = needsSource && p && q > Number(p.stock);
            tr.querySelector('[data-qty]').classList.toggle('is-invalid', over);
            tr.querySelector('[data-subtotal]').textContent = App.money(q * c);
            qty += q;
            total += q * c;
        });
        document.getElementById('totalQty').textContent = App.qty(qty);
        document.getElementById('totalCost').textContent = App.money(total);
    }

    tbody.addEventListener('change', e => {
        const tr = e.target.closest('tr');
        if (e.target.matches('select')) {
            const p = products.find(x => String(x.id) === e.target.value);
            tr.querySelector('[data-cost]').value = p ? Number(p.cost).toFixed(2) : 0;
            refreshRow(tr);
        }
        recalc();
    });
    tbody.addEventListener('input', recalc);
    tbody.addEventListener('click', e => {
        if (e.target.closest('[data-remove]')) {
            e.target.closest('tr').remove();
            recalc();
        }
    });
    document.getElementById('addItem').addEventListener('click', addRow);

    if (needsSource) {
        sourceSel.addEventListener('change', () => {
            if (targetSel && targetSel.value === sourceSel.value) targetSel.value = '';
            if (targetSel) [...targetSel.options].forEach(o => (o.disabled = o.value && o.value === sourceSel.value));
            loadProducts();
        });
    }

    form.addEventListener('submit', async e => {
        e.preventDefault();
        App.clearErrors(form);
        const items = [...tbody.querySelectorAll('tr')].map(tr => ({
            product_id: tr.querySelector('select').value,
            quantity: tr.querySelector('[data-qty]').value,
            unit_cost: tr.querySelector('[data-cost]').value,
        })).filter(i => i.product_id);

        const body = Object.assign(App.formToObject(form), { type, items });
        const btn = form.querySelector('[type="submit"]');
        App.setBusy(btn, true, 'Registrando…');
        try {
            const res = await App.api('api/movimientos', { method: 'POST', body });
            await uploadEvidence(res.data.folio);
            window.location.href = res.redirect;
        } catch (err) {
            App.setBusy(btn, false);
            if (err.status === 422) {
                App.showErrors(form, err.errors, err.message);
                // Errores por partida: items.N.campo
                const rows = [...tbody.querySelectorAll('tr')];
                Object.keys(err.errors).forEach(k => {
                    const m = k.match(/^items\.(\d+)\.(\w+)$/);
                    if (m && rows[m[1]]) rows[m[1]].querySelector(m[2] === 'quantity' ? '[data-qty]' : 'select').classList.add('is-invalid');
                });
            } else {
                App.showErrors(form, {}, err.message);
            }
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    });

    /** Sube las evidencias seleccionadas a la carpeta movimientos/FOLIO del FTP. */
    async function uploadEvidence(folio) {
        const input = document.getElementById('evidence');
        if (form.dataset.canUpload !== '1' || !input || !input.files.length) return;
        const fd = new FormData();
        fd.append('path', `movimientos/${folio}`);
        [...input.files].forEach(f => fd.append('files[]', f));
        // Los avisos se muestran en la página del movimiento (se redirige justo después).
        try {
            const res = await App.api('api/archivos/subir', { method: 'POST', body: fd });
            if (res.message) App.toastNext(`Evidencias: ${res.message}`);
            if (res.errors?.length) App.toastNext('Algunas evidencias no se subieron: ' + res.errors.join(' · '), 'warning');
        } catch (e) {
            // El movimiento ya se registró; solo se avisa del problema con las evidencias.
            const reasons = Array.isArray(e.errors) && e.errors.length ? e.errors.join(' · ') : e.message;
            App.toastNext('El movimiento se registró, pero no se pudieron subir las evidencias: ' + reasons, 'danger');
        }
    }

    if (!needsSource) loadProducts();
});
