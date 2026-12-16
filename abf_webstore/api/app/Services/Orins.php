<?php

namespace App\Services;

/**
 * Read-only bridge to the legacy ORINS catalogue.
 * Failures intentionally return empty data so the storefront can use its
 * local catalogue values without becoming unavailable.
 */
class Orins
{
    private const FALLBACK_BASE_URL = 'https://orins.dvc-studio.com';
    private const ITEMS_TTL = 600;
    private const STOCK_TTL = 600;

    /** @return array<int, array{id:int,nama_barang:string}> */
    public function items(): array
    {
        return $this->remember('items', self::ITEMS_TTL, function (): array {
            return $this->normalise($this->request('/Product/get'));
        });
    }

    /** @return array<int, array<string, mixed>> */
    public function products(): array
    {
        return $this->remember('stock', self::STOCK_TTL, function (): array {
            return $this->normalise($this->request('/Product/getStock'));
        });
    }

    /** @return array{price:float|null,stock:int}|null */
    public function priceAndStock($orinsId): ?array
    {
        $id = (int) $orinsId;
        if ($id <= 0) {
            return null;
        }

        foreach ($this->products() as $product) {
            if ((int) ($product['id'] ?? 0) !== $id) {
                continue;
            }

            return [
                'price' => isset($product['price']) && $product['price'] !== '' ? (float) $product['price'] : null,
                'stock' => max(0, (int) ($product['stock'] ?? 0)),
            ];
        }

        return null;
    }

    /** @return array<int, array<string, mixed>> */
    private function normalise($data): array
    {
        if (!is_array($data)) {
            return [];
        }

        return array_values(array_filter($data, static fn ($item): bool => is_array($item)));
    }

    private function request(string $path): array
    {
        if (!function_exists('curl_init')) {
            return [];
        }

        $baseUrl = defined('Env::ORINS_BASE_URL') && \Env::ORINS_BASE_URL
            ? rtrim((string) \Env::ORINS_BASE_URL, '/')
            : self::FALLBACK_BASE_URL;
        $curl = curl_init($baseUrl . $path);
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => '',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 6,
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
        ]);
        $body = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        if ($body === false || $status < 200 || $status >= 300) {
            return [];
        }

        $decoded = json_decode($body, true);
        return is_array($decoded) ? $decoded : [];
    }

    /** @return array<int, array<string, mixed>> */
    private function remember(string $key, int $ttl, callable $resolver): array
    {
        $file = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'abf_orins_' . $key . '.json';
        if (is_file($file) && (filemtime($file) + $ttl) >= time()) {
            $cached = json_decode((string) file_get_contents($file), true);
            if (is_array($cached)) {
                return $cached;
            }
        }

        $value = $resolver();
        // Cache juga respons kosong/gagal. Tanpa ini setiap produk pada request
        // pertama mencoba menghubungi ORINS kembali dan katalog dapat menunggu
        // sangat lama bila endpoint ORINS sedang tidak bisa dijangkau.
        @file_put_contents($file, json_encode($value));

        return $value;
    }
}
