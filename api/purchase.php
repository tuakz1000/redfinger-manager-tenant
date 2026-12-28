<?php
/**
 * API Purchase Tenant - Xử lý mua máy qua link (giao diện như web gốc).
 * Xử lý cốt lõi: tenant kiểm link nội bộ → gọi devices.provision đến master
 * → master mua máy bằng account RF của tenant và cấp device_ref về.
 */

require_once __DIR__ . '/../libs/auth.php';
require_once __DIR__ . '/../libs/helpers.php';
require_once __DIR__ . '/../libs/db.php';
require_once __DIR__ . '/../libs/master_client.php';
require_once __DIR__ . '/../libs/device_sync.php';

auth_require_login();

$user_id = auth_get_user_id();
$action = isset($_REQUEST['action']) ? $_REQUEST['action'] : '';

/** Master đã bật chức năng gia hạn cho license này chưa (chỉ để ẩn/hiện UI; master vẫn tự kiểm khi gọi). */
function purchase_renew_enabled() {
    static $on = null;
    if ($on === null) {
        $lic = MasterClient::call('license.status');
        $on = !empty($lic['features']['renew']);
    }
    return $on;
}

/** Máy của user cùng gói với link — ứng viên gia hạn. Master sẽ kiểm lại gói thực tế trên RF. */
function purchase_renewables($user_id, $link) {
    $pads = db_fetch_all(
        "SELECT id, device_ref, pad_name, grant_expire FROM tenant_devices
         WHERE local_user_id = ? AND status = 'active' AND classify_value = ? ORDER BY id DESC",
        [$user_id, $link['classify_value']], 'is'
    );
    $out = [];
    foreach ($pads as $p) {
        $out[] = [
            'id' => intval($p['id']),
            'padCode' => $p['device_ref'],
            'padName' => $p['pad_name'],
            'expireTime' => $p['grant_expire'] ? strtotime($p['grant_expire']) * 1000 : 0,
        ];
    }
    return $out;
}

/** Bản cũ chưa có request_id (idempotency khi retry master timeout). */
function purchase_ensure_schema() {
    static $done = false;
    if ($done) return;
    if (!db_fetch_one("SHOW COLUMNS FROM purchase_history LIKE 'request_id'")) {
        db_execute("ALTER TABLE purchase_history ADD COLUMN request_id VARCHAR(64) DEFAULT ''");
    }
    $done = true;
}

switch ($action) {
    case 'check':
        // Kiểm tra link hợp lệ + lấy options mua máy từ master
        $token = isset($_REQUEST['token']) ? trim($_REQUEST['token']) : '';
        if (empty($token)) json_error('Token không hợp lệ');

        $link = db_fetch_one("SELECT * FROM purchase_links WHERE token = ? AND status = 1", [$token]);
        if (!$link) json_error('Link không tồn tại hoặc đã bị vô hiệu hóa');

        if (!empty($link['expires_at']) && strtotime($link['expires_at']) < time()) {
            json_error('Link đã hết hạn');
        }

        if ($link['used_count'] >= $link['max_uses']) {
            json_error('Link đã hết lượt sử dụng');
        }

        // Lấy options (server, android version) từ master theo gói của link
        $res = MasterClient::call('devices.goods_options', [
            'classify_value' => $link['classify_value'],
        ]);
        if (!($res['success'] ?? false)) {
            json_error('Không thể lấy tùy chọn thiết bị: ' . ($res['error'] ?? ''));
        }

        json_success([
            'romVersions' => $res['romVersions'] ?? [],
            'idcCodes' => $res['idcCodes'] ?? [],
            'combos' => $res['combos'] ?? [],
            'price' => $link['price'],
            'goods_name' => $link['goods_name'],
            'renewables' => purchase_renew_enabled() ? purchase_renewables($user_id, $link) : [],
            'renew_enabled' => purchase_renew_enabled(),
        ]);
        break;

    case 'buy':
        csrf_verify();
        purchase_ensure_schema();
        $token = get_post('token');
        $idc_code = get_post('idc_code');
        $rom_version = get_post('rom_version');
        $grantee_account = get_post('grantee_account');

        if (empty($token) || empty($idc_code) || empty($rom_version) || empty($grantee_account)) {
            json_error('Vui lòng nhập đầy đủ thông tin');
        }

        $link = db_fetch_one("SELECT * FROM purchase_links WHERE token = ? AND status = 1", [$token]);
        if (!$link) json_error('Link không tồn tại hoặc đã bị vô hiệu hóa');

        if (!empty($link['expires_at']) && strtotime($link['expires_at']) < time()) {
            json_error('Link đã hết hạn');
        }

        // Khóa theo user+link: 2 request song song (double-click) không cùng lọt qua check bên dưới
        $got = db_fetch_one("SELECT GET_LOCK(?, 20) AS l", ['buy_' . $user_id . '_' . $link['id']], 's');
        if (empty($got['l'])) json_error('Đang xử lý yêu cầu mua khác, vui lòng thử lại sau ít giây');

        // Chống mua trùng trên cùng link
        $existingPurchase = db_fetch_one(
            "SELECT id, status, request_id, order_ref FROM purchase_history
             WHERE user_id = ? AND link_id = ? AND status IN ('pending','pending_device','success')
             ORDER BY id DESC LIMIT 1",
            [$user_id, $link['id']], 'ii'
        );

        if ($existingPurchase && !($existingPurchase['status'] === 'pending' && $existingPurchase['request_id'] !== '')) {
            json_error('Bạn đã mua trên link này rồi. Vui lòng chờ thiết bị được phân phối.');
        }

        if ($existingPurchase) {
            // Retry sau lỗi timeout: dùng lại đúng request_id, master trả đơn cũ nếu đã mua
            $history_id = intval($existingPurchase['id']);
            $request_id = $existingPurchase['request_id'];
        } else {
            // Atomic reserve: tăng used_count, chỉ thành công nếu chưa vượt max_uses
            $reserved = db_execute(
                "UPDATE purchase_links SET used_count = used_count + 1 WHERE token = ? AND status = 1 AND used_count < max_uses",
                [$token], 's'
            );
            if (!$reserved) {
                json_error('Link không hợp lệ, đã hết lượt sử dụng, hoặc đã hết hạn');
            }

            $link = db_fetch_one("SELECT * FROM purchase_links WHERE token = ?", [$token]);
            if (!$link) json_error('Link không tồn tại');

            $request_id = 'buy-' . bin2hex(random_bytes(12));
            $history_id = db_insert(
                "INSERT INTO purchase_history (user_id, link_id, grantee_account, request_id, status, created_at) VALUES (?, ?, ?, ?, 'pending', ?)",
                [$user_id, $link['id'], $grantee_account, $request_id, now()],
                'iisss'
            );
        }

        // === Xử lý cốt lõi: gọi master provision ===
        $res = MasterClient::call('devices.provision', [
            'grantee_account' => $grantee_account,
            'idc_code' => $idc_code,
            'rom_version' => $rom_version,
            'classify_value' => $link['classify_value'],
            'goods_id' => $link['goods_id'],
            'request_id' => $request_id,
        ], 'POST');

        if (!($res['success'] ?? false)) {
            $err = $res['error'] ?? 'Unknown error';
            // Lỗi kết nối (timeout mất response): master CÓ THỂ đã mua → giữ pending + giữ lượt,
            // user bấm lại sẽ gửi cùng request_id và master trả đơn cũ, không mua lần 2.
            if (strpos($err, 'Lỗi kết nối master') === 0) {
                db_execute("UPDATE purchase_history SET error_msg = ? WHERE id = ?", [$err, $history_id], 'si');
                json_error('Mất kết nối master, đơn có thể đã được tạo. Vui lòng bấm mua lại để kiểm tra (không bị tính 2 lần).');
            }
            // Rollback link + đánh dấu failed
            db_execute("UPDATE purchase_links SET used_count = used_count - 1 WHERE id = ?", [$link['id']], 'i');
            db_execute(
                "UPDATE purchase_history SET status = 'failed', error_msg = ? WHERE id = ?",
                [$err, $history_id], 'si'
            );
            json_error('Mua máy thất bại: ' . $err);
        }

        db_execute(
            "UPDATE purchase_history SET status = 'pending_device', order_ref = ?, error_msg = NULL WHERE id = ?",
            [$res['order_id'] ?? '', $history_id], 'si'
        );

        json_success([
            'order_id' => $res['order_id'] ?? '',
            'status' => 'pending_device',
        ], 'Đã đặt mua thành công! Thiết bị sẽ được phân phối và ủy quyền tự động trong vài phút.');
        break;

    case 'buy_renew':
        // Chức năng nâng cao: master kiểm license (feature_renew) + máy thuộc tenant + gói/giá thực tế trên RF.
        csrf_verify();
        $token = get_post('token');
        $device_id = intval(get_post('device_id'));
        if (empty($token) || !$device_id) json_error('Vui lòng chọn thiết bị cần gia hạn');

        $link = db_fetch_one("SELECT * FROM purchase_links WHERE token = ? AND status = 1", [$token]);
        if (!$link) json_error('Link không tồn tại hoặc đã bị vô hiệu hóa');
        if (!empty($link['expires_at']) && strtotime($link['expires_at']) < time()) json_error('Link đã hết hạn');

        $device = db_fetch_one(
            "SELECT * FROM tenant_devices WHERE id = ? AND local_user_id = ? AND status = 'active' AND classify_value = ?",
            [$device_id, $user_id, $link['classify_value']], 'iis'
        );
        if (!$device) json_error('Thiết bị không hợp lệ hoặc không cùng gói với link');

        // Chọn gói gia hạn: ưu tiên trùng goodsId của link, không có thì khớp số ngày.
        $opt = MasterClient::call('devices.renew_options', ['device_ref' => $device['device_ref']], 'POST');
        if (!($opt['success'] ?? false)) json_error($opt['error'] ?? 'Không thể lấy gói gia hạn');
        $days = (int)$link['days'];
        $match = null;
        foreach (($opt['goods'] ?? []) as $g) {
            if ((string)$g['goodsId'] === (string)$link['goods_id']) { $match = $g; break; }
        }
        if (!$match) {
            foreach (($opt['goods'] ?? []) as $g) {
                if ((int)$g['days'] === $days || (int)$g['days'] === $days * 24 || (int)$g['hours'] === $days * 24) { $match = $g; break; }
            }
        }
        if (!$match) json_error('Không có gói gia hạn ' . $days . ' ngày cho máy ' . $device['device_ref']);

        $reserved = db_execute(
            "UPDATE purchase_links SET used_count = used_count + 1 WHERE token = ? AND status = 1 AND used_count < max_uses",
            [$token], 's'
        );
        if (!$reserved) json_error('Link đã hết lượt sử dụng');

        $history_id = db_insert(
            "INSERT INTO purchase_history (user_id, link_id, device_ref, status, error_msg, created_at) VALUES (?, ?, ?, 'pending', 'renew', ?)",
            [$user_id, $link['id'], $device['device_ref'], now()],
            'iiss'
        );

        // max_price = giá link: master từ chối nếu giá gia hạn RF cao hơn (máy đã đổi gói).
        $res = MasterClient::call('devices.renew', [
            'device_ref' => $device['device_ref'],
            'goods_id' => $match['goodsId'],
            'max_price' => (int)$link['price'],
        ], 'POST');

        if (!($res['success'] ?? false)) {
            $err = $res['error'] ?? 'Unknown error';
            db_execute("UPDATE purchase_history SET status = 'failed', error_msg = ? WHERE id = ?", ['renew: ' . $err, $history_id], 'si');
            // Lỗi mạng hoặc không rõ đã trừ ví: giữ lượt dùng, không cho thử lại ngay.
            $uncertain = strpos($err, 'KHÔNG thử lại') !== false || strpos($err, 'Lỗi kết nối master') === 0;
            if (!$uncertain) {
                db_execute("UPDATE purchase_links SET used_count = used_count - 1 WHERE id = ?", [$link['id']], 'i');
            }
            json_error('Gia hạn thất bại: ' . $err);
        }

        db_execute(
            "UPDATE purchase_history SET status = 'success', order_ref = ?, error_msg = 'renew' WHERE id = ?",
            [$res['order_id'] ?? '', $history_id], 'si'
        );
        json_success([
            'order_id' => $res['order_id'] ?? '',
            'pad_code' => $device['device_ref'],
            'days' => (int)($res['days'] ?? $days),
        ], 'Gia hạn thành công');
        break;

    case 'check_status':
        // Polling: kiểm tra đơn mua gần nhất của user với link này
        $token = isset($_REQUEST['token']) ? trim($_REQUEST['token']) : '';
        if (empty($token)) json_error('Token không hợp lệ');

        $link = db_fetch_one("SELECT id FROM purchase_links WHERE token = ?", [$token]);
        if (!$link) json_error('Link không tồn tại');

        $purchase = db_fetch_one(
            "SELECT * FROM purchase_history WHERE user_id = ? AND link_id = ? ORDER BY id DESC LIMIT 1",
            [$user_id, $link['id']], 'ii'
        );
        if (!$purchase) json_error('Không tìm thấy đơn mua');

        // Đơn 'pending' do timeout kết nối master: tra lại master theo request_id (idempotent)
        // → nếu master đã mua thì lấy order_id và chuyển pending_device; chưa mua thì trả lượt link.
        if ($purchase['status'] === 'pending' && !empty($purchase['request_id'])) {
            $r = MasterClient::call('devices.provision', ['request_id' => $purchase['request_id']], 'POST');
            if ($r['success'] ?? false) {
                db_execute(
                    "UPDATE purchase_history SET status = 'pending_device', order_ref = ?, error_msg = NULL WHERE id = ?",
                    [$r['order_id'] ?? '', $purchase['id']], 'si'
                );
                $purchase = db_fetch_one("SELECT * FROM purchase_history WHERE id = ?", [$purchase['id']], 'i') ?: $purchase;
            } elseif (strpos($r['error'] ?? '', 'Không tìm thấy đơn trước đó') !== false) {
                db_execute("UPDATE purchase_history SET status = 'failed', error_msg = 'provision_not_created' WHERE id = ?", [$purchase['id']], 'i');
                db_execute("UPDATE purchase_links SET used_count = used_count - 1 WHERE id = ? AND used_count > 0", [$purchase['link_id']], 'i');
                $purchase['status'] = 'failed';
            }
        }

        // Còn chờ máy → kéo master để gán máy ngay khi master cấp xong
        if ($purchase['status'] === 'pending_device') {
            $remote = MasterClient::call('devices.list');
            if ($remote['success'] ?? false) {
                tenant_sync_devices_from_master($remote, $user_id);
                $purchase = db_fetch_one("SELECT * FROM purchase_history WHERE id = ?", [$purchase['id']], 'i') ?: $purchase;
            }
        }

        // Timeout 10 phút
        if ($purchase['status'] === 'pending_device' && (time() - strtotime($purchase['created_at']) > 600)) {
            db_execute("UPDATE purchase_history SET status = 'failed', error_msg = 'timeout' WHERE id = ?", [$purchase['id']], 'i');
            json_success(['status' => 'failed', 'pad_code' => '', 'message' => 'Quá thời gian chờ phân phối thiết bị. Vui lòng liên hệ quản trị.']);
        }

        json_success([
            'status' => $purchase['status'],
            'pad_code' => $purchase['device_ref'] ?? '',
            'message' => $purchase['status'] === 'pending_device' ? 'Đang chờ phân phối thiết bị...' : '',
        ]);
        break;

    default:
        json_error('Hành động không hợp lệ');
}
