<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Exceptions\BusinessException;
use App\Core\Response;
use App\Helpers\FtpClient;

/**
 * Administración remota de evidencias/archivos vía FTP.
 */
final class FileController extends Controller
{
    /** Extensiones permitidas para las evidencias. */
    private const ALLOWED = ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'txt', 'zip', 'xml'];

    public function index(): void
    {
        $ftp = FtpClient::fromConfig();
        $this->view('files/index', [
            'title'      => 'Archivos y evidencias (FTP)',
            'configured' => $ftp->isConfigured(),
            'host'       => config('ftp.host'),
            'root'       => config('ftp.root'),
            'maxMb'      => (int) config('ftp.max_upload_mb', 10),
            'allowed'    => self::ALLOWED,
            'path'       => FtpClient::normalize($this->request->string('path')),
        ]);
    }

    public function list(): void
    {
        $path = FtpClient::normalize($this->request->string('path'));
        $items = FtpClient::fromConfig()->list($path);
        $this->json(['path' => $path, 'items' => $items]);
    }

    public function upload(): void
    {
        $files = $this->request->files('files');
        if ($files === []) {
            throw new BusinessException('Selecciona al menos un archivo.');
        }
        $dir = FtpClient::normalize($this->request->string('path'));
        $maxBytes = (int) config('ftp.max_upload_mb', 10) * 1024 * 1024;

        $ftp = FtpClient::fromConfig()->connect();
        $uploaded = [];
        $errors = [];
        foreach ($files as $file) {
            $name = (string) $file['name'];
            if ($file['error'] !== UPLOAD_ERR_OK) {
                $errors[] = "{$name}: " . $this->uploadError((int) $file['error']);
                continue;
            }
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if (!in_array($ext, self::ALLOWED, true)) {
                $errors[] = "{$name}: tipo de archivo no permitido.";
                continue;
            }
            if ((int) $file['size'] > $maxBytes) {
                $errors[] = "{$name}: excede el tamaño máximo.";
                continue;
            }
            if (!is_uploaded_file($file['tmp_name'])) {
                $errors[] = "{$name}: archivo inválido.";
                continue;
            }
            try {
                $uploaded[] = $ftp->upload($file['tmp_name'], $dir, $name);
            } catch (BusinessException $e) {
                $errors[] = $e->getMessage();
            }
        }

        $status = $uploaded ? 201 : 422;
        $message = $uploaded
            ? count($uploaded) . ' archivo(s) subido(s) correctamente.'
            : 'No se subió ningún archivo.';
        $this->json(['message' => $message, 'uploaded' => $uploaded, 'errors' => $errors], $status);
    }

    public function download(): never
    {
        $path = FtpClient::normalize($this->request->string('path'));
        $tmp = FtpClient::fromConfig()->download($path);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmp) ?: 'application/octet-stream';
        Response::file($tmp, basename($path), $mime, true);
    }

    public function deleteFile(): void
    {
        $path = $this->request->string('path');
        FtpClient::fromConfig()->deleteFile($path);
        $this->json(['message' => 'Archivo eliminado.']);
    }

    public function makeDirectory(): void
    {
        $data = $this->validate($this->request->all(), ['name' => 'required|max:120'], ['name' => 'nombre de la carpeta']);
        $created = FtpClient::fromConfig()->makeDirectory($this->request->string('path'), $data['name']);
        $this->json(['message' => 'Carpeta creada.', 'path' => $created], 201);
    }

    public function removeDirectory(): void
    {
        FtpClient::fromConfig()->removeDirectory($this->request->string('path'), $this->request->bool('recursive'));
        $this->json(['message' => 'Carpeta eliminada.']);
    }

    private function uploadError(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'excede el tamaño permitido por el servidor',
            UPLOAD_ERR_PARTIAL => 'se subió de forma incompleta',
            UPLOAD_ERR_NO_FILE => 'no se envió archivo',
            default => 'error al recibir el archivo',
        };
    }
}
