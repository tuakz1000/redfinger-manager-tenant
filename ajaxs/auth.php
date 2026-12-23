<?php
/**
 * AJAX Auth handler - Login / Register / Logout
 * Dùng cookie token (không dùng session)
 */

require_once __DIR__ . '/../libs/auth.php';
require_once __DIR__ . '/../libs/helpers.php';

$action = get_post('action', '');

switch ($action) {
    case 'login':
        csrf_verify();
        $username = get_post('username');
        $password = get_post('password');

        if (empty($username) || empty($password)) {
            json_error('Vui lòng nhập đầy đủ thông tin');
        }

        $result = auth_login($username, $password);
        if ($result['success']) {
            $redirect = '?page=client.dashboard';
            if (isset($result['user']['role']) && $result['user']['role'] === 'admin') {
                $redirect = '?page=admin.dashboard';
            }
            // Nếu có redirect sau login (từ purchase link) - lưu trong cookie
            if (!empty($_COOKIE['rf_redirect_after_login'])) {
                $redirect = $_COOKIE['rf_redirect_after_login'];
                // Xóa cookie redirect
                $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
                setcookie('rf_redirect_after_login', '', time() - 86400, '/', '', $secure, true);
            }
            json_success(['redirect' => $redirect], 'Đăng nhập thành công');
        } else {
            json_error($result['error']);
        }
        break;

    case 'register':
        csrf_verify();
        $username = get_post('username');
        $password = get_post('password');
        $password_confirm = get_post('password_confirm');
        $email = get_post('email', '');

        if (empty($username) || empty($password)) {
            json_error('Vui lòng nhập đầy đủ thông tin');
        }

        // Validate email nếu có nhập
        if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            json_error('Email không hợp lệ');
        }

        if (strlen($username) < 3 || strlen($username) > 50) {
            json_error('Tên đăng nhập phải từ 3-50 ký tự');
        }

        if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            json_error('Tên đăng nhập chỉ được chứa chữ cái, số và dấu gạch dưới');
        }

        if (strlen($password) < 6) {
            json_error('Mật khẩu phải ít nhất 6 ký tự');
        }

        if ($password !== $password_confirm) {
            json_error('Mật khẩu xác nhận không khớp');
        }

        $result = auth_register($username, $password, $email);
        if ($result['success']) {
            // Tự động login sau đăng ký
            auth_login($username, $password);
            $redirect = '?page=client.dashboard';
            if (!empty($_COOKIE['rf_redirect_after_login'])) {
                $redirect = $_COOKIE['rf_redirect_after_login'];
                $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
                setcookie('rf_redirect_after_login', '', time() - 86400, '/', '', $secure, true);
            }
            json_success(['redirect' => $redirect], 'Đăng ký thành công');
        } else {
            json_error($result['error']);
        }
        break;

    case 'logout':
        auth_logout();
        json_success(['redirect' => '?page=login']);
        break;

    default:
        json_error('Hành động không hợp lệ');
}
