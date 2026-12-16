<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Helpers\Media;
use App\Services\Orins;

/**
 * Product management foundation for the CMS.
 * URL: GET /Admin/Products?search=&status=&page=&per_page=
 */
class Products extends Controller
{
    private const STATUSES = ['published', 'draft', 'pending', 'discontinued'];
    private const PRODUCT_MEDIA_SETTINGS = 'abf_product_media_settings';
    /** @var array<string, true>|null */
    private ?array $productColumns = null;

    public function index()
    {
        $this->handleCors();
        $this->requireAdmin();

        if (!$this->isGet()) {
            $this->error('Method not allowed', 405);
        }

        $page = max(1, (int) $this->query('page', 1));
        $perPage = max(10, min((int) $this->query('per_page', 20), 100));
        $search = trim((string) $this->query('search', $this->query('q', '')));
        $status = strtolower(trim((string) $this->query('status', 'all')));
        $allowedStatuses = array_merge(['all'], self::STATUSES);

        if (!in_array($status, $allowedStatuses, true)) {
            $this->error('Status filter tidak valid', 422);
        }

        $where = ['(p.is_variation = 0 OR p.is_variation IS NULL)'];
        $params = [];

        if ($status !== 'all') {
            $where[] = 'p.status = ?';
            $params[] = $status;
        } else {
            // Produk "discontinued" diarsipkan: hanya tampil di menu Arsip,
            // tidak di daftar produk utama.
            $where[] = "p.status != 'discontinued'";
        }

        if ($search !== '') {
            $where[] = '(p.name LIKE ? OR p.sku LIKE ?)';
            $term = '%' . $search . '%';
            $params[] = $term;
            $params[] = $term;
        }

        $whereSql = implode(' AND ', $where);

        try {
            $countRow = $this->db()->query(
                "SELECT COUNT(*) AS total FROM ec_products p WHERE {$whereSql}",
                $params
            )->row_array();
            $total = (int) ($countRow['total'] ?? 0);
            $lastPage = max(1, (int) ceil($total / $perPage));
            $page = min($page, $lastPage);
            $offset = ($page - 1) * $perPage;

            // p.* mengikuti schema Botble yang tersedia di server. Jangan memilih
            // kolom satu per satu karena beberapa instalasi lama tidak menyimpan
            // updated_at/kolom tambahan yang dipakai versi baru.
            $rows = $this->db()->query(
                "SELECT p.*, b.name AS brand_name
                 FROM ec_products p
                 LEFT JOIN ec_brands b ON b.id = p.brand_id
                 WHERE {$whereSql}
                 ORDER BY p.id DESC
                 LIMIT {$perPage} OFFSET {$offset}",
                $params
            )->result_array();

            $items = array_map(function (array $row): array {
                $image = Media::url($row['image'] ?? '');
                if ($image === '') {
                    $gallery = Media::urlsFromJson($row['images'] ?? []);
                    $image = $gallery[0] ?? '';
                }
                return [
                    'id' => (int) $row['id'],
                    'name' => $row['name'] ?? '',
                    'sku' => $row['sku'] ?? '',
                    'image' => $image,
                    'price' => (float) ($row['price'] ?? 0),
                    'salePrice' => $this->promoActive($row)
                        ? (float) $row['sale_price']
                        : null,
                    'saleStart' => !empty($row['start_date']) ? $row['start_date'] : null,
                    'saleEnd' => !empty($row['end_date']) ? $row['end_date'] : null,
                    'quantity' => (int) ($row['quantity'] ?? 0),
                    'orinsId' => !empty($row['orins_id']) ? (int) $row['orins_id'] : null,
                    'status' => $row['status'] ?? 'draft',
                    'isFeatured' => (bool) ($row['is_featured'] ?? false),
                    'isPreorder' => (bool) ($row['abf_is_preorder'] ?? false),
                    'isPopular' => (bool) ($row['abf_is_popular'] ?? false),
                    'brand' => $row['brand_name'] ?? '',
                    'updatedAt' => $row['updated_at'] ?? null,
                ];
            }, $rows ?: []);

            $this->success([
                'items' => $items,
                'pagination' => [
                    'page' => $page,
                    'perPage' => $perPage,
                    'total' => $total,
                    'lastPage' => $lastPage,
                ],
                'filters' => [
                    'search' => $search,
                    'status' => $status,
                ],
            ], 'Products loaded');
        } catch (\Throwable $e) {
            error_log('[Admin Products:index] ' . $e->getMessage());
            $this->error('Gagal memuat produk', 500, ['detail' => $e->getMessage()]);
        }
    }

    /** GET /Admin/Products/orins_items?q= */
    public function orins_items()
    {
        $this->handleCors();
        $this->requireAdmin();
        if (!$this->isGet()) {
            $this->error('Method not allowed', 405);
        }

        $query = strtolower(trim((string) $this->query('q', '')));
        try {
            $items = (new Orins())->items();
            if ($query !== '') {
                $items = array_values(array_filter($items, static function (array $item) use ($query): bool {
                    return str_contains(strtolower((string) ($item['nama_barang'] ?? '')), $query)
                        || str_contains((string) ($item['id'] ?? ''), $query);
                }));
            }
            $this->success(['items' => $items], 'Barang ORINS loaded');
        } catch (\Throwable $e) {
            error_log('[Admin Products:orins_items] ' . $e->getMessage());
            $this->success(['items' => []], 'Barang ORINS tidak tersedia');
        }
    }

    /** GET /Admin/Products/show/{id} */
    public function show($id = null)
    {
        $this->handleCors();
        $this->requireAdmin();
        if (!$this->isGet()) {
            $this->error('Method not allowed', 405);
        }

        $id = (int) $id;
        if ($id <= 0) {
            $this->error('ID produk tidak valid', 422);
        }

        try {
            $row = $this->db()->query(
                "SELECT p.* FROM ec_products p
                 WHERE p.id = ? AND (p.is_variation = 0 OR p.is_variation IS NULL)
                 LIMIT 1",
                [$id]
            )->row_array();

            if (!$row) {
                $this->error('Produk tidak ditemukan', 404);
            }

            $data = $this->transformForm($row);
            $data['categoryIds'] = $this->loadCategoryIds($id);
            $this->success($data, 'Product loaded');
        } catch (\Throwable $e) {
            error_log('[Admin Products:show] ' . $e->getMessage());
            $this->error('Gagal memuat produk', 500, ['detail' => $e->getMessage()]);
        }
    }

    /** POST /Admin/Products/save/{id?} */
    public function save($id = null)
    {
        $this->handleCors();
        $this->requireAdmin();
        if (!$this->isPost()) {
            $this->error('Method not allowed', 405);
        }

        $id = (int) $id;
        $body = $this->getBody();
        $name = trim((string) ($body['name'] ?? ''));
        $sku = trim((string) ($body['sku'] ?? ''));
        $status = strtolower(trim((string) ($body['status'] ?? 'draft')));

        if ($name === '') {
            $this->error('Nama produk wajib diisi', 422);
        }
        if (!in_array($status, self::STATUSES, true)) {
            $this->error('Status produk tidak valid', 422);
        }

        $price = max(0, (float) ($body['price'] ?? 0));
        $salePrice = ($body['salePrice'] ?? '') === '' || $body['salePrice'] === null
            ? null
            : max(0, (float) $body['salePrice']);
        if ($salePrice !== null && $salePrice >= $price) {
            $this->error('Harga promo harus lebih kecil dari harga normal', 422);
        }

        // Periode promo (opsional). Kosong = promo selalu aktif.
        $saleStart = $this->normalisePromoDate((string) ($body['saleStart'] ?? ''), false);
        $saleEnd = $this->normalisePromoDate((string) ($body['saleEnd'] ?? ''), true);
        if ($saleStart !== null && $saleEnd !== null && strtotime($saleStart) > strtotime($saleEnd)) {
            $this->error('Periode promo tidak valid (tanggal mulai setelah tanggal selesai)', 422);
        }
        if ($salePrice === null) {
            // Tanpa harga promo, periode dibersihkan.
            $saleStart = null;
            $saleEnd = null;
        }

        try {
            if ($sku !== '') {
                $duplicate = $this->db()->query(
                    'SELECT id FROM ec_products WHERE sku = ? AND id != ? LIMIT 1',
                    [$sku, $id]
                )->row_array();
                if ($duplicate) {
                    $this->error('SKU sudah digunakan produk lain', 422);
                }
            }

            $now = date('Y-m-d H:i:s');
            $this->ensurePreorderColumn();
            $this->ensurePopularColumn();
            $payload = [
                'name' => $name,
                'sku' => $sku,
                'image' => trim((string) ($body['image'] ?? '')),
                'price' => $price,
                'sale_price' => $salePrice,
                'start_date' => $saleStart,
                'end_date' => $saleEnd,
                'quantity' => max(0, (int) ($body['quantity'] ?? 0)),
                'status' => $status,
                'is_featured' => !empty($body['isFeatured']) ? 1 : 0,
                'abf_is_preorder' => !empty($body['isPreorder']) ? 1 : 0,
                'abf_is_popular' => !empty($body['isPopular']) ? 1 : 0,
                'description' => (string) ($body['description'] ?? ''),
                'content' => (string) ($body['content'] ?? ''),
                'weight' => max(0, (float) ($body['weight'] ?? 0)),
                'length' => max(0, (float) ($body['length'] ?? 0)),
                'wide' => max(0, (float) ($body['width'] ?? 0)),
                'height' => max(0, (float) ($body['height'] ?? 0)),
                'updated_at' => $now,
            ];

            // `orins_id` is an optional extension to the original Botble schema.
            if ($this->hasOrinsIdColumn()) {
                $payload['orins_id'] = !empty($body['orinsId'])
                    ? (string) ((int) $body['orinsId'])
                    : null;
            }

            if (array_key_exists('images', $body)) {
                $images = $this->normaliseImages($body['images']);
                $payload['images'] = json_encode($images, JSON_UNESCAPED_SLASHES);
                if (trim((string) $payload['image']) === '' && $images) {
                    $payload['image'] = $images[0];
                }
            }

            // Production uses a Botble database whose schema may differ from
            // the one used while developing this API. In particular, older
            // schemas do not have custom columns such as `image` or `orins_id`.
            // Sending an unknown column makes MySQL reject the whole UPDATE.
            $payload = $this->supportedProductPayload($payload);

            if ($id > 0) {
                $existing = $this->db()->get_where('ec_products', ['id' => $id], 1)->row_array();
                if (!$existing || !empty($existing['is_variation'])) {
                    $this->error('Produk tidak ditemukan', 404);
                }
                $ok = $this->db()->update('ec_products', $payload, ['id' => $id]);
                if ($ok === false) {
                    $this->error('Gagal memperbarui produk', 500);
                }
                $message = 'Produk berhasil diperbarui';
            } else {
                $createPayload = $this->supportedProductPayload($payload + [
                    'created_at' => $now,
                    'is_variation' => 0,
                    'with_storehouse_management' => 1,
                    'allow_checkout_when_out_of_stock' => 0,
                    'order' => 0,
                    'images' => '[]',
                ]);
                $id = (int) $this->db()->insert('ec_products', $createPayload);
                if ($id <= 0) {
                    $this->error('Gagal menambahkan produk', 500);
                }
                $message = 'Produk berhasil ditambahkan';
            }

            if (array_key_exists('categoryIds', $body)) {
                $this->syncCategories($id, $body['categoryIds']);
            }

            $row = $this->db()->query(
                "SELECT p.* FROM ec_products p WHERE p.id = ? LIMIT 1",
                [$id]
            )->row_array();
            $data = $this->transformForm($row);
            $data['categoryIds'] = $this->loadCategoryIds($id);
            $this->success($data, $message);
        } catch (\Throwable $e) {
            error_log('[Admin Products:save] ' . $e->getMessage());
            $this->error('Gagal menyimpan produk', 500, ['detail' => $e->getMessage()]);
        }
    }

    private function transformForm(array $row): array
    {
        return [
            'id' => (int) ($row['id'] ?? 0),
            'name' => $row['name'] ?? '',
            'sku' => $row['sku'] ?? '',
            'image' => $row['image'] ?? '',
            'imageUrl' => Media::url($row['image'] ?? ''),
            'images' => $this->normaliseImages($row['images'] ?? []),
            'price' => (float) ($row['price'] ?? 0),
            'salePrice' => ($row['sale_price'] ?? '') !== '' && $row['sale_price'] !== null
                ? (float) $row['sale_price']
                : null,
            'saleStart' => !empty($row['start_date']) ? $row['start_date'] : null,
            'saleEnd' => !empty($row['end_date']) ? $row['end_date'] : null,
            'quantity' => (int) ($row['quantity'] ?? 0),
            'status' => $row['status'] ?? 'draft',
            'isFeatured' => (bool) ($row['is_featured'] ?? false),
            'isPreorder' => (bool) ($row['abf_is_preorder'] ?? false),
            'isPopular' => (bool) ($row['abf_is_popular'] ?? false),
            'description' => $row['description'] ?? '',
            'content' => $row['content'] ?? '',
            'weight' => (float) ($row['weight'] ?? 0),
            'length' => (float) ($row['length'] ?? 0),
            'width' => (float) ($row['wide'] ?? 0),
            'height' => (float) ($row['height'] ?? 0),
            'orinsId' => !empty($row['orins_id']) ? (int) $row['orins_id'] : null,
        ];
    }

    /** Promo sedang aktif (harga promo diisi & dalam rentang periode). */
    private function promoActive(array $row): bool
    {
        $sale = $row['sale_price'] ?? null;
        if ($sale === null || $sale === '' || (float) $sale <= 0) {
            return false;
        }
        $now = time();
        if (!empty($row['start_date'])) {
            $start = strtotime($row['start_date']);
            if ($start && $start > $now) {
                return false;
            }
        }
        if (!empty($row['end_date'])) {
            $end = strtotime($row['end_date']);
            if ($end && $end < $now) {
                return false;
            }
        }
        return true;
    }

    /**
     * Normalisasi input tanggal promo. Input hanya tanggal (YYYY-MM-DD) memakai
     * awal/akhir hari. Kosong/invalid mengembalikan null (periode tak dibatasi).
     */
    private function normalisePromoDate(string $value, bool $endOfDay): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }
        $ts = strtotime($value);
        if ($ts === false) {
            return null;
        }
        if (strlen($value) <= 10) {
            return date('Y-m-d', $ts) . ($endOfDay ? ' 23:59:59' : ' 00:00:00');
        }
        return date('Y-m-d H:i:s', $ts);
    }

    /** @param mixed $input @return string[] */
    private function normaliseImages($input): array
    {
        if (is_string($input)) {
            $decoded = json_decode($input, true);
            $input = is_array($decoded) ? $decoded : [];
        }
        if (!is_array($input)) {
            return [];
        }

        $images = [];
        foreach ($input as $value) {
            if (is_array($value)) {
                $value = $value['url'] ?? $value['path'] ?? '';
            }
            $value = trim((string) $value);
            if ($value !== '' && !in_array($value, $images, true)) {
                $images[] = $value;
            }
        }
        return $images;
    }

    private function hasOrinsIdColumn(): bool
    {
        return isset($this->productColumns()['orins_id']);
    }

    /**
     * Pastikan kolom penanda "Pre Order" tersedia di ec_products (sekali saja).
     */
    private function ensurePreorderColumn(): void
    {
        if (isset($this->productColumns()['abf_is_preorder'])) {
            return;
        }

        try {
            $this->db()->query(
                'ALTER TABLE ec_products ADD COLUMN abf_is_preorder TINYINT(1) NOT NULL DEFAULT 0'
            );
        } catch (\Throwable $e) {
            error_log('[Admin Products:ensurePreorderColumn] ' . $e->getMessage());
        }

        $this->productColumns = null;
    }

    /**
     * Pastikan kolom penanda "Populer" tersedia di ec_products (sekali saja).
     */
    private function ensurePopularColumn(): void
    {
        if (isset($this->productColumns()['abf_is_popular'])) {
            return;
        }

        try {
            $this->db()->query(
                'ALTER TABLE ec_products ADD COLUMN abf_is_popular TINYINT(1) NOT NULL DEFAULT 0'
            );
        } catch (\Throwable $e) {
            error_log('[Admin Products:ensurePopularColumn] ' . $e->getMessage());
        }

        $this->productColumns = null;
    }

    /** @return array<string, true> */
    private function productColumns(): array
    {
        if ($this->productColumns !== null) {
            return $this->productColumns;
        }

        $rows = $this->db()->query('SHOW COLUMNS FROM ec_products')->result_array();
        $columns = [];
        foreach ($rows ?: [] as $row) {
            $field = (string) ($row['Field'] ?? '');
            if ($field !== '') {
                $columns[$field] = true;
            }
        }
        return $this->productColumns = $columns;
    }

    /** @param array<string, mixed> $payload @return array<string, mixed> */
    private function supportedProductPayload(array $payload): array
    {
        return array_intersect_key($payload, $this->productColumns());
    }

    private function ensureMediaSettings(): void
    {
        $this->db()->query(
            "CREATE TABLE IF NOT EXISTS " . self::PRODUCT_MEDIA_SETTINGS . " (
                product_id BIGINT UNSIGNED NOT NULL,
                detail_folder_id BIGINT UNSIGNED NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                PRIMARY KEY (product_id),
                KEY detail_folder_id (detail_folder_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    /** @return string[] */
    private function imagesFromFolder(int $folderId): array
    {
        $folder = $this->db()->get_where('media_folders', ['id' => $folderId], 1)->row_array();
        if (!$folder) {
            $this->error('Folder gambar detail tidak ditemukan', 422);
        }

        $rows = $this->db()->query(
            "SELECT url, mime_type FROM media_files WHERE folder_id = ? ORDER BY created_at ASC, id ASC",
            [$folderId]
        )->result_array();
        $images = [];
        foreach ($rows ?: [] as $row) {
            $mime = (string) ($row['mime_type'] ?? '');
            $url = trim((string) ($row['url'] ?? ''));
            $extension = strtolower(pathinfo($url, PATHINFO_EXTENSION));
            if (str_starts_with($mime, 'image/') || in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'bmp'], true)) {
                $images[] = $url;
            }
        }
        return $images;
    }

    private function saveDetailFolder(int $productId, int $folderId, string $now): void
    {
        $existing = $this->db()->get_where(self::PRODUCT_MEDIA_SETTINGS, ['product_id' => $productId], 1)->row_array();
        if ($existing) {
            $this->db()->update(self::PRODUCT_MEDIA_SETTINGS, [
                'detail_folder_id' => $folderId > 0 ? $folderId : null,
                'updated_at' => $now,
            ], ['product_id' => $productId]);
            return;
        }

        $this->db()->insert(self::PRODUCT_MEDIA_SETTINGS, [
            'product_id' => $productId,
            'detail_folder_id' => $folderId > 0 ? $folderId : null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    /** @return int[] */
    private function loadCategoryIds(int $productId): array
    {
        $rows = $this->db()->query(
            'SELECT category_id FROM ec_product_category_product WHERE product_id = ? ORDER BY category_id ASC',
            [$productId]
        )->result_array();
        return array_map(static fn (array $row): int => (int) $row['category_id'], $rows ?: []);
    }

    /** @param mixed $input */
    private function syncCategories(int $productId, $input): void
    {
        $ids = is_array($input) ? $input : [];
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0)));

        if ($ids) {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $validRows = $this->db()->query(
                "SELECT id FROM ec_product_categories WHERE id IN ({$placeholders})",
                $ids
            )->result_array();
            if (count($validRows ?: []) !== count($ids)) {
                $this->error('Satu atau lebih kategori tidak ditemukan', 422);
            }
        }

        $this->db()->delete('ec_product_category_product', ['product_id' => $productId]);
        foreach ($ids as $categoryId) {
            $this->db()->insert('ec_product_category_product', [
                'product_id' => $productId,
                'category_id' => $categoryId,
            ]);
        }
    }
}
