<?php
declare(strict_types=1);
/**
 * Trình cài đặt Lẩu Blog CMS (kiểu WordPress).
 * Mở install.php trên trình duyệt, điền thông tin, bấm Cài đặt.
 * Sau khi cài xong file này tự khóa (install.lock + config.php) — nên xóa khỏi host.
 */
define('ROOT', __DIR__);
session_start();
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));

function e(mixed $v): string { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }
function slugify_simple(string $s): string {
    $s = mb_strtolower(trim($s), 'UTF-8');
    $s = strtr($s, ['đ'=>'d','à'=>'a','á'=>'a','ả'=>'a','ã'=>'a','ạ'=>'a','ă'=>'a','ằ'=>'a','ắ'=>'a','ẳ'=>'a','ẵ'=>'a','ặ'=>'a','â'=>'a','ầ'=>'a','ấ'=>'a','ẩ'=>'a','ẫ'=>'a','ậ'=>'a','è'=>'e','é'=>'e','ẻ'=>'e','ẽ'=>'e','ẹ'=>'e','ê'=>'e','ề'=>'e','ế'=>'e','ể'=>'e','ễ'=>'e','ệ'=>'e','ì'=>'i','í'=>'i','ỉ'=>'i','ĩ'=>'i','ị'=>'i','ò'=>'o','ó'=>'o','ỏ'=>'o','õ'=>'o','ọ'=>'o','ô'=>'o','ồ'=>'o','ố'=>'o','ổ'=>'o','ỗ'=>'o','ộ'=>'o','ơ'=>'o','ờ'=>'o','ớ'=>'o','ở'=>'o','ỡ'=>'o','ợ'=>'o','ù'=>'u','ú'=>'u','ủ'=>'u','ũ'=>'u','ụ'=>'u','ư'=>'u','ừ'=>'u','ứ'=>'u','ử'=>'u','ữ'=>'u','ự'=>'u','ỳ'=>'y','ý'=>'y','ỷ'=>'y','ỹ'=>'y','ỵ'=>'y']);
    return trim(preg_replace('/[^a-z0-9]+/', '-', $s) ?? '', '-') ?: 'admin';
}
$installed = is_file(ROOT . '/config.php') || is_file(ROOT . '/install.lock');
$checks = [
    ['PHP ≥ 8.1 (hiện tại ' . PHP_VERSION . ')', version_compare(PHP_VERSION, '8.1', '>=')],
    ['PDO', extension_loaded('pdo')],
    ['PDO SQLite (cài nhanh, không cần tạo database)', extension_loaded('pdo_sqlite')],
    ['PDO MySQL (nếu dùng MySQL/MariaDB)', extension_loaded('pdo_mysql')],
    ['mbstring', extension_loaded('mbstring')],
    ['Thư mục gốc ghi được (để tạo config.php)', is_writable(ROOT)],
    ['Thư mục uploads/ ghi được', is_writable(ROOT . '/uploads')],
    ['Thư mục storage/ ghi được', is_writable(ROOT . '/storage')],
];
$canInstall = version_compare(PHP_VERSION, '8.1', '>=') && extension_loaded('pdo')
    && (extension_loaded('pdo_sqlite') || extension_loaded('pdo_mysql'))
    && extension_loaded('mbstring') && is_writable(ROOT);

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
$dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
$detectedUrl = ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $dir;

$error = ''; $done = false;
if (!$installed && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!hash_equals($_SESSION['csrf'], (string)($_POST['_csrf'] ?? ''))) {
        $error = 'Phiên làm việc hết hạn, tải lại trang rồi thử lại.';
    } elseif (!$canInstall) {
        $error = 'Máy chủ chưa đủ điều kiện cài đặt (xem danh sách kiểm tra).';
    } else {
        try {
            $driver = ($_POST['driver'] ?? 'sqlite') === 'mysql' ? 'mysql' : 'sqlite';
            $siteName = trim((string)($_POST['site_name'] ?? '')) ?: 'Lẩu Blog';
            $tagline = trim((string)($_POST['tagline'] ?? ''));
            $siteUrl = rtrim(trim((string)($_POST['site_url'] ?? $detectedUrl)), '/');
            $username = slugify_simple((string)($_POST['username'] ?? 'admin'));
            $displayName = trim((string)($_POST['display_name'] ?? '')) ?: $username;
            $email = trim((string)($_POST['email'] ?? ''));
            $password = (string)($_POST['password'] ?? '');
            if (mb_strlen($password) < 8) throw new RuntimeException('Mật khẩu quản trị tối thiểu 8 ký tự.');
            if (!filter_var($siteUrl, FILTER_VALIDATE_URL)) throw new RuntimeException('Địa chỉ website không hợp lệ.');

            if ($driver === 'mysql') {
                if (!extension_loaded('pdo_mysql')) throw new RuntimeException('Máy chủ thiếu PDO MySQL.');
                $dbCfg = ['driver' => 'mysql', 'host' => trim((string)($_POST['db_host'] ?? 'localhost')),
                    'port' => (int)($_POST['db_port'] ?? 3306), 'name' => trim((string)($_POST['db_name'] ?? '')),
                    'user' => trim((string)($_POST['db_user'] ?? '')), 'pass' => (string)($_POST['db_pass'] ?? '')];
                if ($dbCfg['name'] === '' || $dbCfg['user'] === '') throw new RuntimeException('Điền tên database và user MySQL.');
                $pdo = new PDO(sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                    $dbCfg['host'], $dbCfg['port'], $dbCfg['name']), $dbCfg['user'], $dbCfg['pass']);
            } else {
                if (!extension_loaded('pdo_sqlite')) throw new RuntimeException('Máy chủ thiếu PDO SQLite.');
                if (!is_dir(ROOT . '/storage')) mkdir(ROOT . '/storage', 0775, true);
                $dbCfg = ['driver' => 'sqlite', 'path' => 'storage/blog.sqlite'];
                $pdo = new PDO('sqlite:' . ROOT . '/storage/blog.sqlite');
            }
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            $id = $driver === 'mysql' ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
            $engine = $driver === 'mysql' ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';
            $schema = [
                "CREATE TABLE IF NOT EXISTS users (id $id, username VARCHAR(60) UNIQUE NOT NULL,
                    display_name VARCHAR(120) NOT NULL, email VARCHAR(160) DEFAULT '',
                    password_hash VARCHAR(255) NOT NULL, role VARCHAR(20) DEFAULT 'editor',
                    created_at DATETIME NOT NULL)$engine",
                "CREATE TABLE IF NOT EXISTS categories (id $id, name VARCHAR(160) NOT NULL,
                    slug VARCHAR(160) UNIQUE NOT NULL, description TEXT, seo_title VARCHAR(200) DEFAULT '',
                    meta_description VARCHAR(300) DEFAULT '', sort_order INT DEFAULT 0,
                    created_at DATETIME NOT NULL)$engine",
                "CREATE TABLE IF NOT EXISTS tags (id $id, name VARCHAR(120) NOT NULL,
                    slug VARCHAR(120) UNIQUE NOT NULL, created_at DATETIME NOT NULL)$engine",
                "CREATE TABLE IF NOT EXISTS posts (id $id, author_id INT, category_id INT,
                    title VARCHAR(300) NOT NULL, slug VARCHAR(200) UNIQUE NOT NULL,
                    excerpt TEXT, content TEXT, thumbnail VARCHAR(500) DEFAULT '',
                    thumbnail_alt VARCHAR(300) DEFAULT '', status VARCHAR(20) DEFAULT 'draft',
                    featured INT DEFAULT 0, views INT DEFAULT 0,
                    seo_title VARCHAR(200) DEFAULT '', meta_description VARCHAR(300) DEFAULT '',
                    focus_keyword VARCHAR(160) DEFAULT '', canonical_url VARCHAR(500) DEFAULT '',
                    og_image VARCHAR(500) DEFAULT '', robots_index INT DEFAULT 1,
                    search_text TEXT, published_at DATETIME, created_at DATETIME NOT NULL,
                    updated_at DATETIME NOT NULL)$engine",
                "CREATE TABLE IF NOT EXISTS post_tags (post_id INT NOT NULL, tag_id INT NOT NULL,
                    PRIMARY KEY (post_id, tag_id))$engine",
                "CREATE TABLE IF NOT EXISTS pages (id $id, title VARCHAR(300) NOT NULL,
                    slug VARCHAR(200) UNIQUE NOT NULL, content TEXT, status VARCHAR(20) DEFAULT 'draft',
                    show_in_menu INT DEFAULT 0, sort_order INT DEFAULT 0,
                    seo_title VARCHAR(200) DEFAULT '', meta_description VARCHAR(300) DEFAULT '',
                    created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL)$engine",
                "CREATE TABLE IF NOT EXISTS comments (id $id, post_id INT NOT NULL,
                    author_name VARCHAR(120) NOT NULL, author_email VARCHAR(160) DEFAULT '',
                    content TEXT NOT NULL, status VARCHAR(20) DEFAULT 'pending',
                    created_at DATETIME NOT NULL)$engine",
                "CREATE TABLE IF NOT EXISTS media (id $id, path VARCHAR(500) NOT NULL,
                    original_name VARCHAR(300) DEFAULT '', mime VARCHAR(120) DEFAULT '',
                    size INT DEFAULT 0, created_at DATETIME NOT NULL)$engine",
                "CREATE TABLE IF NOT EXISTS settings (skey VARCHAR(120) PRIMARY KEY, svalue TEXT)$engine",
            ];
            foreach ($schema as $sql) $pdo->exec($sql);

            $now = date('Y-m-d H:i:s');
            $exists = $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
            if ((int)$exists > 0) throw new RuntimeException('Database đã có dữ liệu. Xóa database cũ hoặc dùng database trống.');
            $pdo->prepare('INSERT INTO users (username, display_name, email, password_hash, role, created_at) VALUES (?,?,?,?,?,?)')
                ->execute([$username, $displayName, $email, password_hash($password, PASSWORD_DEFAULT), 'admin', $now]);
            $adminId = (int)$pdo->lastInsertId();

            $cats = [['Nhúng Game','nhung-game'],['Nhúng Tool','nhung-tool'],['Nhúng Code','nhung-code'],['Đời sống','doi-song']];
            $catId = null;
            foreach ($cats as $i => [$name, $slug]) {
                $pdo->prepare('INSERT INTO categories (name, slug, description, seo_title, meta_description, sort_order, created_at) VALUES (?,?,?,?,?,?,?)')
                    ->execute([$name, $slug, '', '', '', $i, $now]);
                if ($i === 0) $catId = (int)$pdo->lastInsertId();
            }
            $settings = [
                'site_name' => $siteName, 'tagline' => $tagline,
                'site_description' => $siteName . ' - blog chia sẻ game, tool, lập trình và những thứ mình làm.'
                    . ($tagline !== '' ? ' ' . $tagline . '.' : ''),
                'og_image' => '/assets/og-default.svg', 'posts_per_page' => '9',
                'comments_enabled' => '1', 'ga_id' => '',
            ];
            foreach ($settings as $k => $v) {
                $pdo->prepare('INSERT INTO settings (skey, svalue) VALUES (?,?)')->execute([$k, $v]);
            }
            $sample = "Chào mừng bạn đến với **$siteName**!\n\n"
                . "Đây là bài viết mẫu được tạo tự động khi cài đặt. Đăng nhập trang quản trị để sửa hoặc xóa bài này, rồi viết bài đầu tiên của bạn.\n\n"
                . "## URL thân thiện và SEO có sẵn\n\n"
                . "- URL bỏ dấu tiếng Việt: `/bai-viet/ten-bai-viet`, `/chuyen-muc/ten-chuyen-muc`, `/the/ten-the`\n"
                . "- Sitemap tự động tại `/sitemap.xml`, robots tại `/robots.txt`, RSS tại `/rss.xml`\n"
                . "- Mỗi bài có tiêu đề SEO, mô tả meta, từ khóa chính, canonical, Open Graph và dữ liệu có cấu trúc JSON-LD\n"
                . "- Tìm kiếm không dấu: gõ \"bai viet\" vẫn tìm thấy \"bài viết\"\n\n"
                . "Chúc bạn viết blog vui vẻ!";
            $searchText = mb_strtolower('Chào mừng đến với ' . $siteName . ' ' . strip_tags($sample), 'UTF-8');
            $pdo->prepare('INSERT INTO posts (author_id, category_id, title, slug, excerpt, content, status, featured,
                    seo_title, meta_description, focus_keyword, search_text, published_at, created_at, updated_at)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')->execute([
                $adminId, $catId, 'Chào mừng đến với ' . $siteName, 'chao-mung-den-voi-' . slugify_simple($siteName),
                'Bài viết mẫu đầu tiên sau khi cài đặt blog. Vào trang quản trị để bắt đầu viết bài của bạn.',
                $sample, 'published', 1, '', '', '', $searchText, $now, $now, $now]);
            $pdo->prepare('INSERT INTO pages (title, slug, content, status, show_in_menu, sort_order, seo_title, meta_description, created_at, updated_at)
                VALUES (?,?,?,?,?,?,?,?,?,?)')->execute([
                'Giới thiệu', 'gioi-thieu',
                "## Về $siteName\n\n" . ($tagline !== '' ? $tagline . "\n\n" : '') . 'Sửa nội dung trang này trong quản trị → Trang.',
                'published', 1, 0, '', '', $now, $now]);

            $config = "<?php\n// File cấu hình được tạo bởi trình cài đặt. Không chia sẻ file này.\nreturn "
                . var_export(['site_url' => $siteUrl, 'timezone' => 'Asia/Ho_Chi_Minh', 'db' => $dbCfg], true) . ";\n";
            if (file_put_contents(ROOT . '/config.php', $config) === false) {
                throw new RuntimeException('Không ghi được config.php. Kiểm tra quyền ghi thư mục gốc.');
            }
            file_put_contents(ROOT . '/install.lock', 'Installed at ' . $now);
            $done = true;
        } catch (Throwable $ex) {
            $error = $ex->getMessage();
        }
    }
}
?>
<!DOCTYPE html><html lang="vi"><head><meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Cài đặt Lẩu Blog CMS</title><meta name="robots" content="noindex, nofollow">
<style>
body{font-family:system-ui,-apple-system,"Segoe UI",sans-serif;background:#141414;color:#f3f3f3;margin:0;padding:24px 16px}
.card{max-width:680px;margin:auto;background:#1e1e1e;border:1px solid #333;border-radius:16px;padding:28px}
h1{margin-top:0;font-size:26px}label{display:block;margin:14px 0;font-weight:600}
input,select{width:100%;box-sizing:border-box;margin-top:6px;padding:11px;border-radius:10px;border:1px solid #444;background:#111;color:#fff;font-size:16px}
fieldset{border:1px solid #444;border-radius:12px;margin:20px 0}legend{padding:0 8px;font-weight:700}
button{background:#c81e1e;color:#fff;border:0;padding:14px 22px;border-radius:12px;font-size:17px;font-weight:700;cursor:pointer;width:100%}
.ok{color:#4ade80}.bad{color:#f87171}.err{background:#450a0a;border:1px solid #991b1b;padding:12px;border-radius:10px}
.success{background:#052e16;border:1px solid #166534;padding:16px;border-radius:12px}
a{color:#fca5a5}small{color:#aaa;font-weight:400}.check{list-style:none;padding:0}.check li{margin:6px 0}
.mysql{display:none}
</style></head><body><main class="card">
<h1>🍲 Cài đặt Lẩu Blog CMS</h1>
<?php if ($installed && !$done): ?>
<p class="success">Blog đã được cài đặt rồi. Vì bảo mật, trình cài đặt đã bị khóa.<br>
<a href="./">Về trang chủ</a> · <a href="./admin">Vào quản trị</a><br>
<small>Muốn cài lại từ đầu: xóa <code>config.php</code>, <code>install.lock</code> và database cũ, rồi mở lại trang này.</small></p>
<?php elseif ($done): ?>
<div class="success"><h2>🎉 Cài đặt thành công!</h2>
<p>Blog của bạn đã sẵn sàng với URL thân thiện và SEO tự động (sitemap, robots, RSS, Open Graph, JSON-LD).</p>
<p><a href="./">Xem trang chủ</a> · <a href="./admin">Đăng nhập quản trị</a></p>
<p><strong>Quan trọng:</strong> xóa file <code>install.php</code> khỏi hosting ngay bây giờ để bảo mật.</p></div>
<?php else: ?>
<h2>Kiểm tra máy chủ</h2>
<ul class="check">
<?php foreach ($checks as [$label, $ok]): ?>
<li class="<?= $ok ? 'ok' : 'bad' ?>"><?= $ok ? '✓' : '✗' ?> <?= e($label) ?></li>
<?php endforeach; ?>
</ul>
<?php if ($error): ?><p class="err"><?= e($error) ?></p><?php endif; ?>
<form method="post">
<input type="hidden" name="_csrf" value="<?= e($_SESSION['csrf']) ?>">
<fieldset><legend>1. Website</legend>
<label>Tên website<input name="site_name" value="Lẩu Blog" required></label>
<label>Khẩu hiệu<small> (tagline)</small><input name="tagline" value="Mỗi bài một món, nhúng chung một nồi"></label>
<label>Địa chỉ website<small> (dùng cho canonical, sitemap, chia sẻ — sửa nếu dùng tên miền riêng)</small>
<input name="site_url" value="<?= e($detectedUrl) ?>" required></label>
</fieldset>
<fieldset><legend>2. Cơ sở dữ liệu</legend>
<label>Loại database
<select name="driver" id="driver">
<option value="sqlite">SQLite — cài nhanh, không cần tạo database (khuyên dùng cho blog nhỏ)</option>
<option value="mysql">MySQL / MariaDB — hosting phổ biến, cần tạo database trước</option>
</select></label>
<div class="mysql" id="mysqlFields">
<label>Host<input name="db_host" value="localhost"></label>
<label>Cổng<input name="db_port" type="number" value="3306"></label>
<label>Tên database<input name="db_name" placeholder="vd: laublog"></label>
<label>User database<input name="db_user" placeholder="vd: laublog_user"></label>
<label>Mật khẩu database<input name="db_pass" type="password"></label>
</div>
</fieldset>
<fieldset><legend>3. Tài khoản quản trị</legend>
<label>Tên đăng nhập<input name="username" value="admin" required></label>
<label>Tên hiển thị<input name="display_name" placeholder="vd: khahdihdz"></label>
<label>Email<input name="email" type="email"></label>
<label>Mật khẩu<small> (tối thiểu 8 ký tự)</small><input name="password" type="password" required minlength="8"></label>
</fieldset>
<button type="submit" <?= $canInstall ? '' : 'disabled' ?>>Cài đặt blog</button>
</form>
<script>
const d=document.getElementById('driver'),m=document.getElementById('mysqlFields');
const sync=()=>m.style.display=d.value==='mysql'?'block':'none';
d.addEventListener('change',sync);sync();
</script>
<?php endif; ?>
</main></body></html>
