<?php
/** Self-check key đổi máy: php change_key_test.php (dùng TEMPORARY TABLE, không đụng dữ liệu thật) */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require_once __DIR__ . '/libs/change_keys.php';

db_execute("CREATE TEMPORARY TABLE change_keys (code VARCHAR(40), max_uses INT, used_count INT DEFAULT 0)");
db_execute("CREATE TEMPORARY TABLE tenant_settings (name VARCHAR(50) PRIMARY KEY, value VARCHAR(255))");
db_execute("INSERT INTO change_keys (code, max_uses) VALUES ('DM-A', 2)");

function check($ok, $name) { if (!$ok) { echo "FAIL: $name\n"; exit(1); } }

check(!change_key_enabled(), 'mặc định tắt');
db_execute("INSERT INTO tenant_settings VALUES ('change_key_required', '1')");
check(change_key_enabled(), 'bật');
check(!change_key_consume(''), 'key rỗng');
check(!change_key_consume('DM-B'), 'key sai');
check(change_key_consume(' DM-A '), 'lượt 1');
check(change_key_consume('DM-A'), 'lượt 2');
check(!change_key_consume('DM-A'), 'hết lượt');
change_key_refund('DM-A');
check(change_key_consume('DM-A'), 'hoàn lượt dùng lại được');
echo "OK\n";
