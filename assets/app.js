// Menu mobile + dark mode
const menuBtn = document.getElementById('menuBtn');
const nav = document.getElementById('mainNav');
if (menuBtn && nav) menuBtn.addEventListener('click', () => {
  const open = nav.classList.toggle('open');
  menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
});
const themeBtn = document.getElementById('themeBtn');
if (themeBtn) themeBtn.addEventListener('click', () => {
  const dark = document.documentElement.dataset.theme === 'dark';
  document.documentElement.dataset.theme = dark ? '' : 'dark';
  localStorage.theme = dark ? 'light' : 'dark';
});

// Nút chia sẻ bài viết
const shareBtn = document.getElementById('shareBtn');
if (shareBtn) shareBtn.addEventListener('click', async () => {
  const data = { title: shareBtn.dataset.title, url: shareBtn.dataset.url };
  if (navigator.share) { try { await navigator.share(data); } catch (e) {} }
  else { await navigator.clipboard.writeText(data.url); shareBtn.textContent = 'Đã copy link ✓'; }
});

// Xác nhận trước khi xóa
document.querySelectorAll('form[data-confirm]').forEach(f =>
  f.addEventListener('submit', e => { if (!confirm(f.dataset.confirm)) e.preventDefault(); }));

// Copy đường dẫn ảnh trong thư viện media
document.querySelectorAll('.copy-path').forEach(el =>
  el.addEventListener('click', async () => {
    await navigator.clipboard.writeText(el.textContent.trim());
    const old = el.textContent; el.textContent = 'Đã copy ✓';
    setTimeout(() => el.textContent = old, 1200);
  }));

// ---- Trình soạn bài: slug tự động, toolbar Markdown, kiểm tra SEO trực tiếp ----
const fTitle = document.getElementById('fTitle');
if (fTitle) {
  const $ = id => document.getElementById(id);
  const slugify = s => s.toLowerCase()
    .replace(/đ/g, 'd')
    .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
    .replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 90);
  let slugTouched = $('fSlug').value !== '';
  $('fSlug').addEventListener('input', () => { slugTouched = true; updateSeo(); });
  fTitle.addEventListener('input', () => {
    if (!slugTouched) $('fSlug').value = slugify(fTitle.value);
    updateSeo();
  });
  ['fKeyword','fSeoTitle','fMeta','fContent','fThumb','fThumbAlt'].forEach(id => {
    const el = $(id); if (el) el.addEventListener('input', updateSeo);
  });

  function updateSeo() {
    const title = fTitle.value.trim();
    const seoTitle = $('fSeoTitle').value.trim() || title;
    const meta = $('fMeta').value.trim();
    const kw = $('fKeyword').value.trim().toLowerCase();
    const content = $('fContent').value;
    const words = content.trim() ? content.trim().split(/\s+/).length : 0;
    $('seoTitleCount').textContent = seoTitle.length + ' ký tự (đẹp nhất 40–60)';
    $('metaCount').textContent = meta.length + ' ký tự (đẹp nhất 140–160)';
    $('gpSlug').textContent = $('fSlug').value || slugify(title);
    $('gpTitle').textContent = seoTitle || 'Tiêu đề bài viết';
    $('gpDesc').textContent = meta || content.replace(/[#>*`\-]/g, '').trim().slice(0, 155) || 'Mô tả bài viết sẽ hiện ở đây…';
    const checks = [
      ['Tiêu đề SEO dài 40–60 ký tự', seoTitle.length >= 40 && seoTitle.length <= 60],
      ['Mô tả meta dài 140–160 ký tự', meta.length >= 140 && meta.length <= 160],
      ['Nội dung từ 300 từ trở lên (' + words + ' từ)', words >= 300],
      ['Có ảnh bìa', $('fThumb').value.trim() !== ''],
      ['Ảnh bìa có alt text', $('fThumbAlt').value.trim() !== ''],
      ['Có tiêu đề phụ ## trong bài', /^##\s/m.test(content)],
    ];
    if (kw) {
      checks.push(['Từ khóa chính có trong tiêu đề', title.toLowerCase().includes(kw)]);
      checks.push(['Từ khóa chính có trong URL', $('fSlug').value.includes(slugify(kw))]);
      checks.push(['Từ khóa chính có trong mô tả meta', meta.toLowerCase().includes(kw)]);
      checks.push(['Từ khóa chính có trong nội dung', content.toLowerCase().includes(kw)]);
    } else {
      checks.push(['Điền từ khóa chính để kiểm tra sâu hơn', false]);
    }
    $('seoChecks').innerHTML = checks.map(([label, ok]) =>
      '<li class="' + (ok ? 'pass' : 'fail') + '">' + (ok ? '✓' : '✗') + ' ' + label + '</li>').join('');
  }
  updateSeo();

  // Toolbar Markdown
  const ta = $('fContent');
  const wrap = (before, after, placeholder) => {
    const s = ta.selectionStart, e = ta.selectionEnd;
    const sel = ta.value.slice(s, e) || placeholder;
    ta.setRangeText(before + sel + after, s, e, 'end');
    ta.focus(); updateSeo();
  };
  const linePrefix = prefix => {
    const s = ta.selectionStart;
    const lineStart = ta.value.lastIndexOf('\n', s - 1) + 1;
    ta.setRangeText(prefix, lineStart, lineStart, 'end');
    ta.focus(); updateSeo();
  };
  document.querySelectorAll('#mdToolbar button').forEach(btn =>
    btn.addEventListener('click', () => {
      switch (btn.dataset.md) {
        case 'h2': linePrefix('## '); break;
        case 'h3': linePrefix('### '); break;
        case 'bold': wrap('**', '**', 'chữ đậm'); break;
        case 'italic': wrap('*', '*', 'chữ nghiêng'); break;
        case 'link': wrap('[', '](https://)', 'chữ link'); break;
        case 'image': wrap('![', '](/uploads/anh.jpg)', 'mô tả ảnh'); break;
        case 'list': linePrefix('- '); break;
        case 'quote': linePrefix('> '); break;
        case 'code': wrap('`', '`', 'code'); break;
      }
    }));
}
