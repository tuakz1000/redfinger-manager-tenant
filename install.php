<?php
/**
 * Cài đặt WEB CON (tenant) - tạo database local + admin mặc định
 */

require_once __DIR__ . '/config.php';

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS);
if ($conn->connect_error) {
    die('Kết nối thất bại: ' . $conn->connect_error);
}
$conn->set_charset('utf8mb4');

$conn->query("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$conn->select_db(DB_NAME);

$sqlFile = __DIR__ . '/rf_tenant.sql';
$sql = file_get_contents($sqlFile);

// Bỏ dòng comment (-- ...) rồi mới split theo dấu ;
$lines = array_filter(explode("\n", $sql), function ($line) {
    return strpos(ltrim($line), '--') !== 0;
});
$sql = implode("\n", $lines);

$statements = array_filter(array_map('trim', explode(';', $sql)));
$errors = [];
foreach ($statements as $stmt) {
    if (empty($stmt)) continue;
    if (!$conn->query($stmt)) {
        if (strpos($conn->error, 'Duplicate') === false) {
            $errors[] = $conn->error;
        }
    }
}

// Tạo admin mặc định
$check = $conn->query("SELECT id FROM users WHERE username = '" . $conn->real_escape_string(DEFAULT_ADMIN_USER) . "'");
if ($check && $check->num_rows === 0) {
    $hashed = password_hash(DEFAULT_ADMIN_PASS, PASSWORD_DEFAULT);
    $now = date('Y-m-d H:i:s');
    $conn->query("INSERT INTO users (username, password, email, role, status, created_at, updated_at)
                  VALUES ('" . $conn->real_escape_string(DEFAULT_ADMIN_USER) . "', '$hashed', '', 'admin', 1, '$now', '$now')");
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Cài đặt - Tenant</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow">
                <div class="card-body text-center">
                    <?php if (empty($errors)): ?>
                        <h3 class="text-success mb-3">✓ Cài đặt tenant thành công!</h3>
                        <p>Database <strong><?php echo DB_NAME; ?></strong> đã được tạo.</p>
                        <hr>
                        <p class="mb-1"><strong>Admin:</strong>
                            <code><?php echo DEFAULT_ADMIN_USER; ?></code> /
                            <code><?php echo DEFAULT_ADMIN_PASS; ?></code></p>
                        <hr>
                        <p class="small text-muted">Nhớ cấu hình <code>MASTER_API_URL</code>,
                            <code>MASTER_LICENSE_KEY</code> trong config.php.</p>
                        <div class="mt-3 text-muted small">Hãy xóa install.php sau khi cài xong.</div>
                    <?php else: ?>
                        <h3 class="text-danger mb-3">✗ Có lỗi</h3>
                        <?php foreach ($errors as $err): ?>
                            <div class="alert alert-danger"><?php echo htmlspecialchars($err); ?></div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
