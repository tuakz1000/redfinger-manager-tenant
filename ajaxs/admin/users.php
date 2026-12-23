<?php
/**
 * AJAX Admin Tenant - Quản lý Users (local)
 */

require_once __DIR__ . '/../../libs/auth.php';
require_once __DIR__ . '/../../libs/helpers.php';
require_once __DIR__ . '/../../libs/db.php';

auth_require_admin();

$action = isset($_REQUEST['action']) ? $_REQUEST['action'] : '';

switch ($action) {
    case 'list':
        $users = db_fetch_all(
            "SELECT u.*, (SELECT COUNT(*) FROM tenant_devices d WHERE d.local_user_id = u.id AND d.status = 'active') as device_count
             FROM users u ORDER BY u.id DESC"
        );
        json_success(['users' => $users]);
        break;

    case 'change_password':
        csrf_verify();
        $user_id = intval(get_post('user_id'));
        $new_password = get_post('new_password');

        if (!$user_id || strlen($new_password) < 6) {
            json_error('Mật khẩu phải ít nhất 6 ký tự');
        }

        $result = auth_change_password($user_id, $new_password);
        if ($result !== false) {
            json_success([], 'Đổi mật khẩu thành công');
        } else {
            json_error('Đổi mật khẩu thất bại');
        }
        break;

    case 'toggle_status':
        csrf_verify();
        $user_id = intval(get_post('user_id'));
        $status = intval(get_post('status'));

        if (!$user_id) json_error('User ID không hợp lệ');
        if ($user_id == auth_get_user_id()) {
            json_error('Không thể khóa tài khoản của chính bạn');
        }

        $affected = db_execute(
            "UPDATE users SET status = ?, updated_at = ? WHERE id = ?",
            [$status, now(), $user_id], 'isi'
        );
        if ($affected !== false) {
            json_success([], $status ? 'Đã mở khóa' : 'Đã khóa tài khoản');
        } else {
            json_error('Thao tác thất bại');
        }
        break;

    case 'user_devices':
        $user_id = intval(isset($_REQUEST['user_id']) ? $_REQUEST['user_id'] : 0);
        if (!$user_id) json_error('User ID không hợp lệ');

        // Thiết bị đã gán
        $devices = db_fetch_all(
            "SELECT * FROM tenant_devices WHERE local_user_id = ? ORDER BY id DESC",
            [$user_id], 'i'
        );

        // Thiết bị chưa gán (kho chung của tenant)
        $unassigned = db_fetch_all(
            "SELECT * FROM tenant_devices WHERE local_user_id = 0 AND status = 'active' ORDER BY id DESC"
        );

        json_success(['devices' => $devices, 'unassigned' => $unassigned]);
        break;

    case 'assign_device':
        csrf_verify();
        $user_id = intval(get_post('user_id'));
        $device_id = intval(get_post('device_id'));

        if (!$user_id || !$device_id) json_error('Thông tin không hợp lệ');

        $user = db_fetch_one("SELECT id, username FROM users WHERE id = ?", [$user_id], 'i');
        if (!$user) json_error('User không tồn tại');

        $device = db_fetch_one("SELECT id, device_ref FROM tenant_devices WHERE id = ?", [$device_id], 'i');
        if (!$device) json_error('Thiết bị không tồn tại');

        db_execute(
            "UPDATE tenant_devices SET local_user_id = ? WHERE id = ?",
            [$user_id, $device_id], 'ii'
        );

        db_insert(
            "INSERT INTO activity_log (user_id, action, detail, created_at) VALUES (?, 'assign_device', ?, ?)",
            [$user_id, 'device_ref=' . $device['device_ref'], now()], 'iss'
        );

        json_success([], 'Đã gán thiết bị cho ' . $user['username']);
        break;

    case 'unassign_device':
        csrf_verify();
        $device_id = intval(get_post('device_id'));
        if (!$device_id) json_error('ID không hợp lệ');

        db_execute("UPDATE tenant_devices SET local_user_id = 0 WHERE id = ?", [$device_id], 'i');
        json_success([], 'Đã hủy gán thiết bị');
        break;

    case 'set_role':
        csrf_verify();
        $user_id = intval(get_post('user_id'));
        $role = get_post('role');

        if (!$user_id) json_error('User ID không hợp lệ');
        if (!in_array($role, ['admin', 'user'])) json_error('Role không hợp lệ');
        if ($user_id == auth_get_user_id()) {
            json_error('Không thể thay đổi role của chính bạn');
        }

        $affected = db_execute(
            "UPDATE users SET role = ?, updated_at = ? WHERE id = ?",
            [$role, now(), $user_id], 'ssi'
        );
        if ($affected !== false) {
            json_success([], 'Đã cập nhật role thành ' . $role);
        } else {
            json_error('Thao tác thất bại');
        }
        break;

    default:
        json_error('Hành động không hợp lệ');
}
