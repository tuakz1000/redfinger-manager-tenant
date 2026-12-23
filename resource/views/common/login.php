<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="resource/css/common.css">
</head>
<body class="bg-light">
<div class="container">
    <div class="row justify-content-center align-items-center min-vh-100">
        <div class="col-md-5 col-lg-4">
            <div class="card shadow">
                <div class="card-body p-4">
                    <h4 class="text-center mb-4"><?php echo SITE_NAME; ?></h4>
                    <h5 class="text-center mb-3">Đăng nhập</h5>

                    <div id="alert-box"></div>

                    <form id="login-form">
                        <input type="hidden" name="_token" value="<?php echo csrf_token(); ?>">
                        <div class="mb-3">
                            <label class="form-label">Tên đăng nhập</label>
                            <input type="text" name="username" class="form-control" required autofocus>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Mật khẩu</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100" id="btn-login">Đăng nhập</button>
                    </form>

                    <div class="text-center mt-3">
                        <a href="?page=register">Chưa có tài khoản? Đăng ký</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.0/dist/jquery.min.js"></script>
<script>
$(function() {
    $('#login-form').on('submit', function(e) {
        e.preventDefault();
        var btn = $('#btn-login');
        btn.prop('disabled', true).text('Đang xử lý...');
        $('#alert-box').html('');

        $.ajax({
            url: 'ajaxs/auth.php',
            method: 'POST',
            data: $(this).serialize() + '&action=login',
            dataType: 'json',
            success: function(res) {
                if (res.success) {
                    window.location.href = res.redirect || '?page=home';
                } else {
                    $('#alert-box').html('<div class="alert alert-danger">' + res.error + '</div>');
                    btn.prop('disabled', false).text('Đăng nhập');
                }
            },
            error: function() {
                $('#alert-box').html('<div class="alert alert-danger">Lỗi kết nối server</div>');
                btn.prop('disabled', false).text('Đăng nhập');
            }
        });
    });
});
</script>
</body>
</html>
