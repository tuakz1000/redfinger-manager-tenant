<?php
/**
 * Authentication - Cookie token based (không dùng session)
 * Mỗi lần login tạo token ngẫu nhiên, lưu vào DB và cookie.
 */

require_once __DIR__ . '/db.php';

/**
 * Tạo token mới, lưu vào DB và set cookie
 */
function auth_create_token($user_id) {
    $token = bin2hex(random_bytes(AUTH_TOKEN_LENGTH));
    $expires = date('Y-m-d H:i:s', time() + AUTH_COOKIE_LIFETIME);

    db_execute(
        "UPDATE users SET auth_token = ?, token_expires = ?, updated_at = ? WHERE id = ?",
        [$token, $expires, date('Y-m-d H:i:s'), $user_id],
        'sssi'
    );

    // Set cookie
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    setcookie(AUTH_COOKIE_NAME, $token, time() + AUTH_COOKIE_LIFETIME, '/', '', $secure, true);

    return $token;
}

/**
 * Xác thực token từ cookie, trả về user hoặc null
 */
function auth_validate_token() {
    if (empty($_COOKIE[AUTH_COOKIE_NAME])) {
        return null;
    }

    $token = $_COOKIE[AUTH_COOKIE_NAME];

    // Validate token format (64 hex chars)
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
        return null;
    }

    $user = db_fetch_one(
        "SELECT id, username, role, status, token_expires FROM users WHERE auth_token = ? AND status = 1",
        [$token]
    );

    if (!$user) {
        return null;
    }

    // Kiểm tra hết hạn
    if (!empty($user['token_expires']) && strtotime($user['token_expires']) < time()) {
        // Token hết hạn - xóa
        db_execute("UPDATE users SET auth_token = NULL, token_expires = NULL WHERE id = ?", [$user['id']], 'i');
        auth_clear_cookie();
        return null;
    }

    return $user;
}

/**
 * Xóa cookie auth
 */
function auth_clear_cookie() {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    setcookie(AUTH_COOKIE_NAME, '', time() - 86400, '/', '', $secure, true);
}

/**
 * Login - tạo token mới
 */
function auth_login($username, $password) {
    $user = db_fetch_one(
        "SELECT * FROM users WHERE username = ? AND status = 1",
        [$username]
    );

    if (!$user) {
        return ['success' => false, 'error' => 'Tài khoản không tồn tại hoặc đã bị khóa'];
    }

    if (!password_verify($password, $user['password'])) {
        return ['success' => false, 'error' => 'Mật khẩu không đúng'];
    }

    // Tạo token mới mỗi lần login
    auth_create_token($user['id']);

    return ['success' => true, 'user' => $user];
}

/**
 * Register
 */
function auth_register($username, $password, $email = '') {
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'error' => 'Email không hợp lệ'];
    }

    $existing = db_fetch_one("SELECT id FROM users WHERE username = ?", [$username]);
    if ($existing) {
        return ['success' => false, 'error' => 'Tên đăng nhập đã tồn tại'];
    }

    $hashed = password_hash($password, PASSWORD_DEFAULT);
    $now = date('Y-m-d H:i:s');

    $id = db_insert(
        "INSERT INTO users (username, password, email, role, status, created_at, updated_at) VALUES (?, ?, ?, 'user', 1, ?, ?)",
        [$username, $hashed, $email, $now, $now]
    );

    if (!$id) {
        return ['success' => false, 'error' => 'Đăng ký thất bại, vui lòng thử lại'];
    }

    return ['success' => true, 'user_id' => $id];
}

/**
 * Logout - xóa token trong DB và cookie
 */
function auth_logout() {
    $user = auth_validate_token();
    if ($user) {
        db_execute("UPDATE users SET auth_token = NULL, token_expires = NULL WHERE id = ?", [$user['id']], 'i');
    }
    auth_clear_cookie();
}

/**
 * Kiểm tra đã đăng nhập chưa
 */
function auth_check() {
    $user = auth_validate_token();
    return ($user !== null);
}

/**
 * Lấy thông tin user hiện tại
 */
function auth_user() {
    $user = auth_validate_token();
    if (!$user) return null;
    return [
        'id' => $user['id'],
        'username' => $user['username'],
        'role' => $user['role'],
    ];
}

/**
 * Kiểm tra có phải admin không
 */
function auth_is_admin() {
    $user = auth_validate_token();
    return ($user && $user['role'] === 'admin');
}

/**
 * Yêu cầu đăng nhập - redirect nếu chưa login
 */
function auth_require_login() {
    if (!auth_check()) {
        if (is_ajax_request()) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Chưa đăng nhập', 'redirect' => '?page=login']);
            exit;
        }
        header('Location: ?page=login');
        exit;
    }
}

/**
 * Yêu cầu quyền admin
 */
function auth_require_admin() {
    auth_require_login();
    if (!auth_is_admin()) {
        if (is_ajax_request()) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Không có quyền truy cập']);
            exit;
        }
        header('Location: ?page=login');
        exit;
    }
}

/**
 * Đổi mật khẩu
 */
function auth_change_password($user_id, $new_password) {
    $hashed = password_hash($new_password, PASSWORD_DEFAULT);
    $now = date('Y-m-d H:i:s');
    return db_execute(
        "UPDATE users SET password = ?, auth_token = NULL, token_expires = NULL, updated_at = ? WHERE id = ?",
        [$hashed, $now, $user_id],
        'ssi'
    );
}

/**
 * Lấy user_id hiện tại (dùng trong các file cần $_SESSION['user_id'] cũ)
 */
function auth_get_user_id() {
    $user = auth_validate_token();
    return $user ? $user['id'] : null;
}

/**
 * Helper: kiểm tra request có phải AJAX không
 */
function is_ajax_request() {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
        && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}
