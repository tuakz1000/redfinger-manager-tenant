<?php
/**
 * Admin - Quản lý key đổi máy
 */
?>
<h4 class="mb-4">Quản lý key đổi máy</h4>
<div id="ck-alert"></div>

<div class="card mb-4">
    <div class="card-header"><h6 class="mb-0">Cài đặt</h6></div>
    <div class="card-body">
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" id="ck-required" disabled>
            <label class="form-check-label" for="ck-required">Yêu cầu nhập key khi đổi thiết bị</label>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header"><h6 class="mb-0">Tạo key</h6></div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label" for="ck-quantity">Số lượng key (tối đa 1000)</label>
                <input type="number" class="form-control" id="ck-quantity" value="10" min="1" max="1000">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="ck-max-uses">Số lần dùng mỗi key</label>
                <input type="number" class="form-control" id="ck-max-uses" value="1" min="1">
            </div>
            <div class="col-md-4 d-flex align-items-end">
                <button class="btn btn-success w-100" id="ck-create"><i class="bi bi-key"></i> Tạo key</button>
            </div>
        </div>
        <div class="mt-3 d-none" id="ck-new">
            <label class="form-label" for="ck-codes">Key vừa tạo</label>
            <textarea class="form-control font-monospace" id="ck-codes" rows="8" readonly></textarea>
            <button class="btn btn-sm btn-outline-secondary mt-2" id="ck-copy"><i class="bi bi-clipboard"></i> Copy tất cả</button>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead><tr><th>Key</th><th>Đã dùng</th><th>Trạng thái</th><th>Ngày tạo</th><th>Thao tác</th></tr></thead>
                <tbody id="ck-tbody"></tbody>
            </table>
        </div>
    </div>
</div>

<script>
var CK = 'ajaxs/admin/changekeys.php';

function ckError(msg) { $('#ck-alert').html('<div class="alert alert-danger">' + esc(msg) + '</div>'); }

function ckPost(data, done) {
    data._token = csrfToken;
    $.post(CK, data, function(res) {
        if (res.success) done(res); else showNotify(res.error, 'Lỗi');
    }).fail(function() { showNotify('Lỗi kết nối server', 'Lỗi'); });
}

function loadKeys() {
    $.get(CK, {action: 'list'}, function(res) {
        if (!res.success) { ckError(res.error); $('#ck-create').prop('disabled', true); return; }
        $('#ck-required').prop('checked', !!res.required).prop('disabled', false);
        var html = '';
        res.keys.forEach(function(k) {
            var left = +k.used_count < +k.max_uses;
            html += '<tr>' +
                '<td><code>' + esc(k.code) + '</code></td>' +
                '<td>' + esc(k.used_count) + '/' + esc(k.max_uses) + '</td>' +
                '<td><span class="badge ' + (left ? 'bg-success">Còn lượt' : 'bg-secondary">Hết lượt') + '</span></td>' +
                '<td>' + esc(k.created_at) + '</td>' +
                '<td><button class="btn btn-sm btn-outline-danger" aria-label="Xóa key" onclick="deleteKey(' + (+k.id) + ')"><i class="bi bi-trash"></i></button></td>' +
            '</tr>';
        });
        $('#ck-tbody').html(html || '<tr><td colspan="5" class="text-center text-muted">Chưa có key nào</td></tr>');
    });
}

function deleteKey(id) {
    showConfirm('Xóa key này?', function() { ckPost({action: 'delete', id: id}, loadKeys); }, 'Xóa key');
}

$('#ck-required').on('change', function() {
    var box = this;
    $.post(CK, {action: 'toggle', required: box.checked ? '1' : '0', _token: csrfToken}, function(res) {
        if (!res.success) { box.checked = !box.checked; showNotify(res.error, 'Lỗi'); }
    }).fail(function() { box.checked = !box.checked; showNotify('Lỗi kết nối server', 'Lỗi'); });
});

$('#ck-create').on('click', function() {
    var btn = $(this).prop('disabled', true);
    ckPost({action: 'create', quantity: $('#ck-quantity').val(), max_uses: $('#ck-max-uses').val()}, function(res) {
        $('#ck-codes').val(res.codes.join('\n'));
        $('#ck-new').removeClass('d-none');
        loadKeys();
    });
    setTimeout(function() { btn.prop('disabled', false); }, 2000);
});

$('#ck-copy').on('click', function() {
    $('#ck-codes').trigger('select');
    document.execCommand('copy');
});

$(loadKeys);
</script>
