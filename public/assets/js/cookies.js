/**
 * Gestión de cookies: establecer, leer, caducar y eliminar mediante Fetch.
 */
'use strict';

document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('cookieForm');
    const rows = document.getElementById('cookieRows');
    const h = App.escapeHtml;

    const showJsCookies = () => {
        document.getElementById('jsCookies').textContent =
            document.cookie ? document.cookie.split('; ').join('\n') : '(ninguna cookie visible para JavaScript)';
    };

    async function load() {
        rows.innerHTML = '<tr><td colspan="4" class="text-center py-3"><span class="spinner-border spinner-border-sm"></span></td></tr>';
        try {
            const res = await App.api('api/cookies');
            rows.innerHTML = res.data.map(c => `<tr>
                <td class="text-mono">${h(c.name)} ${c.protected ? '<i class="bi bi-lock-fill text-secondary" title="Protegida"></i>' : ''}</td>
                <td class="text-mono small text-break" style="max-width:220px">${h(c.value)}</td>
                <td class="small text-body-secondary">${h(c.description)}</td>
                <td class="table-actions">${c.protected ? '' : `<div class="btn-group btn-group-sm">
                    <button class="btn btn-outline-primary" data-read="${h(c.name)}" title="Leer"><i class="bi bi-eye"></i></button>
                    <button class="btn btn-outline-warning" data-expire="${h(c.name)}" title="Caducar"><i class="bi bi-hourglass-split"></i></button>
                    <button class="btn btn-outline-danger" data-delete="${h(c.name)}" title="Eliminar"><i class="bi bi-trash"></i></button>
                </div>`}</td>
            </tr>`).join('') || '<tr><td colspan="4" class="text-center text-body-secondary py-3">Sin cookies</td></tr>';
        } catch (e) {
            rows.innerHTML = `<tr><td colspan="4" class="text-danger text-center py-3">${h(e.message)}</td></tr>`;
        }
        showJsCookies();
    }

    form.addEventListener('submit', async e => {
        e.preventDefault();
        App.clearErrors(form);
        const btn = form.querySelector('[type="submit"]');
        App.setBusy(btn, true, 'Guardando…');
        try {
            const res = await App.api('api/cookies', { method: 'POST', body: App.formToObject(form) });
            App.toast(res.message);
            load();
        } catch (err) {
            App.showErrors(form, err.errors, err.message);
        } finally {
            App.setBusy(btn, false);
        }
    });

    rows.addEventListener('click', async e => {
        const read = e.target.closest('[data-read]');
        const expire = e.target.closest('[data-expire]');
        const del = e.target.closest('[data-delete]');
        try {
            if (read) {
                const name = read.dataset.read;
                const res = await App.api(`api/cookies/${encodeURIComponent(name)}`);
                App.toast(`${res.name} = ${res.value}`, 'info');
            } else if (expire) {
                const name = expire.dataset.expire;
                const seconds = prompt(`¿En cuántos segundos debe caducar "${name}"?`, '30');
                if (!seconds) return;
                const res = await App.api(`api/cookies/${encodeURIComponent(name)}/caducar`, { method: 'POST', body: { seconds } });
                App.toast(res.message, 'warning');
                load();
            } else if (del) {
                const name = del.dataset.delete;
                if (!await App.confirmDialog(`¿Eliminar la cookie "${name}"?`, { title: 'Eliminar cookie', confirmText: 'Eliminar' })) return;
                const res = await App.api(`api/cookies/${encodeURIComponent(name)}`, { method: 'DELETE' });
                App.toast(res.message);
                load();
            }
        } catch (err) {
            App.toast(err.message, 'danger');
        }
    });

    document.getElementById('reloadCookies').addEventListener('click', load);
    load();
});
