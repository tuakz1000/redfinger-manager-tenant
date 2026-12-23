<?php
/**
 * Admin Tenant - Quản lý tài khoản RedFinger (proxy qua Master API)
 * Tenant thêm/xóa account RF như bản gốc; master lưu giữ mật khẩu/session,
 * tenant chỉ thấy email + balance + số thiết bị.
 */
require_once __DIR__ . '/../../../libs/auth.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0">Tài khoản RedFinger</h4>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modal-add-account">
        <i class="bi bi-plus-lg"></i> Thêm tài khoản
    </button>
</div>

<div class="alert alert-info small">
    <i class="bi bi-info-circle"></i> Tài khoản RF được lưu giữ trên máy chủ trung tâm (master) —
    mật khẩu không nằm trên trang này. Việc đồng bộ thiết bị/số dư diễn ra tự động.
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Email</th>
                        <th>Số dư</th>
                        <th>Số thiết bị</th>
                        <th>Trạng thái</th>
                        <th>Đăng nhập lần cuối</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody id="accounts-tbody">
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal thêm tài khoản -->
<div class="modal fade" id="modal-add-account" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Thêm tài khoản RedFinger</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="add-account-alert"></div>
                <div class="mb-3">
                    <label class="form-label">Email đăng nhập</label>
                    <input type="email" class="form-control" id="aa-email" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Mật khẩu</label>
                    <input type="text" class="form-control" id="aa-password" required>
                </div>
                <p class="text-muted small">Máy chủ trung tâm sẽ thử đăng nhập để xác minh tài khoản trước khi thêm.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="button" class="btn btn-primary" id="btn-add-account">
                    <i class="bi bi-plus-lg"></i> Thêm
                </button>
            </div>
        </div>
    </div>
</div>

<script>
$(function() {
    loadAccounts();
});

function loadAccounts() {
    $.get('ajaxs/admin/accounts.php', {action: 'list', _token: csrfToken}, function(res) {
        if (!res.success) { showNotify(res.error, 'Lỗi'); return; }
        var html = '';
        res.accounts.forEach(function(a) {
            var statusBadge = a.status == 1
                ? '<span class="badge bg-success">Hoạt động</span>'
                : '<span class="badge bg-danger">Lỗi</span>';
            html += '<tr>' +
                '<td>' + esc(a.id) + '</td>' +
                '<td>' + esc(a.email) + '</td>' +
                '<td>' + (a.balance / 100).toFixed(2) + ' USD</td>' +
                '<td>' + esc(a.total_devices) + '</td>' +
                '<td>' + statusBadge + '</td>' +
                '<td>' + esc(a.last_login || '-') + '</td>' +
                '<td>' +
                    '<button class="btn btn-sm btn-outline-danger" onclick="removeAccount(' + a.id + ')"><i class="bi bi-trash"></i></button>' +
                '</td>' +
            '</tr>';
        });
        $('#accounts-tbody').html(html || '<tr><td colspan="7" class="text-center text-muted">Chưa có tài khoản nào</td></tr>');
    });
}

$('#btn-add-account').on('click', function() {
    var btn = $(this);
    var email = $('#aa-email').val().trim();
    var password = $('#aa-password').val().trim();

    if (!email || !password) {
        $('#add-account-alert').html('<div class="alert alert-danger">Vui lòng nhập đầy đủ thông tin</div>');
        return;
    }

    btn.prop('disabled', true).html('<i class="bi bi-hourglass-split"></i> Đang kiểm tra...');
    $('#add-account-alert').html('');

    $.post('ajaxs/admin/accounts.php', {action: 'add', email: email, password: password, _token: csrfToken}, function(res) {
        if (res.success) {
            $('#add-account-alert').html('<div class="alert alert-success">Thêm thành công! Số dư: ' + (res.balance / 100).toFixed(2) + ' USD</div>');
            $('#aa-email').val('');
            $('#aa-password').val('');
            loadAccounts();
            setTimeout(function() {
                bootstrap.Modal.getInstance(document.getElementById('modal-add-account')).hide();
            }, 1500);
        } else {
            $('#add-account-alert').html('<div class="alert alert-danger">' + res.error + '</div>');
        }
        btn.prop('disabled', false).html('<i class="bi bi-plus-lg"></i> Thêm');
    }).fail(function() {
        $('#add-account-alert').html('<div class="alert alert-danger">Lỗi kết nối server</div>');
        btn.prop('disabled', false).html('<i class="bi bi-plus-lg"></i> Thêm');
    });
});

function removeAccount(id) {
    showConfirm('Xóa tài khoản này? Không thể hoàn tác.', function() {
        $.post('ajaxs/admin/accounts.php', {action: 'remove', account_id: id, _token: csrfToken}, function(res) {
            if (res.success) loadAccounts();
            else showNotify(res.error, 'Lỗi');
        });
    }, 'Xóa tài khoản');
}
</script>
