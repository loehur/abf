<?php

namespace App\Controllers\Store;

use App\Core\Controller;
use App\Helpers\Media;
use App\Services\Orins;

/**
 * Katalog produk dari schema Botble Ecommerce (ec_products*).
 * URL: /Store/Products  |  /Store/Products/show/{id}
 */
class Products extends Controller
{
    private const PRODUCT_REF = 'Botble\\Ecommerce\\Models\\Product';

    /** @var array<string, true>|null */
    private ?array $productColumns = null;

    /** @var array<int, array{price:float|null, stock:int}>|null */
    private $orinsMap = null;

    public function index()
    {
        $this->handleCors();

        if (!$this->isGet()) {
            $this->error('Method not allowed', 405);
        }

        $limit = max(1, min((int) $this->query('limit', 48), 200));
        $offset = max(0, (int) $this->query('offset', 0));
        $categoryId = (int) $this->query('category_id', 0);
        $sort = (string) $this->query('sort', 'newest');
        $search = trim((string) $this->query('q', ''));
        $featured = $this->query('featured');
        $popularQuery = $this->query('popular');

        try {
            $columns = $this->productColumns();
            $hasPopular = isset($columns['abf_is_popular']);
            $categoryIds = $categoryId > 0 ? $this->expandCategoryIds($categoryId) : [];

            $where = [
                "p.status = 'published'",
                '(p.is_variation = 0 OR p.is_variation IS NULL)',
            ];
            $params = [];

            if ($categoryIds) {
                $placeholders = implode(',', array_fill(0, count($categoryIds), '?'));
                $where[] = "p.id IN (
                    SELECT product_id FROM ec_product_category_product
                    WHERE category_id IN ({$placeholders})
                )";
                foreach ($categoryIds as $id) {
                    $params[] = $id;
                }
            }

            if ($search !== '') {
                $where[] = '(
                    p.name LIKE ?
                    OR p.sku LIKE ?
                    OR p.description LIKE ?
                    OR EXISTS (
                        SELECT 1 FROM ec_brands bx
                        WHERE bx.id = p.brand_id AND bx.name LIKE ?
                    )
                    OR EXISTS (
                        SELECT 1
                        FROM ec_product_category_product pcx
                        INNER JOIN ec_product_categories cx ON cx.id = pcx.category_id
                        WHERE pcx.product_id = p.id AND cx.name LIKE ?
                    )
                )';
                $like = '%' . $search . '%';
                $params[] = $like;
                $params[] = $like;
                $params[] = $like;
                $params[] = $like;
                $params[] = $like;
            }

            if ($featured !== null && $featured !== '') {
                $where[] = 'p.is_featured = ?';
                $params[] = (int) ((string) $featured === '1' || $featured === 'true');
            }

            if ($hasPopular && $popularQuery !== null && $popularQuery !== '' && $popularQuery !== '0') {
                $where[] = 'p.abf_is_popular = 1';
            }

            $orderBy = match ($sort) {
                'price-low' => 'COALESCE(NULLIF(p.sale_price, 0), p.price) ASC',
                'price-high' => 'COALESCE(NULLIF(p.sale_price, 0), p.price) DESC',
                'name' => 'p.name ASC',
                'popular' => $hasPopular
                    ? 'COALESCE(p.abf_is_popular, 0) DESC, p.is_featured DESC, p.created_at DESC'
                    : 'p.is_featured DESC, p.created_at DESC',
                'recommended' => $hasPopular
                    ? 'COALESCE(p.abf_is_popular, 0) DESC, COALESCE(p.is_featured, 0) DESC, p.created_at DESC'
                    : 'p.is_featured DESC, p.created_at DESC',
                default => 'p.created_at DESC',
            };

            $whereSql = implode(' AND ', $where);

            $countRow = $this->db()->query(
                "SELECT COUNT(*) AS total FROM ec_products p WHERE {$whereSql}",
                $params
            )->row_array();
            $total = (int) ($countRow['total'] ?? 0);

            // p.* agar tahan beda versi kolom Botble; hindari kolom `order` tanpa backtick
            $rows = $this->db()->query(
                "SELECT
                    p.*,
                    b.name AS brand_name,
                    (
                        SELECT s2.`key` FROM slugs s2
                        WHERE s2.reference_id = p.id
                          AND s2.reference_type = ?
                        LIMIT 1
                    ) AS slug
                FROM ec_products p
                LEFT JOIN ec_brands b ON b.id = p.brand_id
                WHERE {$whereSql}
                ORDER BY {$orderBy}
                LIMIT {$limit} OFFSET {$offset}",
                array_merge([self::PRODUCT_REF], $params)
            )->result_array();

            $productIds = array_map(fn ($r) => (int) $r['id'], $rows ?: []);
            $categoriesMap = $this->safeLoad(fn () => $this->loadProductCategories($productIds), []);
            $labelsMap = $this->safeLoad(fn () => $this->loadProductLabels($productIds), []);
            $ratingsMap = $this->safeLoad(fn () => $this->loadProductRatings($productIds), []);
            $flashMap = $this->safeLoad(fn () => $this->loadFlashSales($productIds), []);

            $items = [];
            foreach ($rows ?: [] as $row) {
                $pid = (int) $row['id'];
                $items[] = $this->transformProduct(
                    $row,
                    $categoriesMap[$pid] ?? [],
                    $labelsMap[$pid] ?? null,
                    $ratingsMap[$pid] ?? ['rating' => 0, 'reviewCount' => 0],
                    false,
                    $flashMap[$pid] ?? null
                );
            }

            $this->success([
                'items' => $items,
                'total' => $total,
                'limit' => $limit,
                'offset' => $offset,
            ], 'Products loaded');
        } catch (\Throwable $e) {
            $this->error('Failed to load products', 500, [
                'detail' => $e->getMessage(),
            ]);
        }
    }

    public function show($id = null)
    {
        $this->handleCors();

        if (!$this->isGet()) {
            $this->error('Method not allowed', 405);
        }

        $id = (int) ($id ?? $this->query('id', 0));
        $slug = trim((string) $this->query('slug', ''));

        if ($id <= 0 && $slug === '') {
            $this->error('Product id or slug is required', 400);
        }

        try {
            if ($id > 0) {
                $row = $this->db()->query(
                    "SELECT
                        p.*,
                        b.name AS brand_name,
                        s.`key` AS slug
                    FROM ec_products p
                    LEFT JOIN ec_brands b ON b.id = p.brand_id
                    LEFT JOIN slugs s
                        ON s.reference_id = p.id
                       AND s.reference_type = ?
                    WHERE p.id = ?
                      AND p.status = 'published'
                      AND (p.is_variation = 0 OR p.is_variation IS NULL)
                    LIMIT 1",
                    [self::PRODUCT_REF, $id]
                )->row_array();
            } else {
                $row = $this->db()->query(
                    "SELECT
                        p.*,
                        b.name AS brand_name,
                        s.`key` AS slug
                    FROM ec_products p
                    LEFT JOIN ec_brands b ON b.id = p.brand_id
                    INNER JOIN slugs s
                        ON s.reference_id = p.id
                       AND s.reference_type = ?
                       AND s.`key` = ?
                    WHERE p.status = 'published'
                      AND (p.is_variation = 0 OR p.is_variation IS NULL)
                    LIMIT 1",
                    [self::PRODUCT_REF, $slug]
                )->row_array();
            }

            if (!$row) {
                $this->error('Product not found', 404);
            }

            $pid = (int) $row['id'];
            $categoriesMap = $this->loadProductCategories([$pid]);
            $labelsMap = $this->loadProductLabels([$pid]);
            $ratingsMap = $this->loadProductRatings([$pid]);

            $detail = $this->transformProduct(
                $row,
                $categoriesMap[$pid] ?? [],
                $labelsMap[$pid] ?? null,
                $ratingsMap[$pid] ?? ['rating' => 0, 'reviewCount' => 0],
                true,
                $this->safeLoad(fn () => $this->loadFlashSales([$pid])[$pid] ?? null, null)
            );

            $detail['tags'] = $this->safeLoad(fn () => $this->loadProductTags($pid), []);
            $detail['attributes'] = $this->safeLoad(fn () => $this->loadProductAttributes($pid), []);
            $detail['related'] = $this->safeLoad(fn () => $this->loadRelatedProducts($pid), []);
            $detail['specs'] = [
                'weight' => $row['weight'] ?? null,
                'length' => $row['length'] ?? null,
                'width' => $row['wide'] ?? ($row['width'] ?? null),
                'height' => $row['height'] ?? null,
            ];

            $this->success($detail, 'Product loaded');
        } catch (\Throwable $e) {
            $this->error('Failed to load product', 500, [
                'detail' => $e->getMessage(),
            ]);
        }
    }

    private function loadProductTags(int $productId): array
    {
        $rows = $this->db()->query(
            "SELECT t.id, t.name
             FROM ec_product_tag_product ptp
             INNER JOIN ec_product_tags t ON t.id = ptp.tag_id
             WHERE ptp.product_id = ?
             ORDER BY t.name ASC",
            [$productId]
        )->result_array();

        return array_map(static fn ($r) => [
            'id' => (int) $r['id'],
            'name' => $r['name'] ?? '',
        ], $rows ?: []);
    }

    private function loadProductAttributes(int $productId): array
    {
        $rows = $this->db()->query(
            "SELECT
                a.id,
                a.title AS name,
                a.slug,
                s.title AS set_name
             FROM ec_product_with_attribute wa
             INNER JOIN ec_product_attributes a ON a.id = wa.attribute_id
             LEFT JOIN ec_product_attribute_sets s ON s.id = a.attribute_set_id
             WHERE wa.product_id = ?
             ORDER BY s.`order` ASC, a.`order` ASC, a.title ASC",
            [$productId]
        )->result_array();

        if (!$rows) {
            $rows = $this->db()->query(
                "SELECT DISTINCT
                    a.id,
                    a.title AS name,
                    a.slug,
                    s.title AS set_name
                 FROM ec_product_variations pv
                 INNER JOIN ec_product_variation_items pvi ON pvi.variation_id = pv.id
                 INNER JOIN ec_product_attributes a ON a.id = pvi.attribute_id
                 LEFT JOIN ec_product_attribute_sets s ON s.id = a.attribute_set_id
                 WHERE pv.configurable_product_id = ?
                 ORDER BY s.`order` ASC, a.title ASC",
                [$productId]
            )->result_array();
        }

        $grouped = [];
        foreach ($rows ?: [] as $row) {
            $set = $row['set_name'] ?: 'Atribut';
            if (!isset($grouped[$set])) {
                $grouped[$set] = [
                    'name' => $set,
                    'values' => [],
                ];
            }
            $grouped[$set]['values'][] = [
                'id' => (int) $row['id'],
                'name' => $row['name'] ?? '',
                'slug' => $row['slug'] ?? '',
            ];
        }

        return array_values($grouped);
    }

    private function loadRelatedProducts(int $productId): array
    {
        $rows = $this->db()->query(
            "SELECT
                p.id, p.name, p.image, p.images, p.price, p.sale_price,
                p.start_date, p.end_date, p.sku
             FROM ec_product_related_relations rr
             INNER JOIN ec_products p ON p.id = rr.to_product_id
             WHERE rr.from_product_id = ?
               AND p.status = 'published'
               AND (p.is_variation = 0 OR p.is_variation IS NULL)
             ORDER BY rr.id ASC
             LIMIT 8",
            [$productId]
        )->result_array();

        if (!$rows) {
            $rows = $this->db()->query(
                "SELECT
                    p.id, p.name, p.image, p.images, p.price, p.sale_price,
                    p.start_date, p.end_date, p.sku
                 FROM ec_product_category_product pcp
                 INNER JOIN ec_products p ON p.id = pcp.product_id
                 WHERE pcp.category_id IN (
                    SELECT category_id FROM ec_product_category_product WHERE product_id = ?
                 )
                   AND p.id != ?
                   AND p.status = 'published'
                   AND (p.is_variation = 0 OR p.is_variation IS NULL)
                 GROUP BY p.id
                 ORDER BY p.created_at DESC
                 LIMIT 8",
                [$productId, $productId]
            )->result_array();
        }

        $items = [];
        foreach ($rows ?: [] as $row) {
            $regular = (float) ($row['price'] ?? 0);
            $sale = $this->effectiveSalePrice($row);
            $image = Media::url($row['image'] ?? '');
            if ($image === '') {
                $gallery = Media::urlsFromJson($row['images'] ?? []);
                $image = $gallery[0] ?? '';
            }

            $items[] = [
                'id' => (int) $row['id'],
                'name' => $row['name'] ?? '',
                'sku' => $row['sku'] ?? '',
                'image' => $image,
                'price' => ($sale !== null && $sale < $regular) ? $sale : $regular,
                'originalPrice' => ($sale !== null && $sale < $regular) ? $regular : null,
                'isOnSale' => ($sale !== null && $sale < $regular),
                'saleStart' => !empty($row['start_date']) ? $row['start_date'] : null,
                'saleEnd' => !empty($row['end_date']) ? $row['end_date'] : null,
            ];
        }

        return $items;
    }

    /**
     * @param int[] $productIds
     * @return array<int, array<int, array{id:int,name:string}>>
     */
    private function loadProductCategories(array $productIds): array
    {
        if (!$productIds) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($productIds), '?'));
        $rows = $this->db()->query(
            "SELECT pcp.product_id, c.id, c.name
             FROM ec_product_category_product pcp
             INNER JOIN ec_product_categories c ON c.id = pcp.category_id
             WHERE pcp.product_id IN ({$placeholders})
               AND c.status = 'published'
             ORDER BY c.`order` ASC, c.name ASC",
            $productIds
        )->result_array();

        $map = [];
        foreach ($rows as $row) {
            $pid = (int) $row['product_id'];
            $map[$pid][] = [
                'id' => (int) $row['id'],
                'name' => $row['name'] ?? '',
            ];
        }

        return $map;
    }

    /**
     * @param int[] $productIds
     * @return array<int, string>
     */
    private function loadProductLabels(array $productIds): array
    {
        if (!$productIds) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($productIds), '?'));
        $rows = $this->db()->query(
            "SELECT plp.product_id, pl.name
             FROM ec_product_label_products plp
             INNER JOIN ec_product_labels pl ON pl.id = plp.product_label_id
             WHERE plp.product_id IN ({$placeholders})
             ORDER BY pl.id ASC",
            $productIds
        )->result_array();

        $map = [];
        foreach ($rows as $row) {
            $pid = (int) $row['product_id'];
            if (!isset($map[$pid])) {
                $map[$pid] = $row['name'] ?? '';
            }
        }

        return $map;
    }

    /**
     * @param int[] $productIds
     * @return array<int, array{rating:float,reviewCount:int}>
     */
    private function loadProductRatings(array $productIds): array
    {
        if (!$productIds) {
            return [];
        }

        try {
            $placeholders = implode(',', array_fill(0, count($productIds), '?'));
            $rows = $this->db()->query(
                "SELECT product_id,
                        ROUND(AVG(star), 1) AS rating,
                        COUNT(*) AS review_count
                 FROM ec_reviews
                 WHERE product_id IN ({$placeholders})
                   AND status = 'published'
                 GROUP BY product_id",
                $productIds
            )->result_array();
        } catch (\Throwable $e) {
            return [];
        }

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['product_id']] = [
                'rating' => (float) ($row['rating'] ?? 0),
                'reviewCount' => (int) ($row['review_count'] ?? 0),
            ];
        }

        return $map;
    }

    /**
     * Parent category → include all descendant ids (1 level deep + self).
     *
     * @return int[]
     */
    private function expandCategoryIds(int $categoryId): array
    {
        $ids = [$categoryId];

        $children = $this->db()->query(
            "SELECT id FROM ec_product_categories
             WHERE parent_id = ? AND status = 'published'",
            [$categoryId]
        )->result_array();

        foreach ($children as $child) {
            $cid = (int) $child['id'];
            $ids[] = $cid;

            $grand = $this->db()->query(
                "SELECT id FROM ec_product_categories
                 WHERE parent_id = ? AND status = 'published'",
                [$cid]
            )->result_array();

            foreach ($grand as $g) {
                $ids[] = (int) $g['id'];
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * Build the ORINS price/stock map once per request (avoid re-fetching/re-parsing
     * the full ORINS catalogue for every product row).
     *
     * @return array{price:float|null, stock:int}|null
     */
    private function orinsPriceStock(int $orinsId): ?array
    {
        if ($orinsId <= 0) {
            return null;
        }

        if ($this->orinsMap === null) {
            $this->orinsMap = [];
            foreach ((new Orins())->products() as $product) {
                $pid = (int) ($product['id'] ?? 0);
                if ($pid <= 0) {
                    continue;
                }
                $this->orinsMap[$pid] = [
                    'price' => isset($product['price']) && $product['price'] !== '' ? (float) $product['price'] : null,
                    'stock' => max(0, (int) ($product['stock'] ?? 0)),
                ];
            }
        }

        return $this->orinsMap[$orinsId] ?? null;
    }

    private function transformProduct(
        array $row,
        array $categories,
        ?string $badge,
        array $rating,
        bool $detail = false,
        ?array $flashSale = null
    ): array {
        // Harga normal (Botble) = harga yang dicoret saat promo.
        $regular = (float) ($row['price'] ?? 0);

        $orins = !empty($row['orins_id']) ? $this->orinsPriceStock((int) $row['orins_id']) : null;
        $orinsPrice = ($orins && $orins['price'] !== null && $orins['price'] > 0) ? (float) $orins['price'] : null;
        if ($orins) {
            $row['quantity'] = $orins['stock'];
        }

        $sale = $this->effectiveSalePrice($row);
        $flashPrice = null;

        if ($flashSale && isset($flashSale['price'])) {
            $fp = (float) $flashSale['price'];
            if ($fp > 0 && ($sale === null || $fp < $sale) && $fp < $regular) {
                $flashPrice = $fp;
            }
        }

        // Promo bersifat mutlak: bila ada promo (sale/flash), pakai harga promo dan
        // coret harga normal (Botble). Harga ORINS hanya dipakai bila TIDAK promo.
        if ($flashPrice !== null) {
            $price = $flashPrice;
            $originalPrice = $regular;
            $isOnSale = true;
        } elseif ($sale !== null && $sale < $regular) {
            $price = $sale;
            $originalPrice = $regular;
            $isOnSale = true;
        } else {
            $price = $orinsPrice ?? $regular;
            $originalPrice = null;
            $isOnSale = false;
        }

        $primaryCategory = $categories[0] ?? null;
        $image = Media::url($row['image'] ?? '');
        $gallery = Media::urlsFromJson($row['images'] ?? []);
        if ($image === '' && $gallery) {
            $image = $gallery[0];
        }

        $inStock = true;
        if (!empty($row['with_storehouse_management'])) {
            $inStock = (int) ($row['quantity'] ?? 0) > 0
                || !empty($row['allow_checkout_when_out_of_stock']);
        }

        $saleStart = !empty($row['start_date']) ? $row['start_date'] : null;
        $saleEnd = !empty($row['end_date']) ? $row['end_date'] : null;
        if ($flashSale) {
            // Flash sale period overrides display window when active
            if (!empty($flashSale['endDate'])) {
                $saleEnd = $flashSale['endDate'];
            }
        }

        $promoBadge = !empty($row['abf_is_preorder']) ? 'Pre Order' : $badge;
        if (!$promoBadge && $flashSale) {
            $promoBadge = $flashSale['name'] ?: 'Flash Sale';
        }
        if (!$promoBadge && $isOnSale) {
            $promoBadge = 'Promo';
        }
        if (!$promoBadge && !empty($row['is_featured'])) {
            $promoBadge = 'Unggulan';
        }

        $data = [
            'id' => (int) $row['id'],
            'name' => $row['name'] ?? '',
            'slug' => $row['slug'] ?? '',
            'sku' => $row['sku'] ?? '',
            'price' => $price,
            'originalPrice' => $originalPrice,
            'isOnSale' => $isOnSale,
            'salePrice' => $sale,
            'saleStart' => $saleStart,
            'saleEnd' => $saleEnd,
            'flashSale' => $flashSale,
            'image' => $image,
            'images' => $gallery ?: ($image ? [$image] : []),
            'category' => $primaryCategory ? (string) $primaryCategory['id'] : '',
            'categoryId' => $primaryCategory['id'] ?? null,
            'categoryLabel' => $primaryCategory['name'] ?? '',
            'categoryIds' => array_map(fn ($c) => $c['id'], $categories),
            'categories' => $categories,
            'brand' => $row['brand_name'] ?? '',
            'badge' => $promoBadge,
            'rating' => $rating['rating'] ?: 0,
            'reviewCount' => $rating['reviewCount'] ?? 0,
            'sold' => 0,
            'stock' => $inStock,
            'quantity' => (int) ($row['quantity'] ?? 0),
            'location' => '',
            'isFeatured' => (bool) ($row['is_featured'] ?? false),
            'isPopular' => (bool) ($row['abf_is_popular'] ?? false),
            'isPreorder' => (bool) ($row['abf_is_preorder'] ?? false),
            'orinsId' => array_key_exists('orins_id', $row) && $row['orins_id'] !== null && $row['orins_id'] !== ''
                ? (int) $row['orins_id']
                : null,
        ];

        if ($detail) {
            $data['description'] = $row['description'] ?? '';
            $data['content'] = $row['content'] ?? '';
            $data['createdAt'] = $row['created_at'] ?? null;
            $data['updatedAt'] = $row['updated_at'] ?? null;
        }

        return $data;
    }

    /**
     * @param int[] $productIds
     * @return array<int, array{id:int,name:string,price:float|null,endDate:?string,quantity:?int,sold:?int}>
     */
    private function loadFlashSales(array $productIds): array
    {
        if (!$productIds) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($productIds), '?'));
        $now = date('Y-m-d H:i:s');

        // Botble: status biasanya published; end_date aktif jika >= sekarang
        $rows = $this->db()->query(
            "SELECT
                fsp.product_id,
                fsp.price AS flash_price,
                fsp.quantity,
                fsp.sold,
                fs.id AS flash_id,
                fs.name AS flash_name,
                fs.end_date
             FROM ec_flash_sale_products fsp
             INNER JOIN ec_flash_sales fs ON fs.id = fsp.flash_sale_id
             WHERE fsp.product_id IN ({$placeholders})
               AND (fs.status = 'published' OR fs.status = 1 OR fs.status = '1')
               AND (fs.end_date IS NULL OR fs.end_date >= ?)
             ORDER BY fs.end_date ASC",
            array_merge($productIds, [$now])
        )->result_array();

        $map = [];
        foreach ($rows ?: [] as $row) {
            $pid = (int) $row['product_id'];
            if (isset($map[$pid])) {
                continue;
            }
            $map[$pid] = [
                'id' => (int) ($row['flash_id'] ?? 0),
                'name' => $row['flash_name'] ?? 'Flash Sale',
                'price' => isset($row['flash_price']) ? (float) $row['flash_price'] : null,
                'endDate' => $row['end_date'] ?? null,
                'quantity' => isset($row['quantity']) ? (int) $row['quantity'] : null,
                'sold' => isset($row['sold']) ? (int) $row['sold'] : null,
            ];
        }

        return $map;
    }

    private function effectiveSalePrice(array $row): ?float
    {
        if (!isset($row['sale_price']) || $row['sale_price'] === null || $row['sale_price'] === '') {
            return null;
        }

        $sale = (float) $row['sale_price'];
        if ($sale <= 0) {
            return null;
        }

        // Hormati periode promo: aktif hanya bila dalam rentang tanggal.
        // Tanggal kosong = tanpa batas (selalu aktif).
        $now = time();
        if (!empty($row['start_date'])) {
            $start = strtotime($row['start_date']);
            if ($start && $start > $now) {
                return null;
            }
        }
        if (!empty($row['end_date'])) {
            $end = strtotime($row['end_date']);
            if ($end && $end < $now) {
                return null;
            }
        }

        return $sale;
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

    /**
     * @template T
     * @param callable():T $fn
     * @param T $fallback
     * @return T
     */
    private function safeLoad(callable $fn, $fallback)
    {
        try {
            return $fn();
        } catch (\Throwable $e) {
            return $fallback;
        }
    }
}
