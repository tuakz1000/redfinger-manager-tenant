<?php
/**
 * AJAX Admin Tenant - Key đổi máy (lưu trong DB tenant; cần license được cấp quyền)
 */

require_once __DIR__ . '/../../libs/auth.php';
require_once __DIR__ . '/../../libs/helpers.php';
require_once __DIR__ . '/../../libs/change_keys.php';

auth_require_admin();

$lic = MasterClient::call('license.status');
if (!($lic['success'] ?? false)) json_error($lic['error'] ?? 'Lỗi master');
if (empty($lic['features']['change_key'])) {
    json_error('Giấy phép chưa được kích hoạt chức năng key đổi máy. Liên hệ webmaster.');
}
change_keys_ensure_schema();

$action = $_REQUEST['action'] ?? '';
switch ($action) {
    case 'list':
        json_success([
            'required' => change_key_enabled(),
            // ponytail: 1000 key mới nhất, thêm phân trang khi cần
            'keys' => db_fetch_all("SELECT * FROM change_keys ORDER BY id DESC LIMIT 1000"),
        ]);
        break;

    case 'create':
        csrf_verify();
        $qty = max(1, min(1000, intval(get_post('quantity', '1'))));
        $maxUses = max(1, min(100000, intval(get_post('max_uses', '1'))));
        $codes = [];
        $params = [];
        for ($i = 0; $i < $qty; $i++) {
            $codes[] = $code = 'DM-' . strtoupper(bin2hex(random_bytes(8)));
            array_push($params, $code, $maxUses, now());
        }
        $rows = implode(',', array_fill(0, $qty, '(?, ?, ?)'));
        $ok = db_execute("INSERT INTO change_keys (code, max_uses, created_at) VALUES $rows", $params, str_repeat('sis', $qty));
        if ($ok !== $qty) json_error('Tạo key thất bại');
        json_success(['codes' => $codes], "Đã tạo $qty key");
        break;

    case 'delete':
        csrf_verify();
        db_execute("DELETE FROM change_keys WHERE id = ?", [intval(get_post('id'))], 'i');
        json_success([], 'Đã xóa key');
        break;

    case 'toggle':
        csrf_verify();
        $on = get_post('required') === '1' ? '1' : '0';
        $ok = db_execute(
            "INSERT INTO tenant_settings (name, value) VALUES ('change_key_required', ?) ON DUPLICATE KEY UPDATE value = VALUES(value)",
            [$on], 's'
        );
        if ($ok === false) json_error('Lưu cài đặt thất bại');
        json_success([], $on === '1' ? 'Đã bật yêu cầu key' : 'Đã tắt yêu cầu key');
        break;

    default:
        json_error('Hành động không hợp lệ');
}
