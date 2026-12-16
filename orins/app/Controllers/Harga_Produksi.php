<?php

/**
 * Harga Barang Produksi — ubah harga komponen produk (Produksi & Jasa).
 *
 * Alur: pilih produk -> pilih komponen -> masuk daftar (cart) -> ubah harga -> P.
 * Satu komponen (code / c_h) sering dipakai banyak produk; perubahan bisa
 * diterapkan sekaligus ke semua produk yang memakai komponen tersebut.
 */
class Harga_Produksi extends Controller
{
    private $cartKey = 'hp_cart';
    private $maxItems = 100;
    private $perPage = 50;

    public function __construct()
    {
        $this->session_cek();
        $this->dataBootstrap();
        if (!in_array($this->userData['user_tipe'], PV::PRIV[2])) {
            $this->model('Log')->write($this->userData['user'] . " Force Logout. Hacker!");
            $this->logout();
        }

        $this->v_content = __CLASS__ . "/content";
        $this->v_viewer = "Layouts/viewer";
    }

    public function index()
    {
        $this->view("Layouts/layout_main", [
            "content" => $this->v_content,
            "title" => "Kasir - Harga Barang Produksi"
        ]);
        $this->viewer();
    }

    public function viewer($parse = "")
    {
        $this->view($this->v_viewer, ["controller" => __CLASS__, "parse" => $parse]);
    }

    public function content()
    {
        $toko = (int) $this->userData['id_toko'];
        $data = [
            'toko' => $toko,
            'produk' => $this->db(0)->get_where('produk', "pj = 0 ORDER BY freq DESC, produk ASC"),
            'produk_jasa' => $this->db(0)->get_where('produk', "pj = " . $toko . " ORDER BY freq DESC, produk ASC"),
            'jenis' => $this->db(0)->get('pelanggan_jenis', 'id_pelanggan_jenis'),
            'cart' => []
        ];

        $cart = $this->cart();
        if (count($cart) > 0) {
            $data['cart'] = $this->cartRows($cart);
        }

        $this->view($this->v_content, $data);
    }

    /** Daftar komponen satu produk untuk modal pemilih (AJAX). */
    public function components($id_produk = 0)
    {
        $id_produk = (int) $id_produk;
        $q = trim((string) ($_GET['q'] ?? ''));
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $empty = (int) ($_GET['empty'] ?? 0) === 1;

        $data = $this->componentRows($id_produk, $q, $page, $empty);
        $data['mode'] = 'pick';
        $this->view(__CLASS__ . "/components", $data);
    }

    /** Produk lain yang memakai satu komponen. */
    public function usage()
    {
        header('Content-Type: application/json; charset=utf-8');
        $code = trim((string) ($_GET['code'] ?? ''));
        if ($code === '') {
            echo json_encode(['ok' => 0, 'error' => 'Kode komponen kosong']);
            return;
        }

        $codeEsc = addslashes($code);
        $rows = $this->db(0)->get_cols_where('produk_harga', 'DISTINCT id_produk', "code = '" . $codeEsc . "' AND id_produk > 0", 1);
        $ids = [];
        foreach ($rows as $r) {
            $ids[] = (int) $r['id_produk'];
        }

        $list = [];
        if (count($ids) > 0) {
            $pr = $this->db(0)->get_where('produk', "id_produk IN (" . implode(',', $ids) . ") ORDER BY produk ASC");
            foreach ($pr as $p) {
                $list[] = ['id_produk' => (int) $p['id_produk'], 'produk' => $p['produk'], 'pj' => (int) $p['pj']];
            }
        }

        $generic = (int) $this->db(0)->count_where('produk_harga', "code = '" . $codeEsc . "' AND id_produk = 0");
        echo json_encode(['ok' => 1, 'code' => $code, 'generic' => $generic, 'count' => count($list), 'produk' => $list]);
    }

    /** Tambah satu komponen (produk + kode) ke daftar. */
    public function add()
    {
        header('Content-Type: application/json; charset=utf-8');
        $pid = (int) ($_POST['id_produk'] ?? 0);
        $code = trim((string) ($_POST['code'] ?? ''));

        $p = $this->db(0)->get_where_row('produk', "id_produk = " . $pid);
        if (!isset($p['id_produk'])) {
            echo json_encode(['ok' => 0, 'error' => 'Produk tidak ditemukan']);
            return;
        }
        $toko = (int) $this->userData['id_toko'];
        if ((int) $p['pj'] !== 0 && (int) $p['pj'] !== $toko) {
            echo json_encode(['ok' => 0, 'error' => 'Produk tidak tersedia untuk toko ini']);
            return;
        }

        $codeEsc = addslashes($code);
        $exists = (int) $this->db(0)->count_where('produk_harga', "code = '" . $codeEsc . "' AND (id_produk = " . $pid . " OR id_produk = 0)");
        if ($code === '' || $exists === 0) {
            echo json_encode(['ok' => 0, 'error' => 'Komponen tidak ditemukan untuk produk ini']);
            return;
        }

        $cart = $this->cart();
        foreach ($cart as $e) {
            if ((int) $e['p'] === $pid && $e['c'] === $code) {
                echo json_encode(['ok' => 1, 'count' => count($cart), 'dupe' => 1]);
                return;
            }
        }
        if (count($cart) >= $this->maxItems) {
            echo json_encode(['ok' => 0, 'error' => 'Maksimal ' . $this->maxItems . ' komponen per sesi']);
            return;
        }

        $cart[] = ['p' => $pid, 'c' => $code];
        $this->setCart($cart);
        echo json_encode(['ok' => 1, 'count' => count($cart)]);
    }

    public function remove()
    {
        header('Content-Type: application/json; charset=utf-8');
        $pid = (int) ($_POST['id_produk'] ?? 0);
        $code = (string) ($_POST['code'] ?? '');

        $cart = array_values(array_filter($this->cart(), function ($e) use ($pid, $code) {
            return !((int) $e['p'] === $pid && $e['c'] === $code);
        }));
        $this->setCart($cart);
        echo json_encode(['ok' => 1, 'count' => count($cart)]);
    }

    public function clear()
    {
        header('Content-Type: application/json; charset=utf-8');
        $this->setCart([]);
        echo json_encode(['ok' => 1, 'count' => 0]);
    }

    /**
     * Simpan perubahan harga.
     * Body JSON: {items:[{p: id_produk, c: code, t: jenis, h: harga, scope: one|all|gen}]}
     */
    public function save()
    {
        header('Content-Type: application/json; charset=utf-8');
        $raw = file_get_contents('php://input');
        $in = json_decode($raw, true);
        $items = is_array($in) && isset($in['items']) && is_array($in['items']) ? $in['items'] : [];

        if (count($items) === 0) {
            echo json_encode(['ok' => 0, 'error' => 'Tidak ada perubahan']);
            return;
        }
        if (count($items) > 600) {
            echo json_encode(['ok' => 0, 'error' => 'Terlalu banyak perubahan dalam satu proses']);
            return;
        }

        $toko = (int) $this->userData['id_toko'];
        $uid = (int) $this->userData['id_user'];
        $hargaModel = $this->data('Harga');
        $cart = $this->cart();

        $done = 0;
        $affected = 0;
        $errors = [];
        $logLines = [];

        foreach ($items as $it) {
            $pid = (int) ($it['p'] ?? 0);
            $code = (string) ($it['c'] ?? '');
            $jenis = (int) ($it['t'] ?? 0);
            $harga = (int) ($it['h'] ?? -1);
            $scope = (string) ($it['scope'] ?? 'one');

            if ($pid <= 0 || $code === '' || strlen($code) > 480 || !in_array($jenis, [1, 2, 3], true) || $harga < 0 || $harga > 1000000000) {
                $errors[] = 'Data tidak valid';
                continue;
            }
            if (!in_array($scope, ['one', 'all', 'gen'], true)) {
                $scope = 'one';
            }

            $p = $this->db(0)->get_where_row('produk', "id_produk = " . $pid);
            if (!isset($p['id_produk'])) {
                $errors[] = 'Produk #' . $pid . ' tidak ditemukan';
                continue;
            }
            if ((int) $p['pj'] !== 0 && (int) $p['pj'] !== $toko) {
                $errors[] = 'Produk tidak tersedia untuk toko ini';
                continue;
            }

            $dalamCart = false;
            foreach ($cart as $e) {
                if ((int) $e['p'] === $pid && $e['c'] === $code) {
                    $dalamCart = true;
                    break;
                }
            }
            if (!$dalamCart) {
                $errors[] = 'Komponen tidak ada di daftar';
                continue;
            }

            $codeEsc = addslashes($code);
            $exact = (int) $this->db(0)->count_where('produk_harga', "code = '" . $codeEsc . "' AND id_produk = " . $pid);
            $generic = (int) $this->db(0)->count_where('produk_harga', "code = '" . $codeEsc . "' AND id_produk = 0");
            if ($exact === 0 && $generic === 0) {
                $errors[] = 'Komponen tidak dikenal untuk ' . $p['produk'];
                continue;
            }

            if ($scope === 'all') {
                $rows = $this->db(0)->get_cols_where('produk_harga', 'DISTINCT id_produk', "code = '" . $codeEsc . "' AND id_produk > 0", 1);
                $ids = [];
                foreach ($rows as $row) {
                    $ids[] = (int) $row['id_produk'];
                }
                if (!in_array($pid, $ids, true)) {
                    $ids[] = $pid;
                }

                if (count($ids) === 0) {
                    $hargaModel->setStorePrice($toko, 0, $code, $jenis, $harga, $uid);
                    $done++;
                    $affected++;
                    $logLines[] = $p['produk'] . '|' . $code . '|' . $jenis . '|' . $harga . '|GEN';
                    continue;
                }

                $okAll = true;
                foreach ($ids as $idp) {
                    $rr = $hargaModel->setStorePrice($toko, $idp, $code, $jenis, $harga, $uid);
                    if (is_array($rr) && isset($rr['errno']) && (int) $rr['errno'] !== 0) {
                        $okAll = false;
                    }
                }
                $done += $okAll ? 1 : 0;
                $affected += count($ids);
                if (!$okAll) {
                    $errors[] = 'Sebagian harga gagal disimpan untuk ' . $code;
                }
                $logLines[] = $p['produk'] . '|' . $code . '|' . $jenis . '|' . $harga . '|ALL(' . count($ids) . ')';
                continue;
            }

            if ($scope === 'gen' && $generic > 0) {
                $r = $hargaModel->setStorePrice($toko, 0, $code, $jenis, $harga, $uid);
                $done++;
                $affected++;
                $logLines[] = $p['produk'] . '|' . $code . '|' . $jenis . '|' . $harga . '|GEN';
            } else {
                $r = $hargaModel->setPrice($toko, $pid, $code, $jenis, $harga, $uid);
                $done++;
                $affected++;
                $logLines[] = $p['produk'] . '|' . $code . '|' . $jenis . '|' . $harga . '|ONE';
            }

            if (is_array($r) && isset($r['errno']) && (int) $r['errno'] !== 0) {
                $errors[] = 'Gagal menyimpan ' . $code . ' (' . ($r['error'] ?? 'error') . ')';
            }
        }

        if (count($logLines) > 0) {
            $this->model('Log')->write(
                'HARGA_PRODUKSI toko=' . $toko . ' user=' . $uid . ' :: ' . implode(' ; ', array_slice($logLines, 0, 40)),
                'harga_produksi'
            );
        }

        echo json_encode([
            'ok' => count($errors) === 0 ? 1 : 0,
            'updated' => $done,
            'affected' => $affected,
            'errors' => array_slice($errors, 0, 8)
        ]);
    }

    /* ------------------------------------------------------------------ */

    private function cart()
    {
        $uid = (int) $this->userData['id_user'];
        $raw = $_SESSION[$this->cartKey][$uid] ?? [];
        $out = [];
        if (is_array($raw)) {
            foreach ($raw as $e) {
                if (is_array($e) && isset($e['p'], $e['c'])) {
                    $out[] = ['p' => (int) $e['p'], 'c' => (string) $e['c']];
                }
            }
        }
        return $out;
    }

    private function setCart($entries)
    {
        $uid = (int) $this->userData['id_user'];
        $_SESSION[$this->cartKey][$uid] = array_values($entries);
    }

    /** Baris daftar (cart): produk + komponen + harga efektif. */
    private function cartRows($cart)
    {
        $toko = (int) $this->userData['id_toko'];
        $idx = $this->data('Harga')->resolvedIndexed($toko);

        $pids = [];
        $codes = [];
        foreach ($cart as $e) {
            $pids[$e['p']] = true;
            $codes[$e['c']] = true;
        }

        $produk = [];
        if (count($pids) > 0) {
            $rows = $this->db(0)->get_where('produk', "id_produk IN (" . implode(',', array_keys($pids)) . ")");
            foreach ($rows as $r) {
                $produk[(int) $r['id_produk']] = $r;
            }
        }

        $labels = $this->labelsForCodes(array_keys($codes));
        $shared = $this->sharedCounts();

        $out = [];
        foreach ($cart as $e) {
            $pid = (int) $e['p'];
            $code = (string) $e['c'];
            if (!isset($produk[$pid])) {
                continue;
            }

            $codeEsc = addslashes($code);
            $hrow = $this->db(0)->get_where_row('produk_harga', "code = '" . $codeEsc . "' AND id_produk = " . $pid);
            $isGeneric = false;
            if (!isset($hrow['code'])) {
                $hrow = $this->db(0)->get_where_row('produk_harga', "code = '" . $codeEsc . "' AND id_produk = 0");
                $isGeneric = true;
            }
            if (!isset($hrow['code'])) {
                continue;
            }

            $resExact = $idx[$code . '_' . $pid] ?? null;
            $res = $resExact;
            if ($res === null) {
                $res = $idx[$code . '_0'] ?? $hrow;
            }

            $prices = [];
            foreach ([1, 2, 3] as $j) {
                $prices[$j] = (int) ($res['harga_' . $j] ?? 0);
            }

            $out[] = [
                'p' => $pid,
                'c' => $code,
                'produk' => $produk[$pid]['produk'],
                'is_jasa' => ((int) $produk[$pid]['pj'] !== 0),
                'label' => $labels[$code] ?? $code,
                'prices' => $prices,
                'shared' => (int) ($shared[$code] ?? 0),
                'generic' => $isGeneric,
                'store_override' => ($resExact !== null && isset($resExact['id_harga_toko'])),
                'empty' => ($prices[1] === 0 || $prices[2] === 0 || $prices[3] === 0)
            ];
        }

        return $out;
    }

    /** Baris komponen satu produk untuk modal pemilih. */
    private function componentRows($id_produk, $q, $page, $onlyEmpty)
    {
        $toko = (int) $this->userData['id_toko'];
        $idx = $this->data('Harga')->resolvedIndexed($toko);
        $produk = $this->db(0)->get_where_row('produk', "id_produk = " . (int) $id_produk);

        $rows = [];
        if (isset($produk['id_produk'])) {
            $rows = $this->db(0)->get_where('produk_harga', "id_produk = " . (int) $id_produk, '', 0);
        }

        $labels = $this->labelsForCodes(array_column($rows, 'code'));
        $shared = $this->sharedCounts();

        $out = [];
        foreach ($rows as $r) {
            $code = $r['code'];
            $resExact = $idx[$code . '_' . (int) $id_produk] ?? null;
            $res = $resExact ?? $r;

            $prices = [];
            foreach ([1, 2, 3] as $j) {
                $prices[$j] = (int) ($res['harga_' . $j] ?? 0);
            }

            $isEmpty = ($prices[1] === 0 || $prices[2] === 0 || $prices[3] === 0);
            if ($onlyEmpty && !$isEmpty) {
                continue;
            }

            $label = $labels[$code] ?? $code;
            if ($q !== '' && stripos($code, $q) === false && stripos($label, $q) === false) {
                continue;
            }

            $out[] = [
                'p' => (int) $id_produk,
                'c' => $code,
                'label' => $label,
                'prices' => $prices,
                'shared' => (int) ($shared[$code] ?? 0),
                'generic' => false,
                'store_override' => ($resExact !== null && isset($resExact['id_harga_toko'])),
                'empty' => $isEmpty
            ];
        }

        usort($out, function ($a, $b) {
            $c = strcasecmp($a['label'], $b['label']);
            return $c !== 0 ? $c : strcasecmp($a['c'], $b['c']);
        });

        $total = count($out);
        $pages = max(1, (int) ceil($total / $this->perPage));
        $page = min($page, $pages);

        return [
            'produk' => $produk,
            'rows' => array_slice($out, ($page - 1) * $this->perPage, $this->perPage),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'q' => $q,
            'empty' => $onlyEmpty ? 1 : 0,
            'jenis' => $this->db(0)->get('pelanggan_jenis', 'id_pelanggan_jenis')
        ];
    }

    /** Label komponen dari id_detail_item di dalam kode c_h. */
    private function labelsForCodes($codes)
    {
        $itemIds = [];
        foreach ($codes as $code) {
            if (preg_match_all('/#(\d+)/', (string) $code, $m)) {
                foreach ($m[1] as $iid) {
                    $itemIds[(int) $iid] = true;
                }
            }
        }

        $names = [];
        if (count($itemIds) > 0) {
            $items = $this->db(0)->get_cols_where(
                'detail_item',
                'id_detail_item, detail_item',
                'id_detail_item IN (' . implode(',', array_keys($itemIds)) . ')',
                1,
                'id_detail_item'
            );
            foreach ($items as $k => $v) {
                $names[(int) $k] = $v['detail_item'];
            }
        }

        $labels = [];
        foreach ($codes as $code) {
            $code = (string) $code;
            $parts = [];
            if (preg_match_all('/#(\d+)/', $code, $m)) {
                foreach ($m[1] as $iid) {
                    $parts[] = $names[(int) $iid] ?? ('#' . $iid);
                }
            }
            $labels[$code] = count($parts) > 0 ? implode(' · ', $parts) : $code;
        }

        return $labels;
    }

    /** Jumlah produk (exact) pemakai tiap kode. */
    private function sharedCounts()
    {
        $rows = $this->db(0)->get_cols_groubBy(
            'produk_harga',
            'code, COUNT(DISTINCT CASE WHEN id_produk > 0 THEN id_produk END) AS n',
            'code'
        );

        $map = [];
        foreach ($rows as $r) {
            $map[$r['code']] = (int) $r['n'];
        }
        return $map;
    }
}
