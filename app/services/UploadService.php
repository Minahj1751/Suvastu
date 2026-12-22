<?php
/** Secure image upload handling: allowlist, MIME check, random names, size limits. */
final class UploadService
{
    private const ALLOWED_MIME = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];

    /**
     * Validate and store an uploaded image.
     * @return array{ok:bool,path?:string,error?:string}
     */
    public static function storeImage(array $file, string $subdir = 'projects'): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'Upload failed or no file received.'];
        }
        // UPLOAD_MAX_BYTES=0 means unlimited (still bounded by PHP's own limits)
        $max = Config::int('UPLOAD_MAX_BYTES', 0);
        if ($max > 0 && ($file['size'] ?? 0) > $max) {
            return ['ok' => false, 'error' => 'File exceeds the ' . round($max / 1048576, 1) . ' MB limit.'];
        }

        // MIME via finfo (content sniffing, not client-provided type)
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        if (!isset(self::ALLOWED_MIME[$mime])) {
            return ['ok' => false, 'error' => 'Only JPG, PNG, WebP or GIF images are allowed.'];
        }

        // Verify it is a real image
        $info = @getimagesize($file['tmp_name']);
        if ($info === false) {
            return ['ok' => false, 'error' => 'File is not a valid image.'];
        }
        $maxDim = Config::int('UPLOAD_IMAGE_MAX_DIMENSION', 8000);
        if ($info[0] > $maxDim || $info[1] > $maxDim) {
            return ['ok' => false, 'error' => 'Image dimensions exceed the allowed maximum.'];
        }

        $dir = SUVASTU_STORAGE . '/uploads/' . preg_replace('/[^a-z0-9_\-]/i', '', $subdir);
        if (!is_dir($dir)) @mkdir($dir, 0750, true);
        // Deny web access + PHP execution in uploads dir
        $ht = $dir . '/.htaccess';
        if (!is_file($ht)) {
            @file_put_contents($ht, "Require all denied\nDeny from all\n<IfModule mod_php.c>\nphp_flag engine off\n</IfModule>\n");
        }

        $name = bin2hex(random_bytes(16)) . '.' . self::ALLOWED_MIME[$mime];
        $dest = $dir . '/' . $name;
        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            return ['ok' => false, 'error' => 'Could not store the uploaded file.'];
        }
        @chmod($dest, 0640);
        return ['ok' => true, 'path' => $subdir . '/' . $name];
    }

    /**
     * Validate and store an uploaded PDF (e.g. project brochure).
     * @return array{ok:bool,path?:string,error?:string}
     */
    public static function storePdf(array $file, string $subdir = 'brochures'): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'Upload failed or no file received.'];
        }
        $max = Config::int('UPLOAD_MAX_BYTES', 0);
        if ($max > 0 && ($file['size'] ?? 0) > $max) {
            return ['ok' => false, 'error' => 'File exceeds the ' . round($max / 1048576, 1) . ' MB limit.'];
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        if ($finfo->file($file['tmp_name']) !== 'application/pdf') {
            return ['ok' => false, 'error' => 'Only PDF files are allowed.'];
        }
        if (file_get_contents($file['tmp_name'], false, null, 0, 5) !== '%PDF-') {
            return ['ok' => false, 'error' => 'File is not a valid PDF.'];
        }

        $dir = SUVASTU_STORAGE . '/uploads/' . preg_replace('/[^a-z0-9_\-]/i', '', $subdir);
        if (!is_dir($dir)) @mkdir($dir, 0750, true);
        $ht = $dir . '/.htaccess';
        if (!is_file($ht)) {
            @file_put_contents($ht, "Require all denied\nDeny from all\n<IfModule mod_php.c>\nphp_flag engine off\n</IfModule>\n");
        }

        $name = bin2hex(random_bytes(16)) . '.pdf';
        $dest = $dir . '/' . $name;
        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            return ['ok' => false, 'error' => 'Could not store the uploaded file.'];
        }
        @chmod($dest, 0640);
        return ['ok' => true, 'path' => $subdir . '/' . $name];
    }

    /** Resolve a stored relative path to absolute, blocking traversal. */
    public static function resolve(string $rel): ?string
    {
        $rel = str_replace('\\', '/', $rel);
        if (str_contains($rel, '..') || str_starts_with($rel, '/')) return null;
        $base = realpath(SUVASTU_STORAGE . '/uploads');
        $full = SUVASTU_STORAGE . '/uploads/' . $rel;
        $real = realpath($full);
        if ($real === false || $base === false || !str_starts_with($real, $base)) return null;
        return $real;
    }

    /** Stream an uploaded file to the client (prevents direct web access). */
    public static function stream(string $rel): void
    {
        $real = self::resolve($rel);
        if ($real === null || !is_file($real)) {
            http_response_code(404);
            exit('Not found');
        }
        $mime = mime_content_type($real) ?: 'application/octet-stream';
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($real));
        header('Cache-Control: private, max-age=3600');
        header('X-Content-Type-Options: nosniff');
        readfile($real);
        exit;
    }

    public static function delete(string $rel): void
    {
        $real = self::resolve($rel);
        if ($real && is_file($real)) @unlink($real);
    }
}
