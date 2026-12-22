<?php
declare(strict_types=1);

const POST_SELECT = 'SELECT p.*, c.name AS category_name, c.slug AS category_slug,
    u.display_name AS author_name, u.username AS author_username
    FROM posts p
    LEFT JOIN categories c ON c.id = p.category_id
    LEFT JOIN users u ON u.id = p.author_id';

function post_tags(int $postId): array {
    $st = db()->prepare('SELECT t.* FROM tags t JOIN post_tags pt ON pt.tag_id = t.id WHERE pt.post_id = ? ORDER BY t.name');
    $st->execute([$postId]);
    return $st->fetchAll();
}
function attach_tags(array $posts): array {
    foreach ($posts as &$p) $p['tags'] = post_tags((int)$p['id']);
    return $posts;
}

/** Danh sách bài đã xuất bản. $where/$args do code nội bộ truyền, không nhận từ user. */
function published_posts(string $where, array $args, int $page, int $perPage): array {
    $count = db()->prepare("SELECT COUNT(*) FROM posts p WHERE p.status='published' AND p.published_at <= ? $where");
    $count->execute(array_merge([now()], $args));
    $total = (int)$count->fetchColumn();
    $offset = max(0, ($page - 1) * $perPage);
    $st = db()->prepare(POST_SELECT . " WHERE p.status='published' AND p.published_at <= ? $where
        ORDER BY p.featured DESC, p.published_at DESC LIMIT $perPage OFFSET $offset");
    $st->execute(array_merge([now()], $args));
    return ['items' => attach_tags($st->fetchAll()), 'total' => $total,
            'pages' => max(1, (int)ceil($total / $perPage))];
}

function find_post_by_slug(string $slug): ?array {
    $st = db()->prepare(POST_SELECT . " WHERE p.slug = ? AND p.status='published' AND p.published_at <= ?");
    $st->execute([$slug, now()]);
    $p = $st->fetch();
    if (!$p) return null;
    $p['tags'] = post_tags((int)$p['id']);
    return $p;
}
function related_posts(array $post, int $limit = 3): array {
    $st = db()->prepare(POST_SELECT . " WHERE p.status='published' AND p.published_at <= ?
        AND p.id <> ? AND (p.category_id = ? OR ? IS NULL)
        ORDER BY p.published_at DESC LIMIT $limit");
    $st->execute([now(), (int)$post['id'], $post['category_id'], $post['category_id']]);
    $rows = $st->fetchAll();
    if (count($rows) < $limit) { // bổ sung bài mới nhất nếu cùng chuyên mục chưa đủ
        $ids = array_merge([(int)$post['id']], array_map(fn($r) => (int)$r['id'], $rows));
        $in = implode(',', array_fill(0, count($ids), '?'));
        $need = $limit - count($rows);
        $st2 = db()->prepare(POST_SELECT . " WHERE p.status='published' AND p.published_at <= ?
            AND p.id NOT IN ($in) ORDER BY p.published_at DESC LIMIT $need");
        $st2->execute(array_merge([now()], $ids));
        $rows = array_merge($rows, $st2->fetchAll());
    }
    return attach_tags($rows);
}
function all_categories(): array {
    return db()->query('SELECT c.*, (SELECT COUNT(*) FROM posts p WHERE p.category_id=c.id
        AND p.status=\'published\') AS post_count FROM categories c ORDER BY c.sort_order, c.name')->fetchAll();
}
function all_tags(): array {
    return db()->query('SELECT t.*, (SELECT COUNT(*) FROM post_tags pt JOIN posts p ON p.id=pt.post_id
        WHERE pt.tag_id=t.id AND p.status=\'published\') AS post_count FROM tags t ORDER BY t.name')->fetchAll();
}
function popular_posts(int $limit = 5): array {
    $st = db()->prepare(POST_SELECT . " WHERE p.status='published' AND p.published_at <= ?
        ORDER BY p.views DESC, p.published_at DESC LIMIT $limit");
    $st->execute([now()]);
    return $st->fetchAll();
}
function menu_pages(): array {
    return db()->query("SELECT title, slug FROM pages WHERE status='published' AND show_in_menu=1 ORDER BY sort_order, title")->fetchAll();
}
function sync_post_tags(int $postId, string $tagsCsv): void {
    db()->prepare('DELETE FROM post_tags WHERE post_id = ?')->execute([$postId]);
    foreach (array_filter(array_map('trim', explode(',', $tagsCsv))) as $name) {
        $slug = slugify($name, 60);
        $st = db()->prepare('SELECT id FROM tags WHERE slug = ?'); $st->execute([$slug]);
        $id = $st->fetchColumn();
        if (!$id) {
            db()->prepare('INSERT INTO tags (name, slug, created_at) VALUES (?,?,?)')->execute([$name, $slug, now()]);
            $id = db()->lastInsertId();
        }
        db()->prepare('INSERT INTO post_tags (post_id, tag_id) VALUES (?,?)')->execute([$postId, (int)$id]);
    }
}
function post_search_text(array $d): string {
    return vn_normalize(($d['title'] ?? '') . ' ' . ($d['excerpt'] ?? '') . ' ' . strip_tags((string)($d['content'] ?? '')));
}
