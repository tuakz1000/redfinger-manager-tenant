<?php
/**
 * Tenant cron - Đồng bộ thiết bị từ Master vào tenant_devices.
 * Chạy 5 phút/lần (crontab trên máy tenant).
 * Máy mới khớp đơn mua → gán cho user đã mua; còn lại local_user_id = 0.
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../libs/db.php';
require_once __DIR__ . '/../libs/helpers.php';
require_once __DIR__ . '/../libs/master_client.php';
require_once __DIR__ . '/../libs/device_sync.php';

$remote = MasterClient::call('devices.list');
if (!($remote['success'] ?? false)) {
    die('[tenant sync] Master connect failed: ' . ($remote['error'] ?? '?') . "\n");
}

tenant_sync_devices_from_master($remote);
echo '[tenant sync] master devices=' . count($remote['devices'] ?? []) . "\n";
