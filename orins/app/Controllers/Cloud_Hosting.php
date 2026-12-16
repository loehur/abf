<?php

/**
 * Finance - Cloud Hosting
 * Status langganan Cloud Hosting yang terintegrasi dengan aplikasi invoice
 * (mdl/invoice). Data disimpan sebagai snapshot lokal oleh model CloudHosting.
 */
class Cloud_Hosting extends Controller
{
    private $canView = false;

    public function __construct()
    {
        $this->session_cek();
        $this->dataBootstrap();

        $model = $this->model('CloudHosting');
        $this->canView = isset($this->userData['user_tipe']) && $model->canView($this->userData['user_tipe']);

        $this->v_content = __CLASS__ . "/content";
        $this->v_viewer = "Layouts/viewer";
    }

    public function index()
    {
        $this->guard(true);

        $this->view("Layouts/layout_main", [
            "content" => $this->v_content,
            "title" => "Finance - Cloud Hosting"
        ]);

        $this->viewer();
    }

    public function viewer($parse = "")
    {
        $this->guard(true);
        $this->view($this->v_viewer, ["controller" => __CLASS__, "parse" => $parse]);
    }

    public function content()
    {
        $this->guard();

        $model = $this->model('CloudHosting');
        $res = $model->maybeRefresh(false);

        $data = [
            'row' => $res['row'] ?? $model->localSnapshot(),
            'configured' => $model->configured(),
            'base' => $model->baseUrl(),
            'subscription_id' => $model->subscriptionId(),
            'api_key_set' => $model->apiKey() !== '',
            'error' => (string) ($res['error'] ?? ''),
            'remote' => !empty($res['remote']),
            'cached' => !empty($res['cached']),
            'changed' => !empty($res['changed']),
        ];

        $this->view($this->v_content, $data);
    }

    /** Dipanggil layout saat idle. */
    public function poll()
    {
        $this->guard();

        $model = $this->model('CloudHosting');
        $res = $model->maybeRefresh(false);

        $this->json([
            'ok' => true,
            'configured' => $model->configured(),
            'row' => $res['row'] ?? null,
            'remote' => !empty($res['remote']),
            'cached' => !empty($res['cached']),
            'changed' => !empty($res['changed']),
            'error' => (string) ($res['error'] ?? ''),
            'today' => date('Y-m-d'),
        ]);
    }

    /** Tombol "Cek Sekarang". */
    public function refresh()
    {
        $this->guard();

        $model = $this->model('CloudHosting');
        $res = $model->maybeRefresh(true);

        $this->json([
            'ok' => !empty($res['ok']),
            'configured' => $model->configured(),
            'row' => $res['row'] ?? null,
            'remote' => !empty($res['remote']),
            'changed' => !empty($res['changed']),
            'error' => (string) ($res['error'] ?? ''),
            'today' => date('Y-m-d'),
        ]);
    }

    // ---------------------------------------------------------------- helper

    private function guard($html = false)
    {
        if ($this->canView) {
            return;
        }

        if ($html) {
            header('Location: ' . PV::BASE_URL);
            exit();
        }

        $this->json(['ok' => false, 'reason' => 'Forbidden'], 403);
    }

    private function json($arr, $code = 200)
    {
        http_response_code($code);
        header('Content-Type: application/json');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        echo json_encode($arr);
        exit();
    }
}
