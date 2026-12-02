-- =====================================================================
--  Datos iniciales (catálogo de permisos, roles, usuarios de prueba y demo)
--  Usuarios de prueba (cámbialos en producción):
--    admin@inventario.local    / Admin123!     (Administrador)
--    almacen@inventario.local  / Almacen123!   (Almacenista)
--    consulta@inventario.local / Consulta123!  (Consulta)
-- =====================================================================

SET NAMES utf8mb4;

INSERT INTO permissions (id, slug, name, module) VALUES
 (1,  'dashboard.ver',          'Ver tablero',                 'Tablero'),
 (2,  'usuarios.ver',           'Ver usuarios',                'Usuarios'),
 (3,  'usuarios.crear',         'Crear usuarios',              'Usuarios'),
 (4,  'usuarios.editar',        'Editar usuarios',             'Usuarios'),
 (5,  'usuarios.eliminar',      'Eliminar usuarios',           'Usuarios'),
 (6,  'roles.ver',              'Ver roles',                   'Roles'),
 (7,  'roles.crear',            'Crear roles',                 'Roles'),
 (8,  'roles.editar',           'Editar roles y permisos',     'Roles'),
 (9,  'roles.eliminar',         'Eliminar roles',              'Roles'),
 (10, 'categorias.ver',         'Ver categorías',              'Categorías'),
 (11, 'categorias.crear',       'Crear categorías',            'Categorías'),
 (12, 'categorias.editar',      'Editar categorías',           'Categorías'),
 (13, 'categorias.eliminar',    'Eliminar categorías',         'Categorías'),
 (14, 'almacenes.ver',          'Ver almacenes',               'Almacenes'),
 (15, 'almacenes.crear',        'Crear almacenes',             'Almacenes'),
 (16, 'almacenes.editar',       'Editar almacenes',            'Almacenes'),
 (17, 'almacenes.eliminar',     'Eliminar almacenes',          'Almacenes'),
 (18, 'productos.ver',          'Ver productos',               'Productos'),
 (19, 'productos.crear',        'Crear productos',             'Productos'),
 (20, 'productos.editar',       'Editar productos',            'Productos'),
 (21, 'productos.eliminar',     'Eliminar productos',          'Productos'),
 (22, 'movimientos.ver',        'Ver movimientos',             'Movimientos'),
 (23, 'movimientos.entrada',    'Registrar entradas',          'Movimientos'),
 (24, 'movimientos.salida',     'Registrar salidas',           'Movimientos'),
 (25, 'movimientos.transferencia', 'Registrar transferencias', 'Movimientos'),
 (26, 'movimientos.cancelar',   'Cancelar movimientos',        'Movimientos'),
 (27, 'archivos.ver',           'Explorar archivos (FTP)',     'Archivos'),
 (28, 'archivos.subir',         'Subir archivos',              'Archivos'),
 (29, 'archivos.descargar',     'Descargar archivos',          'Archivos'),
 (30, 'archivos.eliminar',      'Eliminar archivos',           'Archivos'),
 (31, 'archivos.carpetas',      'Crear y eliminar carpetas',   'Archivos'),
 (32, 'reportes.ver',           'Ver reportes',                'Reportes'),
 (33, 'reportes.exportar',      'Exportar reportes (Excel, PDF, CSV)', 'Reportes'),
 (34, 'cookies.gestionar',      'Gestionar cookies',           'Cookies');

INSERT INTO roles (id, name, description, is_system) VALUES
 (1, 'Administrador', 'Acceso total al sistema', 1),
 (2, 'Almacenista',   'Opera catálogos de productos, movimientos y evidencias', 0),
 (3, 'Consulta',      'Solo lectura y reportes', 0);

-- Administrador: todos los permisos.
INSERT INTO role_permission (role_id, permission_id) SELECT 1, id FROM permissions;

-- Almacenista
INSERT INTO role_permission (role_id, permission_id) VALUES
 (2,1),(2,10),(2,14),(2,18),(2,19),(2,20),(2,22),(2,23),(2,24),(2,25),
 (2,27),(2,28),(2,29),(2,31),(2,32),(2,33),(2,34);

-- Consulta
INSERT INTO role_permission (role_id, permission_id) VALUES
 (3,1),(3,10),(3,14),(3,18),(3,22),(3,27),(3,29),(3,32),(3,33);

INSERT INTO users (id, role_id, name, email, password_hash, active) VALUES
 (1, 1, 'Administrador General', 'admin@inventario.local',    '$2y$10$3GbIj/738dsBKYBamjXbwuQgxS1t38.lkdbEnJqhcEojeF.cnGOTG', 1),
 (2, 2, 'Almacenista Demo',      'almacen@inventario.local',  '$2y$10$7uxHyy4M/g7j.bBbuWegSeNqxL/SvvK2k/8.ZJ/8OAJ0pt7GzHgve', 1),
 (3, 3, 'Usuario Consulta',      'consulta@inventario.local', '$2y$10$cRmjxhCHpqrKhXDLH/XMqOblb8B2mib7JgP.efXTOwBnUqVTInvFq', 1);

INSERT INTO categories (id, name, description) VALUES
 (1, 'Electrónica',  'Equipo de cómputo y accesorios'),
 (2, 'Papelería',    'Material de oficina'),
 (3, 'Limpieza',     'Productos de higiene y limpieza'),
 (4, 'Herramientas', 'Herramienta manual y eléctrica'),
 (5, 'Mobiliario',   'Muebles de oficina');

INSERT INTO warehouses (id, code, name, address, manager) VALUES
 (1, 'ALM-CEN', 'Almacén Central', 'Av. Tecnológico 100, Col. Centro', 'Administrador General'),
 (2, 'ALM-NTE', 'Sucursal Norte',  'Blvd. Norte 455',                  'Almacenista Demo'),
 (3, 'ALM-SUR', 'Sucursal Sur',    'Calle Sur 78',                     NULL);

INSERT INTO products (id, category_id, sku, name, description, unit, cost, price, min_stock) VALUES
 (1,  1, 'ELE-001', 'Mouse inalámbrico',          'Mouse óptico 2.4 GHz',             'PZA', 150.00,  249.00, 10),
 (2,  1, 'ELE-002', 'Teclado USB',                'Teclado alámbrico en español',     'PZA', 180.00,  299.00, 10),
 (3,  1, 'ELE-003', 'Monitor 24 pulgadas',        'Monitor LED Full HD',              'PZA', 2200.00, 3199.00, 3),
 (4,  1, 'ELE-004', 'Cable HDMI 2 m',             NULL,                               'PZA', 60.00,   119.00, 15),
 (5,  2, 'PAP-001', 'Hojas carta (paquete 500)',  'Papel bond 75 g',                  'PAQ', 85.00,   129.00, 20),
 (6,  2, 'PAP-002', 'Bolígrafo azul (caja 12)',   NULL,                               'CJA', 45.00,   79.00,  10),
 (7,  2, 'PAP-003', 'Engrapadora',                'Engrapadora de escritorio',        'PZA', 95.00,   159.00, 15),
 (8,  3, 'LIM-001', 'Cloro 1 L',                  NULL,                               'LT',  22.00,   35.00,  24),
 (9,  3, 'LIM-002', 'Jabón líquido 5 L',          'Jabón para manos',                 'PZA', 140.00,  210.00, 5),
 (10, 4, 'HER-001', 'Taladro inalámbrico',        'Taladro 20 V con batería',         'PZA', 1350.00, 1999.00, 2),
 (11, 4, 'HER-002', 'Juego de desarmadores',      '12 piezas',                        'JGO', 210.00,  349.00, 12),
 (12, 5, 'MOB-001', 'Silla ergonómica',           'Silla con soporte lumbar',         'PZA', 1800.00, 2799.00, 2);

-- Movimientos de ejemplo (las existencias de abajo son su resultado).
INSERT INTO movements (id, folio, type, source_warehouse_id, target_warehouse_id, user_id, reference, notes, movement_date) VALUES
 (1, 'ENT-000001', 'ENTRADA',       NULL, 1, 1, 'Inventario inicial', 'Carga inicial del almacén central', '2026-11-02 09:00:00'),
 (2, 'ENT-000002', 'ENTRADA',       NULL, 2, 2, 'OC-2026-118',        'Compra a proveedor',               '2026-11-03 10:30:00'),
 (3, 'TRA-000003', 'TRANSFERENCIA', 1,    3, 2, 'TR-0001',            'Surtido a sucursal sur',           '2026-11-10 12:15:00'),
 (4, 'SAL-000004', 'SALIDA',        1, NULL, 2, 'Requisición 1042',   'Entrega a departamento de TI',     '2026-11-15 16:45:00'),
 (5, 'SAL-000005', 'SALIDA',        2, NULL, 2, 'Requisición 1077',   'Consumo de limpieza',              '2026-11-20 08:20:00');

INSERT INTO movement_details (movement_id, product_id, quantity, unit_cost) VALUES
 (1, 1, 40, 150), (1, 2, 35, 180), (1, 3, 8, 2200), (1, 4, 50, 60), (1, 5, 60, 85), (1, 6, 30, 45),
 (1, 7, 12, 95),  (1, 8, 48, 22),  (1, 9, 20, 140), (1, 10, 5, 1350), (1, 11, 10, 210), (1, 12, 6, 1800),
 (2, 1, 15, 150), (2, 2, 10, 180), (2, 5, 25, 85), (2, 8, 20, 22),
 (3, 1, 5, 150),  (3, 3, 2, 2200), (3, 5, 10, 85),
 (4, 1, 12, 150), (4, 4, 6, 60),   (4, 6, 5, 45),
 (5, 8, 18, 22),  (5, 1, 4, 150);

INSERT INTO stock (product_id, warehouse_id, quantity) VALUES
 (1, 1, 23), (2, 1, 35), (3, 1, 6), (4, 1, 44), (5, 1, 50), (6, 1, 25),
 (7, 1, 12), (8, 1, 48), (9, 1, 20), (10, 1, 5), (11, 1, 10), (12, 1, 6),
 (1, 2, 11), (2, 2, 10), (5, 2, 25), (8, 2, 2),
 (1, 3, 5),  (3, 3, 2),  (5, 3, 10);
