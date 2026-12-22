<?php
declare(strict_types=1);

/**
 * Khung trang + SEO.
 * $seo: title, description, canonical (path), image, type (website|article),
 *       robots, published, modified, author, jsonld (array thêm)
 */
function layout_head(array $seo = []): void {
    $siteName = setting('site_name', 'Lẩu Blog');
    $tagline  = setting('tagline', '');
    $title    = $seo['title'] ?? $siteName;
    $fullTitle = !empty($seo['title']) && ($seo['append_site'] ?? true)
        ? $title . ' | ' . $siteName : $title;
    $desc = mb_substr(trim((string)($seo['description'] ?? setting('site_description', $tagline))), 0, 300);
    $canonical = !empty($seo['canonical']) ? abs_url((string)$seo['canonical']) : abs_url('/');
    $image = !empty($seo['image']) ? abs_url((string)$seo['image']) : abs_url(setting('og_image', '/assets/og-default.svg'));
    $type = $seo['type'] ?? 'website';
    $robots = $seo['robots'] ?? 'index, follow, max-image-preview:large, max-snippet:-1';
    $ga = trim(setting('ga_id', ''));
    ?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($fullTitle) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<meta name="robots" content="<?= e($robots) ?>">
<link rel="canonical" href="<?= e($canonical) ?>">
<link rel="alternate" type="application/rss+xml" title="<?= e($siteName) ?> RSS" href="<?= e(abs_url('/rss.xml')) ?>">
<meta property="og:site_name" content="<?= e($siteName) ?>">
<meta property="og:locale" content="vi_VN">
<meta property="og:type" content="<?= e($type) ?>">
<meta property="og:title" content="<?= e($title) ?>">
<meta property="og:description" content="<?= e($desc) ?>">
<meta property="og:url" content="<?= e($canonical) ?>">
<meta property="og:image" content="<?= e($image) ?>">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= e($title) ?>">
<meta name="twitter:description" content="<?= e($desc) ?>">
<meta name="twitter:image" content="<?= e($image) ?>">
<meta name="theme-color" content="#c81e1e">
<link rel="icon" href="<?= e(url('/assets/favicon.svg')) ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(url('/assets/style.css')) ?>">
<?php if ($type === 'article'): ?>
<meta property="article:published_time" content="<?= e(iso_date($seo['published'] ?? null)) ?>">
<meta property="article:modified_time" content="<?= e(iso_date($seo['modified'] ?? null)) ?>">
<?php if (!empty($seo['author'])): ?><meta property="article:author" content="<?= e($seo['author']) ?>"><?php endif; ?>
<?php if (!empty($seo['section'])): ?><meta property="article:section" content="<?= e($seo['section']) ?>"><?php endif; ?>
<?php foreach (($seo['tags'] ?? []) as $t): ?><meta property="article:tag" content="<?= e($t) ?>"><?php endforeach; ?>
<?php endif; ?>
<script type="application/ld+json"><?= json_encode(seo_jsonld($seo, $siteName, $canonical, $desc, $image),
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
<?php if ($ga !== '' && preg_match('/^G-[A-Z0-9]+$/i', $ga)): ?>
<script async src="https://www.googletagmanager.com/gtag/js?id=<?= e($ga) ?>"></script>
<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag('js',new Date());gtag('config','<?= e($ga) ?>');</script>
<?php endif; ?>
<script>if(localStorage.theme==='dark'||(!localStorage.theme&&matchMedia('(prefers-color-scheme: dark)').matches))document.documentElement.dataset.theme='dark';</script>
</head>
<body>
<header class="site-header">
  <div class="wrap header-in">
    <a class="logo" href="<?= e(url('/')) ?>"><span class="logo-mark">🍲</span> <?= e($siteName) ?></a>
    <button class="menu-btn" id="menuBtn" aria-label="Mở menu" aria-expanded="false">☰</button>
    <nav class="main-nav" id="mainNav" aria-label="Điều hướng chính">
      <a href="<?= e(url('/')) ?>">Trang chủ</a>
      <?php foreach (all_categories() as $c): if ((int)$c['post_count'] > 0): ?>
      <a href="<?= e(url('/chuyen-muc/' . $c['slug'])) ?>"><?= e($c['name']) ?></a>
      <?php endif; endforeach; ?>
      <?php foreach (menu_pages() as $p): ?>
      <a href="<?= e(url('/trang/' . $p['slug'])) ?>"><?= e($p['title']) ?></a>
      <?php endforeach; ?>
      <form class="nav-search" action="<?= e(url('/tim-kiem')) ?>" method="get" role="search">
        <input type="search" name="q" placeholder="Tìm bài viết…" aria-label="Tìm bài viết"
               value="<?= e($_GET['q'] ?? '') ?>">
        <button type="submit" aria-label="Tìm">🔍</button>
      </form>
      <button class="theme-btn" id="themeBtn" type="button" aria-label="Đổi giao diện sáng/tối">🌙</button>
    </nav>
  </div>
</header>
<main class="wrap">
<?php $f = take_flash(); if ($f): ?><p class="flash <?= e($f['type']) ?>" role="status"><?= e($f['msg']) ?></p><?php endif; ?>
<?php
}

function seo_jsonld(array $seo, string $siteName, string $canonical, string $desc, string $image): array {
    $graph = [[
        '@type' => 'WebSite', '@id' => abs_url('/#website'), 'url' => abs_url('/'),
        'name' => $siteName, 'inLanguage' => 'vi-VN',
        'potentialAction' => ['@type' => 'SearchAction',
            'target' => abs_url('/tim-kiem') . '?q={search_term_string}',
            'query-input' => 'required name=search_term_string'],
    ]];
    if (($seo['type'] ?? '') === 'article') {
        $graph[] = [
            '@type' => 'BlogPosting', 'headline' => $seo['title'] ?? '', 'description' => $desc,
            'image' => [$image], 'url' => $canonical, 'inLanguage' => 'vi-VN',
            'datePublished' => iso_date($seo['published'] ?? null),
            'dateModified' => iso_date($seo['modified'] ?? ($seo['published'] ?? null)),
            'author' => ['@type' => 'Person', 'name' => $seo['author'] ?? $siteName],
            'publisher' => ['@type' => 'Organization', 'name' => $siteName,
                'logo' => ['@type' => 'ImageObject', 'url' => abs_url('/assets/favicon.svg')]],
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $canonical],
        ];
    }
    if (!empty($seo['breadcrumbs'])) {
        $items = [];
        foreach ($seo['breadcrumbs'] as $i => $b) {
            $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $b[0], 'item' => abs_url($b[1])];
        }
        $graph[] = ['@type' => 'BreadcrumbList', 'itemListElement' => $items];
    }
    return ['@context' => 'https://schema.org', '@graph' => $graph];
}

function layout_foot(): void {
    $siteName = setting('site_name', 'Lẩu Blog');
    ?>
</main>
<footer class="site-footer">
  <div class="wrap footer-grid">
    <div>
      <p class="logo">🍲 <?= e($siteName) ?></p>
      <p><?= e(setting('tagline', '')) ?></p>
      <?php if (setting('site_description', '') !== '' && setting('site_description', '') !== setting('tagline', '')): ?>
      <p><?= e(setting('site_description', '')) ?></p>
      <?php endif; ?>
    </div>
    <nav aria-label="Chuyên mục">
      <h2>Chuyên mục</h2>
      <?php foreach (all_categories() as $c): ?>
      <a href="<?= e(url('/chuyen-muc/' . $c['slug'])) ?>"><?= e($c['name']) ?> (<?= (int)$c['post_count'] ?>)</a>
      <?php endforeach; ?>
    </nav>
    <nav aria-label="Liên kết">
      <h2>Liên kết</h2>
      <a href="<?= e(url('/rss.xml')) ?>">RSS</a>
      <a href="<?= e(url('/sitemap.xml')) ?>">Sitemap</a>
      <?php foreach (menu_pages() as $p): ?>
      <a href="<?= e(url('/trang/' . $p['slug'])) ?>"><?= e($p['title']) ?></a>
      <?php endforeach; ?>
      <a href="<?= e(url('/admin')) ?>">Quản trị</a>
    </nav>
  </div>
  <div class="wrap copyright">© <?= date('Y') ?> <?= e($siteName) ?>. Chạy bằng Lẩu Blog CMS (PHP).</div>
</footer>
<script src="<?= e(url('/assets/app.js')) ?>" defer></script>
</body>
</html>
<?php
}

function post_card(array $p): void {
    $link = url('/bai-viet/' . $p['slug']);
    ?>
<article class="card">
  <?php if (!empty($p['thumbnail'])): ?>
  <a class="card-thumb" href="<?= e($link) ?>" tabindex="-1" aria-hidden="true">
    <img src="<?= e(url($p['thumbnail'])) ?>" alt="<?= e($p['thumbnail_alt'] ?: $p['title']) ?>"
         loading="lazy" decoding="async" width="640" height="360">
  </a>
  <?php endif; ?>
  <div class="card-body">
    <?php if (!empty($p['category_name'])): ?>
    <a class="badge" href="<?= e(url('/chuyen-muc/' . $p['category_slug'])) ?>"><?= e($p['category_name']) ?></a>
    <?php endif; ?>
    <h2 class="card-title"><a href="<?= e($link) ?>"><?= e($p['title']) ?></a></h2>
    <p class="card-excerpt"><?= e(excerpt_of($p)) ?></p>
    <p class="meta"><time datetime="<?= e(iso_date($p['published_at'])) ?>"><?= e(vn_date($p['published_at'])) ?></time>
      · <?= e($p['author_name'] ?? '') ?> · <?= (int)$p['views'] ?> lượt xem</p>
  </div>
</article>
<?php
}

function breadcrumbs_html(array $crumbs): void {
    echo '<nav class="breadcrumbs" aria-label="Đường dẫn">';
    foreach ($crumbs as $i => $c) {
        if ($i > 0) echo ' <span aria-hidden="true">›</span> ';
        echo $i === count($crumbs) - 1
            ? '<span aria-current="page">' . e($c[0]) . '</span>'
            : '<a href="' . e(url($c[1])) . '">' . e($c[0]) . '</a>';
    }
    echo '</nav>';
}

function sidebar(): void {
    ?>
<aside class="sidebar">
  <section class="widget">
    <h2>Bài xem nhiều</h2>
    <ol class="popular">
    <?php foreach (popular_posts(5) as $p): ?>
      <li><a href="<?= e(url('/bai-viet/' . $p['slug'])) ?>"><?= e($p['title']) ?></a>
          <span><?= (int)$p['views'] ?> lượt xem</span></li>
    <?php endforeach; ?>
    </ol>
  </section>
  <section class="widget">
    <h2>Thẻ</h2>
    <p class="tag-cloud">
    <?php foreach (all_tags() as $t): if ((int)$t['post_count'] > 0): ?>
      <a href="<?= e(url('/the/' . $t['slug'])) ?>"><?= e($t['name']) ?></a>
    <?php endif; endforeach; ?>
    </p>
  </section>
</aside>
<?php
}
