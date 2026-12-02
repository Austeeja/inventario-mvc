<?php

declare(strict_types=1);

namespace App\Helpers;

use App\Core\Exceptions\BusinessException;
use FTP\Connection;

/**
 * Cliente FTP (extensión nativa ftp_*): listar, subir, descargar y eliminar archivos;
 * crear y eliminar directorios. Todas las rutas se limitan a la carpeta raíz configurada.
 */
final class FtpClient
{
    private ?Connection $conn = null;
    private string $root;

    public function __construct(private readonly array $config)
    {
        $this->root = '/' . trim((string) ($config['root'] ?? '/'), '/');
    }

    public static function fromConfig(): self
    {
        return new self((array) config('ftp'));
    }

    public function isConfigured(): bool
    {
        return ($this->config['host'] ?? '') !== '';
    }

    public function connect(): self
    {
        if ($this->conn) {
            return $this;
        }
        if (!$this->isConfigured()) {
            throw new BusinessException('El servidor FTP no está configurado. Define FTP_HOST, FTP_USERNAME y FTP_PASSWORD en el archivo .env.');
        }
        $host = (string) $this->config['host'];
        $port = (int) ($this->config['port'] ?? 21);
        $timeout = (int) ($this->config['timeout'] ?? 20);

        $conn = !empty($this->config['ssl'])
            ? @ftp_ssl_connect($host, $port, $timeout)
            : @ftp_connect($host, $port, $timeout);
        if (!$conn) {
            throw new BusinessException("No fue posible conectar con el servidor FTP {$host}:{$port}.");
        }
        if (!@ftp_login($conn, (string) $this->config['username'], (string) $this->config['password'])) {
            ftp_close($conn);
            throw new BusinessException('Credenciales FTP incorrectas.');
        }
        ftp_pasv($conn, (bool) ($this->config['passive'] ?? true));
        $this->conn = $conn;

        // Crea la carpeta raíz si aún no existe.
        if ($this->root !== '/' && !$this->isDir($this->root)) {
            $this->mkdirRecursive($this->root);
        }
        return $this;
    }

    public function __destruct()
    {
        if ($this->conn) {
            @ftp_close($this->conn);
        }
    }

    /**
     * Normaliza una ruta relativa del usuario y evita salir de la raíz (../).
     * @return string ruta relativa limpia, sin "/" inicial ("" = raíz)
     */
    public static function normalize(string $path): string
    {
        $parts = [];
        foreach (preg_split('#[/\\\\]+#', $path) ?: [] as $segment) {
            if ($segment === '' || $segment === '.') {
                continue;
            }
            if ($segment === '..') {
                array_pop($parts);
                continue;
            }
            $parts[] = $segment;
        }
        return implode('/', $parts);
    }

    /** Nombre de archivo o carpeta seguro (sin separadores ni caracteres de control). */
    public static function safeName(string $name): string
    {
        $name = trim(preg_replace('/[\x00-\x1F\x7F\/\\\\:*?"<>|]+/u', '_', $name) ?? '');
        $name = ltrim($name, '.');
        if ($name === '') {
            throw new BusinessException('El nombre no es válido.');
        }
        return mb_substr($name, 0, 120);
    }

    private function absolute(string $relative): string
    {
        $relative = self::normalize($relative);
        return rtrim($this->root, '/') . '/' . $relative;
    }

    /**
     * @return array<int, array{name:string,type:string,size:int,modified:?string,path:string}>
     */
    public function list(string $path = ''): array
    {
        $this->connect();
        $relative = self::normalize($path);
        $dir = $this->absolute($relative);
        if (!$this->isDir($dir)) {
            throw new BusinessException('La carpeta no existe.');
        }

        $items = [];
        $mlsd = @ftp_mlsd($this->conn, $dir);
        if (is_array($mlsd)) {
            foreach ($mlsd as $entry) {
                if (in_array($entry['type'] ?? '', ['cdir', 'pdir'], true) || in_array($entry['name'], ['.', '..'], true)) {
                    continue;
                }
                $items[] = [
                    'name'     => $entry['name'],
                    'type'     => ($entry['type'] ?? '') === 'dir' ? 'dir' : 'file',
                    'size'     => (int) ($entry['size'] ?? 0),
                    'modified' => isset($entry['modify']) ? date('Y-m-d H:i', (int) strtotime(substr($entry['modify'], 0, 14) . ' UTC')) : null,
                ];
            }
        } else {
            // Servidores sin MLSD: se usa NLST y se consulta cada elemento.
            foreach (@ftp_nlist($this->conn, $dir) ?: [] as $full) {
                $name = basename($full);
                if (in_array($name, ['.', '..'], true)) {
                    continue;
                }
                $abs = rtrim($dir, '/') . '/' . $name;
                $isDir = $this->isDir($abs);
                $mtime = $isDir ? -1 : @ftp_mdtm($this->conn, $abs);
                $items[] = [
                    'name'     => $name,
                    'type'     => $isDir ? 'dir' : 'file',
                    'size'     => $isDir ? 0 : max(0, (int) @ftp_size($this->conn, $abs)),
                    'modified' => $mtime > 0 ? date('Y-m-d H:i', $mtime) : null,
                ];
            }
        }

        foreach ($items as &$item) {
            $item['path'] = ltrim($relative . '/' . $item['name'], '/');
        }
        unset($item);

        usort($items, static fn ($a, $b) => [$a['type'] !== 'dir', mb_strtolower($a['name'])] <=> [$b['type'] !== 'dir', mb_strtolower($b['name'])]);
        return $items;
    }

    public function upload(string $localFile, string $directory, string $name): string
    {
        $this->connect();
        $relativeDir = self::normalize($directory);
        $dirAbs = $this->absolute($relativeDir);
        if (!$this->isDir($dirAbs)) {
            $this->mkdirRecursive($dirAbs);
        }
        $name = self::safeName($name);
        $target = rtrim($dirAbs, '/') . '/' . $name;
        if (!@ftp_put($this->conn, $target, $localFile, FTP_BINARY)) {
            throw new BusinessException("No se pudo subir el archivo {$name}.");
        }
        return ltrim($relativeDir . '/' . $name, '/');
    }

    /** Descarga a un archivo temporal local y devuelve su ruta. */
    public function download(string $path): string
    {
        $this->connect();
        $relative = self::normalize($path);
        if ($relative === '') {
            throw new BusinessException('Archivo no válido.');
        }
        $tmp = tempnam(sys_get_temp_dir(), 'ftp_');
        if (!@ftp_get($this->conn, $tmp, $this->absolute($relative), FTP_BINARY)) {
            @unlink($tmp);
            throw new BusinessException('No se pudo descargar el archivo.');
        }
        return $tmp;
    }

    public function deleteFile(string $path): void
    {
        $this->connect();
        $relative = self::normalize($path);
        if ($relative === '' || !@ftp_delete($this->conn, $this->absolute($relative))) {
            throw new BusinessException('No se pudo eliminar el archivo.');
        }
    }

    public function makeDirectory(string $parent, string $name): string
    {
        $this->connect();
        $relative = ltrim(self::normalize($parent) . '/' . self::safeName($name), '/');
        $abs = $this->absolute($relative);
        if ($this->isDir($abs)) {
            throw new BusinessException('Ya existe una carpeta con ese nombre.');
        }
        if (!@ftp_mkdir($this->conn, $abs)) {
            throw new BusinessException('No se pudo crear la carpeta.');
        }
        return $relative;
    }

    /** Elimina una carpeta; con $recursive borra también su contenido. */
    public function removeDirectory(string $path, bool $recursive = false): void
    {
        $this->connect();
        $relative = self::normalize($path);
        if ($relative === '') {
            throw new BusinessException('No se puede eliminar la carpeta raíz.');
        }
        if ($recursive) {
            foreach ($this->list($relative) as $item) {
                $item['type'] === 'dir'
                    ? $this->removeDirectory($item['path'], true)
                    : $this->deleteFile($item['path']);
            }
        }
        if (!@ftp_rmdir($this->conn, $this->absolute($relative))) {
            throw new BusinessException('No se pudo eliminar la carpeta (verifica que esté vacía).');
        }
    }

    private function isDir(string $absolute): bool
    {
        $current = @ftp_pwd($this->conn);
        if (@ftp_chdir($this->conn, $absolute)) {
            @ftp_chdir($this->conn, $current ?: '/');
            return true;
        }
        return false;
    }

    private function mkdirRecursive(string $absolute): void
    {
        $path = '';
        foreach (explode('/', trim($absolute, '/')) as $part) {
            $path .= '/' . $part;
            if (!$this->isDir($path) && !@ftp_mkdir($this->conn, $path)) {
                throw new BusinessException("No se pudo crear la carpeta {$path} en el servidor FTP.");
            }
        }
    }
}
