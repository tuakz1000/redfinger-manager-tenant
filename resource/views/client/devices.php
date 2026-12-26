<?php
/**
 * Client - Thiết bị của tôi
 */
require_once __DIR__ . '/../../../libs/db.php';
?>

<h4 class="mb-4">Thiết bị của tôi</h4>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Pad Code</th>
                        <th>Gói</th>
                        <th>Server</th>
                        <th>Android</th>
                        <th>ID RF ủy quyền</th>
                        <th>Hạn ủy quyền</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody id="my-devices-tbody">
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal đổi thiết bị -->
<div class="modal fade" id="modal-change-device" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Đổi thiết bị - <span id="cd-pad-code"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="cd-alert"></div>
                <input type="hidden" id="cd-device-id">
                <div class="mb-3 d-none" id="cd-key-group">
                    <label class="form-label" for="cd-key">Key đổi máy</label>
                    <input type="text" class="form-control" id="cd-key" autocomplete="off" placeholder="DM-...">
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Phiên bản Android</label>
                        <select class="form-select" id="cd-rom-version">
                            <option value="">Đang tải...</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Server mới</label>
                        <select class="form-select" id="cd-idc-code" disabled>
                            <option value="">-- Chọn Android trước --</option>
                        </select>
                    </div>
                </div>
                <div class="mt-3">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="cd-lossless">
                        <label class="form-check-label" for="cd-lossless">Đổi không mất dữ liệu (nếu có thể)</label>
                    </div>
                </div>
                <div class="alert alert-warning mt-3">
                    <i class="bi bi-exclamation-triangle"></i> <strong>Lưu ý:</strong> Đổi thiết bị sẽ xóa toàn bộ dữ liệu trên máy cũ (trừ khi chọn lossless). Hãy sao lưu trước khi đổi.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="button" class="btn btn-warning" id="btn-change-device">
                    <i class="bi bi-arrow-repeat"></i> Đổi thiết bị
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal đổi thông tin ủy quyền -->
<div class="modal fade" id="modal-change-grant" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Đổi ID RF ủy quyền</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="cg-alert"></div>
                <input type="hidden" id="cg-device-id">
                <div class="mb-3">
                    <label class="form-label">ID tài khoản RedFinger mới</label>
                    <input type="text" class="form-control" id="cg-grantee" placeholder="Nhập userId RF mới">
                </div>
                <p class="text-muted small">Hệ thống sẽ đổi tên máy → hủy ủy quyền cũ → ủy quyền lại cho tài khoản RF mới.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="button" class="btn btn-primary" id="btn-change-grant">Cập nhật</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal nâng cấp thiết bị (chỉ hiện khi master bật feature_upgrade) -->
<div class="modal fade" id="modal-upgrade" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Nâng cấp - <span id="ug-pad-code"></span> <small class="text-muted" id="ug-current"></small></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="ug-alert"></div>
                <input type="hidden" id="ug-device-id">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label" for="ug-target">Gói mới</label>
                        <select class="form-select" id="ug-target"><option value="">Đang tải...</option></select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="ug-rom-version">Phiên bản Android</label>
                        <select class="form-select" id="ug-rom-version" disabled><option value="">-- Chọn gói trước --</option></select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="ug-idc-code">Server</label>
                        <select class="form-select" id="ug-idc-code" disabled><option value="">-- Chọn Android trước --</option></select>
                    </div>
                </div>
                <div class="alert alert-warning mt-3">
                    <i class="bi bi-exclamation-triangle"></i> <strong>Lưu ý:</strong> Nâng cấp xóa toàn bộ dữ liệu máy cũ, không hạ cấp lại được. Thời hạn còn lại được quy đổi theo gói mới.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="button" class="btn btn-primary" id="btn-upgrade">
                    <i class="bi bi-arrow-up-circle"></i> Xem trước &amp; nâng cấp
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal thông báo và xác nhận được tạo tự động bởi common.js -->

<script>
$(function() {
    loadMyDevices();
});

var keyRequired = false; // chỉ để hiện ô nhập; master mới là nơi kiểm

function loadMyDevices() {
    $.get('ajaxs/client/devices.php', {action: 'list', _token: csrfToken}, function(res) {
        if (!res.success) { showNotify(res.error, 'Lỗi'); return; }
        var canUpgrade = !!(res.features && res.features.upgrade);
        keyRequired = !!(res.features && res.features.change_key_required);
        $('#cd-key-group').toggleClass('d-none', !keyRequired);
        var html = '';
        res.devices.forEach(function(d) {
            var statusBadge = '';
            if (d.status === 'active') statusBadge = '<span class="badge bg-success">Hoạt động</span>';
            else if (d.status === 'expired') statusBadge = '<span class="badge bg-danger">Hết hạn</span>';
            else statusBadge = '<span class="badge bg-secondary">Đã chuyển</span>';

            var expireHtml = esc(d.grant_expire || '-');

            html += '<tr>' +
                '<td><code>' + esc(d.device_ref) + '</code></td>' +
                '<td>' + esc(d.classify_name || d.classify_value || '-') + '</td>' +
                '<td>' + esc(d.idc_code || '-') + '</td>' +
                '<td>' + esc(d.rom_version || '-') + '</td>' +
                '<td>' + esc(d.pad_name || '-') + '</td>' +
                '<td>' + expireHtml + '</td>' +
                '<td>' + statusBadge + '</td>' +
                '<td>' +
                    (d.status === 'active' ?
                        '<div class="btn-group btn-group-sm">' +
                            '<button class="btn btn-outline-success" onclick="doLosslessChange(' + d.id + ',\'' + esc(d.device_ref) + '\')" title="Đổi lossless (không mất dữ liệu)"><i class="bi bi-shield-check"></i></button>' +
                            '<button class="btn btn-outline-warning" onclick="showChangeDevice(' + d.id + ',\'' + esc(d.device_ref) + '\',\'' + esc(d.classify_value) + '\')" title="Đổi thiết bị (chọn server/ROM)"><i class="bi bi-arrow-repeat"></i></button>' +
                            (canUpgrade ? '<button class="btn btn-outline-primary" onclick="showUpgrade(' + d.id + ',\'' + esc(d.device_ref) + '\')" title="Nâng cấp gói"><i class="bi bi-arrow-up-circle"></i></button>' : '') +
                            '<button class="btn btn-outline-info" onclick="showChangeGrant(' + d.id + ',\'' + esc(d.pad_name || '') + '\')" title="Đổi ID RF ủy quyền"><i class="bi bi-person-check"></i></button>' +
                        '</div>'
                    : '') +
                '</td>' +
            '</tr>';
        });
        $('#my-devices-tbody').html(html || '<tr><td colspan="8" class="text-center text-muted">Bạn chưa có thiết bị nào</td></tr>');
    });
}

var changeCombos = [];

function showChangeDevice(deviceId, padCode, classifyValue) {
    $('#cd-device-id').val(deviceId);
    $('#cd-pad-code').text(padCode);
    $('#cd-alert').html('');
    $('#cd-key').val('');
    $('#cd-rom-version').html('<option value="">Đang tải...</option>');
    $('#cd-idc-code').html('<option value="">-- Chọn Android trước --</option>').prop('disabled', true);
    changeCombos = [];
    new bootstrap.Modal('#modal-change-device').show();

    // Lấy options
    $.get('ajaxs/client/devices.php', {action: 'get_change_options', device_id: deviceId, classify_value: classifyValue, _token: csrfToken}, function(res) {
        if (!res.success) { $('#cd-alert').html('<div class="alert alert-danger">' + res.error + '</div>'); return; }

        changeCombos = res.combos || [];

        var romHtml = '<option value="">-- Chọn Android --</option>';
        res.romVersions.forEach(function(r) {
            romHtml += '<option value="' + r.value + '">' + r.name + '</option>';
        });
        $('#cd-rom-version').html(romHtml);
    });
}

// Khi chọn Android → lọc server tương ứng
$('#cd-rom-version').on('change', function() {
    var romVal = $(this).val();
    var $idc = $('#cd-idc-code');

    if (!romVal) {
        $idc.html('<option value="">-- Chọn Android trước --</option>').prop('disabled', true);
        return;
    }

    var servers = [];
    var seen = {};
    changeCombos.forEach(function(c) {
        if (c.romVersion === romVal && c.idcCode && !seen[c.idcCode]) {
            seen[c.idcCode] = true;
            servers.push({value: c.idcCode, name: c.idcName});
        }
    });

    var idcHtml = '<option value="">-- Chọn server --</option>';
    servers.forEach(function(s) {
        idcHtml += '<option value="' + s.value + '">' + s.name + '</option>';
    });
    $idc.html(idcHtml).prop('disabled', false);
});

$('#btn-change-device').on('click', function() {
    var btn = $(this);
    var deviceId = $('#cd-device-id').val();
    var idcCode = $('#cd-idc-code').val();
    var romVersion = $('#cd-rom-version').val();
    var lossless = $('#cd-lossless').is(':checked') ? '1' : '';

    if (!idcCode || !romVersion) {
        $('#cd-alert').html('<div class="alert alert-danger">Vui lòng chọn server và phiên bản Android</div>');
        return;
    }

    var changeKey = $('#cd-key').val().trim();
    if (keyRequired && !changeKey) {
        $('#cd-alert').html('<div class="alert alert-danger">Vui lòng nhập key đổi máy</div>');
        return;
    }

    showConfirm('Bạn chắc chắn muốn đổi thiết bị?<br>Dữ liệu có thể bị mất!', function() {
        btn.prop('disabled', true).html('<i class="bi bi-hourglass-split"></i> Đang xử lý...');

        $.post('ajaxs/client/devices.php', {
            action: 'change_device',
            device_id: deviceId,
            idc_code: idcCode,
            rom_version: romVersion,
            lossless: lossless,
            change_key: changeKey,
            _token: csrfToken
        }, function(res) {
            if (res.success) {
                $('#cd-alert').html('<div class="alert alert-success">Đổi thiết bị thành công!</div>');
                loadMyDevices();
                setTimeout(function() {
                    bootstrap.Modal.getInstance(document.getElementById('modal-change-device')).hide();
                }, 1500);
            } else {
                $('#cd-alert').html('<div class="alert alert-danger">' + res.error + '</div>');
            }
            btn.prop('disabled', false).html('<i class="bi bi-arrow-repeat"></i> Đổi thiết bị');
        });
    }, 'Đổi thiết bị');
});

function showChangeGrant(deviceId, currentGrantee) {
    $('#cg-device-id').val(deviceId);
    $('#cg-grantee').val(currentGrantee || '');
    $('#cg-alert').html('');
    new bootstrap.Modal('#modal-change-grant').show();
}

function doLosslessChange(deviceId, padCode) {
    showConfirm('Xác nhận đổi thiết bị lossless (không mất dữ liệu) cho pad: <strong>' + padCode + '</strong>?' +
        (keyRequired ? '<input type="text" class="form-control mt-2" id="ll-key" autocomplete="off" aria-label="Key đổi máy" placeholder="Nhập key đổi máy">' : ''), function() {
        $.post('ajaxs/client/devices.php', {
            action: 'change_device_lossless',
            device_id: deviceId,
            change_key: ($('#ll-key').val() || '').trim(),
            _token: csrfToken
        }, function(res) {
            if (res.success) {
                showNotify('Đổi thiết bị lossless thành công!', 'Thành công');
                loadMyDevices();
            } else {
                showNotify(res.error, 'Lỗi');
            }
        }).fail(function() {
            showNotify('Lỗi kết nối server', 'Lỗi');
        });
    }, 'Đổi lossless');
}

// ===== Nâng cấp gói (master kiểm license mỗi request) =====
var upgradeCombos = [];
var UG = 'ajaxs/client/devices.php';

function ugError(msg) { $('#ug-alert').html('<div class="alert alert-danger">' + esc(msg) + '</div>'); }

function ugOptions(list, placeholder) {
    var html = '<option value="">' + placeholder + '</option>';
    list.forEach(function(o) { html += '<option value="' + esc(o.value) + '">' + esc(o.name) + '</option>'; });
    return html;
}

function ugUnique(valKey, nameKey, romVal) {
    var seen = {}, out = [];
    upgradeCombos.forEach(function(c) {
        if ((romVal && c.romVersion !== romVal) || !c[valKey] || seen[c[valKey]]) return;
        seen[c[valKey]] = true;
        out.push({value: c[valKey], name: c[nameKey]});
    });
    return out;
}

function showUpgrade(deviceId, padCode) {
    $('#ug-device-id').val(deviceId);
    $('#ug-pad-code').text(padCode);
    $('#ug-current, #ug-alert').html('');
    $('#ug-target').html('<option value="">Đang tải...</option>');
    $('#ug-rom-version').html('<option value="">-- Chọn gói trước --</option>').prop('disabled', true);
    $('#ug-idc-code').html('<option value="">-- Chọn Android trước --</option>').prop('disabled', true);
    upgradeCombos = [];
    bootstrap.Modal.getOrCreateInstance(document.getElementById('modal-upgrade')).show();

    $.get(UG, {action: 'get_upgrade_targets', device_id: deviceId}, function(res) {
        if (!res.success) { $('#ug-target').html('<option value="">--</option>'); return ugError(res.error); }
        $('#ug-current').text('(hiện tại: ' + res.current + ')');
        var html = '<option value="">-- Chọn gói --</option>';
        res.targets.forEach(function(t) {
            html += '<option value="' + esc(t.id) + '" data-value="' + esc(t.value) + '">' + esc(t.name) + '</option>';
        });
        $('#ug-target').html(html);
    }).fail(function() { ugError('Lỗi kết nối server'); });
}

$('#ug-target').on('change', function() {
    var classifyValue = $(this).find(':selected').data('value');
    $('#ug-idc-code').html('<option value="">-- Chọn Android trước --</option>').prop('disabled', true);
    if (!classifyValue) { $('#ug-rom-version').html('<option value="">-- Chọn gói trước --</option>').prop('disabled', true); return; }

    $('#ug-rom-version').html('<option value="">Đang tải...</option>').prop('disabled', true);
    $.get(UG, {action: 'get_upgrade_combos', device_id: $('#ug-device-id').val(), target_value: classifyValue}, function(res) {
        if (!res.success) return ugError(res.error);
        upgradeCombos = res.combos || [];
        $('#ug-rom-version').html(ugOptions(ugUnique('romVersion', 'romName'), '-- Chọn Android --')).prop('disabled', false);
    }).fail(function() { ugError('Lỗi kết nối server'); });
});

$('#ug-rom-version').on('change', function() {
    var romVal = $(this).val();
    if (!romVal) { $('#ug-idc-code').html('<option value="">-- Chọn Android trước --</option>').prop('disabled', true); return; }
    $('#ug-idc-code').html(ugOptions(ugUnique('idcCode', 'idcName', romVal), '-- Chọn server --')).prop('disabled', false);
});

$('#btn-upgrade').on('click', function() {
    var btn = $(this);
    var data = {
        device_id: $('#ug-device-id').val(),
        target_id: $('#ug-target').val(),
        rom_version: $('#ug-rom-version').val(),
        idc_code: $('#ug-idc-code').val(),
        _token: csrfToken
    };
    if (!data.target_id || !data.rom_version || !data.idc_code) return ugError('Vui lòng chọn gói, Android và server');

    var reset = function() { btn.prop('disabled', false).html('<i class="bi bi-arrow-up-circle"></i> Xem trước &amp; nâng cấp'); };
    btn.prop('disabled', true).html('<i class="bi bi-hourglass-split"></i> Đang xử lý...');

    $.post(UG, $.extend({action: 'preview_upgrade'}, data), function(res) {
        if (!res.success) { reset(); return ugError(res.error); }
        var l = (res.logs || [])[0] || {};
        var fmt = function(ms) { return ms ? new Date(+ms).toLocaleString('vi-VN') : '?'; };
        var msg = '<strong>' + esc(l.oldPadClassifyName || '') + '</strong> → <strong>' + esc(l.newPadClassifyName || '') + '</strong><br>' +
            'Android: ' + esc(l.oldRomVersion || '') + ' → ' + esc(l.newRomVersion || '') + '<br>' +
            'Hết hạn: ' + fmt(l.oldExpireTimeMills) + ' → ' + fmt(l.newExpireTimeMills) + '<br>' +
            '<span class="text-danger">Toàn bộ dữ liệu máy cũ sẽ bị xóa, không hoàn tác được.</span>';

        showConfirm(msg, function() {
            btn.prop('disabled', true).html('<i class="bi bi-hourglass-split"></i> Đang nâng cấp...');
            $.post(UG, $.extend({action: 'upgrade'}, data), function(res2) {
                if (res2.success) {
                    $('#ug-alert').html('<div class="alert alert-success">' + esc(res2.message) + '</div>');
                    loadMyDevices();
                    setTimeout(function() { bootstrap.Modal.getOrCreateInstance(document.getElementById('modal-upgrade')).hide(); }, 2000);
                } else {
                    ugError(res2.error);
                }
                reset();
            }).fail(function() { ugError('Mất kết nối. KHÔNG thử lại ngay, chờ vài phút rồi tải lại trang.'); reset(); });
        }, 'Xác nhận nâng cấp');
        reset();
    }).fail(function() { ugError('Lỗi kết nối server'); reset(); });
});

$('#btn-change-grant').on('click', function() {
    var deviceId = $('#cg-device-id').val();
    var grantee = $('#cg-grantee').val().trim();

    if (!grantee) {
        $('#cg-alert').html('<div class="alert alert-danger">Vui lòng nhập ID tài khoản RF</div>');
        return;
    }

    $.post('ajaxs/client/devices.php', {action: 'change_grant', device_id: deviceId, grantee_account: grantee, _token: csrfToken}, function(res) {
        if (res.success) {
            $('#cg-alert').html('<div class="alert alert-success">Cập nhật ủy quyền thành công!</div>');
            loadMyDevices();
            setTimeout(function() {
                bootstrap.Modal.getInstance(document.getElementById('modal-change-grant')).hide();
            }, 1500);
        } else {
            $('#cg-alert').html('<div class="alert alert-danger">' + res.error + '</div>');
        }
    });
});
</script>
