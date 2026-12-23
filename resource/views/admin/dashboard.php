<?php
/**
 * Admin Dashboard Tenant - Tổng quan thống kê (dữ liệu local)
 */
require_once __DIR__ . '/../../../libs/db.php';

$total_users = db_fetch_one("SELECT COUNT(*) as cnt FROM users WHERE role = 'user'")['cnt'] ?? 0;
$total_devices = db_fetch_one("SELECT COUNT(*) as cnt FROM tenant_devices WHERE status = 'active'")['cnt'] ?? 0;
$total_links = db_fetch_one("SELECT COUNT(*) as cnt FROM purchase_links WHERE status = 1")['cnt'] ?? 0;
$unassigned = db_fetch_one("SELECT COUNT(*) as cnt FROM tenant_devices WHERE local_user_id = 0 AND status = 'active'")['cnt'] ?? 0;
?>

<h4 class="mb-4">Tổng quan</h4>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card border-primary">
            <div class="card-body text-center">
                <i class="bi bi-people fs-1 text-primary"></i>
                <h3 class="mt-2"><?php echo $total_users; ?></h3>
                <p class="text-muted mb-0">Người dùng</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-success">
            <div class="card-body text-center">
                <i class="bi bi-phone fs-1 text-success"></i>
                <h3 class="mt-2"><?php echo $total_devices; ?></h3>
                <p class="text-muted mb-0">Thiết bị hoạt động</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-warning">
            <div class="card-body text-center">
                <i class="bi bi-inbox fs-1 text-warning"></i>
                <h3 class="mt-2"><?php echo $unassigned; ?></h3>
                <p class="text-muted mb-0">Thiết bị chưa gán</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-info">
            <div class="card-body text-center">
                <i class="bi bi-link-45deg fs-1 text-info"></i>
                <h3 class="mt-2"><?php echo $total_links; ?></h3>
                <p class="text-muted mb-0">Link mua máy</p>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-link-45deg"></i> Link mua máy đang hoạt động
            </div>
            <div class="card-body">
                <p class="mb-0">Tổng: <strong><?php echo $total_links; ?></strong> link</p>
                <a href="?page=admin.links" class="btn btn-sm btn-outline-primary mt-2">Quản lý link</a>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-clock-history"></i> Hoạt động gần đây
            </div>
            <div class="card-body">
                <?php
                $recent = db_fetch_all("SELECT ph.*, u.username FROM purchase_history ph LEFT JOIN users u ON ph.user_id = u.id ORDER BY ph.created_at DESC LIMIT 5");
                if (empty($recent)): ?>
                    <p class="text-muted mb-0">Chưa có hoạt động nào</p>
                <?php else: ?>
                    <ul class="list-unstyled mb-0">
                        <?php foreach ($recent as $item): ?>
                            <li class="mb-2">
                                <small class="text-muted"><?php echo time_ago($item['created_at']); ?></small> -
                                <strong><?php echo sanitize($item['username'] ?? 'N/A'); ?></strong>
                                <?php if ($item['status'] === 'success'): ?>
                                    <span class="badge bg-success">Mua thành công</span>
                                <?php elseif ($item['status'] === 'failed'): ?>
                                    <span class="badge bg-danger">Thất bại</span>
                                <?php else: ?>
                                    <span class="badge bg-warning">Đang xử lý</span>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
