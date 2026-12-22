<?php
declare(strict_types=1);

function per_page(): int { return max(1, min(50, (int)setting('posts_per_page', '9'))); }
function page_no(): int { return max(1, (int)($_GET['trang'] ?? 1)); }

function listing_page(array $seo, array $result, string $baseUrl, string $heading, string $intro = ''): void {
    $page = page_no();
    if ($page > 1) { // trang 2+ tự canonical về chính nó, title thêm số trang
        $seo['title'] = ($seo['title'] ?? '') . ' - Trang ' . $page;
        $seo['canonical'] = $baseUrl . (str_contains($baseUrl, '?') ? '&' : '?') . 'trang=' . $page;
    }
    layout_head($seo);
    echo '<div class="layout"><div class="content">';
    echo '<h1>' . e($heading) . '</h1>';
    if ($intro !== '') echo '<p class="intro">' . e($intro) . '</p>';
    if (!$result['items']) {
        echo '<p class="empty">Chưa có bài viết nào ở đây.</p>';
    } else {
        echo '<div class="grid">';
        foreach ($result['items'] as $p) post_card($p);
        echo '</div>';
        echo pagination_html($page, $result['pages'], url($baseUrl));
    }
    echo '</div>';
    sidebar();
    echo '</div>';
    layout_foot();
}

function front_home(): void {
    $result = published_posts('', [], page_no(), per_page());
    listing_page([
        'title' => setting('site_name', 'Lẩu Blog') . ' - ' . setting('tagline', ''),
        'append_site' => false, 'canonical' => '/',
        'description' => setting('site_description', ''),
    ], $result, '/', setting('site_name', 'Lẩu Blog'), setting('tagline', ''));
}

function front_post(string $slug): void {
    $p = find_post_by_slug($slug);
    if (!$p) { front_404(); return; }
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') { handle_comment($p); return; }
    db()->prepare('UPDATE posts SET views = views + 1 WHERE id = ?')->execute([(int)$p['id']]);
    $p['views']++;

    $crumbs = [['Trang chủ', '/']];
    if (!empty($p['category_name'])) $crumbs[] = [$p['category_name'], '/chuyen-muc/' . $p['category_slug']];
    $crumbs[] = [$p['title'], '/bai-viet/' . $p['slug']];

    layout_head([
        'title' => $p['seo_title'] !== '' ? $p['seo_title'] : $p['title'],
        'description' => $p['meta_description'] !== '' ? $p['meta_description'] : excerpt_of($p, 155),
        'canonical' => $p['canonical_url'] !== '' ? $p['canonical_url'] : '/bai-viet/' . $p['slug'],
        'image' => $p['og_image'] !== '' ? $p['og_image'] : $p['thumbnail'],
        'type' => 'article',
        'robots' => (int)$p['robots_index'] === 1
            ? 'index, follow, max-image-preview:large, max-snippet:-1' : 'noindex, follow',
        'published' => $p['published_at'], 'modified' => $p['updated_at'],
        'author' => $p['author_name'] ?? '', 'section' => $p['category_name'] ?? '',
        'tags' => array_map(fn($t) => $t['name'], $p['tags']),
        'breadcrumbs' => $crumbs,
    ]);
    echo '<div class="layout"><div class="content"><article class="article">';
    breadcrumbs_html($crumbs);
    echo '<h1>' . e($p['title']) . '</h1>';
    echo '<p class="meta">';
    if (!empty($p['category_name'])) echo '<a class="badge" href="' . e(url('/chuyen-muc/' . $p['category_slug'])) . '">' . e($p['category_name']) . '</a> ';
    echo 'Bởi <strong>' . e($p['author_name'] ?? '') . '</strong> · '
       . '<time datetime="' . e(iso_date($p['published_at'])) . '">' . e(vn_date($p['published_at'])) . '</time>'
       . ' · ' . reading_minutes((string)$p['content']) . ' phút đọc · ' . (int)$p['views'] . ' lượt xem</p>';
    if (!empty($p['thumbnail'])) {
        echo '<figure class="hero"><img src="' . e(url($p['thumbnail'])) . '" alt="'
           . e($p['thumbnail_alt'] ?: $p['title']) . '" width="1200" height="630" fetchpriority="high"></figure>';
    }
    echo '<div class="article-body">' . markdown((string)$p['content']) . '</div>';
    if ($p['tags']) {
        echo '<p class="tag-cloud">Thẻ: ';
        foreach ($p['tags'] as $t) echo '<a href="' . e(url('/the/' . $t['slug'])) . '">' . e($t['name']) . '</a> ';
        echo '</p>';
    }
    echo '<p class="share"><button type="button" id="shareBtn" data-url="' . e(abs_url('/bai-viet/' . $p['slug']))
       . '" data-title="' . e($p['title']) . '">Chia sẻ bài viết</button></p>';
    echo '</article>';

    $related = related_posts($p, 3);
    if ($related) {
        echo '<section class="related"><h2>Bài liên quan</h2><div class="grid">';
        foreach ($related as $r) post_card($r);
        echo '</div></section>';
    }
    front_comments($p);
    echo '</div>';
    sidebar();
    echo '</div>';
    layout_foot();
}

function front_comments(array $p): void {
    if (setting('comments_enabled', '1') !== '1') return;
    $st = db()->prepare("SELECT * FROM comments WHERE post_id = ? AND status='approved' ORDER BY created_at");
    $st->execute([(int)$p['id']]);
    $comments = $st->fetchAll();
    echo '<section class="comments" id="binh-luan"><h2>Bình luận (' . count($comments) . ')</h2>';
    foreach ($comments as $c) {
        echo '<article class="comment"><p class="meta"><strong>' . e($c['author_name']) . '</strong> · '
           . '<time datetime="' . e(iso_date($c['created_at'])) . '">' . e(vn_date($c['created_at'])) . '</time></p>'
           . '<p>' . nl2br(e($c['content'])) . '</p></article>';
    }
    echo '<form method="post" class="comment-form">' . csrf_field()
       . '<input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">'
       . '<label>Tên của bạn *<input name="author_name" required maxlength="80"></label>'
       . '<label>Email (không hiển thị)<input type="email" name="author_email" maxlength="120"></label>'
       . '<label>Bình luận *<textarea name="content" required rows="4" maxlength="3000"></textarea></label>'
       . '<p class="hint">Bình luận sẽ hiển thị sau khi được duyệt.</p>'
       . '<button type="submit">Gửi bình luận</button></form></section>';
}

function handle_comment(array $p): void {
    csrf_check();
    if (setting('comments_enabled', '1') !== '1' || trim((string)($_POST['website'] ?? '')) !== '') {
        redirect('/bai-viet/' . $p['slug'] . '#binh-luan');
    }
    $name = mb_substr(trim((string)($_POST['author_name'] ?? '')), 0, 80);
    $email = mb_substr(trim((string)($_POST['author_email'] ?? '')), 0, 120);
    $content = mb_substr(trim((string)($_POST['content'] ?? '')), 0, 3000);
    if ($name === '' || $content === '' || ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL))) {
        flash('Vui lòng nhập tên và nội dung bình luận hợp lệ.', 'err');
        redirect('/bai-viet/' . $p['slug'] . '#binh-luan');
    }
    db()->prepare('INSERT INTO comments (post_id, author_name, author_email, content, status, created_at)
        VALUES (?,?,?,?,?,?)')->execute([(int)$p['id'], $name, $email, $content, 'pending', now()]);
    flash('Cảm ơn bạn! Bình luận đang chờ duyệt.');
    redirect('/bai-viet/' . $p['slug'] . '#binh-luan');
}

function front_category(string $slug): void {
    $st = db()->prepare('SELECT * FROM categories WHERE slug = ?'); $st->execute([$slug]);
    $c = $st->fetch();
    if (!$c) { front_404(); return; }
    $result = published_posts('AND p.category_id = ?', [(int)$c['id']], page_no(), per_page());
    listing_page([
        'title' => $c['seo_title'] !== '' ? $c['seo_title'] : $c['name'],
        'description' => $c['meta_description'] !== '' ? $c['meta_description']
            : ($c['description'] !== '' ? $c['description'] : 'Bài viết thuộc chuyên mục ' . $c['name']),
        'canonical' => '/chuyen-muc/' . $c['slug'],
        'breadcrumbs' => [['Trang chủ', '/'], [$c['name'], '/chuyen-muc/' . $c['slug']]],
    ], $result, '/chuyen-muc/' . $c['slug'], $c['name'], (string)$c['description']);
}

function front_tag(string $slug): void {
    $st = db()->prepare('SELECT * FROM tags WHERE slug = ?'); $st->execute([$slug]);
    $t = $st->fetch();
    if (!$t) { front_404(); return; }
    $result = published_posts('AND p.id IN (SELECT post_id FROM post_tags WHERE tag_id = ?)',
        [(int)$t['id']], page_no(), per_page());
    listing_page([
        'title' => 'Thẻ: ' . $t['name'],
        'description' => 'Tất cả bài viết gắn thẻ ' . $t['name'],
        'canonical' => '/the/' . $t['slug'],
    ], $result, '/the/' . $t['slug'], 'Thẻ: ' . $t['name']);
}

function front_search(): void {
    $q = trim((string)($_GET['q'] ?? ''));
    $result = ['items' => [], 'total' => 0, 'pages' => 1];
    if ($q !== '') {
        $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], vn_normalize($q)) . '%';
        $result = published_posts('AND p.search_text LIKE ?', [$like], page_no(), per_page());
    }
    listing_page([
        'title' => 'Tìm kiếm: ' . $q, 'robots' => 'noindex, follow',
        'canonical' => '/tim-kiem?q=' . urlencode($q),
        'description' => 'Kết quả tìm kiếm cho "' . $q . '"',
    ], $result, '/tim-kiem?q=' . urlencode($q),
        $q === '' ? 'Tìm kiếm' : 'Kết quả cho "' . $q . '" (' . $result['total'] . ' bài)');
}

function front_page(string $slug): void {
    $st = db()->prepare("SELECT * FROM pages WHERE slug = ? AND status='published'");
    $st->execute([$slug]);
    $p = $st->fetch();
    if (!$p) { front_404(); return; }
    layout_head([
        'title' => $p['seo_title'] !== '' ? $p['seo_title'] : $p['title'],
        'description' => $p['meta_description'] !== '' ? $p['meta_description']
            : mb_substr(trim(preg_replace('/\s+/', ' ', strip_tags(markdown((string)$p['content']))) ?? ''), 0, 155),
        'canonical' => '/trang/' . $p['slug'],
        'breadcrumbs' => [['Trang chủ', '/'], [$p['title'], '/trang/' . $p['slug']]],
    ]);
    echo '<article class="article narrow"><h1>' . e($p['title']) . '</h1>'
       . '<div class="article-body">' . markdown((string)$p['content']) . '</div></article>';
    layout_foot();
}

function front_404(): void {
    http_response_code(404);
    layout_head(['title' => 'Không tìm thấy trang (404)', 'robots' => 'noindex, follow', 'canonical' => '/404']);
    echo '<div class="narrow center"><h1>404 - Không tìm thấy trang</h1>'
       . '<p>Trang bạn tìm không tồn tại hoặc đã bị di chuyển.</p>'
       . '<p><a class="btn" href="' . e(url('/')) . '">Về trang chủ</a></p></div>';
    layout_foot();
}

function front_sitemap(): void {
    header('Content-Type: application/xml; charset=UTF-8');
    $urls = [['/', date('Y-m-d'), 'daily', '1.0']];
    $q = db()->query("SELECT slug, updated_at FROM posts WHERE status='published'
        AND published_at <= '" . now() . "' AND robots_index=1 ORDER BY published_at DESC");
    foreach ($q as $r) $urls[] = ['/bai-viet/' . $r['slug'], substr((string)$r['updated_at'], 0, 10), 'weekly', '0.8'];
    foreach (all_categories() as $c) if ((int)$c['post_count'] > 0)
        $urls[] = ['/chuyen-muc/' . $c['slug'], date('Y-m-d'), 'weekly', '0.6'];
    foreach (all_tags() as $t) if ((int)$t['post_count'] > 0)
        $urls[] = ['/the/' . $t['slug'], date('Y-m-d'), 'monthly', '0.4'];
    foreach (db()->query("SELECT slug, updated_at FROM pages WHERE status='published'") as $r)
        $urls[] = ['/trang/' . $r['slug'], substr((string)$r['updated_at'], 0, 10), 'monthly', '0.5'];
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($urls as [$path, $lastmod, $freq, $pri]) {
        echo '<url><loc>' . e(abs_url($path)) . '</loc><lastmod>' . e($lastmod)
           . '</lastmod><changefreq>' . $freq . '</changefreq><priority>' . $pri . '</priority></url>' . "\n";
    }
    echo '</urlset>';
}

function front_robots(): void {
    header('Content-Type: text/plain; charset=UTF-8');
    echo "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /tim-kiem\n\nSitemap: " . abs_url('/sitemap.xml') . "\n";
}

function front_rss(): void {
    header('Content-Type: application/rss+xml; charset=UTF-8');
    $result = published_posts('', [], 1, 20);
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom"><channel>';
    echo '<title>' . e(setting('site_name', 'Lẩu Blog')) . '</title>'
       . '<link>' . e(abs_url('/')) . '</link>'
       . '<description>' . e(setting('site_description', '')) . '</description>'
       . '<language>vi-VN</language>'
       . '<atom:link href="' . e(abs_url('/rss.xml')) . '" rel="self" type="application/rss+xml"/>';
    foreach ($result['items'] as $p) {
        $link = abs_url('/bai-viet/' . $p['slug']);
        echo '<item><title>' . e($p['title']) . '</title><link>' . e($link) . '</link>'
           . '<guid isPermaLink="true">' . e($link) . '</guid>'
           . '<description>' . e(excerpt_of($p, 300)) . '</description>'
           . '<pubDate>' . date('r', strtotime((string)$p['published_at'])) . '</pubDate>'
           . ($p['category_name'] ? '<category>' . e($p['category_name']) . '</category>' : '')
           . '</item>';
    }
    echo '</channel></rss>';
}
