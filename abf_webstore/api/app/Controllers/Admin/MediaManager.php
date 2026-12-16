<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Helpers\Media as MediaHelper;

/**
 * Media manager (Botble-compatible: media_folders + media_files).
 * URL: /Admin/MediaManager ...
 *
 * Schema Botble modern memakai parent_id (bukan parent).
 */
class MediaManager extends Controller
{
    private const FOLDERS = 'media_folders';
    private const FILES = 'media_files';

    public function index()
    {
        $this->browse();
    }

    /** GET /Admin/MediaManager/browse?folder_id=0 */
    public function browse()
    {
        $this->handleCors();
        $this->requireAdmin();
        if (!$this->isGet()) {
            $this->error('Method not allowed', 405);
        }

        $folderId = (int) $this->query('folder_id', 0);

        try {
            $folders = $this->db()->query(
                "SELECT id, name, slug, parent_id, created_at, updated_at
                 FROM " . self::FOLDERS . "
                 WHERE parent_id = ?
                 ORDER BY name ASC",
                [$folderId]
            )->result_array();

            // Jangan SELECT alt — beberapa versi Botble tidak punya kolom itu
            $files = $this->db()->query(
                "SELECT id, name, folder_id, mime_type, size, url, created_at, updated_at
                 FROM " . self::FILES . "
                 WHERE folder_id = ?
                 ORDER BY created_at DESC",
                [$folderId]
            )->result_array();

            $this->success([
                'folderId' => $folderId,
                'breadcrumb' => $this->buildBreadcrumb($folderId),
                'folders' => array_map([$this, 'transformFolder'], $folders ?: []),
                'files' => array_map([$this, 'transformFile'], $files ?: []),
            ], 'Media loaded');
        } catch (\Throwable $e) {
            $this->error('Failed to load media', 500, ['detail' => $e->getMessage()]);
        }
    }

    /** POST /Admin/MediaManager/create_folder  { name, parent|parent_id } */
    public function create_folder()
    {
        $this->handleCors();
        $this->requireAdmin();
        if (!$this->isPost()) {
            $this->error('Method not allowed', 405);
        }

        $body = $this->getBody();
        $name = trim((string) ($body['name'] ?? ''));
        $parent = (int) ($body['parent_id'] ?? $body['parent'] ?? 0);

        if ($name === '') {
            $this->error('Folder name is required', 400);
        }

        try {
            $slug = $this->uniqueFolderSlug($this->slugify($name), $parent);
            $now = date('Y-m-d H:i:s');

            $payload = [
                'name' => $name,
                'slug' => $slug,
                'parent_id' => $parent,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            try {
                $id = $this->db()->insert(self::FOLDERS, $payload + ['user_id' => 0]);
            } catch (\Throwable $e) {
                $id = $this->db()->insert(self::FOLDERS, $payload);
            }

            if (!$id) {
                $this->error('Failed to create folder', 500);
            }

            $row = $this->db()->get_where(self::FOLDERS, ['id' => $id], 1)->row_array();
            $this->success($this->transformFolder($row), 'Folder created');
        } catch (\Throwable $e) {
            $this->error('Failed to create folder', 500, ['detail' => $e->getMessage()]);
        }
    }

    /** POST /Admin/MediaManager/rename_folder  { id, name } */
    public function rename_folder()
    {
        $this->handleCors();
        $this->requireAdmin();
        if (!$this->isPost()) {
            $this->error('Method not allowed', 405);
        }

        $body = $this->getBody();
        $id = (int) ($body['id'] ?? 0);
        $name = trim((string) ($body['name'] ?? ''));

        if ($id <= 0 || $name === '') {
            $this->error('id and name are required', 400);
        }

        try {
            $row = $this->db()->get_where(self::FOLDERS, ['id' => $id], 1)->row_array();
            if (!$row) {
                $this->error('Folder not found', 404);
            }

            $parent = $this->folderParentId($row);
            $slug = $this->uniqueFolderSlug($this->slugify($name), $parent, $id);
            $ok = $this->db()->update(self::FOLDERS, [
                'name' => $name,
                'slug' => $slug,
                'updated_at' => date('Y-m-d H:i:s'),
            ], ['id' => $id]);

            if (!$ok) {
                $this->error('Failed to rename folder', 500);
            }

            $row = $this->db()->get_where(self::FOLDERS, ['id' => $id], 1)->row_array();
            $this->success($this->transformFolder($row), 'Folder renamed');
        } catch (\Throwable $e) {
            $this->error('Failed to rename folder', 500, ['detail' => $e->getMessage()]);
        }
    }

    /** POST /Admin/MediaManager/delete_folder  { id } */
    public function delete_folder()
    {
        $this->handleCors();
        $this->requireAdmin();
        if (!$this->isPost()) {
            $this->error('Method not allowed', 405);
        }

        $body = $this->getBody();
        $id = (int) ($body['id'] ?? 0);
        if ($id <= 0) {
            $this->error('id is required', 400);
        }

        try {
            $childFolders = $this->db()->query(
                "SELECT COUNT(*) AS total FROM " . self::FOLDERS . " WHERE parent_id = ?",
                [$id]
            )->row_array();
            $childFiles = $this->db()->query(
                "SELECT COUNT(*) AS total FROM " . self::FILES . " WHERE folder_id = ?",
                [$id]
            )->row_array();

            if ((int) ($childFolders['total'] ?? 0) > 0 || (int) ($childFiles['total'] ?? 0) > 0) {
                $this->error('Folder tidak kosong. Kosongkan dulu sebelum menghapus.', 400);
            }

            $ok = $this->db()->delete(self::FOLDERS, ['id' => $id]);
            if (!$ok) {
                $this->error('Failed to delete folder', 500);
            }

            $this->success(['id' => $id], 'Folder deleted');
        } catch (\Throwable $e) {
            $this->error('Failed to delete folder', 500, ['detail' => $e->getMessage()]);
        }
    }

    /** POST /Admin/MediaManager/upload  multipart: folder_id, file|files[] */
    public function upload()
    {
        $this->handleCors();
        $this->requireAdmin();
        if (!$this->isPost()) {
            $this->error('Method not allowed', 405);
        }

        $folderId = (int) ($_POST['folder_id'] ?? 0);
        $uploaded = $this->normalizeUploads();

        if (!$uploaded) {
            $this->error('No file uploaded', 400);
        }

        try {
            $root = MediaHelper::storageRoot();

            // Buat folder storage secara "diam" — warning ditahan agar tidak
            // ditangkap handler global init.php (yang menghasilkan "PHP Error").
            if (!is_dir($root)) {
                $ok = $this->withoutWarnings(static fn () => mkdir($root, 0755, true));
                if (!$ok && !is_dir($root)) {
                    $err = error_get_last();
                    $this->error('Tidak bisa membuat folder penyimpanan: ' . ($err['message'] ?? 'mkdir gagal'), 500, [
                        'path' => $root,
                    ]);
                }
            }
            if (!is_dir($root) || !is_writable($root)) {
                $this->error('Folder penyimpanan tidak writable', 500, ['path' => $root]);
            }

            $relativeDir = $this->folderRelativePath($folderId);
            $absDir = $root . ($relativeDir !== '' ? '/' . $relativeDir : '');
            if (!is_dir($absDir)) {
                $ok = $this->withoutWarnings(static fn () => mkdir($absDir, 0755, true));
                if (!$ok && !is_dir($absDir)) {
                    $err = error_get_last();
                    $this->error('Tidak bisa membuat folder penyimpanan: ' . ($err['message'] ?? 'mkdir gagal'), 500, [
                        'path' => $absDir,
                    ]);
                }
            }
            if (!is_writable($absDir)) {
                $this->error('Folder penyimpanan tidak writable', 500, [
                    'path' => $absDir,
                ]);
            }

            $saved = [];
            $failReason = null;
            foreach ($uploaded as $file) {
                if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                    continue;
                }

                $original = (string) ($file['name'] ?? 'file');
                $tmp = (string) ($file['tmp_name'] ?? '');
                if ($tmp === '' || !is_uploaded_file($tmp)) {
                    continue;
                }

                $safe = MediaHelper::sanitizeFileName($original);
                $ext = strtolower(pathinfo($safe, PATHINFO_EXTENSION));
                $base = pathinfo($safe, PATHINFO_FILENAME);
                $finalName = $base . '-' . substr(uniqid('', true), -6) . ($ext ? '.' . $ext : '');
                $relative = ($relativeDir !== '' ? $relativeDir . '/' : '') . $finalName;
                $absolute = $root . '/' . $relative;

                if (!$this->withoutWarnings(static fn () => move_uploaded_file($tmp, $absolute))) {
                    $err = error_get_last();
                    $failReason = $failReason ?? ($err['message'] ?? 'move_uploaded_file gagal');
                    continue;
                }

                $mime = function_exists('mime_content_type') ? (string) (@mime_content_type($absolute) ?: '') : '';
                if ($mime === '') {
                    $mime = (string) ($file['type'] ?? 'application/octet-stream');
                }
                $size = @filesize($absolute) ?: (int) ($file['size'] ?? 0);
                $now = date('Y-m-d H:i:s');

                $payload = [
                    'user_id' => 0,
                    'name' => $original,
                    'folder_id' => $folderId,
                    'mime_type' => $mime,
                    'size' => $size,
                    'url' => $relative,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                // Kolom options/alt hanya ada di sebagian versi Botble — coba,
                // lalu fallback tanpa kolom itu (insert() bisa kembalikan false
                // atau melempar exception tergantung mode error mysqli).
                $id = false;
                try {
                    $id = $this->db()->insert(self::FILES, $payload + [
                        'options' => null,
                        'alt' => pathinfo($original, PATHINFO_FILENAME),
                    ]);
                } catch (\Throwable $e) {
                    $id = false;
                }
                if (!$id) {
                    try {
                        $id = $this->db()->insert(self::FILES, $payload);
                    } catch (\Throwable $e) {
                        $id = false;
                    }
                }
                if (!$id) {
                    $failReason = $failReason ?? 'Gagal menyimpan data ke database';
                    continue;
                }

                $row = $this->db()->get_where(self::FILES, ['id' => $id], 1)->row_array();
                if ($row) {
                    $saved[] = $this->transformFile($row);
                }
            }

            if (!$saved) {
                $this->error(
                    'Upload gagal: ' . ($failReason ?? 'Tidak ada file yang tersimpan'),
                    500,
                    ['path' => $root]
                );
            }

            $this->success([
                'items' => $saved,
                'count' => count($saved),
            ], 'Upload success');
        } catch (\Throwable $e) {
            $this->error('Upload failed', 500, ['detail' => $e->getMessage()]);
        }
    }

    /** POST /Admin/MediaManager/rename_file  { id, name } */
    public function rename_file()
    {
        $this->handleCors();
        $this->requireAdmin();
        if (!$this->isPost()) {
            $this->error('Method not allowed', 405);
        }

        $body = $this->getBody();
        $id = (int) ($body['id'] ?? 0);
        $name = trim((string) ($body['name'] ?? ''));

        if ($id <= 0 || $name === '') {
            $this->error('id and name are required', 400);
        }

        try {
            $row = $this->db()->get_where(self::FILES, ['id' => $id], 1)->row_array();
            if (!$row) {
                $this->error('File not found', 404);
            }

            $ok = $this->db()->update(self::FILES, [
                'name' => $name,
                'updated_at' => date('Y-m-d H:i:s'),
            ], ['id' => $id]);

            if (!$ok) {
                $this->error('Failed to rename file', 500);
            }

            $row = $this->db()->get_where(self::FILES, ['id' => $id], 1)->row_array();
            $this->success($this->transformFile($row), 'File renamed');
        } catch (\Throwable $e) {
            $this->error('Failed to rename file', 500, ['detail' => $e->getMessage()]);
        }
    }

    /** POST /Admin/MediaManager/delete_file  { id } */
    public function delete_file()
    {
        $this->handleCors();
        $this->requireAdmin();
        if (!$this->isPost()) {
            $this->error('Method not allowed', 405);
        }

        $body = $this->getBody();
        $id = (int) ($body['id'] ?? 0);
        if ($id <= 0) {
            $this->error('id is required', 400);
        }

        try {
            $row = $this->db()->get_where(self::FILES, ['id' => $id], 1)->row_array();
            if (!$row) {
                $this->error('File not found', 404);
            }

            $absolute = MediaHelper::absolutePath($row['url'] ?? '');
            if ($absolute && is_file($absolute)) {
                @unlink($absolute);
            }

            $ok = $this->db()->delete(self::FILES, ['id' => $id]);
            if (!$ok) {
                $this->error('Failed to delete file', 500);
            }

            $this->success(['id' => $id], 'File deleted');
        } catch (\Throwable $e) {
            $this->error('Failed to delete file', 500, ['detail' => $e->getMessage()]);
        }
    }

    /**
     * Jalankan callable dengan error handler sementara yang menelan semua
     * warning/notice, supaya handler global init.php tidak mengubah warning
     * filesystem menjadi response 500 "PHP Error".
     */
    private function withoutWarnings(callable $fn)
    {
        set_error_handler(static function () {
            return true;
        });

        error_clear_last();

        try {
            return $fn();
        } finally {
            restore_error_handler();
        }
    }

    private function folderParentId(array $row): int
    {
        if (array_key_exists('parent_id', $row)) {
            return (int) $row['parent_id'];
        }
        return (int) ($row['parent'] ?? 0);
    }

    private function transformFolder(?array $row): ?array
    {
        if (!$row) {
            return null;
        }

        return [
            'id' => (int) $row['id'],
            'name' => $row['name'] ?? '',
            'slug' => $row['slug'] ?? '',
            'parent' => $this->folderParentId($row),
            'parentId' => $this->folderParentId($row),
            'createdAt' => $row['created_at'] ?? null,
            'updatedAt' => $row['updated_at'] ?? null,
        ];
    }

    private function transformFile(?array $row): ?array
    {
        if (!$row) {
            return null;
        }

        $url = $row['url'] ?? '';
        $mime = (string) ($row['mime_type'] ?? '');
        $isImage = str_starts_with($mime, 'image/');
        if (!$isImage && $url !== '') {
            $ext = strtolower(pathinfo($url, PATHINFO_EXTENSION));
            $isImage = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'bmp'], true);
        }

        return [
            'id' => (int) $row['id'],
            'name' => $row['name'] ?? '',
            'folderId' => (int) ($row['folder_id'] ?? 0),
            'mimeType' => $mime,
            'size' => (int) ($row['size'] ?? 0),
            'sizeLabel' => $this->formatBytes((int) ($row['size'] ?? 0)),
            'url' => $url,
            'fullUrl' => MediaHelper::url($url),
            'alt' => $row['alt'] ?? '',
            'isImage' => $isImage,
            'createdAt' => $row['created_at'] ?? null,
            'updatedAt' => $row['updated_at'] ?? null,
        ];
    }

    private function buildBreadcrumb(int $folderId): array
    {
        $crumbs = [['id' => 0, 'name' => 'Media']];
        if ($folderId <= 0) {
            return $crumbs;
        }

        $chain = [];
        $current = $folderId;
        $guard = 0;
        while ($current > 0 && $guard < 40) {
            $row = $this->db()->get_where(self::FOLDERS, ['id' => $current], 1)->row_array();
            if (!$row) {
                break;
            }
            array_unshift($chain, [
                'id' => (int) $row['id'],
                'name' => $row['name'] ?? 'Folder',
            ]);
            $current = $this->folderParentId($row);
            $guard++;
        }

        return array_merge($crumbs, $chain);
    }

    private function folderRelativePath(int $folderId): string
    {
        if ($folderId <= 0) {
            return '';
        }

        $parts = [];
        $current = $folderId;
        $guard = 0;
        while ($current > 0 && $guard < 40) {
            $row = $this->db()->get_where(self::FOLDERS, ['id' => $current], 1)->row_array();
            if (!$row) {
                break;
            }
            $slug = $row['slug'] ?: $this->slugify($row['name'] ?? 'folder');
            array_unshift($parts, $slug);
            $current = $this->folderParentId($row);
            $guard++;
        }

        return implode('/', $parts);
    }

    private function slugify(string $text): string
    {
        $text = strtolower(trim($text));
        $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? 'folder';
        return trim($text, '-') ?: 'folder';
    }

    private function uniqueFolderSlug(string $slug, int $parent, int $ignoreId = 0): string
    {
        $base = $slug;
        $i = 1;
        while (true) {
            $rows = $this->db()->query(
                "SELECT id FROM " . self::FOLDERS . " WHERE slug = ? AND parent_id = ? LIMIT 1",
                [$slug, $parent]
            )->result_array();
            $exists = $rows[0] ?? null;
            if (!$exists || (int) $exists['id'] === $ignoreId) {
                return $slug;
            }
            $i++;
            $slug = $base . '-' . $i;
        }
    }

    private function normalizeUploads(): array
    {
        if (!empty($_FILES['file']) && is_array($_FILES['file'])) {
            if (!isset($_FILES['file']['name']) || is_string($_FILES['file']['name'])) {
                return [$_FILES['file']];
            }
        }

        if (!empty($_FILES['files']) && is_array($_FILES['files']['name'])) {
            $out = [];
            foreach ($_FILES['files']['name'] as $i => $name) {
                $out[] = [
                    'name' => $name,
                    'type' => $_FILES['files']['type'][$i] ?? '',
                    'tmp_name' => $_FILES['files']['tmp_name'][$i] ?? '',
                    'error' => $_FILES['files']['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                    'size' => $_FILES['files']['size'][$i] ?? 0,
                ];
            }
            return $out;
        }

        return [];
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes . ' B';
        }
        if ($bytes < 1048576) {
            return round($bytes / 1024, 1) . ' KB';
        }
        return round($bytes / 1048576, 1) . ' MB';
    }
}
