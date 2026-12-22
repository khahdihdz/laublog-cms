<?php
declare(strict_types=1);

function admin_head(string $title): void {
    $u = current_user();
    $pending = 0;
    try { $pending = (int)db()->query("SELECT COUNT(*) FROM comments WHERE status='pending'")->fetchColumn(); } catch (Throwable) {}
    ?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | Quản trị <?= e(setting('site_name', 'Lẩu Blog')) ?></title>
<meta name="robots" content="noindex, nofollow">
<link rel="icon" href="<?= e(url('/assets/favicon.svg')) ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(url('/assets/style.css')) ?>">
</head>
<body class="admin">
<header class="admin-bar">
  <a class="logo" href="<?= e(url('/admin')) ?>">🍲 Quản trị</a>
  <nav>
    <a href="<?= e(url('/admin/bai-viet')) ?>">Bài viết</a>
    <a href="<?= e(url('/admin/chuyen-muc')) ?>">Chuyên mục</a>
    <a href="<?= e(url('/admin/trang')) ?>">Trang</a>
    <a href="<?= e(url('/admin/binh-luan')) ?>">Bình luận<?= $pending ? " ($pending)" : '' ?></a>
    <a href="<?= e(url('/admin/media')) ?>">Media</a>
    <?php if (($u['role'] ?? '') === 'admin'): ?>
    <a href="<?= e(url('/admin/nguoi-dung')) ?>">Người dùng</a>
    <a href="<?= e(url('/admin/cai-dat')) ?>">Cài đặt & SEO</a>
    <?php endif; ?>
    <a href="<?= e(url('/')) ?>" target="_blank" rel="noopener">Xem web ↗</a>
    <form method="post" action="<?= e(url('/admin/dang-xuat')) ?>" class="inline">
      <?= csrf_field() ?><button type="submit">Đăng xuất (<?= e($u['display_name'] ?? '') ?>)</button>
    </form>
  </nav>
</header>
<main class="wrap admin-main">
<?php $f = take_flash(); if ($f): ?><p class="flash <?= e($f['type']) ?>" role="status"><?= e($f['msg']) ?></p><?php endif; ?>
<h1><?= e($title) ?></h1>
<?php
}
function admin_foot(): void {
    echo '</main><script src="' . e(url('/assets/app.js')) . '" defer></script></body></html>';
}

function admin_login(): void {
    if (current_user()) redirect('/admin');
    $error = '';
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        csrf_check();
        $tries = (int)($_SESSION['login_tries'] ?? 0);
        if ($tries >= 10 && time() - (int)($_SESSION['login_lock'] ?? 0) < 900) {
            $error = 'Đăng nhập sai quá nhiều lần. Thử lại sau 15 phút.';
        } else {
            $st = db()->prepare('SELECT * FROM users WHERE username = ?');
            $st->execute([trim((string)($_POST['username'] ?? ''))]);
            $u = $st->fetch();
            if ($u && password_verify((string)($_POST['password'] ?? ''), $u['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int)$u['id'];
                unset($_SESSION['login_tries'], $_SESSION['login_lock']);
                redirect('/admin');
            }
            $_SESSION['login_tries'] = $tries + 1;
            $_SESSION['login_lock'] = time();
            $error = 'Sai tên đăng nhập hoặc mật khẩu.';
        }
    }
    ?>
<!DOCTYPE html><html lang="vi"><head><meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Đăng nhập quản trị</title><meta name="robots" content="noindex, nofollow">
<link rel="stylesheet" href="<?= e(url('/assets/style.css')) ?>"></head>
<body class="login-page"><main class="login-card">
<h1>🍲 <?= e(setting('site_name', 'Lẩu Blog')) ?></h1><p>Đăng nhập quản trị</p>
<?php if ($error): ?><p class="flash err"><?= e($error) ?></p><?php endif; ?>
<form method="post"><?= csrf_field() ?>
<label>Tên đăng nhập<input name="username" required autocomplete="username" autofocus></label>
<label>Mật khẩu<input type="password" name="password" required autocomplete="current-password"></label>
<button type="submit" class="btn">Đăng nhập</button></form>
<p><a href="<?= e(url('/')) ?>">← Về trang chủ</a></p>
</main></body></html>
<?php
}

function admin_dashboard(): void {
    require_login();
    $counts = [
        'Bài đã xuất bản' => "SELECT COUNT(*) FROM posts WHERE status='published'",
        'Bài nháp' => "SELECT COUNT(*) FROM posts WHERE status='draft'",
        'Chuyên mục' => 'SELECT COUNT(*) FROM categories',
        'Bình luận chờ duyệt' => "SELECT COUNT(*) FROM comments WHERE status='pending'",
        'Tổng lượt xem' => 'SELECT COALESCE(SUM(views),0) FROM posts',
    ];
    admin_head('Tổng quan');
    echo '<div class="stat-grid">';
    foreach ($counts as $label => $sql) {
        echo '<div class="stat"><strong>' . number_format((int)db()->query($sql)->fetchColumn()) . '</strong><span>' . e($label) . '</span></div>';
    }
    echo '</div><p><a class="btn" href="' . e(url('/admin/bai-viet/moi')) . '">+ Viết bài mới</a></p>';
    echo '<h2>Bài mới nhất</h2>';
    $rows = db()->query(POST_SELECT . ' ORDER BY p.updated_at DESC LIMIT 8')->fetchAll();
    post_table($rows);
    admin_foot();
}

function post_table(array $rows): void {
    echo '<div class="table-wrap"><table><thead><tr><th>Tiêu đề</th><th>Chuyên mục</th><th>Trạng thái</th><th>Lượt xem</th><th>Cập nhật</th><th></th></tr></thead><tbody>';
    foreach ($rows as $p) {
        echo '<tr><td><a href="' . e(url('/admin/bai-viet/' . $p['id'])) . '">' . e($p['title']) . '</a>'
           . '<br><small>/bai-viet/' . e($p['slug']) . '</small></td>'
           . '<td>' . e($p['category_name'] ?? '—') . '</td>'
           . '<td>' . ($p['status'] === 'published' ? 'Đã xuất bản' : 'Nháp') . '</td>'
           . '<td>' . (int)$p['views'] . '</td><td>' . e(vn_date($p['updated_at'])) . '</td>'
           . '<td class="row-actions"><a href="' . e(url('/bai-viet/' . $p['slug'])) . '" target="_blank" rel="noopener">Xem</a> '
           . '<form method="post" action="' . e(url('/admin/bai-viet/' . $p['id'] . '/xoa')) . '" class="inline" data-confirm="Xóa bài này?">'
           . csrf_field() . '<button type="submit" class="danger">Xóa</button></form></td></tr>';
    }
    echo '</tbody></table></div>';
}

function admin_posts(): void {
    require_login();
    $q = trim((string)($_GET['q'] ?? ''));
    $status = in_array($_GET['status'] ?? '', ['published', 'draft'], true) ? $_GET['status'] : '';
    $where = []; $args = [];
    if ($q !== '') { $where[] = 'p.search_text LIKE ?'; $args[] = '%' . vn_normalize($q) . '%'; }
    if ($status !== '') { $where[] = 'p.status = ?'; $args[] = $status; }
    $sql = POST_SELECT . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY p.updated_at DESC LIMIT 200';
    $st = db()->prepare($sql); $st->execute($args);
    admin_head('Bài viết');
    echo '<p><a class="btn" href="' . e(url('/admin/bai-viet/moi')) . '">+ Viết bài mới</a></p>'
       . '<form method="get" class="filter-bar"><input name="q" placeholder="Tìm bài (không dấu cũng được)" value="' . e($q) . '">'
       . '<select name="status"><option value="">Mọi trạng thái</option>'
       . '<option value="published"' . ($status === 'published' ? ' selected' : '') . '>Đã xuất bản</option>'
       . '<option value="draft"' . ($status === 'draft' ? ' selected' : '') . '>Nháp</option></select>'
       . '<button type="submit">Lọc</button></form>';
    post_table($st->fetchAll());
    admin_foot();
}

function upload_image(array $file): ?string {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if (($file['error'] ?? 1) !== UPLOAD_ERR_OK) throw new RuntimeException('Tải ảnh thất bại.');
    if (($file['size'] ?? 0) > 5 * 1024 * 1024) throw new RuntimeException('Ảnh tối đa 5 MB.');
    $mime = mime_content_type($file['tmp_name']) ?: '';
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp',
            'image/gif' => 'gif', 'image/avif' => 'avif'][$mime] ?? null;
    if (!$ext) throw new RuntimeException('Chỉ nhận ảnh JPG, PNG, WebP, GIF, AVIF.');
    $dir = ROOT . '/uploads/' . date('Y/m');
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    $name = date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) throw new RuntimeException('Không ghi được file ảnh.');
    $path = '/uploads/' . date('Y/m') . '/' . $name;
    db()->prepare('INSERT INTO media (path, original_name, mime, size, created_at) VALUES (?,?,?,?,?)')
        ->execute([$path, $file['name'] ?? $name, $mime, (int)$file['size'], now()]);
    return $path;
}

function admin_post_edit(?int $id): void {
    $user = require_login();
    $post = null;
    if ($id) {
        $st = db()->prepare('SELECT * FROM posts WHERE id = ?'); $st->execute([$id]);
        $post = $st->fetch();
        if (!$post) { http_response_code(404); exit('Không tìm thấy bài viết.'); }
        $post['tags_csv'] = implode(', ', array_map(fn($t) => $t['name'], post_tags($id)));
    }
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        csrf_check();
        try {
            $title = trim((string)($_POST['title'] ?? ''));
            if ($title === '') throw new RuntimeException('Tiêu đề không được để trống.');
            $thumb = trim((string)($_POST['thumbnail'] ?? ''));
            if (!empty($_FILES['thumbnail_file']['name'])) $thumb = upload_image($_FILES['thumbnail_file']) ?? $thumb;
            $slugInput = trim((string)($_POST['slug'] ?? ''));
            $slug = unique_slug(db(), 'posts', slugify($slugInput !== '' ? $slugInput : $title), $id);
            $status = ($_POST['status'] ?? 'draft') === 'published' ? 'published' : 'draft';
            $publishedAt = trim((string)($_POST['published_at'] ?? ''));
            $publishedAt = $publishedAt !== '' ? str_replace('T', ' ', $publishedAt) . ':00'
                : ($post['published_at'] ?? now());
            $d = [
                'title' => $title, 'slug' => $slug,
                'excerpt' => trim((string)($_POST['excerpt'] ?? '')),
                'content' => trim((string)($_POST['content'] ?? '')),
                'thumbnail' => $thumb,
                'thumbnail_alt' => trim((string)($_POST['thumbnail_alt'] ?? '')),
                'category_id' => ($_POST['category_id'] ?? '') !== '' ? (int)$_POST['category_id'] : null,
                'status' => $status, 'featured' => isset($_POST['featured']) ? 1 : 0,
                'seo_title' => trim((string)($_POST['seo_title'] ?? '')),
                'meta_description' => trim((string)($_POST['meta_description'] ?? '')),
                'focus_keyword' => trim((string)($_POST['focus_keyword'] ?? '')),
                'canonical_url' => trim((string)($_POST['canonical_url'] ?? '')),
                'og_image' => trim((string)($_POST['og_image'] ?? '')),
                'robots_index' => isset($_POST['robots_index']) ? 1 : 0,
                'published_at' => $publishedAt,
            ];
            $d['search_text'] = post_search_text($d);
            if ($id) {
                $sets = implode(', ', array_map(fn($k) => "$k = ?", array_keys($d)));
                db()->prepare("UPDATE posts SET $sets, updated_at = ? WHERE id = ?")
                    ->execute(array_merge(array_values($d), [now(), $id]));
            } else {
                $cols = implode(', ', array_keys($d));
                $marks = implode(', ', array_fill(0, count($d), '?'));
                db()->prepare("INSERT INTO posts ($cols, author_id, views, created_at, updated_at) VALUES ($marks, ?, 0, ?, ?)")
                    ->execute(array_merge(array_values($d), [(int)$user['id'], now(), now()]));
                $id = (int)db()->lastInsertId();
            }
            sync_post_tags($id, (string)($_POST['tags'] ?? ''));
            flash('Đã lưu bài viết. URL: /bai-viet/' . $slug);
            redirect('/admin/bai-viet/' . $id);
        } catch (Throwable $ex) {
            flash($ex->getMessage(), 'err');
            $post = array_merge($post ?? [], $_POST);
        }
    }
    $v = fn(string $k, string $def = '') => e($post[$k] ?? $def);
    admin_head($id ? 'Sửa bài viết' : 'Viết bài mới');
    ?>
<form method="post" enctype="multipart/form-data" class="editor" id="postForm"><?= csrf_field() ?>
  <div class="editor-main">
    <label>Tiêu đề *
      <input name="title" id="fTitle" required value="<?= $v('title') ?>" placeholder="Tiêu đề bài viết">
    </label>
    <label>URL thân thiện (slug) — để trống sẽ tự tạo từ tiêu đề, bỏ dấu tiếng Việt
      <span class="slug-preview"><?= e(abs_url('/bai-viet/')) ?><input name="slug" id="fSlug" value="<?= $v('slug') ?>" placeholder="tu-dong-tu-tieu-de"></span>
    </label>
    <label>Tóm tắt (excerpt)
      <textarea name="excerpt" rows="2" maxlength="500"><?= $v('excerpt') ?></textarea>
    </label>
    <label>Nội dung (Markdown: ## tiêu đề, **đậm**, [link](url), ![alt](ảnh), - danh sách)
      <span class="toolbar" id="mdToolbar">
        <button type="button" data-md="h2">H2</button><button type="button" data-md="h3">H3</button>
        <button type="button" data-md="bold"><b>B</b></button><button type="button" data-md="italic"><i>I</i></button>
        <button type="button" data-md="link">Link</button><button type="button" data-md="image">Ảnh</button>
        <button type="button" data-md="list">• List</button><button type="button" data-md="quote">Trích dẫn</button>
        <button type="button" data-md="code">Code</button>
      </span>
      <textarea name="content" id="fContent" rows="18"><?= $v('content') ?></textarea>
    </label>
    <fieldset class="seo-box">
      <legend>SEO</legend>
      <label>Từ khóa chính<input name="focus_keyword" id="fKeyword" value="<?= $v('focus_keyword') ?>" placeholder="vd: cài đặt blog php"></label>
      <label>Tiêu đề SEO (để trống = dùng tiêu đề bài, đẹp nhất 40–60 ký tự)
        <input name="seo_title" id="fSeoTitle" maxlength="120" value="<?= $v('seo_title') ?>">
        <small class="counter" id="seoTitleCount"></small></label>
      <label>Mô tả meta (đẹp nhất 140–160 ký tự, để trống = tự lấy từ tóm tắt)
        <textarea name="meta_description" id="fMeta" rows="2" maxlength="300"><?= $v('meta_description') ?></textarea>
        <small class="counter" id="metaCount"></small></label>
      <div class="google-preview" aria-label="Xem trước trên Google">
        <span class="gp-url"><?= e(abs_url('/bai-viet/')) ?><span id="gpSlug"></span></span>
        <span class="gp-title" id="gpTitle"></span>
        <span class="gp-desc" id="gpDesc"></span>
      </div>
      <ul class="seo-checks" id="seoChecks"></ul>
      <label>Canonical URL (chỉ điền khi bài trùng nội dung với trang khác)
        <input name="canonical_url" value="<?= $v('canonical_url') ?>" placeholder="https://…"></label>
      <label>Ảnh chia sẻ OG (để trống = dùng ảnh bìa)
        <input name="og_image" value="<?= $v('og_image') ?>" placeholder="/uploads/… hoặc https://…"></label>
      <label class="check"><input type="checkbox" name="robots_index" value="1"
        <?= ($post['robots_index'] ?? 1) ? 'checked' : '' ?>> Cho Google lập chỉ mục (index) bài này</label>
    </fieldset>
  </div>
  <aside class="editor-side">
    <fieldset><legend>Xuất bản</legend>
      <label>Trạng thái
        <select name="status">
          <option value="draft" <?= ($post['status'] ?? '') === 'draft' ? 'selected' : '' ?>>Nháp</option>
          <option value="published" <?= ($post['status'] ?? '') === 'published' ? 'selected' : '' ?>>Đã xuất bản</option>
        </select></label>
      <label>Thời gian xuất bản (đặt tương lai = hẹn giờ)
        <input type="datetime-local" name="published_at"
          value="<?= e(isset($post['published_at']) ? str_replace(' ', 'T', substr((string)$post['published_at'], 0, 16)) : '') ?>"></label>
      <label class="check"><input type="checkbox" name="featured" value="1" <?= !empty($post['featured']) ? 'checked' : '' ?>> Bài nổi bật (lên đầu trang chủ)</label>
      <button type="submit" class="btn">Lưu bài viết</button>
      <?php if ($id && !empty($post['slug'])): ?>
      <p><a href="<?= e(url('/bai-viet/' . $post['slug'])) ?>" target="_blank" rel="noopener">Xem bài ↗</a></p>
      <?php endif; ?>
    </fieldset>
    <fieldset><legend>Phân loại</legend>
      <label>Chuyên mục
        <select name="category_id"><option value="">— Không chọn —</option>
        <?php foreach (all_categories() as $c): ?>
          <option value="<?= (int)$c['id'] ?>" <?= (int)($post['category_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
        <?php endforeach; ?></select></label>
      <label>Thẻ (cách nhau bằng dấu phẩy)<input name="tags" value="<?= $v('tags_csv') ?>" placeholder="php, hướng dẫn, seo"></label>
    </fieldset>
    <fieldset><legend>Ảnh bìa</legend>
      <?php if (!empty($post['thumbnail'])): ?>
      <img class="thumb-preview" src="<?= e(url($post['thumbnail'])) ?>" alt="">
      <?php endif; ?>
      <label>Tải ảnh lên (tối đa 5 MB)<input type="file" name="thumbnail_file" accept="image/*"></label>
      <label>hoặc URL ảnh<input name="thumbnail" id="fThumb" value="<?= $v('thumbnail') ?>" placeholder="/uploads/… hoặc https://…"></label>
      <label>Alt text ảnh bìa (quan trọng cho SEO ảnh)
        <input name="thumbnail_alt" id="fThumbAlt" value="<?= $v('thumbnail_alt') ?>" placeholder="Mô tả ngắn nội dung ảnh"></label>
    </fieldset>
  </aside>
</form>
<?php
    admin_foot();
}

function admin_post_delete(int $id): void {
    require_login(); csrf_check();
    db()->prepare('DELETE FROM post_tags WHERE post_id = ?')->execute([$id]);
    db()->prepare('DELETE FROM comments WHERE post_id = ?')->execute([$id]);
    db()->prepare('DELETE FROM posts WHERE id = ?')->execute([$id]);
    flash('Đã xóa bài viết.');
    redirect('/admin/bai-viet');
}

function admin_categories(): void {
    require_login();
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        csrf_check();
        $action = $_POST['action'] ?? 'create';
        if ($action === 'delete') {
            db()->prepare('UPDATE posts SET category_id = NULL WHERE category_id = ?')->execute([(int)$_POST['id']]);
            db()->prepare('DELETE FROM categories WHERE id = ?')->execute([(int)$_POST['id']]);
            flash('Đã xóa chuyên mục (bài viết được giữ lại).');
        } else {
            $name = trim((string)($_POST['name'] ?? ''));
            if ($name === '') { flash('Tên chuyên mục không được trống.', 'err'); redirect('/admin/chuyen-muc'); }
            $id = ($action === 'update') ? (int)$_POST['id'] : null;
            $slug = unique_slug(db(), 'categories', slugify(trim((string)($_POST['slug'] ?? '')) ?: $name), $id);
            $data = [$name, $slug, trim((string)($_POST['description'] ?? '')),
                     trim((string)($_POST['seo_title'] ?? '')), trim((string)($_POST['meta_description'] ?? '')),
                     (int)($_POST['sort_order'] ?? 0)];
            if ($id) {
                db()->prepare('UPDATE categories SET name=?, slug=?, description=?, seo_title=?, meta_description=?, sort_order=? WHERE id=?')
                    ->execute(array_merge($data, [$id]));
            } else {
                db()->prepare('INSERT INTO categories (name, slug, description, seo_title, meta_description, sort_order, created_at) VALUES (?,?,?,?,?,?,?)')
                    ->execute(array_merge($data, [now()]));
            }
            flash('Đã lưu chuyên mục. URL: /chuyen-muc/' . $slug);
        }
        redirect('/admin/chuyen-muc');
    }
    admin_head('Chuyên mục');
    echo '<form method="post" class="inline-form">' . csrf_field()
       . '<input name="name" required placeholder="Tên chuyên mục">'
       . '<input name="slug" placeholder="slug (tự tạo nếu trống)">'
       . '<input name="description" placeholder="Mô tả ngắn">'
       . '<button type="submit" class="btn">+ Thêm</button></form>';
    foreach (all_categories() as $c) {
        echo '<form method="post" class="inline-form">' . csrf_field()
           . '<input type="hidden" name="id" value="' . (int)$c['id'] . '">'
           . '<input name="name" value="' . e($c['name']) . '" required>'
           . '<input name="slug" value="' . e($c['slug']) . '">'
           . '<input name="description" value="' . e($c['description']) . '" placeholder="Mô tả">'
           . '<input name="seo_title" value="' . e($c['seo_title']) . '" placeholder="Tiêu đề SEO">'
           . '<input name="meta_description" value="' . e($c['meta_description']) . '" placeholder="Mô tả meta">'
           . '<input name="sort_order" type="number" value="' . (int)$c['sort_order'] . '" class="small">'
           . '<span>' . (int)$c['post_count'] . ' bài</span>'
           . '<button name="action" value="update" type="submit">Lưu</button>'
           . '<button name="action" value="delete" type="submit" class="danger" data-confirm="Xóa chuyên mục này?">Xóa</button></form>';
    }
    admin_foot();
}

function admin_pages(): void {
    require_login();
    admin_head('Trang tĩnh');
    echo '<p><a class="btn" href="' . e(url('/admin/trang/moi')) . '">+ Tạo trang</a></p>';
    echo '<div class="table-wrap"><table><thead><tr><th>Tiêu đề</th><th>URL</th><th>Trạng thái</th><th>Menu</th><th></th></tr></thead><tbody>';
    foreach (db()->query('SELECT * FROM pages ORDER BY sort_order, title') as $p) {
        echo '<tr><td><a href="' . e(url('/admin/trang/' . $p['id'])) . '">' . e($p['title']) . '</a></td>'
           . '<td>/trang/' . e($p['slug']) . '</td><td>' . ($p['status'] === 'published' ? 'Đã xuất bản' : 'Nháp') . '</td>'
           . '<td>' . ((int)$p['show_in_menu'] ? 'Có' : 'Không') . '</td>'
           . '<td><form method="post" action="' . e(url('/admin/trang/' . $p['id'] . '/xoa')) . '" class="inline" data-confirm="Xóa trang này?">'
           . csrf_field() . '<button class="danger" type="submit">Xóa</button></form></td></tr>';
    }
    echo '</tbody></table></div>';
    admin_foot();
}

function admin_page_edit(?int $id): void {
    require_login();
    $page = null;
    if ($id) {
        $st = db()->prepare('SELECT * FROM pages WHERE id = ?'); $st->execute([$id]);
        $page = $st->fetch() ?: null;
        if (!$page) { http_response_code(404); exit('Không tìm thấy trang.'); }
    }
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        csrf_check();
        $title = trim((string)($_POST['title'] ?? ''));
        if ($title === '') { flash('Tiêu đề không được trống.', 'err'); redirect('/admin/trang'); }
        $slug = unique_slug(db(), 'pages', slugify(trim((string)($_POST['slug'] ?? '')) ?: $title), $id);
        $data = [$title, $slug, trim((string)($_POST['content'] ?? '')),
                 ($_POST['status'] ?? 'draft') === 'published' ? 'published' : 'draft',
                 isset($_POST['show_in_menu']) ? 1 : 0, (int)($_POST['sort_order'] ?? 0),
                 trim((string)($_POST['seo_title'] ?? '')), trim((string)($_POST['meta_description'] ?? ''))];
        if ($id) {
            db()->prepare('UPDATE pages SET title=?, slug=?, content=?, status=?, show_in_menu=?, sort_order=?, seo_title=?, meta_description=?, updated_at=? WHERE id=?')
                ->execute(array_merge($data, [now(), $id]));
        } else {
            db()->prepare('INSERT INTO pages (title, slug, content, status, show_in_menu, sort_order, seo_title, meta_description, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?)')
                ->execute(array_merge($data, [now(), now()]));
            $id = (int)db()->lastInsertId();
        }
        flash('Đã lưu trang. URL: /trang/' . $slug);
        redirect('/admin/trang/' . $id);
    }
    $v = fn(string $k) => e($page[$k] ?? '');
    admin_head($id ? 'Sửa trang' : 'Tạo trang');
    echo '<form method="post" class="form-narrow">' . csrf_field()
       . '<label>Tiêu đề *<input name="title" required value="' . $v('title') . '"></label>'
       . '<label>Slug (URL: /trang/…)<input name="slug" value="' . $v('slug') . '" placeholder="tu-dong-tu-tieu-de"></label>'
       . '<label>Nội dung (Markdown)<textarea name="content" rows="14">' . $v('content') . '</textarea></label>'
       . '<label>Tiêu đề SEO<input name="seo_title" value="' . $v('seo_title') . '"></label>'
       . '<label>Mô tả meta<textarea name="meta_description" rows="2">' . $v('meta_description') . '</textarea></label>'
       . '<label>Trạng thái<select name="status"><option value="draft"' . (($page['status'] ?? '') === 'draft' ? ' selected' : '') . '>Nháp</option>'
       . '<option value="published"' . (($page['status'] ?? '') === 'published' ? ' selected' : '') . '>Đã xuất bản</option></select></label>'
       . '<label class="check"><input type="checkbox" name="show_in_menu" value="1"' . (!empty($page['show_in_menu']) ? ' checked' : '') . '> Hiện trên menu</label>'
       . '<label>Thứ tự menu<input type="number" name="sort_order" value="' . e($page['sort_order'] ?? 0) . '"></label>'
       . '<button class="btn" type="submit">Lưu trang</button></form>';
    admin_foot();
}

function admin_comments(): void {
    require_login();
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        csrf_check();
        $id = (int)($_POST['id'] ?? 0);
        match ($_POST['action'] ?? '') {
            'approve' => db()->prepare("UPDATE comments SET status='approved' WHERE id=?")->execute([$id]),
            'spam' => db()->prepare("UPDATE comments SET status='spam' WHERE id=?")->execute([$id]),
            'delete' => db()->prepare('DELETE FROM comments WHERE id=?')->execute([$id]),
            default => null,
        };
        flash('Đã xử lý bình luận.');
        redirect('/admin/binh-luan');
    }
    admin_head('Bình luận');
    $rows = db()->query("SELECT c.*, p.title AS post_title, p.slug AS post_slug FROM comments c
        JOIN posts p ON p.id = c.post_id ORDER BY (c.status='pending') DESC, c.created_at DESC LIMIT 200")->fetchAll();
    if (!$rows) echo '<p>Chưa có bình luận nào.</p>';
    foreach ($rows as $c) {
        echo '<article class="comment admin-comment"><p class="meta"><strong>' . e($c['author_name']) . '</strong> '
           . e($c['author_email']) . ' · ' . e(vn_date($c['created_at'])) . ' · trạng thái: ' . e($c['status'])
           . ' · bài: <a href="' . e(url('/bai-viet/' . $c['post_slug'])) . '">' . e($c['post_title']) . '</a></p>'
           . '<p>' . nl2br(e($c['content'])) . '</p>'
           . '<form method="post" class="inline">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$c['id'] . '">'
           . '<button name="action" value="approve" type="submit">Duyệt</button> '
           . '<button name="action" value="spam" type="submit">Spam</button> '
           . '<button name="action" value="delete" type="submit" class="danger">Xóa</button></form></article>';
    }
    admin_foot();
}

function admin_media(): void {
    require_login();
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        csrf_check();
        try {
            if (($_POST['action'] ?? '') === 'delete') {
                $st = db()->prepare('SELECT path FROM media WHERE id = ?'); $st->execute([(int)$_POST['id']]);
                $path = $st->fetchColumn();
                if ($path && str_starts_with((string)$path, '/uploads/')) {
                    $full = ROOT . $path;
                    if (is_file($full)) unlink($full);
                }
                db()->prepare('DELETE FROM media WHERE id = ?')->execute([(int)$_POST['id']]);
                flash('Đã xóa ảnh.');
            } else {
                $path = upload_image($_FILES['file'] ?? []);
                flash($path ? 'Đã tải ảnh: ' . $path : 'Chưa chọn ảnh.', $path ? 'ok' : 'err');
            }
        } catch (Throwable $ex) { flash($ex->getMessage(), 'err'); }
        redirect('/admin/media');
    }
    admin_head('Thư viện media');
    echo '<form method="post" enctype="multipart/form-data" class="inline-form">' . csrf_field()
       . '<input type="file" name="file" accept="image/*" required>'
       . '<button class="btn" type="submit">Tải ảnh lên</button></form>'
       . '<p class="hint">Bấm vào đường dẫn để copy, dán vào bài viết dạng ![mô tả ảnh](đường-dẫn).</p><div class="media-grid">';
    foreach (db()->query('SELECT * FROM media ORDER BY id DESC LIMIT 200') as $m) {
        echo '<figure class="media-item"><img src="' . e(url($m['path'])) . '" alt="' . e($m['original_name']) . '" loading="lazy">'
           . '<figcaption><code class="copy-path" title="Bấm để copy">' . e($m['path']) . '</code>'
           . '<small>' . number_format((int)$m['size'] / 1024, 0) . ' KB</small>'
           . '<form method="post" class="inline" data-confirm="Xóa ảnh này?">' . csrf_field()
           . '<input type="hidden" name="id" value="' . (int)$m['id'] . '">'
           . '<button name="action" value="delete" type="submit" class="danger">Xóa</button></form></figcaption></figure>';
    }
    echo '</div>';
    admin_foot();
}

function admin_users(): void {
    $me = require_admin();
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        csrf_check();
        try {
            $action = $_POST['action'] ?? 'create';
            if ($action === 'delete') {
                if ((int)$_POST['id'] === (int)$me['id']) throw new RuntimeException('Không thể tự xóa tài khoản của mình.');
                db()->prepare('DELETE FROM users WHERE id = ?')->execute([(int)$_POST['id']]);
                flash('Đã xóa người dùng.');
            } elseif ($action === 'password') {
                $pw = (string)($_POST['password'] ?? '');
                if (mb_strlen($pw) < 8) throw new RuntimeException('Mật khẩu tối thiểu 8 ký tự.');
                db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                    ->execute([password_hash($pw, PASSWORD_DEFAULT), (int)$_POST['id']]);
                flash('Đã đổi mật khẩu.');
            } else {
                $username = slugify(trim((string)($_POST['username'] ?? '')), 40);
                $pw = (string)($_POST['password'] ?? '');
                if ($username === '' || mb_strlen($pw) < 8) throw new RuntimeException('Tên đăng nhập và mật khẩu ≥ 8 ký tự là bắt buộc.');
                db()->prepare('INSERT INTO users (username, display_name, email, password_hash, role, created_at) VALUES (?,?,?,?,?,?)')
                    ->execute([$username, trim((string)($_POST['display_name'] ?? $username)),
                               trim((string)($_POST['email'] ?? '')), password_hash($pw, PASSWORD_DEFAULT),
                               ($_POST['role'] ?? 'editor') === 'admin' ? 'admin' : 'editor', now()]);
                flash('Đã tạo người dùng ' . $username);
            }
        } catch (Throwable $ex) { flash($ex->getMessage(), 'err'); }
        redirect('/admin/nguoi-dung');
    }
    admin_head('Người dùng');
    echo '<form method="post" class="inline-form">' . csrf_field()
       . '<input name="username" required placeholder="Tên đăng nhập">'
       . '<input name="display_name" placeholder="Tên hiển thị">'
       . '<input name="email" type="email" placeholder="Email">'
       . '<input name="password" type="password" required placeholder="Mật khẩu (≥8 ký tự)">'
       . '<select name="role"><option value="editor">Biên tập viên</option><option value="admin">Quản trị viên</option></select>'
       . '<button class="btn" type="submit">+ Thêm</button></form>';
    echo '<div class="table-wrap"><table><thead><tr><th>Tên đăng nhập</th><th>Hiển thị</th><th>Email</th><th>Quyền</th><th>Đổi mật khẩu</th><th></th></tr></thead><tbody>';
    foreach (db()->query('SELECT * FROM users ORDER BY id') as $u) {
        echo '<tr><td>' . e($u['username']) . '</td><td>' . e($u['display_name']) . '</td><td>' . e($u['email']) . '</td>'
           . '<td>' . ($u['role'] === 'admin' ? 'Quản trị viên' : 'Biên tập viên') . '</td>'
           . '<td><form method="post" class="inline">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$u['id'] . '">'
           . '<input name="password" type="password" placeholder="Mật khẩu mới">'
           . '<button name="action" value="password" type="submit">Đổi</button></form></td>'
           . '<td><form method="post" class="inline" data-confirm="Xóa người dùng này?">' . csrf_field()
           . '<input type="hidden" name="id" value="' . (int)$u['id'] . '">'
           . '<button name="action" value="delete" type="submit" class="danger">Xóa</button></form></td></tr>';
    }
    echo '</tbody></table></div>';
    admin_foot();
}

function admin_settings(): void {
    require_admin();
    $keys = ['site_name','tagline','site_description','og_image','posts_per_page','ga_id'];
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        csrf_check();
        foreach ($keys as $k) set_setting($k, trim((string)($_POST[$k] ?? '')));
        set_setting('comments_enabled', isset($_POST['comments_enabled']) ? '1' : '0');
        flash('Đã lưu cài đặt.');
        redirect('/admin/cai-dat');
    }
    admin_head('Cài đặt & SEO');
    echo '<form method="post" class="form-narrow">' . csrf_field()
       . '<label>Tên website<input name="site_name" value="' . e(setting('site_name')) . '"></label>'
       . '<label>Khẩu hiệu (tagline)<input name="tagline" value="' . e(setting('tagline')) . '"></label>'
       . '<label>Mô tả website (meta description trang chủ, 140–160 ký tự)'
       . '<textarea name="site_description" rows="3" maxlength="300">' . e(setting('site_description')) . '</textarea></label>'
       . '<label>Ảnh chia sẻ mặc định OG (1200×630)<input name="og_image" value="' . e(setting('og_image')) . '" placeholder="/uploads/… hoặc https://…"></label>'
       . '<label>Số bài mỗi trang<input type="number" min="1" max="50" name="posts_per_page" value="' . e(setting('posts_per_page', '9')) . '"></label>'
       . '<label>Google Analytics ID (G-XXXXXXXXXX, để trống nếu không dùng)<input name="ga_id" value="' . e(setting('ga_id')) . '"></label>'
       . '<label class="check"><input type="checkbox" name="comments_enabled" value="1"'
       . (setting('comments_enabled', '1') === '1' ? ' checked' : '') . '> Bật bình luận (có duyệt trước khi hiển thị)</label>'
       . '<button class="btn" type="submit">Lưu cài đặt</button></form>'
       . '<h2>SEO tự động đã bật</h2><ul>'
       . '<li>URL thân thiện bỏ dấu: <code>/bai-viet/ten-bai-viet</code>, <code>/chuyen-muc/…</code>, <code>/the/…</code></li>'
       . '<li>Sitemap: <a href="' . e(url('/sitemap.xml')) . '" target="_blank" rel="noopener">/sitemap.xml</a> — khai báo trong Google Search Console</li>'
       . '<li>Robots: <a href="' . e(url('/robots.txt')) . '" target="_blank" rel="noopener">/robots.txt</a></li>'
       . '<li>RSS: <a href="' . e(url('/rss.xml')) . '" target="_blank" rel="noopener">/rss.xml</a></li>'
       . '<li>Canonical, Open Graph, Twitter Card, JSON-LD BlogPosting + Breadcrumb, meta robots theo từng bài</li></ul>';
    admin_foot();
}
