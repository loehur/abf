<?php

namespace App\Helpers;

use App\Core\DB;

class Auth
{
    public const SESSION_KEY = 'admin_user';
    public const TABLE = 'admin_users';

    public static function ensureSchema(DB $db): void
    {
        $db->query(
            "CREATE TABLE IF NOT EXISTS `" . self::TABLE . "` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `username` VARCHAR(80) NOT NULL,
              `email` VARCHAR(190) NOT NULL,
              `password` VARCHAR(255) NOT NULL,
              `name` VARCHAR(120) NOT NULL,
              `role` VARCHAR(40) NOT NULL DEFAULT 'admin',
              `is_active` TINYINT(1) NOT NULL DEFAULT 1,
              `last_login_at` DATETIME NULL DEFAULT NULL,
              `created_at` DATETIME NOT NULL,
              `updated_at` DATETIME NOT NULL,
              PRIMARY KEY (`id`),
              UNIQUE KEY `admin_users_username_unique` (`username`),
              UNIQUE KEY `admin_users_email_unique` (`email`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $count = (int) ($db->query(
            'SELECT COUNT(*) AS total FROM `' . self::TABLE . '`'
        )->row_array()['total'] ?? 0);

        if ($count > 0) {
            return;
        }

        $now = $GLOBALS['now'] ?? date('Y-m-d H:i:s');
        $db->insert(self::TABLE, [
            'username' => 'admin',
            'email' => 'admin@asiabarufoto.com',
            'password' => password_hash('Admin@123', PASSWORD_DEFAULT),
            'name' => 'Administrator',
            'role' => 'admin',
            'is_active' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public static function user(): ?array
    {
        $user = $_SESSION[self::SESSION_KEY] ?? null;
        return is_array($user) ? $user : null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): ?int
    {
        $user = self::user();
        return isset($user['id']) ? (int) $user['id'] : null;
    }

    public static function login(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION[self::SESSION_KEY] = [
            'id' => (int) $user['id'],
            'username' => (string) $user['username'],
            'email' => (string) $user['email'],
            'name' => (string) $user['name'],
            'role' => (string) ($user['role'] ?? 'admin'),
        ];
    }

    public static function logout(): void
    {
        unset($_SESSION[self::SESSION_KEY]);
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public static function publicUser(?array $user = null): ?array
    {
        $user = $user ?? self::user();
        if (!$user) {
            return null;
        }

        return [
            'id' => (int) $user['id'],
            'username' => (string) $user['username'],
            'email' => (string) ($user['email'] ?? ''),
            'name' => (string) $user['name'],
            'role' => (string) ($user['role'] ?? 'admin'),
        ];
    }
}
