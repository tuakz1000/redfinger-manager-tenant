<?php
/**
 * AJAX Admin Tenant - Quản lý thiết bị (tenant_devices local)
 * Các thao tác RF (đổi máy, đổi ủy quyền, revoke) đi qua Master API.
 */

require_once __DIR__ . '/../../libs/auth.php';
require_once __DIR__ . '/../../libs/helpers.php';
require_once __DIR__ . '/../../libs/db.php';
require_once __DIR__ . '/../../libs/master_client.php';
require_once __DIR__ . '/../../libs/device_sync.php';

auth_require_admin();

$action = isset($_REQUEST['action']) ? $_REQUEST['action'] : '';

switch ($action) {
    case 'list':
        $search = isset($_REQUEST['search']) ? trim($_REQUEST['search']) : '';
        $status = isset($_REQUEST['status']) ? trim($_REQUEST['status']) : '';

        // Đồng bộ từ master trước khi hiển thị (upsert + gán máy mới cho người mua + purge)
        $remote = MasterClient::call('devices.list');
        if ($remote['success'] ?? false) {
            tenant_sync_devices_from_master($remote);
        }

        $sql = "SELECT d.*, u.username
                FROM tenant_devices d
                LEFT JOIN users u ON d.local_user_id = u.id
                WHERE 1=1";
        $params = [];
        $types = '';

        if (!empty($search)) {
            $sql .= " AND (d.device_ref LIKE ? OR u.username LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
            $types .= 'ss';
        }
        if (!empty($status)) {
            $sql .= " AND d.status = ?";
            $params[] = $status;
            $types .= 's';
        }

        $sql .= " ORDER BY d.id DESC LIMIT 100";
        $devices = db_fetch_all($sql, $params, $types);
        json_success(['devices' => $devices]);
        break;

    case 'assign':
        csrf_verify();
        $device_id = intval(get_post('device_id'));
        $username = get_post('username');

        if (!$device_id) json_error('ID thiết bị không hợp lệ');
        if (empty($username)) json_error('Vui lòng nhập tên đăng nhập');

        $device = db_fetch_one("SELECT * FROM tenant_devices WHERE id = ?", [$device_id], 'i');
        if (!$device) json_error('Thiết bị không tồn tại');

        $user = db_fetch_one("SELECT id, username FROM users WHERE username = ?", [$username], 's');
        if (!$user) json_error('Không tìm thấy user: ' . $username);

        db_execute("UPDATE tenant_devices SET local_user_id = ? WHERE id = ?", [$user['id'], $device_id], 'ii');
        json_success([], 'Đã gán thiết bị cho ' . $user['username']);
        break;

    case 'unassign':
        csrf_verify();
        $device_id = intval(get_post('device_id'));
        if (!$device_id) json_error('ID thiết bị không hợp lệ');

        db_execute("UPDATE tenant_devices SET local_user_id = 0 WHERE id = ?", [$device_id], 'i');
        json_success([], 'Đã hủy gán thiết bị');
        break;

    case 'revoke':
        csrf_verify();
        $device_id = intval(get_post('device_id'));
        $device = db_fetch_one("SELECT * FROM tenant_devices WHERE id = ?", [$device_id], 'i');
        if (!$device) json_error('Thiết bị không tồn tại');

        $res = MasterClient::call('devices.revoke', ['device_ref' => $device['device_ref']], 'POST');
        if ($res['success'] ?? false) {
            db_execute("UPDATE tenant_devices SET grant_expire = NULL WHERE id = ?", [$device_id], 'i');
            json_success([], 'Đã thu hồi ủy quyền');
        } else {
            json_error($res['error'] ?? 'Thu hồi thất bại');
        }
        break;

    case 'regrant':
        csrf_verify();
        $device_id = intval(get_post('device_id'));
        $device = db_fetch_one("SELECT * FROM tenant_devices WHERE id = ?", [$device_id], 'i');
        if (!$device) json_error('Thiết bị không tồn tại');

        $grantee = trim($device['pad_name'] ?? '');
        if (empty($grantee)) json_error('Thiết bị chưa được ủy quyền cho ID RF nào');

        $res = MasterClient::call('devices.regrant', [
            'device_ref' => $device['device_ref'],
            'grantee_account' => $grantee,
        ], 'POST');

        if ($res['success'] ?? false) {
            json_success([], 'Đã ủy quyền lại');
        } else {
            json_error($res['error'] ?? 'Ủy quyền lại thất bại');
        }
        break;

    case 'rename':
        csrf_verify();
        $device_id = intval(get_post('device_id'));
        $new_name = trim(get_post('new_name', ''));
        if (!$device_id || empty($new_name)) json_error('Vui lòng nhập ID tài khoản RF');

        $device = db_fetch_one("SELECT * FROM tenant_devices WHERE id = ?", [$device_id], 'i');
        if (!$device) json_error('Thiết bị không tồn tại');

        $res = MasterClient::call('devices.regrant', [
            'device_ref' => $device['device_ref'],
            'grantee_account' => $new_name,
        ], 'POST');

        if ($res['success'] ?? false) {
            db_execute("UPDATE tenant_devices SET pad_name = ? WHERE id = ?", [$new_name, $device_id], 'si');
            json_success([], 'Đã đổi tên và ủy quyền lại');
        } else {
            json_error($res['error'] ?? 'Đổi tên thất bại');
        }
        break;

    default:
        json_error('Hành động không hợp lệ');
}
