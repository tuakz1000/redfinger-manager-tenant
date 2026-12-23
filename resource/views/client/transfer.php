<?php
/**
 * Client - Chuyển giao thiết bị
 */
require_once __DIR__ . '/../../../libs/db.php';
?>

<h4 class="mb-4">Chuyển giao thiết bị</h4>

<div class="row g-4">
    <!-- Form chuyển giao -->
    <div class="col-md-5">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-arrow-left-right"></i> Chuyển thiết bị cho người khác
            </div>
            <div class="card-body">
                <div id="transfer-alert"></div>
                <div class="mb-3">
                    <label class="form-label">Chọn thiết bị</label>
                    <select class="form-select" id="tf-device">
                        <option value="">Đang tải...</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Tên đăng nhập người nhận (trên web)</label>
                    <input type="text" class="form-control" id="tf-recipient" placeholder="Nhập username người nhận">
                </div>
                <div class="alert alert-info small">
                    <i class="bi bi-info-circle"></i> Sau khi chuyển giao, thiết bị sẽ thuộc quyền quản lý của người nhận. Bạn sẽ không thể thao tác trên thiết bị này nữa.
                </div>
                <button class="btn btn-primary w-100" id="btn-transfer">
                    <i class="bi bi-send"></i> Chuyển giao
                </button>
            </div>
        </div>
    </div>

    <!-- Lịch sử chuyển giao -->
    <div class="col-md-7">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-clock-history"></i> Lịch sử chuyển giao
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Thiết bị</th>
                                <th>Từ</th>
                                <th>Đến</th>
                                <th>Thời gian</th>
                            </tr>
                        </thead>
                        <tbody id="transfer-history-tbody">
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
$(function() {
    loadTransferDevices();
    loadTransferHistory();
});

function loadTransferDevices() {
    $.get('ajaxs/client/devices.php', {action: 'list', _token: csrfToken}, function(res) {
        if (!res.success) return;
        var html = '<option value="">-- Chọn thiết bị --</option>';
        res.devices.forEach(function(d) {
            if (d.status === 'active') {
                html += '<option value="' + d.id + '">' + esc(d.device_ref) + ' (' + esc(d.classify_name || d.classify_value) + ')</option>';
            }
        });
        $('#tf-device').html(html);
    });
}

function loadTransferHistory() {
    $.get('ajaxs/client/transfer.php', {action: 'history', _token: csrfToken}, function(res) {
        if (!res.success) return;
        var html = '';
        res.transfers.forEach(function(t) {
            html += '<tr>' +
                '<td><code>' + esc(t.device_ref) + '</code></td>' +
                '<td>' + esc(t.from_username) + '</td>' +
                '<td>' + esc(t.to_username) + '</td>' +
                '<td>' + esc(t.transferred_at) + '</td>' +
            '</tr>';
        });
        $('#transfer-history-tbody').html(html || '<tr><td colspan="4" class="text-center text-muted">Chưa có lịch sử</td></tr>');
    });
}

$('#btn-transfer').on('click', function() {
    var btn = $(this);
    var deviceId = $('#tf-device').val();
    var recipient = $('#tf-recipient').val().trim();

    if (!deviceId) { $('#transfer-alert').html('<div class="alert alert-danger">Vui lòng chọn thiết bị</div>'); return; }
    if (!recipient) { $('#transfer-alert').html('<div class="alert alert-danger">Vui lòng nhập tên người nhận</div>'); return; }

    showConfirm('Bạn chắc chắn muốn chuyển thiết bị này cho "<strong>' + esc(recipient) + '</strong>"?<br>Thao tác không thể hoàn tác.', function() {
        btn.prop('disabled', true);
        $.post('ajaxs/client/transfer.php', {action: 'transfer', device_id: deviceId, recipient: recipient, _token: csrfToken}, function(res) {
            if (res.success) {
                $('#transfer-alert').html('<div class="alert alert-success">Chuyển giao thành công!</div>');
                loadTransferDevices();
                loadTransferHistory();
                $('#tf-recipient').val('');
            } else {
                $('#transfer-alert').html('<div class="alert alert-danger">' + res.error + '</div>');
            }
            btn.prop('disabled', false);
        });
    }, 'Chuyển giao thiết bị');
});
</script>
