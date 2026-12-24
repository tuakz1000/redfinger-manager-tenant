<?php
/**
 * AJAX Admin Tenant - Proxy (gửi lên master; master kiểm IP VN + lưu bảng proxies)
 */

require_once __DIR__ . '/../../libs/auth.php';
require_once __DIR__ . '/../../libs/helpers.php';
require_once __DIR__ . '/../../libs/master_client.php';

auth_require_admin();

$action = $_REQUEST['action'] ?? '';
switch ($action) {
    case 'list':
        $res = MasterClient::call('proxies.list');
        break;
    case 'add':
        csrf_verify();
        $res = MasterClient::call('proxies.add', ['proxies' => get_post('proxies')], 'POST');
        break;
    case 'remove':
        csrf_verify();
        $res = MasterClient::call('proxies.remove', ['id' => intval(get_post('id'))], 'POST');
        break;
    default:
        json_error('Hành động không hợp lệ');
}

if (!($res['success'] ?? false)) json_error($res['error'] ?? 'Lỗi master');
json_success(['proxies' => $res['proxies'] ?? []], $res['message'] ?? '');
