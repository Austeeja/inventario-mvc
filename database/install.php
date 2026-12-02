<?php

declare(strict_types=1);

/**
 * Instalador de la base de datos: crea la BD indicada en .env y ejecuta schema.sql y seed.sql.
 *
 *   php database/install.php            -> crea esquema y datos de ejemplo
 *   php database/install.php --no-seed  -> solo el esquema
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Solo puede ejecutarse desde la línea de comandos.');
}

require dirname(__DIR__) . '/vendor/autoload.php';

App\Core\Env::load(dirname(__DIR__) . '/.env');
$c = config('db');

try {
    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $c['host'], $c['port']),
        $c['username'],
        $c['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    fwrite(STDERR, "No se pudo conectar a MySQL: {$e->getMessage()}\n");
    exit(1);
}

$db = $c['database'];
if (!preg_match('/^[A-Za-z0-9_]+$/', $db)) {
    fwrite(STDERR, "Nombre de base de datos inválido: {$db}\n");
    exit(1);
}

$pdo->exec("CREATE DATABASE IF NOT EXISTS `{$db}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo->exec("USE `{$db}`");

$files = [__DIR__ . '/schema.sql'];
if (!in_array('--no-seed', $argv, true)) {
    $files[] = __DIR__ . '/seed.sql';
}

foreach ($files as $file) {
    $sql = (string) file_get_contents($file);
    // Quita comentarios de línea y divide por ';' al final de línea.
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);
    $statements = array_filter(array_map('trim', preg_split('/;\s*$/m', (string) $sql)));
    foreach ($statements as $statement) {
        $pdo->exec($statement);
    }
    echo '✔ ' . basename($file) . ' (' . count($statements) . " sentencias)\n";
}

echo "Base de datos '{$db}' lista.\n";
