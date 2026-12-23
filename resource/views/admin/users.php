<?php
/**
 * Admin - Quản lý User
 */
require_once __DIR__ . '/../../../libs/db.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0">Quản lý người dùng</h4>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover" id="users-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Tên đăng nhập</th>
                        <th>Email</th>
                        <th>Vai trò</th>
                        <th>Trạng thái</th>
                        <th>Thiết bị</th>
                        <th>Ngày tạo</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody id="users-tbody">
                    <!-- Load bằng AJAX -->
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal đổi mật khẩu -->
<div class="modal fade" id="modal-change-pass" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Đổi mật khẩu</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="cp-user-id">
                <p>Đổi mật khẩu cho: <strong id="cp-username"></strong></p>
                <div class="mb-3">
                    <label class="form-label">Mật khẩu mới</label>
                    <input type="password" class="form-control" id="cp-new-pass" minlength="6">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="button" class="btn btn-primary" id="btn-save-pass">Lưu</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal cấp/hủy thiết bị -->
<div class="modal fade" id="modal-grant-device" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Quản lý thiết bị - <span id="gd-username"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="gd-user-id">
                <div id="gd-devices-list">
                    <p class="text-muted">Đang tải...</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
            </div>
        </div>
    </div>
</div>

<script>
var csrfToken = '<?php echo csrf_token(); ?>';

$(function() {
    loadUsers();
});

function loadUsers() {
    $.get('ajaxs/admin/users.php', {action: 'list', _token: csrfToken}, function(res) {
        if (!res.success) { showNotify(res.error, 'Lỗi'); return; }
        var html = '';
        res.users.forEach(function(u) {
            var statusBadge = u.status == 1
                ? '<span class="badge bg-success">Hoạt động</span>'
                : '<span class="badge bg-danger">Khóa</span>';
            var roleBadge = u.role === 'admin'
                ? '<span class="badge bg-primary">Admin</span>'
                : '<span class="badge bg-secondary">User</span>';
            html += '<tr>' +
                '<td>' + esc(u.id) + '</td>' +
                '<td>' + esc(u.username) + '</td>' +
                '<td>' + esc(u.email || '-') + '</td>' +
                '<td>' + roleBadge + '</td>' +
                '<td>' + statusBadge + '</td>' +
                '<td>' + esc(u.device_count || 0) + '</td>' +
                '<td>' + esc(u.created_at || '-') + '</td>' +
                '<td>' +
                    '<div class="btn-group btn-group-sm">' +
                        '<button class="btn btn-outline-primary" onclick="showChangePass(' + u.id + ',\'' + esc(u.username) + '\')"><i class="bi bi-key"></i></button>' +
                        '<button class="btn btn-outline-info" onclick="showDevices(' + u.id + ',\'' + esc(u.username) + '\')"><i class="bi bi-phone"></i></button>' +
                        (u.role === 'user'
                            ? '<button class="btn btn-outline-warning" onclick="setRole(' + u.id + ',\'admin\')" title="Nâng lên Admin"><i class="bi bi-arrow-up-circle"></i></button>'
                            : '<button class="btn btn-outline-secondary" onclick="setRole(' + u.id + ',\'user\')" title="Hạ xuống User"><i class="bi bi-arrow-down-circle"></i></button>'
                        ) +
                        (u.status == 1
                            ? '<button class="btn btn-outline-danger" onclick="toggleUser(' + u.id + ', 0)"><i class="bi bi-lock"></i></button>'
                            : '<button class="btn btn-outline-success" onclick="toggleUser(' + u.id + ', 1)"><i class="bi bi-unlock"></i></button>'
                        ) +
                    '</div>' +
                '</td>' +
            '</tr>';
        });
        $('#users-tbody').html(html || '<tr><td colspan="8" class="text-center text-muted">Chưa có người dùng</td></tr>');
    });
}

function showChangePass(id, username) {
    $('#cp-user-id').val(id);
    $('#cp-username').text(username);
    $('#cp-new-pass').val('');
    new bootstrap.Modal('#modal-change-pass').show();
}

$('#btn-save-pass').on('click', function() {
    var userId = $('#cp-user-id').val();
    var newPass = $('#cp-new-pass').val();
    if (newPass.length < 6) { showNotify('Mật khẩu phải ít nhất 6 ký tự', 'Lỗi'); return; }

    $.post('ajaxs/admin/users.php', {action: 'change_password', user_id: userId, new_password: newPass, _token: csrfToken}, function(res) {
        if (res.success) {
            showNotify('Đổi mật khẩu thành công', 'Thành công');
            bootstrap.Modal.getInstance(document.getElementById('modal-change-pass')).hide();
        } else {
            showNotify(res.error, 'Lỗi');
        }
    });
});

function toggleUser(id, status) {
    var msg = status == 1 ? 'Mở khóa tài khoản này?' : 'Khóa tài khoản này?';
    showConfirm(msg, function() {
        $.post('ajaxs/admin/users.php', {action: 'toggle_status', user_id: id, status: status, _token: csrfToken}, function(res) {
            if (res.success) loadUsers();
            else showNotify(res.error, 'Lỗi');
        });
    });
}

function setRole(id, role) {
    var msg = role === 'admin' ? 'Nâng tài khoản này lên Admin?' : 'Hạ tài khoản này xuống User?';
    showConfirm(msg, function() {
        $.post('ajaxs/admin/users.php', {action: 'set_role', user_id: id, role: role, _token: csrfToken}, function(res) {
            if (res.success) { showNotify(res.message, 'Thành công'); loadUsers(); }
            else showNotify(res.error, 'Lỗi');
        });
    });
}

function showDevices(userId, username) {
    $('#gd-user-id').val(userId);
    $('#gd-username').text(username);
    $('#gd-devices-list').html('<p class="text-muted">Đang tải...</p>');
    new bootstrap.Modal('#modal-grant-device').show();

    $.get('ajaxs/admin/users.php', {action: 'user_devices', user_id: userId, _token: csrfToken}, function(res) {
        if (!res.success) { $('#gd-devices-list').html('<p class="text-danger">' + res.error + '</p>'); return; }
        if (res.devices.length === 0) {
            $('#gd-devices-list').html('<p class="text-muted">Người dùng chưa có thiết bị nào</p>');
            return;
        }
        var html = '<table class="table table-sm"><thead><tr><th>Pad Code</th><th>Gói</th><th>Server</th><th>Hạn ủy quyền</th><th>Thao tác</th></tr></thead><tbody>';
        res.devices.forEach(function(d) {
            html += '<tr>' +
                '<td>' + esc(d.device_ref) + '</td>' +
                '<td>' + esc(d.classify_name) + '</td>' +
                '<td>' + esc(d.idc_code) + '</td>' +
                '<td>' + esc(d.grant_expire || '-') + '</td>' +
                '<td>' +
                    '<button class="btn btn-sm btn-outline-danger" onclick="revokeDevice(' + d.id + ')">Hủy ủy quyền</button> ' +
                    '<button class="btn btn-sm btn-outline-success" onclick="regrantDevice(' + d.id + ')">Ủy quyền lại</button>' +
                '</td>' +
            '</tr>';
        });
        html += '</tbody></table>';
        $('#gd-devices-list').html(html);
    });
}

function revokeDevice(deviceId) {
    showConfirm('Hủy ủy quyền thiết bị này?', function() {
        $.post('ajaxs/admin/devices.php', {action: 'revoke', device_id: deviceId, _token: csrfToken}, function(res) {
            if (res.success) {
                showNotify('Đã hủy ủy quyền', 'Thành công');
                showDevices($('#gd-user-id').val(), $('#gd-username').text());
            } else {
                showNotify(res.error, 'Lỗi');
            }
        });
    }, 'Hủy ủy quyền');
}

function regrantDevice(deviceId) {
    showConfirm('Ủy quyền lại thiết bị này?', function() {
        $.post('ajaxs/admin/devices.php', {action: 'regrant', device_id: deviceId, _token: csrfToken}, function(res) {
            if (res.success) {
                showNotify('Đã ủy quyền lại', 'Thành công');
                showDevices($('#gd-user-id').val(), $('#gd-username').text());
            } else {
                showNotify(res.error, 'Lỗi');
            }
        });
    }, 'Ủy quyền lại');
}
</script>
