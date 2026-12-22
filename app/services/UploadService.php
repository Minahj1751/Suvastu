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

    /** MIME => extension for hero media (any common image/video format). */
    private const MEDIA_EXT = [
        'image/jpeg'              => 'jpg',
        'image/png'               => 'png',
        'image/webp'              => 'webp',
        'image/gif'               => 'gif',
        'image/bmp'               => 'bmp',
        'image/x-ms-bmp'          => 'bmp',
        'image/svg+xml'           => 'svg',
        'image/tiff'              => 'tiff',
        'image/avif'              => 'avif',
        'image/heic'              => 'heic',
        'image/heif'              => 'heif',
        'image/x-icon'            => 'ico',
        'image/vnd.microsoft.icon'=> 'ico',
        'video/mp4'               => 'mp4',
        'video/webm'              => 'webm',
        'video/quicktime'         => 'mov',
        'video/x-msvideo'         => 'avi',
        'video/x-matroska'        => 'mkv',
        'video/x-m4v'             => 'm4v',
        'video/mpeg'              => 'mpeg',
        'video/3gpp'              => '3gp',
        'video/x-flv'             => 'flv',
        'video/ogg'               => 'ogv',
    ];

    private const MEDIA_VIDEO_EXT = ['mp4','webm','mov','avi','mkv','m4v','mpeg','mpg','3gp','flv','ogv'];

    private const MEDIA_SAFE_EXT = [
        'jpg','jpeg','png','webp','gif','bmp','svg','tif','tiff','avif','heic','heif','ico',
        'mp4','webm','mov','avi','mkv','m4v','mpeg','mpg','3gp','flv','ogv',
    ];

    /**
     * Validate and store any common image/video upload (hero media).
     * @return array{ok:bool,path?:string,type?:string,error?:string}
     */
    public static function storeMedia(array $file, string $subdir = 'hero'): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'Upload failed or no file received.'];
        }
        $max = Config::int('UPLOAD_MAX_BYTES', 0);
        if ($max > 0 && ($file['size'] ?? 0) > $max) {
            return ['ok' => false, 'error' => 'File exceeds the ' . round($max / 1048576, 1) . ' MB limit.'];
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        $ext = self::MEDIA_EXT[$mime] ?? null;

        if ($ext === null) {
            // finfo can't identify some containers (e.g. some MKV) — fall back
            // to the client extension, but only from a strict safe list.
            $clientExt = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
            if (!in_array($clientExt, self::MEDIA_SAFE_EXT, true)) {
                return ['ok' => false, 'error' => 'Only image or video files are allowed.'];
            }
            $ext = $clientExt === 'jpeg' ? 'jpg' : ($clientExt === 'tif' ? 'tiff' : $clientExt);
        }

        $type = in_array($ext, self::MEDIA_VIDEO_EXT, true) ? 'video' : 'image';

        $dir = SUVASTU_STORAGE . '/uploads/' . preg_replace('/[^a-z0-9_\-]/i', '', $subdir);
        if (!is_dir($dir)) @mkdir($dir, 0750, true);
        $ht = $dir . '/.htaccess';
        if (!is_file($ht)) {
            @file_put_contents($ht, "Require all denied\nDeny from all\n<IfModule mod_php.c>\nphp_flag engine off\n</IfModule>\n");
        }

        $name = bin2hex(random_bytes(16)) . '.' . $ext;
        $dest = $dir . '/' . $name;
        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            return ['ok' => false, 'error' => 'Could not store the uploaded file.'];
        }
        @chmod($dest, 0640);
        return ['ok' => true, 'path' => $subdir . '/' . $name, 'type' => $type];
    }

    private const ALLOWED_VIDEO_MIME = [
        'video/mp4'  => 'mp4',
        'video/webm' => 'webm',
    ];

    /**
     * Validate and store an uploaded video (hero background etc.).
     * @return array{ok:bool,path?:string,error?:string}
     */
    public static function storeVideo(array $file, string $subdir = 'hero'): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'Upload failed or no file received.'];
        }
        $max = Config::int('UPLOAD_MAX_BYTES', 0);
        if ($max > 0 && ($file['size'] ?? 0) > $max) {
            return ['ok' => false, 'error' => 'File exceeds the ' . round($max / 1048576, 1) . ' MB limit.'];
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        if (!isset(self::ALLOWED_VIDEO_MIME[$mime])) {
            return ['ok' => false, 'error' => 'Only MP4 or WebM videos are allowed.'];
        }

        $dir = SUVASTU_STORAGE . '/uploads/' . preg_replace('/[^a-z0-9_\-]/i', '', $subdir);
        if (!is_dir($dir)) @mkdir($dir, 0750, true);
        $ht = $dir . '/.htaccess';
        if (!is_file($ht)) {
            @file_put_contents($ht, "Require all denied\nDeny from all\n<IfModule mod_php.c>\nphp_flag engine off\n</IfModule>\n");
        }

        $name = bin2hex(random_bytes(16)) . '.' . self::ALLOWED_VIDEO_MIME[$mime];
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
        if ($mime === 'image/svg+xml') {
            header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'");
        }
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
