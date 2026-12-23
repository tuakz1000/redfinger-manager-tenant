<?php
/**
 * AJAX Client - Profile (đổi mật khẩu)
 */

require_once __DIR__ . '/../../libs/auth.php';
require_once __DIR__ . '/../../libs/helpers.php';
require_once __DIR__ . '/../../libs/db.php';

auth_require_login();

$user_id = auth_get_user_id();
$action = isset($_REQUEST['action']) ? $_REQUEST['action'] : '';

switch ($action) {
    case 'change_password':
        csrf_verify();
        $current_password = get_post('current_password');
        $new_password = get_post('new_password');

        if (empty($current_password) || empty($new_password)) {
            json_error('Vui lòng nhập đầy đủ thông tin');
        }

        if (strlen($new_password) < 6) {
            json_error('Mật khẩu mới phải ít nhất 6 ký tự');
        }

        // Kiểm tra mật khẩu hiện tại
        $user = db_fetch_one("SELECT password FROM users WHERE id = ?", [$user_id], 'i');
        if (!$user || !password_verify($current_password, $user['password'])) {
            json_error('Mật khẩu hiện tại không đúng');
        }

        $result = auth_change_password($user_id, $new_password);
        if ($result !== false) {
            json_success([], 'Đổi mật khẩu thành công');
        } else {
            json_error('Đổi mật khẩu thất bại');
        }
        break;

    default:
        json_error('Hành động không hợp lệ');
}
