<?php
// Mẫu cấu hình - trình cài đặt install.php sẽ tự tạo config.php thật.
return [
    'site_url' => 'https://example.com', // không có dấu / ở cuối, dùng cho canonical/sitemap
    'timezone' => 'Asia/Ho_Chi_Minh',
    'db' => ['driver' => 'sqlite', 'path' => 'storage/blog.sqlite'],
    // MySQL: ['driver'=>'mysql','host'=>'localhost','port'=>3306,'name'=>'laublog','user'=>'...','pass'=>'...']
];
