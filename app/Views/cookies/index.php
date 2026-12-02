<?php App\Core\View::script('js/cookies.js'); ?>
<div class="alert alert-info small">
    <i class="bi bi-info-circle me-1"></i>
    Aquí se demuestra la gestión integral de cookies: <b>establecer</b> (con duración), <b>leer</b> (desde el servidor con PHP y desde el navegador con JavaScript),
    <b>caducar</b> (asignar un nuevo vencimiento conservando el valor) y <b>eliminar</b>. Las cookies de sesión y "Recordarme" están protegidas.
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card shadow-sm">
            <div class="card-header"><i class="bi bi-plus-circle me-1"></i>Establecer cookie</div>
            <div class="card-body">
                <form id="cookieForm" novalidate>
                    <div class="alert alert-danger d-none" data-form-alert></div>
                    <div class="mb-3">
                        <label class="form-label" for="ck-name">Nombre *</label>
                        <input class="form-control" id="ck-name" name="name" maxlength="64" required placeholder="mi_cookie">
                        <div class="form-text">Letras, números, guion y guion bajo.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="ck-value">Valor *</label>
                        <input class="form-control" id="ck-value" name="value" maxlength="2000" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-5">
                            <label class="form-label" for="ck-dur">Duración</label>
                            <input class="form-control" id="ck-dur" name="duration" type="number" min="0" value="10" required>
                        </div>
                        <div class="col-7">
                            <label class="form-label" for="ck-unit">Unidad</label>
                            <select class="form-select" id="ck-unit" name="unit">
                                <option value="seconds">Segundos</option>
                                <option value="minutes" selected>Minutos</option>
                                <option value="hours">Horas</option>
                                <option value="days">Días</option>
                            </select>
                        </div>
                        <div class="col-12 form-text">0 = cookie de sesión (se borra al cerrar el navegador).</div>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="ck-js" name="js_visible" checked>
                        <label class="form-check-label" for="ck-js">Visible para JavaScript (sin HttpOnly)</label>
                    </div>
                    <button class="btn btn-primary w-100" type="submit"><i class="bi bi-cookie me-1"></i>Establecer</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card shadow-sm mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-server me-1"></i>Cookies recibidas por el servidor (<code>$_COOKIE</code>)</span>
                <button class="btn btn-sm btn-outline-secondary" id="reloadCookies" title="Actualizar"><i class="bi bi-arrow-clockwise"></i></button>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead><tr><th>Nombre</th><th>Valor</th><th>Descripción</th><th class="table-actions">Acciones</th></tr></thead>
                    <tbody id="cookieRows"></tbody>
                </table>
            </div>
        </div>
        <div class="card shadow-sm">
            <div class="card-header"><i class="bi bi-filetype-js me-1"></i>Cookies visibles para JavaScript (<code>document.cookie</code>)</div>
            <div class="card-body"><pre class="mb-0 small text-wrap" id="jsCookies"></pre></div>
        </div>
    </div>
</div>
