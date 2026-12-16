<?php

namespace App\Helpers;

/**
 * Resolve Botble RvMedia paths to public URLs.
 * Botble biasanya menyimpan path relatif (mis. "products/abc.jpg") di ec_products.image
 * dan media_files.url — URL publik = {MEDIA_BASE_URL}/storage/{path}
 */
class Media
{
    public static function baseUrl(): string
    {
        if (defined('Env::MEDIA_BASE_URL') && \Env::MEDIA_BASE_URL) {
            return rtrim((string) \Env::MEDIA_BASE_URL, '/');
        }

        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';

        return $scheme . '://' . $host;
    }

    /**
     * Absolute filesystem path for /storage uploads.
     */
    public static function storageRoot(): string
    {
        if (defined('Env::MEDIA_STORAGE_PATH') && \Env::MEDIA_STORAGE_PATH) {
            return rtrim(str_replace('\\', '/', (string) \Env::MEDIA_STORAGE_PATH), '/');
        }

        // api/app/Helpers -> project root / storage
        return str_replace('\\', '/', dirname(__DIR__, 3) . '/storage');
    }

    public static function url(?string $path): string
    {
        $path = trim((string) $path);
        if ($path === '') {
            return '';
        }

        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }

        if (str_starts_with($path, 'data:')) {
            return $path;
        }

        $path = str_replace('\\', '/', $path);
        $path = ltrim($path, '/');

        if (str_starts_with($path, 'storage/')) {
            return self::baseUrl() . '/' . $path;
        }

        return self::baseUrl() . '/storage/' . $path;
    }

    public static function absolutePath(?string $relativeUrl): string
    {
        $path = str_replace('\\', '/', trim((string) $relativeUrl));
        $path = ltrim($path, '/');
        if (str_starts_with($path, 'storage/')) {
            $path = substr($path, 8);
        }
        return self::storageRoot() . '/' . $path;
    }

    public static function ensureDirectory(string $dir): bool
    {
        if (is_dir($dir)) {
            return true;
        }
        return mkdir($dir, 0755, true);
    }

    public static function sanitizeFileName(string $name): string
    {
        $name = preg_replace('/[^A-Za-z0-9._-]+/', '-', $name) ?? 'file';
        $name = trim($name, '-._');
        return $name !== '' ? $name : ('file-' . time());
    }

    /**
     * @return string[]
     */
    public static function urlsFromJson($images): array
    {
        if (is_string($images)) {
            $decoded = json_decode($images, true);
            $images = is_array($decoded) ? $decoded : [];
        }

        if (!is_array($images)) {
            return [];
        }

        $urls = [];
        foreach ($images as $item) {
            if (is_array($item)) {
                $item = $item['url'] ?? $item['path'] ?? '';
            }
            $url = self::url(is_string($item) ? $item : '');
            if ($url !== '') {
                $urls[] = $url;
            }
        }

        return $urls;
    }
}
