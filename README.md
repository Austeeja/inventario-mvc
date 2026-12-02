# Sistema de Gestión de Inventario y Movimientos Operativos

Proyecto final de **Desarrollo de Plataformas Web** (TecNM). Sistema web cliente-servidor con arquitectura
**MVC / N-Capas** en PHP 8 + MySQL, interfaz responsiva con Bootstrap 5 y carga asíncrona con Fetch.

## Funcionalidades

| Requisito | Dónde está |
|---|---|
| POO, enrutamiento y MVC | `app/Core` (Router, Controller, View, Request…), `routes/web.php` |
| DAO con consultas SQL preparadas | `app/DAO` (PDO con `EMULATE_PREPARES=false`) |
| Helpers | `app/Helpers` (Validator, Cookie, Csrf, Mailer, FtpClient, Exporter, Url, `functions.php`) |
| Catálogos: productos, categorías, almacenes | `/productos`, `/categorias`, `/almacenes` (CRUD vía Fetch) |
| Entradas, salidas y transferencias con control de existencias | `app/Services/MovementService.php` (transacción + `SELECT … FOR UPDATE`), cancelación con reversa |
| CRUD de roles y usuarios, permisos | `/usuarios`, `/roles` (34 permisos agrupados por módulo, middleware `can:`) |
| Autenticación y sesiones | Login con bloqueo por intentos, regeneración de ID, expiración por inactividad, "Recordarme" con token rotativo |
| Recuperación y cambio de contraseña por correo | `/recuperar`, `/restablecer/{token}`, `/perfil` (PHPMailer, tokens SHA-256 de un solo uso) |
| Cookies: establecer, leer, caducar, eliminar | `/cookies` + tema, registros por página, último correo y "Recordarme" |
| FTP: subir, descargar, eliminar archivos; crear y eliminar carpetas | `/archivos` (evidencias por folio de movimiento) |
| Reportes dinámicos en Excel, PDF y CSV | `/reportes`: existencias, movimientos, kárdex y catálogo (PhpSpreadsheet, Dompdf) |
| GitHub: ramas, PR, issues, .gitignore, variables de entorno, CI | `.github/`, `.gitignore`, `.env.example`, `CONTRIBUTING.md` |

## Arquitectura (N-Capas)

```
Navegador (Bootstrap + Fetch)          public/assets/js
        │  JSON / HTML
Presentación  ── Vistas                 app/Views
Control       ── Controladores + Router app/Controllers, app/Core, routes/web.php
Negocio       ── Servicios              app/Services (reglas de existencias, autenticación, reportes)
Datos         ── DAO + Entidades        app/DAO, app/Models
        │  PDO (sentencias preparadas)
MySQL / MariaDB                         database/schema.sql
```

Todas las peticiones entran por `public/index.php` (Front Controller). Las rutas `/api/*` devuelven JSON y
las consumen los scripts con `fetch()`, enviando el token CSRF en la cabecera `X-CSRF-Token`.

## Instalación local (XAMPP)

Requisitos: PHP ≥ 8.2 con `pdo_mysql`, `mbstring`, `ftp`, `zip` y `gd`; MySQL/MariaDB; Composer.

```bash
composer install
cp .env.example .env          # y ajusta DB_*, MAIL_* y FTP_*
php database/install.php      # crea la BD inventario_db con datos de ejemplo
php -S localhost:8000 -t public public/index.php
```

Abre <http://localhost:8000>. También funciona copiando la carpeta a `htdocs` (el `.htaccess` raíz redirige a `public/`);
en ese caso pon `APP_URL=http://localhost/<carpeta>`.

### Usuarios de prueba

| Correo | Contraseña | Rol |
|---|---|---|
| admin@inventario.local | Admin123! | Administrador (todos los permisos) |
| almacen@inventario.local | Almacen123! | Almacenista |
| consulta@inventario.local | Consulta123! | Consulta (solo lectura) |

> Cámbialos antes de publicar el sistema.

### Correo

Con `MAIL_DRIVER=log` los correos se escriben en `storage/logs/mail.log` (útil para probar la recuperación de contraseña).
Para enviarlos de verdad con Gmail: `MAIL_DRIVER=smtp`, `MAIL_HOST=smtp.gmail.com`, `MAIL_PORT=587`, `MAIL_ENCRYPTION=tls`
y en `MAIL_PASSWORD` una *contraseña de aplicación* de la cuenta.

### FTP

Configura `FTP_HOST`, `FTP_USERNAME`, `FTP_PASSWORD` y `FTP_ROOT` (carpeta permitida). Localmente puedes usar el
FileZilla Server incluido en XAMPP; en producción, la cuenta FTP del hosting.

## Publicación en un servidor web

1. Crea la base de datos en el hosting e importa `database/schema.sql` y `database/seed.sql` (phpMyAdmin).
2. Sube el proyecto por FTP (o usa el flujo **Deploy** de GitHub Actions con los secretos `FTP_SERVER`, `FTP_USERNAME`, `FTP_PASSWORD`, `FTP_SERVER_DIR`).
3. Crea el `.env` en el servidor con `APP_ENV=production`, `APP_DEBUG=false` y la `APP_URL` real.
4. Apunta el *DocumentRoot* a `public/` (o deja el `.htaccess` raíz si el hosting no lo permite).

## Pruebas y CI

```bash
vendor/bin/phpunit
```

`.github/workflows/ci.yml` corre en cada push / pull request: valida `composer.json`, revisa sintaxis, ejecuta PHPUnit,
instala el esquema en un MySQL temporal y hace una prueba de humo con el servidor embebido.

## Estructura

```
app/
  Config/       configuración leída de .env
  Controllers/  controladores (páginas y API JSON)
  Core/         núcleo MVC: App, Router, Request, Response, View, Session, Auth, Middleware, Database
  DAO/          objetos de acceso a datos
  Helpers/      utilidades reutilizables
  Models/       entidades
  Services/     lógica de negocio
  Views/        plantillas PHP + Bootstrap
database/       schema.sql, seed.sql, install.php
public/         index.php (front controller) y assets
routes/web.php  definición de rutas
storage/        logs y temporales (ignorado por git)
tests/          pruebas unitarias
```
