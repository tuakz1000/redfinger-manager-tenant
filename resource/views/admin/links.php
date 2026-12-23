<?php
/**
 * Admin - Tạo link mua máy
 */
require_once __DIR__ . '/../../../libs/db.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0">Link mua máy</h4>
    <button class="btn btn-primary" id="btn-open-create-link">
        <i class="bi bi-plus-lg"></i> Tạo link mới
    </button>
</div>

<!-- Form tạo link -->
<div class="card mb-4 d-none" id="create-link-card">
    <div class="card-header">
        <h6 class="mb-0">Tạo link mua máy mới</h6>
    </div>
    <div class="card-body">
        <div id="create-link-alert"></div>
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Gói máy</label>
                <select class="form-select" id="cl-classify">
                    <option value="">-- Đang tải --</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Thời gian (gói)</label>
                <select class="form-select" id="cl-goods" disabled>
                    <option value="">-- Chọn gói trước --</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Giá</label>
                <input type="text" class="form-control" id="cl-price" readonly placeholder="Tự động">
            </div>
            <div class="col-md-3">
                <label class="form-label">Số lần sử dụng tối đa</label>
                <input type="number" class="form-control" id="cl-max-uses" value="1" min="1">
            </div>
            <div class="col-md-3">
                <label class="form-label">Hết hạn sau (ngày)</label>
                <input type="number" class="form-control" id="cl-expire-days" value="7" min="1">
            </div>
            <div class="col-md-3">
                <label class="form-label">Số lượng link tạo</label>
                <input type="number" class="form-control" id="cl-quantity" value="1" min="1" max="50">
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <button class="btn btn-success w-100" id="btn-create-link">
                    <i class="bi bi-link-45deg"></i> Tạo link
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Bảng kết quả link vừa tạo -->
<div class="card mb-4 d-none" id="created-links-card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h6 class="mb-0">Link vừa tạo</h6>
        <button class="btn btn-sm btn-outline-secondary" id="btn-copy-all-links">
            <i class="bi bi-clipboard"></i> Copy tất cả
        </button>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-sm table-bordered">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Link</th>
                        <th>Copy</th>
                    </tr>
                </thead>
                <tbody id="created-links-tbody">
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Danh sách link -->
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Link</th>
                        <th>Gói</th>
                        <th>Thời gian</th>
                        <th>Giá</th>
                        <th>Đã dùng</th>
                        <th>Trạng thái</th>
                        <th>Hết hạn</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody id="links-tbody">
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
var csrfToken = '<?php echo csrf_token(); ?>';
var goodsCache = {};

$(function() {
    loadLinks();
    loadClassifyOptions();
});

$('#btn-open-create-link').on('click', function() {
    $('#create-link-card').toggleClass('d-none');
});

function loadClassifyOptions() {
    $.get('ajaxs/admin/links.php', {action: 'get_classifies', _token: csrfToken}, function(res) {
        if (!res.success) { showNotify(res.error, 'Lỗi'); return; }
        var html = '<option value="">-- Chọn gói --</option>';
        res.classifies.forEach(function(c) {
            html += '<option value="' + c.classifyValue + '">' + c.classifyName + '</option>';
        });
        $('#cl-classify').html(html);
    });
}

$('#cl-classify').on('change', function() {
    var val = $(this).val();
    if (!val) {
        $('#cl-goods').html('<option value="">-- Chọn gói trước --</option>').prop('disabled', true);
        $('#cl-price').val('');
        return;
    }

    $('#cl-goods').html('<option value="">Đang tải...</option>').prop('disabled', true);

    $.get('ajaxs/admin/links.php', {action: 'get_goods', classify_value: val, _token: csrfToken}, function(res) {
        if (!res.success) {
            showNotify(res.error, 'Lỗi');
            $('#cl-goods').html('<option value="">-- Lỗi tải gói --</option>').prop('disabled', true);
            return;
        }
        goodsCache = {};
        var html = '<option value="">-- Chọn thời gian --</option>';
        res.goods.forEach(function(g) {
            goodsCache[g.goodsId] = g;
            var priceDisplay = Number(g.price).toLocaleString() + ' ' + (g.currencyDisplay || '₫');
            html += '<option value="' + g.goodsId + '">' + g.name + ' (' + g.days + ' ngày) - ' + priceDisplay + '</option>';
        });
        $('#cl-goods').html(html).prop('disabled', false);
    });
});

$('#cl-goods').on('change', function() {
    var goodsId = $(this).val();
    if (goodsId && goodsCache[goodsId]) {
        var g = goodsCache[goodsId];
        $('#cl-price').val(Number(g.price).toLocaleString() + ' ' + (g.currencyDisplay || '₫'));
    } else {
        $('#cl-price').val('');
    }
});

$('#btn-create-link').on('click', function() {
    var btn = $(this);
    var classifyValue = $('#cl-classify').val();
    var goodsId = $('#cl-goods').val();
    var maxUses = $('#cl-max-uses').val();
    var expireDays = $('#cl-expire-days').val();
    var quantity = parseInt($('#cl-quantity').val()) || 1;

    if (!classifyValue || !goodsId) {
        $('#create-link-alert').html('<div class="alert alert-danger">Vui lòng chọn gói và thời gian</div>');
        return;
    }

    if (quantity < 1 || quantity > 50) {
        $('#create-link-alert').html('<div class="alert alert-danger">Số lượng link từ 1 đến 50</div>');
        return;
    }

    var goods = goodsCache[goodsId] || {};
    btn.prop('disabled', true).html('<i class="bi bi-hourglass-split"></i> Đang tạo...');

    $.post('ajaxs/admin/links.php', {
        action: 'create_bulk',
        classify_value: classifyValue,
        classify_name: $('#cl-classify option:selected').text(),
        goods_id: goodsId,
        goods_name: goods.name || '',
        days: goods.days || 7,
        price: goods.price || 0,
        price_usd: goods.priceUSD || 0,
        max_uses: maxUses,
        expire_days: expireDays,
        quantity: quantity,
        _token: csrfToken
    }, function(res) {
        if (res.success) {
            $('#create-link-alert').html('<div class="alert alert-success">Đã tạo ' + res.links.length + ' link thành công!</div>');
            showCreatedLinks(res.links);
            loadLinks();
        } else {
            $('#create-link-alert').html('<div class="alert alert-danger">' + res.error + '</div>');
        }
        btn.prop('disabled', false).html('<i class="bi bi-link-45deg"></i> Tạo link');
    });
});

function showCreatedLinks(links) {
    var html = '';
    var baseUrl = window.location.origin + window.location.pathname;
    links.forEach(function(token, i) {
        var link = baseUrl + '?page=purchase&token=' + encodeURIComponent(token);
        html += '<tr>' +
            '<td>' + (i + 1) + '</td>' +
            '<td><input type="text" class="form-control form-control-sm created-link-input" value="' + esc(link) + '" readonly onclick="this.select()"></td>' +
            '<td><button class="btn btn-sm btn-outline-primary btn-copy-link" data-link="' + esc(link) + '"><i class="bi bi-clipboard"></i></button></td>' +
        '</tr>';
    });
    $('#created-links-tbody').html(html);
    $('#created-links-card').removeClass('d-none');
}

$(document).on('click', '.btn-copy-link', function() {
    var link = $(this).data('link');
    copyToClipboard(link);
    $(this).html('<i class="bi bi-check"></i>').removeClass('btn-outline-primary').addClass('btn-success');
    var btn = $(this);
    setTimeout(function() { btn.html('<i class="bi bi-clipboard"></i>').removeClass('btn-success').addClass('btn-outline-primary'); }, 2000);
});

$('#btn-copy-all-links').on('click', function() {
    var allLinks = [];
    $('.created-link-input').each(function() { allLinks.push($(this).val()); });
    copyToClipboard(allLinks.join('\n'));
    $(this).html('<i class="bi bi-check"></i> Đã copy!');
    var btn = $(this);
    setTimeout(function() { btn.html('<i class="bi bi-clipboard"></i> Copy tất cả'); }, 2000);
});

function copyToClipboard(text) {
    if (navigator.clipboard) {
        navigator.clipboard.writeText(text);
    } else {
        var ta = document.createElement('textarea');
        ta.value = text;
        document.body.appendChild(ta);
        ta.select();
        document.execCommand('copy');
        document.body.removeChild(ta);
    }
}

function loadLinks() {
    $.get('ajaxs/admin/links.php', {action: 'list', _token: csrfToken}, function(res) {
        if (!res.success) { showNotify(res.error, 'Lỗi'); return; }
        var html = '';
        res.links.forEach(function(l) {
            var statusBadge = l.status == 1
                ? '<span class="badge bg-success">Hoạt động</span>'
                : '<span class="badge bg-secondary">Tắt</span>';
            var link = window.location.origin + window.location.pathname + '?page=purchase&token=' + encodeURIComponent(l.token);
            html += '<tr>' +
                '<td>' + esc(l.id) + '</td>' +
                '<td><input type="text" class="form-control form-control-sm" value="' + esc(link) + '" readonly onclick="this.select()" style="width:200px"></td>' +
                '<td>' + esc(l.classify_name || l.classify_value) + '</td>' +
                '<td>' + esc(l.days) + ' ngày</td>' +
                '<td>' + Number(l.price).toLocaleString() + ' ₫</td>' +
                '<td>' + esc(l.used_count) + '/' + esc(l.max_uses) + '</td>' +
                '<td>' + statusBadge + '</td>' +
                '<td>' + esc(l.expires_at || '-') + '</td>' +
                '<td>' +
                    '<button class="btn btn-sm btn-outline-danger" onclick="deleteLink(' + l.id + ')"><i class="bi bi-trash"></i></button>' +
                '</td>' +
            '</tr>';
        });
        $('#links-tbody').html(html || '<tr><td colspan="9" class="text-center text-muted">Chưa có link nào</td></tr>');
    });
}

function deleteLink(id) {
    showConfirm('Xóa link này?', function() {
        $.post('ajaxs/admin/links.php', {action: 'delete', link_id: id, _token: csrfToken}, function(res) {
            if (res.success) loadLinks();
            else showNotify(res.error, 'Lỗi');
        });
    }, 'Xóa link');
}
</script>
