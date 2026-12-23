<?php
/**
 * Mẫu cấu hình WEB CON (tenant). Copy thành config.php rồi điền giá trị thật.
 * KHÔNG commit config.php.
 */

date_default_timezone_set('Asia/Ho_Chi_Minh');

// Database local (chỉ user nội bộ + gán thiết bị)
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'rf_tenant');

// Site
define('SITE_NAME', 'RedFinger Manager');
define('SITE_URL', 'http://localhost/');

// Auth Cookie
define('AUTH_COOKIE_NAME', 'rf_auth_token');
define('AUTH_TOKEN_LENGTH', 32);
define('AUTH_COOKIE_LIFETIME', 86400 * 7);

// === Master API ===
// License key do webmaster phát.
define('MASTER_API_URL', 'https://master.redfinger.androidmodvip.io.vn/');
define('MASTER_LICENSE_KEY', 'nhập key vô đây');

// Admin mặc định (tenant-local)
define('DEFAULT_ADMIN_USER', 'admin');
define('DEFAULT_ADMIN_PASS', 'đổi-mật-khẩu-này');

// Tỉ giá (chỉ dùng hiển thị)
define('USD_VND_RATE', 26000);
define('BALANCE_UNIT', 10000);
