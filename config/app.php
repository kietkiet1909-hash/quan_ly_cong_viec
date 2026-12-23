<?php
/**
 * Cấu hình ứng dụng. Giá trị lấy từ file .env (xem .env.example).
 */
return [
    'name'     => env('APP_NAME', 'QLCV'),
    'env'      => env('APP_ENV', 'production'),
    'debug'    => (bool) env('APP_DEBUG', false),
    // Để trống để tự động nhận diện đường dẫn (khuyến nghị khi chạy trong htdocs/QLCV)
    'url'      => (string) env('APP_URL', ''),
    'timezone' => env('APP_TIMEZONE', 'Asia/Ho_Chi_Minh'),

    'default_language' => 'vi',
    // Thêm ngôn ngữ mới: thêm khóa ở đây + tạo languages/<mã>.php
    'languages' => [
        'vi' => ['name' => 'Tiếng Việt', 'short' => 'VI', 'locale' => 'vi-VN'],
        'en' => ['name' => 'English',    'short' => 'EN', 'locale' => 'en-US'],
        'ja' => ['name' => '日本語',      'short' => 'JA', 'locale' => 'ja-JP'],
    ],

    'session' => ['name' => 'QLCVSESSID'],

    'security' => [
        'login_max_attempts'   => 5,
        'login_window_minutes' => 15,
        'reset_token_minutes'  => 60,
    ],

    'per_page' => 10,

    'chat' => [
        'poll_active_ms'  => 3000,   // đang mở khung chat
        'poll_idle_ms'    => 15000,  // khung chat đóng
        'poll_hidden_ms'  => 30000,  // tab trình duyệt không hiển thị
        'max_files'       => 3,
        'max_file_mb'     => 5,
        'max_body'        => 2000,
        'rate_per_minute' => 30,
        'allowed_ext'     => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'txt', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'zip'],
    ],

    'mail' => [
        'host'       => (string) env('MAIL_HOST', ''),
        'port'       => (int) env('MAIL_PORT', 587),
        'username'   => (string) env('MAIL_USERNAME', ''),
        'password'   => (string) env('MAIL_PASSWORD', ''),
        'encryption' => (string) env('MAIL_ENCRYPTION', 'tls'), // tls | ssl | none
        'from'       => (string) env('MAIL_FROM_ADDRESS', 'no-reply@qlcv.local'),
        'from_name'  => (string) env('MAIL_FROM_NAME', 'QLCV'),
    ],
];
