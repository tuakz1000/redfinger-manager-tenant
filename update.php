<?php
/**
 * Tenant auto-update (cron). Chỉ chạy CLI:  php update.php   |  php update.php --test
 * So tag release mới nhất trên GitHub với version.txt; mới hơn → tải zipball, ghi đè code
 * (giữ config.php), chạy migrations/*.sql chưa chạy, rồi ghi version.txt.
 * Crontab ví dụ: 0 * * * * php /path/tenant/update.php >> /path/tenant/logs/update.log 2>&1
 */

if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
date_default_timezone_set('Asia/Ho_Chi_Minh');

const REPO        = 'tuakz1000/redfinger-manager-tenant';
const VERSION_FILE = __DIR__ . '/version.txt';
const KEEP        = ['config.php', 'version.txt', '.git'];

// "v1.2.3" | "v1" | "1" | "1.2.3" → "1.2.3"
function norm_ver($tag) {
    $p = array_map('intval', explode('.', ltrim(trim($tag), 'vV')));
    return implode('.', array_pad($p, 3, 0));
}

if (in_array('--test', $argv, true)) {
    assert(norm_ver('v2') === '2.0.0');
    assert(norm_ver('1.2.3') === '1.2.3');
    assert(norm_ver('V1.10') === '1.10.0');
    assert(version_compare(norm_ver('v1.10.0'), norm_ver('1.9'), '>'));
    assert(!version_compare(norm_ver('v2'), norm_ver('2.0.0'), '>'));
    exit("ok\n");
}

function log_msg($m) { echo '[' . date('Y-m-d H:i:s') . "] [update] $m\n"; }
function fail($m)    { log_msg("LỖI: $m"); exit(1); }

function http_get($url, $toFile = null) {
    $ch = curl_init($url);
    $fp = $toFile ? fopen($toFile, 'wb') : null;
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT        => 120,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_USERAGENT      => 'tenant-updater',
        CURLOPT_HTTPHEADER     => ['Accept: application/vnd.github+json'],
    ]);
    if ($fp) curl_setopt($ch, CURLOPT_FILE, $fp); // ghi thẳng ra file, không giữ zip trong RAM
    $res  = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);
    if ($fp) fclose($fp);
    if ($res === false || $code !== 200) fail("GET $url → HTTP $code $err");
    return $res;
}

function copy_tree($src, $dst) {
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($src, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );
    foreach ($it as $f) {
        $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($src) + 1));
        if (in_array(explode('/', $rel)[0], KEEP, true)) continue;
        $target = "$dst/$rel";
        if ($f->isDir()) { is_dir($target) || mkdir($target, 0755, true); continue; }
        if (!copy($f->getPathname(), $target)) fail("không ghi được $target");
    }
}

function rm_tree($dir) {
    if (!is_dir($dir)) return;
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($it as $f) $f->isDir() ? rmdir($f->getPathname()) : unlink($f->getPathname());
    rmdir($dir);
}

// Chạy migrations/*.sql theo thứ tự tên, mỗi file 1 lần (ghi vào bảng `migrations`).
function run_migrations() {
    $files = glob(__DIR__ . '/migrations/*.sql') ?: [];
    if (!$files) return;
    require_once __DIR__ . '/libs/db.php'; // load sau khi copy → dùng bản mới
    $conn = db_connect();
    $conn->query("CREATE TABLE IF NOT EXISTS `migrations` (`name` VARCHAR(255) PRIMARY KEY, `applied_at` DATETIME) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $done = array_column(db_fetch_all("SELECT name FROM migrations"), 'name');
    sort($files);
    foreach ($files as $file) {
        $name = basename($file);
        if (in_array($name, $done, true)) continue;
        // Cùng cách tách như install.php: bỏ dòng "--", split theo ';'
        $sql = implode("\n", array_filter(explode("\n", file_get_contents($file)),
            fn($l) => strpos(ltrim($l), '--') !== 0));
        foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
            // 1050 table exists, 1060 dup column, 1061 dup key: bỏ qua (cài mới từ rf_tenant.sql đã có sẵn)
            if (!$conn->query($stmt) && !in_array($conn->errno, [1050, 1060, 1061], true)) {
                fail("migration $name: {$conn->error}");
            }
        }
        db_execute("INSERT INTO migrations (name, applied_at) VALUES (?, ?)", [$name, date('Y-m-d H:i:s')]);
        log_msg("migrated $name");
    }
}

// Khoá tránh 2 cron chạy chồng
$lock = fopen(sys_get_temp_dir() . '/tenant_update_' . md5(__DIR__) . '.lock', 'c');
if (!flock($lock, LOCK_EX | LOCK_NB)) exit;

$current = is_file(VERSION_FILE) ? trim(file_get_contents(VERSION_FILE)) : '0';
$release = json_decode(http_get('https://api.github.com/repos/' . REPO . '/releases/latest'), true);
$tag     = $release['tag_name'] ?? '';
if (!preg_match('/^[vV]?\d+(\.\d+){0,2}$/', $tag)) fail("tag không hợp lệ: '$tag'");

if (!version_compare(norm_ver($tag), norm_ver($current), '>')) {
    log_msg("đang mới nhất ($current, remote $tag)");
    exit;
}
log_msg("cập nhật $current → $tag");

$tmp = sys_get_temp_dir() . '/tenant_upd_' . uniqid();
mkdir($tmp);
$zipFile = "$tmp/src.zip";
http_get($release['zipball_url'], $zipFile);

$zip = new ZipArchive();
if ($zip->open($zipFile) !== true || !$zip->extractTo("$tmp/x")) fail('giải nén thất bại');
$zip->close();
$root = glob("$tmp/x/*", GLOB_ONLYDIR)[0] ?? fail('zip rỗng'); // zipball có 1 thư mục gốc owner-repo-sha/

// ponytail: chỉ thêm/ghi đè, không xoá file đã bị gỡ khỏi release. Cần thì so manifest cũ/mới.
copy_tree($root, __DIR__);
rm_tree($tmp);

run_migrations();

file_put_contents(VERSION_FILE, $tag); // ghi cuối: migrate lỗi → lần cron sau chạy lại
log_msg("xong → $tag");
