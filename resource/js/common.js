/**
 * Common JS utilities
 */

// HTML escape - chống XSS khi render dữ liệu từ DB/API vào DOM
function esc(s) {
    return $('<div>').text(s == null ? '' : String(s)).html();
}

// Modal thông báo (thay thế alert)
function showNotify(message, title) {
    var id = 'modal-notify-global';
    if (!$('#' + id).length) {
        $('body').append(
            '<div class="modal fade" id="' + id + '" tabindex="-1">' +
                '<div class="modal-dialog modal-sm modal-dialog-centered">' +
                    '<div class="modal-content">' +
                        '<div class="modal-header">' +
                            '<h5 class="modal-title" id="' + id + '-title">Thông báo</h5>' +
                            '<button type="button" class="btn-close" data-bs-dismiss="modal"></button>' +
                        '</div>' +
                        '<div class="modal-body"><p id="' + id + '-msg"></p></div>' +
                        '<div class="modal-footer">' +
                            '<button type="button" class="btn btn-primary" data-bs-dismiss="modal">OK</button>' +
                        '</div>' +
                    '</div>' +
                '</div>' +
            '</div>'
        );
    }
    $('#' + id + '-title').text(title || 'Thông báo');
    $('#' + id + '-msg').html(message);
    var modal = bootstrap.Modal.getOrCreateInstance(document.getElementById(id));
    modal.show();
}

// Modal xác nhận (thay thế confirm)
function showConfirm(message, callback, title) {
    var id = 'modal-confirm-global';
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

// Toast notification
function showToast(message, type) {
    type = type || 'info';
    var alertClass = 'alert-' + type;
    var toast = $('<div class="alert ' + alertClass + ' alert-dismissible fade show position-fixed" style="top:20px;right:20px;z-index:9999;min-width:300px">' +
        message +
        '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>' +
    '</div>');
    $('body').append(toast);
    setTimeout(function() {
        toast.alert('close');
    }, 4000);
}

// Confirm dialog (legacy - dùng showConfirm thay thế)
function confirmAction(message, callback) {
    showConfirm(message, callback);
}

// Format date
function formatDate(dateStr) {
    if (!dateStr) return '-';
    var d = new Date(dateStr);
    return d.toLocaleDateString('vi-VN') + ' ' + d.toLocaleTimeString('vi-VN', {hour: '2-digit', minute: '2-digit'});
}

// Copy to clipboard
function copyToClipboard(text) {
    if (navigator.clipboard) {
        navigator.clipboard.writeText(text);
        showToast('Đã sao chép!', 'success');
    } else {
        var input = document.createElement('input');
        input.value = text;
        document.body.appendChild(input);
        input.select();
        document.execCommand('copy');
        document.body.removeChild(input);
        showToast('Đã sao chép!', 'success');
    }
}
