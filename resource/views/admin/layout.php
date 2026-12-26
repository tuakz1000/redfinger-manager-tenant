<?php
/**
 * Admin Layout - Sidebar + Header + Content
 */
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="resource/css/common.css">
    <link rel="stylesheet" href="resource/css/admin.css">
</head>
<body>
<div class="d-flex">
    <!-- Sidebar -->
    <nav class="sidebar bg-dark text-white" id="sidebar">
        <div class="sidebar-header p-3 border-bottom border-secondary">
            <h5 class="mb-0"><i class="bi bi-cloud"></i> <?php echo SITE_NAME; ?></h5>
            <small class="text-muted">Admin Panel</small>
        </div>
        <ul class="nav flex-column p-2">
            <li class="nav-item">
                <a class="nav-link text-white <?php echo $view === 'dashboard' ? 'active' : ''; ?>" href="?page=admin.dashboard">
                    <i class="bi bi-speedometer2"></i> Tổng quan
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white <?php echo $view === 'users' ? 'active' : ''; ?>" href="?page=admin.users">
                    <i class="bi bi-people"></i> Quản lý User
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white <?php echo $view === 'accounts' ? 'active' : ''; ?>" href="?page=admin.accounts">
                    <i class="bi bi-person-badge"></i> Tài khoản RF
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white <?php echo $view === 'links' ? 'active' : ''; ?>" href="?page=admin.links">
                    <i class="bi bi-link-45deg"></i> Link mua máy
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white <?php echo $view === 'changekeys' ? 'active' : ''; ?>" href="?page=admin.changekeys">
                    <i class="bi bi-key"></i> Quản lý key đổi máy
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white <?php echo $view === 'devices' ? 'active' : ''; ?>" href="?page=admin.devices">
                    <i class="bi bi-phone"></i> Thiết bị
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white <?php echo $view === 'proxies' ? 'active' : ''; ?>" href="?page=admin.proxies">
                    <i class="bi bi-hdd-network"></i> Proxy
                </a>
            </li>
            <li class="nav-item mt-3 border-top border-secondary pt-2">
                <a class="nav-link text-white" href="?page=logout">
                    <i class="bi bi-box-arrow-right"></i> Đăng xuất
                </a>
            </li>
        </ul>
    </nav>

    <!-- Main content -->
    <div class="main-content flex-grow-1">
        <!-- Top bar -->
        <nav class="navbar navbar-light bg-white shadow-sm px-4">
            <button class="btn btn-sm btn-outline-secondary d-md-none" id="toggle-sidebar">
                <i class="bi bi-list"></i>
            </button>
            <div class="d-flex align-items-center gap-3">
                <a href="?page=client.dashboard" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-house"></i> Trang Client
                </a>
                <span class="navbar-text">
                    <i class="bi bi-person-circle"></i> <?php $u = auth_user(); echo sanitize($u ? $u['username'] : ''); ?>
                </span>
            </div>
        </nav>

        <!-- Page content -->
        <div class="p-4">
            <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.0/dist/jquery.min.js"></script>
            <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
            <script src="resource/js/common.js?v=2"></script>
            <script>var csrfToken = '<?php echo csrf_token(); ?>';</script>
            <script src="resource/js/admin.js?v=2"></script>
            <?php include __DIR__ . '/' . $view . '.php'; ?>
        </div>
    </div>
</div>
</body>
</html>
