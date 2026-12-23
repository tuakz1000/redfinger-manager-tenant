<?php
/**
 * Đồng bộ tenant_devices từ kết quả MasterClient::call('devices.list').
 * Master là nguồn chuẩn: upsert mọi máy master trả về, purge máy không còn.
 * Đơn mua đang chờ có order_id khớp máy master trả về → gán máy cho user đã mua.
 */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

function tenant_devices_ensure_schema() {
    static $done = false;
    if ($done) return;
    // Bản cũ chưa có user_pad_id (khóa ổn định giống bảng devices gốc) → tự thêm
    if (!db_fetch_one("SHOW COLUMNS FROM tenant_devices LIKE 'user_pad_id'")) {
        db_execute("ALTER TABLE tenant_devices ADD COLUMN user_pad_id INT DEFAULT 0 AFTER device_ref, ADD INDEX idx_user_pad_id (user_pad_id)");
    }
    $done = true;
}

function tenant_sync_devices_from_master($remote, $only_user_id = null) {
    tenant_devices_ensure_schema();
    $remoteDevices = [];
    foreach (($remote['devices'] ?? []) as $rd) {
        if (empty($rd['device_ref'])) continue;
        $remoteDevices[$rd['device_ref']] = $rd;
    }

    $byOrder = [];
    foreach ($remoteDevices as $ref => $rd) {
        $upid = intval($rd['user_pad_id'] ?? 0);
        // Giống cron gốc: khớp theo user_pad_id trước (ổn định khi đổi/nâng cấp máy đổi pad_code),
        // rồi mới tới pad_code.
        $existing = $upid > 0
            ? db_fetch_one("SELECT id, device_ref FROM tenant_devices WHERE user_pad_id = ?", [$upid], 'i')
            : null;
        if (!$existing) {
            $existing = db_fetch_one("SELECT id, device_ref FROM tenant_devices WHERE device_ref = ?", [$ref], 's');
        }
        if (!$existing && $upid <= 0 && !empty($rd['pad_name']) && !preg_match('/^(VIP|KVIP|SVIP|XVIP|V8|BASIC|GVIP|X10|S10|K10|V10|S8|V6)-\d+$/i', trim($rd['pad_name']))) {
            // Máy đã đổi pad_code từ trước khi có cột user_pad_id → kế thừa theo pad_name (ID RF user được share)
            $cand = db_fetch_one(
                "SELECT id, device_ref FROM tenant_devices WHERE pad_name = ? AND device_ref <> ?
                 ORDER BY (status = 'active') DESC, id DESC LIMIT 1",
                [trim($rd['pad_name']), $ref], 'ss'
            );
            if ($cand && !isset($remoteDevices[$cand['device_ref']])) $existing = $cand;
        }
        if ($existing) {
            db_execute(
                "UPDATE tenant_devices SET user_pad_id = ?, device_ref = ?, pad_name = ?, classify_value = ?, classify_name = ?, rom_version = ?, idc_code = ?, grant_expire = ?, status = ? WHERE id = ?",
                [$upid, $ref, $rd['pad_name'], $rd['classify_value'], $rd['classify_name'], $rd['rom_version'],
                 $rd['idc_code'], $rd['grant_expire'], $rd['status'], $existing['id']],
                'issssssssi'
            );
        } else {
            db_insert(
                "INSERT INTO tenant_devices (device_ref, user_pad_id, local_user_id, pad_name, classify_value, classify_name, rom_version, idc_code, grant_expire, status, created_at)
                 VALUES (?, ?, 0, ?, ?, ?, ?, ?, ?, ?, ?)",
                [$ref, $upid, $rd['pad_name'], $rd['classify_value'], $rd['classify_name'],
                 $rd['rom_version'], $rd['idc_code'], $rd['grant_expire'], $rd['status'], now()],
                'sissssssss'
            );
        }
        $orderId = trim((string)($rd['order_id'] ?? ''));
        if ($orderId !== '') $byOrder[$orderId] = $ref;
    }

    // Đơn đang chờ có order_id khớp máy master đã cấp → gán cho user đã mua
    // (chỉ gán máy còn trống, không giật máy đã gán/chuyển cho người khác)
    if (!empty($byOrder)) {
        $pending = db_fetch_all(
            "SELECT id, user_id, order_ref FROM purchase_history
             WHERE order_ref <> '' AND (status = 'pending_device' OR (status = 'failed' AND error_msg = 'timeout'))
             ORDER BY id ASC",
            [], ''
        );
        foreach ($pending as $p) {
            $ref = $byOrder[$p['order_ref']] ?? null;
            if ($ref === null) continue;
            $dev = db_fetch_one("SELECT id, local_user_id FROM tenant_devices WHERE device_ref = ?", [$ref], 's');
            // Chỉ gán máy còn trống (không giật máy đã gán/chuyển cho người khác)
            if (!$dev || intval($dev['local_user_id']) !== 0) continue;
            db_execute(
                "UPDATE tenant_devices SET local_user_id = ?, purchased_at = ? WHERE id = ?",
                [intval($p['user_id']), now(), $dev['id']], 'isi'
            );
            db_execute(
                "UPDATE purchase_history SET device_ref = ?, status = 'success' WHERE id = ?",
                [$ref, $p['id']], 'si'
            );
        }
    }
    // Máy đã bị xóa trên master → xóa bản sao local (kể cả khi danh sách master rỗng)
    $sql = "SELECT id, device_ref FROM tenant_devices";
    $params = [];
    $types = '';
    if ($only_user_id !== null) {
        $sql .= " WHERE local_user_id = ?";
        $params = [intval($only_user_id)];
        $types = 'i';
    }
    foreach (db_fetch_all($sql, $params, $types) as $ld) {
        if (!isset($remoteDevices[$ld['device_ref']])) {
            db_execute("DELETE FROM tenant_devices WHERE id = ?", [$ld['id']], 'i');
        }
    }
}
