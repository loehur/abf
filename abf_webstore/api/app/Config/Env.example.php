<?php

/**
 * Salin file ini ke Env.php dan sesuaikan credential.
 * Env.php tidak di-commit ke git (lihat api/.gitignore).
 */
class Env
{
    const MODE = 'dev'; // 'dev' | 'pro'
    const DB_HOST = 'localhost';
    const APP_NAME = 'My App API';

    /**
     * Umur sesi admin dalam detik (default 604800 = 7 hari).
     * Ubah bila ingin sesi lebih pendek/panjang.
     */
    const ADMIN_SESSION_LIFETIME = 604800;

    /**
     * Base URL API ORINS. Ganti satu nilai ini bila domain ORINS berpindah.
     * Endpoint yang dipakai: /Product/get dan /Product/getStock.
     */
    const ORINS_BASE_URL = 'https://orins.dvc-studio.com';

    /**
     * Base URL publik untuk file media Botble (folder storage/).
     * Contoh: https://asiabarufoto.com  →  {base}/storage/products/xxx.jpg
     */
    const MEDIA_BASE_URL = 'https://asiabarufoto.com';

    /**
     * Path absolut folder storage di server (tempat upload ditulis).
     * Harus sama dengan folder yang dilayani sebagai /storage/.
     * Kosongkan = {project_root}/storage
     */
    const MEDIA_STORAGE_PATH = '';

    /**
     * Database credentials per environment.
     * Index 0 = database utama.
     */
    const DB_CREDENTIALS = [
        'dev' => [
            0 => ['db' => 'ecom', 'user' => 'root', 'pass' => ''],
        ],
        'pro' => [
            0 => ['db' => 'myapp', 'user' => 'myapp', 'pass' => 'ISI_PASSWORD'],
        ],
    ];

    /**
     * Origin yang diizinkan untuk CORS.
     * Tambahkan domain production Anda di sini.
     */
    const ALLOWED_ORIGINS = [
        'http://localhost',
        'http://127.0.0.1',
        'https://asiabarufoto.com',
        'https://www.asiabarufoto.com',
    ];

    public static function isDev(): bool
    {
        return self::MODE === 'dev';
    }
}
