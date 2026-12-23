<?php
/**
 * Admin - Quản lý thiết bị
 */
require_once __DIR__ . '/../../../libs/db.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0">Quản lý thiết bị</h4>
</div>

<div class="card">
    <div class="card-body">
        <div class="row mb-3">
            <div class="col-md-4">
                <input type="text" class="form-control" id="filter-search" placeholder="Tìm theo pad code, user...">
            </div>
            <div class="col-md-3">
                <select class="form-select" id="filter-status">
                    <option value="">Tất cả trạng thái</option>
                    <option value="active">Hoạt động</option>
                    <option value="expired">Hết hạn</option>
                    <option value="transferred">Đã chuyển</option>
                </select>
            </div>
            <div class="col-md-2">
                <button class="btn btn-outline-primary" onclick="loadDevices()"><i class="bi bi-search"></i> Lọc</button>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Device Ref</th>
                        <th>Tên máy</th>
                        <th>User</th>
                        <th>Gói</th>
                        <th>Server</th>
                        <th>Android</th>
                        <th>Hạn ủy quyền</th>
                        <th>Còn lại</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody id="devices-tbody">
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
var csrfToken = '<?php echo csrf_token(); ?>';

$(function() {
    loadDevices();
});

function loadDevices() {
    var search = $('#filter-search').val();
    var status = $('#filter-status').val();

    $.get('ajaxs/admin/devices.php', {action: 'list', search: search, status: status, _token: csrfToken}, function(res) {
        if (!res.success) { showNotify(res.error, 'Lỗi'); return; }
        var html = '';
        res.devices.forEach(function(d) {
            var statusBadge = '';
            if (d.status === 'active') statusBadge = '<span class="badge bg-success">Hoạt động</span>';
            else if (d.status === 'expired') statusBadge = '<span class="badge bg-danger">Hết hạn</span>';
            else statusBadge = '<span class="badge bg-secondary">Đã chuyển</span>';

            // Tính thời gian còn lại từ grant_expire
            var remaining = '-';
            if (d.grant_expire && d.status === 'active') {
                var diff = new Date(d.grant_expire.replace(' ', 'T')).getTime() - new Date().getTime();
                if (diff > 0) {
                    var days = Math.floor(diff / 86400000);
                    var hours = Math.floor((diff % 86400000) / 3600000);
                    remaining = days + 'n ' + hours + 'h';
                } else {
                    remaining = '<span class="text-danger">Đã hết</span>';
                }
            }

            html += '<tr>' +
                '<td>' + esc(d.id) + '</td>' +
                '<td><code>' + esc(d.device_ref) + '</code></td>' +
                '<td>' + esc(d.pad_name || '-') + '</td>' +
                '<td>' + (d.username ? esc(d.username) : '<em class="text-muted">Chưa gán</em>') + '</td>' +
                '<td>' + esc(d.classify_name || d.classify_value) + '</td>' +
                '<td>' + esc(d.idc_code || '-') + '</td>' +
                '<td>' + esc(d.rom_version || '-') + '</td>' +
                '<td>' + esc(d.grant_expire || '-') + '</td>' +
                '<td>' + remaining + '</td>' +
                '<td>' + statusBadge + '</td>' +
                '<td>' +
                    '<div class="btn-group btn-group-sm">' +
                        (d.username
                            ? '<button class="btn btn-outline-warning" onclick="assignDevice(' + d.id + ',\'' + esc(d.device_ref) + '\')" title="Đổi user"><i class="bi bi-person-gear"></i></button>' +
                              '<button class="btn btn-outline-secondary" onclick="unassignDevice(' + d.id + ')" title="Hủy gán"><i class="bi bi-person-dash"></i></button>'
                            : '<button class="btn btn-outline-primary" onclick="assignDevice(' + d.id + ',\'' + esc(d.device_ref) + '\')" title="Gán cho user"><i class="bi bi-person-plus"></i></button>'
                        ) +
                        '<button class="btn btn-outline-info" onclick="renameDevice(' + d.id + ',\'' + esc(d.pad_name || '') + '\')" title="Đổi tên (ID RF ủy quyền)"><i class="bi bi-pencil"></i></button>' +
                        '<button class="btn btn-outline-danger" onclick="revokeDevice(' + d.id + ')" title="Hủy ủy quyền"><i class="bi bi-x-circle"></i></button>' +
                        '<button class="btn btn-outline-success" onclick="regrantDevice(' + d.id + ')" title="Ủy quyền lại"><i class="bi bi-arrow-repeat"></i></button>' +
                    '</div>' +
                '</td>' +
            '</tr>';
        });
        $('#devices-tbody').html(html || '<tr><td colspan="12" class="text-center text-muted">Không có thiết bị nào</td></tr>');
    });
}

function revokeDevice(deviceId) {
    showConfirm('Hủy ủy quyền thiết bị này? Hệ thống sẽ tự lấy padName từ API làm grantee.', function() {
        $.post('ajaxs/admin/devices.php', {action: 'revoke', device_id: deviceId, _token: csrfToken}, function(res) {
            if (res.success) { showNotify(res.message || 'Đã hủy ủy quyền', 'Thành công'); loadDevices(); }
            else showNotify(res.error, 'Lỗi');
        });
    }, 'Hủy ủy quyền');
}

function regrantDevice(deviceId) {
    showConfirm('Ủy quyền lại thiết bị? Hệ thống sẽ tự lấy padName từ API làm grantee.', function() {
        $.post('ajaxs/admin/devices.php', {action: 'regrant', device_id: deviceId, _token: csrfToken}, function(res) {
            if (res.success) { showNotify(res.message || 'Đã ủy quyền lại', 'Thành công'); loadDevices(); }
            else showNotify(res.error, 'Lỗi');
        });
    }, 'Ủy quyền lại');
}

function renameDevice(deviceId, currentName) {
    var newName = prompt('Nhập ID tài khoản RF mới (sẽ đổi tên máy + hủy ủy quyền cũ + ủy quyền lại):', currentName || '');
    if (newName === null) return;
    if (!newName.trim()) { showNotify('Vui lòng nhập ID tài khoản RF', 'Lỗi'); return; }
    showConfirm('Đổi tên máy thành <strong>' + esc(newName.trim()) + '</strong> và ủy quyền lại?', function() {
        $.post('ajaxs/admin/devices.php', {action: 'rename', device_id: deviceId, new_name: newName.trim(), _token: csrfToken}, function(res) {
            if (res.success) { showNotify(res.message || 'Đã đổi tên', 'Thành công'); loadDevices(); }
            else showNotify(res.error, 'Lỗi');
        });
    }, 'Đổi tên');
}

function assignDevice(deviceId, padCode) {
    $('#ad-device-id').val(deviceId);
    $('#ad-pad-code').text(padCode);
    $('#ad-username').val('');
    $('#assign-alert').html('');
    new bootstrap.Modal('#modal-assign-device').show();
}

function unassignDevice(deviceId) {
    showConfirm('Hủy gán thiết bị này khỏi user?', function() {
        $.post('ajaxs/admin/devices.php', {action: 'unassign', device_id: deviceId, _token: csrfToken}, function(res) {
            if (res.success) { showNotify('Đã hủy gán', 'Thành công'); loadDevices(); }
            else showNotify(res.error, 'Lỗi');
        });
    }, 'Hủy gán');
}

$(document).on('click', '#btn-assign-device', function() {
    var deviceId = $('#ad-device-id').val();
    var username = $('#ad-username').val().trim();
    if (!username) {
        $('#assign-alert').html('<div class="alert alert-danger">Vui lòng nhập tên đăng nhập</div>');
        return;
    }

    $.post('ajaxs/admin/devices.php', {action: 'assign', device_id: deviceId, username: username, _token: csrfToken}, function(res) {
        if (res.success) {
            $('#assign-alert').html('<div class="alert alert-success">Đã gán thiết bị thành công</div>');
            loadDevices();
            setTimeout(function() {
                bootstrap.Modal.getInstance(document.getElementById('modal-assign-device')).hide();
            }, 1000);
        } else {
            $('#assign-alert').html('<div class="alert alert-danger">' + res.error + '</div>');
        }
    });
});
</script>

<!-- Modal gán thiết bị cho user -->
<div class="modal fade" id="modal-assign-device" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Gán thiết bị cho user</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="ad-device-id">
                <div id="assign-alert"></div>
                <p>Thiết bị: <strong><code id="ad-pad-code"></code></strong></p>
                <div class="mb-3">
                    <label class="form-label">Tên đăng nhập user</label>
                    <input type="text" class="form-control" id="ad-username" placeholder="Nhập username">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="button" class="btn btn-primary" id="btn-assign-device">Gán</button>
            </div>
        </div>
    </div>
</div>
