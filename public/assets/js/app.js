/**
 * Utilidades del cliente: peticiones Fetch con CSRF, notificaciones, confirmaciones,
 * formularios y una clase genérica para catálogos CRUD con carga asíncrona.
 */
'use strict';

const App = (() => {
    const cfg = window.APP || { baseUrl: '', csrf: '' };

    /** Construye una URL de la aplicación con parámetros opcionales. */
    function url(path = '', params = null) {
        let u = cfg.baseUrl + '/' + String(path).replace(/^\/+/, '');
        if (params) {
            const qs = new URLSearchParams();
            Object.entries(params).forEach(([k, v]) => {
                if (v !== null && v !== undefined && v !== '' && v !== false) qs.append(k, v === true ? '1' : v);
            });
            const s = qs.toString();
            if (s) u += (u.includes('?') ? '&' : '?') + s;
        }
        return u;
    }

    class ApiError extends Error {
        constructor(message, status, errors = {}) {
            super(message);
            this.status = status;
            this.errors = errors;
        }
    }

    /**
     * Petición asíncrona con Fetch. Envía JSON (o FormData) y el token CSRF.
     * Lanza ApiError con los errores de validación (422) o el mensaje del servidor.
     */
    async function api(path, { method = 'GET', body = null, params = null, signal } = {}) {
        const headers = {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-Token': cfg.csrf,
        };
        let payload = body;
        if (body && !(body instanceof FormData)) {
            headers['Content-Type'] = 'application/json';
            payload = JSON.stringify(body);
        }
        let res;
        try {
            res = await fetch(url(path, params), { method, headers, body: payload, signal, credentials: 'same-origin' });
        } catch (e) {
            if (e.name === 'AbortError') throw e;
            throw new ApiError('No hay conexión con el servidor.', 0);
        }
        let data = null;
        const type = res.headers.get('Content-Type') || '';
        if (type.includes('application/json')) data = await res.json();

        if (res.status === 401) {
            toast('Tu sesión expiró. Redirigiendo al inicio de sesión…', 'warning');
            setTimeout(() => (window.location.href = url('login')), 1200);
            throw new ApiError(data?.message || 'Sesión expirada', 401);
        }
        if (!res.ok) {
            throw new ApiError(data?.message || `Error ${res.status}`, res.status, data?.errors || {});
        }
        return data;
    }

    // ---------------------------------------------------------------
    //  Notificaciones y confirmaciones
    // ---------------------------------------------------------------
    function toast(message, type = 'success') {
        const icons = { success: 'check-circle', danger: 'x-octagon', warning: 'exclamation-triangle', info: 'info-circle' };
        const el = document.createElement('div');
        el.className = `toast align-items-center text-bg-${type} border-0`;
        el.setAttribute('role', 'alert');
        el.innerHTML = `<div class="d-flex"><div class="toast-body"><i class="bi bi-${icons[type] || 'info-circle'} me-2"></i>${escapeHtml(message)}</div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Cerrar"></button></div>`;
        document.getElementById('toasts')?.appendChild(el);
        const t = new bootstrap.Toast(el, { delay: type === 'danger' ? 7000 : 4000 });
        el.addEventListener('hidden.bs.toast', () => el.remove());
        t.show();
    }

    /** Guarda un aviso para mostrarlo en la siguiente página (útil antes de redirigir). */
    function toastNext(message, type = 'success') {
        try {
            const queue = JSON.parse(sessionStorage.getItem('pendingToasts') || '[]');
            queue.push({ message, type });
            sessionStorage.setItem('pendingToasts', JSON.stringify(queue));
        } catch { toast(message, type); }
    }

    function confirmDialog(message, { title = 'Confirmar', confirmText = 'Confirmar', variant = 'danger', html = false } = {}) {
        return new Promise(resolve => {
            const modalEl = document.getElementById('confirmModal');
            const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
            modalEl.querySelector('[data-title]').textContent = title;
            const body = modalEl.querySelector('[data-body]');
            html ? (body.innerHTML = message) : (body.textContent = message);
            const btn = modalEl.querySelector('[data-confirm]');
            btn.className = `btn btn-${variant}`;
            btn.textContent = confirmText;
            let accepted = false;
            const onConfirm = () => { accepted = true; modal.hide(); };
            btn.addEventListener('click', onConfirm, { once: true });
            modalEl.addEventListener('hidden.bs.modal', () => {
                btn.removeEventListener('click', onConfirm);
                resolve(accepted);
            }, { once: true });
            modal.show();
        });
    }

    // ---------------------------------------------------------------
    //  Formato y utilidades
    // ---------------------------------------------------------------
    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }
    const nf = new Intl.NumberFormat('es-MX', { maximumFractionDigits: 2 });
    const mf = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' });
    const qty = v => nf.format(Number(v || 0));
    const money = v => mf.format(Number(v || 0));
    function date(value, withTime = true) {
        if (!value) return '';
        const d = new Date(String(value).replace(' ', 'T'));
        if (isNaN(d)) return value;
        const opts = { day: '2-digit', month: '2-digit', year: 'numeric' };
        if (withTime) Object.assign(opts, { hour: '2-digit', minute: '2-digit' });
        return d.toLocaleString('es-MX', opts);
    }
    function debounce(fn, ms = 350) {
        let t;
        return (...args) => { clearTimeout(t); t = setTimeout(() => fn(...args), ms); };
    }
    const badge = (text, color) => `<span class="badge rounded-pill text-bg-${color}">${escapeHtml(text)}</span>`;
    const activeBadge = active => active ? badge('Activo', 'success') : badge('Inactivo', 'secondary');
    const typeBadge = type => ({
        ENTRADA: '<span class="badge text-bg-success"><i class="bi bi-box-arrow-in-down"></i> Entrada</span>',
        SALIDA: '<span class="badge text-bg-danger"><i class="bi bi-box-arrow-up"></i> Salida</span>',
        TRANSFERENCIA: '<span class="badge text-bg-info"><i class="bi bi-arrow-left-right"></i> Transferencia</span>',
    }[type] || escapeHtml(type));

    // ---------------------------------------------------------------
    //  Formularios
    // ---------------------------------------------------------------
    /** Convierte un formulario a objeto: checkboxes → boolean, name[] → arreglo. */
    function formToObject(form) {
        const data = {};
        for (const el of form.elements) {
            if (!el.name || el.disabled || el.type === 'submit' || el.type === 'button' || el.type === 'file') continue;
            if (el.name.endsWith('[]')) {
                const key = el.name.slice(0, -2);
                data[key] = data[key] || [];
                if ((el.type === 'checkbox' || el.type === 'radio') ? el.checked : true) data[key].push(el.value);
            } else if (el.type === 'checkbox') {
                data[el.name] = el.checked;
            } else if (el.type === 'radio') {
                if (el.checked) data[el.name] = el.value;
            } else {
                data[el.name] = el.value;
            }
        }
        return data;
    }

    function fillForm(form, item) {
        form.reset();
        for (const el of form.elements) {
            if (!el.name || el.type === 'file' || el.type === 'password' || el.name === '_token') continue;
            if (el.name.endsWith('[]')) {
                const values = (item[el.name.slice(0, -2)] || []).map(String);
                el.checked = values.includes(el.value);
            } else if (el.type === 'checkbox') {
                el.checked = Boolean(item[el.name]);
            } else if (item[el.name] !== undefined && item[el.name] !== null) {
                el.value = item[el.name];
            } else if (el.type !== 'hidden') {
                el.value = '';
            }
        }
    }

    function clearErrors(form) {
        form.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
        form.querySelectorAll('.invalid-feedback[data-auto]').forEach(el => el.remove());
        form.querySelector('[data-form-alert]')?.classList.add('d-none');
    }

    /** Marca los campos con error devueltos por el servidor (422). */
    function showErrors(form, errors, message) {
        clearErrors(form);
        let unplaced = [];
        Object.entries(errors || {}).forEach(([field, msg]) => {
            const el = form.querySelector(`[name="${field}"]`) || form.querySelector(`[name="${field}[]"]`);
            if (!el) { unplaced.push(msg); return; }
            el.classList.add('is-invalid');
            const fb = document.createElement('div');
            fb.className = 'invalid-feedback';
            fb.dataset.auto = '1';
            fb.textContent = msg;
            (el.closest('.input-group') || el).insertAdjacentElement('afterend', fb);
        });
        const alert = form.querySelector('[data-form-alert]');
        if (alert && (unplaced.length || (!Object.keys(errors || {}).length && message))) {
            alert.innerHTML = escapeHtml(message || '') + (unplaced.length ? '<ul class="mb-0 mt-1">' + unplaced.map(m => `<li>${escapeHtml(m)}</li>`).join('') + '</ul>' : '');
            alert.classList.remove('d-none');
        }
        form.querySelector('.is-invalid')?.focus();
    }

    function setBusy(button, busy, text = 'Guardando…') {
        if (!button) return;
        if (busy) {
            button.dataset.original = button.innerHTML;
            button.disabled = true;
            button.innerHTML = `<span class="spinner-border spinner-border-sm me-1"></span>${text}`;
        } else {
            button.disabled = false;
            if (button.dataset.original) button.innerHTML = button.dataset.original;
        }
    }

    // ---------------------------------------------------------------
    //  Paginación
    // ---------------------------------------------------------------
    function renderPagination(container, { page, last_page, total, per_page }, onChange) {
        if (!container) return;
        const from = total === 0 ? 0 : (page - 1) * per_page + 1;
        const to = Math.min(page * per_page, total);
        const pages = [];
        const start = Math.max(1, page - 2);
        const end = Math.min(last_page, page + 2);
        for (let i = start; i <= end; i++) pages.push(i);
        const li = (p, label, disabled = false, active = false) =>
            `<li class="page-item ${disabled ? 'disabled' : ''} ${active ? 'active' : ''}"><a class="page-link" href="#" data-page="${p}">${label}</a></li>`;
        container.innerHTML = `
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <small class="text-body-secondary">Mostrando ${from}–${to} de ${total} registro(s)</small>
                <ul class="pagination pagination-sm mb-0">
                    ${li(page - 1, '&laquo;', page <= 1)}
                    ${start > 1 ? li(1, '1') + (start > 2 ? li(page, '…', true) : '') : ''}
                    ${pages.map(p => li(p, p, false, p === page)).join('')}
                    ${end < last_page ? (end < last_page - 1 ? li(page, '…', true) : '') + li(last_page, last_page) : ''}
                    ${li(page + 1, '&raquo;', page >= last_page)}
                </ul>
            </div>`;
        container.querySelectorAll('[data-page]').forEach(a => a.addEventListener('click', e => {
            e.preventDefault();
            const p = Number(a.dataset.page);
            if (!a.parentElement.classList.contains('disabled') && p !== page) onChange(p);
        }));
    }

    // ---------------------------------------------------------------
    //  Página CRUD genérica (listado + modal de alta/edición + eliminación)
    // ---------------------------------------------------------------
    class CrudPage {
        constructor(opts) {
            this.o = Object.assign({ perPage: null, defaults: { active: true } }, opts);
            this.tbody = document.querySelector(opts.tbody);
            this.pagination = document.querySelector(opts.pagination || '#pagination');
            this.filters = opts.filters ? document.querySelector(opts.filters) : null;
            this.modalEl = document.querySelector(opts.modal);
            this.modal = this.modalEl ? bootstrap.Modal.getOrCreateInstance(this.modalEl) : null;
            this.form = this.modalEl?.querySelector('form');
            this.page = 1;
            this.items = new Map();
            this.editingId = null;
            this.controller = null;
            this.bind();
            this.load();
        }

        bind() {
            document.querySelectorAll('[data-action="new"]').forEach(b => b.addEventListener('click', () => this.openNew()));
            if (this.filters) {
                this.filters.addEventListener('input', debounce(() => this.load(1)));
                this.filters.addEventListener('change', () => this.load(1));
                this.filters.addEventListener('submit', e => { e.preventDefault(); this.load(1); });
            }
            this.tbody.addEventListener('click', e => {
                const btn = e.target.closest('[data-action]');
                if (!btn) return;
                const id = Number(btn.dataset.id);
                if (btn.dataset.action === 'edit') this.openEdit(id);
                else if (btn.dataset.action === 'delete') this.remove(id);
                else this.o.onAction?.(btn.dataset.action, this.items.get(id), btn, this);
            });
            this.form?.addEventListener('submit', e => { e.preventDefault(); this.save(); });
        }

        params() {
            const p = this.filters ? formToObject(this.filters) : {};
            return Object.assign(p, { page: this.page });
        }

        async load(page = this.page) {
            this.page = page;
            this.controller?.abort();
            this.controller = new AbortController();
            this.tbody.innerHTML = `<tr><td colspan="${this.o.columns}" class="text-center py-4 text-body-secondary"><span class="spinner-border spinner-border-sm me-2"></span>Cargando…</td></tr>`;
            try {
                const res = await api(this.o.endpoint, { params: this.params(), signal: this.controller.signal });
                this.items = new Map(res.data.map(i => [Number(i.id), i]));
                this.tbody.innerHTML = res.data.length
                    ? res.data.map(i => this.o.renderRow(i)).join('')
                    : `<tr><td colspan="${this.o.columns}" class="text-center py-4 text-body-secondary"><i class="bi bi-inbox fs-3 d-block mb-1"></i>Sin registros</td></tr>`;
                renderPagination(this.pagination, res, p => this.load(p));
                this.o.afterLoad?.(res, this);
            } catch (e) {
                if (e.name === 'AbortError') return;
                this.tbody.innerHTML = `<tr><td colspan="${this.o.columns}" class="text-center text-danger py-4">${escapeHtml(e.message)}</td></tr>`;
            }
        }

        openNew() {
            this.editingId = null;
            this.form.reset();
            clearErrors(this.form);
            fillForm(this.form, this.o.defaults);
            this.modalEl.querySelector('.modal-title').textContent = this.o.titleNew;
            this.o.onOpen?.(null, this);
            this.modal.show();
        }

        async openEdit(id) {
            try {
                const item = await api(`${this.o.endpoint}/${id}`);
                this.editingId = id;
                clearErrors(this.form);
                fillForm(this.form, item);
                this.modalEl.querySelector('.modal-title').textContent = this.o.titleEdit;
                this.o.onOpen?.(item, this);
                this.modal.show();
            } catch (e) {
                toast(e.message, 'danger');
            }
        }

        async save() {
            const btn = this.form.querySelector('[type="submit"]') || this.modalEl.querySelector('[type="submit"]');
            let data = formToObject(this.form);
            if (this.o.beforeSubmit) data = this.o.beforeSubmit(data, this.editingId);
            setBusy(btn, true);
            try {
                const res = this.editingId
                    ? await api(`${this.o.endpoint}/${this.editingId}`, { method: 'PUT', body: data })
                    : await api(this.o.endpoint, { method: 'POST', body: data });
                this.modal.hide();
                toast(res.message);
                this.load(this.editingId ? this.page : 1);
            } catch (e) {
                if (e.status === 422) showErrors(this.form, e.errors, e.message);
                else showErrors(this.form, {}, e.message);
            } finally {
                setBusy(btn, false);
            }
        }

        async remove(id) {
            const item = this.items.get(id);
            const ok = await confirmDialog(this.o.deleteMessage ? this.o.deleteMessage(item) : '¿Eliminar este registro?', {
                title: 'Eliminar', confirmText: 'Eliminar', html: true,
            });
            if (!ok) return;
            try {
                const res = await api(`${this.o.endpoint}/${id}`, { method: 'DELETE' });
                toast(res.message);
                this.load();
            } catch (e) {
                toast(e.message, 'danger');
            }
        }
    }

    /** Botones de acción estándar de una fila según permisos. */
    function rowActions(id, { edit = true, remove = true, extra = '' } = {}) {
        return `<div class="btn-group btn-group-sm" role="group">
            ${extra}
            ${edit ? `<button class="btn btn-outline-primary" data-action="edit" data-id="${id}" title="Editar"><i class="bi bi-pencil"></i></button>` : ''}
            ${remove ? `<button class="btn btn-outline-danger" data-action="delete" data-id="${id}" title="Eliminar"><i class="bi bi-trash"></i></button>` : ''}
        </div>`;
    }

    // ---------------------------------------------------------------
    //  Tema claro/oscuro guardado en cookie (vía Fetch)
    // ---------------------------------------------------------------
    document.addEventListener('DOMContentLoaded', () => {
        // Avisos pendientes de la página anterior (ver toastNext).
        try {
            const pending = JSON.parse(sessionStorage.getItem('pendingToasts') || '[]');
            sessionStorage.removeItem('pendingToasts');
            pending.forEach(t => toast(t.message, t.type));
        } catch { /* sessionStorage no disponible */ }

        const btn = document.getElementById('themeToggle');
        btn?.addEventListener('click', async () => {
            try {
                const res = await api('api/preferencias/tema', { method: 'POST' });
                document.documentElement.setAttribute('data-bs-theme', res.theme);
                btn.querySelector('i').className = res.theme === 'dark' ? 'bi bi-sun' : 'bi bi-moon-stars';
                document.dispatchEvent(new CustomEvent('theme-changed', { detail: res.theme }));
            } catch (e) {
                toast(e.message, 'danger');
            }
        });
    });

    return {
        url, api, ApiError, toast, toastNext, confirmDialog, escapeHtml, qty, money, date, debounce, badge, activeBadge, typeBadge,
        formToObject, fillForm, clearErrors, showErrors, setBusy, renderPagination, CrudPage, rowActions,
    };
})();

window.App = App;
