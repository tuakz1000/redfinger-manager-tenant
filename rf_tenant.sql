-- Schema WEB CON (rf_tenant) - chạy trên máy khách thuê.
-- Tenant KHÔNG có bảng redfinger_accounts; chỉ có user nội bộ
-- và bảng gán thiết bị (tham chiếu device_ref do master cấp).

CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `email` VARCHAR(255) DEFAULT '',
  `role` ENUM('admin','user') DEFAULT 'user',
  `auth_token` VARCHAR(64) DEFAULT NULL,
  `token_expires` DATETIME DEFAULT NULL,
  `status` TINYINT DEFAULT 1,
  `created_at` DATETIME,
  `updated_at` DATETIME,
  INDEX `idx_auth_token` (`auth_token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Bản sao thông tin thiết bị do master đẩy xuống / tenant pull.
-- device_ref = pad_code (định danh duy nhất do web master phân phối).
CREATE TABLE IF NOT EXISTS `tenant_devices` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `device_ref` VARCHAR(100) NOT NULL COMMENT 'pad_code từ master',
  `user_pad_id` INT DEFAULT 0 COMMENT 'userPadId trên RF - khóa ổn định khi pad_code đổi',
  `local_user_id` INT DEFAULT 0 COMMENT '0 = chưa gán cho user nào',
  `pad_name` VARCHAR(255) DEFAULT '',
  `classify_value` VARCHAR(20) DEFAULT '',
  `classify_name` VARCHAR(100) DEFAULT '',
  `rom_version` VARCHAR(20) DEFAULT '',
  `idc_code` VARCHAR(50) DEFAULT '',
  `grant_expire` DATETIME,
  `status` ENUM('active','expired','transferred') DEFAULT 'active',
  `last_change_at` DATETIME,
  `purchased_at` DATETIME,
  `created_at` DATETIME,
  INDEX `idx_local_user_id` (`local_user_id`),
  INDEX `idx_device_ref` (`device_ref`),
  INDEX `idx_user_pad_id` (`user_pad_id`),
  INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Lịch sử chuyển giao nội bộ giữa các user của tenant
CREATE TABLE IF NOT EXISTS `device_transfers` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `device_id` INT NOT NULL COMMENT 'tenant_devices.id',
  `from_user_id` INT NOT NULL,
  `to_user_id` INT NOT NULL,
  `transferred_at` DATETIME,
  INDEX `idx_device_id` (`device_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Link mua máy - TENANT TỰ QUẢN LÝ (xử lý cốt lõi gọi API đến master)
-- Tenant admin tạo link (token, gói máy, giá bán), user cuối mở link để mua.
-- Khi user mua: tenant gọi devices.provision lên master để cấp thiết bị.
CREATE TABLE IF NOT EXISTS `purchase_links` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `token` VARCHAR(64) NOT NULL UNIQUE,
  `classify_value` VARCHAR(20) NOT NULL,
  `classify_name` VARCHAR(100) DEFAULT '',
  `goods_id` VARCHAR(50) DEFAULT '',
  `goods_name` VARCHAR(255) DEFAULT '',
  `days` INT DEFAULT 7,
  `price` INT DEFAULT 0 COMMENT 'giá tenant bán (VND) - tenant tự thu',
  `max_uses` INT DEFAULT 1,
  `used_count` INT DEFAULT 0,
  `status` TINYINT DEFAULT 1,
  `created_by` INT,
  `created_at` DATETIME,
  `expires_at` DATETIME,
  INDEX `idx_token` (`token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Lịch sử mua máy của user nội bộ tenant
CREATE TABLE IF NOT EXISTS `purchase_history` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `link_id` INT,
  `device_ref` VARCHAR(100) DEFAULT '' COMMENT 'điền sau khi master phân phối',
  `order_ref` VARCHAR(100) DEFAULT '',
  `request_id` VARCHAR(64) DEFAULT '' COMMENT 'idempotency key gửi master',
  `grantee_account` VARCHAR(255) DEFAULT '',
  `status` ENUM('pending','pending_device','success','failed') DEFAULT 'pending',
  `error_msg` TEXT,
  `created_at` DATETIME,
  INDEX `idx_user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Log hoạt động tenant

-- Log hoạt động tenant
CREATE TABLE IF NOT EXISTS `activity_log` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT,
  `action` VARCHAR(100),
  `detail` TEXT,
  `created_at` DATETIME,
  INDEX `idx_user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
