# 🍲 Lẩu Blog CMS — Blog PHP dạng cài đặt

Mã nguồn blog CMS viết bằng **PHP thuần** (không cần Composer, không framework), cài đặt kiểu WordPress: upload lên hosting → mở `install.php` → điền thông tin → xong.

Tối ưu **SEO** và **URL thân thiện** ngay từ đầu, giao diện tiếng Việt, chạy tốt trên shared hosting phổ biến.

## Ảnh demo thực tế

Ảnh chụp trực tiếp từ bản cài đặt thật với dữ liệu mẫu:

**Trang chủ**

![Trang chủ Lẩu Blog CMS](docs/screenshots/trang-chu.jpg)

**Trang bài viết** — breadcrumb, ảnh bìa, bài liên quan, bình luận

![Trang bài viết](docs/screenshots/bai-viet.jpg)

**Soạn bài và SEO** — xem trước kết quả Google, checklist SEO chấm trực tiếp

![Soạn bài và SEO](docs/screenshots/quan-tri-seo.jpg)

**Trên điện thoại**

![Trang chủ trên điện thoại](docs/screenshots/dien-thoai.jpg)

## Yêu cầu

- PHP **8.1+** với extension: `pdo`, `mbstring`, và `pdo_sqlite` (cài nhanh) hoặc `pdo_mysql`
- Apache/LiteSpeed có `mod_rewrite` (đã kèm `.htaccess`) hoặc Nginx (kèm `nginx.conf.example`)
- Quyền ghi cho thư mục gốc, `uploads/`, `storage/`

## Cài đặt

1. Upload toàn bộ mã nguồn lên hosting (thư mục `public_html` hoặc thư mục con).
2. Mở `https://ten-mien-cua-ban/install.php` trên trình duyệt.
3. Điền tên website, địa chỉ website, chọn database:
   - **SQLite**: không cần tạo database, bấm cài là xong (hợp blog nhỏ/vừa).
   - **MySQL/MariaDB**: tạo database + user trong cPanel trước, rồi điền thông tin.
4. Tạo tài khoản quản trị, bấm **Cài đặt blog**.
5. **Xóa file `install.php`** khỏi hosting sau khi cài xong (trình cài đặt cũng tự khóa bằng `install.lock`).

Chạy thử trên máy tính:

```bash
php -S localhost:8080 router.php
# mở http://localhost:8080/install.php
```

## URL thân thiện

| Trang | URL |
|---|---|
| Trang chủ | `/` |
| Bài viết | `/bai-viet/ten-bai-viet-bo-dau` |
| Chuyên mục | `/chuyen-muc/nhung-game` |
| Thẻ | `/the/php` |
| Trang tĩnh | `/trang/gioi-thieu` |
| Tìm kiếm | `/tim-kiem?q=...` (tìm không dấu) |
| Sitemap | `/sitemap.xml` |
| Robots | `/robots.txt` |
| RSS | `/rss.xml` |
| Quản trị | `/admin` |

Slug tự tạo từ tiêu đề, bỏ dấu tiếng Việt, tự chống trùng (`bai-viet`, `bai-viet-2`…), sửa tay được trong trình soạn bài.

## SEO có sẵn

- Tiêu đề SEO + mô tả meta riêng cho từng bài/chuyên mục/trang, có **xem trước kết quả Google** và **checklist SEO trực tiếp** khi viết bài (độ dài tiêu đề/meta, từ khóa chính trong tiêu đề/URL/meta/nội dung, số từ, ảnh bìa + alt text, tiêu đề phụ)
- **Canonical** tự động (ghi đè được theo từng bài), meta **robots** index/noindex theo từng bài
- **Open Graph + Twitter Card** cho chia sẻ Facebook/Zalo/X
- **JSON-LD**: `WebSite` + `SearchAction`, `BlogPosting`, `BreadcrumbList`
- **Sitemap.xml** tự động (bài, chuyên mục, thẻ, trang + `lastmod`), **robots.txt** tự động trỏ về sitemap
- RSS, breadcrumb, bài liên quan, thời gian đọc, `loading="lazy"` cho ảnh, ảnh bìa `fetchpriority="high"`
- Một thẻ `h1` duy nhất mỗi trang, HTML ngữ nghĩa (`article`, `nav`, `time`), nén gzip + cache file tĩnh trong `.htaccess`
- Gắn **Google Analytics** (G-…) trong Cài đặt & SEO; khai báo sitemap trong Google Search Console sau khi cài

## Tính năng quản trị (`/admin`)

- Bài viết: viết Markdown (có toolbar), nháp/xuất bản/hẹn giờ, bài nổi bật, chuyên mục, thẻ, ảnh bìa + alt text, đếm lượt xem
- Chuyên mục, trang tĩnh (hiện menu), bình luận có duyệt + chống spam honeypot
- Thư viện media: tải ảnh lên (JPG/PNG/WebP/GIF/AVIF, tối đa 5 MB), copy đường dẫn dán vào bài
- Người dùng: quản trị viên / biên tập viên, đổi mật khẩu
- Cài đặt: tên web, khẩu hiệu, mô tả, ảnh OG mặc định, số bài/trang, bật/tắt bình luận, GA ID
- Tìm kiếm không dấu cả ngoài web lẫn trong quản trị, giao diện sáng/tối, responsive điện thoại

## Bảo mật

- Mật khẩu băm `password_hash`, chống brute-force đăng nhập (khóa 15 phút sau 10 lần sai)
- CSRF token mọi form, prepared statement chống SQL injection, escape HTML chống XSS
- Upload chỉ nhận ảnh thật (kiểm tra MIME), tên file ngẫu nhiên, cấm chạy PHP trong `uploads/`
- `config.php`, `storage/` bị chặn truy cập web; header bảo mật cơ bản; cookie session `HttpOnly` + `SameSite=Lax`

## Cấu trúc thư mục

```
index.php            Bộ định tuyến URL thân thiện
install.php          Trình cài đặt (xóa sau khi cài)
config.php           Cấu hình (tự tạo khi cài, không chia sẻ)
app/bootstrap.php    Kết nối DB, session, cài đặt
app/helpers.php      Slug bỏ dấu, Markdown an toàn, CSRF, phân trang
app/models.php       Truy vấn bài viết/chuyên mục/thẻ
app/views.php        Khung trang + thẻ SEO + JSON-LD
app/front.php        Trang chủ, bài viết, tìm kiếm, sitemap, robots, RSS
app/admin.php        Toàn bộ khu quản trị
assets/              CSS, JS, favicon, ảnh OG mặc định
uploads/             Ảnh tải lên (theo năm/tháng)
storage/             Database SQLite
```

## Lưu ý

- Đổi tên miền: sửa `site_url` trong `config.php` để canonical/sitemap đúng địa chỉ mới.
- Sao lưu: copy thư mục `uploads/` + file `storage/blog.sqlite` (SQLite) hoặc export database MySQL.
- Cài lại từ đầu: xóa `config.php`, `install.lock` và database cũ, rồi mở lại `install.php`.

## Giấy phép

Copyright © 2026 khahdihdz.

Phát hành theo giấy phép [GNU General Public License v3.0 (GPL-3.0)](LICENSE) — tự do sử dụng, sao chép, sửa đổi và phân phối, kể cả cho mục đích thương mại; khi phân phối bản đã sửa đổi phải kèm mã nguồn và giữ nguyên giấy phép GPL. Phần mềm được cung cấp "nguyên trạng", không kèm bảo đảm nào.
