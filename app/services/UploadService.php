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
            return ['ok' => false, 'error' => upload_error_message((int)($file['error'] ?? UPLOAD_ERR_NO_FILE))];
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

        $subdir = trim(str_replace('\\', '/', $subdir), '/');
        $segments = array_map(static function (string $segment): string {
            return preg_replace('/[^a-z0-9_\-]/i', '', $segment);
        }, explode('/', $subdir));
        if (in_array('', $segments, true)) {
            return ['ok' => false, 'error' => 'Invalid upload directory.'];
        }
        $subdir = implode('/', $segments);
        $dir = SUVASTU_STORAGE . '/uploads/' . implode(DIRECTORY_SEPARATOR, $segments);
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

    /** Store a project-specific floor plan, allowing only matching JPG/JPEG, PNG or WebP uploads. */
    public static function storeFloorPlanImage(array $file, int $projectId): array
    {
        if ($projectId <= 0) return ['ok' => false, 'error' => 'A valid project is required.'];
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => upload_error_message((int)($file['error'] ?? UPLOAD_ERR_NO_FILE))];
        }

        $extension = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
        $extensionMimes = [
            'jpg' => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
            'png' => ['image/png'],
            'webp' => ['image/webp'],
        ];
        if (!isset($extensionMimes[$extension]) || !is_file($file['tmp_name'] ?? '')) {
            return ['ok' => false, 'error' => 'Choose a JPG, PNG or WebP floor plan image.'];
        }
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        if (!in_array($finfo->file($file['tmp_name']), $extensionMimes[$extension], true)) {
            return ['ok' => false, 'error' => 'The floor plan file extension does not match its image type.'];
        }

        return self::storeImage($file, 'floor-plans/project-' . $projectId);
    }

    /** Convert PHP's multipart file-array shape into individual upload records. */
    public static function uploadedFiles(array $files): array
    {
        if (!isset($files['name'])) return [];
        if (!is_array($files['name'])) return [$files];

        $uploads = [];
        foreach (array_keys($files['name']) as $index) {
            $uploads[] = [
                'name' => $files['name'][$index] ?? '',
                'type' => $files['type'][$index] ?? '',
                'tmp_name' => $files['tmp_name'][$index] ?? '',
                'error' => $files['error'][$index] ?? UPLOAD_ERR_NO_FILE,
                'size' => $files['size'][$index] ?? 0,
            ];
        }
        return $uploads;
    }

    /**
     * Validate and store an uploaded PDF (e.g. project brochure).
     * @return array{ok:bool,path?:string,error?:string}
     */
    public static function storePdf(array $file, string $subdir = 'brochures', int $maxBytes = 0): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => upload_error_message((int)($file['error'] ?? UPLOAD_ERR_NO_FILE))];
        }
        $max = $maxBytes > 0 ? $maxBytes : Config::int('UPLOAD_MAX_BYTES', 0);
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

    /** Candidate CV upload: PDF only, hard 10 MB cap, stored outside the web root. */
    public static function storeCv(array $file): array
    {
        return self::storePdf($file, 'cvs', 10 * 1024 * 1024);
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
            return ['ok' => false, 'error' => upload_error_message((int)($file['error'] ?? UPLOAD_ERR_NO_FILE))];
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
            return ['ok' => false, 'error' => upload_error_message((int)($file['error'] ?? UPLOAD_ERR_NO_FILE))];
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

    /**
     * Send a stored file to the browser. Supports byte ranges (Safari and iOS
     * refuse to play video without them) and long-lived caching: stored names
     * are random and never reused, so a given URL always means the same bytes.
     */
    public static function stream(string $rel, ?int $width = null): void
    {
        // Release the session lock so a page full of images downloads in parallel
        if (session_status() === PHP_SESSION_ACTIVE) session_write_close();

        $real = $width ? (ImageService::variant($rel, $width) ?? ImageService::resolve($rel)) : self::resolve($rel);
        if ($real === null || !is_file($real)) {
            http_response_code(404);
            header('Cache-Control: no-store');
            exit('Not found');
        }

        $mime = mime_content_type($real) ?: 'application/octet-stream';
        if ($mime === 'video/x-m4v') $mime = 'video/mp4'; // same container; Firefox rejects the x-m4v label
        $size = (int)filesize($real);
        $modified = (int)filemtime($real);
        $etag = '"' . sha1($real . $size . $modified) . '"';

        header_remove('Pragma');
        header_remove('Expires');
        header('Content-Type: ' . $mime);
        if ($mime === 'image/svg+xml') {
            header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'");
        }
        header('Cache-Control: public, max-age=31536000, immutable');
        header('ETag: ' . $etag);
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $modified) . ' GMT');
        header('Accept-Ranges: bytes');
        header('X-Content-Type-Options: nosniff');

        if (trim((string)($_SERVER['HTTP_IF_NONE_MATCH'] ?? '')) === $etag) {
            http_response_code(304);
            exit;
        }

        $start = 0;
        $end = $size - 1;
        if (preg_match('/^bytes=(\d*)-(\d*)$/', trim((string)($_SERVER['HTTP_RANGE'] ?? '')), $m) && ($m[1] !== '' || $m[2] !== '')) {
            if ($m[1] === '') {
                $start = max(0, $size - (int)$m[2]);
            } else {
                $start = (int)$m[1];
                if ($m[2] !== '') $end = min((int)$m[2], $size - 1);
            }
            if ($start > $end || $start >= $size) {
                http_response_code(416);
                header('Content-Range: bytes */' . $size);
                exit;
            }
            http_response_code(206);
            header("Content-Range: bytes $start-$end/$size");
        }
        header('Content-Length: ' . ($end - $start + 1));
        if (request_method() === 'HEAD') exit;

        while (ob_get_level() > 0) ob_end_clean();
        $fh = fopen($real, 'rb');
        fseek($fh, $start);
        $left = $end - $start + 1;
        while ($left > 0 && !feof($fh) && !connection_aborted()) {
            $chunk = fread($fh, min(262144, $left));
            if ($chunk === false) break;
            $left -= strlen($chunk);
            echo $chunk;
            flush();
        }
        fclose($fh);
        exit;
    }

    public static function delete(string $rel): void
    {
        $real = self::resolve($rel);
        if ($real && is_file($real)) @unlink($real);
        ImageService::forget($rel);
    }
}
