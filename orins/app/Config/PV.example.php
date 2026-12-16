<?php

/**
 * CONTOH konfigurasi. Salin file ini menjadi app/Config/PV.php lalu sesuaikan nilainya.
 *
 * Catatan:
 *  - app/Config/* di-ignore oleh git, KECUALI file contoh ini (lihat .gitignore).
 *  - DB_PASS & LOGIN_KEY disimpan terenkripsi; dibaca dengan Enc::dec_2(...).
 *  - BASE_URL & ASSETS_URL WAJIB diakhiri tanda "/".
 */
class PV
{
    /** Mode produksi. 1 = aktif (kirim WA & fitur produksi lain), 0 = non-produksi. */
    const PRO = 0;

    /** Domain publik tanpa skema. Dipakai oleh publicUrl(). */
    const DOMAIN = 'orins.example.com';

    /** Base URL aplikasi (akhiri dengan "/"). */
    const BASE_URL = 'https://orins.example.com/';

    /** Base URL aset statis (akhiri dengan "/"). */
    const ASSETS_URL = 'https://orins.example.com/assets_main/';

    /** Password database (terenkripsi). */
    const DB_PASS = '';

    /** Kunci login (terenkripsi). */
    const LOGIN_KEY = '';

    /**
     * Kunci API pihak ketiga.
     *  - fonnte : legacy, sudah tidak dipakai (pengiriman WA beralih ke waserv).
     *  - waserv: token service md_waserver (alternatif dari WASERV_TOKEN).
     */
    const API_KEY = [
        'fonnte' => '',
        'waserv' => '',
        'invoice' => '',
    ];

    /**
     * Grup hak akses menu => daftar user_tipe yang diizinkan.
     * Kunci (0,1,2,...,100,106,107,108) dipakai oleh Menu items & pengecekan
     * akses controller (PV::PRIV[n]). Nilai HARUS sesuai dengan kolom
     * `user.user_tipe` di database Anda.
     *
     * Contoh pemetaan (sesuaikan!):
     *  0   Master admin (Managment, Developer, Orins User)
     *  1   Manajemen produk / Divisi / Laporan
     *  2   Kasir (Deposit, Kasir, Whatsapp toko)
     *  3   CS / Buka Order / Data Proses
     *  4   Produksi
     *  5   Finance
     *  6   Audit
     *  7   Gudang
     *  8   Tax / Gudang
     *  9   Driver
     */
    const PRIV = [
        0   => [0],
        1   => [1],
        2   => [2],
        3   => [3],
        4   => [4],
        5   => [5],
        6   => [6],
        7   => [7],
        8   => [8],
        9   => [9],
        100 => [100],
        106 => [106],
        107 => [107],
        108 => [108],
    ];

    // ------------------------------------------------------------------ Whatsapp
    // Service WhatsApp multi-device "md_waserver".
    // Repo/endpoint produksi: https://waserv.asiabarufoto.com

    /** URL endpoint service md_waserver (tanpa trailing slash). */
    const WASERV_URL = 'https://waserv.asiabarufoto.com';

    /** Token service — samakan dengan WASERV_TOKEN di .env server md_waserver. */
    const WASERV_TOKEN = '';

    /** Sesi pengirim default bila toko belum dikaitkan nomor (opsional). */
    const WASERV_SESSION = '';

    /** Nomor tujuan tombol "Test WA" di Managment - Orins Whatsapp (opsional). */
    const WASERV_TEST_NUMBER = '081268098300';

    // -------------------------------------------------------------- Cloud Hosting
    // Integrasi status langganan dengan aplikasi invoice (mdl/invoice).
    // Endpoint: GET {INVOICE_API_BASE}/Invoice/Subscriptions/status?subscription_id=...
    // INVOICE_API_KEY harus sama dengan Env::INVOICE_API_KEY di mdl/api.
    // Boleh juga diisi lewat PV::API_KEY['invoice'].

    /** Base URL API invoice (tanpa trailing slash). */
    const INVOICE_API_BASE = 'https://api.nalju.com';

    /** API key untuk endpoint subscription invoice. */
    const INVOICE_API_KEY = '';

    /** subscription_id recurring bill Cloud Hosting di aplikasi invoice. */
    const INVOICE_SUBSCRIPTION_ID = '';

    /** URL publik untuk sebuah path (mis. 'I/i/123'). */
    public static function publicUrl($path = '')
    {
        return 'https://' . self::DOMAIN . '/' . ltrim((string) $path, '/');
    }
}
