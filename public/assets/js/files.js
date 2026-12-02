/**
 * Explorador de archivos remoto (FTP): listar, navegar, subir (con barra de progreso),
 * descargar, eliminar archivos y crear/eliminar carpetas. Todo vía Fetch/AJAX.
 */
'use strict';

document.addEventListener('DOMContentLoaded', () => {
    const root = document.getElementById('fileManager');
    if (!root) return;

    const can = {
        upload: root.dataset.canUpload === '1',
        download: root.dataset.canDownload === '1',
        remove: root.dataset.canDelete === '1',
        folders: root.dataset.canFolders === '1',
    };
    const maxBytes = Number(root.dataset.maxMb) * 1024 * 1024;
    const rows = document.getElementById('fileRows');
    const crumbs = document.getElementById('breadcrumb');
    const h = App.escapeHtml;
    let path = root.dataset.path || '';

    const icons = {
        pdf: 'file-earmark-pdf text-danger', jpg: 'file-earmark-image text-primary', jpeg: 'file-earmark-image text-primary',
        png: 'file-earmark-image text-primary', gif: 'file-earmark-image text-primary', webp: 'file-earmark-image text-primary',
        doc: 'file-earmark-word text-primary', docx: 'file-earmark-word text-primary', xls: 'file-earmark-excel text-success',
        xlsx: 'file-earmark-excel text-success', csv: 'file-earmark-spreadsheet text-success', zip: 'file-earmark-zip text-warning',
        txt: 'file-earmark-text', xml: 'file-earmark-code',
    };
    const iconFor = item => item.type === 'dir' ? 'folder-fill text-warning' : (icons[item.name.split('.').pop().toLowerCase()] || 'file-earmark');
    const size = b => { const u = ['B', 'KB', 'MB', 'GB']; let i = 0; while (b >= 1024 && i < u.length - 1) { b /= 1024; i++; } return `${b.toFixed(i ? 1 : 0)} ${u[i]}`; };

    function renderBreadcrumb() {
        const parts = path ? path.split('/') : [];
        let acc = '';
        crumbs.innerHTML = `<li class="breadcrumb-item"><a href="#" data-go=""><i class="bi bi-house-door"></i> Raíz</a></li>` +
            parts.map((p, i) => {
                acc += (acc ? '/' : '') + p;
                return i === parts.length - 1
                    ? `<li class="breadcrumb-item active" aria-current="page">${h(p)}</li>`
                    : `<li class="breadcrumb-item"><a href="#" data-go="${h(acc)}">${h(p)}</a></li>`;
            }).join('');
    }

    async function load(newPath = path) {
        path = newPath;
        history.replaceState(null, '', App.url('archivos', { path }));
        renderBreadcrumb();
        rows.innerHTML = '<tr><td colspan="4" class="text-center py-4"><span class="spinner-border spinner-border-sm me-2"></span>Conectando con el servidor FTP…</td></tr>';
        try {
            const res = await App.api('api/archivos', { params: { path } });
            const up = path ? `<tr class="file-row"><td colspan="4"><a href="#" data-go="${h(path.split('/').slice(0, -1).join('/'))}" class="text-decoration-none"><i class="bi bi-arrow-90deg-up me-2"></i>..</a></td></tr>` : '';
            rows.innerHTML = up + (res.items.length ? res.items.map(item => `
                <tr class="file-row">
                    <td>${item.type === 'dir'
                        ? `<a href="#" data-go="${h(item.path)}" class="file-name text-decoration-none"><i class="bi bi-${iconFor(item)} file-icon me-2"></i>${h(item.name)}</a>`
                        : `<span class="file-name"><i class="bi bi-${iconFor(item)} file-icon me-2"></i>${h(item.name)}</span>`}</td>
                    <td class="text-end small">${item.type === 'dir' ? '—' : size(item.size)}</td>
                    <td class="small">${h(item.modified || '')}</td>
                    <td class="table-actions"><div class="btn-group btn-group-sm">
                        ${item.type === 'file' && can.download ? `<a class="btn btn-outline-primary" href="${App.url('archivos/descargar', { path: item.path })}" title="Descargar"><i class="bi bi-download"></i></a>` : ''}
                        ${item.type === 'file' && can.remove ? `<button class="btn btn-outline-danger" data-del-file="${h(item.path)}" title="Eliminar archivo"><i class="bi bi-trash"></i></button>` : ''}
                        ${item.type === 'dir' && can.folders ? `<button class="btn btn-outline-danger" data-del-dir="${h(item.path)}" title="Eliminar carpeta"><i class="bi bi-folder-x"></i></button>` : ''}
                    </div></td>
                </tr>`).join('') : '<tr><td colspan="4" class="text-center text-body-secondary py-4"><i class="bi bi-folder2-open fs-3 d-block"></i>Carpeta vacía</td></tr>');
        } catch (e) {
            rows.innerHTML = `<tr><td colspan="4" class="text-center text-danger py-4"><i class="bi bi-exclamation-octagon me-1"></i>${h(e.message)}
                ${path ? '<div class="mt-2"><a href="#" data-go="">Volver a la raíz</a></div>' : ''}</td></tr>`;
        }
    }

    root.addEventListener('click', async e => {
        const go = e.target.closest('[data-go]');
        if (go) { e.preventDefault(); load(go.dataset.go); return; }

        const delFile = e.target.closest('[data-del-file]');
        if (delFile) {
            const p = delFile.dataset.delFile;
            if (!await App.confirmDialog(`¿Eliminar el archivo <b>${h(p.split('/').pop())}</b> del servidor FTP?`, { title: 'Eliminar archivo', confirmText: 'Eliminar', html: true })) return;
            try {
                const res = await App.api('api/archivos', { method: 'DELETE', body: { path: p } });
                App.toast(res.message);
                load();
            } catch (err) { App.toast(err.message, 'danger'); }
            return;
        }

        const delDir = e.target.closest('[data-del-dir]');
        if (delDir) {
            const p = delDir.dataset.delDir;
            const ok = await App.confirmDialog(`¿Eliminar la carpeta <b>${h(p.split('/').pop())}</b>?<div class="form-check mt-3">
                <input class="form-check-input" type="checkbox" id="recursiveDel"><label class="form-check-label" for="recursiveDel">Eliminar también todo su contenido</label></div>`,
                { title: 'Eliminar carpeta', confirmText: 'Eliminar', html: true });
            const recursive = document.getElementById('recursiveDel')?.checked || false;
            if (!ok) return;
            try {
                const res = await App.api('api/archivos/carpeta', { method: 'DELETE', body: { path: p, recursive } });
                App.toast(res.message);
                load();
            } catch (err) { App.toast(err.message, 'danger'); }
        }
    });

    document.getElementById('refresh').addEventListener('click', () => load());

    // ---- Nueva carpeta (ventana modal) ----
    const folderModalEl = document.getElementById('folderModal');
    if (folderModalEl) {
        const folderModal = bootstrap.Modal.getOrCreateInstance(folderModalEl);
        const folderForm = document.getElementById('folderForm');
        const folderInput = document.getElementById('folderName');

        document.getElementById('newFolder').addEventListener('click', () => {
            folderForm.reset();
            App.clearErrors(folderForm);
            document.getElementById('folderParent').textContent = '/' + path;
            folderModal.show();
        });
        folderModalEl.addEventListener('shown.bs.modal', () => folderInput.focus());

        folderForm.addEventListener('submit', async e => {
            e.preventDefault();
            const name = folderInput.value.trim();
            if (!name) { App.showErrors(folderForm, { name: 'Escribe el nombre de la carpeta.' }); return; }
            const btn = folderForm.querySelector('[type="submit"]');
            App.setBusy(btn, true, 'Creando…');
            try {
                const res = await App.api('api/archivos/carpeta', { method: 'POST', body: { path, name } });
                folderModal.hide();
                App.toast(res.message);
                load();
            } catch (err) {
                // 422 trae errores por campo; 409 (ya existe, nombre inválido) se muestra en el mismo campo.
                App.showErrors(folderForm, err.errors && Object.keys(err.errors).length ? err.errors : { name: err.message });
            } finally {
                App.setBusy(btn, false);
            }
        });
    }

    // ---- Carga de archivos con arrastrar y soltar + progreso (XMLHttpRequest para medir avance) ----
    const form = document.getElementById('uploadForm');
    if (form && can.upload) {
        const input = document.getElementById('fileInput');
        const list = document.getElementById('selectedFiles');
        const drop = document.getElementById('dropzone');
        const btn = form.querySelector('[type="submit"]');
        const progress = document.getElementById('uploadProgress');
        let files = [];

        const showSelected = () => {
            list.innerHTML = files.map(f => `<li class="${f.size > maxBytes ? 'text-danger' : ''}"><i class="bi bi-file-earmark me-1"></i>${h(f.name)} <span class="text-body-secondary">(${size(f.size)})</span></li>`).join('');
            btn.disabled = files.length === 0;
        };
        input.addEventListener('change', () => { files = [...input.files]; showSelected(); });
        ['dragenter', 'dragover'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.add('dragover'); }));
        ['dragleave', 'drop'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.remove('dragover'); }));
        drop.addEventListener('drop', e => { files = [...e.dataTransfer.files]; showSelected(); });

        form.addEventListener('submit', e => {
            e.preventDefault();
            if (!files.length) return;
            const fd = new FormData();
            fd.append('path', path);
            files.forEach(f => fd.append('files[]', f));

            const xhr = new XMLHttpRequest();
            xhr.open('POST', App.url('api/archivos/subir'));
            xhr.setRequestHeader('X-CSRF-Token', window.APP.csrf);
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            xhr.setRequestHeader('Accept', 'application/json');
            const bar = progress.querySelector('.progress-bar');
            progress.classList.remove('d-none');
            App.setBusy(btn, true, 'Subiendo…');
            xhr.upload.addEventListener('progress', ev => {
                if (ev.lengthComputable) bar.style.width = `${Math.round(ev.loaded / ev.total * 100)}%`;
            });
            xhr.addEventListener('loadend', () => {
                App.setBusy(btn, false);
                progress.classList.add('d-none');
                bar.style.width = '0%';
                let res = {};
                try { res = JSON.parse(xhr.responseText); } catch { res = { message: 'Respuesta inválida del servidor.' }; }
                if (xhr.status >= 200 && xhr.status < 300) {
                    App.toast(res.message);
                    files = [];
                    input.value = '';
                    showSelected();
                    load();
                } else {
                    App.toast(res.message || `Error ${xhr.status}`, 'danger');
                }
                if (Array.isArray(res.errors)) res.errors.forEach(msg => App.toast(msg, 'warning'));
            });
            xhr.send(fd);
        });
    }

    load(path);
});
