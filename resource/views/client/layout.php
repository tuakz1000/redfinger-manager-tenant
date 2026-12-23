<?php
/**
 * Client Layout - Header + Content
 */
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý thiết bị - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="resource/css/common.css">
    <link rel="stylesheet" href="resource/css/client.css">
</head>
<body class="bg-light">
<!-- Navbar -->
<nav class="navbar navbar-expand-md navbar-dark bg-primary shadow-sm">
    <div class="container">
        <a class="navbar-brand" href="?page=client.dashboard">
            <i class="bi bi-cloud"></i> <?php echo SITE_NAME; ?>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#client-nav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="client-nav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link <?php echo $view === 'dashboard' ? 'active' : ''; ?>" href="?page=client.dashboard">
                        <i class="bi bi-house"></i> Trang chủ
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $view === 'devices' ? 'active' : ''; ?>" href="?page=client.devices">
                        <i class="bi bi-phone"></i> Thiết bị của tôi
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $view === 'transfer' ? 'active' : ''; ?>" href="?page=client.transfer">
                        <i class="bi bi-arrow-left-right"></i> Chuyển giao
                    </a>
                </li>
            </ul>
            <ul class="navbar-nav">
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle"></i> <?php $u = auth_user(); echo sanitize($u ? $u['username'] : ''); ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#modal-change-my-pass"><i class="bi bi-key"></i> Đổi mật khẩu</a></li>
                        <?php if ($u && $u['role'] === 'admin'): ?>
                        <li><a class="dropdown-item" href="?page=admin.dashboard"><i class="bi bi-gear"></i> Admin Panel</a></li>
                        <?php endif; ?>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="?page=logout"><i class="bi bi-box-arrow-right"></i> Đăng xuất</a></li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- Content -->
<div class="container py-4">
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.0/dist/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="resource/js/common.js?v=2"></script>
    <script src="resource/js/client.js?v=2"></script>
    <?php include __DIR__ . '/' . $view . '.php'; ?>
</div>

<!-- Modal đổi mật khẩu -->
<div class="modal fade" id="modal-change-my-pass" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Đổi mật khẩu</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="my-pass-alert"></div>
                <div class="mb-3">
                    <label class="form-label">Mật khẩu hiện tại</label>
                    <input type="password" class="form-control" id="mp-current">
                </div>
                <div class="mb-3">
                    <label class="form-label">Mật khẩu mới</label>
                    <input type="password" class="form-control" id="mp-new" minlength="6">
                </div>
                <div class="mb-3">
                    <label class="form-label">Xác nhận mật khẩu mới</label>
                    <input type="password" class="form-control" id="mp-confirm" minlength="6">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="button" class="btn btn-primary" id="btn-change-my-pass">Lưu</button>
            </div>
        </div>
    </div>
</div>

<script>
var csrfToken = '<?php echo csrf_token(); ?>';

$('#btn-change-my-pass').on('click', function() {
    var current = $('#mp-current').val();
    var newPass = $('#mp-new').val();
    var confirm = $('#mp-confirm').val();

    if (!current || !newPass) { $('#my-pass-alert').html('<div class="alert alert-danger">Vui lòng nhập đầy đủ</div>'); return; }
    if (newPass.length < 6) { $('#my-pass-alert').html('<div class="alert alert-danger">Mật khẩu mới phải ít nhất 6 ký tự</div>'); return; }
    if (newPass !== confirm) { $('#my-pass-alert').html('<div class="alert alert-danger">Xác nhận mật khẩu không khớp</div>'); return; }

    $.post('ajaxs/client/profile.php', {action: 'change_password', current_password: current, new_password: newPass, _token: csrfToken}, function(res) {
        if (res.success) {
            $('#my-pass-alert').html('<div class="alert alert-success">Đổi mật khẩu thành công</div>');
            $('#mp-current, #mp-new, #mp-confirm').val('');
        } else {
            $('#my-pass-alert').html('<div class="alert alert-danger">' + res.error + '</div>');
        }
    });
});
</script>
</body>
</html>
