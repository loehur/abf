<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Helpers\Auth as AuthHelper;

/**
 * Admin session auth.
 * URL: /Admin/Auth/login|logout|me|change_password
 */
class Auth extends Controller
{
    public function index()
    {
        $this->me();
    }

    /** POST /Admin/Auth/login { username|email, password } */
    public function login()
    {
        $this->handleCors();
        if (!$this->isPost()) {
            $this->error('Method not allowed', 405);
        }

        try {
            AuthHelper::ensureSchema($this->db());
        } catch (\Throwable $e) {
            $this->error('Auth setup failed', 500, ['detail' => $e->getMessage()]);
        }

        $body = $this->getBody();
        $login = trim((string) ($body['username'] ?? $body['email'] ?? ''));
        $password = (string) ($body['password'] ?? '');

        if ($login === '' || $password === '') {
            $this->error('Username dan password wajib diisi', 422);
        }

        try {
            $user = $this->db()->query(
                'SELECT id, username, email, password, name, role, is_active
                 FROM `' . AuthHelper::TABLE . '`
                 WHERE username = ? OR email = ?
                 LIMIT 1',
                [$login, $login]
            )->row_array();

            if (
                !$user
                || !(int) ($user['is_active'] ?? 0)
                || !password_verify($password, (string) $user['password'])
            ) {
                $this->error('Username atau password salah', 401);
            }

            $now = $GLOBALS['now'] ?? date('Y-m-d H:i:s');
            $this->db()->query(
                'UPDATE `' . AuthHelper::TABLE . '` SET last_login_at = ?, updated_at = ? WHERE id = ?',
                [$now, $now, (int) $user['id']]
            );

            AuthHelper::login($user);

            $this->success(AuthHelper::publicUser(), 'Login berhasil');
        } catch (\Throwable $e) {
            $this->error('Login gagal', 500, ['detail' => $e->getMessage()]);
        }
    }

    /** POST /Admin/Auth/logout */
    public function logout()
    {
        $this->handleCors();
        if (!$this->isPost()) {
            $this->error('Method not allowed', 405);
        }

        AuthHelper::logout();
        $this->success(null, 'Logout berhasil');
    }

    /** GET /Admin/Auth/me */
    public function me()
    {
        $this->handleCors();
        if (!$this->isGet()) {
            $this->error('Method not allowed', 405);
        }

        try {
            AuthHelper::ensureSchema($this->db());
        } catch (\Throwable $e) {
            $this->error('Auth setup failed', 500, ['detail' => $e->getMessage()]);
        }

        if (!AuthHelper::check()) {
            $this->error('Unauthorized', 401);
        }

        $sessionUser = AuthHelper::user();
        try {
            $fresh = $this->db()->query(
                'SELECT id, username, email, name, role, is_active
                 FROM `' . AuthHelper::TABLE . '`
                 WHERE id = ?
                 LIMIT 1',
                [(int) $sessionUser['id']]
            )->row_array();

            if (!$fresh || !(int) ($fresh['is_active'] ?? 0)) {
                AuthHelper::logout();
                $this->error('Unauthorized', 401);
            }

            AuthHelper::login($fresh);
            $this->success(AuthHelper::publicUser(), 'Authenticated');
        } catch (\Throwable $e) {
            $this->error('Failed to load session', 500, ['detail' => $e->getMessage()]);
        }
    }

    /** POST /Admin/Auth/change_password { current_password, new_password, new_password_confirmation? } */
    public function change_password()
    {
        $this->handleCors();
        if (!$this->isPost()) {
            $this->error('Method not allowed', 405);
        }

        $sessionUser = $this->requireAdmin();
        $body = $this->getBody();
        $current = (string) ($body['current_password'] ?? '');
        $newPassword = (string) ($body['new_password'] ?? '');
        $confirm = (string) ($body['new_password_confirmation'] ?? $body['confirm_password'] ?? $newPassword);

        if ($current === '' || $newPassword === '') {
            $this->error('Password lama dan password baru wajib diisi', 422);
        }

        if (strlen($newPassword) < 8) {
            $this->error('Password baru minimal 8 karakter', 422);
        }

        if ($newPassword !== $confirm) {
            $this->error('Konfirmasi password tidak cocok', 422);
        }

        if ($current === $newPassword) {
            $this->error('Password baru harus berbeda dari password lama', 422);
        }

        try {
            $user = $this->db()->query(
                'SELECT id, password, is_active
                 FROM `' . AuthHelper::TABLE . '`
                 WHERE id = ?
                 LIMIT 1',
                [(int) $sessionUser['id']]
            )->row_array();

            if (!$user || !(int) ($user['is_active'] ?? 0)) {
                AuthHelper::logout();
                $this->error('Unauthorized', 401);
            }

            if (!password_verify($current, (string) $user['password'])) {
                $this->error('Password lama salah', 400);
            }

            $now = $GLOBALS['now'] ?? date('Y-m-d H:i:s');
            $ok = $this->db()->update(AuthHelper::TABLE, [
                'password' => password_hash($newPassword, PASSWORD_DEFAULT),
                'updated_at' => $now,
            ], ['id' => (int) $user['id']]);

            if ($ok === false) {
                $this->error('Gagal menyimpan password baru', 500);
            }

            $this->success(null, 'Password berhasil diganti');
        } catch (\Throwable $e) {
            $this->error('Gagal ganti password', 500, ['detail' => $e->getMessage()]);
        }
    }
}
