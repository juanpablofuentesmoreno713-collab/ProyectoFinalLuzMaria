<?php

declare(strict_types=1);

namespace App\Validation;

use App\Core\Config;
use App\DTO\UploadedFile;
use App\Exceptions\ValidationException;
use finfo;

final class EvidenceValidator
{
    /** @var array<string, list<string>> */
    private const MIME_BY_EXTENSION = [
        'pdf' => ['application/pdf'],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'webp' => ['image/webp'],
    ];

    /** @var list<string> */
    private const DANGEROUS_EXTENSIONS = [
        'php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'phar',
        'cgi', 'pl', 'py', 'rb', 'sh', 'bash', 'bat', 'cmd', 'com', 'exe',
        'dll', 'msi', 'js', 'mjs', 'html', 'htm', 'svg', 'xml', 'jar',
    ];

    /**
     * @return array{original_name:string,extension:string,mime_type:string,size:int,checksum_sha256:string}
     */
    public static function validate(UploadedFile $file, Config $config): array
    {
        $errors = [];
        $uploadError = self::uploadError($file->error());

        if ($uploadError !== null) {
            $errors['archivo'][] = $uploadError;
        } elseif (!$file->isValidUpload()) {
            $errors['archivo'][] = 'El archivo temporal no corresponde a una carga válida.';
        }

        $original = self::normalizeOriginalName($file->originalName());

        if ($original === '') {
            $errors['archivo'][] = 'El archivo debe conservar un nombre válido.';
        }

        $maxBytes = max(1024, (int) $config->get('storage.evidence.max_bytes', 10485760));

        if ($file->size() <= 0) {
            $errors['archivo'][] = 'El archivo está vacío.';
        } elseif ($file->size() > $maxBytes) {
            $errors['archivo'][] = sprintf(
                'El archivo supera el tamaño máximo de %.2f MB.',
                $maxBytes / 1048576
            );
        }

        $extension = strtolower((string) pathinfo($original, PATHINFO_EXTENSION));
        $allowed = $config->get('storage.evidence.allowed_extensions', []);
        $allowed = is_array($allowed) ? array_map('strtolower', array_map('strval', $allowed)) : [];

        if ($extension === '' || !in_array($extension, $allowed, true)) {
            $errors['archivo'][] = 'La extensión no está permitida. Formatos admitidos: ' . implode(', ', $allowed) . '.';
        }

        $segments = array_map('strtolower', explode('.', $original));
        array_pop($segments);

        if (array_intersect($segments, self::DANGEROUS_EXTENSIONS) !== []) {
            $errors['archivo'][] = 'El nombre contiene una extensión ejecutable o activa no permitida.';
        }

        $mimeType = '';
        $checksum = '';

        if ($errors === []) {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $detected = $finfo->file($file->temporaryPath());
            $mimeType = is_string($detected) ? strtolower(trim($detected)) : '';
            $expected = self::MIME_BY_EXTENSION[$extension] ?? [];

            if ($mimeType === '' || !in_array($mimeType, $expected, true)) {
                $errors['archivo'][] = 'El contenido real del archivo no coincide con su extensión autorizada.';
            }

            $calculated = hash_file('sha256', $file->temporaryPath());

            if (!is_string($calculated) || strlen($calculated) !== 64) {
                $errors['archivo'][] = 'No fue posible calcular la huella de integridad del archivo.';
            } else {
                $checksum = $calculated;
            }
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        return [
            'original_name' => $original,
            'extension' => $extension,
            'mime_type' => $mimeType,
            'size' => $file->size(),
            'checksum_sha256' => $checksum,
        ];
    }

    public static function description(mixed $value): ?string
    {
        $description = trim((string) $value);

        if ($description === '') {
            return null;
        }

        $length = function_exists('mb_strlen') ? mb_strlen($description, 'UTF-8') : strlen($description);

        if ($length > 500) {
            throw new ValidationException([
                'descripcion' => ['La descripción no puede superar 500 caracteres.'],
            ]);
        }

        return $description;
    }

    private static function normalizeOriginalName(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[\x00-\x1F\x7F]/u', '', $name) ?? '';
        $name = trim($name, " .\t\n\r\0\x0B");

        if ($name === '' || $name === '.' || $name === '..') {
            return '';
        }

        $length = function_exists('mb_strlen') ? mb_strlen($name, 'UTF-8') : strlen($name);

        if ($length > 255) {
            $extension = pathinfo($name, PATHINFO_EXTENSION);
            $base = pathinfo($name, PATHINFO_FILENAME);
            $base = function_exists('mb_substr') ? mb_substr($base, 0, 220, 'UTF-8') : substr($base, 0, 220);
            $name = $base . ($extension !== '' ? '.' . $extension : '');
        }

        return $name;
    }

    private static function uploadError(int $error): ?string
    {
        return match ($error) {
            UPLOAD_ERR_OK => null,
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'El archivo excede el límite permitido por PHP o por el formulario.',
            UPLOAD_ERR_PARTIAL => 'El archivo se recibió de forma incompleta.',
            UPLOAD_ERR_NO_FILE => 'Selecciona un archivo para cargar.',
            UPLOAD_ERR_NO_TMP_DIR => 'El servidor no tiene un directorio temporal disponible.',
            UPLOAD_ERR_CANT_WRITE => 'El servidor no pudo escribir el archivo temporal.',
            UPLOAD_ERR_EXTENSION => 'Una extensión de PHP detuvo la carga.',
            default => 'La carga del archivo falló por una causa desconocida.',
        };
    }
}
