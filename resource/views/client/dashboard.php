<?php
/**
 * Client Dashboard - Trang chủ
 */
require_once __DIR__ . '/../../../libs/db.php';

$user_id = auth_get_user_id();
$total_devices = db_fetch_one("SELECT COUNT(*) as cnt FROM tenant_devices WHERE local_user_id = ? AND status = 'active'", [$user_id], 'i')['cnt'] ?? 0;
$expiring_soon = db_fetch_one("SELECT COUNT(*) as cnt FROM tenant_devices WHERE local_user_id = ? AND status = 'active' AND grant_expire IS NOT NULL AND grant_expire < DATE_ADD(NOW(), INTERVAL 2 DAY)", [$user_id], 'i')['cnt'] ?? 0;
?>

<h4 class="mb-4">Xin chào, <?php $u = auth_user(); echo sanitize($u ? $u['username'] : ''); ?>!</h4>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-primary">
            <div class="card-body text-center">
                <i class="bi bi-phone fs-1 text-primary"></i>
                <h3 class="mt-2"><?php echo $total_devices; ?></h3>
                <p class="text-muted mb-0">Thiết bị đang sử dụng</p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-warning">
            <div class="card-body text-center">
                <i class="bi bi-exclamation-triangle fs-1 text-warning"></i>
                <h3 class="mt-2"><?php echo $expiring_soon; ?></h3>
                <p class="text-muted mb-0">Sắp hết hạn (2 ngày)</p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-info">
            <div class="card-body text-center">
                <i class="bi bi-arrow-left-right fs-1 text-info"></i>
                <?php
                $transfers = db_fetch_one("SELECT COUNT(*) as cnt FROM device_transfers WHERE from_user_id = ? OR to_user_id = ?", [$user_id, $user_id], 'ii')['cnt'] ?? 0;
                ?>
                <h3 class="mt-2"><?php echo $transfers; ?></h3>
                <p class="text-muted mb-0">Lượt chuyển giao</p>
            </div>
        </div>
    </div>
</div>

<!-- Danh sách thiết bị nhanh -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-phone"></i> Thiết bị của tôi</span>
        <a href="?page=client.devices" class="btn btn-sm btn-outline-primary">Xem tất cả</a>
    </div>
    <div class="card-body">
        <?php
        $devices = db_fetch_all(
            "SELECT * FROM tenant_devices WHERE local_user_id = ? AND status = 'active' ORDER BY grant_expire ASC LIMIT 5",
            [$user_id], 'i'
        );
        if (empty($devices)): ?>
            <p class="text-muted mb-0">Bạn chưa có thiết bị nào.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>Pad Code</th>
                            <th>Gói</th>
                            <th>Server</th>
                            <th>Android</th>
                            <th>Hạn ủy quyền</th>
                            <th>Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($devices as $d): ?>
                            <tr>
                                <td><code><?php echo sanitize($d['device_ref']); ?></code></td>
                                <td><?php echo sanitize($d['classify_name'] ?: $d['classify_value']); ?></td>
                                <td><?php echo sanitize($d['idc_code']); ?></td>
                                <td><?php echo sanitize($d['rom_version']); ?></td>
                                <td>
                                    <?php if ($d['grant_expire']): ?>
                                        <?php
                                        $expire = strtotime($d['grant_expire']);
                                        $remaining = $expire - time();
                                        if ($remaining <= 0): ?>
                                            <span class="text-danger">Đã hết hạn</span>
                                        <?php elseif ($remaining < 172800): ?>
                                            <span class="text-warning"><?php echo date('d/m/Y H:i', $expire); ?></span>
                                        <?php else: ?>
                                            <?php echo date('d/m/Y H:i', $expire); ?>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge bg-success">Hoạt động</span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
