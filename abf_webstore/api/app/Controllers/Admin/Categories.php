<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Helpers\Media;

class Categories extends Controller
{
    private const STATUSES = ['published', 'draft', 'pending'];

    public function index()
    {
        $this->handleCors(); $this->requireAdmin();
        if (!$this->isGet()) $this->error('Method not allowed', 405);
        try {
            $rows = $this->db()->query(
                "SELECT c.*, (SELECT COUNT(DISTINCT cp.product_id)
                 FROM ec_product_category_product cp WHERE cp.category_id = c.id) AS product_count
                 FROM ec_product_categories c
                 ORDER BY c.parent_id ASC, c.`order` ASC, c.name ASC"
            )->result_array();
            $this->success(['items' => array_map([$this, 'transform'], $rows ?: [])], 'Categories loaded');
        } catch (\Throwable $e) {
            error_log('[Admin Categories:index] ' . $e->getMessage());
            $this->error('Gagal memuat kategori', 500, ['detail' => $e->getMessage()]);
        }
    }

    public function show($id = null)
    {
        $this->handleCors(); $this->requireAdmin();
        if (!$this->isGet()) $this->error('Method not allowed', 405);
        $id = (int) $id;
        if ($id <= 0) $this->error('ID kategori tidak valid', 422);
        try {
            $row = $this->db()->query(
                "SELECT c.*, (SELECT COUNT(DISTINCT cp.product_id)
                 FROM ec_product_category_product cp WHERE cp.category_id = c.id) AS product_count
                 FROM ec_product_categories c WHERE c.id = ? LIMIT 1", [$id]
            )->row_array();
            if (!$row) $this->error('Kategori tidak ditemukan', 404);
            $this->success($this->transform($row), 'Category loaded');
        } catch (\Throwable $e) {
            error_log('[Admin Categories:show] ' . $e->getMessage());
            $this->error('Gagal memuat kategori', 500, ['detail' => $e->getMessage()]);
        }
    }

    public function save($id = null)
    {
        $this->handleCors(); $this->requireAdmin();
        if (!$this->isPost()) $this->error('Method not allowed', 405);
        $id = (int) $id; $body = $this->getBody();
        $name = trim((string) ($body['name'] ?? ''));
        $status = strtolower(trim((string) ($body['status'] ?? 'draft')));
        $parentId = max(0, (int) ($body['parentId'] ?? 0));
        if ($name === '') $this->error('Nama kategori wajib diisi', 422);
        if (!in_array($status, self::STATUSES, true)) $this->error('Status kategori tidak valid', 422);
        if ($parentId === $id && $id > 0) $this->error('Kategori tidak dapat menjadi induknya sendiri', 422);
        try {
            if ($parentId > 0 && !$this->db()->get_where('ec_product_categories', ['id' => $parentId], 1)->row_array()) {
                $this->error('Kategori induk tidak ditemukan', 422);
            }
            $now = date('Y-m-d H:i:s');
            // `order` adalah kata kunci SQL; quote nama kolom agar insert/update
            // tidak gagal pada MySQL saat menyimpan kategori.
            $payload = ['name' => $name, 'parent_id' => $parentId, 'description' => (string) ($body['description'] ?? ''), 'status' => $status, 'image' => trim((string) ($body['image'] ?? '')), 'is_featured' => !empty($body['isFeatured']) ? 1 : 0, '`order`' => max(0, (int) ($body['order'] ?? 0)), 'updated_at' => $now];
            if ($id > 0) {
                if (!$this->db()->get_where('ec_product_categories', ['id' => $id], 1)->row_array()) $this->error('Kategori tidak ditemukan', 404);
                if ($this->hasDescendant($id, $parentId)) $this->error('Kategori induk tidak boleh merupakan anak kategori ini', 422);
                if ($this->db()->update('ec_product_categories', $payload, ['id' => $id]) === false) $this->error('Gagal menyimpan kategori', 500);
            } else {
                $id = (int) $this->db()->insert('ec_product_categories', $payload + ['created_at' => $now]);
                if ($id <= 0) $this->error('Gagal menambahkan kategori', 500);
            }
            $row = $this->db()->get_where('ec_product_categories', ['id' => $id], 1)->row_array();
            $this->success($this->transform($row), 'Kategori berhasil disimpan');
        } catch (\Throwable $e) {
            error_log('[Admin Categories:save] ' . $e->getMessage());
            $this->error('Gagal menyimpan kategori', 500, ['detail' => $e->getMessage()]);
        }
    }

    private function hasDescendant(int $id, int $candidate): bool
    {
        while ($candidate > 0) {
            if ($candidate === $id) return true;
            $row = $this->db()->get_where('ec_product_categories', ['id' => $candidate], 1)->row_array();
            $candidate = (int) ($row['parent_id'] ?? 0);
        }
        return false;
    }

    private function transform(array $row): array
    {
        return ['id' => (int) ($row['id'] ?? 0), 'name' => $row['name'] ?? '', 'parentId' => (int) ($row['parent_id'] ?? 0), 'description' => $row['description'] ?? '', 'status' => $row['status'] ?? 'draft', 'image' => $row['image'] ?? '', 'imageUrl' => Media::url($row['image'] ?? ''), 'isFeatured' => (bool) ($row['is_featured'] ?? false), 'order' => (int) ($row['order'] ?? 0), 'productCount' => (int) ($row['product_count'] ?? 0)];
    }
}
