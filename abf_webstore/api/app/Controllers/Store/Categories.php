<?php

namespace App\Controllers\Store;

use App\Core\Controller;
use App\Helpers\Media;

/**
 * Kategori produk Botble (ec_product_categories).
 * URL: /Store/Categories  |  /Store/Categories/show/{id}
 */
class Categories extends Controller
{
    private const CATEGORY_REF = 'Botble\\Ecommerce\\Models\\ProductCategory';

    public function index()
    {
        $this->handleCors();

        if (!$this->isGet()) {
            $this->error('Method not allowed', 405);
        }

        try {
            $rows = $this->db()->query(
                "SELECT
                    c.id, c.name, c.parent_id, c.description, c.status,
                    c.`order`, c.image, c.is_featured,
                    s.`key` AS slug
                 FROM ec_product_categories c
                 LEFT JOIN slugs s
                    ON s.reference_id = c.id
                   AND s.reference_type = ?
                 WHERE c.status = 'published'
                 ORDER BY c.`order` ASC, c.name ASC",
                [self::CATEGORY_REF]
            )->result_array();

            if (!$rows) {
                // Fallback jika reference_type berbeda
                $rows = $this->db()->query(
                    "SELECT
                        c.id, c.name, c.parent_id, c.description, c.status,
                        c.`order`, c.image, c.is_featured,
                        (
                            SELECT s2.`key` FROM slugs s2
                            WHERE s2.reference_id = c.id
                              AND s2.reference_type LIKE '%ProductCategory%'
                            LIMIT 1
                        ) AS slug
                     FROM ec_product_categories c
                     WHERE c.status = 'published'
                     ORDER BY c.`order` ASC, c.name ASC"
                )->result_array();
            }

            $counts = $this->loadProductCounts();
            $flat = [];
            foreach ($rows as $row) {
                $id = (int) $row['id'];
                $name = trim((string) ($row['name'] ?? ''));

                // Skip kategori demo Botble (faker Lorem Ipsum)
                if ($this->isDemoCategoryName($name)) {
                    continue;
                }

                $flat[] = [
                    'id' => $id,
                    'name' => $name,
                    'slug' => $row['slug'] ?? '',
                    'parentId' => (int) ($row['parent_id'] ?? 0),
                    'description' => $row['description'] ?? '',
                    'image' => Media::url($row['image'] ?? ''),
                    'isFeatured' => (bool) ($row['is_featured'] ?? false),
                    'order' => (int) ($row['order'] ?? 0),
                    'productCount' => $counts[$id] ?? 0,
                ];
            }

            $tree = $this->pruneEmptyCategories($this->buildTree($flat));

            $this->success([
                'items' => $tree,
                'flat' => $flat,
                'total' => count($flat),
            ], 'Categories loaded');
        } catch (\Throwable $e) {
            $this->error('Failed to load categories', 500, [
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
        if ($id <= 0) {
            $this->error('Category id is required', 400);
        }

        try {
            $row = $this->db()->query(
                "SELECT
                    c.id, c.name, c.parent_id, c.description, c.status,
                    c.`order`, c.image, c.is_featured,
                    s.`key` AS slug
                 FROM ec_product_categories c
                 LEFT JOIN slugs s
                    ON s.reference_id = c.id
                   AND s.reference_type = ?
                 WHERE c.id = ?
                   AND c.status = 'published'
                 LIMIT 1",
                [self::CATEGORY_REF, $id]
            )->row_array();

            if (!$row) {
                $this->error('Category not found', 404);
            }

            $counts = $this->loadProductCounts([$id]);

            $this->success([
                'id' => (int) $row['id'],
                'name' => $row['name'] ?? '',
                'slug' => $row['slug'] ?? '',
                'parentId' => (int) ($row['parent_id'] ?? 0),
                'description' => $row['description'] ?? '',
                'image' => Media::url($row['image'] ?? ''),
                'isFeatured' => (bool) ($row['is_featured'] ?? false),
                'order' => (int) ($row['order'] ?? 0),
                'productCount' => $counts[$id] ?? 0,
            ], 'Category loaded');
        } catch (\Throwable $e) {
            $this->error('Failed to load category', 500, [
                'detail' => $e->getMessage(),
            ]);
        }
    }

    /**
     * @param int[]|null $onlyIds
     * @return array<int,int>
     */
    private function loadProductCounts(?array $onlyIds = null): array
    {
        $sql = "SELECT pcp.category_id, COUNT(DISTINCT pcp.product_id) AS total
                FROM ec_product_category_product pcp
                INNER JOIN ec_products p ON p.id = pcp.product_id
                WHERE p.status = 'published'
                  AND p.is_variation = 0";
        $params = [];

        if ($onlyIds) {
            $placeholders = implode(',', array_fill(0, count($onlyIds), '?'));
            $sql .= " AND pcp.category_id IN ({$placeholders})";
            $params = $onlyIds;
        }

        $sql .= ' GROUP BY pcp.category_id';

        $rows = $this->db()->query($sql, $params)->result_array();
        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['category_id']] = (int) $row['total'];
        }

        return $map;
    }

    /**
     * @param array<int, array<string, mixed>> $flat
     * @return array<int, array<string, mixed>>
     */
    private function buildTree(array $flat): array
    {
        $childrenMap = [];
        foreach ($flat as $item) {
            $parentId = (int) ($item['parentId'] ?? 0);
            $childrenMap[$parentId][] = $item;
        }

        $build = function (int $parentId) use (&$build, $childrenMap): array {
            $result = [];
            foreach ($childrenMap[$parentId] ?? [] as $item) {
                $item['children'] = $build((int) $item['id']);
                $result[] = $item;
            }
            return $result;
        };

        $tree = $build(0);

        // Orphan (parent tidak published / tidak ada) jadikan root
        $knownIds = array_column($flat, 'id');
        foreach ($flat as $item) {
            $parentId = (int) ($item['parentId'] ?? 0);
            if ($parentId > 0 && !in_array($parentId, $knownIds, true)) {
                $item['children'] = $build((int) $item['id']);
                $tree[] = $item;
            }
        }

        return $tree;
    }

    /**
     * Nama kategori demo Botble (Faker) biasanya kalimat Latin diakhiri titik.
     */
    private function isDemoCategoryName(string $name): bool
    {
        if ($name === '') {
            return true;
        }

        // "Amet eos ut sunt ea." dll
        if (str_ends_with($name, '.')) {
            return true;
        }

        $lower = strtolower($name);
        $markers = [
            'amet ', 'dicta ', 'dolores ', 'libero ', 'magnam ', 'quas ',
            'quia ', 'quo ', 'rerum ', 'suscipit ', 'sint aut', 'eos est',
            'et alias', 'rem vel', 'sed sit',
        ];
        foreach ($markers as $marker) {
            if (str_starts_with($lower, $marker)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Sembunyikan kategori tanpa produk (dan tanpa anak yang punya produk).
     *
     * @param array<int, array<string, mixed>> $tree
     * @return array<int, array<string, mixed>>
     */
    private function pruneEmptyCategories(array $tree): array
    {
        $result = [];
        foreach ($tree as $node) {
            $children = $this->pruneEmptyCategories($node['children'] ?? []);
            $node['children'] = $children;
            $hasProducts = ((int) ($node['productCount'] ?? 0)) > 0;
            if ($hasProducts || $children) {
                $result[] = $node;
            }
        }
        return $result;
    }
}
