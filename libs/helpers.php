<?php
/**
 * Utility / Helper functions
 */

function json_response($data) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function json_success($data = [], $msg = '') {
    $resp = ['success' => true];
    if ($msg) $resp['message'] = $msg;
    json_response(array_merge($resp, $data));
}

function json_error($msg, $extra = []) {
    json_response(array_merge(['success' => false, 'error' => $msg], $extra));
}

function generate_token($length = 32) {
    return bin2hex(random_bytes($length));
}

function sanitize($value) {
    return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
}

function get_post($key, $default = '') {
    return isset($_POST[$key]) ? trim($_POST[$key]) : $default;
}

function get_get($key, $default = '') {
    return isset($_GET[$key]) ? trim($_GET[$key]) : $default;
}

function now() {
    return date('Y-m-d H:i:s');
}

function time_ago($datetime) {
    $time = strtotime($datetime);
    $diff = time() - $time;

    if ($diff < 60) return 'Vừa xong';
    if ($diff < 3600) return floor($diff / 60) . ' phút trước';
    if ($diff < 86400) return floor($diff / 3600) . ' giờ trước';
    if ($diff < 2592000) return floor($diff / 86400) . ' ngày trước';
    return date('d/m/Y H:i', $time);
}

function format_money($amount_cents, $currency = 'USD') {
    return number_format($amount_cents / 100, 2) . ' ' . $currency;
}

function redirect($url) {
    header('Location: ' . $url);
    exit;
}

function is_ajax() {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
        && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

/**
 * CSRF token - dùng cookie riêng (không phụ thuộc session)
 * Token được tạo 1 lần và lưu trong cookie, gửi kèm mỗi request để verify.
 */
function csrf_token() {
    $cookie_name = 'rf_csrf_token';

    if (!empty($_COOKIE[$cookie_name]) && preg_match('/^[a-f0-9]{32}$/', $_COOKIE[$cookie_name])) {
        return $_COOKIE[$cookie_name];
    }

    // Tạo token mới
    $token = bin2hex(random_bytes(16));
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    setcookie($cookie_name, $token, time() + 86400 * 7, '/', '', $secure, false); // httponly=false để JS đọc được

    // Set vào $_COOKIE cho request hiện tại
    $_COOKIE[$cookie_name] = $token;

    return $token;
}

function csrf_verify() {
    $token = get_post('_token', get_get('_token', ''));
    $cookie_token = isset($_COOKIE['rf_csrf_token']) ? $_COOKIE['rf_csrf_token'] : '';

    if (empty($token) || empty($cookie_token) || $token !== $cookie_token) {
        json_error('Token không hợp lệ, vui lòng tải lại trang');
    }
}

function paginate($total, $per_page = 20, $current_page = 1) {
    $total_pages = max(1, ceil($total / $per_page));
    $current_page = max(1, min($current_page, $total_pages));
    $offset = ($current_page - 1) * $per_page;

    return [
        'total' => $total,
        'per_page' => $per_page,
        'current_page' => $current_page,
        'total_pages' => $total_pages,
        'offset' => $offset,
    ];
}
