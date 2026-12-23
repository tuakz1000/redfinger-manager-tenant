<?php
/**
 * AJAX Admin Tenant - Quản lý link mua máy (giống web gốc).
 * Thông tin gói/máy lấy qua Master API; link lưu trong DB tenant.
 */

require_once __DIR__ . '/../../libs/auth.php';
require_once __DIR__ . '/../../libs/helpers.php';
require_once __DIR__ . '/../../libs/db.php';
require_once __DIR__ . '/../../libs/master_client.php';

auth_require_admin();

$action = isset($_REQUEST['action']) ? $_REQUEST['action'] : '';

switch ($action) {
    case 'list':
        $links = db_fetch_all("SELECT * FROM purchase_links ORDER BY id DESC");
        json_success(['links' => $links]);
        break;

    case 'get_classifies':
        // Lấy danh sách gói từ master (proxy qua account RF của tenant)
        $res = MasterClient::call('devices.classifies');
        if (!($res['success'] ?? false)) {
            json_error($res['error'] ?? 'Không thể lấy danh sách gói từ master');
        }
        json_success(['classifies' => $res['classifies'] ?? []]);
        break;

    case 'get_goods':
        $classify_value = isset($_REQUEST['classify_value']) ? trim($_REQUEST['classify_value']) : '';
        if (empty($classify_value)) json_error('Chưa chọn gói');

        $res = MasterClient::call('devices.goods', ['classify_value' => $classify_value]);
        if (!($res['success'] ?? false)) {
            json_error($res['error'] ?? 'Không thể lấy danh sách gói từ master');
        }
        json_success(['goods' => $res['goods'] ?? []]);
        break;

    case 'create':
        csrf_verify();
        $classify_value = get_post('classify_value');
        $classify_name = get_post('classify_name');
        $goods_id = get_post('goods_id');
        $goods_name = get_post('goods_name');
        $days = intval(get_post('days', '7'));
        $price = intval(get_post('price', '0'));
        $max_uses = intval(get_post('max_uses', '1'));
        $expire_days = intval(get_post('expire_days', '7'));

        if (empty($classify_value) || empty($goods_id)) {
            json_error('Vui lòng chọn gói và thời gian');
        }

        $token = generate_token(16);
        $expires_at = date('Y-m-d H:i:s', strtotime("+{$expire_days} days"));

        $id = db_insert(
            "INSERT INTO purchase_links (token, classify_value, classify_name, goods_id, goods_name, days, price, max_uses, used_count, status, created_by, created_at, expires_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, 1, ?, ?, ?)",
            [$token, $classify_value, $classify_name, $goods_id, $goods_name, $days, $price, $max_uses, auth_get_user_id(), now(), $expires_at],
            'sssssiiiiss'
        );

        if ($id) {
            $link = SITE_URL . '/index.php?page=purchase&token=' . $token;
            json_success(['link_id' => $id, 'token' => $token, 'link' => $link], 'Tạo link thành công');
        } else {
            json_error('Tạo link thất bại: ' . db_last_error());
        }
        break;

    case 'create_bulk':
        csrf_verify();
        $classify_value = get_post('classify_value');
        $classify_name = get_post('classify_name');
        $goods_id = get_post('goods_id');
        $goods_name = get_post('goods_name');
        $days = intval(get_post('days', '7'));
        $price = intval(get_post('price', '0'));
        $max_uses = intval(get_post('max_uses', '1'));
        $expire_days = intval(get_post('expire_days', '7'));
        $quantity = intval(get_post('quantity', '1'));

        if (empty($classify_value) || empty($goods_id)) {
            json_error('Vui lòng chọn gói và thời gian');
        }

        if ($quantity < 1) $quantity = 1;
        if ($quantity > 50) $quantity = 50;

        $expires_at = date('Y-m-d H:i:s', strtotime("+{$expire_days} days"));
        $created_tokens = [];

        for ($i = 0; $i < $quantity; $i++) {
            $token = generate_token(16);
            $id = db_insert(
                "INSERT INTO purchase_links (token, classify_value, classify_name, goods_id, goods_name, days, price, max_uses, used_count, status, created_by, created_at, expires_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, 1, ?, ?, ?)",
                [$token, $classify_value, $classify_name, $goods_id, $goods_name, $days, $price, $max_uses, auth_get_user_id(), now(), $expires_at],
                'sssssiiiiss'
            );
            if ($id) {
                $created_tokens[] = $token;
            }
        }

        if (count($created_tokens) > 0) {
            json_success(['links' => $created_tokens, 'count' => count($created_tokens)], 'Đã tạo ' . count($created_tokens) . ' link');
        } else {
            json_error('Tạo link thất bại: ' . db_last_error());
        }
        break;

    case 'delete':
        csrf_verify();
        $link_id = intval(get_post('link_id'));
        if (!$link_id) json_error('ID không hợp lệ');

        $affected = db_execute("DELETE FROM purchase_links WHERE id = ?", [$link_id], 'i');
        if ($affected) {
            json_success([], 'Đã xóa link');
        } else {
            json_error('Xóa thất bại');
        }
        break;

    default:
        json_error('Hành động không hợp lệ');
}
