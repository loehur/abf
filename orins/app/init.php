<?php
// Produksi: warning/notice tidak boleh masuk ke response (merusak unduhan xlsx/biner).
ini_set('display_errors', '0');
ini_set('log_errors', '1');

// Load Composer autoloader
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
}

spl_autoload_register(function ($class) {
     require_once 'Core/' . $class . '.php';
});
