<?php
/**
 * AJAX Admin Tenant - Quản lý tài khoản RF (proxy qua Master API)
 * Tenant thao tác thêm/xóa account RF như bản gốc, nhưng master mới là
 * nơi lưu giữ email/password/session - tenant chỉ thấy email + balance.
 */

require_once __DIR__ . '/../../libs/auth.php';
require_once __DIR__ . '/../../libs/helpers.php';
require_once __DIR__ . '/../../libs/db.php';
require_once __DIR__ . '/../../libs/master_client.php';

auth_require_admin();

$action = isset($_REQUEST['action']) ? $_REQUEST['action'] : '';

switch ($action) {
    case 'list':
        $res = MasterClient::call('accounts.list');
        if (!($res['success'] ?? false)) json_error($res['error'] ?? 'Lỗi master');
        json_success(['accounts' => $res['accounts'] ?? []]);
        break;

    case 'add':
        csrf_verify();
        $email = get_post('email');
        $password = get_post('password');

        if (empty($email) || empty($password)) {
            json_error('Vui lòng nhập đầy đủ thông tin');
        }

        $res = MasterClient::call('accounts.add', [
            'email' => $email,
            'password' => $password,
        ], 'POST');

        if ($res['success'] ?? false) {
            json_success([
                'account_id' => $res['account_id'] ?? 0,
                'balance' => $res['balance'] ?? 0,
                'total_devices' => $res['total_devices'] ?? 0,
            ], $res['message'] ?? 'Thêm tài khoản thành công');
        } else {
            json_error($res['error'] ?? 'Thêm tài khoản thất bại');
        }
        break;

    case 'remove':
        csrf_verify();
        $account_id = intval(get_post('account_id'));
        if (!$account_id) json_error('ID không hợp lệ');

        $res = MasterClient::call('accounts.remove', ['account_id' => $account_id], 'POST');
        if ($res['success'] ?? false) {
            // Dọn bản sao thiết bị local theo device_ref master trả về.
            $refs = $res['device_refs'] ?? [];
            foreach ($refs as $ref) {
                if ($ref === '') continue;
                db_execute("DELETE FROM tenant_devices WHERE device_ref = ?", [$ref], 's');
            }
            json_success(['removed_devices' => count($refs)], $res['message'] ?? 'Đã xóa tài khoản');
        } else {
            json_error($res['error'] ?? 'Xóa thất bại');
        }
        break;

    default:
        json_error('Hành động không hợp lệ');
}
