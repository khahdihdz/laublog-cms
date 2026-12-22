<?php
// Chỉ dùng khi chạy thử bằng PHP built-in server:
//   php -S localhost:8080 router.php
// Trên hosting Apache/Nginx, .htaccess / nginx.conf.example lo việc này.
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$file = __DIR__ . urldecode($path);
if ($path !== '/' && is_file($file) && basename($file) !== 'index.php') {
    return false; // file thật: assets, uploads, install.php...
}
require __DIR__ . '/index.php';
