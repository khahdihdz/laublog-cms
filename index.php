<?php
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/models.php';
require __DIR__ . '/app/views.php';
require __DIR__ . '/app/front.php';
require __DIR__ . '/app/admin.php';

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$base = base_path();
if ($base !== '' && str_starts_with($path, $base)) $path = substr($path, strlen($base)) ?: '/';
$path = '/' . trim(urldecode($path), '/');
if ($path !== '/') $path = rtrim($path, '/');

// Chuẩn hóa URL cho SEO: bỏ đuôi .php / index.php, chuyển hướng 301 về URL thân thiện.
if (preg_match('#^/(index\.php)?$#', $path) && str_contains($_SERVER['REQUEST_URI'] ?? '', 'index.php')) {
    redirect('/', 301);
}

$routes = [
    ['#^/$#', fn() => front_home()],
    ['#^/bai-viet/([a-z0-9-]+)$#', fn($m) => front_post($m[1])],
    ['#^/chuyen-muc/([a-z0-9-]+)$#', fn($m) => front_category($m[1])],
    ['#^/the/([a-z0-9-]+)$#', fn($m) => front_tag($m[1])],
    ['#^/trang/([a-z0-9-]+)$#', fn($m) => front_page($m[1])],
    ['#^/tim-kiem$#', fn() => front_search()],
    ['#^/sitemap\.xml$#', fn() => front_sitemap()],
    ['#^/robots\.txt$#', fn() => front_robots()],
    ['#^/rss\.xml$#', fn() => front_rss()],
    // Quản trị
    ['#^/admin$#', fn() => admin_dashboard()],
    ['#^/admin/dang-nhap$#', fn() => admin_login()],
    ['#^/admin/dang-xuat$#', function () {
        csrf_check(); session_destroy(); redirect('/');
    }],
    ['#^/admin/bai-viet$#', fn() => admin_posts()],
    ['#^/admin/bai-viet/moi$#', fn() => admin_post_edit(null)],
    ['#^/admin/bai-viet/(\d+)$#', fn($m) => admin_post_edit((int)$m[1])],
    ['#^/admin/bai-viet/(\d+)/xoa$#', fn($m) => admin_post_delete((int)$m[1])],
    ['#^/admin/chuyen-muc$#', fn() => admin_categories()],
    ['#^/admin/trang$#', fn() => admin_pages()],
    ['#^/admin/trang/moi$#', fn() => admin_page_edit(null)],
    ['#^/admin/trang/(\d+)$#', fn($m) => admin_page_edit((int)$m[1])],
    ['#^/admin/trang/(\d+)/xoa$#', function ($m) {
        require_login(); csrf_check();
        db()->prepare('DELETE FROM pages WHERE id = ?')->execute([(int)$m[1]]);
        flash('Đã xóa trang.'); redirect('/admin/trang');
    }],
    ['#^/admin/binh-luan$#', fn() => admin_comments()],
    ['#^/admin/media$#', fn() => admin_media()],
    ['#^/admin/nguoi-dung$#', fn() => admin_users()],
    ['#^/admin/cai-dat$#', fn() => admin_settings()],
];

foreach ($routes as [$pattern, $handler]) {
    if (preg_match($pattern, $path, $m)) { $handler($m); exit; }
}
front_404();
