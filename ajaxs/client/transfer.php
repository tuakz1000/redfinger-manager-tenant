<?php
/**
 * AJAX Client - Chuyển giao thiết bị (trong nội bộ tenant)
 */

require_once __DIR__ . '/../../libs/auth.php';
require_once __DIR__ . '/../../libs/helpers.php';
require_once __DIR__ . '/../../libs/db.php';

auth_require_login();

$user_id = auth_get_user_id();
$action = isset($_REQUEST['action']) ? $_REQUEST['action'] : '';

switch ($action) {
    case 'history':
        $transfers = db_fetch_all(
            "SELECT dt.*, d.device_ref,
                    uf.username as from_username,
                    ut.username as to_username
             FROM device_transfers dt
             LEFT JOIN tenant_devices d ON dt.device_id = d.id
             LEFT JOIN users uf ON dt.from_user_id = uf.id
             LEFT JOIN users ut ON dt.to_user_id = ut.id
             WHERE dt.from_user_id = ? OR dt.to_user_id = ?
             ORDER BY dt.transferred_at DESC LIMIT 50",
            [$user_id, $user_id], 'ii'
        );
        json_success(['transfers' => $transfers]);
        break;

    case 'transfer':
        csrf_verify();
        $device_id = intval(get_post('device_id'));
        $recipient = get_post('recipient');

        if (!$device_id || empty($recipient)) {
            json_error('Vui lòng chọn thiết bị và nhập tên người nhận');
        }

        // Kiểm tra thiết bị thuộc user
        $device = db_fetch_one(
            "SELECT * FROM tenant_devices WHERE id = ? AND local_user_id = ? AND status = 'active'",
            [$device_id, $user_id], 'ii'
        );
        if (!$device) json_error('Thiết bị không tồn tại hoặc không thuộc bạn');

        // Kiểm tra người nhận
        $to_user = db_fetch_one("SELECT id, username FROM users WHERE username = ? AND status = 1", [$recipient]);
        if (!$to_user) json_error('Người nhận không tồn tại hoặc đã bị khóa');

        if ($to_user['id'] == $user_id) {
            json_error('Không thể chuyển cho chính mình');
        }

        // Thực hiện chuyển giao
        db_execute(
            "UPDATE tenant_devices SET local_user_id = ? WHERE id = ?",
            [$to_user['id'], $device_id], 'ii'
        );

        // Ghi lịch sử
        db_insert(
            "INSERT INTO device_transfers (device_id, from_user_id, to_user_id, transferred_at) VALUES (?, ?, ?, ?)",
            [$device_id, $user_id, $to_user['id'], now()],
            'iiis'
        );

        json_success([], 'Chuyển giao thành công cho ' . sanitize($to_user['username']));
        break;

    default:
        json_error('Hành động không hợp lệ');
}
