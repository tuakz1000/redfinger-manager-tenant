<?php
/**
 * AJAX Client Tenant - Quản lý thiết bị (qua Master API)
 * Giao diện giữ nguyên; data-source thay bằng tenant_devices local + Master API.
 */

require_once __DIR__ . '/../../libs/auth.php';
require_once __DIR__ . '/../../libs/helpers.php';
require_once __DIR__ . '/../../libs/db.php';
require_once __DIR__ . '/../../libs/master_client.php';
require_once __DIR__ . '/../../libs/device_sync.php';
require_once __DIR__ . '/../../libs/change_keys.php';

auth_require_login();

$user_id = auth_get_user_id();
$action = isset($_REQUEST['action']) ? $_REQUEST['action'] : '';

switch ($action) {
    case 'list':
        // Danh sách thiết bị local của user
        $devices = db_fetch_all(
            "SELECT * FROM tenant_devices WHERE local_user_id = ? ORDER BY id DESC",
            [$user_id], 'i'
        );

        // Đồng bộ từ master: cập nhật trạng thái, gán máy vừa mua cho user, purge máy đã xóa
        $remote = MasterClient::call('devices.list');
        if ($remote['success'] ?? false) {
            tenant_sync_devices_from_master($remote, $user_id);
            $devices = db_fetch_all(
                "SELECT * FROM tenant_devices WHERE local_user_id = ? ORDER BY id DESC",
                [$user_id], 'i'
            );
        }

        // Chức năng nâng cao do master bật theo license (mặc định tắt → UI không hiện)
        $lic = MasterClient::call('license.status');
        $features = ($lic['success'] ?? false) ? ($lic['features'] ?? []) : [];
        $features['change_key_required'] = !empty($features['change_key']) && change_key_enabled();

        json_success(['devices' => $devices, 'features' => $features]);
        break;

    case 'get_change_options':
        $device_id = intval(isset($_REQUEST['device_id']) ? $_REQUEST['device_id'] : 0);
        $device = db_fetch_one(
            "SELECT * FROM tenant_devices WHERE id = ? AND local_user_id = ?",
            [$device_id, $user_id], 'ii'
        );
        if (!$device) json_error('Thiết bị không tồn tại hoặc không thuộc bạn');

        $res = MasterClient::call('devices.change_options', [
            'device_ref' => $device['device_ref'],
            'classify_value' => $device['classify_value'],
        ], 'POST');

        if (!($res['success'] ?? false)) json_error($res['error'] ?? 'Lỗi master');
        json_success([
            'romVersions' => $res['romVersions'] ?? [],
            'idcCodes' => $res['idcCodes'] ?? [],
            'combos' => $res['combos'] ?? [],
        ]);
        break;

    case 'change_device':
        csrf_verify();
        $device_id = intval(get_post('device_id'));
        $idc_code = get_post('idc_code');
        $rom_version = get_post('rom_version');
        $lossless = get_post('lossless', '');

        if (!$device_id || empty($idc_code) || empty($rom_version)) {
            json_error('Vui lòng chọn đầy đủ thông tin');
        }

        $device = db_fetch_one(
            "SELECT * FROM tenant_devices WHERE id = ? AND local_user_id = ? AND status = 'active'",
            [$device_id, $user_id], 'ii'
        );
        if (!$device) json_error('Thiết bị không tồn tại hoặc không thuộc bạn');

        $res = change_device_with_key([
            'device_ref' => $device['device_ref'],
            'idc_code' => $idc_code,
            'rom_version' => $rom_version,
            'lossless' => $lossless,
        ]);

        if ($res['success'] ?? false) {
            db_execute(
                "UPDATE tenant_devices SET idc_code = ?, rom_version = ?, last_change_at = ? WHERE id = ?",
                [$idc_code, $rom_version, now(), $device_id], 'sssi'
            );
            json_success([], 'Đổi thiết bị thành công');
        } else {
            json_error($res['error'] ?? 'Đổi thiết bị thất bại');
        }
        break;

    case 'change_device_lossless':
        csrf_verify();
        $device_id = intval(get_post('device_id'));
        if (!$device_id) json_error('ID thiết bị không hợp lệ');

        $device = db_fetch_one(
            "SELECT * FROM tenant_devices WHERE id = ? AND local_user_id = ? AND status = 'active'",
            [$device_id, $user_id], 'ii'
        );
        if (!$device) json_error('Thiết bị không tồn tại hoặc không thuộc bạn');

        $res = change_device_with_key([
            'device_ref' => $device['device_ref'],
            'idc_code' => $device['idc_code'],
            'rom_version' => $device['rom_version'],
            'lossless' => '1',
        ]);

        if ($res['success'] ?? false) {
            json_success([], 'Đổi thiết bị lossless thành công');
        } else {
            json_error($res['error'] ?? 'Đổi thiết bị lossless thất bại');
        }
        break;

    // ===== Nâng cấp gói (chức năng nâng cao — master kiểm license mỗi lần gọi) =====
    case 'get_upgrade_targets':
    case 'get_upgrade_combos':
    case 'preview_upgrade':
    case 'upgrade':
        $isPost = in_array($action, ['preview_upgrade', 'upgrade'], true);
        if ($isPost) csrf_verify();
        $src = $isPost ? $_POST : $_GET;

        $device = db_fetch_one(
            "SELECT * FROM tenant_devices WHERE id = ? AND local_user_id = ? AND status = 'active'",
            [intval($src['device_id'] ?? 0), $user_id], 'ii'
        );
        if (!$device) json_error('Thiết bị không tồn tại hoặc không thuộc bạn');

        $map = [
            'get_upgrade_targets' => 'devices.upgrade_targets',
            'get_upgrade_combos' => 'devices.upgrade_combos',
            'preview_upgrade' => 'devices.upgrade_preview',
            'upgrade' => 'devices.upgrade',
        ];
        $payload = ['device_ref' => $device['device_ref']];
        foreach (['target_value', 'target_id', 'rom_version', 'idc_code'] as $k) {
            if (isset($src[$k])) $payload[$k] = trim($src[$k]);
        }
        $res = MasterClient::call($map[$action], $payload, $isPost ? 'POST' : 'GET');
        if (!($res['success'] ?? false)) json_error($res['error'] ?? 'Lỗi master');
        unset($res['success']);
        $msg = $res['message'] ?? '';
        unset($res['message']);
        json_success($res, $msg);
        break;

    case 'change_grant':
        csrf_verify();
        $device_id = intval(get_post('device_id'));
        $new_grantee = trim(get_post('grantee_account', ''));

        if (!$device_id || empty($new_grantee)) {
            json_error('Vui lòng nhập ID tài khoản RF');
        }

        $device = db_fetch_one(
            "SELECT * FROM tenant_devices WHERE id = ? AND local_user_id = ? AND status = 'active'",
            [$device_id, $user_id], 'ii'
        );
        if (!$device) json_error('Thiết bị không tồn tại hoặc không thuộc bạn');

        $res = MasterClient::call('devices.regrant', [
            'device_ref' => $device['device_ref'],
            'grantee_account' => $new_grantee,
        ], 'POST');

        if ($res['success'] ?? false) {
            db_execute(
                "UPDATE tenant_devices SET pad_name = ? WHERE id = ?",
                [$new_grantee, $device_id], 'si'
            );
            json_success([], 'Cập nhật ủy quyền thành công');
        } else {
            json_error($res['error'] ?? 'Ủy quyền thất bại');
        }
        break;

    default:
        json_error('Hành động không hợp lệ');
}
