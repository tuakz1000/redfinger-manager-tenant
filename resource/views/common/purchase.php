<?php
/**
 * Trang mua máy qua link - Public page
 * Flow: Kiểm tra link → Login/Register → Chọn thiết bị → Mua
 */

require_once __DIR__ . '/../../../libs/auth.php';
require_once __DIR__ . '/../../../libs/helpers.php';
require_once __DIR__ . '/../../../libs/db.php';

$token = get_get('token', '');

// Kiểm tra link hợp lệ
if (empty($token)) {
    echo '<div class="container py-5"><div class="alert alert-danger">Link không hợp lệ.</div></div>';
    return;
}

$link = db_fetch_one("SELECT * FROM purchase_links WHERE token = ? AND status = 1", [$token]);
if (!$link) {
    echo '<div class="container py-5"><div class="alert alert-danger">Link không tồn tại hoặc đã bị vô hiệu hóa.</div></div>';
    return;
}

// Hết hạn hoặc hết lượt → thông báo + nút về trang chủ
$expired = !empty($link['expires_at']) && strtotime($link['expires_at']) < time();
if ($expired || $link['used_count'] >= $link['max_uses']) {
    ?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Link đã hết lượt sử dụng - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5 text-center">
    <div class="alert alert-warning d-inline-block px-5">link này đã hết lượt sử dụng</div>
    <div><a href="?page=home" class="btn btn-primary">Quay về trang chủ</a></div>
</div>
</body>
</html>
<?php
    return;
}

// Nếu chưa đăng nhập → redirect login
if (!auth_check()) {
    // Lưu redirect vào cookie thay vì session
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    setcookie('rf_redirect_after_login', '?page=purchase&token=' . $token, time() + 3600, '/', '', $secure, true);
    header('Location: ?page=login');
    exit;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mua thiết bị - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="resource/css/common.css">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-primary">
    <div class="container">
        <span class="navbar-brand"><i class="bi bi-cloud"></i> <?php echo SITE_NAME; ?></span>
        <span class="navbar-text text-white">
            <i class="bi bi-person-circle"></i> <?php $u = auth_user(); echo sanitize($u ? $u['username'] : ''); ?>
        </span>
    </div>
</nav>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="bi bi-cart"></i> Mua thiết bị cloud</h5>
                </div>
                <div class="card-body">
                    <div id="purchase-alert"></div>

                    <!-- Thông tin gói -->
                    <div class="alert alert-info">
                        <strong>Gói:</strong> <?php echo sanitize($link['classify_name']); ?> |
                        <strong>Thời gian:</strong> <?php echo $link['days']; ?> ngày |
                        <strong>Giá:</strong> <?php echo number_format($link['price']); ?> ₫
                    </div>

                    <!-- Step 1: Kiểm tra tài khoản đủ tiền -->
                    <div id="step-checking">
                        <p><i class="bi bi-hourglass-split"></i> Đang kiểm tra tài khoản có đủ số dư...</p>
                    </div>

                    <!-- Step 2: Chọn cấu hình -->
                    <div id="step-config" class="d-none">
                        <div class="mb-3 d-none" id="pu-mode-wrap">
                            <label class="form-label"><strong>Chọn hình thức</strong></label>
                            <div class="btn-group d-flex" role="group">
                                <button type="button" class="btn btn-outline-primary active" id="pu-mode-new">
                                    <i class="bi bi-plus-circle"></i> Mua máy mới
                                </button>
                                <button type="button" class="btn btn-outline-warning" id="pu-mode-renew">
                                    <i class="bi bi-clock-history"></i> Gia hạn máy cũ
                                </button>
                            </div>
                            <div class="form-text" id="pu-renew-hint"></div>
                        </div>
                        <div id="pu-renew-box" class="alert alert-warning d-none">
                            <label class="form-label mb-1"><strong>Chọn 1 máy cần gia hạn</strong></label>
                            <select class="form-select" id="pu-device"></select>
                        </div>
                        <div id="pu-new-config">
                        <h6>Chọn cấu hình thiết bị:</h6>
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Phiên bản Android</label>
                                <select class="form-select" id="pu-rom-version">
                                    <option value="">-- Chọn Android --</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Server</label>
                                <select class="form-select" id="pu-idc-code" disabled>
                                    <option value="">-- Chọn Android trước --</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label"><strong>ID tài khoản RedFinger của bạn</strong></label>
                            <input type="text" class="form-control" id="pu-grantee" placeholder="Nhập userId RedFinger để ủy quyền">
                            <div class="form-text">Đây là ID tài khoản RedFinger (số) mà bạn muốn được ủy quyền sử dụng thiết bị.</div>
                        </div>
                        </div>
                        <button class="btn btn-success btn-lg w-100" id="btn-purchase">
                            <i class="bi bi-cart-check"></i> Xác nhận mua
                        </button>
                    </div>

                    <!-- Step 3: Kết quả -->
                    <div id="step-result" class="d-none">
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.0/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
var csrfToken = '<?php echo csrf_token(); ?>';
var linkToken = '<?php echo sanitize($token); ?>';
var purchaseCombos = [];
var linkDays = <?php echo intval($link['days']); ?>;
var renewMode = false;

function esc(s) { return $('<div>').text(s == null ? '' : String(s)).html(); }

// Gia hạn là chức năng nâng cao: master tắt → UI không hiện.
function setMode(renew) {
    renewMode = renew;
    $('#pu-mode-new').toggleClass('active', !renew);
    $('#pu-mode-renew').toggleClass('active', renew);
    $('#pu-renew-box').toggleClass('d-none', !renew);
    $('#pu-new-config').toggleClass('d-none', renew);
    $('#btn-purchase').html(renew ? '<i class="bi bi-clock-history"></i> Xác nhận gia hạn' : '<i class="bi bi-cart-check"></i> Xác nhận mua');
    $('#purchase-alert').html('');
}
$(document).on('click', '#pu-mode-new', function() { setMode(false); });
$(document).on('click', '#pu-mode-renew', function() { setMode(true); });

function doRenew(btn) {
    var $opt = $('#pu-device option:selected');
    var deviceId = $opt.val();
    if (!deviceId) {
        $('#purchase-alert').html('<div class="alert alert-danger">Vui lòng chọn máy cần gia hạn</div>');
        return;
    }
    showConfirm('Gia hạn <strong>' + linkDays + ' ngày</strong> cho máy <strong>' + esc($opt.data('code')) + '</strong>?', function() {
        btn.prop('disabled', true).html('<i class="bi bi-hourglass-split"></i> Đang xử lý...');
        $('#purchase-alert').html('');
        $.post('api/purchase.php', {action: 'buy_renew', token: linkToken, device_id: deviceId, _token: csrfToken}, function(res) {
            if (res.success) {
                $('#step-config').addClass('d-none');
                $('#step-result').removeClass('d-none').html(
                    '<div class="alert alert-success">' +
                        '<h5><i class="bi bi-check-circle"></i> Gia hạn thành công!</h5>' +
                        '<p>Máy <code>' + esc(res.pad_code) + '</code> đã được gia hạn thêm <strong>' + res.days + '</strong> ngày.</p>' +
                        '<hr><a href="?page=client.devices" class="btn btn-primary">Xem thiết bị của tôi</a>' +
                    '</div>'
                );
            } else {
                $('#purchase-alert').html('<div class="alert alert-danger">' + esc(res.error) + '</div>');
                setMode(true);
                btn.prop('disabled', false);
            }
        }).fail(function() {
            // Không rõ đã trừ ví chưa: không cho bấm lại.
            $('#purchase-alert').html('<div class="alert alert-danger">Mất kết nối. KHÔNG thử lại, vui lòng kiểm tra hạn máy trong "Thiết bị của tôi" hoặc liên hệ quản trị.</div>');
        });
    }, 'Gia hạn thiết bị');
}

// Modal helpers (standalone vì trang này không load common.js)
function showConfirm(message, callback, title) {
    var id = 'modal-confirm-pu';
    if (!$('#' + id).length) {
        $('body').append(
            '<div class="modal fade" id="' + id + '" tabindex="-1">' +
                '<div class="modal-dialog modal-sm modal-dialog-centered">' +
                    '<div class="modal-content">' +
                        '<div class="modal-header">' +
                            '<h5 class="modal-title" id="' + id + '-title">Xác nhận</h5>' +
                            '<button type="button" class="btn-close" data-bs-dismiss="modal"></button>' +
                        '</div>' +
                        '<div class="modal-body"><p id="' + id + '-msg"></p></div>' +
                        '<div class="modal-footer">' +
                            '<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>' +
                            '<button type="button" class="btn btn-primary" id="' + id + '-ok">Xác nhận</button>' +
                        '</div>' +
                    '</div>' +
                '</div>' +
            '</div>'
        );
    }
    $('#' + id + '-title').text(title || 'Xác nhận');
    $('#' + id + '-msg').html(message);
    var modal = bootstrap.Modal.getOrCreateInstance(document.getElementById(id));
    $('#' + id + '-ok').off('click').on('click', function() {
        modal.hide();
        if (callback) callback();
    });
    modal.show();
}

$(function() {
    // Kiểm tra tài khoản đủ tiền và lấy options
    $.get('api/purchase.php', {action: 'check', token: linkToken, _token: csrfToken}, function(res) {
        if (!res.success) {
            $('#step-checking').html('<div class="alert alert-danger"><i class="bi bi-x-circle"></i> ' + res.error + '</div>');
            return;
        }

        // Lưu combos
        purchaseCombos = res.combos || [];

        // Hiển thị Android versions
        var romHtml = '<option value="">-- Chọn Android --</option>';
        res.romVersions.forEach(function(r) {
            romHtml += '<option value="' + r.value + '">' + r.name + '</option>';
        });
        $('#pu-rom-version').html(romHtml);

        if (res.renew_enabled) {
            var renewables = res.renewables || [];
            $('#pu-mode-wrap').removeClass('d-none');
            if (renewables.length) {
                var devHtml = '';
                renewables.forEach(function(d) {
                    var exp = d.expireTime ? new Date(d.expireTime).toLocaleString('vi-VN') : '?';
                    devHtml += '<option value="' + d.id + '" data-code="' + esc(d.padCode) + '">' + esc(d.padCode) + ' - ' + esc(d.padName || '') + ' (hết hạn ' + exp + ')</option>';
                });
                $('#pu-device').html(devHtml);
                $('#pu-renew-hint').text('Bạn có ' + renewables.length + ' máy cùng gói có thể gia hạn.');
            } else {
                $('#pu-mode-renew').prop('disabled', true);
                $('#pu-renew-hint').text('Không có máy cùng gói để gia hạn.');
            }
        }

        $('#step-checking').addClass('d-none');
        $('#step-config').removeClass('d-none');
    }).fail(function() {
        $('#step-checking').html('<div class="alert alert-danger">Lỗi kết nối server</div>');
    });
});

// Khi chọn Android → lọc server tương ứng
$('#pu-rom-version').on('change', function() {
    var romVal = $(this).val();
    var $idc = $('#pu-idc-code');

    if (!romVal) {
        $idc.html('<option value="">-- Chọn Android trước --</option>').prop('disabled', true);
        return;
    }

    // Lọc combos theo romVersion đã chọn
    var servers = [];
    var seen = {};
    purchaseCombos.forEach(function(c) {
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

$('#btn-purchase').on('click', function() {
    var btn = $(this);
    if (renewMode) return doRenew(btn);
    var idcCode = $('#pu-idc-code').val();
    var romVersion = $('#pu-rom-version').val();
    var grantee = $('#pu-grantee').val().trim();

    if (!idcCode || !romVersion) {
        $('#purchase-alert').html('<div class="alert alert-danger">Vui lòng chọn server và phiên bản Android</div>');
        return;
    }
    if (!grantee) {
        $('#purchase-alert').html('<div class="alert alert-danger">Vui lòng nhập ID tài khoản RedFinger của bạn</div>');
        return;
    }

    showConfirm('Xác nhận mua thiết bị?<br>Server: <strong>' + idcCode + '</strong><br>Android: <strong>' + romVersion + '</strong><br>Ủy quyền cho: <strong>' + grantee + '</strong>', function() {
        btn.prop('disabled', true).html('<i class="bi bi-hourglass-split"></i> Đang xử lý...');
        $('#purchase-alert').html('');

        $.post('api/purchase.php', {
            action: 'buy',
            token: linkToken,
            idc_code: idcCode,
            rom_version: romVersion,
            grantee_account: grantee,
            _token: csrfToken
        }, function(res) {
            if (res.success) {
                $('#step-config').addClass('d-none');
                $('#step-result').removeClass('d-none').html(
                    '<div class="alert alert-info" id="pending-status">' +
                        '<h5><i class="bi bi-hourglass-split"></i> Đặt mua thành công - Đang chờ phân phối...</h5>' +
                        '<p>Hệ thống đang chờ RedFinger phân phối thiết bị. Quá trình này có thể mất vài phút.</p>' +
                        '<p>Sau khi thiết bị được phân phối, hệ thống sẽ tự động ủy quyền cho tài khoản: <strong>' + grantee + '</strong></p>' +
                        '<p>Số ngày ủy quyền: <strong>' + (res.grant_days || 'N/A') + '</strong> ngày</p>' +
                        '<div class="mt-3"><div class="spinner-border spinner-border-sm text-primary"></div> <span id="poll-status-text">Đang kiểm tra trạng thái...</span></div>' +
                    '</div>'
                );
                // Bắt đầu polling kiểm tra trạng thái
                startPollingStatus();
            } else {
                $('#purchase-alert').html('<div class="alert alert-danger">' + res.error + '</div>');
                btn.prop('disabled', false).html('<i class="bi bi-cart-check"></i> Xác nhận mua');
            }
        }).fail(function() {
            $('#purchase-alert').html('<div class="alert alert-danger">Lỗi kết nối server</div>');
            btn.prop('disabled', false).html('<i class="bi bi-cart-check"></i> Xác nhận mua');
        });
    }, 'Mua thiết bị');
});

var pollTimer = null;
var pollCount = 0;
var maxPolls = 200; // tối đa 200 lần x 3s = 10 phút

function startPollingStatus() {
    pollCount = 0;
    pollTimer = setInterval(function() {
        pollCount++;
        if (pollCount > maxPolls) {
            clearInterval(pollTimer);
            $('#poll-status-text').text('Quá thời gian chờ. Vui lòng kiểm tra trong mục "Thiết bị của tôi".');
            $('#pending-status').find('.spinner-border').remove();
            $('#pending-status').append('<hr><a href="?page=client.devices" class="btn btn-primary">Xem thiết bị của tôi</a>');
            return;
        }

        $.get('api/purchase.php', {action: 'check_status', token: linkToken, _token: csrfToken}, function(res) {
            if (res.success && res.status === 'success') {
                clearInterval(pollTimer);
                $('#step-result').html(
                    '<div class="alert alert-success">' +
                        '<h5><i class="bi bi-check-circle"></i> Thiết bị đã được phân phối!</h5>' +
                        '<p>Thiết bị đã được ủy quyền thành công.</p>' +
                        '<p>Pad Code: <code>' + (res.pad_code || 'N/A') + '</code></p>' +
                        '<hr><a href="?page=client.devices" class="btn btn-primary">Xem thiết bị của tôi</a>' +
                    '</div>'
                );
            } else if (res.success && res.status === 'failed') {
                clearInterval(pollTimer);
                $('#step-result').html(
                    '<div class="alert alert-danger">' +
                        '<h5><i class="bi bi-x-circle"></i> Phân phối thất bại</h5>' +
                        '<p>' + (res.message || 'Quá thời gian chờ phân phối thiết bị.') + '</p>' +
                        '<hr><a href="?page=client.devices" class="btn btn-secondary">Xem thiết bị của tôi</a> ' +
                        '<a href="javascript:location.reload()" class="btn btn-primary">Thử lại</a>' +
                    '</div>'
                );
            } else {
                var msg = res.message || 'Đang kiểm tra...';
                $('#poll-status-text').text(msg + ' (' + pollCount + '/' + maxPolls + ')');
            }
        });
    }, 10000); // mỗi 10 giây
}
</script>
</body>
</html>
