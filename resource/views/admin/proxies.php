<?php
/**
 * Admin Tenant - Proxy gửi lên master
 */
?>

<h4 class="mb-4">Proxy</h4>

<div class="alert alert-info small">
    <i class="bi bi-info-circle"></i> Proxy được lưu trên máy chủ trung tâm. Request RedFinger của bạn ưu tiên dùng proxy của bạn;
    khi proxy rảnh có thể được chia sẻ cho hệ thống để tránh rate limit. Chỉ nhận proxy có <strong>IP Việt Nam</strong>.
</div>

<div class="card mb-4">
    <form class="card-body" id="form-add-proxy">
        <label class="form-label" for="proxy-lines">Thêm HTTP proxy (mỗi dòng 1 proxy, tối đa 20)</label>
        <textarea class="form-control font-monospace mb-2" id="proxy-lines" rows="5" required placeholder="host:port&#10;host:port:user:pass&#10;http://user:pass@host:port"></textarea>
        <button class="btn btn-primary"><i class="bi bi-plus-lg"></i> Thêm</button>
    </form>
</div>

<div class="card">
    <div class="card-body table-responsive">
        <table class="table table-hover">
            <thead><tr><th>ID</th><th>Proxy</th><th>Quốc gia</th><th>Dùng lần cuối</th><th>Thao tác</th></tr></thead>
            <tbody id="proxies-tbody"></tbody>
        </table>
    </div>
</div>

<script>
var csrfToken = '<?php echo csrf_token(); ?>';

function loadProxies() {
    $.get('ajaxs/admin/proxies.php', {action: 'list'}, function(res) {
        if (!res.success) { showNotify(esc(res.error), 'Lỗi'); return; }
        $('#proxies-tbody').html(res.proxies.map(function(p) {
            return '<tr><td>' + esc(p.id) + '</td><td><code>' + esc(p.proxy) + '</code></td>' +
                '<td>' + esc(p.country) + '</td><td>' + esc(p.last_used_at || '-') + '</td>' +
                '<td><button class="btn btn-sm btn-outline-danger" aria-label="Xóa proxy" onclick="removeProxy(' + Number(p.id) + ')"><i class="bi bi-trash"></i></button></td></tr>';
        }).join('') || '<tr><td colspan="5" class="text-center text-muted">Chưa có proxy nào</td></tr>');
    });
}

function postProxy(data, onSuccess) {
    data._token = csrfToken;
    $.post('ajaxs/admin/proxies.php', data, function(res) {
        showNotify(esc(res.success ? res.message : res.error), res.success ? 'Thành công' : 'Lỗi');
        if (res.success) { if (onSuccess) onSuccess(); loadProxies(); }
    }).fail(function() { showNotify('Lỗi kết nối server', 'Lỗi'); });
}

$('#form-add-proxy').on('submit', function(e) {
    e.preventDefault();
    showNotify('Đang kiểm tra proxy (tối đa ~10 giây)...', 'Đang xử lý');
    postProxy({action: 'add', proxies: $('#proxy-lines').val()}, function() { $('#proxy-lines').val(''); });
});

function removeProxy(id) {
    showConfirm('Xóa proxy này?', function() { postProxy({action: 'remove', id: id}); }, 'Xóa proxy');
}

$(loadProxies);
</script>
