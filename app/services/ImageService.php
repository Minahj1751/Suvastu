<?php
/**
 * Resized WebP copies of large images, created on first request and cached in
 * app/storage/cache/img/. Originals are never modified. If GD is missing or the
 * image is too big for the host's memory limit, the original is served instead.
 */
final class ImageService
{
    /** Only these widths are generated, so ?w= cannot be used to fill the disk. */
    public const WIDTHS = [480, 800, 1200, 1800];

    /** Image URL for a stored path, optionally at one of WIDTHS. */
    public static function url(?string $path, ?int $width = null): ?string
    {
        if (!$path) return null;
        if ($width === null || !in_array($width, self::WIDTHS, true)) {
            return ProjectRepository::coverUrl($path);
        }
        return url('api/v1/file.php?path=' . rawurlencode($path) . '&w=' . $width);
    }

    /** srcset value covering every generated width. */
    public static function srcset(?string $path): ?string
    {
        if (!$path) return null;
        return implode(', ', array_map(fn($w) => self::url($path, $w) . ' ' . $w . 'w', self::WIDTHS));
    }

    /** Absolute path of a source image: private uploads, or the bundled public/assets/img/. */
    public static function resolve(string $path): ?string
    {
        if (str_starts_with($path, 'assets/img/') && !str_contains($path, '..')) {
            $base = realpath(SUVASTU_PUBLIC . '/assets/img');
            $real = realpath(SUVASTU_PUBLIC . '/' . $path);
            return $base && $real && str_starts_with($real, $base . DIRECTORY_SEPARATOR) ? $real : null;
        }
        return UploadService::resolve($path);
    }

    /** Cached resized file, generating it when needed. Null means "serve the original". */
    public static function variant(string $path, int $width): ?string
    {
        if (!in_array($width, self::WIDTHS, true)) return null;
        $source = self::resolve($path);
        if ($source === null || !is_file($source)) return null;

        $cached = self::cacheFile($path, $width);
        if (is_file($cached)) return $cached;
        return self::generate($source, $cached, $width) ? $cached : null;
    }

    /** Remove cached copies when the original is deleted. */
    public static function forget(string $path): void
    {
        foreach (self::WIDTHS as $w) {
            $f = self::cacheFile($path, $w);
            if (is_file($f)) @unlink($f);
        }
    }

    private static function cacheFile(string $path, int $width): string
    {
        return SUVASTU_STORAGE . '/cache/img/' . sha1($path) . '-' . $width . '.webp';
    }

    private static function generate(string $source, string $dest, int $width): bool
    {
        if (!function_exists('imagewebp')) return false;
        $info = @getimagesize($source);
        if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) return false;
        [$w, $h] = $info;
        if ($w < 1 || $h < 1) return false;

        // GD needs roughly 5 bytes per pixel for the source plus the target canvas
        $target = min($width, $w);
        $targetH = max(1, (int)round($h * $target / $w));
        $need = (int)(($w * $h + $target * $targetH) * 5.2) + 16 * 1048576;
        if (!self::ensureMemory($need)) return false;

        $dir = dirname($dest);
        if (!is_dir($dir) && !@mkdir($dir, 0750, true) && !is_dir($dir)) return false;

        try {
            $src = match ($info[2]) {
                IMAGETYPE_JPEG => @imagecreatefromjpeg($source),
                IMAGETYPE_PNG  => @imagecreatefrompng($source),
                IMAGETYPE_WEBP => @imagecreatefromwebp($source),
            };
            if (!$src) return false;

            $out = imagecreatetruecolor($target, $targetH);
            imagealphablending($out, false);
            imagesavealpha($out, true);
            imagecopyresampled($out, $src, 0, 0, 0, 0, $target, $targetH, $w, $h);
            unset($src);

            // Phone photos carry their rotation in EXIF, which WebP output would lose
            if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
                $angle = [3 => 180, 6 => -90, 8 => 90][(int)((@exif_read_data($source) ?: [])['Orientation'] ?? 1)] ?? 0;
                if ($angle) $out = imagerotate($out, $angle, 0);
            }

            $tmp = $dest . '.' . bin2hex(random_bytes(4)) . '.tmp';
            if (!imagewebp($out, $tmp, 82)) { @unlink($tmp); return false; }
            return @rename($tmp, $dest);
        } catch (Throwable $e) {
            log_line('warning', 'Image resize failed', ['source' => basename($source), 'error' => $e->getMessage()]);
            return false;
        }
    }

    private static function ensureMemory(int $need): bool
    {
        $limit = self::bytes((string)ini_get('memory_limit'));
        if ($limit < 0 || $limit - memory_get_usage(true) >= $need) return true;
        // Many shared hosts let a script raise its own limit up to a cap
        if ($need < 768 * 1048576) @ini_set('memory_limit', (string)($need + memory_get_usage(true) + 8 * 1048576));
        $limit = self::bytes((string)ini_get('memory_limit'));
        return $limit < 0 || $limit - memory_get_usage(true) >= $need;
    }

    private static function bytes(string $v): int
    {
        $v = trim($v);
        if ($v === '' || $v === '-1') return -1;
        return (int)$v * (['k' => 1024, 'm' => 1048576, 'g' => 1073741824][strtolower(substr($v, -1))] ?? 1);
    }
}
