<?php
/**
 * Key đổi máy - tenant tự quản lý trong DB local.
 * Master chỉ cấp quyền chức năng cho license (features.change_key).
 */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/master_client.php';

// Tự tạo bảng khi dùng lần đầu → web con cũ không phải chạy migration
function change_keys_ensure_schema() {
    static $done = false;
    if ($done) return;
    db_execute("CREATE TABLE IF NOT EXISTS change_keys (
        id INT AUTO_INCREMENT PRIMARY KEY,
        code VARCHAR(40) NOT NULL UNIQUE,
        max_uses INT NOT NULL DEFAULT 1,
        used_count INT NOT NULL DEFAULT 0,
        created_at DATETIME
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    db_execute("CREATE TABLE IF NOT EXISTS tenant_settings (
        name VARCHAR(50) PRIMARY KEY,
        value VARCHAR(255) NOT NULL DEFAULT ''
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $done = true;
}

/** Công tắc bật/tắt yêu cầu key. */
function change_key_enabled() {
    change_keys_ensure_schema();
    $row = db_fetch_one("SELECT value FROM tenant_settings WHERE name = 'change_key_required'");
    return ($row['value'] ?? '') === '1';
}

/** Trừ 1 lượt; UPDATE có điều kiện nên 2 request cùng lúc không dùng quá số lần. */
function change_key_consume($code) {
    change_keys_ensure_schema();
    return db_execute(
        "UPDATE change_keys SET used_count = used_count + 1 WHERE code = ? AND used_count < max_uses",
        [trim((string)$code)], 's'
    ) === 1;
}

/** Hoàn lượt khi đổi máy thất bại. */
function change_key_refund($code) {
    db_execute(
        "UPDATE change_keys SET used_count = used_count - 1 WHERE code = ? AND used_count > 0",
        [trim((string)$code)], 's'
    );
}

/** Gọi devices.change, kiểm + trừ key nếu license có quyền và tenant đang bật. */
function change_device_with_key($payload) {
    $useKey = false;
    if (change_key_enabled()) {
        $lic = MasterClient::call('license.status');
        // Không kiểm được quyền thì chặn, không cho đổi chùa
        if (!($lic['success'] ?? false)) json_error($lic['error'] ?? 'Không kết nối được master');
        $useKey = !empty($lic['features']['change_key']);
    }

    $key = get_post('change_key');
    if ($useKey && !change_key_consume($key)) json_error('Key đổi máy không đúng hoặc đã hết lượt');

    $res = MasterClient::call('devices.change', $payload, 'POST');
    // ponytail: master timeout nhưng RF đã đổi xong thì vẫn hoàn lượt; cần chặt hơn thì đối chiếu last_change_at
    if ($useKey && !($res['success'] ?? false)) change_key_refund($key);
    return $res;
}
