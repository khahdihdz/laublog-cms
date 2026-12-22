<?php
declare(strict_types=1);

function e(mixed $v): string { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }

/** Bỏ dấu tiếng Việt: dùng cho slug + tìm kiếm không dấu. */
function vn_normalize(string $s): string {
    $s = mb_strtolower(trim($s), 'UTF-8');
    $map = [
        'à'=>'a','á'=>'a','ả'=>'a','ã'=>'a','ạ'=>'a','ă'=>'a','ằ'=>'a','ắ'=>'a','ẳ'=>'a','ẵ'=>'a','ặ'=>'a',
        'â'=>'a','ầ'=>'a','ấ'=>'a','ẩ'=>'a','ẫ'=>'a','ậ'=>'a','đ'=>'d',
        'è'=>'e','é'=>'e','ẻ'=>'e','ẽ'=>'e','ẹ'=>'e','ê'=>'e','ề'=>'e','ế'=>'e','ể'=>'e','ễ'=>'e','ệ'=>'e',
        'ì'=>'i','í'=>'i','ỉ'=>'i','ĩ'=>'i','ị'=>'i',
        'ò'=>'o','ó'=>'o','ỏ'=>'o','õ'=>'o','ọ'=>'o','ô'=>'o','ồ'=>'o','ố'=>'o','ổ'=>'o','ỗ'=>'o','ộ'=>'o',
        'ơ'=>'o','ờ'=>'o','ớ'=>'o','ở'=>'o','ỡ'=>'o','ợ'=>'o',
        'ù'=>'u','ú'=>'u','ủ'=>'u','ũ'=>'u','ụ'=>'u','ư'=>'u','ừ'=>'u','ứ'=>'u','ử'=>'u','ữ'=>'u','ự'=>'u',
        'ỳ'=>'y','ý'=>'y','ỷ'=>'y','ỹ'=>'y','ỵ'=>'y',
    ];
    return strtr($s, $map);
}

/** URL thân thiện: "Bài Viết Hay!" -> "bai-viet-hay" */
function slugify(string $s, int $max = 90): string {
    $s = vn_normalize($s);
    $s = preg_replace('/[^a-z0-9]+/', '-', $s) ?? '';
    $s = trim($s, '-');
    if (mb_strlen($s) > $max) $s = rtrim(mb_substr($s, 0, $max), '-');
    return $s !== '' ? $s : 'bai-viet';
}

function unique_slug(PDO $db, string $table, string $slug, ?int $ignoreId = null): string {
    $allowed = ['posts','categories','tags','pages'];
    if (!in_array($table, $allowed, true)) throw new InvalidArgumentException('table');
    $base = $slug; $i = 2;
    while (true) {
        $sql = "SELECT id FROM $table WHERE slug = ?";
        $args = [$slug];
        if ($ignoreId) { $sql .= ' AND id <> ?'; $args[] = $ignoreId; }
        $st = $db->prepare($sql); $st->execute($args);
        if (!$st->fetch()) return $slug;
        $slug = $base . '-' . $i++;
    }
}

function base_path(): string {
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    return $dir === '.' ? '' : $dir;
}
function url(string $path = '/'): string {
    if (preg_match('#^https?://#i', $path)) return $path;
    return base_path() . '/' . ltrim($path, '/');
}
function abs_url(string $path = '/'): string {
    if (preg_match('#^https?://#i', $path)) return $path;
    $site = rtrim((string)($GLOBALS['CONFIG']['site_url'] ?? ''), '/');
    if ($site === '') {
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        $site = ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . base_path();
    }
    return $site . '/' . ltrim($path, '/');
}
function redirect(string $path, int $code = 302): never {
    header('Location: ' . (preg_match('#^https?://#i', $path) ? $path : url($path)), true, $code);
    exit;
}
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['_csrf'] ?? ''))) {
        http_response_code(419); exit('Phiên làm việc đã hết hạn. Quay lại và thử lại.');
    }
}
function flash(string $msg, string $type = 'ok'): void { $_SESSION['flash'] = ['msg'=>$msg,'type'=>$type]; }
function take_flash(): ?array { $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f; }
function old(string $key, string $default = ''): string { return e($_POST[$key] ?? $default); }
function now(): string { return date('Y-m-d H:i:s'); }
function vn_date(?string $dt): string {
    if (!$dt) return '';
    $t = strtotime($dt); return $t ? date('d/m/Y', $t) : '';
}
function iso_date(?string $dt): string {
    if (!$dt) return '';
    $t = strtotime($dt); return $t ? date('c', $t) : '';
}
function excerpt_of(array $post, int $len = 160): string {
    $t = trim((string)($post['excerpt'] ?? ''));
    if ($t === '') $t = trim(preg_replace('/\s+/', ' ', strip_tags(markdown((string)($post['content'] ?? '')))) ?? '');
    return mb_strlen($t) > $len ? rtrim(mb_substr($t, 0, $len - 1)) . '…' : $t;
}
function reading_minutes(string $content): int {
    return max(1, (int)ceil(str_word_count(strip_tags($content)) / 200));
}

/** Markdown an toàn (subset): escape HTML trước, rồi mới dựng thẻ. */
function markdown(string $md): string {
    $md = str_replace("\r\n", "\n", $md);
    $blocks = preg_split('/\n{2,}/', trim($md)) ?: [];
    $out = [];
    foreach ($blocks as $b) {
        $b = trim($b); if ($b === '') continue;
        if (preg_match('/^```(\w*)\n(.*)\n```$/s', $b, $m)) {
            $out[] = '<pre><code>' . e($m[2]) . '</code></pre>'; continue;
        }
        if (preg_match('/^(#{1,4})\s+(.+)$/s', $b, $m) && !str_contains($m[2], "\n")) {
            $lvl = min(4, strlen($m[1]) + 1); // # trong bài -> h2, giữ 1 h1 duy nhất cho SEO
            $out[] = "<h$lvl id=\"" . e(slugify($m[2])) . '">' . md_inline($m[2]) . "</h$lvl>"; continue;
        }
        if (preg_match('/^---$/', $b)) { $out[] = '<hr>'; continue; }
        if (str_starts_with($b, '> ')) {
            $txt = preg_replace('/^> ?/m', '', $b);
            $out[] = '<blockquote>' . md_inline(str_replace("\n", ' ', (string)$txt)) . '</blockquote>'; continue;
        }
        $lines = explode("\n", $b);
        if (preg_match('/^[-*]\s+/', $lines[0])) {
            $items = '';
            foreach ($lines as $l) if (preg_match('/^[-*]\s+(.+)$/', trim($l), $m)) $items .= '<li>' . md_inline($m[1]) . '</li>';
            $out[] = '<ul>' . $items . '</ul>'; continue;
        }
        if (preg_match('/^\d+[.)]\s+/', $lines[0])) {
            $items = '';
            foreach ($lines as $l) if (preg_match('/^\d+[.)]\s+(.+)$/', trim($l), $m)) $items .= '<li>' . md_inline($m[1]) . '</li>';
            $out[] = '<ol>' . $items . '</ol>'; continue;
        }
        if (preg_match('/^!\[([^\]]*)\]\((https?:\/\/[^\s)]+|\/[^\s)]+)\)$/', $b, $m)) {
            $out[] = '<figure><img src="' . e($m[2]) . '" alt="' . e($m[1]) . '" loading="lazy" decoding="async">'
                   . ($m[1] !== '' ? '<figcaption>' . e($m[1]) . '</figcaption>' : '') . '</figure>'; continue;
        }
        $out[] = '<p>' . md_inline(str_replace("\n", '<br>', $b)) . '</p>';
    }
    return implode("\n", $out);
}
function md_inline(string $s): string {
    $s = e($s);
    $s = preg_replace('/`([^`]+)`/', '<code>$1</code>', $s) ?? $s;
    $s = preg_replace('/!\[([^\]]*)\]\((https?:\/\/[^\s)]+|\/[^\s)]+)\)/',
        '<img src="$2" alt="$1" loading="lazy" decoding="async">', $s) ?? $s;
    $s = preg_replace('/\[([^\]]+)\]\((https?:\/\/[^\s)]+|\/[^\s)]+)\)/',
        '<a href="$2" rel="noopener">$1</a>', $s) ?? $s;
    $s = preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $s) ?? $s;
    $s = preg_replace('/(?<!\*)\*([^*]+)\*(?!\*)/', '<em>$1</em>', $s) ?? $s;
    return $s;
}

function pagination_html(int $page, int $totalPages, string $baseUrl): string {
    if ($totalPages < 2) return '';
    $sep = str_contains($baseUrl, '?') ? '&' : '?';
    $h = '<nav class="pagination" aria-label="Phân trang">';
    if ($page > 1) $h .= '<a rel="prev" href="' . e($baseUrl . $sep . 'trang=' . ($page - 1)) . '">← Trước</a>';
    for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++) {
        $h .= $i === $page
            ? '<span class="current" aria-current="page">' . $i . '</span>'
            : '<a href="' . e($baseUrl . $sep . 'trang=' . $i) . '">' . $i . '</a>';
    }
    if ($page < $totalPages) $h .= '<a rel="next" href="' . e($baseUrl . $sep . 'trang=' . ($page + 1)) . '">Sau →</a>';
    return $h . '</nav>';
}
