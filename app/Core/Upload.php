<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Secure file storage outside the web root. Files are renamed with random names,
 * MIME type is checked from content (finfo), never trusted from the client.
 */
final class Upload
{
    public const DOCUMENT_TYPES = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];

    public const MAX_BYTES = 5 * 1024 * 1024;

    /** Teaching material: PDF, office documents and images. */
    public const PEDAGOGY_TYPES = [
        'application/pdf' => 'pdf',
        'application/msword' => 'doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.ms-excel' => 'xls',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
        'application/vnd.ms-powerpoint' => 'ppt',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public const IMAGE_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    /**
     * @return array{path:string, original:string, mime:string, size:int}
     */
    public static function store(array $file, string $folder, array $allowed = self::DOCUMENT_TYPES, int $maxBytes = self::MAX_BYTES): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('Le fichier n\'a pas pu être téléversé.');
        }
        if ($file['size'] > $maxBytes) {
            throw new \RuntimeException('Fichier trop volumineux (maximum ' . round($maxBytes / 1048576) . ' Mo).');
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) ?: '';
        if (!isset($allowed[$mime])) {
            throw new \RuntimeException('Format non autorisé. Formats acceptés : ' . strtoupper(implode(', ', array_unique($allowed))) . '.');
        }
        if (!preg_match('/^[a-z0-9_\/]+$/', $folder)) {
            throw new \InvalidArgumentException('Invalid folder');
        }
        $dir = self::root() . '/' . $folder;
        if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
            throw new \RuntimeException('Storage unavailable');
        }
        $name = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
        $target = $dir . '/' . $name;
        $moved = is_uploaded_file($file['tmp_name']) ? move_uploaded_file($file['tmp_name'], $target) : (PHP_SAPI === 'cli' && copy($file['tmp_name'], $target));
        if (!$moved) {
            throw new \RuntimeException('Impossible d\'enregistrer le fichier.');
        }
        chmod($target, 0640);
        return [
            'path' => $folder . '/' . $name,
            'original' => mb_substr(preg_replace('/[^\p{L}\p{N}._ -]/u', '_', basename((string) $file['name'])), 0, 150),
            'mime' => $mime,
            'size' => (int) $file['size'],
        ];
    }

    public static function root(): string
    {
        return APP_ROOT . '/storage/uploads';
    }

    public static function absolute(string $relative): ?string
    {
        $path = realpath(self::root() . '/' . $relative);
        $root = realpath(self::root());
        return ($path && $root && str_starts_with($path, $root . DIRECTORY_SEPARATOR) && is_file($path)) ? $path : null;
    }

    public static function stream(string $relative, string $downloadName, string $mime, bool $attachment = false): never
    {
        $path = self::absolute($relative);
        if (!$path) {
            throw new HttpException(404);
        }
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($path));
        header('Content-Disposition: ' . ($attachment ? 'attachment' : 'inline') . '; filename="' . addcslashes($downloadName, '"\\') . '"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($path);
        exit;
    }
}
